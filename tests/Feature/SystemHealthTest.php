<?php

namespace Tests\Feature;

use App\Jobs\WorkerHeartbeat;
use App\Services\SystemHealth;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class SystemHealthTest extends TestCase
{
    public function test_health_is_private_and_does_not_leak_connection_details(): void
    {
        foreach (['/system', '/system/status'] as $url) {
            $this->get($url)->assertRedirect('/login');
        }
        foreach (['Viewer', 'KOL Specialist', 'Social Media'] as $role) {
            $this->actingAs($this->member($role))->get('/system')->assertForbidden();
            $this->get('/system/status')->assertForbidden();
        }
        Http::fake();
        $this->actingAs($this->member())->get('/system')->assertOk();
        $this->getJson('/system/status')->assertOk()->assertJsonPath('checks.database.state', 'ok')
            ->assertJsonPath('checks.redis.state', 'ok')->assertJsonPath('checks.disk.state', 'ok')
            ->assertDontSee(config('app.key'), false)->assertDontSee(config('database.connections.pgsql.database'));
        Http::assertNothingSent();
    }

    public function test_heartbeat_expiry_and_recovery_are_recorded_once(): void
    {
        config(['cache.default' => 'array']);
        $health = app(SystemHealth::class);
        $this->assertSame('unknown', $health->report()['checks']['worker']['state']);
        (new WorkerHeartbeat)->handle();
        $this->assertSame('ok', $health->report()['checks']['worker']['state']);
        $this->travel(4)->minutes();
        $this->assertSame('late', $health->report()['checks']['worker']['state']);
        $health->report();
        (new WorkerHeartbeat)->handle();
        $events = collect($health->report()['events'])->where('key', 'worker');
        $this->assertSame(['ok', 'late'], $events->pluck('state')->values()->all());
    }

    public function test_callback_checks_require_the_expected_response(): void
    {
        config(['cache.default' => 'array']);
        Http::fake(['*/threads/callback' => Http::response('Invalid callback', 302),
            '*' => Http::response('Invalid callback', 400, ['Cache-Control' => 'no-store'])]);
        $health = app(SystemHealth::class);
        $health->callbacks();
        Http::assertSentCount(4);
        $this->assertSame('problem', $health->report()['checks']['https']['state']);
        $this->assertSame(['threads'], $health->report()['checks']['https']['failed']);
    }
}
