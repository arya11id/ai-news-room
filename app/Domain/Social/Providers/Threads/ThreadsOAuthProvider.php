<?php

namespace App\Domain\Social\Providers\Threads;

use App\Domain\Social\AccountDiscovery;
use App\Domain\Social\MetaFailure;
use App\Domain\Social\PublishingQuota;
use App\Domain\Social\Providers\MetaProvider;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;

final class ThreadsOAuthProvider extends MetaProvider
{
    public const PLATFORM = 'threads';

    protected const ALIAS = 'threads-';

    protected function validSettings(array $settings): bool
    {
        return (string) $settings['app_id'] !== (string) config('social.instagram.app_id');
    }

    public function authorizationUrl(string $state, ?string $challenge): string
    {
        return 'https://threads.com/oauth/authorize?'.http_build_query([
            'client_id' => config('social.threads.app_id'), 'redirect_uri' => $this->redirectUri(),
            'scope' => 'threads_basic,threads_content_publish', 'response_type' => 'code', 'state' => $state,
        ], '', '&', PHP_QUERY_RFC3986);
    }

    private function graph(string $path, #[\SensitiveParameter] array $params, #[\SensitiveParameter] ?string $bearer = null): array
    {
        $url = 'https://graph.threads.com/'.$path;
        $client = Http::acceptJson()->withoutRedirecting()->connectTimeout(4)->timeout(10);
        if ($bearer !== null) {
            $client->withToken($bearer);
        }
        try {
            $response = $path === 'oauth/access_token'
                ? $client->asForm()->post($url, $params)
                : $client->get($url, $params);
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
        $short = $this->graph('oauth/access_token', [
            'client_id' => config('social.threads.app_id'), 'client_secret' => config('social.threads.secret'),
            'grant_type' => 'authorization_code', 'redirect_uri' => $this->redirectUri(), 'code' => $code,
        ]);
        if (! is_string($short['access_token'] ?? null) || blank($short['access_token'])) {
            throw new MetaFailure('invalid_token');
        }
        $result = $this->discover($this->graph('access_token', [
            'grant_type' => 'th_exchange_token', 'client_secret' => config('social.threads.secret'),
            'access_token' => $short['access_token'],
        ]));
        if ($result->subject !== (string) ($short['user_id'] ?? '')) {
            throw new MetaFailure('identity_changed');
        }

        return $result;
    }

    public function refresh(#[\SensitiveParameter] string $token): AccountDiscovery
    {
        return $this->discover($this->graph('refresh_access_token', [
            'grant_type' => 'th_refresh_token', 'access_token' => $token,
        ]));
    }

    private function discover(#[\SensitiveParameter] array $data): AccountDiscovery
    {
        if (! is_string($data['access_token'] ?? null) || blank($data['access_token'])
            || ! is_int($data['expires_in'] ?? null) || $data['expires_in'] <= 0) {
            throw new MetaFailure('unavailable');
        }

        return $this->inspect($data['access_token'], now()->timestamp + $data['expires_in']);
    }

    public function publishingQuota(string $id, #[\SensitiveParameter] string $token): string
    {
        return PublishingQuota::check(fn () => $this->graph(
            'me/threads_publishing_limit', ['fields' => 'quota_usage,config'], $token
        ));
    }

    public function inspect(#[\SensitiveParameter] string $token, int $expires): AccountDiscovery
    {
        if ($expires <= now()->timestamp) {
            throw new MetaFailure('expired');
        }
        $profile = $this->graph('me', ['fields' => 'id,username'], $token);
        $id = (string) ($profile['id'] ?? '');
        $username = $profile['username'] ?? null;
        if (! ctype_digit($id) || ! is_string($username) || ! preg_match('/^[a-zA-Z0-9._]{1,64}\z/', $username)) {
            throw new MetaFailure('invalid_identity');
        }

        return new AccountDiscovery($id, $token, $expires, ['threads_basic'], [$id => compact('id', 'username')]);
    }
}
