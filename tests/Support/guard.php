<?php

use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\DB;

require __DIR__.'/../../vendor/autoload.php';
$app = require __DIR__.'/../../bootstrap/app.php';
try {
    $app->make(Kernel::class)->bootstrap();

    if (! $app->environment('testing') || $app->configurationIsCached()
        || config('database.default') !== 'pgsql'
        || config('database.connections.pgsql.database') !== 'ai_newsroom_g1_test') {
        throw new RuntimeException('Unexpected target environment.');
    }
    foreach (['connections.pgsql', 'redis.default', 'redis.cache'] as $service) {
        if (config("database.$service.url")
            || ! in_array(config("database.$service.host"), ['127.0.0.1', 'localhost', '::1'], true)) {
            throw new RuntimeException('Tests require local services.');
        }
    }
    if (DB::scalar('select current_database()') !== 'ai_newsroom_g1_test') {
        throw new RuntimeException('Wrong PostgreSQL database.');
    }
    echo "G1 local test environment verified.\n";
} catch (Throwable) {
    fwrite(STDERR, "Test environment verification failed. Check the local test database and configuration cache.\n");
    exit(1);
}
