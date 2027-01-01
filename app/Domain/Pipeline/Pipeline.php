<?php

namespace App\Domain\Pipeline;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

final class Pipeline
{
    public const RETRIES = 2;
    public const TEMPORARY = ['groq_quota','invalid_response','gateway_failed','invalid_validate','invalid_schema','invalid_slides','trend_provenance','unknown_hook'];
    public const STAGES = [
        'news'=>['news-intelligence','news_analysis.v2'],
        'trend'=>['trend-research','trend_brief.v1'],
        'preflight'=>['fact-editorial','fact_report.v2'],
        'strategy'=>['instagram-strategist','instagram_strategy.v1'],
        'creative'=>['content-creative','carousel_draft.v2'],
        'humanize'=>['humanizer-id','humanized_draft.v1'],
        'final_qa'=>['fact-editorial','editorial_gate.v2'],
    ];

    public function __construct(private AgentRuntime $runtime) {}

    public static function quotaWaiting(): bool
    {
        $payload=DB::table('workflow_events')->where('event_type','pipeline.ready_for_g4')
            ->where('payload->reason','groq_quota')->latest('id')->value('payload');
        return (json_decode($payload??'{}',true)['retry_at']??0)>time();
    }

    public static function checkpoint(int $id): ?array
    {
        $payload=DB::table('workflow_events')->where('workflow_run_id',$id)
            ->where('event_type','pipeline.ready_for_g4')->latest('id')->value('payload');
        $saved=json_decode($payload??'{}',true,flags:JSON_THROW_ON_ERROR);
        return in_array($saved['reason']??null,[...self::TEMPORARY,'manual_retry'],true) ? $saved : null;
    }

    public function execute(int $id): void
    {
        if (config('social.auto_publish') !== false || (self::checkpoint($id)['retry_at']??0)>time() || ! $this->runtime->available()) {
            return;
        }
        $lock = Cache::lock('g4:workflow:'.$id,600);
        if (! $lock->get()) {
            return;
        }
        try {
            $run = DB::transaction(function () use ($id) {
                $run = DB::table('workflow_runs')->where('workflow_type','editorial.g3')->lockForUpdate()->find($id);
                if (! $run || $run->status !== 'ready_for_g4') {
                    return null;
                }
                self::transition($id,'g4_processing');
                return $run;
            });
            if (! $run) {
                return;
            }
            try {
                $this->process($run);
            } catch (\Throwable $e) {
                $safe = [...self::TEMPORARY,'facts_changed','unknown_evidence','qa_blocked','qa_revise','missing_candidate','missing_assets','checkpoint_mismatch','gateway_denied'];
                self::transition($id,'g4_blocked',['reason'=>in_array($e->getMessage(),$safe,true)?$e->getMessage():'stage_failed']);
            }
        } finally {
            $lock->release();
        }
    }

    private function process(object $run): void
    {
        $entry = DB::table('workflow_events')->where('workflow_run_id',$run->id)->where('event_type','editorial.ready_for_g4')->latest('id')->value('payload');
        $data = json_decode($entry,true,flags:JSON_THROW_ON_ERROR);
        $ids = $data['candidate_ids'];
        $items = DB::table('news_candidates')->whereIn('id',$ids)->where('topic_cluster_id',$data['topic_id'])
            ->orderBy('id')->get(['id','title','summary','published_at'])->all();
        if (! $items || count($items)!==count($ids) || ! in_array($data['lead_id'],$ids,true)
            || $data['human_review_required']!==true || $data['auto_publish']!==false) {
            throw new \RuntimeException('missing_candidate');
        }
        $checkpoint=self::checkpoint($run->id);
        $restoring=$checkpoint!==null;
        $previous = [];
        foreach (self::STAGES as $stage=>[$role,$schema]) {
            $def = DB::table('agent_definitions')->where('code',$role)->firstOrFail();
            $ctx = ['untrusted_rss'=>$items,'lead_id'=>$data['lead_id'],'topic_id'=>$data['topic_id'],'previous'=>$previous];
            if ($restoring) {
                $saved=DB::table('agent_runs')->where('workflow_run_id',$run->id)->where('stage',$stage)->latest('id')->first();
                $compatible=$saved && ($this->runtime instanceof HermesSimulation
                    ? $this->runtime->acceptsStageVersion((string)$saved->model_id)
                    : $saved->model_id===$this->runtime->version());
                if (!$compatible || $saved->schema_version!==$schema ||
                    $saved->news_candidate_id!==$data['lead_id'] || $saved->agent_definition_id!==$def->id) {
                    throw new \RuntimeException('checkpoint_mismatch');
                }
                if ($stage!==$checkpoint['stage']) {
                    $env=json_decode($saved->output_payload,true,flags:JSON_THROW_ON_ERROR);
                    if ($saved->status!=='completed' || $env['correlation_id']!==$run->correlation_id ||
                        $env['schema_version']!==$schema || $env['evidence_ids']!==$ids ||
                        ($env['output']['verdict']??'PASS')!=='PASS' || !empty($env['output']['risk_flags'])) {
                        throw new \RuntimeException('checkpoint_mismatch');
                    }
                    Contract::validate($env,$previous,$data['slide_count']??5);
                    $previous[$stage]=$env['output'];
                    continue;
                }
                if ($saved->status!=='failed' || $saved->id!==$checkpoint['step']) throw new \RuntimeException('checkpoint_mismatch');
                if ($this->runtime instanceof RadarHermes) $this->runtime->resume($stage,$previous,$ctx,$checkpoint['attempt']);
                $restoring=false;
            }
            $hash = hash('sha256',json_encode([$run->correlation_id,$stage,$ctx,$def->skill_manifest,$this->runtime->version()],JSON_THROW_ON_ERROR));
            if ($checkpoint && $stage===$checkpoint['stage']) $hash=hash('sha256',$hash.':'.$checkpoint['step']);
            $start = hrtime(true);
            $step = DB::table('agent_runs')->insertGetId([
                'workflow_run_id'=>$run->id,'correlation_id'=>$run->correlation_id,'stage_key'=>$hash,'stage'=>$stage,
                'news_candidate_id'=>$data['lead_id'],'agent_definition_id'=>$def->id,'status'=>'running',
                'model_id'=>$this->runtime->version(),'schema_version'=>$schema,'started_at'=>now(),
                'input_payload'=>json_encode(['candidate_ids'=>$ids,'input_hash'=>$hash]),'created_at'=>now(),'updated_at'=>now(),
            ]);
            $output=null;
            try {
                $output = $this->runtime->generate($role,$stage,$schema,$ctx);
                $envelope = ['id'=>'stage-'.$step,'correlation_id'=>$run->correlation_id,'event_time'=>now()->toISOString(),
                    'content_revision'=>in_array($stage,['creative','humanize','final_qa'],true)?1:0,
                    'schema_version'=>$schema,'evidence_ids'=>$ids,'retry'=>0,'output'=>$output];
                Contract::validate($envelope,$previous,$data['slide_count']??5);
                $gate = $output['verdict'] ?? 'PASS';
                if (! empty($output['risk_flags'])) {
                    $gate = 'BLOCK';
                }
                DB::table('agent_runs')->where('id',$step)->update([
                    'model_id'=>$this->runtime instanceof HermesSimulation ? $this->runtime->stageVersion() : $this->runtime->version(),
                    'status'=>$gate==='PASS'?'completed':'blocked','output_payload'=>json_encode($envelope,JSON_THROW_ON_ERROR),
                    'cost_usd'=>0,'finished_at'=>now(),'updated_at'=>now(),'latency_ms'=>(int)((hrtime(true)-$start)/1e6),
                ]);
                if ($gate !== 'PASS') {
                    throw new \RuntimeException($gate === 'REVISE' ? 'qa_revise':'qa_blocked');
                }
                $previous[$stage]=$output;
            } catch (\Throwable $e) {
                $reason=$e instanceof \Illuminate\Http\Client\ConnectionException ? 'gateway_failed' : $e->getMessage();
                if (in_array($reason,self::TEMPORARY,true) && empty($output['risk_flags'])
                    && ($output['verdict']??'PASS')==='PASS') {
                    $attempt=($stage===($checkpoint['stage']??null) ? $checkpoint['attempt'] : 0)+1;
                    $retry=time()+($reason==='groq_quota'?300:90)*min(2,$attempt);
                    DB::transaction(function () use ($run,$step,$stage,$attempt,$retry,$reason) {
                        DB::table('agent_runs')->where('id',$step)->where('status','running')
                            ->update(['status'=>'failed','error_code'=>$reason,'finished_at'=>now(),'updated_at'=>now()]);
                        if ($attempt>self::RETRIES) {
                            self::transition($run->id,'g4_blocked',['reason'=>$reason,'stage'=>$stage,'step'=>$step]);
                            return;
                        }
                        self::transition($run->id,'ready_for_g4',['reason'=>$reason,'stage'=>$stage,
                            'step'=>$step,'attempt'=>$attempt,'retry_at'=>$retry]);
                    });
                    return;
                }
                DB::table('agent_runs')->where('id',$step)->where('status','running')
                    ->update(['status'=>'failed','error_code'=>'validation_or_runtime','finished_at'=>now(),'updated_at'=>now()]);
                if ((!empty($output['risk_flags']) || ($output['verdict']??'PASS')!=='PASS') && $reason!=='qa_revise') {
                    throw new \RuntimeException('qa_blocked');
                }
                throw $e;
            }
        }
        if ($restoring) throw new \RuntimeException('checkpoint_mismatch');
        app(ReviewStore::class)->create($run,$data,$previous,$this->runtime->version());
    }

    public static function transition(int $id,string $state,array $metadata=[]): void
    {
        DB::transaction(function () use ($id,$state,$metadata) {
            DB::table('workflow_runs')->where('id',$id)->update(['status'=>$state,'updated_at'=>now()]);
            DB::table('workflow_events')->insert(['workflow_run_id'=>$id,'event_type'=>'pipeline.'.$state,
                'payload'=>json_encode((object)$metadata,JSON_THROW_ON_ERROR),'occurred_at'=>now(),'created_at'=>now(),'updated_at'=>now()]);
        });
    }
}
