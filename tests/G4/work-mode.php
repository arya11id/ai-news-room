<?php
use App\Domain\News\{WorkMode,RadarRanking};
use App\Http\Controllers\AgentController;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{DB,Cache,Http,Bus,Date};
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

if (PHP_SAPI!=='cli'||!app()->environment('local','testing')||config('social.auto_publish')!==false||ini_get('zend.assertions')!=1) exit(1);
Http::preventStrayRequests();
Bus::fake();
config(['cache.default'=>'array']);
DB::beginTransaction();
try {
    $actor=User::where('is_active',true)->whereHas('roles',fn($q)=>$q->where('name','Admin'))->firstOrFail(['id','is_active']);
    $version=WorkMode::read()['version'];
    if (!$version) assert(WorkMode::rss()===15 && WorkMode::automatic());
    $controller=new AgentController;
    $save=function(array $values) use ($actor,$controller,$version) {
        $r=Request::create('/agents/work-mode','POST',$values+['version'=>$version]+WorkMode::DEFAULTS);
        $r->setUserResolver(fn()=>$actor);
        return $controller->mode($r)->getData(true);
    };
    foreach ([['minimum'=>101],['mode'=>'semi','priority'=>60],['end'=>7],['interval'=>0],['poll'=>17],['limit'=>0],['mode'=>'bad']] as $invalid) {
        try{$save($invalid);throw new LogicException('invalid accepted');}
        catch(ValidationException $e){assert(count($e->errors())>0);}
    }
    $at=static fn(string $time)=>Date::setTestNow(now()->parse('2033-03-01 '.$time,'Asia/Jakarta')->utc());
    $at('07:00');
    $settings=$save([]);
    foreach (WorkMode::DEFAULTS as $key=>$value) assert($settings['settings'][$key]===$value);
    assert(!WorkMode::automatic());
    try{$save([]);throw new LogicException('stale accepted');}
    catch(Symfony\Component\HttpKernel\Exception\HttpException $e){assert($e->getStatusCode()===409);}
    $controller->classify();
    assert(Bus::dispatched(App\Jobs\ClassifyHeadlines::class)->count()===1);
    $polls=fn()=>DB::table('discovery_runs')->where('trigger_type','scheduled')->where('started_at','>=','2033-02-28')->count();
    $at('07:01'); WorkMode::scout();assert($polls()===0);
    $at('07:30'); WorkMode::scout();WorkMode::scout();assert($polls()===1);
    $mode=WorkMode::read();
    $set=function(array $changes)use($mode){
        DB::table('app_settings')->where('key',WorkMode::KEY)->update(['value'=>json_encode($changes+$mode)]);
    };
    $set(['enabled'=>false,'mode'=>'auto']);
    $at('08:00');WorkMode::scout();WorkMode::drafts();
    assert($polls()===1 && !WorkMode::automatic() && WorkMode::rss()===null);
    $overnight=['mode'=>'auto','start'=>22,'end'=>6]+$mode;
    foreach(['05:59'=>true,'06:00'=>false,'21:59'=>false,'22:00'=>true] as $clock=>$allowed){
        $at($clock);assert(WorkMode::active($overnight,WorkMode::now())===$allowed);
    }
    echo "settings, stale, manual, scout, off, overnight OK\n";
    $at('07:00');
    $run=DB::table('discovery_runs')->insertGetId(['status'=>'completed','trigger_type'=>'fixture',
        'started_at'=>now(),'sources_total'=>1,'correlation_id'=>Str::uuid()->toString()]);
    $marker=Str::random(16);
    $hash=hash('sha256',$marker);
    $source=DB::table('news_sources')->insertGetId(['name'=>'Fixture','feed_url'=>'https://example.org/'.$marker,
        'feed_url_hash'=>$hash,'language'=>'id','health_status'=>'healthy','feed_format'=>'rss2','parser_fingerprint'=>$hash,'is_enabled'=>true]);
    $leads=[];
    foreach ([[1,2,'teknologi'],[2,10,'teknologi'],[3,30,'teknologi'],[3,1,'politik'],[3,1500,'teknologi']] as $n=>[$size,$age,$category]) {
        $topic=DB::table('topic_clusters')->insertGetId(['canonical_title'=>'Fixture','fingerprint'=>hash('sha256',"$marker-$n"),'anchor_at'=>now()]);
        for($j=0;$j<$size;$j++){
            $title="Fixture $marker $n $j";
            $url="https://example.org/$marker/$n/$j";
            $hash=hash('sha256',$url);
            $id=DB::table('news_candidates')->insertGetId(['title'=>$title,'summary'=>'Artikel uji.',
                'canonical_url'=>$url,'canonical_url_hash'=>$hash,'news_source_id'=>$source,'topic_cluster_id'=>$topic,
                'discovery_run_id'=>$run,'source_guid'=>$hash,'freshness_status'=>'known','warnings'=>'[]',
                'image_candidates'=>'[]','published_at'=>now()->subMinutes($age+$j),'created_at'=>now()]);
            if(!$j)$leads[]=$id;
            DB::table('news_candidate_sources')->insert(['news_source_id'=>$source,'news_candidate_id'=>$id,
                'guid_hash'=>$hash,'url_hash'=>$hash,'article_url'=>$url,'source_name'=>'fixture']);
            Cache::put('radar:category:v2:'.hash('sha256',$title),[$category],86400);
        }
    }
    $auto=['mode'=>'auto','source'=>$source,'categories'=>['teknologi'],'limit'=>2,'minimum'=>60];
    $rank=fn($mode)=>app(RadarRanking::class)->page(['age'=>'24','categories'=>['teknologi'],'source'=>$source,'minimum'=>60],$mode+$auto)['articles'];
    assert(array_column($rank([]),'id')===[$leads[2],$leads[1],$leads[0]]);
    assert($rank(['mode'=>'semi','priority'=>70])[0]['id']===$leads[1]);
    assert($rank(['mode'=>'semi','priority'=>90])[0]['id']===$leads[0]);
    $count=fn()=>WorkMode::panel()['used'];
    foreach ([['mode'=>'manual'],['enabled'=>false],['minimum'=>99]] as $override) {
        $set($override+$auto);WorkMode::drafts();assert($count()===0);
    }
    $set($auto);
    $at('07:01');WorkMode::drafts();assert($count()===0);
    $at('08:00');WorkMode::drafts();WorkMode::drafts();
    assert($count()===1 && WorkMode::panel()['last']===$leads[2]);
    $at('09:00');WorkMode::drafts();assert($count()===2 && WorkMode::panel()['last']===$leads[1]);
    $at('10:00');WorkMode::drafts();assert($count()===2);
    $at('22:00');assert(!WorkMode::automatic());
    Date::setTestNow(now()->addDay()->utc());assert($count()===0);
    assert(Http::recorded()->isEmpty());
    echo "ranking, fallback, filters, threshold, slots, deduplication, daily limit OK\n";
} finally {
    DB::rollBack();
    Date::setTestNow();
}
