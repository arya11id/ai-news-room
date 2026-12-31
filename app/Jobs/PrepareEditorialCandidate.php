<?php

namespace App\Jobs;

use App\Domain\News\EditorialQueue;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

final class PrepareEditorialCandidate implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;
    public int $backoff = 10;

    public function __construct(public int $runId, public int $attemptId) {}

    public function handle(EditorialQueue $queue): void
    {
        $queue->finish($this->runId,$this->attemptId);
    }

    public function failed(?\Throwable $error): void
    {
        app(EditorialQueue::class)->finish($this->runId,$this->attemptId,true);
    }
}
