<?php

namespace App\Domain\Social;

use App\Domain\Social\Providers\Facebook\FacebookPagesProvider;
use App\Domain\Social\Providers\MetaProvider;
use App\Domain\Social\Providers\Instagram\InstagramLoginProvider;
use App\Domain\Social\Providers\Threads\ThreadsOAuthProvider;
use App\Domain\Social\Providers\Instagram\UnifiedLoginProvider;
use App\Models\SocialAccount;
use App\Models\SocialAuthGrant;
use App\Models\User;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Support\Facades\DB;

final class SocialAccounts
{
    public function __construct(private MetaProvider $provider) {}

    public function event(?User $actor, string $event, ?SocialAccount $account = null, ?string $reason = null): void
    {
        DB::table('social_connection_events')->insert([
            'social_account_id' => $account?->id, 'user_id' => $actor?->id, 'event_type' => $event, 'error_code' => $reason,
            'metadata' => json_encode(['platform' => $this->provider::PLATFORM]), 'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    public function save(User $actor, #[\SensitiveParameter] AccountDiscovery $result, array $ids, ?int $target): void
    {
        DB::transaction(function () use ($actor, $result, $ids, $target) {
            $app = $this->provider->appId();
            DB::table('social_provider_apps')->where('id', $app)->lockForUpdate()->first();
            abort_if($result->expires !== null && $result->expires <= now()->timestamp, 410);
            $identity = ['provider_app_id' => $app, 'user_id' => $actor->id, 'provider_user_id' => $result->subject];
            $grant = SocialAuthGrant::where($identity)->first() ?? (new SocialAuthGrant)->forceFill($identity);
            if ($this->provider instanceof ThreadsOAuthProvider) {
                $grant->grant_expires_at = now()->addDays(90);
            }
            $expiry = $result->expires === null ? null : now()->setTimestamp($result->expires);
            $isPage = $this->provider instanceof FacebookPagesProvider;
            if ($isPage) {
                $grant->access_token_encrypted = $result->token;
            }
            $grant->forceFill(['scopes' => $result->scopes, 'status' => 'active', 'expires_at' => $expiry])->save();
            foreach ($ids as $id) {
                abort_unless(is_string($id) && isset($result->accounts[$id]), 400);
                $key = ['provider_app_id' => $app, 'platform' => $this->provider::PLATFORM, 'platform_account_id' => $id];
                $account = SocialAccount::withTrashed()->where($key)->lockForUpdate()->first();
                abort_if($target ? $account?->id !== $target : ($account && ! $account->trashed() && $account->connection_status !== 'disconnected'), 409);
                $account ??= new SocialAccount;
                $event = $account->exists ? 'reconnected' : 'connected';
                $old = $account->grant_id;
                $account->forceFill($key + [
                    'grant_id' => $grant->id, 'username' => $result->accounts[$id]['username'],
                    'display_name' => $isPage ? $result->accounts[$id]['username'] : null,
                    'access_token_encrypted' => $isPage ? $result->pageToken($id) : $result->token, 'refresh_token_encrypted' => null,
                    'scopes' => $result->scopes, 'token_expires_at' => $expiry,
                    'connection_status' => 'connected_limited', 'capabilities' => ['publish_capability' => 'unknown']
                        + ($isPage ? ['tasks' => $result->accounts[$id]['tasks']] : [])
                        + ($this->provider instanceof ThreadsOAuthProvider || $this->provider instanceof InstagramLoginProvider ? ['issued_at' => now()->timestamp] : []),
                    'verified_at' => now(), 'disconnected_at' => null, 'deleted_at' => null,
                ])->save();
                if ($old && $old !== $grant->id) {
                    $this->release($old);
                }
                $this->event($actor, $event, $account);
            }
        });
    }

    private function release(int $grant): void
    {
        if (! SocialAccount::where('grant_id', $grant)->where('connection_status', '!=', 'disconnected')->exists()) {
            SocialAuthGrant::whereKey($grant)->update(['status' => 'disconnected', 'access_token_encrypted' => null, 'refresh_token_encrypted' => null]);
        }
    }

    public function disconnect(User $actor, SocialAccount $account): void
    {
        DB::transaction(function () use ($actor, $account) {
            DB::table('social_provider_apps')->where('id', $account->provider_app_id)->lockForUpdate()->first();
            $account = SocialAccount::lockForUpdate()->findOrFail($account->id);
            if ($account->connection_status === 'disconnected') {
                return;
            }
            $account->forceFill(['connection_status' => 'disconnected', 'disconnected_at' => now(),
                'access_token_encrypted' => null, 'refresh_token_encrypted' => null, 'token_expires_at' => null,
                'scopes' => [], 'capabilities' => ['publish_capability' => 'blocked']])->save();
            if ($account->grant_id) {
                $this->release($account->grant_id);
            }
            AccountPreferences::clearPrimary($account);
            $this->event($actor, 'disconnected', $account);
        });
    }

    public function diagnose(SocialAccount $account): void
    {
        $this->inspect($account, false, true);
    }

    private function inspect(SocialAccount $account, bool $refresh, bool $diagnostic = false, ?bool &$canPost = null): AccountDiscovery
    {
        $grant = SocialAuthGrant::where('provider_app_id', $account->provider_app_id)
            ->where('status', 'active')->find($account->grant_id);
        if (! $grant || $account->connection_status === 'revoked') {
            throw new MetaFailure('invalid_token');
        }
        $token = $account->access_token_encrypted;
        if (! $token) {
            throw new MetaFailure('invalid_token');
        }
        $expires = $account->token_expires_at?->timestamp ?? 0;
        if ($diagnostic && ($account->token_expires_at?->isPast() || ($grant->grant_expires_at && now()->gte($grant->grant_expires_at)) || $account->connection_status === 'expired')) {
            throw new MetaFailure('expired');
        }
        if ($this->provider instanceof ThreadsOAuthProvider) {
            if ($expires <= now()->timestamp || ! $grant->grant_expires_at || now()->gte($grant->grant_expires_at)) {
                throw new MetaFailure('expired');
            }
        }
        if ($this->provider instanceof FacebookPagesProvider) {
            if (! $grant->access_token_encrypted) {
                throw new MetaFailure('invalid_token');
            }
            $canPost = $this->provider->checkPage($account->platform_account_id, $token);
            $result = $this->provider->inspect($grant->access_token_encrypted, $expires);
        } elseif ($refresh) {
            abort_unless($this->provider instanceof ThreadsOAuthProvider || $this->provider instanceof InstagramLoginProvider, 404);
            abort_unless(in_array($account->connection_status, ['connected_limited', 'connected_ready', 'degraded'], true), 409);
            if ($expires <= now()->timestamp) {
                throw new MetaFailure('expired');
            }
            abort_if(($account->capabilities['issued_at'] ?? PHP_INT_MAX) > now()->subDay()->timestamp, 409);
            $result = $this->provider->refresh($token);
        } else {
            $result = $this->provider->inspect($token, $expires);
        }
        if (! isset($result->accounts[$account->platform_account_id]) || $grant->provider_user_id !== $result->subject) {
            throw new MetaFailure('identity_changed');
        }
        return $result;
    }

    public function verify(?User $actor, SocialAccount $account, bool $refresh = false): bool
    {
        abort_if($account->connection_status === 'disconnected', 409);
        $quotaProvider = $this->provider instanceof UnifiedLoginProvider || $this->provider instanceof ThreadsOAuthProvider;
        $quota = 'unknown';
        $canPost = null;
        $reason = null;
        $result = null;
        try {
            $discovery = $this->inspect($account, $refresh, canPost: $canPost);
            if ($quotaProvider) {
                abort_unless($account->platform === $this->provider::PLATFORM, 409);
                $quota = $this->provider instanceof UnifiedLoginProvider && ! in_array('instagram_content_publish', $discovery->scopes, true)
                    ? 'blocked'
                    : $this->provider->publishingQuota($account->platform_account_id, $discovery->token);
            }
            $result = $discovery;
        } catch (MetaFailure $e) {
            $reason = $e->reason;
        } catch (DecryptException) {
            $reason = 'decrypt_failed';
        }

        return DB::transaction(function () use ($account, $actor, $reason, $result, $refresh, $canPost, $quotaProvider, $quota) {
            DB::table('social_provider_apps')->where('id', $account->provider_app_id)->lockForUpdate()->first();
            $fresh = SocialAccount::lockForUpdate()->findOrFail($account->id);
            abort_unless($account->getRawOriginal('access_token_encrypted') === $fresh->getRawOriginal('access_token_encrypted'), 409);
            // A delayed provider failure must not undo a concurrent revocation or reconnect.
            abort_unless($fresh->grant_id === $account->grant_id
                && $fresh->connection_status === $account->connection_status, 409);
            if (! $reason) {
                $activeGrant = SocialAuthGrant::whereKey($fresh->grant_id)->where('status', 'active')
                    ->where('provider_user_id', $result->subject)->lockForUpdate()->first();
                abort_unless($activeGrant && $fresh->platform_account_id === $account->platform_account_id
                    && $fresh->provider_app_id === $activeGrant->provider_app_id, 409);
                if ($quotaProvider && (($activeGrant->grant_expires_at && now()->gte($activeGrant->grant_expires_at))
                    || ($result->expires !== null && $result->expires <= now()->timestamp))) {
                    $reason = 'expired';
                    $quota = 'unknown';
                }
            }
            $fresh->connection_status = match ($reason) {
                null => 'connected_limited','expired' => 'expired','invalid_token' => 'revoked',default => 'degraded',
            };
            if (! $reason) {
                if ($refresh) {
                    $fresh->access_token_encrypted = $result->token;
                    $fresh->token_expires_at = now()->setTimestamp($result->expires);
                    $fresh->capabilities = array_merge($fresh->capabilities, ['issued_at' => now()->timestamp]);
                    SocialAuthGrant::whereKey($fresh->grant_id)->update(['expires_at' => $fresh->token_expires_at]);
                }
                $fresh->verified_at = now();
                if ($this->provider instanceof FacebookPagesProvider) {
                    $page = $result->accounts[$account->platform_account_id];
                    $fresh->display_name = $page['username'];
                    $fresh->capabilities = array_merge($fresh->capabilities, ['tasks' => $page['tasks']]);
                }
                $fresh->username = $result->accounts[$account->platform_account_id]['username'];
                $fresh->scopes = $result->scopes;
            }
            if ($this->provider instanceof FacebookPagesProvider) {
                $capability = 'unknown';
                if ($result) {
                    $grant = SocialAuthGrant::lockForUpdate()->findOrFail($fresh->grant_id);
                    abort_unless($fresh->platform === 'facebook_page'
                        && $fresh->platform_account_id === $account->platform_account_id
                        && $grant->status === 'active'
                        && hash_equals($result->token, (string) $grant->access_token_encrypted), 409);
                    if ($fresh->token_expires_at?->isPast()
                        || ($grant->expires_at && now()->gte($grant->expires_at))
                        || ($grant->grant_expires_at && now()->gte($grant->grant_expires_at))) {
                        $fresh->connection_status = 'expired';
                        $reason = 'expired';
                    } elseif (! in_array('pages_manage_posts', $result->scopes, true)
                        || ! FacebookPagesProvider::hasPostingTasks($page['tasks']) || $canPost === false) {
                        $capability = 'blocked';
                    } elseif ($canPost === true) {
                        $capability = 'allowed';
                        $fresh->connection_status = 'connected_ready';
                    }
                }
            }
            if ($quotaProvider || $this->provider instanceof FacebookPagesProvider) {
                if ($quotaProvider) {
                    $capability = $quota;
                    if (! $reason && $quota === 'allowed') {
                        $fresh->connection_status = 'connected_ready';
                    }
                }
                $fresh->capabilities = array_merge($fresh->capabilities ?? [], ['publish_capability' => $capability]);
                DB::table('social_capability_checks')->upsert([[
                    'social_account_id' => $fresh->id, 'capability' => 'publish', 'status' => $capability,
                    'checked_at' => now(), 'created_at' => now(), 'updated_at' => now(),
                    'metadata' => json_encode($quotaProvider ? ['method' => 'publishing_quota'] : ['method' => 'graph_read', 'can_post' => $canPost]),
                ]], ['social_account_id', 'capability'], ['status', 'checked_at', 'metadata', 'updated_at']);
            }
            $fresh->save();
            $this->event($actor, $refresh ? ($reason ? 'refresh_failed' : 'refreshed') : ($reason ? 'verify_failed' : 'verified'), $fresh, $reason);

            return ! $reason;
        });
    }
}
