<?php

namespace App\Http\Controllers;

use App\Domain\Pipeline\{QueueRecovery,RadarHermes,ReviewStore,RssPhoto,Studio};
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
                        ->where('newer.workflow_type','editorial.g3')
                        ->where(fn($q)=>$q->whereColumn('newer.id','>','w.id')->orWhere('newer.status','!=','g4_blocked'))
                        ->whereRaw("n.payload->>'lead_id'=e.payload->>'lead_id'");
                });
            });
        $counts=(clone $query)->selectRaw('w.status,count(*) as n')->groupBy('w.status')->pluck('n','status');
        $totals=['all'=>$counts->sum()];
        foreach ($groups as $key=>$states) $totals[$key]=$counts->only($states)->sum();
        if ($tab!=='all') $query->whereIn('w.status',$groups[$tab]);
        $items=$query->orderByDesc('w.id')->paginate(20,[
            'w.id','w.status','w.started_at','c.id as candidate','c.title',
            DB::raw("coalesce((select (q.payload->>'slide_count')::integer from workflow_events q where q.workflow_run_id=w.id and q.event_type='editorial.queued' order by q.id desc limit 1),5) as slide_count"),
            DB::raw("(e.payload->>'displayed_score')::integer as score"),
            DB::raw("w.status='queued' and w.updated_at < now() - interval '5 minutes' as stalled")
        ])->withQueryString();
        $labels=\App\Domain\News\RadarCategories::labels($items->getCollection()->map(fn($row)=>(object)['id'=>$row->candidate,'title'=>$row->title]));
        foreach ($items as $item) {
            $item->category=\App\Domain\News\RadarCategories::LABELS[$labels[$item->candidate]];
            $item->recovery=QueueRecovery::describe($item->id,$item->status);
        }
        return Inertia::render('Queue',compact('items','totals','tab'));
    }

    public function recover(Request $request,int $id,string $action)
    {
        QueueRecovery::recover($id,$request->user()->id,$action);
        return response()->noContent();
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
            $snapshot=[];
            if (is_file($path)) {
                $snapshot = json_decode(file_get_contents($path),true,flags:JSON_THROW_ON_ERROR);
                if (isset($snapshot['reference_url']) && str_starts_with($snapshot['reference_url'],'https://')) {
                    $rev->sources->push((object)['title'=>(($snapshot['lookup']??null)==='web'?'Pembanding web · ':'Pembanding · ').$snapshot['source']['reference']['publisher'].' · '.$snapshot['source']['reference']['title'],
                        'canonical_url'=>$snapshot['reference_url']]);
                }
            }
            $checks=\App\Domain\Pipeline\ClaimReview::checks($id,$snapshot);
            foreach (collect($checks)->sortByDesc(fn($c)=>in_array($c['status']??null,['matched','partial'],true))->unique('url') as $check) {
                if (!$rev->sources->contains('canonical_url',$check['url'])) {
                    $label=in_array($check['status']??null,['matched','partial'],true)
                        ? 'Pembanding tambahan · Periksa rincian tiap slide'
                        : 'Pembanding · Bukti belum cukup, perlu pemeriksaan editor';
                    $rev->sources->push((object)['canonical_url'=>$check['url'],
                        'title'=>$label.' · '.$check['reference']['publisher'].' · '.$check['reference']['title']]);
                }
            }
            $rev->digest = $store->digest($rev);
            $rev->hashtags = json_decode($rev->hashtags,true);
            unset($rev->revision_hash);
            $rev->slides = DB::table('render_assets')->where('profile','master')->where('content_revision_id',$rev->id)
                ->orderBy('slide_index')->pluck('id');
            $rev->candidate = $ids[0];
            $rev->studio = count($ids)===1 && $request->user()->can('review-g4');
            $brand = json_decode(DB::table('content_revisions')->where('id',$rev->id)->value('brand_snapshot'),true);
            $rev->hasCover = $rev->studio && isset($brand['cover']);
            $rev->crop = $brand['crop']??null;
            $rev->coverIndex = $brand['coverIndex']??1;
            $rev->styles = $brand['styles']??[];
            $rev->canUpload = $rev->studio && $request->user()->can('create',\App\Models\PrivateUpload::class);
            $rev->photos = $rev->studio ? array_map(fn($p)=>$p['position'],$brand['photos']??[]) : [];
            $rev->rssOptions = $rev->canUpload ? array_keys(RssPhoto::options($rev->candidate)) : [];
            $rev->rssSlides = $rev->studio ? array_map(fn($p)=>$p['rss']['index'],
                array_filter($brand['photos']??[],fn($p)=>isset($p['rss']))) : [];
            $rev->copy = ['slides'=>DB::table('content_slides')->where('content_revision_id',$rev->id)
                ->orderBy('slide_index')->get(['slide_index as index','title','body']),
                'caption'=>$rev->caption,'hashtags'=>$rev->hashtags];
            $row->revision = $rev;
            $rev->claims=\App\Domain\Pipeline\ClaimReview::rows($rev->copy['slides'],$rev->caption,$checks,
                $snapshot['source']['summary']??'',$snapshot['source']['publisher']??'');
            $rev->headlineOptions=$rev->copy['slides']->mapWithKeys(fn($slide)=>[
                $slide->index=>\App\Domain\Pipeline\VerifiedHeadline::alternatives($slide,$checks,
                    $snapshot['source']['summary']??'',$snapshot['source']['publisher']??'')
            ]);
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

    private function current(int $id): object
    {
        $revision = DB::table('content_revisions as r')
            ->join('content_projects as p','p.current_revision_id','=','r.id')
            ->whereIn('p.editorial_status',['needs_review','changes_requested'])
            ->where('r.render_status','rendered')->where('r.id',$id)->first(['r.*']);
        abort_unless($revision,404);
        return $revision;
    }

    public function cover(int $id)
    {
        $asset = json_decode($this->current($id)->brand_snapshot,true)['cover']??'';
        abort_unless(preg_match('/^[a-f0-9]{64}$/D',$asset),404);
        $bytes = Storage::disk('local')->get("g4-licensed/$asset.jpg");
        abort_unless($bytes && hash_equals($asset,hash('sha256',$bytes)),409);
        return response($bytes,200,['Cache-Control'=>'private, no-store','Content-Type'=>'image/jpeg','X-Content-Type-Options'=>'nosniff']);
    }

    public function photo(int $id,int $slide,ReviewStore $store)
    {
        $photo=json_decode($this->current($id)->brand_snapshot,true)['photos'][$slide]??null;
        abort_unless($photo,404);
        return response($store->photo($photo),200,['Cache-Control'=>'private, no-store','Content-Type'=>'image/jpeg','X-Content-Type-Options'=>'nosniff']);
    }

    public function rssPhoto(Request $request,int $id,int $index)
    {
        abort_unless($request->user()->can('create',\App\Models\PrivateUpload::class),403);
        $rev = $this->current($id);
        $run = DB::table('content_projects as p')->join('workflow_runs as w','w.id','=','p.workflow_run_id')
            ->where('p.id',$rev->content_project_id)->first(['w.*']);
        try {
            $jpeg = RssPhoto::preview((new RadarHermes($run))->candidate(),$index);
        } catch (\RuntimeException $e) {
            abort(404);
        }
        return response($jpeg,200,['Cache-Control'=>'private, no-store','Content-Type'=>'image/jpeg',
            'X-Content-Type-Options'=>'nosniff','Cross-Origin-Resource-Policy'=>'same-origin',
            'X-Photo-Hash'=>hash('sha256',$jpeg)]);
    }

    public function archive(int $id)
    {
        $this->current($id);
        $assets = DB::table('render_assets')->where('content_revision_id',$id)
            ->where('profile','master')->orderBy('slide_index')->get();
        $count=DB::table('content_slides')->where('content_revision_id',$id)->count();
        abort_unless($count>=1 && $count<=20 && $assets->pluck('slide_index')->all()===range(1,$count),409);
        $path = tempnam(Storage::disk('local')->path(''),'slides-');
        abort_unless($path,500);
        try {
            $zip = new \ZipArchive;
            abort_unless($zip->open($path,\ZipArchive::OVERWRITE)===true,500);
            foreach ($assets as $asset) {
                $bytes = Storage::disk('local')->get($asset->storage_path);
                abort_unless($bytes && hash_equals($asset->sha256,hash('sha256',$bytes)),409);
                abort_unless($zip->addFromString("slide-{$asset->slide_index}.jpg",$bytes),500);
            }
            abort_unless($zip->close(),500);
            clearstatcache(true,$path);
            return response()->download($path,"newsroom-$id.zip",['Content-Type'=>'application/zip'])
                ->setPrivate()->setMaxAge(0)->deleteFileAfterSend(true);
        } catch (\Throwable $e) {
            unset($zip);
            if (is_file($path)) unlink($path);
            throw $e;
        }
    }

    public function studio(Request $request,int $id,ReviewStore $store)
    {
        if ($request->hasFile('photos') || $request->filled('rss')) {
            abort_unless($request->user()->can('create',\App\Models\PrivateUpload::class),403);
            if (is_string($request->input('copy'))) {
                $request->merge(['copy'=>json_decode($request->input('copy'),true,10)]);
            }
        }
        $data = $request->validate(['action'=>'required|in:save,generate','digest'=>'required|string|size:64',
            'order'=>'sometimes|array|list|min:1|max:20','order.*'=>'required|integer|between:0,20',
            'photos'=>'sometimes|array|max:20','photos.*'=>'required|file|mimetypes:image/jpeg|max:1024',
            'rss'=>'sometimes|array|max:20','rss.*'=>'required|array:index,hash',
            'rss.*.index'=>'required|integer|between:0,4','rss.*.hash'=>['required','string','regex:/^[a-f0-9]{64}$/D'],
            'styles'=>'sometimes|array|max:20','styles.*'=>'required|array:template,highlight',
            'styles.*.template'=>'required|in:blue,black,full',
            'styles.*.highlight'=>'nullable|string|max:150',
            'clear'=>'sometimes|array|max:20','clear.*'=>'integer|between:1,20',
            'positions'=>'sometimes|array|max:20','positions.*'=>'required|array:x,y,zoom',
            'positions.*.x'=>'required|integer|between:0,1000','positions.*.y'=>'required|integer|between:0,1000',
            'positions.*.zoom'=>'required|integer|between:100,300',
            'copy'=>'required_if:action,save|array:slides,caption,hashtags',
            'crop'=>'sometimes|nullable|array:x,y,zoom',
            'crop.x'=>'required_with:crop|integer|between:0,1000',
            'crop.y'=>'required_with:crop|integer|between:0,1000',
            'crop.zoom'=>'required_with:crop|integer|between:100,300']);
        try {
            [,, $workflow] = $store->editable($id,$data['digest']);
            if ($data['action']==='generate') {
                return back()->with('studio_suggestion',['id'=>$id,'copy'=>(new Studio($workflow))->suggest()]);
            }
            $store->revise($id,$data['digest'],$data['copy'],$request->user()->id,$data['crop']??null,$data);
            return back()->with('notice','Revisi baru tersimpan. Periksa semua slide sebelum menyetujui.');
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
        $data = $request->validate(['decision'=>'required|in:approved,changes_requested','digest'=>'required|string|size:64',
            'checked'=>'accepted','rights'=>'accepted_if:decision,approved'],
            ['rights.accepted_if'=>'Konfirmasi hak penggunaan gambar sebelum menyetujui.']);
        $store->decide($id,$request->user()->id,$data['digest'],$data['decision'],$request->boolean('rights'));
        return redirect('/pipeline')->with('notice','Keputusan tersimpan. Tidak ada publikasi.');
    }
}
