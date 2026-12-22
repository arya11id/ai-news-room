<?php

use Dotenv\Dotenv;
use Symfony\Component\Process\Process;

require __DIR__.'/../../vendor/autoload.php';

function verify(bool $ok, string $stage): void
{
    if (! $ok) {
        throw new RuntimeException($stage);
    }
}

function snapshot(PDO $db): array
{
    $result = [];
    foreach ($db->query("SELECT tablename FROM pg_tables WHERE schemaname='public' ORDER BY tablename")->fetchAll(PDO::FETCH_COLUMN) as $name) {
        verify((bool) preg_match('/^[a-z0-9_]+$/D', $name), 'table');
        $stmt = $db->query('SELECT to_jsonb(t)::text FROM public."'.$name.'" t ORDER BY to_jsonb(t)::text COLLATE "C"');
        $hash = hash_init('sha256');
        $count = 0;
        while (($value = $stmt->fetchColumn()) !== false) {
            hash_update($hash, $value."\n");
            $count++;
        }
        $result[$name] = [$count, hash_final($hash)];
    }

    return $result;
}

function drill(): void
{
    $root = dirname(__DIR__, 2);
    $env = Dotenv::createArrayBacked($root)->load();
    $mode = $_SERVER['argv'][1] ?? 'drill';
    verify(PHP_SAPI === 'cli' && in_array($mode, ['drill', 'archive', 'test-archive'], true), 'mode');
    $testing = $mode === 'test-archive';
    if ($testing) {
        verify(getenv('APP_ENV') === 'testing' && getenv('DB_DATABASE') === 'ai_newsroom_g1_test', 'test environment');
        $env['DB_DATABASE'] = 'ai_newsroom_g1_test';
        $env['APP_KEY'] = getenv('APP_KEY');
    } else {
        verify(getenv('APP_ENV') !== 'testing', 'local only');
    }
    $host = $env['DB_HOST'];
    $port = $env['DB_PORT'];
    $source = $env['DB_DATABASE'];
    verify($env['APP_ENV'] === 'local' && $env['DB_CONNECTION'] === 'pgsql' && in_array($host, ['127.0.0.1', 'localhost', '::1'], true)
        && ctype_digit($port) && preg_match('/^[a-zA-Z0-9_-]+$/D', $source) && ! in_array($source, ['postgres', 'template0', 'template1'], true)
        && ($source === 'ai_newsroom_g1_test') === $testing, 'target');
    $key = base64_decode(substr($env['APP_KEY'], 7), true);
    verify(str_starts_with($env['APP_KEY'], 'base64:') && strlen($key) === 32 && ZipArchive::isEncryptionMethodSupported(ZipArchive::EM_AES_256), 'key');
    $password = hash_hkdf('sha256', $key, 32, 'newsroom-local-backup-v1');
    $password = bin2hex($password);
    $connect = static function (string $name) use ($host, $port, $env): PDO {
        $pdo = new PDO("pgsql:host=$host;port=$port;dbname=$name;connect_timeout=5", $env['DB_USERNAME'], $env['DB_PASSWORD']);
        $pdo->exec("SET TIME ZONE 'UTC'");
        verify($pdo->query('select current_database()')->fetchColumn() === $name, 'identity');

        return $pdo;
    };
    $db = $connect($source);
    $base = realpath($root.($testing ? '/storage/framework/testing/private' : '/storage/app/private'));
    verify($base && ! is_link($base) && ! file_exists($root.'/public/storage'), 'storage');
    $dir = $base.'/backups';
    verify((is_dir($dir) || mkdir($dir, 0700)) && realpath($dir) === $base.DIRECTORY_SEPARATOR.'backups', 'backup folder');
    $id = bin2hex(random_bytes(10));
    $name = 'newsroom_drill_'.$id;
    $destination = $dir.'/newsroom-'.gmdate('Ymd-His').'-'.$id.'.zip';
    $archive = $destination.'.partial';
    $dump = $dir.'/'.$id.'.dump';
    $restore = $dir.'/'.$id.'.restore';
    $run = static function (string $tool, array $args) use ($host, $port, $env) {
        $bin = getenv('LOCALAPPDATA').'/envkit/services/postgres/18.7/bin/';
        $process = new Process([$bin.$tool.'.exe', '-w', '-h', $host, '-p', $port, '-U', $env['DB_USERNAME'], ...$args], null, ['PGPASSWORD' => $env['DB_PASSWORD'], 'PGSERVICE' => false]);
        $process->setTimeout(300);
        verify($process->run() === 0, $tool);
    };
    $created = false;
    try {
        $db->exec('BEGIN ISOLATION LEVEL REPEATABLE READ READ ONLY');
        $snap = $db->query('select pg_export_snapshot()')->fetchColumn();
        $expected = $mode === 'drill' ? snapshot($db) : [];
        verify($db->query("select to_regclass('public.users') is not null and to_regclass('public.migrations') is not null")->fetchColumn(), 'schema');
        $uploads = $db->query('select path,sha256 from private_uploads order by id')->fetchAll(PDO::FETCH_ASSOC);
        $run('pg_dump', ['--snapshot='.$snap, '-Fc', '-f', $dump, '-d', $source]);
        $db->commit();
        $zip = new ZipArchive;
        verify($zip->open($archive, ZipArchive::CREATE | ZipArchive::EXCL) === true, 'archive');
        $add = static function ($entry, $path) use ($zip, $password) {
            verify($zip->addFile($path, $entry) && $zip->setEncryptionName($entry, ZipArchive::EM_AES_256, $password), 'encryption');
        };
        $add('database.dump', $dump);
        foreach ($uploads as $i => $row) {
            $path = realpath($base.'/'.$row['path']);
            verify($path && str_starts_with($path, $base.DIRECTORY_SEPARATOR.'uploads'.DIRECTORY_SEPARATOR)
                && hash_equals($row['sha256'], hash_file('sha256', $path)), 'private media');
            $add("media/$i", $path);
        }
        verify($zip->close(), 'write archive');
        unset($add);
        $zip = new ZipArchive;
        verify($zip->open($archive, ZipArchive::RDONLY) === true && $zip->setPassword($password), 'open archive');
        $read = static function (string $entry, string $dest) use ($zip) {
            verify($zip->statName($entry)['encryption_method'] === ZipArchive::EM_AES_256, 'entry encryption');
            $in = $zip->getStream($entry);
            $out = fopen($dest, 'xb');
            try {
                verify(stream_copy_to_stream($in, $out) !== false, 'extract');
            } finally {
                fclose($in);
                fclose($out);
            }
        };
        $read('database.dump', $restore);
        verify(hash_file('sha256', $restore) === hash_file('sha256', $dump), 'dump checksum');
        unlink($dump);
        if ($mode !== 'drill') {
            $run('pg_restore', ['--list', $restore]);
            unlink($restore);
            foreach ($uploads as $i => $row) {
                $read("media/$i", $restore);
                verify(hash_equals($row['sha256'], hash_file('sha256', $restore)), 'media checksum');
                unlink($restore);
            }
            $zip->close();
            verify(rename($archive, $destination), 'publish archive');
            echo basename($destination).PHP_EOL;

            return;
        }
        $db->exec("CREATE DATABASE $name TEMPLATE template0");
        $created = true;
        $db->exec("REVOKE CONNECT ON DATABASE $name FROM PUBLIC");
        $run('pg_restore', ['--exit-on-error', '--single-transaction', '--no-owner', '--no-privileges', '-d', $name, $restore]);
        unlink($restore);
        $copy = $connect($name);
        verify(snapshot($copy) === $expected, 'restored rows');
        $rows = $copy->query('select path,sha256 from private_uploads order by id')->fetchAll(PDO::FETCH_ASSOC);
        verify($rows === $uploads, 'media mapping');
        foreach ($rows as $i => $row) {
            $read("media/$i", $restore);
            verify(hash_equals($row['sha256'], hash_file('sha256', $restore)), 'restored media');
            unlink($restore);
        }
        $zip->close();
        verify(rename($archive, $destination), 'publish archive');
        echo 'Encrypted snapshot ready '.basename($destination).PHP_EOL;
        echo 'Matched tables='.count($expected).' media='.count($rows).PHP_EOL;
    } finally {
        unset($copy,$read,$add,$zip);
        foreach ([$dump, $restore, $archive] as $temp) {
            if (is_file($temp)) {
                unlink($temp);
            }
        }
        if ($created && $name !== $source && preg_match('/^newsroom_drill_[a-f0-9]{20}$/D', $name)) {
            $db->exec("DROP DATABASE $name");
            echo "Temporary database removed\n";
        }
    }
}

try {
    drill();
} catch (Throwable $e) {
    fwrite(STDERR, 'Drill failed: '.get_class($e).' line '.$e->getLine().PHP_EOL);
    exit(1);
}
