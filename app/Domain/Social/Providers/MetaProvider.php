<?php

namespace App\Domain\Social\Providers;

use App\Domain\Social\AccountDiscovery;
use App\Domain\Social\Contracts\SocialOAuthProvider;
use Illuminate\Support\Facades\DB;

abstract class MetaProvider implements SocialOAuthProvider
{
    abstract protected function validSettings(array $settings): bool;

    abstract public function inspect(#[\SensitiveParameter] string $token, int $expires): AccountDiscovery;

    public function enabled(): bool
    {
        $settings = config('social.'.static::PLATFORM);
        $base = config('social.public_base');
        $ui = config('app.url');

        return $settings['enabled'] === true && ! config('app.debug') && filled($settings['secret'])
            && preg_match('/^[1-9]\d{0,30}\z/', (string) $settings['app_id'])
            && $this->validSettings($settings)
            && (blank($settings['redirect_uri'] ?? null) || $settings['redirect_uri'] === $this->redirectUri())
            && preg_match('~^https://[a-z0-9.-]+\z~', (string) $base)
            && in_array(parse_url($base, PHP_URL_HOST), config('social.hosts'), true)
            && preg_match('~^https://[a-z0-9.-]+(:\d+)?\z~', (string) $ui)
            && parse_url($ui, PHP_URL_HOST) !== parse_url($base, PHP_URL_HOST)
            && (app()->environment('testing') || (config('session.secure') && ! config('session.domain')));
    }

    public function registry(): array
    {
        return ['platform' => static::PLATFORM, 'app_alias' => static::ALIAS.config('social.'.static::PLATFORM.'.app_id')];
    }

    public function ticketPrefix(): string
    {
        return static::ALIAS.hash('sha256', $this->registry()['app_alias']);
    }

    public function appId(): int
    {
        abort_unless($this->enabled(), 503);
        DB::table('social_provider_apps')->insertOrIgnore($this->registry() + [
            'config' => '{}', 'review_status' => 'pending', 'created_at' => now(), 'updated_at' => now(),
        ]);

        return DB::table('social_provider_apps')->where($this->registry())->sole()->id;
    }

    public function redirectUri(): string
    {
        return config('social.public_base').config('social.paths.'.static::PLATFORM);
    }

    public function usesPkce(): bool
    {
        return false;
    }
}
