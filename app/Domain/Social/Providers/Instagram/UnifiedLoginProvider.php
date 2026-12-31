<?php

namespace App\Domain\Social\Providers\Instagram;

use App\Domain\Social\AccountDiscovery;
use App\Domain\Social\MetaFailure;
use App\Domain\Social\PublishingQuota;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;

final class UnifiedLoginProvider extends InstagramOAuthProvider
{
    protected const ALIAS = 'ig-unified-';

    protected function validSettings(array $settings): bool
    {
        return filled($settings['redirect_uri'] ?? null)
            && preg_match('/^[1-9]\d{0,30}\z/', (string) $settings['unified_id'])
            && preg_match('/^v[1-9]\d*\.0\z/', (string) $settings['version']);
    }

    public function authorizationUrl(string $state, ?string $challenge): string
    {
        return 'https://www.facebook.com/dialog/oauth?'.http_build_query([
            'client_id' => config('social.instagram.app_id'),
            'config_id' => config('social.instagram.unified_id'),
            'display' => 'popup', 'override_default_response_type' => 'true',
            'redirect_uri' => $this->redirectUri(), 'response_type' => 'code',
            'state' => $state, 'prompt' => 'login',
        ], '', '&', PHP_QUERY_RFC3986);
    }

    private function graph(string $path, #[\SensitiveParameter] array $params, #[\SensitiveParameter] ?string $token = null): array
    {
        $client = Http::acceptJson()->withoutRedirecting()->connectTimeout(4)->timeout(10);
        if ($token !== null) {
            $client->withToken($token);
        }
        try {
            $response = $client->get('https://graph.facebook.com/'.config('social.instagram.version').'/'.$path, $params);
            $data = json_decode($response->body(), true, 512, JSON_BIGINT_AS_STRING);
        } catch (ConnectionException) {
            throw new MetaFailure('unavailable');
        }
        if (! $response->successful() || ! is_array($data) || isset($data['error'])) {
            throw new MetaFailure(match ($data['error']['code'] ?? null) {
                190 => 'invalid_token', 10, 200 => 'missing_permissions', default => 'unavailable',
            });
        }

        return $data;
    }

    public function exchange(#[\SensitiveParameter] string $code, #[\SensitiveParameter] ?string $verifier): AccountDiscovery
    {
        $result = $this->graph('oauth/access_token', [
            'client_id' => config('social.instagram.app_id'), 'client_secret' => config('social.instagram.secret'),
            'code' => $code, 'redirect_uri' => $this->redirectUri(),
        ]);
        $token = $result['access_token'] ?? null;
        $ttl = $result['expires_in'] ?? 0;
        if (! is_string($token) || blank($token) || ! is_int($ttl) || $ttl < 0) {
            throw new MetaFailure('invalid_token');
        }

        return $this->inspect($token, $ttl === 0 ? 0 : now()->timestamp + $ttl);
    }

    public function publishingQuota(string $id, #[\SensitiveParameter] string $token): string
    {
        return PublishingQuota::check(fn () => $this->graph(
            $id.'/content_publishing_limit', ['fields' => 'quota_usage,config'], $token
        ));
    }

    public function inspect(#[\SensitiveParameter] string $token, int $expires): AccountDiscovery
    {
        if ($expires !== 0 && $expires <= now()->timestamp) {
            throw new MetaFailure('expired');
        }
        $me = $this->graph('me', ['fields' => 'client_business_id'], $token);
        $business = (string) ($me['client_business_id'] ?? '');
        if (! ctype_digit($business)) {
            throw new MetaFailure('invalid_identity');
        }
        $accounts = [];
        $params = ['fields' => 'id,username', 'limit' => 100];
        for ($i = 0; $i < 5; $i++) {
            $page = $this->graph('me/assigned_instagram_accounts', $params, $token);
            foreach ($page['data'] ?? [] as $profile) {
                $id = (string) ($profile['id'] ?? '');
                $username = $profile['username'] ?? null;
                if (ctype_digit($id) && is_string($username) && preg_match('/^[a-zA-Z0-9._]{1,64}\z/', $username)) {
                    $accounts[$id] = compact('id', 'username');
                }
            }
            if (empty($page['paging']['next'])) {
                break;
            }
            $params['after'] = $page['paging']['cursors']['after'] ?? null;
            if (! is_string($params['after']) || $i === 4) {
                throw new MetaFailure('pagination');
            }
        }

        $permissions = $this->graph('me/permissions', [], $token);
        $scopes = collect($permissions['data'] ?? [])->whereStrict('status', 'granted')
            ->pluck('permission')->filter(fn ($scope) => is_string($scope))->values()->all();
        if (! in_array('instagram_basic', $scopes, true)) {
            throw new MetaFailure('missing_permissions');
        }

        return new AccountDiscovery($business, $token, $expires ?: null, $scopes, $accounts);
    }
}
