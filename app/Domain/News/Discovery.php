<?php

namespace App\Domain\News;

use App\Jobs\PollNewsSource;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

final class Discovery
{
    public function start(string $trigger = 'scheduled'): int
    {
        return DB::transaction(function () use ($trigger) {
            DB::select('select pg_advisory_xact_lock(6203001)');
            $last = DB::table('discovery_runs')->where('status', 'running')->lockForUpdate()->first();
            if ($last) {
                if ($last->started_at > now()->subMinutes(14)->toDateTimeString()) {
                    return $last->id;
                }
                DB::table('discovery_runs')->where('id', $last->id)->update(['status' => 'timeout', 'finished_at' => now()]);
            }
            $ids = DB::table('news_sources')->where('is_enabled', true)->orderBy('id')->pluck('id');
            $run = DB::table('discovery_runs')->insertGetId([
                'status' => $ids->isEmpty() ? 'completed' : 'running', 'trigger_type' => $trigger,
                'started_at' => now(), 'finished_at' => $ids->isEmpty() ? now() : null,
                'sources_total' => $ids->count(), 'correlation_id' => Str::uuid()->toString(),
                'created_at' => now(), 'updated_at' => now(),
            ]);
            foreach ($ids as $id) {
                PollNewsSource::dispatch($run, $id)->onConnection('redis')->onQueue('default')->afterCommit();
            }
            return $run;
        });
    }

    public function finish(int $runId, int $id, ?string $originalHash, array $result): void
    {
        DB::transaction(function () use ($runId, $id, $originalHash, $result) {
            $run = DB::table('discovery_runs')->lockForUpdate()->find($runId);
            if (! $run || $run->status !== 'running') {
                return;
            }
            $done = json_decode($run->completed_sources, true, flags: JSON_THROW_ON_ERROR);
            if (in_array($id, $done, true)) {
                return;
            }
            $done[] = $id;
            $s = DB::table('news_sources')->lockForUpdate()->find($id);
            $new = $duplicates = 0;
            $failed = true;
            if ($s && $s->is_enabled && $s->feed_url_hash === $originalHash) {
                $health = $result['health'];
                $unchanged = $health === 'unchanged';
                $failed = ! $unchanged && empty($result['preview']);
                $changes = ['last_checked_at' => now(), 'updated_at' => now(),
                    'health_status' => $unchanged ? ($s->health_status === 'partial' ? 'partial' : 'healthy') : $health];
                if (! $failed && ! $unchanged) {
                    [$new, $duplicates] = app(CandidateStore::class)->ingest($s, $runId, $result['preview']);
                    $mapping = json_encode($result['detected_mapping'], JSON_THROW_ON_ERROR);
                    $changes += ['etag' => $result['etag'] ?? null, 'last_modified_header' => $result['last_modified_header'] ?? null,
                        'feed_format' => $result['feed_format'], 'detected_mapping' => $mapping,
                        'parser_fingerprint' => hash('sha256', 'v1:'.$result['feed_format'].$mapping)];
                }
                DB::table('news_sources')->where('id', $id)->update($changes);
                DB::table('source_fetch_logs')->insert([
                    'news_source_id' => $id, 'discovery_run_id' => $runId, 'http_status' => $result['http_status'] ?? null,
                    'fetched_count' => $result['items_seen'] ?? 0, 'accepted_count' => $new,
                    'error_code' => $result['warnings'][0] ?? null, 'latency_ms' => $result['latency_ms'] ?? null,
                    'checked_at' => now(), 'created_at' => now(), 'updated_at' => now(),
                ]);
            }
            $errors = $run->sources_failed + (int) $failed;
            $finished = count($done) >= $run->sources_total;
            DB::table('discovery_runs')->where('id', $runId)->update([
                'status' => ! $finished ? 'running' : ($errors === 0 ? 'completed' : ($errors === count($done) ? 'failed' : 'partial')),
                'finished_at' => $finished ? now() : null, 'sources_checked' => count($done), 'sources_failed' => $errors,
                'candidates_found' => $run->candidates_found + $new, 'duplicates' => $run->duplicates + $duplicates,
                'completed_sources' => json_encode($done), 'updated_at' => now(),
            ]);
        }, 3);
    }
}
