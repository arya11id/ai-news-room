<?php

namespace App\Domain\Pipeline;

use App\Domain\News\TopicMatcher;
use Illuminate\Support\Facades\DB;

final class RadarEvidence
{
    // Reviewed public releases. Never fetch arbitrary RSS URLs or send source URLs to the model.
    private const RELEASES = [[
        'publisher'=>'jabar.antaranews.com',
        'published_at'=>'2026-12-31 10:14:00',
        'canonical_url'=>'https://jabar.antaranews.com/berita/727796/update-puncak-bogor-pukul-1710-wib-lalu-lintas-dua-arah-hujan-ringan',
        'title'=>'Lalu lintas Puncak Bogor dan hujan ringan pada sore 31 Desember 2026',
        'summary'=>'Menjelang malam Tahun Baru di kawasan Puncak Bogor, polisi menyiagakan 120 personel gabungan untuk mengantisipasi kemacetan di lima titik rawan. Pengamatan sore mencatat hujan ringan.',
    ],[
        'publisher'=>'Pemprov DKI Jakarta',
        'published_at'=>'2026-12-29 16:59:00',
        'canonical_url'=>'https://www.jakarta.go.id/siaran-pers/7356-SP-HMS-12-2026',
        'title'=>'Operasi modifikasi cuaca di Jakarta menjelang malam tahun baru',
        'summary'=>'Pemprov DKI Jakarta melaporkan operasi modifikasi cuaca untuk mengurangi intensitas hujan dan risiko banjir menjelang malam tahun baru. Operasi ditinjau pada 29 Desember 2026. Tanggal peninjauan bukan rentang pelaksanaan.',
    ]];

    public static function match(object $item, iterable $others,bool $web=false,bool $targeted=false): ?array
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
            // A long RSS summary can dilute a close headline match. Require
            // corroborating terms in the article body, not just its headline.
            if ($web && !$similarity && WebEvidence::allowed($url,$host) &&
                abs(strtotime($item->published_at)-strtotime($row['published_at']))<=86400) {
                $shared=array_intersect(TopicMatcher::tokens($item->title),TopicMatcher::tokens($row['title']));
                $anchors=array_filter(array_diff($shared,['jelang','menjelang','malam','perayaan','pagi','siang','sore','kawasan','warga','polisi']),fn($t)=>!is_numeric($t));
                if (count($shared)>=5 && count(array_intersect($anchors,TopicMatcher::tokens($row['summary'])))>=3) {
                    $similarity=0.4;
                }
                // Discovery only. A related candidate still needs two exact excerpts per claim.
                $specific=array_diff($anchors,['hujan','deras','ringan','lebat','cuaca','lalu','lintas','jalan','waspada','wisatawan']);
                if ($targeted && count(array_intersect($specific,TopicMatcher::tokens($row['summary'])))>=2 &&
                    count(array_intersect(TopicMatcher::tokens($item->summary),$terms))>=2) {
                    $similarity=max($similarity,0.32);
                }
            }
            if ($similarity <= $score || count(array_filter(array_intersect($tokens,$terms),fn($t)=>!is_numeric($t)))<4) continue;
            $score = $similarity;
            $best = ['url'=>$url,'data'=>['publisher'=>$row['publisher']??$host,'title'=>$row['title'],
                'summary'=>$row['summary'],'published'=>substr($row['published_at'],0,10)]];
        }
        return $best;
    }

    public static function curated(object $item,array $excluded): ?array
    {
        $rows=array_filter(self::RELEASES,fn($r)=>!in_array(WebEvidence::publisher($r['canonical_url']),$excluded,true));
        $match=self::match($item,$rows);
        return $match ? $match+['method'=>'curated'] : null;
    }

    public static function reviewed(string $url): bool
    {
        return in_array($url,array_column(self::RELEASES,'canonical_url'),true);
    }

    public static function find(object $item,array $excluded=[]): ?array
    {
        $peers = DB::table('news_candidates')->where('topic_cluster_id',$item->topic_cluster_id)
            ->where('news_source_id','<>',$item->news_source_id)->orderByDesc('id')->limit(30)
            ->get(['title','summary','published_at','canonical_url']);
        $rows=array_filter([...self::RELEASES,...$peers],fn($row)=>
            !in_array(WebEvidence::publisher(((array)$row)['canonical_url']),$excluded,true));
        return self::match($item,$rows);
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
        // Reject numbers and intensity qualifiers that occur in only one report.
        foreach ($out['claims']??[] as $claim) {
            preg_match_all('/\b(?:\d+(?:[.,:\/-]\d+)*|deras|lebat|ringan|sedang|ekstrem|parah|terparah)\b/iu',$claim['claim']??'', $terms);
            foreach ($terms[0] as $term) {
                $pattern='/\b'.preg_quote($term,'/').'\b/iu';
                foreach ([$source,$source['reference']] as $doc) {
                    if (!preg_match($pattern,$doc['title'].' '.$doc['summary'])) $ok=false;
                }
            }
        }
        if (!$ok && ($out['verdict']??null)==='PASS') {
            $out['verdict']='REVISE';
            $out['risk_flags'][]='insufficient_corroboration';
        }
    }
}
