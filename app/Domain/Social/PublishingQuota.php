<?php

namespace App\Domain\Social;

final class PublishingQuota
{
    public static function check(callable $read): string
    {
        try {
            $response = $read();
        } catch (MetaFailure $e) {
            return match ($e->reason) {
                'missing_permissions' => 'blocked',
                'invalid_token' => throw $e,
                default => 'unknown',
            };
        }

        $used = $response['data'][0]['quota_usage'] ?? null;
        $total = $response['data'][0]['config']['quota_total'] ?? null;
        if (! is_int($used) || $used < 0 || ! is_int($total) || $total < 1) {
            return 'unknown';
        }

        return $used < $total ? 'allowed' : 'exhausted';
    }
}
