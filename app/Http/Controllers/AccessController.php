<?php

namespace App\Http\Controllers;

use App\Models\Role;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class AccessController extends Controller
{
    public function invite(Request $request): JsonResponse
    {
        Gate::authorize('viewAny', User::class);
        $request->merge(['email' => mb_strtolower((string) $request->string('email'))]);
        $data = $request->validate([
            'email' => 'required|email|max:191|unique:users',
            'role' => ['required', Rule::in(array_keys(Role::GRANTS))],
        ], ['email.unique' => 'Email ini sudah terdaftar.', 'email.email' => 'Periksa alamat email.']);
        $token = bin2hex(random_bytes(32));
        DB::transaction(function () use ($request, $data, $token) {
            $role = Role::where('name', $data['role'])->where('guard_name', 'web')->sole();
            DB::table('team_invites')->where('email', $data['email'])->whereNull('accepted_at')->update(['expires_at' => now()]);
            $id = DB::table('team_invites')->insertGetId([
                'email' => $data['email'], 'invited_by' => $request->user()->id, 'role_id' => $role->id,
                'token_hash' => hash('sha256', $token), 'expires_at' => now()->addDay(), 'created_at' => now(),
            ]);
            $this->audit('team.invited', $request->user()->id, 'invite', $id);
        });

        return response()->json(['token' => $token])->header('Cache-Control', 'no-store');
    }

    public function reset(Request $request, User $member): JsonResponse
    {
        Gate::authorize('update', $member);
        $token = bin2hex(random_bytes(32));
        DB::transaction(function () use ($request, $member, $token) {
            $target = User::lockForUpdate()->findOrFail($member->id);
            abort_unless($target->is_active, 403);
            DB::table('password_reset_tokens')->upsert([
                'email' => $target->email, 'token' => hash('sha256', $token), 'created_at' => now(),
            ], ['email']);
            $this->audit('team.reset_requested', $request->user()->id, 'user', $target->id);
        });

        return response()->json(['token' => $token])->header('Cache-Control', 'no-store');
    }

    public function redeem(Request $request): RedirectResponse
    {
        $data = $request->validate(['token' => 'required|string|size:64', 'password' => 'required|string|min:12|max:72']);
        $digest = hash('sha256', $data['token']);
        DB::transaction(function () use ($request, $data, $digest) {
            $invite = DB::table('team_invites')->where('token_hash', $digest)->whereNull('accepted_at')
                ->where('expires_at', '>', now())->lockForUpdate()->first();
            if ($invite && User::find($invite->invited_by)?->permits('team.manage')
                && ! User::whereEmail($invite->email)->exists()) {
                $name = $request->validate(['name' => 'required|string|max:191'])['name'];
                $member = User::forceCreate([
                    'name' => $name, 'email' => $invite->email, 'password' => $data['password'], 'is_active' => true,
                ]);
                $member->roles()->attach($invite->role_id);
                DB::table('team_invites')->where('id', $invite->id)->update(['accepted_at' => now()]);
                $this->audit('team.joined', $member->id, 'invite', $invite->id);

                return;
            }

            $email = DB::table('password_reset_tokens')->where('token', $digest)->value('email');
            $member = $email ? User::whereEmail($email)->where('is_active', true)->lockForUpdate()->first() : null;
            if (! $member || ! DB::table('password_reset_tokens')->where('email', $email)
                ->where('token', $digest)->where('created_at', '>', now()->subMinutes(30))->delete()) {
                throw ValidationException::withMessages(['token' => 'Tautan tidak berlaku. Minta tautan baru kepada admin.']);
            }
            $member->forceFill(['password' => $data['password']])->save();
            DB::table('sessions')->where('user_id', $member->id)->delete();
            $this->audit('team.password_changed', $member->id, 'user', $member->id);
        });

        return redirect('/login')->with('notice', 'Kata sandi tersimpan. Silakan masuk.');
    }

    private function audit(string $action, int $actor, string $type, int $subject): void
    {
        DB::table('audit_logs')->insert([
            'actor_id' => $actor, 'action' => $action, 'subject_type' => $type, 'subject_id' => $subject,
            'payload' => '{}', 'created_at' => now(),
        ]);
    }
}
