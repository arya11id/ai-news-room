<?php

namespace App\Domain\Social;

use App\Domain\Social\Providers\Facebook\FacebookPagesProvider;
use App\Models\SocialAccount;
use Illuminate\Support\Carbon;

final class AccountStatus
{
    public static function summary(SocialAccount $account, bool $previous): array
    {
        $now = now();
        $soon = $now->copy()->addDays(14);
        $expires = $account->token_expires_at;
        $grant = $account->grant_end ? Carbon::parse($account->grant_end) : null;
        $status = $account->connection_status;
        $token = match (true) {
            $status === 'disconnected' => 'disconnected',
            $status === 'revoked' => 'revoked',
            ! $account->has_token => 'missing',
            $expires && $expires->lte($now) => 'expired',
            $status === 'degraded' => 'unknown',
            $expires === null => 'no_expiry',
            $expires->lte($soon) => 'expiring',
            default => 'stored',
        };
        if (! in_array($status, ['revoked', 'disconnected'], true)) {
            if ($token === 'expired' || ($grant && $grant->lte($now))) {
                $status = 'expired';
            } elseif ($token === 'missing' || $account->grant_state !== 'active') {
                $status = 'degraded';
            }
        }
        $active = ! $previous && $account->verified_at && in_array($status, ['connected_limited', 'connected_ready'], true);
        $scopes = $active ? ($account->scopes ?? []) : [];
        $has = fn (array $permissions) => (bool) array_intersect($permissions, $scopes);
        $tasks = $active ? ($account->capabilities['tasks'] ?? []) : [];
        $page = $account->platform === 'facebook_page';
        $profile = match ($account->platform) {
            'instagram' => $has(['instagram_basic', 'instagram_business_basic']),
            'threads' => $has(['threads_basic']),
            'facebook_page' => $has(['pages_show_list']) && $has(['pages_read_engagement']),
        };
        $capability = $active ? ($account->capabilities['publish_capability'] ?? 'unknown') : 'unknown';
        $permission = match ($account->platform) {
            'instagram' => $has(['instagram_content_publish', 'instagram_business_content_publish']),
            'threads' => $has(['threads_content_publish']) || in_array($capability, ['allowed', 'exhausted'], true),
            'facebook_page' => $has(['pages_manage_posts']),
        };
        $publication = match (true) {
            $previous => 'previous',
            ! $active || ! $profile => 'connection',
            $capability === 'exhausted' => 'exhausted',
            ! $page && $capability === 'blocked' => 'blocked',
            ! $permission => 'permission_missing',
            $page && ! FacebookPagesProvider::hasPostingTasks($tasks) => 'task_missing',
            $page && ($account->capabilities['publish_capability'] ?? null) === 'blocked' => 'blocked',
            $status === 'connected_ready' && $capability === 'allowed' => 'allowed',
            default => 'unverified',
        };

        $threads = $account->platform === 'threads';
        $direct = $account->platform === 'instagram' && str_starts_with((string) $account->app_alias, 'ig-direct-');
        $issued = $account->capabilities['issued_at'] ?? null;
        $eligible = null;
        $automatic = null;
        if ($active && $expires && ($direct || ($threads && $grant)) && is_int($issued) && $issued > 0) {
            $first = Carbon::createFromTimestampUTC($issued)->addDay();
            $end = $grant && $grant->lt($expires) ? $grant : $expires;
            if ($first->lt($end)) {
                $eligible = $first;
                $window = $expires->copy()->subDays(14)->max($first);
                if ($window->lt($end)) {
                    $automatic = $window;
                }
            }
        }
        $notice = match (true) {
            $previous || $status === 'disconnected' => null,
            in_array($status, ['revoked', 'expired'], true), $token === 'missing', $account->grant_state !== 'active' => 'reconnect',
            $threads && (! $grant || ! $expires) => 'reconnect',
            $grant && $grant->lte($soon) => 'grant',
            $status === 'degraded' => 'verify',
            $token === 'expiring' => $automatic ? 'automatic' : 'renew',
            default => null,
        };

        return [
            'accessNotice' => $notice,
            'id' => $account->id, 'username' => $account->username, 'platform' => $account->platform,
            'tasks' => $tasks, 'previousLogin' => $previous, 'status' => $status,
            'tokenStatus' => $token,
            'verified' => $account->verified_at ? Carbon::parse($account->verified_at)->toISOString() : null,
            'expires' => $expires?->toISOString(), 'grantExpires' => $grant?->toISOString(),
            'authorizationSoon' => $active && $grant && $grant->lte($soon),
            'manualAt' => $threads ? $eligible?->toISOString() : null,
            'refreshable' => $threads && $eligible && $eligible->lte($now),
            'automaticAt' => $automatic?->toISOString(),
            'automaticDue' => $automatic && $automatic->lte($now),
            'abilities' => [
                'profile' => $profile,
                'insights' => match ($account->platform) {
                    'instagram' => $has(['instagram_manage_insights', 'instagram_business_manage_insights']),
                    'threads' => $has(['threads_manage_insights']),
                    'facebook_page' => $has(['read_insights']),
                },
                'publishPermission' => $permission,
            ],
            'publication' => $publication,
            'publish' => false,
        ];
    }
}
