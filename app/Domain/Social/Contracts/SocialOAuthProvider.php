<?php

namespace App\Domain\Social\Contracts;

use App\Domain\Social\AccountDiscovery;

interface SocialOAuthProvider
{
    public function appId(): int;

    public function redirectUri(): string;

    public function usesPkce(): bool;

    public function authorizationUrl(string $state, ?string $challenge): string;

    public function exchange(#[\SensitiveParameter] string $code, #[\SensitiveParameter] ?string $verifier): string|AccountDiscovery;
}
