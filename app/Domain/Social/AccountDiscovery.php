<?php

namespace App\Domain\Social;

final readonly class AccountDiscovery
{
    public function __construct(
        public string $subject,
        #[\SensitiveParameter] public string $token,
        public ?int $expires,
        public array $scopes,
        public array $accounts,
        #[\SensitiveParameter] private array $pageTokens = [],
    ) {}

    public function only(array $choices): self
    {
        return new self($this->subject, $this->token, $this->expires, $this->scopes, $choices, array_intersect_key($this->pageTokens, $choices));
    }

    public function pageToken(string $id): string
    {
        return $this->pageTokens[$id] ?? throw new MetaFailure('invalid_token');
    }
}
