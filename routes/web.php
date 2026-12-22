<?php

use App\Http\Controllers\AccessController;
use App\Http\Controllers\MediaController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\SessionController;
use App\Http\Controllers\SocialController;
use App\Http\Controllers\TeamController;
use App\Http\Middleware\EnsureActive;
use App\Models\PrivateUpload;
use App\Models\SocialAccount;
use App\Services\Backups;
use App\Services\SystemHealth;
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
    Route::controller(NotificationController::class)->middleware('can:viewAny,'.SocialAccount::class)->group(function () {
        Route::get('/notifications', 'index');
        Route::get('/notifications/count', 'count');
        Route::post('/notifications/read', 'read');
        Route::post('/notifications/{alert}/read', 'read')->whereNumber('alert');
    });
    Route::controller(SocialController::class)->middleware('can:viewAny,'.SocialAccount::class)->group(function () {
        Route::get('/social', 'index');
        Route::get('/api/social/accounts', 'accounts');
        Route::get('/api/social/providers', 'providers');
        Route::prefix('api/social')->middleware('throttle:30,1,social-actions')->group(function () {
            Route::delete('threads/accounts/{account}', 'disconnect')->can('disconnect', SocialAccount::class);
            Route::delete('facebook_page/accounts/{account}', 'disconnect')->can('disconnect', SocialAccount::class);
            Route::delete('accounts/{account}', 'disconnect')->can('disconnect', SocialAccount::class);
            Route::middleware('can:connect,'.SocialAccount::class)->group(function () {
                Route::post('threads/connect', 'begin');
                Route::post('facebook_page/connect', 'begin');
                Route::post('facebook_page/finish', 'finish');
                Route::post('facebook_page/select', 'select');
                Route::post('facebook_page/accounts/{account}/verify', 'verify');
                Route::post('facebook_page/accounts/{account}/reconnect', 'begin');
                Route::post('threads/finish', 'finish');
                Route::post('threads/select', 'select');
                Route::post('threads/accounts/{account}/verify', 'verify');
                Route::post('threads/accounts/{account}/reconnect', 'begin');
                Route::post('threads/accounts/{account}/refresh', 'refresh');
                Route::post('instagram/connect', 'begin');
                Route::post('instagram/finish', 'finish');
                Route::post('instagram/select', 'select');
                Route::post('accounts/{account}/reconnect', 'begin');
                Route::post('accounts/{account}/verify', 'verify');
            });
        });
    });
    Route::middleware('can:view-system')->group(function () {
        Route::get('/system', fn () => Inertia::render('System'));
        Route::get('/system/status', fn (SystemHealth $health) => response()->json($health->report())->header('Cache-Control', 'private, no-store'));
    });
    Route::middleware('can:manage-backups')->group(function () {
        Route::get('/backups', fn (Backups $backups) => response()->json($backups->status())->header('Cache-Control', 'private, no-store'));
        Route::post('/backups', function (Request $request, Backups $backups) {
            return $backups->start($request->user()->id)
                ? redirect('/')
                : redirect('/')->withErrors(['backup' => 'Pencadangan masih berlangsung. Tunggu sampai selesai.']);
        })->middleware('throttle:5,1,backup-start');
        Route::put('/backups/schedule', function (Request $request, Backups $backups) {
            $data = $request->validate(['time' => ['present', 'nullable', 'date_format:H:i']], ['time.date_format' => 'Gunakan waktu 24 jam, misalnya 02:30.']);
            $backups->schedule($data['time'], $request->user()->id);

            return redirect('/')->with('notice', $data['time'] ? 'Jadwal cadangan tersimpan.' : 'Jadwal cadangan dinonaktifkan.');
        })->middleware('throttle:10,1,backup-schedule');
    });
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
