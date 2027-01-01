<?php
use App\Domain\Pipeline\{ClaimReview,WebEvidence,RadarEvidence};
foreach (['ClaimReview','WebEvidence','RadarEvidence'] as $class) require __DIR__.'/../../app/Domain/Pipeline/'.$class.'.php';
require __DIR__.'/../../app/Domain/News/TopicMatcher.php';
$lead=(object)['title'=>'Puncak Bogor hujan deras jelang malam Tahun Baru','canonical_url'=>'https://news.detik.com/a',
    'published_at'=>'2026-12-31 09:21:18','summary'=>'Kawasan Puncak, Bogor, diguyur hujan deras. Wisatawan diimbau waspada. Polisi siagakan 120 personel untuk antisipasi kemacetan di lima titik rawan.'];
$seen=[WebEvidence::publisher('https://www.metrotvnews.com/read/test')];
$ref=RadarEvidence::curated($lead,$seen);
assert(WebEvidence::publisher($ref['url'])==='antaranews.com');
$seen[]=WebEvidence::publisher('https://megapolitan.antaranews.com/other');
assert(RadarEvidence::curated($lead,$seen)===null);
$slides=[(object)['index'=>1,'body'=>'Hujan deras.'],(object)['index'=>2,'body'=>'Polisi siagakan 120 personel.']];
$checks=[['claim'=>'Hujan deras.','status'=>'insufficient'],['claim'=>'Menurut detikNews, polisi siagakan 120 personel.',
    'status'=>'matched','url'=>$ref['url'],'reference'=>$ref['data']]];
$rows=ClaimReview::rows($slides,'Polisi siagakan 120 personel di lokasi lain.',$checks);
assert(array_map(fn($row)=>count($row['evidence']),$rows)===[0,1,0]);
$slides[1]->body='Polisi siagakan 130 personel.';
assert(ClaimReview::rows($slides,'',$checks)[1]['evidence']===[]);
$sentence='Polisi siagakan 120 personel untuk antisipasi kemacetan di lima titik rawan.';
$checks[1]['claim']='Menurut detikNews, polisi menyiagakan 120 personel untuk antisipasi kemacetan di lima titik rawan di kawasan Puncak Bogor menjelang malam Tahun Baru.';
foreach ([$sentence,str_replace('120','130',$sentence),str_replace('siagakan','tidak siagakan',$sentence)] as $copy) {
    $slides[1]->body=$copy;
    $review=ClaimReview::rows($slides,'',$checks,$lead->summary);
    assert((bool)$review[1]['evidence']===($copy===$sentence));
}
echo "OK\n";
