<?php

require __DIR__.'/../../app/Domain/News/FeedPreview.php';

$parser = new App\Domain\News\FeedPreview();
$count = 0;
function check(bool $ok, string $name): void
{
    global $count;
    if (! $ok) {
        throw new RuntimeException($name);
    }
    $count++;
}
$xml = file_get_contents(__DIR__.'/rss.xml');
$r = $parser->parse($xml);
check($r['health'] === 'healthy' && count($r['preview']) === 3, 'RSS');
[$a, $b, $c] = $r['preview'];
check($a['url'] === 'https://example.org/a?id=1', 'canonical');
check($a['summary'] === 'Aman', 'CDATA');
check($a['published_at'] === '2026-12-29T03:00:00+00:00', 'UTC');
check($a['image_url'] === 'https://example.org/cover.jpg' && $r['detected_mapping']['image_url'] === 'item.media:thumbnail.@url', 'media');
check($b['url'] === 'https://example.org/b' && $b['image_url'] === null, 'permalink');
check($b['published_at'] === null && $b['freshness_status'] === 'unknown', 'missing date');
check($c['published_at'] === null, 'invalid date');
foreach (['<rss>', '<html/>', '<!DOCTYPE rss><rss/>', '', str_repeat('a', 2097153)] as $bad) {
    check($parser->parse($bad)['health'] === 'mapping_error', 'invalid input');
}
$atom = $parser->parse(file_get_contents(__DIR__.'/atom.xml'))['preview'][0];
check($atom['url'] === 'https://example.org/news', 'alternate');
check(in_array('date_from_updated', $atom['warnings'], true), 'provenance');
check($atom['author'] === 'Redaksi' && $atom['categories'] === ['Teknologi'], 'metadata');
foreach (['http://127.0.0.1', 'http://[::1]', 'http://169.254.169.254', 'file:///etc', 'https://localhost'] as $url) {
    check($parser->parse(str_replace('https://example.org/c', $url, $xml))['health'] === 'partial', 'unsafe link');
}
foreach (['https://example.org/a?id=1', 'https://example.org/b'] as $url) {
    $dup = $parser->parse(str_replace('https://example.org/c', $url, $xml));
    check(count($dup['preview']) === 2 && in_array('duplicate', $dup['warnings'], true), 'duplicate');
}
check($parser->parse(str_replace('isPermaLink="true"', '', $xml))['health'] === 'partial', 'opaque GUID');
echo "$count checks passed\n";
