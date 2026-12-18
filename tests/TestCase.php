<?php

namespace Tests;

use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

abstract class TestCase extends \Illuminate\Foundation\Testing\TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();
        if (! app()->environment('testing') || app()->configurationIsCached()
            || DB::scalar('select current_database()') !== 'ai_newsroom_g1_test'
            || ! in_array(config('database.connections.pgsql.host'), ['localhost', '127.0.0.1', '::1'], true)) {
            throw new \RuntimeException('Tests require isolated local PostgreSQL.');
        }
        $this->withoutVite();
        $this->seed(PermissionSeeder::class);
    }

    protected function member(string $role = 'Admin', bool $active = true): User
    {
        $member = User::forceCreate([
            'name' => 'Fixture '.$role,
            'email' => Str::uuid().'@example.test',
            'password' => Hash::make('fixture-only-password'),
            'is_active' => $active,
        ]);
        $member->roles()->attach(DB::table('roles')->where('name', $role)->value('id'));

        return $member;
    }
}
