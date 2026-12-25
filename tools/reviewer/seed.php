<?php

require dirname(__DIR__, 2).'/vendor/autoload.php';
$app = require dirname(__DIR__, 2).'/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
if (app()->environment() !== 'review' || config('database.connections.pgsql.database') !== 'ai_newsroom_review') {
    throw new RuntimeException('Reviewer database guard failed.');
}
$password = getenv('REVIEWER_BOOTSTRAP_PASSWORD');
if (! is_string($password) || strlen($password) < 24) {
    throw new RuntimeException('Reviewer password missing.');
}
$role = App\Models\Role::where('name', 'Reviewer')->where('guard_name', 'web')->first();
if (! $role) {
    $role = App\Models\Role::forceCreate(['name' => 'Reviewer', 'guard_name' => 'web']);
}
foreach (['social.view', 'social.connect'] as $permission) {
    $id = Illuminate\Support\Facades\DB::table('permissions')
        ->where('name', $permission)->where('guard_name', 'web')->value('id');
    if (! $id) {
        throw new RuntimeException('Reviewer permission missing.');
    }
    Illuminate\Support\Facades\DB::table('role_has_permissions')->insertOrIgnore([
        'role_id' => $role->id, 'permission_id' => $id,
    ]);
}
$email = 'reviewer@ai-newsroom.test';
$user = App\Models\User::where('email', $email)->first();
if (! $user) {
    $user = App\Models\User::forceCreate([
        'name' => 'Meta Reviewer', 'email' => $email,
        'password' => $password, 'is_active' => true,
    ]);
    $user->roles()->attach($role);
}
echo "Reviewer account ready in isolated database.\n";
