<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ActivityTest extends TestCase
{
    public function test_pagination_and_export_use_the_same_filter_in_stable_order(): void
    {
        $user = $this->member();
        $this->actingAs($user);
        $rows = array_fill(0, 26, [
            'actor_id' => $user->id, 'action' => 'backup.failed',
            'payload' => '{}', 'created_at' => now(),
        ]);
        DB::table('audit_logs')->insert($rows);
        $filter = '?platform=backup&status=failed&actor='.$user->id;
        $page = $this->get('/activity'.$filter)->assertOk()->viewData('page');
        $first = data_get($page, 'props.entries');
        $this->assertCount(25, $first);
        $second = $this->get(data_get($page, 'props.next'))->assertOk()->viewData('page');
        $last = data_get($second, 'props.entries');
        $this->assertCount(1, $last);
        $this->assertNotContains($last[0]['id'], array_column($first, 'id'));
        $csv = $this->get('/activity.csv'.$filter)->assertOk()->streamedContent();
        $this->assertSame(27, substr_count($csv, "\n"));
        $this->assertStringContainsString($last[0]['id'], $csv);
    }

    public function test_only_admin_can_read_or_export_and_log_has_no_edit_route(): void
    {
        $this->get('/activity')->assertRedirect('/login');
        foreach (['Viewer', 'Social Media'] as $role) {
            $this->actingAs($this->member($role))->get('/activity')->assertForbidden();
            $this->get('/activity.csv')->assertForbidden();
            $this->assertNull(data_get($this->get('/')->viewData('page'), 'props.recentActivity'));
        }
        $this->actingAs($this->member())->delete('/activity')->assertStatus(405);
        $this->getJson('/activity.csv?status=bogus')->assertUnprocessable();
        $this->getJson('/activity?from=2026-12-23&to=2026-12-21')->assertUnprocessable();
    }

    public function test_history_filters_in_wib_and_export_excludes_secrets_and_formulas(): void
    {
        $actor = $this->member();
        $actor->forceFill(['name' => '=SUM(2,3)'])->save();
        $this->actingAs($this->member());
        foreach (['2026-12-21 16:59:59', '2026-12-21 17:00:00', '2026-12-22 16:59:59', '2026-12-22 17:00:00'] as $i => $time) {
            DB::table('social_connection_events')->insert([
                'event_type' => 'refresh_blocked', 'user_id' => $i === 2 ? null : $actor->id,
                'metadata' => json_encode(['platform' => 'threads', 'secret' => 'private-fixture']),
                'error_code' => $i === 2 ? 'private-fixture' : 'refresh_busy', 'created_at' => $time,
            ]);
        }
        DB::table('audit_logs')->insert(['actor_id' => $actor->id, 'action' => 'team.disabled',
            'subject_id' => 14, 'payload' => '{"secret":"private-fixture"}', 'ip_address' => 'private-fixture', 'created_at' => '2026-12-21 21:00:00']);
        $filter = '?from=2026-12-22&to=2026-12-22&platform=threads&status=blocked';
        $page = $this->get('/activity'.$filter)->assertOk()->assertDontSee('private-fixture')->viewData('page');
        $rows = data_get($page, 'props.entries');
        $this->assertCount(2, $rows);
        $this->assertSame('Sistem', $rows[0]['actor']);
        $this->assertSame('2026-12-22 00:00:00', $rows[1]['time']);
        $this->assertCount(1, data_get($this->get('/activity'.$filter.'&actor=system')->viewData('page'), 'props.entries'));
        $this->assertCount(1, data_get($this->get('/activity?platform=team&actor='.$actor->id)->viewData('page'), 'props.entries'));
        $this->assertCount(3, data_get($this->get('/')->viewData('page'), 'props.recentActivity'));
        $csv = $this->get('/activity.csv'.$filter.'&actor='.$actor->id)->assertOk()->assertDownload()->streamedContent();
        $this->assertStringContainsString("'=SUM(2,3)", $csv);
        $this->assertStringNotContainsString('private-fixture', $csv);
        $this->assertSame(2, substr_count($csv, "\n"));
        $this->assertDatabaseHas('audit_logs', ['action' => 'activity.export_requested']);
    }
}
