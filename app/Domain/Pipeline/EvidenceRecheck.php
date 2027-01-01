<?php

namespace App\Domain\Pipeline;

use Illuminate\Support\Facades\{Cache,DB};
use Symfony\Component\Process\Process;

final class EvidenceRecheck
{
    public const EVENT='editorial.web_comparison';

    public function check(int $id): string
    {
        if (!app()->environment('local') || config('social.auto_publish')!==false ||
            AgentMonitor::held() || Pipeline::quotaWaiting()) return 'paused';
        $lock=Cache::lock('g4:radar:processing',120);
        if (!$lock->get()) return 'busy';
        try {
            $run=DB::table('workflow_runs')->where('workflow_type','editorial.g3')->where('status','needs_review')
                ->where('started_at','>=',now()->subDay())->find($id);
            if (!$run) return 'skip';
            $key=RadarProfile::key($run);
            $path=base_path('../g4-runtime/jobs/'.$key.'.json');
            if (!is_file($path)) return 'skip';
            $snapshot=json_decode(file_get_contents($path),true,flags:JSON_THROW_ON_ERROR);
            $source=$snapshot['source'];
            $lead=DB::table('news_candidates')->find($snapshot['candidate']);
            if (!$lead || $lead->title!==$source['title'] || $lead->summary!==$source['summary']) return 'changed';
            $revision=DB::table('content_projects')->where('workflow_run_id',$id)->value('current_revision_id');
            $rev=DB::table('content_revisions')->find($revision);
            if (!$rev) return 'skip';
            $slides=DB::table('content_slides')->where('content_revision_id',$revision)
                ->orderBy('slide_index')->get(['slide_index as index','body']);
            $checks=ClaimReview::checks($id,$snapshot);
            $rows=ClaimReview::rows($slides,$rev->caption,$checks,$source['summary'],$source['publisher']);
            $pending=self::pending($rows);
            if (!$pending) return 'skip';
            $known=[];
            foreach ($checks as $check) {
                $domain=WebEvidence::publisher($check['url']);
                if (WebEvidence::allowed($check['url'],$check['reference']['publisher']) || RadarEvidence::reviewed($check['url'])) {
                    $known[$domain]=['url'=>$check['url'],'data'=>$check['reference']];
                }
            }
            $seen=array_keys($known);
            $ref=null;
            if (count($seen)<5) {
                $ref=RadarEvidence::curated($lead,$seen) ??
                    app(WebEvidence::class)->find($lead,$seen,array_column($pending,'text'));
            }
            // Existing publishers may have verified only one sentence on the earlier pass.
            foreach ($known as $candidate) {
                if ($ref) break;
                if (self::targets($pending,$candidate['data']['publisher'])) $ref=$candidate;
            }
            if (!$ref) return 'unmatched';
            $targets=self::targets($pending,$ref['data']['publisher']);
            if (!$targets) return 'skip';
            $runtime=new RadarHermes($run);
            $root=base_path('../g4-runtime');
            $env=array_fill_keys(array_unique(array_merge(array_keys(getenv()),array_keys($_ENV))),false);
            $process=new Process([$root.'/hermes-env/bin/python','-I','-B',base_path('tools/g4/recheck.py')],$root,$env);
            $process->setTimeout(48);
            $process->setInput(json_encode(['job'=>$key,'profile'=>$runtime->profile,'reference'=>$ref['data'],
                'targets'=>$targets],JSON_THROW_ON_ERROR));
            $process->run();
            if ($process->getExitCode()===75) {
                Cache::put('radar:cooldown',true,660);
                return 'quota';
            }
            if (!$process->isSuccessful()) return 'error';
            $out=json_decode($process->getOutput(),true,flags:JSON_THROW_ON_ERROR);
            $source['reference']=$ref['data'];
            $results=self::evaluate($source,$targets,$out);
            if (!$results) return 'error';
            return $this->save($id,$revision,$ref,$results,count($pending));
        } finally {
            $lock->release();
        }
    }

    public static function pending(array $rows): array
    {
        $pending=array_filter($rows,fn($r)=>!$r['evidence'] && count($r['examined'])<5 &&
            mb_strlen($r['text'])<=1200 && !preg_match('~@|https?://|[a-z0-9_-]{40,}|bearer\s|password|access.token|private.key|\d{10,}|<[^>]+>~iu',$r['text']));
        usort($pending,fn($a,$b)=>count($a['examined'])<=>count($b['examined']));
        return $pending;
    }

    public static function targets(array $pending,string $publisher): array
    {
        $rows=array_filter($pending,fn($row)=>!in_array($publisher,$row['examined'],true));
        return array_slice(array_column($rows,'text'),0,8);
    }

    public static function evaluate(array $source,array $targets,array $out): array
    {
        $items=$out['results']??null;
        if (!is_array($items) || !array_is_list($items) || count($items)!==count($targets)) return [];
        $results=[];
        foreach ($items as $item) {
            $i=$item['index']??null;
            if (!is_int($i) || !isset($targets[$i-1]) ||
                !in_array($item['relation']??null,['supported','insufficient','conflict'],true)) return [];
            $text=$targets[$i-1];
            $hash=hash('sha256',$text);
            if (isset($results[$hash])) return [];
            $result=$item['relation'];
            if ($result==='supported') {
                $report=['comparison'=>$item,'claims'=>[['claim'=>$text]],'verdict'=>'PASS','risk_flags'=>[]];
                RadarEvidence::compare($source,$report);
                $result=$report['verdict']==='PASS'?'matched':'insufficient';
            }
            $results[$hash]=$result;
        }
        return $results;
    }

    private function save(int $id,int $revision,array $ref,array $results,int $remaining): string
    {
        if (!WebEvidence::allowed($ref['url'],$ref['data']['publisher']) && !RadarEvidence::reviewed($ref['url'])) return 'skip';
        return DB::transaction(function () use ($id,$revision,$ref,$results,$remaining) {
            $run=DB::table('workflow_runs')->lockForUpdate()->find($id);
            if ($run->status!=='needs_review' || DB::table('content_projects')->where('workflow_run_id',$id)
                ->value('current_revision_id')!==$revision) return 'skip';
            $matched=count(array_filter($results,fn($s)=>$s==='matched'));
            $status=$matched===0?'insufficient':($matched===$remaining?'matched':'partial');
            DB::table('workflow_events')->insert(['workflow_run_id'=>$id,'event_type'=>self::EVENT,
                'payload'=>json_encode(['url'=>$ref['url'],'status'=>$status,'results'=>$results,
                    'revision'=>$revision,'reference'=>$ref['data']],JSON_THROW_ON_ERROR),
                'occurred_at'=>now(),'created_at'=>now(),'updated_at'=>now()]);
            return $status;
        });
    }

    public static function events(int $id)
    {
        return DB::table('workflow_events')->where('workflow_run_id',$id)->where('event_type',self::EVENT);
    }
}
