<?php

namespace App\Jobs;

use App\Domain\Social\Providers\Instagram\InstagramLoginProvider;
use App\Domain\Social\Providers\Instagram\InstagramOAuthProvider;
use App\Domain\Social\Providers\MetaProvider;
use App\Domain\Social\Providers\Threads\ThreadsOAuthProvider;
use App\Domain\Social\SocialAccounts;
use App\Models\SocialAccount;
use App\Models\SocialAuthGrant;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Cache;

class RefreshSocialToken implements ShouldBeUnique, ShouldQueue
{
    use Queueable;

    public int $uniqueFor = 3600;

    public string $platform = 'threads';

    public function __construct(public int $accountId, string $platform = 'threads')
    {
        $this->platform = $platform;
    }

    public function uniqueId(): string
    {
        return (string) $this->accountId;
    }

    private static function due(MetaProvider $provider)
    {
        $app = $provider->appId();
        $grant = SocialAuthGrant::select('id')->where('provider_app_id', $app)->where('status', 'active');
        if ($provider instanceof ThreadsOAuthProvider) {
            $grant->where('grant_expires_at', '>', now());
        }

        return SocialAccount::where('platform', $provider::PLATFORM)
            ->where('provider_app_id', $app)
            ->whereIn('grant_id', $grant)
            ->whereNotNull('access_token_encrypted')
            ->whereIn('connection_status', ['connected_limited', 'connected_ready', 'degraded'])
            ->where('token_expires_at', '>', now())
            ->where('token_expires_at', '<=', now()->addDays(14));
    }

    public static function enqueue(MetaProvider $provider): void
    {
        if (($provider instanceof ThreadsOAuthProvider || $provider instanceof InstagramLoginProvider) && $provider->enabled()) {
            foreach (self::due($provider)->select('id')->lazyById() as $account) {
                self::dispatch($account->id, $provider::PLATFORM)->onConnection('redis')->onQueue('default');
            }
        }
    }

    public function handle(ThreadsOAuthProvider $threads, InstagramOAuthProvider $instagram): void
    {
        $provider = $this->platform === 'threads' ? $threads : $instagram;
        if ($provider::PLATFORM !== $this->platform || ! ($provider instanceof ThreadsOAuthProvider || $provider instanceof InstagramLoginProvider) || ! $provider->enabled()) {
            return;
        }
        Cache::lock($this->platform.'-refresh:'.$this->accountId, 45)->get(function () use ($provider) {
            $account = self::due($provider)->find($this->accountId);
            $issued = $account?->capabilities['issued_at'] ?? null;
            if (is_int($issued) && $issued > 0 && $issued <= now()->subDay()->timestamp) {
                (new SocialAccounts($provider))->verify(null, $account, true);
            }
        });
    }
}
