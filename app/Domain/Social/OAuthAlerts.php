<?php

namespace App\Domain\Social;

use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

final class OAuthAlerts
{
    public function sync(): void
    {
        DB::transaction(function () {
            DB::selectOne("select pg_advisory_xact_lock(hashtext('newsroom.oauth_alerts'))");
            $open = DB::table('oauth_alerts')->whereNull('resolved_at')->get()->keyBy('social_account_id');
            $now = now();
            foreach (app(AccountDirectory::class)->accounts() as $account) {
                $kind = $account['accessNotice'];
                if (! $kind) {
                    continue;
                }
                $existing = $open->pull($account['id']);
                if ($existing?->kind === $kind) {
                    continue;
                }
                if ($existing) {
                    DB::table('oauth_alerts')->where('id', $existing->id)->update(['resolved_at' => $now]);
                }
                DB::table('oauth_alerts')->insert(['social_account_id' => $account['id'], 'kind' => $kind, 'created_at' => $now]);
            }
            if ($open->isNotEmpty()) {
                DB::table('oauth_alerts')->whereIn('id', $open->pluck('id'))->update(['resolved_at' => $now]);
            }
        });
    }

    public function history(int $user): Builder
    {
        return DB::table('oauth_alerts as a')
            ->join('social_accounts as s', 's.id', '=', 'a.social_account_id')
            ->leftJoin('oauth_alert_reads as r', fn ($join) => $join->on('r.alert_id', '=', 'a.id')->where('r.user_id', $user))
            ->select(['a.id', 'a.kind', 'a.created_at', 'a.resolved_at', 's.platform', 's.username', 's.id as account', 'r.read_at']);
    }

    public function unread(int $user): Builder
    {
        return $this->history($user)->whereNull('a.resolved_at')->whereNull('r.read_at');
    }
}
