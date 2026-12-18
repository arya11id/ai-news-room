<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class TeamAccessTest extends TestCase
{
    public function test_invite_and_reset_are_single_use_and_only_admin_can_issue_them(): void
    {
        $admin = $this->member();
        $viewer = $this->member('Viewer');
        $invite = ['email' => 'new@example.test', 'role' => 'Viewer'];
        $this->actingAs($viewer)->postJson('/team/invites', $invite)->assertForbidden();
        $this->postJson('/team/'.$admin->id.'/reset')->assertForbidden();
        $token = $this->actingAs($admin)->postJson('/team/invites', $invite)->assertOk()->json('token');
        $this->assertSame(hash('sha256', $token), DB::table('team_invites')
            ->where('email', $invite['email'])->where('invited_by', $admin->id)->value('token_hash'));
        $data = ['token' => $token, 'name' => 'Fixture', 'password' => 'one-use-fixture'];
        $this->actingAsGuest()->post('/access', $data)->assertRedirect('/login');
        $this->post('/access', $data)->assertSessionHasErrors('token');
        $new = User::whereEmail($invite['email'])->sole();
        $this->assertTrue($new->is_active);
        $this->assertSame('Viewer', $new->roles->sole()->name);
        $reset = $this->actingAs($admin)->postJson('/team/'.$new->id.'/reset')->assertOk()->json('token');
        $data = ['token' => $reset, 'password' => 'changed-fixture'];
        $this->actingAsGuest()->post('/access', $data)->assertRedirect('/login');
        $this->assertTrue(Hash::check($data['password'], $new->fresh()->password));
        $this->post('/access', $data)->assertSessionHasErrors('token');
        $this->assertStringNotContainsString($token, DB::table('audit_logs')->get()->toJson());
    }

    public function test_expired_invite_cannot_create_a_user(): void
    {
        $invite = ['email' => 'expired@example.test', 'role' => 'Viewer'];
        $token = $this->actingAs($this->member())->postJson('/team/invites', $invite)->json('token');
        $this->travel(25)->hours();
        $this->actingAsGuest()->post('/access', ['token' => $token, 'name' => 'Fixture', 'password' => 'one-use-fixture'])
            ->assertSessionHasErrors('token');
        $this->assertDatabaseMissing('users', ['email' => $invite['email']]);
    }

    public function test_database_rejects_an_orphaned_role(): void
    {
        $this->expectException(QueryException::class);
        DB::table('user_roles')->insert(['role_id' => -1, 'user_id' => -1]);
    }
}
