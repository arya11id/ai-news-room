<?php
use App\Domain\Pipeline\{EvidenceRecheck,ClaimReview,RadarEvidence};
require __DIR__.'/claim-review.php';
require __DIR__.'/../../app/Domain/Pipeline/EvidenceRecheck.php';
$slides[1]->body=$sentence;
$caption='Jalan di Puncak licin.';
$rows=ClaimReview::rows($slides,$caption,$checks,$lead->summary);
$pending=EvidenceRecheck::pending($rows);
$targets=EvidenceRecheck::targets($pending,'example.org');
assert($targets===['Hujan deras.',$caption]);
$source=['title'=>'Hujan deras di Puncak','summary'=>'Jalan di Puncak licin.',
    'reference'=>['title'=>'Hujan deras di Puncak','summary'=>'Hujan di Bogor']];
$good=['index'=>1,'relation'=>'supported','lead'=>$source['title'],'reference'=>$source['reference']['title']];
$bad=['index'=>2,'relation'=>'insufficient','lead'=>'','reference'=>''];
$evaluate=fn($a,$b)=>EvidenceRecheck::evaluate($source,$targets,['results'=>[$a,$b]]);
assert(!$evaluate($good,$good));
assert(!$evaluate($good,['index'=>3]+$bad));
assert($evaluate(['reference'=>'teks palsu tanpa sumber']+$good,$bad)[hash('sha256',$targets[0])]==='insufficient');
$checks[]=['url'=>'https://example.org/news','reference'=>['publisher'=>'example.org'],'results'=>$evaluate($good,$bad)];
$rows=ClaimReview::rows($slides,$caption,$checks,$lead->summary);
assert(array_map(fn($row)=>count($row['evidence']),$rows)===[1,1,0]);
assert(EvidenceRecheck::targets(EvidenceRecheck::pending($rows),'example.org')===[]);
assert(EvidenceRecheck::targets(EvidenceRecheck::pending($rows),'other.org')===[$caption]);
$slides[0]->body='Tidak hujan deras.';
assert(ClaimReview::rows($slides,$caption,$checks,$lead->summary)[0]['evidence']===[]);
$wrong=['title'=>'Hujan Deras Guyur Sudirman di Malam Tahun Baru','published_at'=>$lead->published_at,
    'summary'=>'Hujan deras mengguyur Sudirman, Jakarta saat malam tahun baru.','canonical_url'=>'https://www.inews.id/read/test'];
assert(!RadarEvidence::match($lead,[$wrong],true,true));
echo "Claim continuation OK\n";
