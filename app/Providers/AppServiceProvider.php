<?php

namespace App\Providers;

use App\Domain\Social\Providers\Instagram\FacebookLoginProvider;
use App\Domain\Social\Providers\Instagram\InstagramLoginProvider;
use App\Domain\Social\Providers\Instagram\InstagramOAuthProvider;
use App\Domain\Social\Providers\Instagram\UnifiedLoginProvider;

use App\Models\User;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(\App\Domain\Pipeline\AgentRuntime::class, \App\Domain\Pipeline\LocalHermes::class);
        $this->app->bind(InstagramOAuthProvider::class, fn () => match (true) {
            filled(config('social.instagram.unified_id')) => new UnifiedLoginProvider,
            (bool) config('social.instagram.direct') => new InstagramLoginProvider,
            default => new FacebookLoginProvider,
        });
    }

    public function boot(): void
    {
        $localAdmin = fn (User $user) => app()->environment('local', 'testing') && $user->is_active && $user->roles->contains(fn ($role) => $role->name === 'Admin' && $role->guard_name === 'web');
        Gate::define('manage-backups', $localAdmin);
        Gate::define('view-system', $localAdmin);
        Gate::define('view-activity', $localAdmin);
        Gate::define('manage-brands', $localAdmin);
        Gate::define('manage-sources', $localAdmin);
        Gate::define('review-g4', $localAdmin);
        Gate::define('publish-instagram', $localAdmin);
        Gate::define('select-news', fn (User $user) => app()->environment('local', 'testing') && $user->is_active
            && $user->roles->contains(fn ($role) => $role->guard_name === 'web'
                && in_array($role->name, ['Admin','Social Media'], true)));
        Gate::define('view-radar', fn (User $user) => app()->environment('local', 'testing') && $user->is_active
            && $user->roles->contains(fn ($role) => $role->guard_name === 'web'
                && in_array($role->name, ['Admin', 'Social Media', 'Viewer'], true)));
        RateLimiter::for('login', function (Request $request) {
            $key = Str::lower((string) $request->string('email')).'|'.$request->ip();

            return [Limit::perMinute(5)->by(hash('sha256', $key)), Limit::perMinute(30)->by('ip:'.$request->ip())];
        });
    }
}
