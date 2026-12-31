<?php

namespace App\Domain\Pipeline;

interface AgentRuntime
{
    public function available(): bool;
    public function version(): string;
    public function generate(string $role, string $stage, string $schema, array $context): array;
}
