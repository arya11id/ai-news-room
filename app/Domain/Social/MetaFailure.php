<?php

namespace App\Domain\Social;

final class MetaFailure extends \RuntimeException
{
    public function __construct(public readonly string $reason)
    {
        parent::__construct('Social connection failed');
    }
}
