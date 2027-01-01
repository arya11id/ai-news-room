<?php

require getenv('NEWSROOM_AUTOLOAD') ?: __DIR__.'/../../vendor/autoload.php';
require_once __DIR__.'/../../app/Domain/News/FeedPreview.php';
require_once __DIR__.'/../../app/Domain/News/FeedFetcher.php';

$fetcher = new App\Domain\News\FeedFetcher(new App\Domain\News\FeedPreview());
$base = 'https://example.org/news/feed.xml';
$count = 0;
function deny(callable $fn): void
{
    global $count;
    try {
        $fn();
    } catch (RuntimeException $e) {
        if ($e->getMessage() === 'unsafe_url') {
            $count++;
            return;
        }
    }
    throw new LogicException("Case $count not denied");
}
foreach (['https://localhost/', 'http://127.0.0.1/', 'http://[::1]/', 'http://2130706433/',
    'http://0x7f000001/', 'http://0177.0.0.1/', 'file:///feed', 'ftp://example.org/',
    'https://user@example.org/', 'https://example.org:8443/rss', 'https://example.org/?token=example',
    'https://example.org%2f@localhost/', 'http://metadata.google.internal/', 'http://example.local/',
    "https://example.org/\r\nX-Header: x"] as $url) {
    deny(fn () => $fetcher->normalize($url));
}
foreach (['127.0.0.1','10.1.1.1','169.254.169.254','192.168.0.1','172.31.0.1','0.0.0.0','100.64.0.1',
    '::1','::ffff:127.0.0.1','168.63.129.16','198.18.0.1','224.0.0.1','255.255.255.255','192.0.2.1'] as $ip) {
    deny(fn () => $fetcher->publicAddress(['1.1.1.1', $ip]));
}
foreach (['//localhost/feed','https://127.0.0.1/','http://example.org/','file:///etc/hosts','//example.org:9000/'] as $url) {
    deny(fn () => $fetcher->redirect($base, $url));
}
foreach (['http://akcdn.detik.net.id/img','https://ichef.bbci.co.uk:8443/img',
    'https://akcdn.detik.net.id.example.org/img','https://example.org/img',
    'https://127.0.0.1/img','https://ichef.bbci.co.uk@localhost/img'] as $url) {
    deny(fn () => $fetcher->image($url));
}
if ($fetcher->redirect($base, '../rss') !== 'https://example.org/rss'
    || $fetcher->publicAddress(['1.1.1.1']) !== '1.1.1.1') {
    throw new LogicException('Valid target rejected');
}
echo "$count denials and 2 positive checks passed\n";
