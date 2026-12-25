<?php

require dirname(__DIR__, 2).'/vendor/autoload.php';
$app = require dirname(__DIR__, 2).'/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

$assert = static function (bool $condition, string $message): void {
    if (! $condition) {
        throw new RuntimeException('Reviewer verification failed: '.$message);
    }
};

$assert(app()->environment() === 'review', 'environment');
$assert(config('app.debug') === false, 'debug');
$assert(config('app.url') === 'https://review.guardianofnight.my.id', 'app URL');
$assert(config('session.cookie') === 'ai_newsroom_review_session', 'session cookie');
$assert(config('session.secure') === (getenv('REVIEWER_MODE') === 'Https'), 'session security mode');
$assert((string) Illuminate\Support\Facades\DB::selectOne('select current_database() as name')->name === 'ai_newsroom_review', 'database');
$assert(str_starts_with(storage_path(), dirname(__DIR__, 2).DIRECTORY_SEPARATOR.'storage'.DIRECTORY_SEPARATOR.'reviewer'), 'storage');
$assert(App\Models\SocialAccount::withTrashed()->count() === 0, 'social data not empty');
$assert(App\Models\User::count() === 1, 'user data not isolated');

$user = App\Models\User::where('email', 'reviewer@ai-newsroom.test')->firstOrFail();
$password = getenv('REVIEWER_BOOTSTRAP_PASSWORD');
$assert(is_string($password) && Illuminate\Support\Facades\Hash::check($password, $user->password), 'password');
$assert($user->is_active, 'active reviewer');
$assert($user->roles()->pluck('name')->all() === ['Reviewer'], 'roles');
foreach (['social.view', 'social.connect'] as $permission) {
    $assert($user->permits($permission), 'missing '.$permission);
}
foreach (['team.manage', 'social.disconnect', 'media.upload'] as $permission) {
    $assert(! $user->permits($permission), 'unexpected '.$permission);
}

echo "Reviewer verification passed: isolated database/storage, empty social data, limited role, valid login.\n";
