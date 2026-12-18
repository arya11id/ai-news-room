<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;

class AppServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        RateLimiter::for('login', function (Request $request) {
            $key = Str::lower((string) $request->string('email')).'|'.$request->ip();

            return [Limit::perMinute(5)->by(hash('sha256', $key)), Limit::perMinute(30)->by('ip:'.$request->ip())];
        });
    }
}
