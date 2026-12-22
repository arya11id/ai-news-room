<?php

namespace App\Domain\Social;

use App\Domain\Social\Contracts\SocialOAuthProvider;
use App\Models\User;

final class SocialOAuthManager
{
    public function __construct(private OAuthSessionService $sessions) {}

    public function begin(SocialOAuthProvider $provider, User $actor, string $session): string
    {
        $verifier = $provider->usesPkce() ? bin2hex(random_bytes(32)) : null;
        $state = $this->sessions->start($actor, $session, $provider->appId(), $provider->redirectUri(), $verifier);
        $challenge = $verifier === null ? null : rtrim(strtr(base64_encode(hash('sha256', $verifier, true)), '+/', '-_'), '=');

        return $provider->authorizationUrl($state, $challenge);
    }

    public function resolveIdentity(
        SocialOAuthProvider $provider,
        User $actor,
        string $session,
        #[\SensitiveParameter] string $state,
        #[\SensitiveParameter] ?string $code,
    ): string|AccountDiscovery {
        $verifier = $this->sessions->consume($actor, $session, $provider->appId(), $provider->redirectUri(), $state);
        abort_if(blank($code) || ($provider->usesPkce() && ! $verifier), 400);

        return $provider->exchange($code, $verifier);
    }
}
