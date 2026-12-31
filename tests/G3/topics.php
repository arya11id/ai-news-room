<?php

require_once __DIR__.'/../../app/Domain/News/TopicMatcher.php';

use App\Domain\News\TopicMatcher;

foreach ([
    ['Banjir Jakarta Timur, ratusan warga mengungsi', 'Ratusan warga Jakarta Timur mengungsi setelah banjir', true],
    ['Harga beras naik di Bandung', 'Bandung alami kenaikan harga beras', true],
    ['Banjir Jakarta Timur', 'Kecelakaan Jakarta Timur', false],
    ['Piala 2026 final 12', 'Piala 2026 penyisihan 12', false],
    ['Ekonomi', 'Ekonomi', false],
    ['Kenaikan tarif listrik rumah tangga', 'Harga cabai merah turun', false],
] as [$a,$b,$expected]) {
    $s = TopicMatcher::similarity(TopicMatcher::tokens($a),TopicMatcher::tokens($b));
    if (($s > 0) !== $expected) {
        throw new LogicException('topic matching failed');
    }
}
echo "6 checks passed\n";

require_once __DIR__.'/../../app/Domain/News/EditorialRank.php';
use App\Domain\News\EditorialRank;

foreach ([[0,3,3,2,2,100],[0,3,3,0,0,100],[null,1,1,0,0,10],
    [80,1,1,1,2,30],[-1,1,1,0,1,5],[24,2,2,0,0,46]] as [$h,$s,$a,$m,$n,$total]) {
    $score = EditorialRank::score($h,$s,$a,$m,$n);
    if ($score['score'] !== $total || ($score['parts']['focus'] === null) !== ($n === 0)) {
        throw new LogicException('ranking failed');
    }
}
echo "6 score checks passed\n";

require_once __DIR__.'/../../app/Domain/News/TopicIndex.php';
$index = new App\Domain\News\TopicIndex();
foreach ([[1,0,1],[2,172800,1],[3,172801,3]] as [$id,$time,$key]) {
    if ($index->add($id,'Perbaikan Jembatan Sungai Merah',$time)!==$key) {
        throw new LogicException('anchor window');
    }
}
echo "3 time checks passed\n";
