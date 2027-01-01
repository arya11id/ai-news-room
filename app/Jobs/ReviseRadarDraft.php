<?php

namespace App\Jobs;

use App\Domain\Pipeline\CreativeRevision;
use Illuminate\Contracts\Queue\{ShouldBeUnique,ShouldQueue};
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Cache;
use Illuminate\Validation\ValidationException;

final class ReviseRadarDraft implements ShouldQueue, ShouldBeUnique
{
    use Queueable;

    public int $tries=1;
    public int $timeout=390;
    public int $uniqueFor=450;

    public function __construct(public int $workflowId,public int $revisionId) {}

    public function uniqueId(): string
    {
        return $this->workflowId.':'.$this->revisionId;
    }

    public function handle(CreativeRevision $service): void
    {
        if (!\App\Domain\News\WorkMode::automatic()) return;
        $key='g4:creative:status:'.$this->uniqueId();
        if (Cache::has($key)) return;
        try {
            $result=$service->run($this->workflowId,$this->revisionId);
        } catch (ValidationException) {
            // A substantive QA veto needs an editor, never retry it for a different verdict.
            $result='manual';
        } catch (\Throwable $e) {
            $result=match($e->getMessage()){
                'groq_quota'=>'quota','studio_unavailable'=>'unavailable',default=>'manual',
            };
        }
        $retry=in_array($result,['paused','busy','unavailable','quota','awaiting_evidence'],true);
        if (in_array($result,['quota','unavailable'],true)) {
            Cache::put('radar:cooldown',true,660);
            Cache::forget('g4:evidence:next:'.$this->workflowId);
        }
        Cache::put($key,$result,$retry?540:86400);
    }
}
