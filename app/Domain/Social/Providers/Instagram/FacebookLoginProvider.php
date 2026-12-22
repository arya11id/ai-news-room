<?php

namespace App\Domain\Social\Providers\Instagram;

use App\Domain\Social\AccountDiscovery;
use App\Domain\Social\MetaFailure;
use Illuminate\Support\Facades\Http;

final class FacebookLoginProvider extends InstagramOAuthProvider
{
    private const REQUIRED = ['instagram_basic', 'pages_show_list', 'pages_read_engagement'];

    protected const ALIAS = 'fb-business-';

    protected function validSettings(array $ig): bool
    {
        return preg_match('/^[1-9]\d{0,30}\z/', (string) $ig['config_id'])
            && preg_match('/^v[1-9]\d*\.0\z/', (string) $ig['version']);
    }

    public function authorizationUrl(string $state, ?string $challenge): string
    {
        $ig = config('social.instagram');

        return 'https://www.facebook.com/'.$ig['version'].'/dialog/oauth?'.http_build_query([
            'client_id' => $ig['app_id'], 'config_id' => $ig['config_id'], 'redirect_uri' => $this->redirectUri(),
            'state' => $state, 'response_type' => 'code', 'display' => 'page',
        ], '', '&', PHP_QUERY_RFC3986);
    }

    private function graph(string $path, #[\SensitiveParameter] array $params, #[\SensitiveParameter] ?string $token = null): array
    {
        $url = 'https://graph.facebook.com/'.config('social.instagram.version').'/'.$path;
        $client = Http::acceptJson()->withoutRedirecting()->connectTimeout(4)->timeout(10);
        try {
            $res = $token === null ? $client->asForm()->post($url, $params) : $client->withToken($token)->get($url, $params);
        } catch (\Throwable) {
            throw new MetaFailure('unavailable');
        }
        $json = $res->json();
        if (! $res->successful() || ! is_array($json) || isset($json['error'])) {
            throw new MetaFailure(match ($json['error']['code'] ?? null) {
                190 => 'invalid_token',10,200 => 'missing_permissions',default => 'unavailable',
            });
        }

        return $json;
    }

    public function exchange(#[\SensitiveParameter] string $code, #[\SensitiveParameter] ?string $verifier): AccountDiscovery
    {
        $token = $this->graph('oauth/access_token', [
            'client_id' => config('social.instagram.app_id'), 'client_secret' => config('social.instagram.secret'),
            'redirect_uri' => $this->redirectUri(), 'code' => $code,
        ]);
        if (! is_string($token['access_token'] ?? null) || blank($token['access_token']) || ! is_int($token['expires_in'] ?? null) || $token['expires_in'] <= 0) {
            throw new MetaFailure('invalid_token');
        }

        return $this->inspect($token['access_token'], now()->timestamp + $token['expires_in']);
    }

    public function inspect(#[\SensitiveParameter] string $token, int $expires): AccountDiscovery
    {
        if ($expires <= now()->timestamp) {
            throw new MetaFailure('expired');
        }
        $subject = $this->graph('me', ['fields' => 'id'], $token)['id'] ?? null;
        if (! is_string($subject) || ! ctype_digit($subject)) {
            throw new MetaFailure('invalid_identity');
        }
        $permissions = $this->graph('me/permissions', [], $token);
        $scopes = collect($permissions['data'] ?? [])->whereStrict('status', 'granted')->pluck('permission')->filter(fn ($value) => is_string($value))->values()->all();
        if (array_diff(self::REQUIRED, $scopes)) {
            throw new MetaFailure('missing_permissions');
        }
        $params = ['fields' => 'id,instagram_business_account{id,username}', 'limit' => 100];
        $accounts = [];
        for ($i = 0; $i < 5; $i++) {
            $pages = $this->graph('me/accounts', $params, $token);
            foreach ($pages['data'] ?? [] as $page) {
                $ig = $page['instagram_business_account'] ?? null;
                if (! is_string($ig['id'] ?? null) || ! ctype_digit($ig['id']) || ! is_string($ig['username'] ?? null) || ! preg_match('/^[a-zA-Z0-9._]{1,64}\z/', $ig['username'])) {
                    continue;
                }
                $accounts[$ig['id']] = ['id' => $ig['id'], 'username' => $ig['username']];
            }
            if (empty($pages['paging']['next'])) {
                break;
            }
            $params['after'] = $pages['paging']['cursors']['after'] ?? null;
            if (! is_string($params['after']) || $i === 4) {
                throw new MetaFailure('pagination');
            }
        }

        return new AccountDiscovery($subject, $token, $expires, $scopes, $accounts);
    }
}
