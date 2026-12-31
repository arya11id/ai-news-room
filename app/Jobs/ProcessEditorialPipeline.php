<?php

namespace App\Jobs;

use App\Domain\Pipeline\Pipeline;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

final class ProcessEditorialPipeline implements ShouldQueue, ShouldBeUnique
{
    use Queueable;

    public int $tries = 1;
    public int $timeout = 480;
    public int $uniqueFor = 600;

    public function __construct(public int $workflowId) {}

    public function uniqueId(): string
    {
        return (string) $this->workflowId;
    }

    public function handle(Pipeline $pipeline): void
    {
        $pipeline->execute($this->workflowId);
    }
}
