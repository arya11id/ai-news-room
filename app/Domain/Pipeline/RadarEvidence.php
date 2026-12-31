<?php

namespace App\Domain\Pipeline;

use App\Domain\News\TopicMatcher;
use Illuminate\Support\Facades\DB;

final class RadarEvidence
{
    // Reviewed public releases. Never fetch arbitrary RSS URLs or send source URLs to the model.
    private const RELEASES = [[
        'publisher'=>'Pemprov DKI Jakarta',
        'published_at'=>'2026-12-29 16:59:00',
        'canonical_url'=>'https://www.jakarta.go.id/siaran-pers/7356-SP-HMS-12-2026',
        'title'=>'Operasi modifikasi cuaca di Jakarta menjelang malam tahun baru',
        'summary'=>'Pemprov DKI Jakarta melaporkan operasi modifikasi cuaca untuk mengurangi intensitas hujan dan risiko banjir menjelang malam tahun baru. Operasi ditinjau pada 29 Desember 2026. Tanggal peninjauan bukan rentang pelaksanaan.',
    ]];

    public static function match(object $item, iterable $others): ?array
    {
        if (!$item->published_at) return null;
        $text = $item->title.' '.$item->summary;
        $tokens = TopicMatcher::tokens($text);
        $best = null;
        $score = 0;
        foreach ($others as $row) {
            $row = (array)$row;
            $url = $row['canonical_url'];
            $host = strtolower(parse_url($url,PHP_URL_HOST) ?: '');
            $other = $row['title'].' '.$row['summary'];
            if (!preg_match('~^https://[a-z0-9.-]+/[a-z0-9_./%-]+$~iD',$url) ||
                !$row['published_at'] || abs(strtotime($item->published_at)-strtotime($row['published_at']))>72*3600 ||
                !$row['summary'] || mb_strlen($other)>900 ||
                preg_match('~@|https?://|[a-z0-9_-]{40,}|bearer\s|password|access.token|private.key|\d{10,}|<[^>]+>~iu',$other) ||
                TopicMatcher::words($text)===TopicMatcher::words($other)) continue;
            $domain = fn($h)=>preg_replace('/^(?:[^.]+\.)*?([^.]+\.(?:(?:co|go|or|ac)\.id|[^.]+))$/i','$1',strtolower($h));
            if ($domain($host)===$domain(parse_url($item->canonical_url,PHP_URL_HOST))) continue;
            $terms = TopicMatcher::tokens($other);
            $similarity = TopicMatcher::similarity($tokens,$terms);
            if ($similarity <= $score || count(array_filter(array_intersect($tokens,$terms),fn($t)=>!is_numeric($t)))<4) continue;
            $score = $similarity;
            $best = ['url'=>$url,'data'=>['publisher'=>$row['publisher']??$host,'title'=>$row['title'],
                'summary'=>$row['summary'],'published'=>substr($row['published_at'],0,10)]];
        }
        return $best;
    }

    public static function find(object $item): ?array
    {
        $peers = DB::table('news_candidates')->where('topic_cluster_id',$item->topic_cluster_id)
            ->where('news_source_id','<>',$item->news_source_id)->orderByDesc('id')->limit(30)
            ->get(['title','summary','published_at','canonical_url']);
        return self::match($item,[...self::RELEASES,...$peers]);
    }

    public static function compare(array $source, array &$out): void
    {
        $check = $out['comparison']??[];
        unset($out['comparison']);
        $ok = ($check['relation']??null)==='supported' && !empty($out['claims']);
        foreach (['lead'=>$source,'reference'=>$source['reference']] as $key=>$doc) {
            $fragment = $check[$key]??null;
            $ok = $ok && is_string($fragment) && mb_strlen(trim($fragment))>=12 &&
                str_contains($doc['title'].' '.$doc['summary'],$fragment);
        }
        if (!$ok && ($out['verdict']??null)==='PASS') {
            $out['verdict']='REVISE';
            $out['risk_flags'][]='insufficient_corroboration';
        }
    }
}
