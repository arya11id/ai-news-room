<?php

namespace App\Http\Controllers;

use App\Models\Role;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class TeamController extends Controller
{
    public function index(): Response
    {
        Gate::authorize('viewAny', User::class);

        return Inertia::render('Team', [
            'members' => User::with('roles')->orderBy('name')->get()->map(fn (User $user) => [
                ...$user->only('id', 'name', 'email', 'is_active'),
                'role' => $user->roles->first()?->name,
            ]),
            'roles' => array_keys(Role::GRANTS),
        ]);
    }

    public function update(Request $request, User $member): RedirectResponse
    {
        Gate::authorize('update', $member);
        $data = $request->validate([
            'role' => ['required_without:active', 'prohibits:active', Rule::in(array_keys(Role::GRANTS))],
            'active' => 'required_without:role|boolean',
        ]);
        DB::transaction(function () use ($request, $member, $data) {
            $actor = $request->user();
            User::whereIn('id', [$member->id, $actor->id])->orderBy('id')->lockForUpdate()->get();
            Gate::forUser($actor->fresh())->authorize('update', $member);
            if (isset($data['role'])) {
                $member->roles()->sync([Role::where('name', $data['role'])->where('guard_name', 'web')->sole()->id]);
                $action = 'team.role_changed';
            } else {
                $member->forceFill(['is_active' => $request->boolean('active')])->save();
                $action = $request->boolean('active') ? 'team.enabled' : 'team.disabled';
            }
            DB::table('sessions')->where('user_id', $member->id)->delete();
            DB::table('password_reset_tokens')->where('email', $member->email)->delete();
            DB::table('audit_logs')->insert([
                'actor_id' => $actor->id, 'subject_id' => $member->id, 'subject_type' => 'user',
                'action' => $action, 'payload' => json_encode($data, JSON_THROW_ON_ERROR), 'created_at' => now(),
            ]);
        });

        return redirect('/team')->with('notice', 'Akses diperbarui. Sesi anggota telah diakhiri.');
    }
}
