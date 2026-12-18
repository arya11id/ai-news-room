<?php

namespace Tests\Fakes;

use App\Domain\Social\Contracts\SocialOAuthProvider;

class FakeOAuthProvider implements SocialOAuthProvider
{
    public int $exchanges = 0;

    private ?string $challenge = null;

    public function __construct(private int $id, private bool $pkce) {}

    public function appId(): int
    {
        return $this->id;
    }

    public function redirectUri(): string
    {
        return 'https://callback.example.test/oauth/instagram/callback';
    }

    public function usesPkce(): bool
    {
        return $this->pkce;
    }

    public function authorizationUrl(string $state, ?string $challenge): string
    {
        $this->challenge = $challenge;

        return 'https://login.example.test/authorize?'.http_build_query([
            'state' => $state, 'code_challenge' => $challenge,
        ]);
    }

    public function exchange(#[\SensitiveParameter] string $code, #[\SensitiveParameter] ?string $verifier): string
    {
        $this->exchanges++;
        $challenge = $verifier === null ? null : rtrim(strtr(base64_encode(hash('sha256', $verifier, true)), '+/', '-_'), '=');
        abort_unless($code === 'fixture-code' && $this->challenge === $challenge && $this->pkce === ($verifier !== null), 400);

        return 'fixture-subject';
    }
}
