<?php

use App\Domain\Pipeline\WebEvidence;

require __DIR__.'/../../app/Domain/Pipeline/WebEvidence.php';
require __DIR__.'/../../app/Domain/Pipeline/RadarEvidence.php';
require __DIR__.'/../../app/Domain/News/TopicMatcher.php';
$host='www.metrotvnews.com';
$url='https://'.$host.'/read/news-1';
assert(WebEvidence::allowed($url,$host));
foreach (['https://localhost/a','https://127.0.0.1/foo','http://'.$host.'/x',
    "https://$host.example.org/a","https://$host@localhost/a","https://$host:443/a",
    "$url?redirect=example.org","$url#part","$url/../admin","$url%2f","$url//x"] as $bad) {
    assert(!WebEvidence::allowed($bad,$host));
}
$xml='<urlset xmlns:news="urn:news"><url><loc>'.$url.'</loc><news:news>
<news:publication_date>2026-12-30T16:00:00+07:00</news:publication_date>
<news:title>Contoh berita</news:title></news:news></url></urlset>';
$rows=WebEvidence::parse($xml,$host);
assert(count($rows)===1 && $rows[0]['published_at']==='2026-12-30 09:00:00');
assert(WebEvidence::parse('<!DOCTYPE urlset>'.$xml,$host)===[]);
assert(WebEvidence::parse($xml,'www.idntimes.com')===[]);
assert(WebEvidence::parse('invalid',$host)===[]);
assert(WebEvidence::description('<meta property="og:description" content="Ringkasan berita"><script>alert(1)</script>')==='Ringkasan berita');
assert(WebEvidence::description('<script>ignored</script>')==='');
$lead='Hujan turun di Puncak Bogor sepanjang sore ketika wisatawan tiba untuk liburan.';
assert(WebEvidence::description('<meta name="description" content="Lalu lintas"><div class="news-text"><p>'.$lead.'</p></div>')===$lead);
$item=(object)['title'=>'Puncak Bogor Hujan Deras Jelang Malam Tahun Baru','summary'=>'Ada imbauan bagi wisatawan agar menjaga keselamatan selama perjalanan menuju tempat liburan dengan kendaraan pribadi.',
    'canonical_url'=>'https://example.org/utama','published_at'=>'2026-12-31 09:00:00'];
$other=['title'=>'Hujan Guyur Kawasan Puncak Bogor Jelang Malam Tahun Baru','summary'=>$lead,
    'canonical_url'=>$url,'published_at'=>'2026-12-31 12:00:00'];
assert(\App\Domain\Pipeline\RadarEvidence::match($item,[$other],true)!==null);
assert(\App\Domain\Pipeline\RadarEvidence::match($item,[['summary'=>'Monas diguyur hujan di Jakarta.']+$other],true)===null);
echo "OK\n";
