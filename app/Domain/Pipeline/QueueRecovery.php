<?php

namespace App\Domain\Pipeline;

use App\Domain\News\EditorialQueue;
use Illuminate\Support\Facades\DB;

final class QueueRecovery
{
    private const LABELS = [
        'news'=>'Seleksi berita','trend'=>'Riset tren','preflight'=>'Cek fakta',
        'strategy'=>'Strategi','creative'=>'Penulisan','humanize'=>'Penyuntingan bahasa','final_qa'=>'Pemeriksaan akhir',
    ];

    public static function describe(int $id,string $status): ?array
    {
        if ($status==='ready_for_g4') {
            $saved=Pipeline::checkpoint($id);
            if (!$saved) return null;
            $stage=self::LABELS[$saved['stage']]??'Proses AI';
            $at=(int)$saved['retry_at'];
            $note=$at>time() ? 'Percobaan berikutnya paling cepat '.now()->setTimestamp($at)->timezone('Asia/Jakarta')->format('H:i').' WIB.' : 'Menunggu giliran worker.';
            $label=$saved['reason']==='manual_retry' ? 'Dilanjutkan' : 'Coba ulang '.$saved['attempt'].'/'.Pipeline::RETRIES;
            return compact('stage','label','note');
        }
        if ($status!=='g4_blocked') return null;
        $reason=DB::table('workflow_events')->where('workflow_run_id',$id)->where('event_type','pipeline.g4_blocked')
            ->latest('id')->value('payload->reason');
        $last=DB::table('agent_runs')->where('workflow_run_id',$id)->latest('id')
            ->first(['id','stage','status','error_code','output_payload','news_candidate_id']);
        $stage=self::LABELS[$last->stage??'']??'Persiapan';
        $action=null;
        $label='Perlu diperiksa';
        $note='Periksa proses ini bersama pengelola sebelum melanjutkan.';
        $verdict=json_decode($last->output_payload??'{}',true)['output']['verdict']??null;
        if ($reason==='evidence_missing' || ($last && $last->status==='blocked' && $last->stage==='preflight' && $verdict==='REVISE')) {
            $stage='Cek fakta';
            $label='Perlu bukti';
            $note=$reason==='evidence_missing' ? 'Belum ada pembanding baru. Coba lagi setelah ada liputan lain.'
                : 'Pemeriksa fakta meminta revisi. Proses baru hanya dimulai jika ada pembanding dari penerbit lain.';
            $action='evidence';
        } elseif ($last?->status==='blocked' || in_array($reason,['qa_blocked','qa_revise','facts_changed','unknown_evidence'],true)) {
            $label='Tinjauan redaksi';
            $note='Pemeriksaan editorial menahan berita ini. Periksa kembali sumber dan klaimnya.';
        } elseif ($last?->status==='failed' && isset(self::LABELS[$last->stage]) &&
            (in_array($reason,Pipeline::TEMPORARY,true) ||
             ($reason==='stage_failed' && $last->error_code==='validation_or_runtime'))) {
            $label='Kendala teknis';
            $note=match($reason) {
                'groq_quota','gateway_failed'=>'Layanan AI belum tersedia.',
                'trend_provenance'=>'Sinyal tren tidak sesuai dengan data yang tersedia.',
                'stage_failed'=>'Tahap ini gagal. Rincian gangguan lama tidak tersedia.',
                default=>'Jawaban AI tidak lengkap atau formatnya tidak sesuai.',
            };
            $run=DB::table('workflow_runs')->find($id);
            $file=base_path('../g4-runtime/jobs/'.RadarProfile::key($run));
            $item=DB::table('news_candidates')->find($last->news_candidate_id);
            if ($item && is_file($file.'.json') && ($last->stage==='news' || is_file($file.'.used'))) {
                try {
                    $excluded=self::excludedPublishers($item);
                    $profile=json_decode(file_get_contents($file.'.json'),true,flags:JSON_THROW_ON_ERROR);
                    if ($excluded && (empty($profile['reference_url']) || in_array(WebEvidence::publisher($profile['reference_url']),$excluded,true))) {
                        return ['stage'=>'Cek fakta','label'=>'Perlu bukti','note'=>'Percobaan sebelumnya memerlukan pembanding dari penerbit lain.','action'=>'evidence'];
                    }
                    $action='resume';
                } catch (\RuntimeException|\JsonException) {
                    $note='Riwayat sumber tidak dapat diperiksa. Hubungi pengelola.';
                }
            }
        }
        return compact('stage','label','note','action');
    }

    public static function recover(int $id,int $actor,string $action): void
    {
        abort_unless(app()->environment('local') && config('social.auto_publish')===false,403);
        DB::transaction(function () use ($id,$actor,$action) {
            $run=DB::table('workflow_runs')->where('workflow_type','editorial.g3')->lockForUpdate()->find($id);
            abort_unless($run && $run->status==='g4_blocked',409);
            $event=DB::table('workflow_events')->where('workflow_run_id',$id);
            $entry=json_decode((clone $event)->where('event_type','editorial.ready_for_g4')->latest('id')->value('payload')??'{}',true);
            $candidate=$entry['lead_id']??null;
            abort_unless($candidate && $entry['candidate_ids']===[$candidate] && $entry['auto_publish']===false &&
                $entry['human_review_required']===true && (self::describe($id,$run->status)['action']??null)===$action,409);
            $topic=DB::table('topic_clusters')->where('status','unreviewed')->lockForUpdate()->find($entry['topic_id']);
            abort_unless($topic && DB::table('news_candidates')->where('topic_cluster_id',$topic->id)->where('id',$candidate)->exists(),409);
            abort_if(DB::table('workflow_runs as w')->join('workflow_events as e','e.workflow_run_id','=','w.id')
                ->where('w.workflow_type','editorial.g3')->where('e.event_type','editorial.selected')
                ->whereRaw("(e.payload->>'lead_id')::bigint = ?",[$candidate])->where('w.status','!=','cancelled')
                ->where(fn($q)=>$q->where('w.id','>',$id)->orWhere('w.status','!=','g4_blocked'))->exists(),409);
            if ($action==='evidence') {
                $queue=app(EditorialQueue::class);
                $score=(clone $event)->where('event_type','editorial.selected')->value('payload->displayed_score');
                $new=$queue->select($candidate,$actor,$score);
                $queue->enqueue($new,$actor,$entry['slide_count']??5);
                return;
            }
            $file=base_path('../g4-runtime/jobs/'.RadarProfile::key($run));
            $last=DB::table('agent_runs')->where('workflow_run_id',$id)->latest('id')->first();
            abort_unless($last && $last->news_candidate_id===$candidate && is_file($file.'.json') &&
                ($last->stage==='news' || is_file($file.'.used')) && (new RadarHermes($run))->acceptsStageVersion((string)$last->model_id),409);
            Pipeline::transition($id,'ready_for_g4',['reason'=>'manual_retry','stage'=>$last->stage,
                'step'=>$last->id,'attempt'=>0,'retry_at'=>time(),'actor_id'=>$actor]);
        });
    }

    public static function excludedPublishers(object $item): array
    {
        $runs=DB::table('workflow_runs as w')->join('agent_runs as a','a.workflow_run_id','=','w.id')
            ->where('w.workflow_type','editorial.g3')->where('w.status','g4_blocked')->where('a.status','blocked')
            ->where('a.news_candidate_id',$item->id)->where('a.stage','preflight')
            ->whereRaw("a.output_payload->'output'->>'verdict'='REVISE'")->get(['w.correlation_id']);
        if ($runs->isEmpty()) return [];
        $seen=[WebEvidence::publisher($item->canonical_url)];
        foreach ($runs as $run) {
            $path=base_path('../g4-runtime/jobs/'.RadarProfile::key($run).'.json');
            if (!is_file($path)) throw new \RuntimeException('selection_changed');
            $url=json_decode(file_get_contents($path),true,flags:JSON_THROW_ON_ERROR)['reference_url']??null;
            if ($url) $seen[]=WebEvidence::publisher($url);
        }
        return array_values(array_unique($seen));
    }
}
