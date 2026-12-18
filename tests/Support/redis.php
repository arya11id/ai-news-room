<?php

use App\Jobs\QueueProbe;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

require __DIR__.'/../../vendor/autoload.php';
$app = require __DIR__.'/../../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();
if (! $app->environment('testing') || $app->configurationIsCached()
    || config('database.redis.options.prefix') !== 'newsroom_g1_tests_'
    || config('cache.default') !== 'redis' || config('queue.default') !== 'redis'
    || DB::scalar('select current_database()') !== 'ai_newsroom_g1_test') {
    throw new RuntimeException('Requires isolated G1 environment');
}
$key = 'g1:'.Str::uuid();
$lock = Cache::lock($key, 15);
if (! $lock->get() || Cache::lock($key, 15)->get() || ! $lock->release()) {
    throw new RuntimeException('Lock failed');
}
echo "Redis lock contention and release OK\n";
QueueProbe::dispatch($key)->onQueue('g1-probe');
$app->make(Kernel::class)->call('queue:work', [
    'connection' => 'redis', '--queue' => 'g1-probe', '--once' => true, '--tries' => 1, '--sleep' => 0,
]);
if (Cache::pull('probe:'.$key) !== 'completed') {
    throw new RuntimeException('Queue job did not complete');
}
echo "queue:work redis --queue=g1-probe --once and cache OK\n";
