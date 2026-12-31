<?php

namespace App\Domain\News;

use GuzzleHttp\Psr7\Uri;
use Illuminate\Support\Facades\DB;

final class CandidateStore
{
    // Called inside the run transaction. GUIDs belong to one feed, URLs to all feeds.
    public function ingest(object $source, int $run, array $items): array
    {
        $new = 0;
        foreach ($items as $item) {
            $uri = new Uri($item['url']);
            $url = (string) $uri->withPath($uri->getPath() ?: '/');
            $hash = hash('sha256', $url);
            $guid = hash('sha256', $source->feed_url_hash."\n".$item['source_guid']);
            $links = DB::table('news_candidate_sources');
            $existing = (clone $links)->where('news_source_id', $source->id)->where('guid_hash', $guid)->first();
            if ($existing) {
                continue;
            }
            $normalize = static fn ($text) => mb_strtolower(trim(preg_replace('/\s+/u', ' ', $text)));
            $excerpt = $normalize($item['content_text'] ?: ($item['summary'] ?? ''));
            $content = mb_strlen($excerpt) >= 160 ? hash('sha256', $normalize($item['title'])."\n".$excerpt) : null;
            $candidate = (clone $links)->where('url_hash', $hash)->value('news_candidate_id');
            if (! $candidate) {
                $query = DB::table('news_candidates')->where('canonical_url_hash', $hash);
                if ($content) {
                    $query->orWhere('content_hash', $content);
                }
                $candidate = $query->value('id');
            }
            if (! $candidate) {
                $candidate = DB::table('news_candidates')->insertGetId([
                    'news_source_id' => $source->id, 'discovery_run_id' => $run,
                    'source_guid' => $item['source_guid'], 'title' => $item['title'],
                    'canonical_url' => $url, 'canonical_url_hash' => $hash, 'content_hash' => $content,
                    'summary' => $item['summary'], 'content_text' => $item['content_text'],
                    'published_at' => $item['published_at'], 'freshness_status' => $item['freshness_status'],
                    'warnings' => json_encode($item['warnings'], JSON_THROW_ON_ERROR),
                    'image_candidates' => json_encode(array_filter([$item['image_url']]), JSON_THROW_ON_ERROR),
                    'created_at' => now(), 'updated_at' => now(),
                ]);
                $new++;
            }
            $links->insert([
                'news_candidate_id' => $candidate, 'news_source_id' => $source->id,
                'source_name' => $source->name, 'url_hash' => $hash, 'guid_hash' => $guid,
                'article_url' => $url, 'source_timestamp' => $item['source_timestamp'],
                'created_at' => now(), 'updated_at' => now(),
            ]);
        }
        if ($new) {
            app(TopicAssignment::class)->pending();
        }
        return [$new, count($items) - $new];
    }
}
