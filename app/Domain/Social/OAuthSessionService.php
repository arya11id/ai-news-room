<?php

namespace App\Domain\Social;

use App\Models\SocialAccount;
use App\Models\User;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

final class OAuthSessionService
{
    public function start(User $user, string $sessionId, int $providerId, string $redirect, #[\SensitiveParameter] ?string $verifier = null): string
    {
        $this->authorize($user, $sessionId, $providerId, $redirect);
        $state = bin2hex(random_bytes(32));
        DB::table('social_oauth_sessions')->insert([
            'public_id' => Str::uuid(),
            'user_id' => $user->id,
            'provider_app_id' => $providerId,
            'session_hash' => hash('sha256', $sessionId),
            'redirect_uri' => $redirect,
            'state_hash' => hash('sha256', $state),
            'pkce_verifier_encrypted' => $verifier === null ? null : Crypt::encryptString($verifier),
            'return_to' => '/',
            'expires_at' => now()->addMinutes(10),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return $state;
    }

    public function consume(User $user, string $sessionId, int $providerId, string $redirect, #[\SensitiveParameter] string $state): ?string
    {
        $this->authorize($user, $sessionId, $providerId, $redirect);

        return DB::transaction(function () use ($user, $sessionId, $providerId, $redirect, $state) {
            $row = DB::table('social_oauth_sessions')->where([
                'user_id' => $user->id,
                'provider_app_id' => $providerId,
                'session_hash' => hash('sha256', $sessionId),
                'redirect_uri' => $redirect,
                'state_hash' => hash('sha256', $state),
            ])->whereNull('consumed_at')->lockForUpdate()->first();
            abort_unless($row, 400);
            abort_if(now()->gte($row->expires_at), 410);
            DB::table('social_oauth_sessions')->where('id', $row->id)->update([
                'consumed_at' => now(), 'updated_at' => now(), 'pkce_verifier_encrypted' => null,
            ]);

            return $row->pkce_verifier_encrypted === null ? null : Crypt::decryptString($row->pkce_verifier_encrypted);
        });
    }

    private function authorize(User $user, string $sessionId, int $providerId, string $redirect): void
    {
        abort_unless($user->can('connect', SocialAccount::class), 403);
        $platform = DB::table('social_provider_apps')->where('id', $providerId)->value('platform');
        $base = config('social.public_base');
        $path = config('social.paths')[$platform] ?? null;
        abort_unless($sessionId !== '' && $path && is_string($base)
            && preg_match('~^https://[a-z0-9.-]+\z~', $base)
            && in_array(parse_url($base, PHP_URL_HOST), config('social.hosts'), true)
            && hash_equals($base.$path, $redirect), 400);
    }
}
