<?php

require dirname(__DIR__, 2).'/vendor/autoload.php';
$app = require dirname(__DIR__, 2).'/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
if (app()->environment() !== 'review'
    || config('database.default') !== 'pgsql'
    || config('database.connections.pgsql.database') !== 'ai_newsroom_review'
    || config('app.debug')
    || config('session.cookie') !== 'ai_newsroom_review_session'
    || ! str_starts_with((string) config('database.redis.options.prefix'), 'ai_newsroom_review_')) {
    throw new RuntimeException('Reviewer isolation guard failed.');
}
echo "Reviewer configuration isolated.\n";
