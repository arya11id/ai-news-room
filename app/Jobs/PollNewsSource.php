<?php

namespace App\Jobs;

use App\Domain\News\Discovery;
use App\Domain\News\FeedFetcher;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\DB;

final class PollNewsSource implements ShouldQueue
{
    use Queueable;

    public int $tries = 2;
    public int $timeout = 60;
    public int $backoff = 10;

    public function __construct(public int $runId, public int $sourceId) {}

    public function handle(FeedFetcher $fetcher, Discovery $discovery): void
    {
        if (! DB::table('discovery_runs')->where('status', 'running')->where('id', $this->runId)->exists()) {
            return;
        }
        $source = DB::table('news_sources')->where('is_enabled', true)->find($this->sourceId);
        try {
            $result = $source ? $fetcher->poll($source) : [];
            $discovery->finish($this->runId, $this->sourceId, $source?->feed_url_hash, $result);
        } catch (\Throwable) {
            throw new \RuntimeException('RSS processing failed');
        }
    }

    public function failed(?\Throwable $error): void
    {
        app(Discovery::class)->finish($this->runId, $this->sourceId, null, ['health' => 'fetch_failed']);
    }
}
