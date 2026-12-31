<?php

namespace Tests\Feature;

use App\Domain\Social\Providers\Threads\ThreadsOAuthProvider;
use App\Jobs\RefreshSocialToken;
use App\Jobs\RefreshThreads;
use App\Models\SocialAccount;
use App\Models\SocialAuthGrant;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Predis\Connection\ConnectionException;
use Predis\Connection\NodeConnectionInterface;
use Tests\TestCase;

class ThreadsTest extends TestCase
{
    private const CALLBACK = 'https://callback.example.test/oauth/threads/callback';

    private string $id = '301';

    private array $quota = [];

    public function test_threads_verification_demotes_on_exhausted_or_missing_quota(): void
    {
        $this->actingAs($this->member());
        $this->authorize();
        $this->post('/api/social/threads/select', ['accounts' => ['301']])->assertRedirect();
        $account = SocialAccount::where('platform', 'threads')->sole();
        foreach (['allowed' => 0, 'exhausted' => 10, 'unknown' => null] as $expected => $used) {
            $this->quota = [['quota_usage' => $used, 'config' => ['quota_total' => 10]]];
            $this->post('/api/social/threads/accounts/'.$account->id.'/verify')->assertRedirect();
            $account->refresh();
            $this->assertSame($expected, $account->capabilities['publish_capability']);
            $this->assertSame($used === 0 ? 'connected_ready' : 'connected_limited', $account->connection_status);
            $this->getJson('/api/social/accounts')->assertJsonPath('0.publish', false);
        }
    }

    private bool $malformed = false;

    private ?int $providerError = null;

    public function test_media_trial_checks_selected_account_without_provider_post(): void
    {
        \Illuminate\Support\Facades\Storage::fake('local');
        $this->actingAs($this->member());
        $this->authorize();
        $this->post('/api/social/threads/select', ['accounts' => ['301']])->assertRedirect();
        $account = SocialAccount::where('platform', 'threads')->sole();
        $this->post('/media', ['image' => \Illuminate\Http\UploadedFile::fake()->image('trial.jpg', 1080, 1920)])->assertRedirect();
        $upload = \App\Models\PrivateUpload::where('user_id', auth()->id())->latest('id')->firstOrFail();
        $calls = Http::recorded()->count();
        $this->postJson('/media-trial/check', ['upload' => $upload->id, 'accounts' => [$account->id]])
            ->assertOk()->assertJsonPath('image.width', 1080)
            ->assertJsonPath('accounts.0.platform', 'threads')
            ->assertJsonPath('accounts.0.permission', false)
            ->assertJsonPath('accounts.0.status', 'permission_missing');
        Http::assertSentCount($calls);
    }

    public function test_manual_diagnostics_are_read_only_and_export_safe_results(): void
    {
        $this->actingAs($this->member());
        $this->authorize();
        $this->post('/api/social/threads/select', ['accounts' => ['301']])->assertRedirect();
        $account = SocialAccount::where('platform', 'threads')->sole();
        $url = '/integrations/diagnostics/threads/connection/'.$account->id;
        $this->postJson($url)->assertOk()->assertJsonPath('result', 'ok');
        $this->providerError = 503;
        $this->postJson($url)->assertOk()->assertJsonPath('result', 'unavailable');
        $this->assertTrue($account->getAttributes() === $account->fresh()->getAttributes());
        $account->token_expires_at = now()->subMinute();
        $account->save();
        $count = Http::recorded()->count();
        $this->postJson($url)->assertJsonPath('result', 'expired');
        $this->postJson(str_replace('threads', 'instagram', $url))->assertNotFound();
        $this->postJson('/integrations/diagnostics/tiktok/callback')->assertNotFound();
        Http::assertSentCount($count);
        $this->getJson('/integrations/report')->assertOk()->assertJsonCount(3, 'history')
            ->assertJsonPath('history.0.result', 'expired')->assertDontSee('fixture-private-upstream')
            ->assertDontSee('private-301')->assertDontSee('username')->assertDontSee('platform_account_id');
    }

    public static function failures(): array
    {
        return [
            'expired' => [null, 'expired', 'reconnect'],
            'revoked' => [190, 'revoked', 'reconnect'],
            'permission' => [200, 'degraded', 'verify'],
            'rate limit' => [429, 'degraded', 'verify'],
            'outage' => [503, 'degraded', 'verify'],
        ];
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('failures')]
    public function test_alert_lifecycle_and_recovery(?int $error, string $status, string $notice): void
    {
        $this->actingAs($this->member());
        $this->authorize();
        $select = '/api/social/threads/select';
        $this->post($select, ['accounts' => ['301']])->assertRedirect('/social');
        $account = SocialAccount::where('platform', 'threads')->sole();
        $path = '/api/social/threads/accounts/'.$account->id;
        $this->providerError = $error;
        if ($error === null) {
            $account->token_expires_at = now()->subMinute();
            $account->save();
        }
        $this->post($path.'/verify')->assertRedirect('/social');
        Http::assertSentCount($error === null ? 3 : 4);
        $this->assertSame($status, $account->fresh()->connection_status);
        $this->getJson('/api/social/accounts')->assertJsonPath('0.accessNotice', $notice)
            ->assertJsonPath('0.refreshable', false)->assertJsonPath('0.publish', false)
            ->assertDontSee('fixture-private-upstream')->assertDontSee('private-301');
        $alerts = app(\App\Domain\Social\OAuthAlerts::class);
        $alerts->sync();
        $alerts->sync();
        $history = DB::table('oauth_alerts')->where('social_account_id', $account->id);
        $this->assertSame($notice, $history->sole()->kind);
        $this->getJson('/notifications/count')->assertExactJson(['unread' => 1]);
        $this->providerError = null;
        if ($notice === 'reconnect' || $error === 200) {
            $this->authorize($path.'/reconnect');
            $this->post($select, ['accounts' => ['301']])->assertRedirect('/social');
        } else {
            $this->post($path.'/verify')->assertRedirect('/social');
        }
        $alerts->sync();
        $this->assertNotNull($history->sole()->resolved_at);
        $this->assertSame('connected_limited', $account->fresh()->connection_status);
        $this->getJson('/notifications/count')->assertExactJson(['unread' => 0]);
        $this->getJson('/api/social/accounts')->assertJsonPath('0.accessNotice', null)->assertJsonPath('0.publish', false);
    }

    public function test_stale_failure_cannot_override_revocation(): void
    {
        $this->actingAs($this->member());
        $this->authorize();
        $this->post('/api/social/threads/select', ['accounts' => ['301']])->assertRedirect();
        $stale = SocialAccount::where('platform', 'threads')->sole();
        $this->providerError = 190;
        $this->post('/api/social/threads/accounts/'.$stale->id.'/verify')->assertRedirect();
        $this->providerError = 503;
        try {
            (new \App\Domain\Social\SocialAccounts(app(ThreadsOAuthProvider::class)))->verify(null, $stale);
            $this->fail('Expected a stale verification conflict');
        } catch (\Symfony\Component\HttpKernel\Exception\HttpException $e) {
            $this->assertSame(409, $e->getStatusCode());
        }
        $this->assertSame('revoked', $stale->fresh()->connection_status);
    }


    private bool $unavailable = false;

    private ?\Closure $duringRefresh = null;

    private bool $timeout = false;

    protected function setUp(): void
    {
        parent::setUp();
        // Each feature test represents a distinct client. Keep rate limits within the scenario.
        $this->withServerVariables(['REMOTE_ADDR' => '10.'.random_int(1, 254).'.'.random_int(1, 254).'.'.random_int(1, 254)]);
        config(['cache.default' => 'array', 'app.url' => 'https://ui.example.test', 'app.debug' => false,
            'social.public_base' => 'https://callback.example.test', 'social.hosts' => ['callback.example.test'],
            'social.threads' => ['enabled' => true, 'app_id' => '998', 'secret' => 'fixture-secret']]);
        Http::preventStrayRequests();
        Http::fake(function ($request) {
            if ($this->duringRefresh && parse_url($request->url(), PHP_URL_PATH) === '/refresh_access_token') {
                $hook = $this->duringRefresh;
                $this->duringRefresh = null;
                $hook();
            }
            $this->assertSame('graph.threads.com', parse_url($request->url(), PHP_URL_HOST));
            if ($this->timeout) {
                throw new \Illuminate\Http\Client\ConnectionException('private-fixture-timeout');
            }
            if ($this->providerError !== null) {
                return Http::response(['error' => ['code' => $this->providerError, 'message' => 'fixture-private-upstream']],
                    in_array($this->providerError, [429, 503], true) ? $this->providerError : 400);
            }
            if ($this->unavailable) {
                return Http::response(['error' => ['message' => 'fixture-private-upstream']], 503);
            }

            return Http::response(match (parse_url($request->url(), PHP_URL_PATH)) {
                '/oauth/access_token' => ['access_token' => 'short', 'user_id' => $this->id],
                '/access_token' => ['access_token' => 'private-'.$this->id, 'expires_in' => 5184000],
                '/refresh_access_token' => $this->malformed ? [] : ['access_token' => 'renewed', 'expires_in' => 5184000],
                '/me/threads_publishing_limit' => ['data' => $this->quota],
                '/me' => ['id' => $this->id, 'username' => 'fixture'.$this->id],
            });
        });
    }

    private function authorize(string $path = '/api/social/threads/connect'): void
    {
        $url = $this->post($path)->assertRedirect()->headers->get('Location');
        $this->withCookie(config('session.cookie'), session()->getId());
        $this->assertStringStartsWith('https://threads.com/oauth/authorize?', $url);
        parse_str(parse_url($url, PHP_URL_QUERY), $params);
        $this->assertSame('threads_basic,threads_content_publish', $params['scope']);
        $this->assertSame(self::CALLBACK, $params['redirect_uri']);
        $callback = self::CALLBACK.'?code=fixture&state='.$params['state'];
        $location = $this->get($callback)->assertStatus(303)->headers->get('Location');
        $ticket = explode('#threads_ticket=', $location)[1];
        $this->post('/api/social/threads/finish', compact('ticket'))->assertRedirect('/social');
        $this->post('/api/social/threads/finish', compact('ticket'))->assertStatus(400);
        $this->get($callback)->assertStatus(400);
    }

    public function test_redis_serializes_manual_and_scheduled_refresh_in_both_orders(): void
    {
        $this->assertSame('newsroom_g1_tests_', config('database.redis.options.prefix'));
        $this->actingAs($this->member());
        $this->authorize();
        $this->post('/api/social/threads/select', ['accounts' => ['301']])->assertRedirect('/social');
        $account = SocialAccount::where('platform', 'threads')->sole();
        $path = '/api/social/threads/accounts/'.$account->id.'/refresh';
        config(['cache.default' => 'redis']);
        $run = fn () => app()->call([new RefreshSocialToken($account->id), 'handle']);
        $account->forceFill(['token_expires_at' => now()->addDays(3), 'capabilities' => ['issued_at' => now()->subDays(47)->timestamp]])->save();
        $this->duringRefresh = function () use ($path) {
            $this->postJson($path)->assertStatus(409);
        };
        $run();
        $this->assertNull($this->duringRefresh);
        $this->assertDatabaseHas('social_connection_events', ['event_type' => 'refresh_blocked', 'error_code' => 'refresh_busy']);
        $this->assertSame('renewed', $account->fresh()->access_token_encrypted);
        $this->postJson($path)->assertStatus(409);
        $this->assertDatabaseHas('social_connection_events', ['event_type' => 'refresh_blocked', 'error_code' => 'too_early']);
        $account = $account->fresh();
        $account->forceFill(['token_expires_at' => now()->addDays(3), 'capabilities' => ['issued_at' => now()->subDays(47)->timestamp]])->save();
        $this->duringRefresh = fn () => $run();
        $this->post($path)->assertRedirect('/social');
        $this->assertNull($this->duringRefresh);
        $run();
        $this->assertCount(2, Http::recorded(fn ($request) => parse_url($request->url(), PHP_URL_PATH) === '/refresh_access_token'));
        $this->assertTrue(Cache::lock('threads-refresh:'.$account->id, 45)->get(fn () => true));
    }

    public function test_refresh_does_not_call_provider_when_redis_lock_is_unavailable(): void
    {
        $this->actingAs($this->member());
        $this->authorize();
        $this->post('/api/social/threads/select', ['accounts' => ['301']])->assertRedirect();
        $account = SocialAccount::where('platform', 'threads')->sole();
        $this->travel(2)->days();
        $connection = $this->createStub(NodeConnectionInterface::class);
        Cache::partialMock()->shouldReceive('lock')->once()->andThrow(new ConnectionException($connection, 'private-redis'));
        $this->postJson('/api/social/threads/accounts/'.$account->id.'/refresh')->assertStatus(503)->assertDontSee('private-redis');
        Http::assertSentCount(3);
        $this->assertDatabaseHas('social_connection_events', ['event_type' => 'refresh_blocked', 'error_code' => 'lock_unavailable']);
    }

    public function test_timeout_releases_lock_and_preserves_previous_credentials_for_retry(): void
    {
        $this->actingAs($this->member());
        $this->authorize();
        $this->post('/api/social/threads/select', ['accounts' => ['301']])->assertRedirect();
        $account = SocialAccount::where('platform', 'threads')->sole();
        $this->travel(2)->days();
        $this->timeout = true;
        $path = '/api/social/threads/accounts/'.$account->id.'/refresh';
        $this->post($path)->assertRedirect();
        $this->assertDatabaseHas('social_connection_events', ['event_type' => 'refresh_failed', 'error_code' => 'unavailable']);
        $this->assertSame($account->getRawOriginal('access_token_encrypted'), $account->fresh()->getRawOriginal('access_token_encrypted'));
        $this->timeout = false;
        $this->post($path)->assertRedirect();
        $this->assertSame('renewed', $account->fresh()->access_token_encrypted);
    }

    public function test_dashboard_and_social_refresh_boundaries_and_audience(): void
    {
        $this->freezeSecond();
        $this->actingAs($this->member());
        $this->authorize();
        $this->post('/api/social/threads/select', ['accounts' => ['301']])->assertRedirect();
        $start = now();
        $props = fn () => $this->get('/')->assertOk()->assertDontSee('private-301')->viewData('page')['props'];
        $data = $props();
        $this->assertSame('threads', $data['socialAccounts'][0]['platform']);
        $this->assertSame($start->copy()->addDay()->toISOString(), $data['socialAccounts'][0]['manualAt']);
        $this->assertSame($start->copy()->addDays(46)->toISOString(), $data['socialAccounts'][0]['automaticAt']);
        $this->assertFalse($data['socialAccounts'][0]['refreshable']);
        $this->assertArrayHasKey('scheduler', $data['operations']['checks']);
        $this->travelTo($start->copy()->addDay()->subSecond());
        $this->getJson('/api/social/accounts')->assertJsonPath('0.refreshable',false);
        $this->travelTo($start->copy()->addDay());
        $this->assertTrue($props()['socialAccounts'][0]['refreshable']);
        $this->travelTo($start->copy()->addDays(46));
        $this->assertTrue($props()['socialAccounts'][0]['automaticDue']);
        $this->travelTo($start->copy()->addDays(60));
        $expired = $props()['socialAccounts'][0];
        $this->assertFalse($expired['refreshable']);
        $this->assertNull($expired['automaticAt']);
        $this->actingAs($this->member('Viewer'));
        $this->assertNull($props()['socialAccounts']);
        $this->assertNull($props()['operations']);
        Http::assertSentCount(3);
    }

    public function test_accounts_refresh_and_disconnect_are_isolated(): void
    {
        $this->actingAs($this->member());
        foreach (['301', '302'] as $id) {
            $this->id = $id;
            $this->authorize();
            $this->get('/social')->assertSee('fixture'.$id)->assertDontSee('private-');
            $this->post('/api/social/threads/select', ['accounts' => [$id]])->assertRedirect('/social');
        }
        [$a,$b] = SocialAccount::where('platform', 'threads')->orderBy('id')->get();
        $this->assertNotSame($a->grant_id, $b->grant_id);
        $this->assertStringNotContainsString('private-', $a->getRawOriginal('access_token_encrypted'));
        $this->getJson('/api/social/accounts')->assertDontSee('private-')->assertDontSee('access_token');
        $path = '/api/social/threads/accounts/'.$b->id;
        $this->post('/api/social/accounts/'.$b->id.'/verify')->assertNotFound();
        $this->post($path.'/refresh')->assertStatus(409);
        $this->travel(2)->days();
        $this->post($path.'/refresh')->assertRedirect('/social');
        $this->assertSame('renewed', $b->fresh()->access_token_encrypted);
        $this->post($path.'/verify')->assertRedirect('/social');
        $this->delete($path)->assertRedirect('/social');
        $this->assertNull($b->fresh()->access_token_encrypted);
        $this->assertSame('private-301', $a->fresh()->access_token_encrypted);
    }

    public function test_scheduled_refresh_preserves_grant_and_never_replaces_a_different_identity(): void
    {
        $this->actingAs($this->member());
        $this->authorize();
        $this->post('/api/social/threads/select', ['accounts' => ['301']])->assertRedirect('/social');
        $a = SocialAccount::where('platform', 'threads')->sole();
        $grant = SocialAuthGrant::findOrFail($a->grant_id);
        $job = new RefreshThreads($a->id);
        $this->assertStringNotContainsString('private-', serialize($job));
        $this->travel(47)->days();
        $this->malformed = true;
        app()->call([$job, 'handle']);
        $this->assertSame('private-301', $a->fresh()->access_token_encrypted);
        $this->getJson('/api/social/accounts')->assertJsonPath('0.accessNotice', 'verify');
        $this->malformed = false;
        $this->id = '302';
        app()->call([$job, 'handle']);
        $this->assertSame('private-301', $a->fresh()->access_token_encrypted);
        $this->assertSame('degraded', $a->fresh()->connection_status);
        $this->id = '301';
        app()->call([$job, 'handle']);
        $this->assertSame('renewed', $a->fresh()->access_token_encrypted);
        $this->assertSame($grant->grant_expires_at, $grant->fresh()->grant_expires_at);
        $this->travel(44)->days();
        $this->post('/api/social/threads/accounts/'.$a->id.'/verify')->assertRedirect('/social');
        $this->assertSame('expired', $a->fresh()->connection_status);
    }

    public function test_queue_only_schedules_active_unexpired_access_in_renewal_window(): void
    {
        $this->actingAs($this->member());
        $this->authorize();
        $this->post('/api/social/threads/select', ['accounts' => ['301']])->assertRedirect('/social');
        $account = SocialAccount::where('platform', 'threads')->sole();
        Queue::fake();
        $scan = fn () => RefreshSocialToken::enqueue(app(ThreadsOAuthProvider::class));
        $scan();
        $this->travel(47)->days();
        foreach (['revoked', 'expired', 'disconnected'] as $status) {
            $account->forceFill(['connection_status' => $status])->save();
            $scan();
        }
        $account->forceFill(['connection_status' => 'connected_limited'])->save();
        $grant = SocialAuthGrant::findOrFail($account->grant_id);
        $grant->forceFill(['grant_expires_at' => now()->subMinute()])->save();
        $scan();
        Queue::assertNothingPushed();
        $grant->forceFill(['grant_expires_at' => now()->addDays(30)])->save();
        $scan();
        Queue::assertPushed(RefreshSocialToken::class, fn ($job) => $job->accountId === $account->id && $job->connection === 'redis');
        $this->travel(14)->days();
        $scan();
        Queue::assertPushed(RefreshSocialToken::class, 1);
    }

    public function test_inactive_grant_cannot_be_verified_until_reconnected(): void
    {
        $this->actingAs($this->member());
        $this->authorize();
        $this->post('/api/social/threads/select', ['accounts' => ['301']])->assertRedirect('/social');
        $account = SocialAccount::where('platform', 'threads')->sole();
        SocialAuthGrant::whereKey($account->grant_id)->update(['status' => 'disconnected']);
        $path = '/api/social/threads/accounts/'.$account->id;
        $this->post($path.'/verify')->assertRedirect('/social');
        Http::assertSentCount(3);
        $this->getJson('/api/social/accounts')->assertJsonPath('0.accessNotice', 'reconnect')->assertJsonPath('0.refreshable', false);
        $this->authorize($path.'/reconnect');
        $this->post('/api/social/threads/select', ['accounts' => ['301']])->assertRedirect('/social');
        $this->assertDatabaseCount('social_accounts', 1);
        $this->getJson('/api/social/accounts')->assertJsonPath('0.accessNotice', null);
    }

    public function test_provider_outage_is_sanitized_and_does_not_block_instagram(): void
    {
        config(['social.instagram' => ['enabled' => true, 'app_id' => '123', 'secret' => 'fixture-secret', 'config_id' => '456', 'version' => 'v27.0']]);
        $this->actingAs($this->member());
        $this->unavailable = true;
        $this->authorize();
        $this->assertDatabaseCount('social_accounts', 0);
        $event = DB::table('social_connection_events')->where('event_type', 'oauth_failed')->sole();
        $this->assertSame('unavailable', $event->error_code);
        $this->assertSame(['platform' => 'threads'], json_decode($event->metadata, true));
        $this->get('/social')->assertOk()->assertDontSee('fixture-private-upstream');
        $this->post('/api/social/instagram/connect')->assertRedirect();
    }

    public function test_disabled_unauthorized_and_invalid_callbacks(): void
    {
        $this->actingAs($this->member('Viewer'))->post('/api/social/threads/connect')->assertForbidden();
        $this->get(self::CALLBACK.'?state=bad')->assertStatus(400);
        config(['social.threads.enabled' => false]);
        $this->actingAs($this->member())->post('/api/social/threads/connect')->assertStatus(503);
        Http::assertNothingSent();
    }

    public function test_instagram_cannot_consume_a_threads_session_or_ticket(): void
    {
        config(['social.instagram' => ['enabled' => true, 'app_id' => '123', 'secret' => 'fixture-secret', 'config_id' => '456', 'version' => 'v27.0']]);
        $this->actingAs($this->member());
        $url = $this->post('/api/social/threads/connect')->assertRedirect()->headers->get('Location');
        $this->withCookie(config('session.cookie'), session()->getId());
        parse_str(parse_url($url, PHP_URL_QUERY), $params);
        $query = '?error=access_denied&state='.$params['state'];
        $this->get('https://callback.example.test/oauth/instagram/callback'.$query)->assertStatus(400);
        $location = $this->get(self::CALLBACK.$query)->assertStatus(303)->headers->get('Location');
        $ticket = explode('#threads_ticket=', $location)[1];
        $this->post('/api/social/instagram/finish', compact('ticket'))->assertStatus(400);
        $this->post('/api/social/threads/finish', compact('ticket'))->assertRedirect('/social');
        $this->assertDatabaseCount('social_accounts', 0);
        Http::assertNothingSent();
    }
}
