<?php

use App\Domain\News\RadarRanking;
use App\Domain\News\TopicAssignment;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

if (PHP_SAPI !== 'cli' || ! app()->environment('local','testing')) {
    exit(1);
}
DB::beginTransaction();
try {
    $marker = 'test'.Str::lower(Str::random(14));
    $run = DB::table('discovery_runs')->insertGetId(['status'=>'completed','trigger_type'=>'fixture',
        'started_at'=>now(),'sources_total'=>2,'correlation_id'=>Str::uuid()->toString()]);
    $topics = app(TopicAssignment::class);
    foreach (['Perbaikan Jembatan Sungai Merah ditunda','Jembatan Sungai Merah mulai perbaikan'] as $i=>$title) {
        $url = "https://example.org/$marker/$i";
        $hash = hash('sha256',$url);
        $source = DB::table('news_sources')->insertGetId(['name'=>'fixture'.$i,'feed_url'=>$url,'feed_url_hash'=>$hash,
            'language'=>'id','health_status'=>'healthy','feed_format'=>'rss2','parser_fingerprint'=>$hash]);
        $article = DB::table('news_candidates')->insertGetId([
            'title'=>$marker.' '.$title,'canonical_url'=>$url,'canonical_url_hash'=>$hash,'news_source_id'=>$source,
            'discovery_run_id'=>$run,'source_guid'=>$hash,'freshness_status'=>'known','warnings'=>'[]',
            'image_candidates'=>'[]','published_at'=>now()->subMinutes(20-$i),'created_at'=>now(),
        ]);
        DB::table('news_candidate_sources')->insert(['news_source_id'=>$source,'news_candidate_id'=>$article,
            'guid_hash'=>$hash,'url_hash'=>$hash,'article_url'=>$url,'source_name'=>'fixture'.$i]);
        $topics->pending();
    }
    $rank = app(RadarRanking::class);
    $f = ['q'=>$marker,'focus'=>'merah ditunda'];
    $data = $rank->page($f+['multiple'=>1]);
    $a = $data['articles'][0] ?? [];
    if ($data['total']!==1 || $a['sources']!==2 || $a['count']!==2 || $a['score']!==90
        || count($a['related'])!==1 || ! str_contains($a['title'],'ditunda')
        || $rank->page($f+['minimum'=>91])['total']!==0 || $rank->page($f+['view'=>'articles'])['total']!==2
        || $rank->page($f+['source'=>$source])['articleCount']!==1 || $topics->pending()!==0) {
        throw new LogicException('Topic integration failed');
    }
    echo 'Topic integration OK';
} finally {
    DB::rollBack();
}
