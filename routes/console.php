<?php

use App\Jobs\WorkerHeartbeat;
use App\Domain\Social\OAuthAlerts;
use App\Models\Role;
use App\Models\User;
use App\Services\Backups;
use App\Services\SystemHealth;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schedule;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

Schedule::call(fn () => app(OAuthAlerts::class)->sync())
    ->name('newsroom-oauth-alerts')->everyMinute()->withoutOverlapping(5);

Artisan::command('newsroom:admin', function () {
    $data = Validator::make([
        'email' => Str::lower(trim((string) $this->ask('Email admin'))),
        'name' => trim((string) $this->ask('Nama admin')),
        'password' => $this->secret('Kata sandi (minimal 12 karakter)', false),
    ], ['name' => 'required|string|max:191', 'email' => 'required|email|max:191|unique:users',
        'password' => 'required|string|min:12|max:72'])->validate();

    DB::transaction(function () use ($data) {
        $role = Role::where('name', 'Admin')->lockForUpdate()->firstOrFail();
        if (DB::table('user_roles')->where('role_id', $role->id)->exists()) {
            throw new RuntimeException('Admin sudah tersedia. Gunakan halaman Tim & Akses.');
        }
        $user = User::forceCreate($data + ['is_active' => true]);
        $user->roles()->attach($role);
    });
    $this->info('Admin pertama dibuat.');
})->purpose('Buat admin pertama setelah seeding izin');

Schedule::call(fn () => cache()->put('scheduler:last_run', now()->toIso8601String(), 86400))
    ->name('newsroom-heartbeat')->everyMinute()->withoutOverlapping(2);

Schedule::call(fn () => app(Backups::class)->daily())
    ->name('newsroom-backup')->environments(['local'])->everyMinute()->withoutOverlapping(2);

Schedule::call(fn () => WorkerHeartbeat::dispatch()->onConnection('redis')->onQueue('default'))
    ->name('newsroom-worker-ping')->environments(['local'])->everyMinute();

Schedule::call(fn () => app(SystemHealth::class)->report())
    ->name('newsroom-monitor')->environments(['local'])->everyMinute();

Schedule::call(fn () => app(SystemHealth::class)->callbacks())
    ->name('newsroom-https')->environments(['local'])->everyFiveMinutes();

foreach (['threads' => \App\Domain\Social\Providers\Threads\ThreadsOAuthProvider::class,
    'instagram' => \App\Domain\Social\Providers\Instagram\InstagramOAuthProvider::class] as $platform => $provider) {
    Schedule::call(fn () => \App\Jobs\RefreshSocialToken::enqueue(app($provider)))
        ->name("newsroom-{$platform}-refresh")->hourlyAt(15)->withoutOverlapping(30);
}
