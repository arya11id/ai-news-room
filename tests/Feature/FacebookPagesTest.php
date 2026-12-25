<?php

namespace Tests\Feature;

use App\Models\SocialAccount;
use App\Models\SocialAuthGrant;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class FacebookPagesTest extends TestCase
{
    private const BASE = '/api/social/facebook_page/';

    private const CALLBACK = 'https://callback.example.test/oauth/facebook/callback';

    private bool $outage = false;

    public function test_outage_permission_loss_and_recovery_notifications(): void
    {
        $this->actingAs($this->member());
        $this->login();
        $this->post('/api/social/facebook_page/select', ['accounts' => ['41']])->assertRedirect('/social');
        $account = SocialAccount::sole();
        $path = '/api/social/facebook_page/accounts/'.$account->id.'/verify';
        $alerts = app(\App\Domain\Social\OAuthAlerts::class);
        foreach (['outage', 'permission'] as $failure) {
            $this->outage = $failure === 'outage';
            $this->permission = $failure !== 'permission';
            $this->post($path)->assertRedirect();
            $alerts->sync();
            $this->assertSame('degraded', $account->fresh()->connection_status);
            $this->getJson('/notifications/count')->assertExactJson(['unread' => 1]);
            $this->getJson('/api/social/accounts')->assertJsonPath('0.publish', false)
                ->assertJsonPath('0.accessNotice', 'verify')->assertDontSee('fixture-private-upstream');
            $this->outage = false;
            $this->permission = true;
            $this->post($path)->assertRedirect();
            $alerts->sync();
            $this->assertSame('connected_limited', $account->fresh()->connection_status);
            $this->getJson('/notifications/count')->assertExactJson(['unread' => 0]);
        }
    }

    private bool $permission = true;

    private bool $wrongPage = false;

    private bool $revoked = false;

    private string $subject = '51';

    protected function setUp(): void
    {
        parent::setUp();
        config(['cache.default' => 'array', 'app.url' => 'https://ui.example.test', 'app.debug' => false,
            'social.public_base' => 'https://callback.example.test', 'social.hosts' => ['callback.example.test'],
            'social.facebook_page' => ['enabled' => true, 'app_id' => '222', 'config_id' => '333', 'secret' => 'fixture-secret', 'version' => 'v27.0', 'redirect_uri' => self::CALLBACK]]);
        Http::preventStrayRequests();
        Http::fake(function ($request) {
            if ($this->outage) {
                return Http::response(['error' => ['message' => 'fixture-private-upstream']], 503);
            }
            $this->assertSame('graph.facebook.com', parse_url($request->url(), PHP_URL_HOST));
            $path = parse_url($request->url(), PHP_URL_PATH);
            if ($path === '/v27.0/oauth/access_token') {
                $this->assertSame('POST', $request->method());

                return Http::response(['access_token' => isset($request['code']) ? 'fixture-short' : 'fixture-user', 'expires_in' => 5184000]);
            }
            if ($request->hasHeader('Authorization', 'Bearer fixture-page-41')) {
                $this->assertSame('/v27.0/me', $path);
                if ($this->revoked) {
                    return Http::response(['error' => ['code' => 190]], 400);
                }

                return Http::response(['id' => $this->wrongPage ? '42' : '41', 'name' => 'Redaksi']);
            }
            $this->assertTrue($request->hasHeader('Authorization', 'Bearer fixture-user'));
            $id = isset($request['after']) ? '42' : '41';

            return Http::response(match ($path) {
                '/v27.0/me' => ['id' => $this->subject],
                '/v27.0/me/permissions' => ['data' => [['permission' => 'pages_show_list', 'status' => 'granted'], ['permission' => 'pages_read_engagement', 'status' => $this->permission ? 'granted' : 'declined']]],
                '/v27.0/me/accounts' => ['data' => [['id' => $id, 'name' => 'Halaman '.$id, 'tasks' => ['ANALYZE'], 'access_token' => 'fixture-page-'.$id]],
                    'paging' => $id === '41' ? ['next' => 'https://untrusted.example.test', 'cursors' => ['after' => 'next']] : []],
            });
        });
    }

    private function login(string $action = 'connect'): void
    {
        $url = $this->post(self::BASE.$action)->assertRedirect()->headers->get('Location');
        $this->withCookie(config('session.cookie'), session()->getId());
        $this->assertStringStartsWith('https://www.facebook.com/v27.0/dialog/oauth?', $url);
        parse_str(parse_url($url, PHP_URL_QUERY), $args);
        $this->assertSame('333', $args['config_id']);
        $this->assertSame(self::CALLBACK, $args['redirect_uri']);
        $this->assertArrayNotHasKey('scope', $args);
        $query = '?state='.$args['state'].'&code=fixture-code';
        $url = $this->get(self::CALLBACK.$query)->assertStatus(303)->assertHeader('Referrer-Policy', 'no-referrer')->headers->get('Location');
        $ticket = explode('#facebook_ticket=', $url)[1];
        $this->post(self::BASE.'finish', compact('ticket'))->assertRedirect('/social');
        $this->post(self::BASE.'finish', compact('ticket'))->assertStatus(400);
        $this->get(self::CALLBACK.$query)->assertStatus(400);
    }

    public function test_two_pages_separate_tokens_and_isolated_actions(): void
    {
        $this->actingAs($this->member());
        $this->login();
        $this->get('/social')->assertSee('Halaman 41')->assertSee('Halaman 42')->assertSee('ANALYZE')->assertDontSee('fixture-page')->assertDontSee('fixture-user');
        $this->post(self::BASE.'select', ['accounts' => ['900']])->assertStatus(400);
        $this->post(self::BASE.'select', ['accounts' => ['41', '42']])->assertRedirect('/social');
        [$a,$b] = SocialAccount::where('platform', 'facebook_page')->orderBy('id')->get();
        $this->assertSame($a->grant_id, $b->grant_id);
        $grant = SocialAuthGrant::findOrFail($a->grant_id);
        $this->assertSame('fixture-user', $grant->access_token_encrypted);
        $this->assertSame('fixture-page-41', $a->access_token_encrypted);
        $this->assertSame('fixture-page-42', $b->access_token_encrypted);
        $this->assertStringNotContainsString('fixture-', $a->getRawOriginal('access_token_encrypted'));
        $this->assertSame(['ANALYZE'], $a->capabilities['tasks']);
        $this->getJson('/api/social/accounts')->assertDontSee('fixture-')->assertDontSee('access_token');
        $path = self::BASE.'accounts/'.$a->id;
        $this->post('/api/social/accounts/'.$a->id.'/verify')->assertNotFound();
        $this->post($path.'/verify')->assertRedirect();
        $this->assertSame('connected_limited', $a->fresh()->connection_status);
        $this->wrongPage = true;
        $this->post($path.'/verify')->assertRedirect();
        $this->assertSame('degraded', $a->fresh()->connection_status);
        $this->login('accounts/'.$a->id.'/reconnect');
        $this->post(self::BASE.'select', ['accounts' => ['42']])->assertStatus(400);
        $this->post(self::BASE.'select', ['accounts' => ['41']])->assertRedirect();
        $this->assertDatabaseCount('social_accounts', 2);
        $this->delete($path)->assertRedirect();
        $this->assertNull($a->fresh()->access_token_encrypted);
        $this->assertSame('fixture-page-42', $b->fresh()->access_token_encrypted);
        $this->delete(self::BASE.'accounts/'.$b->id)->assertRedirect();
        $this->assertNull($grant->fresh()->access_token_encrypted);
    }

    public function test_cancel_and_expired_state_never_exchange_codes(): void
    {
        $this->post(self::BASE.'connect')->assertRedirect('/login');
        $this->actingAs($this->member());
        $url = $this->post(self::BASE.'connect')->headers->get('Location');
        $this->withCookie(config('session.cookie'), session()->getId());
        parse_str(parse_url($url, PHP_URL_QUERY), $args);
        $location = $this->get(self::CALLBACK.'?state='.$args['state'].'&error=access_denied')->assertStatus(303)->headers->get('Location');
        $ticket = explode('#facebook_ticket=', $location)[1];
        $this->post(self::BASE.'finish', compact('ticket'))->assertRedirect('/social');
        $this->assertDatabaseHas('social_connection_events', ['event_type' => 'cancelled']);
        $url = $this->post(self::BASE.'connect')->headers->get('Location');
        parse_str(parse_url($url, PHP_URL_QUERY), $args);
        $this->travel(11)->minutes();
        $this->get(self::CALLBACK.'?state='.$args['state'].'&code=expired')->assertStatus(400);
        Http::assertNothingSent();
    }

    public function test_reauth_replaces_grant_without_duplicates_and_revocation_is_visible(): void
    {
        $this->actingAs($this->member());
        $this->login();
        $this->post(self::BASE.'select', ['accounts' => ['41']])->assertRedirect();
        $a = SocialAccount::sole();
        $old = SocialAuthGrant::findOrFail($a->grant_id);
        $this->assertStringNotContainsString('fixture-user', $old->getRawOriginal('access_token_encrypted'));
        $this->subject = '52';
        $this->login('accounts/'.$a->id.'/reconnect');
        $this->post(self::BASE.'select', ['accounts' => ['41']])->assertRedirect();
        $this->assertNotSame($old->id, SocialAccount::sole()->grant_id);
        $this->assertNull($old->fresh()->access_token_encrypted);
        $this->revoked = true;
        $this->post(self::BASE.'accounts/'.$a->id.'/verify')->assertRedirect();
        $this->assertSame('revoked', $a->fresh()->connection_status);
    }

    public function test_denied_permission_and_role_cannot_connect(): void
    {
        $this->actingAs($this->member('Viewer'))->post(self::BASE.'connect')->assertForbidden();
        $this->actingAs($this->member());
        $this->permission = false;
        $this->login();
        $this->assertDatabaseHas('social_connection_events', ['error_code' => 'missing_permissions']);
        $this->assertDatabaseCount('social_accounts',0);
    }
}
