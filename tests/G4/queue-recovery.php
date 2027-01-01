<?php
// Included by draft-count.php in its rollback-only synthetic workflow.
use App\Domain\Pipeline\{Pipeline,QueueRecovery,RadarHermes,RadarProfile};
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpKernel\Exception\HttpException;

if (PHP_SAPI!=='cli' || !isset($runtime,$candidate,$id) || DB::transactionLevel()<1) exit(1);
$actor=(int) DB::table('users')->value('id');
$reject=static function ($action) use ($assert,$actor,$id) {
    try { QueueRecovery::recover($id,$actor,$action); $assert(false); }
    catch (HttpException $e) { $assert($e->getStatusCode()===409); }
};
foreach (['exhaust','revise'] as $scenario) {
    DB::beginTransaction();
    $paths=[];
    try {
        $fake=clone $runtime;
        $fake->scenario=$scenario;
        $pipeline=new Pipeline($fake);
        $pipeline->execute($id);
        $status=fn()=>DB::table('workflow_runs')->find($id)->status;
        if ($scenario==='exhaust') {
            foreach ([1,2] as $attempt) {
                $saved=Pipeline::checkpoint($id);
                $assert($saved['attempt']===$attempt && $saved['retry_at']>time());
                $assert(QueueRecovery::describe($id,$status())['label']==="Coba ulang $attempt/2");
                $pipeline->execute($id);
                $assert(count($fake->calls)===$attempt);
                $saved['retry_at']=time()-1;
                Pipeline::transition($id,'ready_for_g4',$saved);
                $pipeline->execute($id);
            }
            $assert($fake->calls===['news','news','news']);
        }
        $assert($status()==='g4_blocked');
        if (app()->environment('local')) {
            $run=DB::table('workflow_runs')->find($id);
            $key=RadarProfile::key($run);
            $base=base_path('../g4-runtime/jobs/'.$key);
            $manifest=json_encode(['run'=>$key,'candidate'=>$candidate,'reference_url'=>'https://example.net/fixture','source'=>[]]);
            foreach (['.json'=>$manifest,'.used'=>''] as $ext=>$body) {
                $fp=fopen($base.$ext,'xb');
                $assert($fp!==false);
                $paths[]=$base.$ext;
                fwrite($fp,$body);
                fclose($fp);
            }
            $action=QueueRecovery::describe($id,$status())['action'];
            if ($scenario==='exhaust') {
                $assert($action==='resume');
                $reject('evidence');
                $reject('resume'); // incompatible runtime
                DB::table('agent_runs')->where('workflow_run_id',$id)->update(['model_id'=>(new RadarHermes($run))->version()]);
                QueueRecovery::recover($id,$actor,'resume');
                $assert($status()==='ready_for_g4' && Pipeline::checkpoint($id)['stage']==='news');
                $reject('resume');
            } else {
                $assert($action==='evidence' && $fake->calls===['news','trend','preflight']);
                $assert(count(QueueRecovery::excludedPublishers(DB::table('news_candidates')->find($candidate)))===2);
                $reject('resume');
                QueueRecovery::recover($id,$actor,'evidence');
                $new=DB::table('workflow_events')->where('event_type','editorial.selected')
                    ->where('payload->lead_id',$candidate)->where('workflow_run_id','>',$id)->value('workflow_run_id');
                $attempt=DB::table('workflow_events')->where('event_type','editorial.queued')->where('workflow_run_id',$new)->first();
                $assert($status()==='g4_blocked' && json_decode($attempt->payload,true)['slide_count']===7);
                $reject('evidence');
                $queue->finish($new,$attempt->id);
                // Without a publication date neither matcher can fetch or return a comparison.
                $assert(DB::table('news_candidates')->find($candidate)->published_at===null);
                $search=DB::table('workflow_runs')->find($new);
                try { RadarProfile::prepare($search); $assert(false); }
                catch (RuntimeException $e) { $assert($e->getMessage()==='evidence_missing'); }
                $assert(!is_file(base_path('../g4-runtime/jobs/'.RadarProfile::key($search).'.json')));
                $assert(!DB::table('agent_runs')->where('workflow_run_id',$new)->exists());
                echo 'no evidence held OK ';
            }
        }
        echo "$scenario OK ";
    } finally {
        DB::rollBack();
        foreach ($paths as $path) unlink($path);
    }
}
