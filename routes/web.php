<?php

use App\Http\Controllers\AccessController;
use App\Http\Controllers\ActivityController;
use App\Services\ActivityLog;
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
    Route::prefix('publikasi/instagram/865')->middleware('can:publish-instagram')
        ->controller(\App\Http\Controllers\InstagramPublicationController::class)->group(function () {
            Route::get('/','show');
            Route::get('/slide/{index}/{digest}','slide')->where('index','[1-5]')->where('digest','[a-f0-9]{64}');
            Route::post('/terbitkan','confirm')->middleware('throttle:3,1,instagram-manual');
        });
    Route::middleware('can:select-news')->controller(\App\Http\Controllers\PipelineController::class)->group(function () {
        Route::get('/pipeline','index');
        Route::post('/api/editorial/{id}/recover/{action}','recover')->whereNumber('id')
            ->whereIn('action',['resume','evidence'])->middleware('throttle:6,1,editorial-recovery');
        Route::get('/pipeline/berita/{id}','show')->whereNumber('id');
        Route::get('/pipeline/master/{id}','asset')->whereNumber('id');
        Route::get('/pipeline/cover/{id}','cover')->whereNumber('id')->middleware('can:review-g4');
        Route::get('/pipeline/rss-photo/{id}/{index}','rssPhoto')->whereNumber('id')->where('index','[0-4]')
            ->middleware(['can:review-g4','throttle:30,1,studio-rss']);
        Route::get('/pipeline/photo/{id}/{slide}','photo')->whereNumber('id')->where('slide','[1-9]|1[0-9]|20')->middleware('can:review-g4');
        Route::get('/pipeline/archive/{id}','archive')->whereNumber('id')->middleware(['can:review-g4','throttle:12,1,studio-zip']);
        Route::post('/pipeline/studio/{id}','studio')->whereNumber('id')->middleware(['can:review-g4','throttle:8,1,g4-studio']);
        Route::post('/pipeline/review/{id}','decide')->whereNumber('id')->middleware(['can:review-g4','throttle:15,1,g4-review']);
    });

    Route::controller(\App\Http\Controllers\RadarController::class)->middleware('can:view-radar')->group(function () {
        Route::get('/radar', 'index')->name('radar.index');
        Route::post('/radar/preferences', 'preferences')->middleware('throttle:20,1,radar-preferences');
        Route::get('/api/radar', 'index');
        Route::middleware(['can:select-news','throttle:45,1,editorial'])->group(function () {
            Route::post('/api/radar/{id}/select','choose')->whereNumber('id');
            Route::post('/api/editorial/{id}/queue','enqueue')->whereNumber('id');
            Route::delete('/api/editorial/{id}','cancel')->whereNumber('id');
        });
        Route::get('/api/discovery/runs/{id}', 'status')->whereNumber('id');
        Route::post('/api/discovery/runs', 'start')->middleware(['can:manage-sources', 'throttle:2,1,rss-run']);
    });

    Route::middleware('can:manage-sources')->controller(\App\Http\Controllers\NewsSourceController::class)->group(function () {
        Route::get('/news-sources', 'index');
        Route::prefix('api/news-sources')->middleware('throttle:40,1,rss')->group(function () {
            Route::get('/', 'index');
            Route::post('/test', 'test')->middleware('throttle:10,1,rss-test');
            Route::post('/', 'save');
            Route::patch('/{id}', 'save')->whereNumber('id');
            Route::post('/{id}/retest', 'retest')->whereNumber('id')->middleware('throttle:10,1,rss-test');
            Route::get('/{id}/fetch-logs', 'logs')->whereNumber('id');
            Route::delete('/{id}', 'destroy')->whereNumber('id');
        });
    });

    Route::middleware('can:manage-brands')->controller(\App\Http\Controllers\BrandController::class)->group(function () {
        Route::get('/brands', 'index');
        Route::get('/brands/{brand}/integrity', 'integrity')->whereNumber('brand');
        Route::get('/brands/{brand}/export', 'export')->whereNumber('brand')->middleware('throttle:15,1,brand-export');
        Route::post('/brands/import', 'import')->middleware('throttle:15,1,brand-import');
        Route::post('/brands/{brand}/restore/{revision}', 'restore')->whereNumber(['brand', 'revision'])->middleware('throttle:15,1,brand-restore');
        Route::get('/brands/{brand}/logo', 'logo')->whereNumber('brand');
        Route::post('/brands/{brand?}', 'save')->whereNumber('brand')->middleware('throttle:30,1,brand-save');
    });
    Route::middleware('can:view-system')->controller(\App\Http\Controllers\AgentController::class)->group(function () {
        Route::get('/agents','index');
        Route::post('/agents/work-mode','mode')->middleware('throttle:20,1,agent-work-mode');
        Route::post('/agents/classify','classify')->middleware('throttle:2,1,agent-classify');
        Route::post('/agents/{code}','update')->middleware('throttle:15,1,agents');
    });
    Route::get('/integrations', \App\Http\Controllers\IntegrationController::class)->middleware('can:view-system');
    Route::middleware('can:view-system')->controller(\App\Http\Controllers\IntegrationController::class)->group(function () {
        Route::get('/integrations/report', 'download');
        Route::prefix('integrations/diagnostics/{platform}')->where(['platform' => 'instagram|threads|facebook_page'])
            ->middleware('throttle:12,1,diagnostics')->group(function () {
                Route::post('connection/{account}', 'connection')->whereNumber('account');
                Route::post('callback', 'callback');
            });
    });
    Route::middleware('can:view-activity')->group(function () {
        Route::get('/activity', [ActivityController::class, 'index']);
        Route::get('/activity.csv', [ActivityController::class, 'export'])->middleware('throttle:6,1,activity-export');
    });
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
                Route::patch('accounts/{account}/preferences', 'preferences');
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
    Route::get('/', function (Request $request, ActivityLog $log) {
        return Inertia::render('Dashboard', [
            'socialAccounts' => $request->user()->can('viewAny', SocialAccount::class)
                ? fn () => app(\App\Domain\Social\AccountDirectory::class)->dashboard() : null,
            'operations' => $request->user()->can('view-system')
                ? fn () => app(SystemHealth::class)->dashboard() : null,
            'recentActivity' => $request->user()->can('view-activity')
                ? fn () => $log->query()->limit(3)->get()->map($log->entry(...))->all() : null,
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
    Route::get('/media/{upload}/preview', [MediaController::class, 'preview'])->whereNumber('upload');
    Route::get('/media-trial', [\App\Http\Controllers\MediaTrialController::class, 'index']);
    Route::post('/media-trial/check', [\App\Http\Controllers\MediaTrialController::class, 'check'])
        ->middleware('throttle:12,1,media-trial');
    Route::get('/internal/oauth/health', fn () => [
        'publishing' => false,
        'callback_configured' => filled(config('social.public_base')) && filled(config('social.hosts')),
        'providers' => array_keys(config('social.paths')),
    ])->can('connect', SocialAccount::class);
});
