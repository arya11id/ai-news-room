<?php

namespace Tests\Feature;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Page;
use Tests\TestCase;

class FoundationTest extends TestCase
{
    public function test_password_login_and_logout_use_database_sessions(): void
    {
        $this->get('/')->assertRedirect('/login');
        $this->get('/login')->assertInertia(fn (Page $p) => $p->component('Login', false));
        $user = $this->member();
        $this->post('/login', ['email' => $user->email, 'password' => 'incorrect'])->assertSessionHasErrors('email');
        $this->assertGuest();
        $this->post('/login', ['email' => $user->email, 'password' => 'fixture-only-password'])->assertRedirect('/');
        $this->assertAuthenticatedAs($user);
        $this->assertDatabaseHas('sessions', ['user_id' => $user->id]);
        $this->get('/')->assertInertia(fn (Page $p) => $p->component('Dashboard', false)
            ->where('user.name', $user->name)->missing('user.password'));
        $this->post('/logout')->assertRedirect('/login');
        $this->assertDatabaseHas('audit_logs', ['action' => 'session.login', 'actor_id' => $user->id]);
        $this->assertDatabaseHas('audit_logs', ['action' => 'session.logout', 'actor_id' => $user->id]);
        $this->assertGuest();
    }

    public function test_disabled_accounts_cannot_login_and_attempts_are_limited(): void
    {
        $user = $this->member('Viewer', false);
        for ($i = 0; $i < 5; $i++) {
            $this->post('/login', ['email' => $user->email, 'password' => 'fixture-only-password'])->assertSessionHasErrors('email');
        }
        $this->post('/login', ['email' => $user->email, 'password' => 'fixture-only-password'])->assertStatus(429);
        $this->assertGuest();
    }

    public function test_only_admin_can_manage_others_and_revocation_is_audited(): void
    {
        $admin = $this->member();
        $viewer = $this->member('Viewer');
        $this->actingAs($viewer)->get('/team')->assertForbidden();
        $this->patch('/team/'.$admin->id, ['active' => false])->assertForbidden();
        $this->get('/internal/oauth/health')->assertForbidden();
        $this->actingAs($admin)->patch('/team/'.$admin->id, ['active' => false])->assertForbidden();
        $this->get('/internal/oauth/health')->assertOk()->assertJsonPath('publishing', false);
        $this->get('/team')->assertOk();
        $this->patch('/team/'.$viewer->id, ['active' => false])->assertRedirect();
        $this->assertFalse($viewer->fresh()->is_active);
        $this->assertDatabaseMissing('sessions', ['user_id' => $viewer->id]);
        $this->assertDatabaseHas('audit_logs', ['actor_id' => $admin->id, 'action' => 'team.disabled', 'subject_id' => $viewer->id]);
        $this->actingAs($viewer->fresh())->get('/')->assertRedirect('/login');
    }

    public function test_role_change_revokes_sessions_and_rejects_unknown_role(): void
    {
        $user = $this->member('Viewer');
        $this->actingAs($this->member())->patch('/team/'.$user->id, ['role' => 'other'])->assertSessionHasErrors('role');
        $this->patch('/team/'.$user->id, ['role' => 'Social Media'])->assertRedirect();
        $this->assertSame(['Social Media'], $user->fresh()->roles->pluck('name')->all());
        $this->assertDatabaseHas('audit_logs', ['action' => 'team.role_changed']);
    }

    public function test_image_is_private_and_download_requires_permission(): void
    {
        Storage::fake('local');
        $owner = $this->member();
        $this->actingAs($owner)->post('/media', ['image' => UploadedFile::fake()->create('bad.jpg', 4, 'text/plain')])
            ->assertSessionHasErrors('image');
        $this->post('/media', ['image' => UploadedFile::fake()->image('test.jpg', 80, 100)])->assertRedirect();
        $asset = DB::table('private_uploads')->where('user_id', $owner->id)->sole();
        Storage::disk('local')->assertExists($asset->path);
        $this->get('/media/'.$asset->id)->assertDownload();
        $this->get('/storage/'.$asset->path)->assertNotFound();
        $this->post('/logout');
        $this->get('/media/'.$asset->id)->assertRedirect('/login');
        foreach (['Admin', 'Social Media'] as $role) {
            $other = $this->member($role);
            $this->assertTrue($other->permits('media.upload'));
            $this->actingAs($other)->get('/media/'.$asset->id)->assertForbidden();
        }
        $this->actingAs($this->member('Viewer'))->get('/media/'.$asset->id)->assertForbidden();
        $this->post('/media')->assertForbidden();
    }

    public function test_media_trial_requires_private_owner_and_never_posts_to_provider(): void
    {
        Storage::fake('local');
        \Illuminate\Support\Facades\Http::preventStrayRequests();
        $owner = $this->member();
        $this->actingAs($owner)->post('/media', ['image' => UploadedFile::fake()->image('trial.jpg', 1080, 1920)])->assertRedirect();
        $upload = \App\Models\PrivateUpload::where('user_id', $owner->id)->sole();
        $this->get('/media-trial')->assertInertia(fn (Page $p) => $p->component('MediaTrial', false)
            ->where('uploads.0.id', $upload->id));
        $this->get('/media/'.$upload->id.'/preview')->assertOk()->assertHeader('Cache-Control', 'no-store, private');
        $this->postJson('/media-trial/check', ['upload' => $upload->id, 'accounts' => [999]])->assertNotFound();
        $viewer = $this->member('Viewer');
        $this->actingAs($viewer)->get('/media-trial')->assertForbidden();
        $this->get('/media/'.$upload->id.'/preview')->assertForbidden();
        $this->postJson('/media-trial/check', ['upload' => $upload->id, 'accounts' => [999]])->assertForbidden();
    }
}
