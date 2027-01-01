<?php
use App\Domain\Pipeline\{AgentRuntime,Pipeline,Contract};
use App\Domain\News\EditorialQueue;
use Illuminate\Support\Facades\{DB,Storage};

if (PHP_SAPI!=='cli'||!app()->environment('local','testing')||config('social.auto_publish')!==false) exit(1);
$assert=static function($condition){if(!$condition)throw new LogicException('fixture failed');};
DB::beginTransaction();
$uuid=null;
try {
    $key=(string)Illuminate\Support\Str::uuid();
    $discovery=DB::table('discovery_runs')->insertGetId(['status'=>'completed','trigger_type'=>'fixture','started_at'=>now(),'sources_total'=>1,'correlation_id'=>$key]);
    $topic=DB::table('topic_clusters')->insertGetId(['canonical_title'=>'Fixture','fingerprint'=>hash('sha256',$key),'anchor_at'=>now()]);
    $candidate=DB::table('news_candidates')->insertGetId(['title'=>'Perpustakaan dibuka','summary'=>'12 rak buku.',
        'canonical_url'=>'https://example.org/'.$key,'canonical_url_hash'=>hash('sha256',$key),'source_guid'=>$key,
        'topic_cluster_id'=>$topic,'discovery_run_id'=>$discovery,'freshness_status'=>'unknown','image_candidates'=>'[]','warnings'=>'[]']);
    $queue=new EditorialQueue;
    $id=$queue->select($candidate,null);
    $uuid=DB::table('workflow_runs')->find($id)->correlation_id;
    $queue->enqueue($id,null,7);
    $queue->finish($id,DB::table('workflow_events')->where('workflow_run_id',$id)->max('id'));
    $runtime=new class implements AgentRuntime {
        public array $calls=[];
        public string $scenario='normal';
        public function available():bool{return true;}
        public function version():string{return 'fixture';}
        public function generate(string $role,string $stage,string $schema,array $context):array {
            $this->calls[]=$stage;
            if ($this->scenario==='exhaust') throw new RuntimeException('invalid_response');
            if ($this->scenario==='normal' && $stage==='strategy' && array_count_values($this->calls)[$stage]<=2) throw new RuntimeException('invalid_response');
            if ($this->scenario==='revise' && $stage==='preflight') {
                return ['verdict'=>'REVISE','claims'=>[['claim'=>'12 rak buku','evidence_id'=>$context['lead_id']]],'risk_flags'=>[]];
            }
            if ($this->scenario==='normal' && in_array($stage,['trend','humanize'],true) && array_count_values($this->calls)[$stage]===1) throw new RuntimeException('groq_quota');
            $slides=array_map(fn($i)=>['index'=>$i,'title'=>'Buku','body'=>'12 rak buku.'],range(1,7));
            $copy=['slides'=>$slides,'caption'=>'Uji','hashtags'=>['#Buku']];
            $hook=fn($text)=>['text'=>$text,'score'=>null,'score_method'=>'not_available'];
            return match($stage){
                'news'=>['shortlist'=>[$context['lead_id']],'rationale'=>'Fixture'],
                'trend'=>['window_days'=>30,'coverage'=>'unavailable','source_signals'=>[],'warnings'=>['Fixture']],
                'preflight'=>['verdict'=>'PASS','claims'=>[['claim'=>'12 rak buku','evidence_id'=>$context['lead_id']]],'risk_flags'=>[]],
                'strategy'=>['angle'=>'Buku','strategy_source'=>'internal','hook_candidates'=>[$hook('Buku'),$hook('Baca'),$hook('Rak')],
                    'recommended_hook'=>'Buku','slide_plan'=>array_column($slides,'title')],
                'creative'=>$copy,'humanize'=>$copy+['substantive_change_detected'=>false,'diff_summary'=>[]],
                'final_qa'=>['verdict'=>'PASS','reason'=>'Fixture','risk_flags'=>[]],
            };
        }
    };
    require __DIR__.'/queue-recovery.php';
    foreach (['trend','strategy','strategy','humanize'] as $paused) {
        (new Pipeline($runtime))->execute($id);
        $assert(($paused==='strategy'||Pipeline::quotaWaiting()) && Pipeline::checkpoint($id)['stage']===$paused);
        $assert(DB::table('workflow_runs')->find($id)->status==='ready_for_g4');
        (new Pipeline($runtime))->execute($id);
        $saved=Pipeline::checkpoint($id);
        $saved['retry_at']=time()-1;
        Pipeline::transition($id,'ready_for_g4',$saved);
    }
    (new Pipeline($runtime))->execute($id);
    $assert($runtime->calls===['news','trend','trend','preflight','strategy','strategy','strategy','creative','humanize','humanize','final_qa']);
    echo DB::table('agent_runs')->where('workflow_run_id',$id)->pluck('status','stage');
    echo json_decode(DB::table('workflow_events')->where('workflow_run_id',$id)->latest('id')->value('payload'),true)['reason']??'';
    $assert(DB::table('workflow_runs')->find($id)->status==='needs_review');
    $revision=DB::table('content_projects')->where('workflow_run_id',$id)->value('current_revision_id');
    $assert(DB::table('render_assets')->where('content_revision_id',$revision)->count()===7);
    echo "7 slides needs_review OK ";
    $envelope=json_decode(DB::table('agent_runs')->where('workflow_run_id',$id)->where('stage','creative')->value('output_payload'),true);
    try {Contract::validate($envelope,[],6);$assert(false);} catch(RuntimeException $e){$assert($e->getMessage()==='invalid_validate');}
    echo "mismatch rejected OK ";
} finally {
    DB::rollBack();
    if ($uuid) Storage::disk('local')->deleteDirectory('g4/'.$uuid);
}
