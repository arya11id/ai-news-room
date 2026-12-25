<?php

namespace App\Domain\Social;

use App\Models\SocialAccount;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class AccountPreferences
{
    public static function decorate(array $accounts): array
    {
        $settings = DB::table('app_settings')->where('key', 'like', 'social.directory.%')
            ->pluck('value', 'key')->map(fn ($value) => json_decode($value, true));

        $brands = [];
        foreach (DB::table('brand_profiles')->select('name', 'settings->accounts as links')->get() as $brand) {
            foreach (json_decode($brand->links ?? '[]', true) ?? [] as $id) {
                $brands[$id] = $brand->name;
            }
        }
        foreach ($accounts as &$row) {
            $row['brand'] = $brands[$row['id']] ?? null;
            $labels = $settings['social.directory.labels.'.$row['id']] ?? [];
            $row['alias'] = $labels['alias'] ?? null;
            $row['media'] = $labels['media'] ?? null;
            $row['primary'] = ! $row['previousLogin'] && $row['status'] !== 'disconnected'
                && ($settings['social.directory.primary.'.$row['platform']] ?? null) === $row['id'];
        }

        return $accounts;
    }

    public static function clearPrimary(SocialAccount $account): void
    {
        DB::table('app_settings')->where('key', 'social.directory.primary.'.$account->platform)
            ->whereRaw('value = ?::jsonb', [json_encode($account->id)])->delete();
    }

    public function save(SocialAccount $account, int $actor, array $data): void
    {
        DB::transaction(function () use ($account, $actor, $data) {
            DB::selectOne('select pg_advisory_xact_lock(hashtext(?))', ['social.directory.'.$account->platform]);
            $account = SocialAccount::lockForUpdate()->findOrFail($account->id);
            $row = collect(app(AccountDirectory::class)->accounts())->firstWhere('id', $account->id);
            abort_if(! $row || $row['previousLogin'], 404);
            $primary = array_key_exists('primary', $data);
            if ($primary && $data['primary'] && ! in_array($row['status'], ['connected_limited', 'connected_ready'], true)) {
                throw ValidationException::withMessages(['primary' => 'Verifikasi koneksi sebelum memilih akun utama.']);
            }
            $key = $primary ? 'primary.'.$account->platform : 'labels.'.$account->id;
            $event = 'preferences_updated';
            if ($primary) {
                $old = DB::table('app_settings')->where('key', 'social.directory.'.$key)->lockForUpdate()->value('value');
                if ($row['primary'] === (bool) $data['primary']) {
                    return;
                }
                if ($old && $data['primary']) {
                    $this->record((int) $old, $account->platform, $actor, 'primary_removed');
                }
                $event = $data['primary'] ? 'primary_selected' : 'primary_removed';
            }
            if ($primary && ! $data['primary']) {
                self::clearPrimary($account);
            } else {
                DB::table('app_settings')->upsert([[
                    'key' => 'social.directory.'.$key,
                    'value' => json_encode($primary ? $account->id : $data, JSON_THROW_ON_ERROR),
                    'updated_by' => $actor, 'created_at' => now(), 'updated_at' => now(),
                ]], ['key'], ['value', 'updated_by', 'updated_at']);
            }
            $this->record($account->id, $account->platform, $actor, $event);
        });
    }

    private function record(int $id, string $platform, int $actor, string $event): void
    {
        DB::table('social_connection_events')->insert([
            'social_account_id' => $id, 'user_id' => $actor, 'event_type' => $event,
            'metadata' => json_encode(compact('platform')), 'created_at' => now(), 'updated_at' => now(),
        ]);
    }
}
