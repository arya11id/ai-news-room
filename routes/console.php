<?php

use App\Jobs\WorkerHeartbeat;
use App\Domain\News\WorkMode;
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

Schedule::call(fn () => \App\Jobs\PublishInstagram::tick())
    ->name('instagram-manual-confirmed')->environments(['local'])->everyMinute()->withoutOverlapping(2);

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

Schedule::call(fn () => WorkMode::scout())
    ->name('newsroom-rss-poll')->environments(['local'])->everyMinute()->withoutOverlapping(14);

Schedule::call(fn () => WorkMode::drafts())
    ->name('newsroom-auto-draft')->environments(['local'])->everyMinute()->withoutOverlapping(3);

Schedule::call(function () {
    if (config('social.auto_publish')!==false) {
        return;
    }
    if (\App\Domain\Pipeline\Pipeline::quotaWaiting()) return;
    $ids = \Illuminate\Support\Facades\DB::table('workflow_runs')
        ->where('workflow_type','editorial.g3')->where('status','ready_for_g4')
        ->when(!WorkMode::automatic(),fn($q)=>$q->whereNotExists(fn($e)=>$e->from('workflow_events as auto')
            ->whereColumn('auto.workflow_run_id','workflow_runs.id')->where('auto.event_type',WorkMode::EVENT)))
        ->whereRaw("coalesce((select (e.payload->>'retry_at')::bigint from workflow_events e
            where e.workflow_run_id=workflow_runs.id and e.event_type='pipeline.ready_for_g4'
            order by e.id desc limit 1),0) <= ?",[time()])
        ->orderBy('id')->limit(3)->pluck('id');
    foreach ($ids as $id) {
        \App\Jobs\ProcessRadarReview::dispatch($id)->onConnection('redis')->onQueue('default');
    }
})->name('newsroom-g4-dispatch')->environments(['local'])->everyMinute()->withoutOverlapping(2);

Artisan::command('g4:hermes {--simulate-free}', function () {
    if (!app()->environment('local') || config('social.auto_publish')!==false) return 1;
    if ($this->option('simulate-free')) {
        \App\Jobs\TestHermesPipeline::dispatch()->onConnection('redis')->onQueue('default');
    }
    $this->line(json_encode(\Illuminate\Support\Facades\Cache::get('g4:simulation',['state'=>'idle'])));
})->purpose('Check last private Hermes simulation or enqueue a synthetic Free Tier run');

Artisan::command('radar:categories {--scheduled}', function () {
    if ($this->option('scheduled') && !WorkMode::automatic()) return 0;
    $count = app(\App\Domain\News\RadarCategories::class)->batch();
    $this->line('classified='.$count);
    return $count<0 ? 1 : 0;
})->purpose('Classify one batch of RSS headlines');

Schedule::job(new \App\Jobs\RecheckRadarEvidence,'default','redis')
    ->when(fn()=>WorkMode::automatic())
    ->name('newsroom-g4-evidence')->environments(['local'])->everyTenMinutes();

Schedule::command('radar:categories --scheduled')->environments(['local'])->everyMinute()
    ->when(fn()=>WorkMode::automatic())
    ->skip(fn () => \Illuminate\Support\Facades\DB::table('workflow_runs')
        ->where('workflow_type','editorial.g3')->whereIn('status',['ready_for_g4','g4_processing'])->exists())
    ->withoutOverlapping(3)->runInBackground();
