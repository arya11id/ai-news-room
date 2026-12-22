<?php

namespace App\Domain\Social\Providers\Instagram;

use App\Domain\Social\AccountDiscovery;
use App\Domain\Social\MetaFailure;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;

final class InstagramLoginProvider extends InstagramOAuthProvider
{
    protected const ALIAS = 'ig-direct-';

    private const BASIC = 'instagram_business_basic';

    protected function validSettings(array $settings): bool
    {
        return filled($settings['redirect_uri'] ?? null)
            && (string) $settings['app_id'] !== (string) config('social.threads.app_id');
    }

    public function authorizationUrl(string $state, ?string $challenge): string
    {
        return 'https://www.instagram.com/oauth/authorize?'.http_build_query([
            'client_id' => config('social.instagram.app_id'),
            'redirect_uri' => $this->redirectUri(),
            'enable_fb_login' => '0', 'force_authentication' => '1',
            'response_type' => 'code', 'scope' => self::BASIC, 'state' => $state,
        ], '', '&', PHP_QUERY_RFC3986);
    }

    private function request(string $path, #[\SensitiveParameter] array $params, #[\SensitiveParameter] ?string $token = null): array
    {
        $http = Http::acceptJson()->withoutRedirecting()->connectTimeout(4)->timeout(10);
        if ($token !== null) {
            $http->withToken($token);
        }
        try {
            $response = $path === 'oauth/access_token'
                ? $http->asForm()->post('https://api.instagram.com/oauth/access_token', $params)
                : $http->get('https://graph.instagram.com/'.$path, $params);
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
        $secret = config('social.instagram.secret');
        $short = $this->request('oauth/access_token', [
            'client_id' => config('social.instagram.app_id'), 'client_secret' => $secret,
            'grant_type' => 'authorization_code', 'redirect_uri' => $this->redirectUri(), 'code' => $code,
        ]);
        if (! is_string($short['access_token'] ?? null) || blank($short['access_token'])) {
            throw new MetaFailure('invalid_token');
        }
        if (isset($short['permissions'])) {
            $permissions = is_string($short['permissions']) ? preg_split('/[,\s]+/', $short['permissions']) : $short['permissions'];
            if (! is_array($permissions) || ! in_array(self::BASIC, $permissions, true)) {
                throw new MetaFailure('missing_permissions');
            }
        }
        $long = $this->request('access_token', [
            'grant_type' => 'ig_exchange_token', 'client_secret' => $secret, 'access_token' => $short['access_token'],
        ]);
        if (! is_string($long['access_token'] ?? null) || blank($long['access_token'])
            || ! is_int($long['expires_in'] ?? null) || $long['expires_in'] <= 0) {
            throw new MetaFailure('invalid_token');
        }

        return $this->profile($long['access_token'], now()->timestamp + $long['expires_in'], (string) ($short['user_id'] ?? ''));
    }

    public function refresh(#[\SensitiveParameter] string $token): AccountDiscovery
    {
        $data = $this->request('refresh_access_token', ['grant_type' => 'ig_refresh_token', 'access_token' => $token]);
        if (! is_string($data['access_token'] ?? null) || blank($data['access_token'])
            || ! is_int($data['expires_in'] ?? null) || $data['expires_in'] <= 0) {
            throw new MetaFailure('unavailable');
        }
        return $this->inspect($data['access_token'], now()->timestamp + $data['expires_in']);
    }

    public function inspect(#[\SensitiveParameter] string $token, int $expires): AccountDiscovery
    {
        return $this->profile($token, $expires, null);
    }

    private function profile(#[\SensitiveParameter] string $token, int $expires, ?string $expected): AccountDiscovery
    {
        if ($expires <= now()->timestamp) {
            throw new MetaFailure('expired');
        }
        $profile = $this->request('me', ['fields' => 'id,user_id,username'], $token);
        $id = (string) ($profile['id'] ?? '');
        $username = $profile['username'] ?? null;
        if (! ctype_digit($id) || ! is_string($username) || ! preg_match('/^[a-zA-Z0-9._]{1,64}\z/', $username)) {
            throw new MetaFailure('invalid_identity');
        }
        if ($expected !== null && (! ctype_digit($expected) || ! in_array($expected, [$id, (string) ($profile['user_id'] ?? '')], true))) {
            throw new MetaFailure('identity_changed');
        }

        return new AccountDiscovery($id, $token, $expires, [self::BASIC], [$id => compact('id', 'username')]);
    }
}
