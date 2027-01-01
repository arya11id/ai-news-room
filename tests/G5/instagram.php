<?php
// Load from a bootstrapped local CLI only. All writes stay in an uncommitted transaction.
use App\Domain\Publishing\{InstagramEdition,InstagramGraph,InstagramPublisher};
use App\Http\Controllers\InstagramPublicationController;
use App\Models\{SocialAccount,User};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{DB,Http};
use Symfony\Component\HttpKernel\Exception\HttpException;

if(PHP_SAPI!=='cli'||!app()->environment('local')||config('social.auto_publish')!==false||ini_get('zend.assertions')!=1)exit(1);
Http::preventStrayRequests();
Http::fake(fn()=>throw new LogicException('network disabled'));
$ed=app(InstagramEdition::class);
$ctrl=new InstagramPublicationController;
$snap=$ed->snapshot();
$request=Request::create('/publikasi/instagram/865');
$request->setLaravelSession(app('session')->driver());
$request->headers->set('X-Inertia','true');
$page=$ctrl->show($request,$ed)->getData(true)['props'];
assert($page['state']===null && count($page['accounts'])===1 && count($page['slides'])===5);
$account=$page['accounts'][0];
assert(array_keys($account)===['id','name','digest']);
$admin=User::where('is_active',true)->whereHas('roles',fn($q)=>$q->where('name','Admin'))->firstOrFail(['id','is_active']);
assert($admin->can('publish-instagram'));
$deny=static function(callable $fn,int $status=409) {
    try { $fn(); throw new LogicException('expected rejection'); }
    catch(HttpException $e){assert($e->getStatusCode()===$status);}
};
foreach ($snap['images'] as $i=>$bytes) {
    $resp=$ctrl->slide($i,$snap['digest'],$ed);
    assert($resp->getContent()===$bytes && $resp->headers->hasCacheControlDirective('no-store'));
    assert(str_ends_with($page['slides'][$i-1],"/$i/".$snap['digest']));
}
$deny(fn()=>$ctrl->slide(1,str_repeat('0',64),$ed),404);
echo "5 private JPEGs OK\n";
foreach (['publish','timeout','held','quota','stale','changed','unknown'] as $scenario) {
    $graph=new class extends InstagramGraph {
        public string $scenario;
        public int $photos=0;
        public int $publishCalls=0;
        public int $checks=0;
        public string $caption;
        protected function mediaUrl(string $bytes):string {
            assert(str_starts_with($bytes,"\xff\xd8\xff"));
            return 'https://fixture.invalid/'.(++$this->photos);
        }
        protected function request(SocialAccount $a,string $method,string $path,array $fields):array {
            $id=$a->platform_account_id;
            if($method==='get'){
                if($path===$id)return ['id'=>$id,'username'=>$a->username];
                if(str_ends_with($path,'/content_publishing_limit'))return ['data'=>[['quota_usage'=>$this->scenario==='quota'?100:0,'config'=>['quota_total'=>100]]]];
                assert($fields===['fields'=>'status_code']);
                if($this->publishCalls)return ['status_code'=>$this->scenario==='unknown'?'IN_PROGRESS':'PUBLISHED'];
                if($this->scenario==='held')return ['status_code'=>'ERROR'];
                return ['status_code'=>++$this->checks===1?'IN_PROGRESS':'FINISHED'];
            }
            if($path===$id.'/media_publish'){
                assert($fields===['creation_id'=>'70']);
                $this->publishCalls++;
                if(in_array($this->scenario,['timeout','unknown'],true))throw new RuntimeException('fixture_timeout');
                return ['id'=>'80'];
            }
            assert($path===$id.'/media');
            if(isset($fields['image_url'])){
                assert($fields===['image_url'=>'https://fixture.invalid/'.$this->photos,'is_carousel_item'=>'true']);
                return ['id'=>(string)$this->photos];
            }
            assert($fields===['media_type'=>'CAROUSEL','children'=>'1,2,3,4,5','caption'=>$this->caption]);
            return ['id'=>'70'];
        }
    };
    $graph->scenario=$scenario;
    $graph->caption=$snap['caption'];
    $service=new InstagramPublisher($ed,$graph);
    DB::beginTransaction();
    try {
        $confirm=fn()=>$service->confirm($admin,$account['id'],$account['digest']);
        if($scenario==='publish'){
            $deny(fn()=>$service->confirm($admin,$account['id'],str_repeat('0',64)));
            $deny(fn()=>$service->confirm($admin,0,$account['digest']));
            $inactive=clone $admin;
            $inactive->is_active=false;
            $deny(fn()=>$service->confirm($inactive,$account['id'],$account['digest']),403);
            $request=Request::create('/publikasi/instagram/865/terbitkan','POST',[
                'account'=>$account['id'],'digest'=>$account['digest'],'reviewed'=>true,'confirmation'=>'SALAH']);
            $request->setUserResolver(fn()=>$admin);
            try{$ctrl->confirm($request,$service);throw new LogicException('missing consent');}
            catch(Illuminate\Validation\ValidationException $e){assert(isset($e->errors()['confirmation']));}
            $request->merge(['confirmation'=>'TERBITKAN 865']);
            assert($ctrl->confirm($request,$service)->getStatusCode()===202);
            $id=InstagramPublisher::targets()->value('id');
            $deny($confirm);
        } else $id=$confirm();
        if($scenario==='stale')DB::table('publish_targets')->where('id',$id)->update(['confirmed_at'=>now()->subHour()->toIso8601String()]);
        if($scenario==='changed')DB::table('publish_targets')->where('id',$id)->update(['digest'=>str_repeat('0',64)]);
        $job=new App\Jobs\PublishInstagram($id);
        $job->handle($service);
        $job->handle($service);
        assert($graph->photos<=5);
        for($i=0;$i<11;$i++){
            DB::table('publish_targets')->where('id',$id)->whereNotNull('check_after')->update(['check_after'=>now()->subSecond()->toIso8601String()]);
            $job->handle($service);
        }
        $expected=match($scenario){'publish','timeout'=>'published','unknown'=>'uncertain',default=>'held'};
        $actual=InstagramPublisher::targets()->find($id)->status;
        if ($actual!==$expected) echo "unexpected $actual at $graph->photos, $graph->checks, $graph->publishCalls ";
        assert($actual===$expected);
        assert($graph->publishCalls===($expected==='held'?0:1));
        assert($graph->photos===(in_array($scenario,['stale','changed','quota'],true)?0:5));
        echo "$scenario OK ";
    } finally {DB::rollBack();}
}
assert(Http::recorded()->isEmpty());
assert(!InstagramPublisher::targets()->exists());
echo "rollback clean\n";
