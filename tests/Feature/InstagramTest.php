<?php

namespace Tests\Feature;

use App\Models\SocialAccount;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class InstagramTest extends TestCase
{
    private const CALLBACK = 'https://callback.example.test/oauth/instagram/callback';

    private bool $outage = false;

    public function test_outage_permission_loss_and_recovery_notifications(): void
    {
        $this->actingAs($this->member());
        $ticket = $this->ticket($this->begin());
        $this->post('/api/social/instagram/finish', compact('ticket'))->assertRedirect();
        $this->post('/api/social/instagram/select', ['accounts' => ['101']])->assertRedirect('/social');
        $account = SocialAccount::sole();
        $path = '/api/social/accounts/'.$account->id.'/verify';
        $alerts = app(\App\Domain\Social\OAuthAlerts::class);
        foreach (['outage', 'permission'] as $failure) {
            $this->outage = $failure === 'outage';
            $this->scope = $failure !== 'permission';
            $this->post($path)->assertRedirect();
            $alerts->sync();
            $this->assertSame('degraded', $account->fresh()->connection_status);
            $this->getJson('/notifications/count')->assertExactJson(['unread' => 1]);
            $this->getJson('/api/social/accounts')->assertJsonPath('0.publish', false)
                ->assertJsonPath('0.accessNotice', 'verify')->assertDontSee('fixture-private-upstream');
            $this->outage = false;
            $this->scope = true;
            $this->post($path)->assertRedirect();
            $alerts->sync();
            $this->assertSame('connected_limited', $account->fresh()->connection_status);
            // Verification restores identity but does not extend the one-hour token.
            $this->getJson('/api/social/accounts')->assertJsonPath('0.accessNotice', 'renew');
            $this->getJson('/notifications/count')->assertExactJson(['unread' => 1]);
        }
        $account->refresh();
        $account->token_expires_at = now()->addDays(60);
        $account->save();
        $alerts->sync();
        $this->getJson('/notifications/count')->assertExactJson(['unread' => 0]);
        $this->assertSame('connected_limited', $account->connection_status);
    }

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
            if ($this->outage) {
                return Http::response(['error' => ['message' => 'fixture-private-upstream']], 503);
            }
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

    public function test_account_preferences_are_isolated_and_defaults_are_exclusive(): void
    {
        $admin = $this->member();
        $this->actingAs($admin);
        $ticket = $this->ticket($this->begin());
        $this->post('/api/social/instagram/finish', compact('ticket'))->assertRedirect();
        $this->post('/api/social/instagram/select', ['accounts' => ['101', '102']])->assertRedirect();
        [$one, $two] = SocialAccount::orderBy('id')->get()->all();
        $path = fn ($a) => '/api/social/accounts/'.$a->id.'/preferences';
        $profile = ['alias' => 'Pagi', 'media' => 'Redaksi'];
        $this->actingAs($this->member('Viewer'))->patchJson($path($one), $profile)->assertForbidden();
        $this->actingAs($admin)->patchJson($path($one), ['alias' => str_repeat('a', 81), 'media' => null])->assertUnprocessable();
        $this->patch($path($one), $profile)->assertRedirect();
        $rows = fn () => collect($this->getJson('/api/social/accounts')->assertOk()->json())->keyBy('id');
        $this->assertSame('Pagi', $rows()[$one->id]['alias']);
        $this->assertNull($rows()[$two->id]['media']);
        foreach ([$one, $two] as $account) {
            $this->patch($path($account), ['primary' => true])->assertRedirect();
            $this->assertSame([$account->id], $rows()->where('primary', true)->keys()->all());
        }
        $this->patch($path($one), ['primary' => false])->assertRedirect();
        $this->assertTrue($rows()[$two->id]['primary']);
        $this->assertSame('Redaksi', $rows()[$one->id]['media']);
        $this->assertFalse($rows()[$one->id]['publish']);
        $this->assertTrue($one->getRawOriginal('access_token_encrypted') === $one->fresh()->getRawOriginal('access_token_encrypted'));
        $entries = app(\App\Services\ActivityLog::class)->query(['account' => $one->id])->get();
        $this->assertTrue($entries->contains('action', 'preferences_updated'));
        $csv = $this->get('/activity.csv?account='.$one->id)->assertOk()->streamedContent();
        $this->assertStringContainsString('Akun #'.$one->id, $csv);
        $this->assertStringNotContainsString('Akun #'.$two->id, $csv);
        $this->assertStringNotContainsString('Pagi', $csv);
        $this->assertSame([$one->id], $entries->pluck('target')->unique()->values()->all());
        $this->delete('/api/social/accounts/'.$two->id)->assertRedirect();
        $this->assertCount(0, $rows()->where('primary', true));
        $this->patchJson($path($two), ['primary' => true])->assertUnprocessable();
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
