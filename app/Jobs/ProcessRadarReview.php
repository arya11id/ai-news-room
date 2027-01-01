<?php

namespace App\Jobs;

use App\Domain\Pipeline\{Pipeline,RadarHermes,RadarProfile};
use Illuminate\Contracts\Queue\{ShouldBeUnique,ShouldQueue};
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\{DB,Cache};

final class ProcessRadarReview implements ShouldQueue, ShouldBeUnique
{
    use Queueable;

    public int $tries = 1;
    public int $timeout = 480;
    public int $uniqueFor = 600;

    public function __construct(public int $workflowId) {}
    public function uniqueId(): string { return (string)$this->workflowId; }

    public function handle(): void
    {
        if (\App\Domain\Pipeline\AgentMonitor::held() || !app()->environment('local') || config('social.auto_publish')!==false) return;
        $run = DB::table('workflow_runs')->where('workflow_type','editorial.g3')->find($this->workflowId);
        if (!$run || $run->status!=='ready_for_g4' || (Pipeline::checkpoint($run->id)['retry_at']??0)>time()) return;
        if (!\App\Domain\News\WorkMode::automatic() && DB::table('workflow_events')->where('workflow_run_id',$run->id)
            ->where('event_type',\App\Domain\News\WorkMode::EVENT)->exists()) return;
        // The scheduler picks up pending items next minute. Never hold a worker while waiting.
        $lock = Cache::lock('g4:radar:processing',540);
        if (!$lock->get()) return;
        try {
            if (Pipeline::quotaWaiting() || !Cache::add('g4:radar:pace',true,65)) return;
            if (!Pipeline::checkpoint($run->id)) RadarProfile::prepare($run);
            $runtime = new RadarHermes($run);
            (new Pipeline($runtime))->execute($run->id);
        } catch (\Throwable $e) {
            DB::transaction(function () use ($run,$e) {
                $status = DB::table('workflow_runs')->lockForUpdate()->find($run->id)->status;
                if (in_array($status,['ready_for_g4','g4_processing'],true)) {
                    $reason = in_array($e->getMessage(),['source_guard','invalid_selection','missing_assets','selection_changed','evidence_missing'],true)
                        ? $e->getMessage() : 'runtime_error';
                    Pipeline::transition($run->id,'g4_blocked',['reason'=>$reason]);
                }
            });
        } finally {
            try { if (isset($runtime)) $runtime->cancel(); } catch (\Throwable) {}
            $lock->release();
        }
    }
}
