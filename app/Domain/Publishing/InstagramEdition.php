<?php

namespace App\Domain\Publishing;

use App\Domain\Pipeline\{Contract,ReviewStore};
use App\Domain\Social\AccountDirectory;
use App\Domain\Social\Providers\Instagram\{InstagramOAuthProvider,UnifiedLoginProvider};
use App\Models\SocialAccount;
use Illuminate\Support\Facades\{DB,Storage};

final class InstagramEdition
{
    // Pilot scope is intentionally narrower than the editorial queue.
    public const RADAR=865;
    public const REVISION=32;
    public const PROFILE='instagram_feed';
    public const OP='instagram_carousel';

    public function __construct(private ReviewStore $reviews,private AccountDirectory $directory) {}

    private function source(bool $lock=false): array
    {
        abort_unless(app()->environment('local','testing') && config('social.auto_publish')===false,403);
        $id=self::REVISION;
        $rev=DB::table('content_revisions')->when($lock,fn($q)=>$q->lockForUpdate())->find($id);
        abort_unless($rev && $rev->render_status==='rendered',409);
        $project=DB::table('content_projects')->when($lock,fn($q)=>$q->lockForUpdate())->find($rev->content_project_id);
        abort_unless($project && $project->current_revision_id===$id && $project->editorial_status==='approved',409);
        $run=DB::table('workflow_runs')->where('workflow_type','editorial.g3')->find($project->workflow_run_id);
        abort_unless($run && $run->status==='review_approved',409);
        $events=DB::table('workflow_events')->where('workflow_run_id',$run->id);
        $approved=json_decode((clone $events)->where('event_type','pipeline.review_approved')->latest('id')->value('payload')??'{}',true);
        $digest=$this->reviews->digest($rev);
        abort_unless((int)(clone $events)->where('event_type','editorial.selected')->value('payload->lead_id')===self::RADAR
            && ($approved['revision_id']??null)===$id && ($approved['image_rights_confirmed']??null)===true
            && hash_equals($digest,$approved['asset_digest']??'')
            && DB::table('editorial_approvals')->where('content_revision_id',$id)->where('approval_status','approved')->where('approved_asset_set_hash',$digest)->exists()
            && DB::table('quality_gate_runs')->where('content_revision_id',$id)->latest('id')->value('result')==='PASS',409);
        return [$rev,$digest];
    }

    private function assets()
    {
        return DB::table('render_assets')->where('content_revision_id',self::REVISION)
            ->where('profile',self::PROFILE)->orderBy('slide_index')->get();
    }

    // CLI only. No on-demand rendering and no writes from GET requests.
    public function prepare(): void
    {
        abort_unless(PHP_SAPI==='cli',403);
        DB::transaction(function () {
            [$rev,$digest]=$this->source(true);
            if ($this->assets()->isNotEmpty()) { $this->snapshot(); return; }
            $brand=json_decode($rev->brand_snapshot,true,flags:JSON_THROW_ON_ERROR);
            $slides=DB::table('content_slides')->where('content_revision_id',$rev->id)->orderBy('slide_index')->get();
            abort_unless($slides->pluck('slide_index')->all()===range(1,5),409);
            $job=DB::table('render_jobs')->insertGetId(['content_revision_id'=>$rev->id,'template_revision_id'=>$rev->template_revision_id,
                'status'=>'running','renderer_version'=>'ig-feed-landlock-v1','started_at'=>now(),'created_at'=>now(),'updated_at'=>now()]);
            foreach ($slides as $slide) {
                $i=$slide->slide_index;
                $photo=$brand['photos'][$i]??null;
                $image=null;
                if ($photo) $image=$this->reviews->photo($photo);
                elseif ($i===($brand['coverIndex']??1)) {
                    $key=$brand['cover'];
                    abort_unless(preg_match('/^[a-f0-9]{64}$/D',$key),409);
                    $image=Storage::disk('local')->get("g4-licensed/$key.jpg");
                    abort_unless($image && hash_equals($key,hash('sha256',$image)),409);
                }
                $bytes=Contract::local('editorial',['profile'=>self::PROFILE,'index'=>$i,'total'=>5,
                    'title'=>$slide->title,'body'=>$slide->body,'brand'=>$brand['name'],
                    'photo'=>$image?base64_encode($image):null,'position'=>$photo['position']??$brand['crop']??null,
                    'style'=>$brand['styles'][$i]??null]);
                self::validateJpeg($bytes);
                $hash=hash('sha256',$bytes);
                $path="g5/$rev->id/$digest/$i-$hash.jpg";
                abort_unless(Storage::disk('local')->put($path,$bytes,'private'),500);
                DB::table('render_assets')->insert(['content_revision_id'=>$rev->id,'render_job_id'=>$job,
                    'slide_index'=>$i,'profile'=>self::PROFILE,'storage_path'=>$path,'width'=>1080,'height'=>1350,
                    'mime_type'=>'image/jpeg','sha256'=>$hash,'size_bytes'=>strlen($bytes),'created_at'=>now(),'updated_at'=>now()]);
            }
            DB::table('render_jobs')->where('id',$job)->update(['status'=>'completed','completed_at'=>now(),'updated_at'=>now()]);
            $this->snapshot();
        });
    }

    private static function validateJpeg(string $bytes): void
    {
        abort_unless(strlen($bytes)<=8*1024*1024 && array_slice(getimagesizefromstring($bytes)?:[],0,3)===[1080,1350,IMAGETYPE_JPEG],409);
    }

    public function snapshot(bool $lock=false): array
    {
        [$rev,$master]=$this->source($lock);
        $assets=$this->assets();
        abort_unless($assets->pluck('slide_index')->all()===range(1,5),409);
        $images=[];
        foreach ($assets as $asset) {
            $i=$asset->slide_index;
            abort_unless($asset->storage_path==="g5/$rev->id/$master/$i-$asset->sha256.jpg",409);
            $bytes=Storage::disk('local')->get($asset->storage_path);
            abort_unless($bytes && hash_equals($asset->sha256,hash('sha256',$bytes)),409);
            self::validateJpeg($bytes);
            $images[$i]=$bytes;
        }
        $tags=json_decode($rev->hashtags,true,flags:JSON_THROW_ON_ERROR);
        $caption=trim($rev->caption."\n\n".implode(' ',$tags));
        abort_unless($caption!=='' && mb_strlen($caption)<=2200 && count($tags)<=5,409);
        $digest=hash('sha256',json_encode([$master,self::PROFILE,$caption,$assets->pluck('sha256')],JSON_THROW_ON_ERROR));
        return compact('images','caption','digest');
    }

    public function accounts(): array
    {
        return collect($this->directory->accounts())->filter(fn($a)=>$a['platform']==='instagram' && !$a['previousLogin']
            && $a['status']==='connected_ready' && $a['publication']==='allowed' && $a['abilities']['publishPermission'])->values()->all();
    }

    public function bind(array $snapshot,int $accountId,bool $lock=false): array
    {
        $account=SocialAccount::query()->when($lock,fn($q)=>$q->lockForUpdate())->where('platform','instagram')
            ->find($accountId,['id','platform_account_id','provider_app_id','grant_id','username']);
        abort_unless($account && ctype_digit((string)$account->platform_account_id)
            && app(InstagramOAuthProvider::class) instanceof UnifiedLoginProvider
            && collect($this->accounts())->containsStrict('id',$accountId),409);
        $digest=hash('sha256',json_encode([self::OP,self::REVISION,$snapshot['digest'],$account->id,$account->platform_account_id,
            $account->username,$account->provider_app_id,$account->grant_id],JSON_THROW_ON_ERROR));
        return [$digest,$account];
    }
}
