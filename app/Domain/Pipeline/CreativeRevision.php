<?php

namespace App\Domain\Pipeline;

use Illuminate\Support\Facades\{Cache,DB};
use RuntimeException;
use Symfony\Component\Process\Process;

final class CreativeRevision
{
    public function __construct(private ReviewStore $store) {}

    public function run(int $id,int $revision,bool $polish=false): string
    {
        if (!app()->runningInConsole() || !app()->environment('local') || config('social.auto_publish')!==false ||
            AgentMonitor::held() || Pipeline::quotaWaiting()) return 'paused';
        $lock=Cache::lock('g4:radar:processing',420);
        if (!$lock->get()) return 'busy';
        try {
            $run=DB::table('workflow_runs')->where('workflow_type','editorial.g3')->where('status','needs_review')
                ->where('started_at','>=',now()->subDay())->find($id);
            $rev=DB::table('content_revisions')->whereNull('authored_by')->where('revision_no',$polish?2:1)->find($revision);
            if (!$run || !$rev || DB::table('editorial_approvals')->where('content_revision_id',$revision)->exists()) return 'skip';
            $digest=$this->store->digest($rev);
            [,,$owner]=$this->store->editable($revision,$digest);
            if ($owner->id!==$id) return 'skip';
            $runtime=new RadarHermes($run);
            if (!$runtime->general || !$runtime->available()) return 'paused';
            $brand=json_decode($rev->brand_snapshot,true,flags:JSON_THROW_ON_ERROR);
            if ($polish && empty($brand['creative_revision_of'])) return 'skip';
            if (($brand['runtime']??null)!==$runtime->version()) return 'changed';
            $snapshot=json_decode(file_get_contents(base_path('../g4-runtime/jobs/'.$runtime->run.'.json')),true,flags:JSON_THROW_ON_ERROR);
            $source=$snapshot['source'];
            $publisher=$source['publisher'];
            $checks=ClaimReview::checks($id,$snapshot);
            $slides=DB::table('content_slides')->where('content_revision_id',$revision)->orderBy('slide_index')
                ->get(['slide_index as index','body']);
            $rows=ClaimReview::rows($slides,$rev->caption,$checks,$source['summary'],$publisher);
            if ($polish && array_filter($rows,fn($r)=>!$r['evidence'])) return 'manual';
            $facts=self::facts($rows,$checks,$publisher);
            if (!$facts) return 'awaiting_evidence';
            if (count($facts)>20) return 'manual';
            $key='g4:creative:headline-v2:'.hash('sha256',json_encode([$id,$revision,$digest,$facts],JSON_THROW_ON_ERROR));
            $copy=Cache::remember($key,86400,fn()=>self::compose($facts,$publisher,$this->plan($runtime,$facts,$publisher)));
            $newRows=ClaimReview::rows(array_map(fn($s)=>(object)$s,$copy['slides']),$copy['caption'],$checks,$source['summary'],$publisher);
            if (!$newRows || array_filter($newRows,fn($row)=>!$row['evidence'])) return 'manual';
            if (AgentMonitor::held()) return 'paused';
            $order=array_fill(0,count($copy['slides']),0);
            $order[0]=1;
            $this->store->revise($revision,$digest,$copy,null,null,['order'=>$order,'automatic'=>true,'polish'=>$polish]);
            Cache::forget($key);
            return 'needs_review';
        } finally {
            $lock->release();
        }
    }

    public static function facts(array $rows,array $checks,string $publisher): array
    {
        $facts=[];
        foreach ($rows as $row) {
            if (!$row['evidence'] || !empty($row['conflicts'])) continue;
            $text=$row['text'];
            // Prefer the complete corroborated wording, including place and time.
            foreach ($checks as $check) {
                if (($check['status']??null)!=='matched' || empty($check['claim'])) continue;
                $test=ClaimReview::rows([(object)['index'=>1,'body'=>$text]],'',[$check],$text);
                if (!empty($test[0]['evidence']) && in_array($check['url'],array_column($row['evidence'],'url'),true)) {
                    $text=$check['claim'];
                    break;
                }
            }
            $text=trim(preg_replace('/^Menurut '.preg_quote($publisher,'/').',\s*/iu','',$text));
            if (!$text || mb_strlen($text)>220 || preg_match('~@|https?://|[a-z0-9_-]{40,}|bearer\s|password|access.token|private.key|\d{10,}|<[^>]+>~iu',$text)) continue;
            $facts[mb_strtolower($text)]=$text;
        }
        return array_values($facts);
    }

    public static function compose(array $facts,string $publisher,array $plan): array
    {
        $slides=$plan['slides']??null;
        $caption=$plan['caption']??null;
        if (!$facts || count($facts)>20 || !is_array($slides) || !array_is_list($slides) ||
            count($slides)!==count($facts) || !is_array($caption) || !array_is_list($caption) ||
            !$caption || count($caption)>3 || count(array_unique($caption,SORT_REGULAR))!==count($caption)) {
            throw new RuntimeException('invalid_plan');
        }
        $used=[];
        $output=[];
        foreach ($slides as $i=>$slide) {
            $id=$slide['fact']??null;
            $title=$slide['title']??null;
            if (!is_int($id) || !isset($facts[$id-1]) || isset($used[$id]) ||
                !is_string($title) || mb_strlen(trim($title))<3 || mb_strlen($title)>60) throw new RuntimeException('invalid_slide');
            $body=$facts[$id-1];
            $used[$id]=true;
            $choices=VerifiedHeadline::choices($body,$publisher);
            $title=in_array(trim($title),$choices,true)?trim($title):$choices[0];
            $output[]=['index'=>$i+1,'title'=>$title,'body'=>VerifiedHeadline::sentence($body)];
        }
        $lines=[];
        foreach ($caption as $id) {
            if (!is_int($id) || !isset($facts[$id-1])) throw new RuntimeException('invalid_caption');
            $lines[]=$lines ? VerifiedHeadline::sentence($facts[$id-1]) : $facts[$id-1];
        }
        return ['slides'=>$output,'caption'=>'Menurut '.$publisher.', '.implode("\n",$lines)."\n\nBelum diverifikasi secara independen.",'hashtags'=>[]];
    }

    private function plan(RadarHermes $runtime,array $facts,string $publisher): array
    {
        $root=base_path('../g4-runtime');
        $env=array_fill_keys(array_unique(array_merge(array_keys(getenv()),array_keys($_ENV))),false);
        $process=new Process([$root.'/hermes-env/bin/python','-I','-B',base_path('tools/g4/revise.py')],$root,$env);
        $process->setTimeout(48);
        $choices=array_map(fn($fact)=>VerifiedHeadline::choices($fact,$publisher),$facts);
        $process->setInput(json_encode(['job'=>$runtime->run,'profile'=>$runtime->profile,'facts'=>$facts,'headlines'=>$choices],JSON_THROW_ON_ERROR));
        $process->run();
        if (!$process->isSuccessful()) throw new RuntimeException($process->getExitCode()===75?'groq_quota':'creative_failed');
        return json_decode($process->getOutput(),true,flags:JSON_THROW_ON_ERROR);
    }
}
