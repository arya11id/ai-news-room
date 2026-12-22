<?php

namespace Tests\Feature;

use App\Domain\Social\Providers\Threads\ThreadsOAuthProvider;
use App\Jobs\RefreshSocialToken;
use App\Jobs\RefreshThreads;
use App\Models\SocialAccount;
use App\Models\SocialAuthGrant;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class ThreadsTest extends TestCase
{
    private const CALLBACK = 'https://callback.example.test/oauth/threads/callback';

    private string $id = '301';

    private bool $malformed = false;
    private bool $unavailable = false;

    protected function setUp(): void
    {
        parent::setUp();
        config(['cache.default' => 'array', 'app.url' => 'https://ui.example.test', 'app.debug' => false,
            'social.public_base' => 'https://callback.example.test', 'social.hosts' => ['callback.example.test'],
            'social.threads' => ['enabled' => true, 'app_id' => '998', 'secret' => 'fixture-secret']]);
        Http::preventStrayRequests();
        Http::fake(function ($request) {
            $this->assertSame('graph.threads.com', parse_url($request->url(), PHP_URL_HOST));
            if ($this->unavailable) {
                return Http::response(['error' => ['message' => 'fixture-private-upstream']], 503);
            }

            return Http::response(match (parse_url($request->url(), PHP_URL_PATH)) {
                '/oauth/access_token' => ['access_token' => 'short', 'user_id' => $this->id],
                '/access_token' => ['access_token' => 'private-'.$this->id, 'expires_in' => 5184000],
                '/refresh_access_token' => $this->malformed ? [] : ['access_token' => 'renewed', 'expires_in' => 5184000],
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
        $this->assertSame('threads_basic', $params['scope']);
        $this->assertSame(self::CALLBACK, $params['redirect_uri']);
        $callback = self::CALLBACK.'?code=fixture&state='.$params['state'];
        $location = $this->get($callback)->assertStatus(303)->headers->get('Location');
        $ticket = explode('#threads_ticket=', $location)[1];
        $this->post('/api/social/threads/finish', compact('ticket'))->assertRedirect('/social');
        $this->post('/api/social/threads/finish', compact('ticket'))->assertStatus(400);
        $this->get($callback)->assertStatus(400);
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
        $event = \Illuminate\Support\Facades\DB::table('social_connection_events')->where('event_type', 'oauth_failed')->sole();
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
