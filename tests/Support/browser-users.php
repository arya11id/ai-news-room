<?php

use App\Models\Role;
use App\Models\User;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\DB;

require __DIR__.'/../../vendor/autoload.php';
$app = require __DIR__.'/../../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();
if (! app()->environment('testing') || app()->configurationIsCached()
    || DB::scalar('select current_database()') !== 'ai_newsroom_g1_test'
    || ! getenv('G1_TEST_PASSWORD') || ! in_array(config('database.connections.pgsql.host'), ['127.0.0.1', 'localhost', '::1'], true)) {
    throw new RuntimeException('Requires isolated G1 environment');
}
foreach (['Admin', 'Viewer'] as $role) {
    $email = strtolower($role).'@example.test';
    $user = User::whereEmail($email)->first() ?? new User;
    $user->email = $email;
    $user->forceFill(['name' => 'Fixture '.$role, 'is_active' => true, 'password' => getenv('G1_TEST_PASSWORD')])->save();
    $user->roles()->sync([Role::whereName($role)->sole()->id]);
}
echo "Synthetic test accounts ready\n";
