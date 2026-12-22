<?php

namespace App\Domain\Social\Providers\Facebook;

use App\Domain\Social\AccountDiscovery;
use App\Domain\Social\MetaFailure;
use App\Domain\Social\Providers\MetaProvider;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;

final class FacebookPagesProvider extends MetaProvider
{
    public const PLATFORM = 'facebook_page';

    protected const ALIAS = 'fb-pages-';

    private const REQUIRED = ['pages_show_list', 'pages_read_engagement'];

    protected function validSettings(array $settings): bool
    {
        return filled($settings['redirect_uri'])
            && preg_match('/^[1-9]\d{0,30}\z/', (string) $settings['config_id'])
            && preg_match('/^v[1-9]\d*\.0\z/', (string) $settings['version']);
    }

    public function authorizationUrl(string $state, ?string $challenge): string
    {
        $app = config('social.facebook_page');

        return 'https://www.facebook.com/'.$app['version'].'/dialog/oauth?'.http_build_query([
            'client_id' => $app['app_id'], 'config_id' => $app['config_id'], 'redirect_uri' => $this->redirectUri(),
            'state' => $state, 'response_type' => 'code', 'override_default_response_type' => 'true',
        ], '', '&', PHP_QUERY_RFC3986);
    }

    private function graph(string $path, #[\SensitiveParameter] array $params, #[\SensitiveParameter] ?string $token = null): array
    {
        $url = 'https://graph.facebook.com/'.config('social.facebook_page.version').'/'.$path;
        $client = Http::acceptJson()->withoutRedirecting()->connectTimeout(4)->timeout(10);
        try {
            $response = $token === null ? $client->asForm()->post($url, $params) : $client->withToken($token)->get($url, $params);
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

    private function accessToken(#[\SensitiveParameter] array $params): array
    {
        $data = $this->graph('oauth/access_token', $params + [
            'client_id' => config('social.facebook_page.app_id'), 'client_secret' => config('social.facebook_page.secret'),
        ]);
        if (! is_string($data['access_token'] ?? null) || blank($data['access_token'])) {
            throw new MetaFailure('invalid_token');
        }

        return $data;
    }

    public function exchange(#[\SensitiveParameter] string $code, #[\SensitiveParameter] ?string $verifier): AccountDiscovery
    {
        $short = $this->accessToken(['code' => $code, 'redirect_uri' => $this->redirectUri()]);
        $long = $this->accessToken(['grant_type' => 'fb_exchange_token', 'fb_exchange_token' => $short['access_token']]);
        if (! is_int($long['expires_in'] ?? null) || $long['expires_in'] <= 0) {
            throw new MetaFailure('invalid_token');
        }

        return $this->inspect($long['access_token'], now()->timestamp + $long['expires_in']);
    }

    public function inspect(#[\SensitiveParameter] string $token, int $expires): AccountDiscovery
    {
        if ($expires <= now()->timestamp) {
            throw new MetaFailure('expired');
        }
        $subject = (string) ($this->graph('me', ['fields' => 'id'], $token)['id'] ?? '');
        if (! ctype_digit($subject)) {
            throw new MetaFailure('invalid_identity');
        }
        $permissions = $this->graph('me/permissions', [], $token);
        $scopes = collect($permissions['data'] ?? [])->whereStrict('status', 'granted')->pluck('permission')->filter(fn ($value) => is_string($value))->values()->all();
        if (array_diff(self::REQUIRED, $scopes)) {
            throw new MetaFailure('missing_permissions');
        }
        $pages = $tokens = [];
        $params = ['fields' => 'id,name,access_token,tasks', 'limit' => 100];
        for ($i = 0; $i < 5; $i++) {
            $batch = $this->graph('me/accounts', $params, $token);
            foreach ($batch['data'] ?? [] as $page) {
                $id = (string) ($page['id'] ?? '');
                $name = $page['name'] ?? null;
                $key = $page['access_token'] ?? null;
                if (! ctype_digit($id) || ! is_string($name) || blank($name) || mb_strlen($name) > 191
                    || ! is_string($key) || blank($key) || $key === $token) {
                    continue;
                }
                $tasks = is_array($page['tasks'] ?? null) ? array_values(array_filter($page['tasks'], 'is_string')) : [];
                $pages[$id] = ['id' => $id, 'username' => $name, 'tasks' => $tasks];
                $tokens[$id] = $key;
            }
            if (empty($batch['paging']['next'])) {
                break;
            }
            $params['after'] = $batch['paging']['cursors']['after'] ?? null;
            if ($i === 4 || ! is_string($params['after']) || blank($params['after'])) {
                throw new MetaFailure('pagination');
            }
        }

        return new AccountDiscovery($subject, $token, $expires, $scopes, $pages, $tokens);
    }

    public function checkPage(string $id, #[\SensitiveParameter] string $token): void
    {
        if ((string) ($this->graph('me', ['fields' => 'id'], $token)['id'] ?? '') !== $id) {
            throw new MetaFailure('identity_changed');
        }
    }
}
