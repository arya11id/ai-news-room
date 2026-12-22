<?php

namespace Tests\Feature;

use App\Models\SocialAccount;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class InstagramTest extends TestCase
{
    private const CALLBACK = 'https://callback.example.test/oauth/instagram/callback';

    private string $token = 'fixture-private-token';

    private bool $scope = true;

    protected function setUp(): void
    {
        parent::setUp();
        config(['cache.default' => 'array', 'app.url' => 'https://ui.example.test', 'app.debug' => false,
            'social.public_base' => 'https://callback.example.test', 'social.hosts' => ['callback.example.test'],
            'social.instagram' => ['enabled' => true, 'app_id' => '123', 'secret' => 'fixture-secret', 'config_id' => '456', 'version' => 'v23.0']]);
        Http::preventStrayRequests();
        Http::fake(function ($request) {
            $path = parse_url($request->url(), PHP_URL_PATH);
            $this->assertStringStartsWith('https://graph.facebook.com/v23.0/', $request->url());
            $this->assertStringNotContainsString('fixture-', $request->url());
            if (str_ends_with($path, '/oauth/access_token')) {
                $this->assertSame('POST', $request->method());
                $this->assertSame(self::CALLBACK, $request['redirect_uri']);

                return Http::response(['access_token' => $this->token, 'expires_in' => 3600]);
            }
            $this->assertTrue($request->hasHeader('Authorization', 'Bearer '.$this->token));

            return Http::response(match ($path) {
                '/v23.0/me' => ['id' => '900'],
                '/v23.0/me/permissions' => ['data' => array_map(fn ($p) => ['permission' => $p, 'status' => $this->scope ? 'granted' : 'declined'], ['pages_show_list', 'instagram_basic', 'pages_read_engagement'])],
                '/v23.0/me/accounts' => ['data' => [['id' => '11', 'instagram_business_account' => ['id' => '101', 'username' => 'satu']], ['id' => '12'], ['id' => '13', 'instagram_business_account' => ['id' => '102', 'username' => 'dua']]]],
            });
        });
    }

    private function begin(string $path = '/api/social/instagram/connect'): string
    {
        $url = $this->post($path)->assertRedirect()->headers->get('Location');
        $this->withCookie(config('session.cookie'), session()->getId());
        $this->assertStringStartsWith('https://www.facebook.com/v23.0/dialog/oauth?', $url);
        $this->assertStringNotContainsString('fixture-secret', $url);
        parse_str(parse_url($url, PHP_URL_QUERY), $args);
        $this->assertSame('456', $args['config_id']);
        $this->assertSame(self::CALLBACK, $args['redirect_uri']);

        return $args['state'];
    }

    private function ticket(string $state, string $query = 'code=fixture-code'): string
    {
        $res = $this->get(self::CALLBACK.'?state='.$state.'&'.$query)->assertStatus(303)->assertHeader('Referrer-Policy', 'no-referrer');
        $this->assertEmpty($res->headers->getCookies());
        $url = $res->headers->get('Location');
        $this->assertMatchesRegularExpression('~^https://ui.example.test/social#ticket=[a-f0-9]{64}$~', $url);

        return explode('#ticket=', $url)[1];
    }

    public function test_permissions_and_disabled_configuration(): void
    {
        $this->get('/social')->assertRedirect('/login');
        $this->actingAs($this->member('Viewer'))->get('/social')->assertForbidden();
        $this->actingAs($this->member('Social Media'))->get('/social')->assertOk()->assertDontSee('fixture-secret');
        $this->post('/api/social/instagram/connect')->assertForbidden();
        config(['social.instagram.enabled' => false]);
        $this->actingAs($this->member())->post('/api/social/instagram/connect')->assertStatus(503);
        $this->get(self::CALLBACK)->assertStatus(400);
        Http::assertNothingSent();
    }

    public function test_two_accounts_reconnect_verify_and_disconnect_are_isolated(): void
    {
        $admin = $this->member();
        $this->actingAs($admin);
        $state = $this->begin();
        $ticket = $this->ticket($state);
        $this->post('/api/social/instagram/finish', compact('ticket'))->assertRedirect('/social');
        $this->post('/api/social/instagram/finish', compact('ticket'))->assertStatus(400);
        $this->get(self::CALLBACK.'?state='.$state.'&code=x')->assertStatus(400);
        $this->get('/social')->assertSee('satu')->assertDontSee($this->token);
        $this->post('/api/social/instagram/select', ['accounts' => ['101', '102']])->assertRedirect('/social');
        $a = SocialAccount::where('platform_account_id', '101')->sole();
        $b = SocialAccount::where('platform_account_id', '102')->sole();
        $this->assertSame('connected_limited', $a->connection_status);
        $this->assertSame($this->token, $a->access_token_encrypted);
        $this->assertStringNotContainsString($this->token, $a->getRawOriginal('access_token_encrypted'));
        $this->getJson('/api/social/accounts')->assertOk()->assertDontSee($this->token)->assertDontSee('access_token');
        $base = '/api/social/accounts/'.$a->id;
        $this->post($base.'/verify')->assertRedirect();
        $this->get('/social')->assertInertia(fn ($page) => $page
            ->hasFlash('verified', 'Identitas dan izin akun terverifikasi.')
            ->where('notice', null));
        $this->token = 'fixture-renewed';
        $ticket = $this->ticket($this->begin($base.'/reconnect'));
        $this->post('/api/social/instagram/finish', compact('ticket'))->assertRedirect();
        $this->post('/api/social/instagram/select', ['accounts' => ['102']])->assertStatus(400);
        $this->post('/api/social/instagram/select', ['accounts' => ['101']])->assertRedirect();
        $this->assertSame($this->token, $a->fresh()->access_token_encrypted);
        $this->assertSame('fixture-private-token', $b->fresh()->access_token_encrypted);
        $this->actingAs($this->member('Social Media'))->delete($base)->assertForbidden();
        $this->actingAs($admin)->delete($base)->assertRedirect();
        $this->assertNull($a->fresh()->access_token_encrypted);
        $this->assertSame('connected_limited', $b->fresh()->connection_status);
        $this->assertDatabaseCount('social_accounts', 2);
        $this->assertDatabaseHas('social_connection_events', ['social_account_id' => $a->id, 'event_type' => 'disconnected']);
        $this->assertStringNotContainsString('fixture-', DB::table('social_connection_events')->get()->toJson());
    }

    public function test_callback_issues_one_ticket_even_before_finish(): void
    {
        $this->actingAs($this->member());
        $state = $this->begin();
        $callback = self::CALLBACK.'?state='.$state;
        $ticket = $this->ticket($state, 'error=access_denied');
        $this->get($callback.'&code=fixture-code')->assertStatus(400);
        $this->post('/api/social/instagram/finish', compact('ticket'))->assertSessionHas('notice', 'Otorisasi dibatalkan.');
        $this->assertDatabaseCount('social_accounts', 0);
        Http::assertNothingSent();
    }

    public function test_ambiguous_callback_does_not_claim_state(): void
    {
        $this->actingAs($this->member());
        $state = $this->begin();
        foreach (['code=a&error=access_denied', 'code=a&code=b', 'state='.$state.'&code=b', 'error[]=x'] as $query) {
            $this->get(self::CALLBACK.'?state='.$state.'&'.$query)->assertStatus(400);
        }
        $this->ticket($state);
        Http::assertNothingSent();
    }

    public function test_cancel_wrong_host_and_stale_ticket_do_not_exchange(): void
    {
        $this->actingAs($this->member());
        $state = $this->begin();
        $this->get('/oauth/instagram/callback?state='.$state.'&code=x')->assertStatus(400);
        $ticket = $this->ticket($state, 'error=access_denied');
        $this->post('/api/social/instagram/finish', compact('ticket'))->assertRedirect();
        $this->get(self::CALLBACK.'?state='.$state.'&code=x')->assertStatus(400);
        $ticket = $this->ticket($this->begin());
        $this->travel(61)->seconds();
        $this->post('/api/social/instagram/finish', compact('ticket'))->assertStatus(400);
        Http::assertNothingSent();
    }

    public function test_missing_permissions_never_create_a_connection(): void
    {
        $this->scope = false;
        $this->actingAs($this->member());
        $ticket = $this->ticket($this->begin());
        $this->post('/api/social/instagram/finish', compact('ticket'))->assertRedirect('/social');
        $this->assertDatabaseCount('social_accounts', 0);
        $this->assertDatabaseHas('social_connection_events', ['error_code' => 'missing_permissions']);
    }

    public function test_callback_ticket_cannot_be_claimed_by_another_admin(): void
    {
        $owner = $this->member();
        $this->actingAs($owner);
        $ticket = $this->ticket($this->begin());
        $this->actingAs($this->member())->post('/api/social/instagram/finish', compact('ticket'))->assertStatus(400);
        Http::assertNothingSent();
        $this->actingAs($owner)->post('/api/social/instagram/finish', compact('ticket'))->assertRedirect('/social');
        $this->assertDatabaseCount('social_accounts', 0);
    }
}
