<?php

namespace App\Jobs;

use App\Domain\Pipeline\{AgentMonitor,EvidenceRecheck,Pipeline};
use Illuminate\Contracts\Queue\{ShouldBeUnique,ShouldQueue};
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\{Cache,DB};

final class RecheckRadarEvidence implements ShouldQueue, ShouldBeUnique
{
    use Queueable;

    public int $tries=1;
    public int $timeout=100;
    public int $uniqueFor=180;

    public function handle(EvidenceRecheck $checker): void
    {
        if (!\App\Domain\News\WorkMode::automatic()) return;
        if (!app()->environment('local') || config('social.auto_publish')!==false ||
            AgentMonitor::held() || Pipeline::quotaWaiting() ||
            DB::table('workflow_runs')->whereIn('status',['ready_for_g4','g4_processing'])->exists()) return;
        $ids=DB::table('workflow_runs as w')->where('w.workflow_type','editorial.g3')
            ->where('w.status','needs_review')->where('w.started_at','>=',now()->subDay())
            ->orderByDesc('w.id')->pluck('w.id');
        foreach ($ids as $id) {
            $key='g4:evidence:next:'.$id;
            if (!Cache::add($key,true,1800)) continue;
            $result=$checker->check($id);
            if (in_array($result,['unmatched','skip','matched'],true)) {
                $revision=DB::table('content_projects as p')->join('content_revisions as r','p.current_revision_id','=','r.id')
                    ->where('p.workflow_run_id',$id)->where('r.revision_no',1)->whereNull('r.authored_by')
                    ->first(['r.id','r.brand_snapshot']);
                if ($revision && (!empty(json_decode($revision->brand_snapshot,true)['creative_recheck']) ||
                    EvidenceRecheck::events($id)->whereNotNull('payload->results')->exists())) {
                    ReviseRadarDraft::dispatch($id,$revision->id)->onConnection('redis')->onQueue('default');
                }
            }
            if ($result==='skip') continue;
            if (in_array($result,['paused','busy','quota','insufficient','partial'],true)) Cache::forget($key);
            Cache::put('g4:evidence:last:'.$id,[$result,now()->timestamp],86400);
            break;
        }
    }
}
