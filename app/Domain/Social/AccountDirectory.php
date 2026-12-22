<?php

namespace App\Domain\Social;

use App\Domain\Social\Providers\Facebook\FacebookPagesProvider;
use App\Domain\Social\Providers\Instagram\InstagramOAuthProvider;
use App\Domain\Social\Providers\Threads\ThreadsOAuthProvider;
use App\Models\SocialAccount;

final class AccountDirectory
{
    public function __construct(private InstagramOAuthProvider $instagram, private ThreadsOAuthProvider $threads, private FacebookPagesProvider $pages) {}

    public function accounts(): array
    {
        $providers = [$this->instagram, $this->threads, $this->pages];
        $aliases = [];
        foreach ($providers as $provider) {
            $aliases[$provider::PLATFORM] = $provider->registry()['app_alias'];
        }

        return SocialAccount::query()
            ->join('social_provider_apps as app', 'app.id', '=', 'social_accounts.provider_app_id')
            ->leftJoin('social_auth_grants as g', 'g.id', '=', 'social_accounts.grant_id')
            ->whereIn('social_accounts.platform', array_keys($aliases))
            ->select(['social_accounts.id', 'username', 'social_accounts.platform', 'connection_status',
                'verified_at', 'token_expires_at', 'capabilities', 'social_accounts.scopes',
                'app.app_alias', 'g.grant_expires_at as grant_end', 'g.status as grant_state'])
            ->selectRaw("NULLIF(social_accounts.access_token_encrypted, '') IS NOT NULL as has_token")
            ->orderBy('username')->orderBy('social_accounts.id')
            ->get()->map(fn ($a) => AccountStatus::summary($a, $a->app_alias !== $aliases[$a->platform]))->all();
    }
}
