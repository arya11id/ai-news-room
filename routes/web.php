<?php

use App\Http\Controllers\AccessController;
use App\Http\Controllers\MediaController;
use App\Http\Controllers\SessionController;
use App\Http\Controllers\TeamController;
use App\Http\Middleware\EnsureActive;
use App\Models\PrivateUpload;
use App\Models\SocialAccount;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::middleware('guest')->group(function () {
    Route::get('/access', fn () => Inertia::render('Access'));
    Route::post('/access', [AccessController::class, 'redeem'])->middleware('throttle:10,1');
    Route::get('/login', fn () => Inertia::render('Login'))->name('login');
    Route::post('/login', [SessionController::class, 'store'])->middleware('throttle:login');
});

Route::middleware(['auth', EnsureActive::class])->group(function () {
    Route::get('/', function (Request $request) {
        return Inertia::render('Dashboard', [
            'uploads' => $request->user()->can('create', PrivateUpload::class)
                ? PrivateUpload::where('user_id', $request->user()->id)->latest('id')->limit(10)->get(['id', 'created_at'])
                : [],
        ]);
    })->name('dashboard');
    Route::post('/logout', [SessionController::class, 'destroy']);
    Route::get('/team', [TeamController::class, 'index']);
    Route::post('/team/invites', [AccessController::class, 'invite'])->middleware('throttle:10,1');
    Route::post('/team/{member}/reset', [AccessController::class, 'reset'])->middleware('throttle:10,1');
    Route::patch('/team/{member}', [TeamController::class, 'update']);
    Route::post('/media', [MediaController::class, 'store'])->middleware('throttle:20,1');
    Route::get('/media/{upload}', [MediaController::class, 'download']);
    Route::get('/internal/oauth/health', fn () => [
        'publishing' => false,
        'callback_configured' => filled(config('social.public_base')) && filled(config('social.hosts')),
        'providers' => array_keys(config('social.paths')),
    ])->can('connect', SocialAccount::class);
});
