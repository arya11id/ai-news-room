<?php

namespace App\Services;

use App\Domain\Social\MetaFailure;
use App\Domain\Social\Providers\Facebook\FacebookPagesProvider;
use App\Domain\Social\Providers\Instagram\InstagramOAuthProvider;
use App\Domain\Social\Providers\Threads\ThreadsOAuthProvider;
use App\Domain\Social\SocialAccounts;
use App\Models\SocialAccount;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

final class IntegrationDiagnostics
{
    private const PROVIDERS = [
        'threads' => ThreadsOAuthProvider::class,
        'instagram' => InstagramOAuthProvider::class,
        'facebook_page' => FacebookPagesProvider::class,
    ];

    private const FAILURES = ['expired', 'invalid_token', 'identity_changed', 'missing_permissions', 'rate_limited'];

    public function run(string $platform, ?int $id): array
    {
        $kind = $id === null ? 'callback' : 'connection';
        $lock = Cache::lock("integration:$platform:$kind:$id", 120);
        abort_unless($lock->get(), 409);
        try {
            $start = hrtime(true);
            $result = $id === null
                ? (app(SystemHealth::class)->checkCallback($platform) ? 'ok' : 'callback_failed')
                : $this->connection($platform, $id);
            $duration = (int) ((hrtime(true) - $start) / 1e6);
            $data = compact('platform', 'kind', 'result', 'duration');
            DB::table('audit_logs')->insert([
                'actor_id' => auth()->id(), 'action' => $result === 'ok' ? 'diagnostic.success' : 'diagnostic.failed',
                'subject_type' => 'integration', 'subject_id' => $id,
                'payload' => json_encode($data, JSON_THROW_ON_ERROR), 'created_at' => now(),
            ]);

            return $data + ['account' => $id, 'time' => now()->timestamp];
        } finally {
            $lock->release();
        }
    }

    private function connection(string $platform, int $id): string
    {
        $provider = app(self::PROVIDERS[$platform]);
        $registry = DB::table('social_provider_apps')->where($provider->registry())->value('id');
        abort_if(! $registry, 404);
        $account = SocialAccount::where('platform', $platform)->where('provider_app_id', $registry)
            ->where('connection_status', '!=', 'disconnected')->findOrFail($id);
        if (! $provider->enabled()) {
            return 'configuration';
        }
        try {
            (new SocialAccounts($provider))->diagnose($account);

            return $account->fresh()?->getAttributes() === $account->getAttributes() ? 'ok' : 'changed';
        } catch (MetaFailure $e) {
            return in_array($e->reason, self::FAILURES, true) ? $e->reason : 'unavailable';
        } catch (\Illuminate\Contracts\Encryption\DecryptException) {
            return 'invalid_token';
        } catch (\Throwable) {
            return 'unavailable';
        }
    }

    public function history(): array
    {
        return DB::table('audit_logs')->whereIn('action', ['diagnostic.success', 'diagnostic.failed'])
            ->orderByDesc('id')->limit(20)->get()->map(function ($row) {
                $data = json_decode($row->payload, true);
                if (! isset(self::PROVIDERS[$data['platform'] ?? ''])
                    || ! in_array($data['kind'] ?? null, ['connection', 'callback'], true)
                    || ! in_array($data['result'] ?? null, [...self::FAILURES, 'ok', 'changed', 'configuration', 'callback_failed', 'unavailable'], true)) {
                    return null;
                }

                return [
                    'platform' => $data['platform'], 'kind' => $data['kind'], 'result' => $data['result'],
                    'duration' => (int) $data['duration'], 'account' => $row->subject_id ? (int) $row->subject_id : null,
                    'time' => strtotime($row->created_at),
                ];
            })->filter()->values()->all();
    }
}
