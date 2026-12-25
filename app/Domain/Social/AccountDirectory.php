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

        return AccountPreferences::decorate(SocialAccount::query()
            ->join('social_provider_apps as app', 'app.id', '=', 'social_accounts.provider_app_id')
            ->leftJoin('social_auth_grants as g', 'g.id', '=', 'social_accounts.grant_id')
            ->whereIn('social_accounts.platform', array_keys($aliases))
            ->select(['social_accounts.id', 'username', 'social_accounts.platform', 'connection_status',
                'verified_at', 'token_expires_at', 'capabilities', 'social_accounts.scopes',
                'app.app_alias', 'g.grant_expires_at as grant_end', 'g.status as grant_state'])
            ->selectRaw("NULLIF(social_accounts.access_token_encrypted, '') IS NOT NULL as has_token")
            ->orderBy('username')->orderBy('social_accounts.id')
            ->get()->map(fn ($a) => AccountStatus::summary($a, $a->app_alias !== $aliases[$a->platform]))->all());
    }

    public function integrations(array $health): array
    {
        $checks = $health['checks'];
        $https = $checks['https'];
        $accounts = collect($this->accounts())->reject(fn ($a) => $a['previousLogin'] || $a['status'] === 'disconnected')
            ->map(fn ($a) => array_intersect_key($a, array_flip([
                'id', 'username', 'alias', 'brand', 'platform', 'status', 'verified', 'tokenStatus',
                'expires', 'grantExpires', 'manualAt', 'refreshable', 'automaticAt', 'automaticDue',
                'accessNotice', 'abilities', 'publication', 'publish',
            ])))->groupBy('platform');
        $platforms = [];
        foreach ([$this->instagram, $this->threads, $this->pages] as $provider) {
            $key = $provider::PLATFORM;
            $items = $accounts->get($key, collect());
            // registry() is read-only. appId() would create an application record.
            $review = \Illuminate\Support\Facades\DB::table('social_provider_apps')
                ->where($provider->registry())->value('review_status');
            $callback = $https['state'];
            if ($callback === 'problem' && ! empty($https['failed'])) {
                $callback = in_array($key, $https['failed'], true) ? 'problem' : 'ok';
            }
            $platforms[$key] = [
                'configuration' => $provider->enabled() ? 'ready'
                    : (config("social.$key.enabled") ? 'incomplete' : 'disabled'),
                'callback' => $callback,
                'review' => in_array($review, ['pending','submitted','approved','rejected'], true) ? $review : null,
                'connected' => $items->filter(fn ($a) => $a['verified'] && in_array($a['status'], ['connected_limited','connected_ready'], true))->count(),
                'accounts' => $items->values()->all(),
            ];
        }
        $platforms['tiktok'] = [
            'configuration' => 'deferred', 'callback' => null, 'review' => null, 'connected' => 0, 'accounts' => [],
        ];

        return [
            'time' => $health['time'], 'manual' => $health['manual'],
            'services' => array_intersect_key($checks, array_flip(['worker','scheduler','https'])),
            'connected' => array_sum(array_column($platforms, 'connected')),
            'platforms' => $platforms, 'autoPublish' => (bool) config('social.auto_publish'),
        ];
    }

    public function dashboard(): array
    {
        $enabled = [];
        foreach ([$this->instagram, $this->threads, $this->pages] as $provider) {
            $enabled[$provider::PLATFORM] = $provider->enabled();
        }

        return collect($this->accounts())
            ->reject(fn ($a) => $a['previousLogin'] || $a['status'] === 'disconnected')
            ->map(fn ($a) => ['configured' => $enabled[$a['platform']]] + array_intersect_key($a, array_flip([
                'id', 'username', 'alias', 'media', 'primary', 'platform', 'status', 'verified', 'expires', 'grantExpires',
                'manualAt', 'refreshable', 'automaticAt', 'automaticDue', 'accessNotice', 'publish',
            ])))->values()->all();
    }
}
