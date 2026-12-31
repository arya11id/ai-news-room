<?php

namespace Tests\Feature;

use App\Models\SocialAccount;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class DirectInstagramTest extends TestCase
{
    private const CALLBACK = 'https://callback.example.test/oauth/instagram/callback';

    protected function setUp(): void
    {
        parent::setUp();
        config(['cache.default' => 'array', 'app.url' => 'https://ui.example.test', 'app.debug' => false,
            'social.public_base' => 'https://callback.example.test', 'social.hosts' => ['callback.example.test'],
            'social.instagram' => ['direct' => true, 'enabled' => true, 'app_id' => '777', 'secret' => 'fixture-secret',
                'redirect_uri' => self::CALLBACK]]);
        Http::preventStrayRequests();
        $this->actingAs($this->member());
    }

    public function test_direct_login_uses_instagram_only_and_keeps_token_private(): void
    {
        Http::fake(function ($request) {
            $url = explode('?', $request->url())[0];
            if ($url === 'https://api.instagram.com/oauth/access_token') {
                $this->assertSame('POST', $request->method());
                $this->assertSame('777', $request['client_id']);
                $this->assertSame(self::CALLBACK, $request['redirect_uri']);

                return Http::response(['access_token' => 'fixture-short', 'user_id' => 77701, 'permissions' => 'instagram_business_basic']);
            }
            if ($url === 'https://graph.instagram.com/access_token') {
                $this->assertSame('ig_exchange_token', $request['grant_type']);

                return Http::response(['access_token' => 'fixture-long', 'expires_in' => 5184000]);
            }
            if ($url === 'https://graph.instagram.com/refresh_access_token') {
                $this->assertSame('ig_refresh_token', $request['grant_type']);
                $this->assertSame('fixture-long', $request['access_token']);
                return Http::response(['access_token' => 'renewed', 'expires_in' => 5184000]);
            }
            $this->assertSame('https://graph.instagram.com/me', $url);
            if ($request->hasHeader('Authorization', 'Bearer renewed')) {
                return Http::response(['id' => '77701', 'username' => 'direct_test']);
            }
            $this->assertTrue($request->hasHeader('Authorization', 'Bearer fixture-long'));

            return Http::response(['id' => '77701', 'user_id' => '77702', 'username' => 'direct_test']);
        });
        $url = $this->post('/api/social/instagram/connect')->assertRedirect()->headers->get('Location');
        $this->withCookie(config('session.cookie'), session()->getId());
        $this->assertStringStartsWith('https://www.instagram.com/oauth/authorize?', $url);
        parse_str(parse_url($url, PHP_URL_QUERY), $args);
        $this->assertSame('instagram_business_basic', $args['scope']);
        $this->assertArrayNotHasKey('config_id', $args);
        $this->assertSame('0', $args['enable_fb_login']);
        $this->assertSame(self::CALLBACK, $args['redirect_uri']);
        $location = $this->get(self::CALLBACK.'?state='.$args['state'].'&code=fixture')->assertStatus(303)->headers->get('Location');
        $ticket = explode('#ticket=', $location)[1];
        $this->post('/api/social/instagram/finish', compact('ticket'))->assertRedirect('/social');
        $this->get('/social')->assertSee('direct_test')->assertDontSee('fixture-long');
        $this->post('/api/social/instagram/select', ['accounts' => ['77701']])->assertRedirect('/social');
        $a = SocialAccount::where('platform', 'instagram')->sole();
        $this->assertNotSame('fixture-long', $a->getRawOriginal('access_token_encrypted'));
        $this->post('/api/social/accounts/'.$a->id.'/verify')->assertRedirect('/social');
        $this->assertSame('connected_limited', $a->fresh()->connection_status);
        Http::assertSentCount(4);
        $job = new \App\Jobs\RefreshSocialToken($a->id, 'instagram');
        app()->call([$job, 'handle']);
        Http::assertSentCount(4);
        $this->travel(47)->days();
        $this->getJson('/api/social/accounts')->assertJsonPath('0.accessNotice', 'automatic');
        app()->call([$job, 'handle']);
        app()->call([$job, 'handle']);
        Http::assertSentCount(6);
        $this->assertSame('renewed', $a->fresh()->access_token_encrypted);
        $this->assertNull($this->getJson('/api/social/accounts')->json('0.accessNotice'));
    }

    public function test_unified_login_uses_business_and_assigned_profiles_without_pages(): void
    {
        config(['social.instagram.unified_id' => '888', 'social.instagram.version' => 'v27.0']);
        $publish = false;
        Http::fake(function ($request) use (&$publish) {
            $this->assertSame('graph.facebook.com', parse_url($request->url(), PHP_URL_HOST));

            return Http::response(match (parse_url($request->url(), PHP_URL_PATH)) {
                '/v27.0/oauth/access_token' => ['access_token' => 'fixture-system-token'],
                '/v27.0/me/permissions' => ['data' => [
                    ['permission' => 'instagram_basic', 'status' => 'granted'],
                    ['permission' => 'instagram_content_publish', 'status' => $publish ? 'granted' : 'declined'],
                ]],
                '/v27.0/10005/content_publishing_limit' => ['data' => [['quota_usage' => 0, 'config' => ['quota_total' => 10]]]],
                '/v27.0/me' => ['client_business_id' => '10003', 'id' => '10004'],
                '/v27.0/me/assigned_instagram_accounts' => ['data' => [
                    ['id' => '10005', 'username' => 'unified_test'],
                    ['id' => '10006', 'username' => 'unified_second'],
                ]],
            });
        });
        $url = $this->post('/api/social/instagram/connect')->assertRedirect()->headers->get('Location');
        $this->withCookie(config('session.cookie'), session()->getId());
        $this->assertStringStartsWith('https://www.facebook.com/dialog/oauth?', $url);
        parse_str(parse_url($url, PHP_URL_QUERY), $args);
        $this->assertSame('888', $args['config_id']);
        $this->assertSame('login', $args['prompt']);
        $this->assertSame('true', $args['override_default_response_type']);
        $this->assertArrayNotHasKey('scope', $args);
        $this->assertSame(self::CALLBACK, $args['redirect_uri']);
        $location = $this->get(self::CALLBACK.'?state='.$args['state'].'&code=fixture')->assertStatus(303)->headers->get('Location');
        $ticket = explode('#ticket=', $location)[1];
        $this->post('/api/social/instagram/finish', compact('ticket'))->assertRedirect('/social');
        $this->get('/social')->assertSee('unified_test')->assertDontSee('fixture-system-token');
        $this->post('/api/social/instagram/select', ['accounts' => ['10005', '10006']])->assertRedirect('/social');
        [$a, $b] = SocialAccount::where('platform', 'instagram')->orderBy('platform_account_id')->get();
        $cipher = $b->getRawOriginal('access_token_encrypted');
        $this->assertSame('10006', $b->platform_account_id);
        $this->assertNull($a->token_expires_at);
        $this->assertNotSame('fixture-system-token', $a->getRawOriginal('access_token_encrypted'));
        $this->post('/api/social/accounts/'.$a->id.'/verify')->assertRedirect('/social');
        $this->assertSame('connected_limited', $a->fresh()->connection_status);
        Http::assertSentCount(7);
        $publish = true;
        $this->post('/api/social/accounts/'.$a->id.'/verify')->assertRedirect();
        $this->assertSame('connected_ready', $a->fresh()->connection_status);
        $publish = false;
        $this->post('/api/social/accounts/'.$a->id.'/verify')->assertRedirect();
        $this->assertSame('connected_limited', $a->fresh()->connection_status);
        $path = '/api/social/accounts/'.$a->id;
        $url = $this->post($path.'/reconnect')->assertRedirect()->headers->get('Location');
        parse_str(parse_url($url, PHP_URL_QUERY), $args);
        $location = $this->get(self::CALLBACK.'?state='.$args['state'].'&code=again')->assertStatus(303)->headers->get('Location');
        $this->post('/api/social/instagram/finish', ['ticket' => explode('#ticket=', $location)[1]])->assertRedirect('/social');
        $this->post('/api/social/instagram/select', ['accounts' => ['10006']])->assertStatus(400);
        $this->post('/api/social/instagram/select', ['accounts' => ['10005']])->assertRedirect('/social');
        $this->assertDatabaseCount('social_accounts', 2);
        $this->delete($path)->assertRedirect('/social');
        $this->assertSame($cipher, $b->fresh()->getRawOriginal('access_token_encrypted'));
        $this->assertSame('connected_limited', $b->fresh()->connection_status);
    }

    public function test_wrong_redirect_cannot_fall_back_to_facebook(): void
    {
        config(['social.instagram.redirect_uri' => 'https://elsewhere.example.test/oauth/instagram/callback']);
        $this->post('/api/social/instagram/connect')->assertStatus(503);
        Http::assertNothingSent();
    }
}
