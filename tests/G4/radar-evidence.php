<?php

use App\Domain\Pipeline\RadarEvidence;

require __DIR__.'/../../app/Domain/News/TopicMatcher.php';
require __DIR__.'/../../app/Domain/Pipeline/RadarEvidence.php';

$lead = (object)['title'=>'Observatorium kota menggelar pengamatan gerhana',
    'summary'=>'Gerhana bulan diamati dengan teleskop dari observatorium kota.',
    'published_at'=>'2026-01-01','canonical_url'=>'https://news.example.co.id/gerhana'];
$peer = ['title'=>'Pengamatan gerhana bulan di observatorium kota',
    'summary'=>'Observatorium kota menyediakan teleskop untuk pengamatan gerhana bulan.',
    'published_at'=>'2026-01-02','canonical_url'=>'https://example.org/gerhana'];
assert(RadarEvidence::match($lead,[$peer])!==null);
assert(RadarEvidence::match($lead,[['canonical_url'=>'https://news.different.co.id/abc']+$peer])!==null);
foreach ([['title'=>$lead->title,'summary'=>$lead->summary],['canonical_url'=>'https://other.example.co.id/abc'],
    ['published_at'=>'2026-02-01'],['summary'=>'https://example.org'],['title'=>'Turnamen olahraga','summary'=>'Lomba lari pagi.']] as $change) {
    assert(RadarEvidence::match($lead,[$change+$peer])===null);
}
$source = (array)$lead+['reference'=>$peer];
foreach (['supported','conflict','insufficient','missing','invented'] as $mode) {
    $out=['claims'=>[['claim'=>'Pengamatan gerhana bulan']], 'verdict'=>'PASS','risk_flags'=>[]];
    if ($mode!=='missing') $out['comparison']=['relation'=>$mode==='invented'?'supported':$mode,
        'lead'=>$lead->title,'reference'=>$mode==='invented'?'Kutipan tidak sesuai sumber':$peer['title']];
    RadarEvidence::compare($source,$out);
    assert($out['verdict']===($mode==='supported'?'PASS':'REVISE'));
}
echo "OK\n";
