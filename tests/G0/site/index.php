<?php

use Dotenv\Dotenv;
use Illuminate\Encryption\Encrypter;
use Predis\Client;

ini_set('display_errors', '0');

const UI = 'https://ui.newsroom.test';
const CALLBACK = 'https://callback.g0.test';
const SESSION = '__Host-g0';

function recordOutcome(Client $redis, string $prefix, string $platform, int $status): void
{
    $redis->setex($prefix.'audit:'.$platform, 60, json_encode(['platform' => $platform, 'status' => $status]));
}

function finish(int $status, array $body = []): never
{
    http_response_code($status);
    header('Content-Type: application/json');
    echo json_encode($body ?: ['status' => $status]);
    exit;
}

function redirectToUi(string $path): never
{
    header('Location: '.UI.$path, true, 303);
    exit;
}

function nonce(): string
{
    return bin2hex(random_bytes(32));
}

try {
    $run = getenv('G0_RUN');
    $secret = getenv('G0_SECRET');
    if (PHP_SAPI !== 'frankenphp' || getenv('APP_ENV') !== 'testing' || getenv('APP_DEBUG') !== 'false'
        || ($_SERVER['REMOTE_ADDR'] ?? '') !== '127.0.0.1' || empty($_SERVER['HTTPS'])
        || ! preg_match('/^[a-f0-9]{32}$/D', $run) || ! preg_match('/^[a-f0-9]{64}$/D', $secret)) {
        finish(404);
    }
    $repo = dirname(__DIR__, 3);
    require $repo.'/vendor/autoload.php';
    $social = require $repo.'/config/social.php';
    $host = 'https://'.$_SERVER['HTTP_HOST'];
    $method = $_SERVER['REQUEST_METHOD'];
    [$path, $query] = array_pad(explode('?', $_SERVER['REQUEST_URI'], 2), 2, '');
    if (getenv('APP_URL') !== UI || $social['public_base'] !== CALLBACK
        || $social['hosts'] !== ['callback.g0.test'] || $social['auto_publish'] !== false
        || ! in_array($host, [UI, CALLBACK], true)) {
        finish(404);
    }
    if ($host === UI && $method === 'GET' && $path === '/runtime') {
        header('X-G0-Runtime: '.PHP_SAPI.' '.PHP_VERSION);
        finish(200);
    }

    $env = Dotenv::createArrayBacked($repo)->load();
    if (! in_array($env['REDIS_HOST'], ['127.0.0.1', 'localhost', '::1'], true) || ! ctype_digit($env['REDIS_PORT'])) {
        finish(503);
    }
    $redis = new Client(array_filter([
        'host' => $env['REDIS_HOST'], 'port' => (int) $env['REDIS_PORT'],
        'username' => $env['REDIS_USERNAME'] ?? null, 'password' => $env['REDIS_PASSWORD'] ?? null,
        'timeout' => 2, 'read_write_timeout' => 2,
    ]));
    $prefix = 'newsroom:g0:'.$run.':';
    $crypt = new Encrypter(hex2bin($secret), 'AES-256-CBC');

    if ($host === CALLBACK) {
        $platform = array_search($path, $social['paths'], true);
        if ($method !== 'GET' || $platform === false) {
            finish(404);
        }
        $reject = static function (int $status) use ($redis, $prefix, $platform): never {
            recordOutcome($redis, $prefix, $platform, $status);
            finish($status);
        };
        $limit = $prefix.'count:'.$platform;
        [$count] = $redis->transaction()->incr($limit)->expire($limit, 60)->execute();
        if ($count > 20) {
            $reject(429);
        }
        if (isset($_COOKIE[SESSION]) || ! preg_match('/^state=([a-f0-9]{64})&(code=fixture|error=access_denied)$/D', $query, $args)) {
            $reject(400);
        }
        $value = $redis->getdel($prefix.'state:'.$platform.':'.hash('sha256', $args[1]));
        if (! $value) {
            $reject(400);
        }
        $record = $crypt->decrypt($value);
        if ($record['expires'] <= time()) {
            $reject(410);
        }
        if ($record['uri'] !== CALLBACK.$path || $args[2] !== 'code=fixture') {
            $reject(400);
        }
        $ticket = nonce();
        $signature = hash_hmac('sha256', $ticket.$record['binding'], $secret);
        $redis->setex($prefix.'ticket:'.hash('sha256', $ticket), 60, '1');
        recordOutcome($redis, $prefix, $platform, 303);
        redirectToUi('/return?ticket='.$ticket.'.'.$signature);
    }

    if ($method === 'GET' && preg_match('~^/session/([12])$~D', $path, $args)) {
        $session = ['actor' => $args[1], 'id' => nonce(), 'csrf' => nonce()];
        setcookie(SESSION, $crypt->encrypt($session), [
            'path' => '/', 'secure' => true, 'httponly' => true, 'samesite' => 'Lax',
        ]);
        finish(200, ['csrf' => $session['csrf']]);
    }
    if (! isset($_COOKIE[SESSION])) {
        finish(400);
    }
    $session = $crypt->decrypt($_COOKIE[SESSION]);
    $binding = hash('sha256', $session['actor'].':'.$session['id'].':'.UI.'/done');
    if ($method === 'GET' && $path === '/audit') {
        $events = [];
        foreach (array_keys($social['paths']) as $platform) {
            $events[] = json_decode($redis->get($prefix.'audit:'.$platform) ?? 'null', true);
        }
        finish(200, $events);
    }
    if ($method === 'POST' && preg_match('~^/(start|expired)/(instagram|threads|facebook|tiktok)$~D', $path, $args)) {
        if (($_SERVER['HTTP_ORIGIN'] ?? '') !== UI || ! hash_equals($session['csrf'], $_SERVER['HTTP_X_CSRF'] ?? '')) {
            finish(403);
        }
        $platform = $args[2] === 'facebook' ? 'facebook_page' : $args[2];
        $uri = CALLBACK.$social['paths'][$platform];
        $state = nonce();
        $record = ['uri' => $uri, 'binding' => $binding, 'expires' => time() + ($args[1] === 'expired' ? -1 : 300)];
        $redis->setex($prefix.'state:'.$platform.':'.hash('sha256', $state), 360, $crypt->encrypt($record));
        finish(200, ['url' => $uri.'?state='.$state.'&code=fixture']);
    }
    if ($method === 'GET' && $path === '/return') {
        if (! preg_match('/^ticket=([a-f0-9]{64})\.([a-f0-9]{64})$/D', $query, $args)
            || ! hash_equals(hash_hmac('sha256', $args[1].$binding, $secret), $args[2])
            || ! $redis->getdel($prefix.'ticket:'.hash('sha256', $args[1]))) {
            finish(400);
        }
        $redis->setex($prefix.'done:'.$binding, 30, '1');
        redirectToUi('/done');
    }
    finish($method === 'GET' && $path === '/done' && $redis->getdel($prefix.'done:'.$binding) ? 200 : 404);
} catch (Throwable) {
    finish(503);
}
