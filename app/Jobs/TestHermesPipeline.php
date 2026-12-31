<?php

namespace App\Jobs;

use App\Domain\Pipeline\{HermesSimulation,Pipeline};
use Illuminate\Contracts\Queue\{ShouldBeUnique,ShouldQueue};
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\{Cache,DB,Storage};
use Illuminate\Support\Str;

final class TestHermesPipeline implements ShouldQueue, ShouldBeUnique
{
    use Queueable;

    public int $tries = 1;
    public int $timeout = 480;
    public int $uniqueFor = 600;

    public function handle(): void
    {
        if (!app()->environment('local') || config('social.auto_publish')!==false ||
            DB::transactionLevel() || !app()->runningInConsole()) return;
        $uuid = (string) Str::uuid();
        $runtime = new HermesSimulation();
        $status = ['state'=>'failed'];
        Cache::put('g4:simulation',['state'=>'running'],600);
        DB::beginTransaction();
        try {
            $run = DB::table('workflow_runs')->insertGetId(['workflow_type'=>'editorial.g3','status'=>'ready_for_g4','correlation_id'=>$uuid,'started_at'=>now()]);
            $discovery = DB::table('discovery_runs')->insertGetId(['status'=>'completed','trigger_type'=>'fixture','started_at'=>now(),'sources_total'=>1,'correlation_id'=>$uuid]);
            $topic = DB::table('topic_clusters')->insertGetId(['canonical_title'=>'Fixture','fingerprint'=>hash('sha256',$uuid),'anchor_at'=>now()]);
            $id = DB::table('news_candidates')->insertGetId(['title'=>'Perpustakaan dibuka','summary'=>'12 rak buku.',
                'canonical_url'=>'https://example.org/'.$uuid,'canonical_url_hash'=>hash('sha256',$uuid),'source_guid'=>$uuid,
                'topic_cluster_id'=>$topic,'discovery_run_id'=>$discovery,'freshness_status'=>'unknown','image_candidates'=>'[]','warnings'=>'[]']);
            DB::table('workflow_events')->insert(['workflow_run_id'=>$run,'event_type'=>'editorial.ready_for_g4','occurred_at'=>now(),
                'payload'=>json_encode(['lead_id'=>$id,'topic_id'=>$topic,'candidate_ids'=>[$id],'auto_publish'=>false,'human_review_required'=>true])]);
            (new ProcessEditorialPipeline($run))->handle(new Pipeline($runtime));
            $state = DB::table('workflow_runs')->where('id',$run)->value('status');
            $steps = DB::table('agent_runs')->where('workflow_run_id',$run)->orderBy('id')
                ->get(['stage','status','latency_ms']);
            $project = DB::table('content_projects')->where('workflow_run_id',$run)->first();
            $rev = $project?->current_revision_id;
            $images = $rev ? DB::table('render_assets')->where('content_revision_id',$rev)
                ->where('width',1080)->where('height',1920)->count() : 0;
            $ok = $state==='needs_review' && $images===5 && $runtime->completed===7 &&
                $steps->pluck('stage')->all()===array_keys(Pipeline::STAGES) &&
                $steps->where('status','completed')->count()===7 &&
                !DB::table('editorial_approvals')->where('content_revision_id',$rev)->exists();
            $status = ['state'=>$ok?'needs_review':'blocked','steps'=>$steps->map(fn ($step)=>(array)$step)->all(),
                'images'=>$images,'runtime'=>$runtime->version(),'at'=>now()->toIso8601String()];
        } catch (\Throwable) {
            $status['completed']=$runtime->completed;
        } finally {
            DB::rollBack();
            Storage::disk('local')->deleteDirectory('g4/'.$uuid);
            try { $runtime->cancel(); } catch (\Throwable) {}
            Cache::put('g4:simulation',$status,86400);
        }
    }
}
