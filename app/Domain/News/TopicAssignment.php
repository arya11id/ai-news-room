<?php

namespace App\Domain\News;

use Illuminate\Support\Facades\DB;

final class TopicAssignment
{
    public function pending(): int
    {
        return DB::transaction(function () {
            DB::select('select pg_advisory_xact_lock(6203002)');
            $pending = DB::table('news_candidates')->whereNull('topic_cluster_id')
                ->orderBy('id')->selectRaw('id, title, canonical_url_hash, coalesce(published_at,created_at) as stamp')->get();
            if ($pending->isEmpty()) {
                return 0;
            }
            $index = new TopicIndex();
            $anchors = DB::table('topic_clusters')->whereBetween('anchor_at', [
                date('Y-m-d H:i:s', strtotime($pending->min('stamp')) - 172800),
                date('Y-m-d H:i:s', strtotime($pending->max('stamp')) + 172800),
            ])->orderBy('id')->get(['id','canonical_title','anchor_at']);
            foreach ($anchors as $anchor) {
                $index->seed($anchor->id, TopicMatcher::tokens($anchor->canonical_title), strtotime($anchor->anchor_at));
            }
            // Negative keys identify anchors created in this transaction only.
            $created = [];
            foreach ($pending as $item) {
                $key = $index->add(-$item->id, $item->title, strtotime($item->stamp));
                if ($key === -$item->id) {
                    $created[$key] = DB::table('topic_clusters')->insertGetId([
                        'canonical_title' => $item->title, 'anchor_at' => $item->stamp,
                        'fingerprint' => hash('sha256', 'title-v1:'.$item->canonical_url_hash),
                        'created_at' => now(), 'updated_at' => now(),
                    ]);
                }
                DB::table('news_candidates')->where('id', $item->id)
                    ->update(['topic_cluster_id' => $created[$key] ?? $key]);
            }

            return $pending->count();
        });
    }
}
