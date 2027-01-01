<?php

namespace App\Domain\News;

use App\Jobs\PrepareEditorialCandidate;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

final class EditorialQueue
{
    private const TYPE = 'editorial.g3';
    private const ACTIVE = ['selected','queued','ready_for_g4','failed'];

    private function selections()
    {
        return DB::table('workflow_runs as r')
            ->join('workflow_events as e','e.workflow_run_id','=','r.id')
            ->where('r.workflow_type',self::TYPE)->whereNotIn('r.status',['cancelled','g4_blocked'])
            ->where('e.event_type','editorial.selected');
    }

    public function listing()
    {
        return $this->selections()
            ->join('news_candidates as c','c.id','=',DB::raw("(e.payload->>'lead_id')::bigint"))
            ->selectRaw("r.id,r.status,r.started_at,c.title,c.id as lead_id,c.canonical_url as url,
                (e.payload->>'topic_id')::bigint as topic_id, jsonb_array_length(e.payload->'candidate_ids') as articles,
                r.status='queued' and r.updated_at < ? as stalled", [now()->subMinutes(5)])
            ->orderBy('r.id')->get();
    }

    public function select(int $candidate, ?int $actor, ?int $displayedScore=null): int
    {
        return DB::transaction(function () use ($candidate,$actor,$displayedScore) {
            $item = DB::table('news_candidates')->find($candidate);
            abort_unless($item,404);
            $topic = DB::table('topic_clusters')->lockForUpdate()->find($item->topic_cluster_id);
            abort_unless($topic && $topic->status === 'unreviewed',409);
            abort_if(DB::table('workflow_runs as w')->join('workflow_events as e','e.workflow_run_id','=','w.id')
                ->where('w.workflow_type',self::TYPE)->where('e.event_type','editorial.selected')
                ->whereNotIn('w.status',['cancelled','g4_blocked'])->whereRaw("(e.payload->>'lead_id')::bigint = ?",[$candidate])->exists(),409);
            $ids = [$candidate];
            abort_unless(in_array($candidate,$ids,true),409);
            $id = DB::table('workflow_runs')->insertGetId([
                'correlation_id'=>Str::uuid()->toString(),'workflow_type'=>self::TYPE,'status'=>'selected',
                'started_at'=>now(),'created_at'=>now(),'updated_at'=>now(),
            ]);
            $this->event($id,'selected',['topic_id'=>$topic->id,'lead_id'=>$candidate,'candidate_ids'=>$ids,'displayed_score'=>$displayedScore],$actor);
            return $id;
        });
    }

    public function cancel(int $id, int $actor): void
    {
        DB::transaction(function () use ($id,$actor) {
            $run = $this->lock($id);
            abort_unless($run && in_array($run->status,self::ACTIVE,true),409);
            DB::table('workflow_runs')->where('id',$id)->update(['status'=>'cancelled','finished_at'=>now(),'updated_at'=>now()]);
            $this->event($id,'cancelled',[],$actor);
        });
    }

    public function enqueue(int $id, ?int $actor,int $count=5): void
    {
        abort_unless($count>=1 && $count<=20,422);
        DB::transaction(function () use ($id,$actor,$count) {
            $run = $this->lock($id);
            abort_unless($run && (in_array($run->status,['selected','failed'],true)
                || ($run->status === 'queued' && $run->updated_at < now()->subMinutes(5)->toDateTimeString())),409);
            $attempt = $this->transition($id,'queued',['slide_count'=>$count],$actor);
            DB::afterCommit(function () use ($id,$attempt) {
                try {
                    Bus::dispatch((new PrepareEditorialCandidate($id,$attempt))->onConnection('redis')->onQueue('default'));
                } catch (\Throwable) {
                    $this->finish($id,$attempt,true);
                    abort(503,'Antrean belum tersedia.');
                }
            });
        });
    }

    public function finish(int $id, int $attempt, bool $failed = false): void
    {
        DB::transaction(function () use ($id,$attempt,$failed) {
            $run = $this->lock($id);
            if (! $run || $run->status !== 'queued') {
                return;
            }
            $events = DB::table('workflow_events')->where('workflow_run_id',$id);
            if ((int) (clone $events)->where('event_type','editorial.queued')->max('id') !== $attempt) {
                return;
            }
            $payload = json_decode((clone $events)->where('event_type','editorial.selected')->value('payload'),true,flags:JSON_THROW_ON_ERROR);
            $ids = $payload['candidate_ids'];
            $topic = DB::table('topic_clusters')->where('id',$payload['topic_id'])->where('status','unreviewed')->exists();
            if ($failed || ! $topic || ! in_array($payload['lead_id'],$ids,true)
                || DB::table('news_candidates')->whereIn('id',$ids)->where('topic_cluster_id',$payload['topic_id'])->count() !== count($ids)) {
                $this->transition($id,'failed',[]);
                return;
            }
            // Handoff only. The G4 runner must claim a still-ready run before doing any work.
            $queued=json_decode((clone $events)->where('id',$attempt)->value('payload'),true);
            $this->transition($id,'ready_for_g4',[
                'slide_count'=>$queued['slide_count']??5,
                'workflow_run_id'=>$id, 'topic_id'=>$payload['topic_id'], 'lead_id'=>$payload['lead_id'],
                'candidate_ids'=>$ids, 'agent_role'=>'news-intelligence', 'schema'=>'news_analysis.v2',
                'human_review_required'=>true,'auto_publish'=>false,
            ]);
            DB::afterCommit(fn()=>\App\Jobs\ProcessRadarReview::dispatch($id)->onConnection('redis')->onQueue('default'));
        });
    }

    private function lock(int $id): ?object
    {
        return DB::table('workflow_runs')->where('workflow_type',self::TYPE)->lockForUpdate()->find($id);
    }

    private function transition(int $id, string $status, array $payload, ?int $actor = null): int
    {
        DB::table('workflow_runs')->where('id',$id)->update(['status'=>$status,'updated_at'=>now()]);
        return $this->event($id,$status,$payload,$actor);
    }

    private function event(int $id, string $action, array $payload, ?int $actor = null): int
    {
        DB::table('audit_logs')->insert(['action'=>'editorial.'.$action,'actor_id'=>$actor,
            'subject_type'=>'workflow_run','subject_id'=>$id,'payload'=>'{}','created_at'=>now()]);
        return DB::table('workflow_events')->insertGetId([
            'workflow_run_id'=>$id,'event_type'=>'editorial.'.$action,'payload'=>json_encode((object) $payload,JSON_THROW_ON_ERROR),
            'occurred_at'=>now(),'created_at'=>now(),'updated_at'=>now(),
        ]);
    }
}
