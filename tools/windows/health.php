<?php

use App\Jobs\QueueProbe;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

require __DIR__.'/../../vendor/autoload.php';
$app = require __DIR__.'/../../bootstrap/app.php';

try {
    $app->make(Kernel::class)->bootstrap();
    if (! $app->environment('local') || $app->configurationIsCached()
        || config('database.default') !== 'pgsql' || config('queue.default') !== 'redis'
        || config('cache.default') !== 'redis' || config('database.redis.client') !== 'predis') {
        throw new RuntimeException;
    }
    foreach (['connections.pgsql', 'redis.default', 'redis.cache'] as $service) {
        if (config("database.$service.url") || ! in_array(config("database.$service.host"), ['127.0.0.1', 'localhost', '::1'], true)) {
            throw new RuntimeException;
        }
    }
    $db = config('database.connections.pgsql.database');
    if ($db !== DB::scalar('select current_database()') || $db === 'ai_newsroom_g1_test') {
        throw new RuntimeException;
    }
    $queue = app('queue')->connection('redis');
    foreach (['oauth', 'default'] as $name) {
        echo $name.' pending='.$queue->size($name).PHP_EOL;
    }
    echo 'failed='.DB::table('failed_jobs')->count().PHP_EOL;
    $heartbeat = Cache::get('scheduler:last_run');
    echo 'heartbeat='.($heartbeat ? strtotime($heartbeat) : 'absent').PHP_EOL;
    if (($argv[1] ?? '') === 'probe') {
        foreach (['oauth', 'default'] as $name) {
            $id = bin2hex(random_bytes(16));
            QueueProbe::dispatch($id)->onConnection('redis')->onQueue($name);
            for ($i = 0; $i < 60; $i++) {
                usleep(250000);
                if (Cache::pull('probe:'.$id) === 'completed') {
                    echo "$name job OK".PHP_EOL;

                    continue 2;
                }
            }
            throw new RuntimeException;
        }
    }
} catch (Throwable $e) {
    fwrite(STDERR, 'Local check failed: '.get_class($e).PHP_EOL);
    exit(1);
}
