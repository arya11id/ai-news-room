<?php
use App\Domain\Pipeline\{ClaimReview,CreativeRevision};
require __DIR__.'/claim-review.php';
require __DIR__.'/../../app/Domain/Pipeline/CreativeRevision.php';
require __DIR__.'/../../app/Domain/Pipeline/VerifiedHeadline.php';
use App\Domain\Pipeline\VerifiedHeadline;
$facts=CreativeRevision::facts($review,$checks,'detikNews');
assert(count($facts)===1 && !str_contains($facts[0],'tidak'));
$plan=['slides'=>[['fact'=>1,'title'=>'120 personel']],'caption'=>[1]];
$copy=CreativeRevision::compose($facts,'detikNews',$plan);
assert($copy['slides'][0]['body']===mb_ucfirst($facts[0]) && !$copy['hashtags']);
$rows=ClaimReview::rows([(object)$copy['slides'][0]],$copy['caption'],$checks,$lead->summary,'detikNews');
assert(count($rows)===1 && $rows[0]['evidence']);
foreach ([['caption'=>[2]],['caption'=>[]],['slides'=>[]],['slides'=>[['fact'=>2,'title'=>'Uji']]]] as $change) {
    try { CreativeRevision::compose($facts,'detikNews',$change+$plan);assert(false); }
    catch (RuntimeException) {}
}
$plan['slides'][0]['title']='130 personel';
$title=CreativeRevision::compose($facts,'detikNews',$plan)['slides'][0]['title'];
assert($title==='Polisi Menyiagakan 120 Personel di Puncak Bogor');
$plan['slides'][0]['title']='120 Personel di Lima Titik Rawan Puncak Bogor';
assert(CreativeRevision::compose($facts,'detikNews',$plan)['slides'][0]['title']===$plan['slides'][0]['title']);
assert(VerifiedHeadline::sentence('detikNews dan BMKG')==='detikNews dan BMKG');
assert(VerifiedHeadline::sentence('“hujan di Bogor”')==='“Hujan di Bogor”');
assert(VerifiedHeadline::sentence('SAR dan Tim SAR')==='SAR dan Tim SAR');
assert(VerifiedHeadline::choices('BMKG merilis prakiraan cuaca untuk wilayah Jawa Barat.','Media')[0]==='BMKG Merilis Prakiraan Cuaca');
assert(VerifiedHeadline::choices('Pemkot membuka taman baca di pusat kota pada hari Sabtu.','Media')[0]==='Pemkot Membuka Taman Baca di Pusat Kota');
assert(VerifiedHeadline::choices('polisi belum menyiagakan 120 personel di Bogor.','Media')===['Polisi Belum Menyiagakan 120 Personel di Bogor']);
$ledger=[['reference'=>['publisher'=>'Media'],'url'=>'https://example.org','results'=>[hash('sha256','hujan turun.')=>'matched']]];
assert(ClaimReview::rows([(object)['index'=>1,'body'=>'Hujan turun.']],'',$ledger)[0]['evidence']);
assert(!ClaimReview::rows([(object)['index'=>1,'body'=>'Hujan deras.']],'',$ledger)[0]['evidence']);
assert(CreativeRevision::facts([['text'=>'Tanpa sumber','evidence'=>[]]],[],'detikNews')===[]);
$saved=(object)['index'=>1,'title'=>$title,'body'=>mb_ucfirst($facts[0])];
$choices=VerifiedHeadline::alternatives($saved,$checks,$lead->summary,'detikNews');
assert(count($choices)===3 && count(array_unique($choices))===3);
assert(!in_array($saved->title,$choices,true));
assert(in_array('120 Personel di Lima Titik Rawan Puncak Bogor',$choices,true));
assert(VerifiedHeadline::alternatives($saved,[],$lead->summary,'detikNews')===[]);
$saved->body=str_replace('120','130',$saved->body);
assert(VerifiedHeadline::alternatives($saved,$checks,$lead->summary,'detikNews')===[]);
echo "Creative revision OK\n";
