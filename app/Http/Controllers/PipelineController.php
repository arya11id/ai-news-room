<?php

namespace App\Http\Controllers;

use App\Domain\Pipeline\{ReviewStore,Studio};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{DB,Storage};
use Inertia\Inertia;

final class PipelineController
{
    public function index(Request $request)
    {
        $groups = [
            'selected'=>['selected','failed'],
            'running'=>['queued','ready_for_g4','g4_processing'],
            'review'=>['needs_review','review_changes_requested'],
            'blocked'=>['g4_blocked'],'approved'=>['review_approved'],
        ];
        $tab = $request->query('status','all');
        abort_unless(is_string($tab) && ($tab==='all' || isset($groups[$tab])),404);
        $query = DB::table('workflow_runs as w')->join('workflow_events as e','e.workflow_run_id','=','w.id')
            ->where('e.event_type','editorial.selected')->where('w.workflow_type','editorial.g3')
            ->whereNotIn('w.status',['cancelled'])
            ->join('news_candidates as c','c.id','=',DB::raw("(e.payload->>'lead_id')::bigint"))
            ->where(function ($q) {
                $q->where('w.status','!=','g4_blocked')->orWhereNotExists(function ($later) {
                    $later->selectRaw('1')->from('workflow_runs as newer')
                        ->join('workflow_events as n','n.workflow_run_id','=','newer.id')
                        ->where('n.event_type','editorial.selected')->where('newer.status','!=','cancelled')
                        ->whereColumn('newer.id','>','w.id')->whereRaw("n.payload->>'lead_id'=e.payload->>'lead_id'");
                });
            });
        $counts=(clone $query)->selectRaw('w.status,count(*) as n')->groupBy('w.status')->pluck('n','status');
        $totals=['all'=>$counts->sum()];
        foreach ($groups as $key=>$states) $totals[$key]=$counts->only($states)->sum();
        if ($tab!=='all') $query->whereIn('w.status',$groups[$tab]);
        $items=$query->orderByDesc('w.id')->paginate(20,[
            'w.id','w.status','w.started_at','c.id as candidate','c.title',
            DB::raw("(e.payload->>'displayed_score')::integer as score"),
            DB::raw("w.status='queued' and w.updated_at < now() - interval '5 minutes' as stalled")
        ])->withQueryString();
        $labels=\App\Domain\News\RadarCategories::labels($items->getCollection()->map(fn($row)=>(object)['id'=>$row->candidate,'title'=>$row->title]));
        foreach ($items as $item) {
            $item->category=\App\Domain\News\RadarCategories::LABELS[$labels[$item->candidate]];
        }
        return Inertia::render('Queue',compact('items','totals','tab'));
    }

    public function show(Request $request,int $id,ReviewStore $store)
    {
        $row = DB::table('workflow_runs as w')->join('workflow_events as e','e.workflow_run_id','=','w.id')
            ->where('e.event_type','editorial.ready_for_g4')->where('w.workflow_type','editorial.g3')
            ->where('w.id',$id)->whereIn('w.status',['needs_review','review_changes_requested'])
            ->join('news_candidates as c','c.id','=',DB::raw("(e.payload->>'lead_id')::bigint"))
            ->first(['w.id','w.status','c.title','c.canonical_url','e.payload']);
        abort_unless($row,404);
        $ids = json_decode($row->payload,true)['candidate_ids'];
        unset($row->payload);
        $row->steps = DB::table('agent_runs')->where('workflow_run_id',$row->id)->orderBy('id')->get(['stage','status']);
        $rev = DB::table('content_revisions as r')->join('content_projects as p','p.current_revision_id','=','r.id')
            ->where('p.workflow_run_id',$row->id)->first(['r.id','r.caption','r.revision_no','r.revision_hash','r.hashtags']);
        if ($rev) {
            $rev->sources = DB::table('news_candidates')->whereIn('id',$ids)->get(['title','canonical_url']);
            $workflow = DB::table('workflow_runs')->find($id);
            $path = base_path('../g4-runtime/jobs/'.\App\Domain\Pipeline\RadarProfile::key($workflow).'.json');
            if (is_file($path)) {
                $snapshot = json_decode(file_get_contents($path),true,flags:JSON_THROW_ON_ERROR);
                if (isset($snapshot['reference_url']) && str_starts_with($snapshot['reference_url'],'https://')) {
                    $rev->sources->push((object)['title'=>'Pembanding · '.$snapshot['source']['reference']['publisher'].' · '.$snapshot['source']['reference']['title'],
                        'canonical_url'=>$snapshot['reference_url']]);
                }
            }
            $rev->digest = $store->digest($rev);
            $rev->hashtags = json_decode($rev->hashtags,true);
            unset($rev->revision_hash);
            $rev->slides = DB::table('render_assets')->where('profile','master')->where('content_revision_id',$rev->id)
                ->orderBy('slide_index')->pluck('id');
            $rev->candidate = $ids[0];
            $rev->studio = count($ids)===1 && $request->user()->can('review-g4');
            $rev->copy = ['slides'=>DB::table('content_slides')->where('content_revision_id',$rev->id)
                ->orderBy('slide_index')->get(['slide_index as index','title','body']),
                'caption'=>$rev->caption,'hashtags'=>$rev->hashtags];
            $row->revision = $rev;
        }
        abort_unless(isset($row->revision),404);
        return Inertia::render('Pipeline',[
            'suggestion'=>$request->session()->get('studio_suggestion'),
            'row'=>$row,
            'reviewer'=>$request->user()->can('review-g4'),
        ]);
    }

    public function asset(int $id)
    {
        $asset = DB::table('render_assets')->where('profile','master')->find($id);
        abort_unless($asset,404);
        $bytes = Storage::disk('local')->get($asset->storage_path);
        abort_unless(hash_equals($asset->sha256,hash('sha256',$bytes)),409);
        return response($bytes,200,['Cache-Control'=>'private, no-store','Content-Type'=>'image/jpeg','X-Content-Type-Options'=>'nosniff']);
    }

    public function studio(Request $request,int $id,ReviewStore $store)
    {
        $data = $request->validate(['action'=>'required|in:save,generate','digest'=>'required|string|size:64',
            'copy'=>'required_if:action,save|array:slides,caption,hashtags']);
        try {
            [,, $workflow] = $store->editable($id,$data['digest']);
            if ($data['action']==='generate') {
                return back()->with('studio_suggestion',['id'=>$id,'copy'=>(new Studio($workflow))->suggest()]);
            }
            $store->revise($id,$data['digest'],$data['copy'],$request->user()->id);
            return back()->with('notice','Revisi baru tersimpan. Periksa kelima gambar sebelum menyetujui.');
        } catch (\Illuminate\Validation\ValidationException $e) {
            throw $e;
        } catch (\Symfony\Component\HttpKernel\Exception\HttpExceptionInterface $e) {
            if ($e->getStatusCode()!==409) throw $e;
            return back()->withErrors(['studio'=>'Revisi sudah berubah. Muat ulang dan periksa versi terbaru.']);
        } catch (\Throwable $e) {
            return back()->withErrors(['studio'=>'Proses gagal. Periksa panjang teks atau ketersediaan AI. Revisi lama tetap utuh.']);
        }
    }

    public function decide(Request $request,int $id,ReviewStore $store)
    {
        $data = $request->validate(['decision'=>'required|in:approved,changes_requested','digest'=>'required|string|size:64','checked'=>'accepted']);
        $store->decide($id,$request->user()->id,$data['digest'],$data['decision']);
        return redirect('/pipeline')->with('notice','Keputusan tersimpan. Tidak ada publikasi.');
    }
}
