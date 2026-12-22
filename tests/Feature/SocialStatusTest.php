<?php

namespace Tests\Feature;

use App\Models\SocialAccount;
use App\Models\SocialAuthGrant;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class SocialStatusTest extends TestCase
{
    public function test_three_platforms_report_only_safe_evidence_and_never_enable_posting(): void
    {
        Http::preventStrayRequests();
        $admin = $this->member();
        $this->actingAs($admin);
        config(['social.instagram.direct' => true, 'social.instagram.unified_id' => '345']);
        foreach ([
            ['instagram', 'ig-unified-', ['instagram_basic']],
            ['threads', 'threads-', ['threads_basic']],
            ['facebook_page', 'fb-pages-', ['pages_show_list', 'pages_read_engagement', 'pages_manage_posts', 'read_insights']],
        ] as $i => [$platform,$prefix,$scopes]) {
            $id = (string) (401 + $i);
            config(["social.$platform.app_id" => $id]);
            $app = DB::table('social_provider_apps')->insertGetId(['platform' => $platform, 'app_alias' => $prefix.$id, 'config' => '{}', 'review_status' => 'pending']);
            $grant = SocialAuthGrant::forceCreate(['user_id' => $admin->id, 'provider_app_id' => $app, 'provider_user_id' => '101',
                'status' => 'active', 'scopes' => $scopes, 'grant_expires_at' => $i === 1 ? now()->addDays(4) : null]);
            $rows[$i] = SocialAccount::forceCreate(['platform' => $platform, 'provider_app_id' => $app, 'grant_id' => $grant->id,
                'platform_account_id' => '100', 'username' => 'fixture'.$i, 'verified_at' => now(), 'access_token_encrypted' => 'private-value',
                'token_expires_at' => $i ? now()->addDays(30) : null, 'connection_status' => 'connected_limited', 'scopes' => $scopes,
                'capabilities' => ['issued_at' => now()->subDays(2)->timestamp, 'publish_capability' => 'unknown', 'internal' => 'private-data', 'tasks' => $i === 2 ? ['CREATE_CONTENT'] : []]]);
        }
        $read = fn () => $this->getJson('/api/social/accounts')->assertOk()->assertDontSee('private-')->assertDontSee('access_token');
        $read()->assertJsonCount(3)->assertJsonPath('0.tokenStatus', 'no_expiry')
            ->assertJsonPath('0.accessNotice', null)->assertJsonPath('1.accessNotice', 'grant')
            ->assertJsonPath('0.abilities.profile', true)->assertJsonPath('1.refreshable', true)
            ->assertJsonPath('1.authorizationSoon', true)->assertJsonPath('2.abilities.insights', true)
            ->assertJsonPath('2.abilities.publishPermission', true)->assertJsonPath('2.publication', 'unverified')
            ->assertJsonPath('2.publish', false)->assertJsonPath('0.publication', 'permission_missing');
        $alerts = app(\App\Domain\Social\OAuthAlerts::class);
        $alerts->sync();
        $alerts->sync();
        $this->assertDatabaseCount('oauth_alerts', 1);
        $id = DB::table('oauth_alerts')->sole()->id;
        $page = $this->get('/notifications')->assertOk()->assertSee('fixture1')->assertDontSee('private-')->viewData('page');
        $this->assertSame(1, data_get($page, 'props.unread'));
        $this->assertSame('grant', data_get($page, 'props.items.0.kind'));
        $this->assertNull(data_get($page, 'props.items.0.read_at'));
        $this->getJson('/notifications/count')->assertExactJson(['unread' => 1]);
        $this->post("/notifications/$id/read")->assertRedirect();
        $this->post("/notifications/$id/read")->assertRedirect();
        $this->assertDatabaseCount('oauth_alert_reads', 1);
        $this->getJson('/notifications/count')->assertExactJson(['unread' => 0]);
        $this->actingAs($this->member())->getJson('/notifications/count')->assertExactJson(['unread' => 1]);
        $this->actingAs($this->member('Viewer'))->get('/notifications')->assertForbidden();
        foreach (['instagram', 'threads', 'facebook_page'] as $i => $platform) {
            $prefix = $i ? $platform.'/' : '';
            $this->post('/api/social/'.$platform.'/connect')->assertForbidden();
            $this->delete('/api/social/'.$prefix.'accounts/'.$rows[$i]->id)->assertForbidden();
            $this->assertSame('connected_limited', $rows[$i]->fresh()->connection_status);
        }
        $this->post("/notifications/$id/read")->assertForbidden();
        $this->getJson('/notifications/count')->assertForbidden();
        $this->actingAs($admin);
        $rows[2]->forceFill(['capabilities' => ['tasks' => ['ANALYZE']]])->save();
        $rows[0]->forceFill(['access_token_encrypted' => null])->save();
        $this->travel(5)->days();
        $alerts->sync();
        $this->assertNotNull(DB::table('oauth_alerts')->find($id)->resolved_at);
        $this->post('/notifications/read', ['through' => $id])->assertRedirect();
        $this->getJson('/notifications/count')->assertExactJson(['unread' => 2]);
        $this->post('/notifications/read', ['through' => DB::table('oauth_alerts')->max('id')])->assertRedirect();
        $this->getJson('/notifications/count')->assertExactJson(['unread' => 0]);
        $read()->assertJsonPath('0.tokenStatus', 'missing')->assertJsonPath('0.abilities.profile', false)
            ->assertJsonPath('0.accessNotice', 'reconnect')->assertJsonPath('1.accessNotice', 'reconnect')
            ->assertJsonPath('1.status', 'expired')->assertJsonPath('1.refreshable', false)
            ->assertJsonPath('1.publication', 'connection')->assertJsonPath('2.publication', 'task_missing');
        $rows[1]->forceFill(['connection_status' => 'revoked'])->save();
        $rows[2]->forceFill(['token_expires_at' => now()->addDays(3)])->save();
        $read()->assertJsonPath('1.tokenStatus', 'revoked')->assertJsonPath('2.tokenStatus', 'expiring')
            ->assertJsonPath('1.accessNotice', 'reconnect')->assertJsonPath('2.accessNotice', 'renew');
        $rows[2]->forceFill(['connection_status' => 'disconnected', 'access_token_encrypted' => null])->save();
        $read()->assertJsonPath('2.tokenStatus', 'disconnected')->assertJsonPath('2.abilities.publishPermission',false);
        $read()->assertJsonPath('2.accessNotice', null);
        Http::assertNothingSent();
    }
}
