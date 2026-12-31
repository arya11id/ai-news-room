<?php
// Integration fixture. Bootstrap Laravel and use an outer transaction that never commits.
use App\Domain\News\Discovery;
use App\Domain\News\FeedPreview;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

if (PHP_SAPI !== 'cli' || ! app()->environment('local','testing')) {
    exit(1);
}
$assert = static function ($pass, $name) {
    if (! $pass) {
        throw new LogicException($name);
    }
    echo $name." OK\n";
};
DB::beginTransaction();
try {
    $makeRun = fn () => DB::table('discovery_runs')->insertGetId([
        'status'=>'running','trigger_type'=>'fixture','started_at'=>now(),'sources_total'=>2,'correlation_id'=>Str::uuid()->toString(),
    ]);
    $run = $makeRun();
    $key = Str::uuid()->toString();
    $makeSource = function ($name) use ($key) {
        $url = "https://example.org/$key/$name";
        $hash = hash('sha256',$url);
        return [DB::table('news_sources')->insertGetId([
            'name'=>$name,'feed_url'=>$url,'feed_url_hash'=>$hash,'language'=>'id','health_status'=>'healthy',
            'feed_format'=>'rss2','parser_fingerprint'=>$hash,'is_enabled'=>true,
        ]),$hash];
    };
    [$a,$ha] = $makeSource('fixture-a');
    [$b,$hb] = $makeSource('fixture-b');
    $xml = '<rss version="2.0"><channel>';
    for ($i=0;$i<8;$i++) {
        $xml .= "<item><title>News $i</title><guid>$i</guid><link>https://example.org/$key/$i?utm_medium=test</link></item>";
    }
    $xml .= '</channel></rss>';
    $parser = new FeedPreview();
    $first = $parser->parse($xml,true);
    $assert(count($parser->parse($xml)['preview'])===5 && count($first['preview'])===8,'full feed');
    $first['preview'][1]['summary'] = str_repeat('example ',30);
    $d = app(Discovery::class);
    $d->finish($run,$a,$ha,$first);
    $d->finish($run,$a,$ha,$first);
    $assert(DB::table('discovery_runs')->find($run)->sources_checked===1,'idempotent job');
    $second = $first;
    $second['preview'] = array_slice($first['preview'],0,3);
    $second['preview'][1]['url'].='/syndicated';
    $second['preview'][2]['url'].='/different';
    $d->finish($run,$b,$hb,$second);
    $r = DB::table('discovery_runs')->find($run);
    $assert($r->candidates_found===9 && $r->duplicates===2 && $r->status==='completed','URL, syndication, GUID scope');
    $assert(DB::table('news_candidate_sources')->whereIn('news_source_id',[$a,$b])->count()===11,'attribution');
    $run = $makeRun();
    $first['preview'][0]['url'].='/moved';
    $d->finish($run,$a,$ha,$first);
    $d->finish($run,$b,$hb,['health'=>'unchanged','http_status'=>304]);
    $r = DB::table('discovery_runs')->find($run);
    $assert($r->candidates_found===0 && $r->duplicates===8 && $r->status==='completed','repeat, moved URL and 304');
    $run = $makeRun();
    $d->finish($run,$a,$ha,$parser->parse('<bad>'));
    $d->finish($run,$b,$hb,$second);
    $assert(DB::table('discovery_runs')->find($run)->status==='partial','source isolation');
} finally {
    DB::rollBack();
}
