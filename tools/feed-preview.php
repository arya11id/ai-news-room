<?php

use App\Domain\News\FeedPreview;

if (PHP_SAPI !== 'cli') {
    exit(1);
}
require __DIR__.'/../app/Domain/News/FeedPreview.php';

if ($argc < 2) {
    fwrite(STDERR, "php tools/feed-preview.php feed.xml [feed2.xml ...]\n");
    exit(2);
}

$parser = new FeedPreview();
$failed = false;
foreach (array_slice($argv, 1) as $index => $file) {
    $result = ['health' => 'fetch_failed', 'warnings' => ['local_read_failed'], 'preview' => []];
    try {
        if (! str_contains($file, '://') && is_file($file)) {
            $xml = @file_get_contents($file, false, null, 0, 2097153);
            if ($xml !== false) {
                $result = $parser->parse($xml);
            }
        }
    } catch (Throwable) {
        $result = ['health' => 'mapping_error', 'warnings' => ['parse_failed'], 'preview' => []];
    }
    $failed = $failed || in_array($result['health'], ['mapping_error', 'fetch_failed'], true);
    echo json_encode(['input' => $index + 1] + $result, JSON_INVALID_UTF8_SUBSTITUTE | JSON_UNESCAPED_SLASHES)."\n";
}
exit($failed ? 1 : 0);
