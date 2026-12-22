<?php

namespace Tests\Feature;

use App\Jobs\CreateBackup;
use App\Services\Backups;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class BackupTest extends TestCase
{
    public function test_schedule_does_not_consume_manual_backup_limit(): void
    {
        config(['cache.default' => 'array']);
        Queue::fake();
        $this->actingAs($this->member());
        for ($i = 0; $i < 5; $i++) {
            $this->put('/backups/schedule', ['time' => null])->assertRedirect();
        }
        for ($i = 0; $i < 5; $i++) {
            $this->postJson('/backups')->assertRedirect();
        }
        $this->postJson('/backups')->assertStatus(429);
        Queue::assertPushed(CreateBackup::class, 1);
    }

    public function test_only_admin_can_manage_private_backups(): void
    {
        Queue::fake();
        $this->get('/backups')->assertRedirect('/login');
        foreach (['Viewer', 'KOL Specialist', 'Social Media'] as $role) {
            $this->actingAs($this->member($role))->get('/backups')->assertForbidden();
            $this->post('/backups')->assertForbidden();
            $this->put('/backups/schedule', ['time' => '04:00'])->assertForbidden();
        }
        Queue::assertNothingPushed();
    }

    public function test_manual_requests_share_one_lock_and_failures_allow_retry(): void
    {
        config(['cache.default' => 'array']);
        Queue::fake();
        $this->actingAs($this->member())->get('/backups')->assertJsonPath('state', 'idle');
        $this->post('/backups')->assertRedirect();
        $this->post('/backups')->assertSessionHasErrors('backup');
        $this->get('/backups')->assertJsonPath('state', 'queued');
        Queue::assertPushed(CreateBackup::class, 1);
        Queue::pushed(CreateBackup::class)->first()->failed(new \RuntimeException('hidden'));
        $this->get('/backups')->assertJsonPath('state', 'failed')->assertDontSee('hidden');
        $this->post('/backups')->assertRedirect();
        Queue::assertPushed(CreateBackup::class, 2);
    }

    public function test_schedule_uses_jakarta_time_and_can_be_disabled(): void
    {
        config(['cache.default' => 'array']);
        Queue::fake();
        $this->actingAs($this->member())->put('/backups/schedule', ['time' => '25:00'])->assertSessionHasErrors('time');
        $this->put('/backups/schedule', ['time' => '02:30'])->assertRedirect();
        $this->get('/backups')->assertJsonPath('time', '02:30');
        $this->travelTo(now()->timezone('Asia/Jakarta')->setTime(2, 29));
        app(Backups::class)->daily();
        Queue::assertNothingPushed();
        $this->travel(1)->minute();
        app(Backups::class)->daily();
        Queue::assertPushed(CreateBackup::class, 1);
        $this->put('/backups/schedule', ['time' => null])->assertRedirect();
        $this->get('/backups')->assertJsonPath('time', null);
    }
}
