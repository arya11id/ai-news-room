<?php

namespace App\Domain\Pipeline;

use App\Domain\News\{FeedFetcher,TopicMatcher};
use Illuminate\Support\Facades\Cache;

final class WebEvidence
{
    private const MAPS = [
        'www.metrotvnews.com'=>'/sitemap/sitemap-news.xml',
        'www.idntimes.com'=>'/news/sitemap-news.xml',
        'www.liputan6.com'=>'/news/sitemap-news.xml',
        'www.suara.com'=>'/news/sitemap-news.xml',
        'www.tvonenews.com'=>'/sitemap/news/berita.xml',
        'www.inews.id'=>'/news/megapolitan/sitemap.xml',
        'www.kompas.tv'=>'/sitemap/news/sitemap.xml',
        'www.beritasatu.com'=>'/sitemap/nusantara/news.xml',
        'www.cnnindonesia.com'=>'/nasional/sitemap_news.xml',
    ];

    public function __construct(private FeedFetcher $http) {}

    public static function allowed(string $url, string $host): bool
    {
        return isset(self::MAPS[$host]) && strlen($url)<=512 &&
            preg_match('~^https://'.preg_quote($host,'~').'/[a-zA-Z0-9_/-]+$~D',$url)===1 &&
            !str_contains(substr($url,8),'//');
    }

    public static function parse(string $xml,string $host): array
    {
        if (stripos($xml,'<!DOCTYPE')!==false) return [];
        $doc = new \DOMDocument;
        if (!@$doc->loadXML($xml,LIBXML_NONET|LIBXML_NO_XXE)) return [];
        $rows = [];
        foreach ($doc->getElementsByTagName('url') as $entry) {
            $get = fn($tag)=>trim($entry->getElementsByTagName($tag)->item(0)?->textContent??'');
            $url=$get('loc');
            $date=$get('publication_date');
            $title=$get('title');
            if (!self::allowed($url,$host) || !$title || mb_strlen($title)>240 ||
                !preg_match('/^\d{4}-\d{2}-\d{2}T/', $date) || !($time=strtotime($date))) continue;
            $rows[]=['title'=>$title,'canonical_url'=>$url,'published_at'=>gmdate('Y-m-d H:i:s',$time)];
            if (count($rows)>=1000) break;
        }
        return $rows;
    }

    private function read(string $url,float $deadline,?string $mapHost=null): array|string
    {
        return Cache::remember('g4:parsed-web:v2:'.hash('sha256',$url),600,function () use ($url,$deadline,$mapHost) {
            $remaining=(int)(($deadline-microtime(true))*1000);
            if ($remaining<=0) return null;
            try {
                $body=$this->http->publicDocument($url,$remaining);
                return $mapHost ? self::parse($body,$mapHost) : self::description($body);
            }
            catch (\RuntimeException) { return null; }
        }) ?? '';
    }

    public static function publisher(string $url): string
    {
        $host=strtolower(parse_url($url,PHP_URL_HOST)?:'');
        return preg_replace('/^(?:[^.]+\.)*?([^.]+\.(?:(?:co|go|or|ac)\.id|[^.]+))$/i','$1',$host);
    }

    public function rank(object $item,float $deadline,array $excluded=[],array $claims=[]): array
    {
        $terms=TopicMatcher::tokens($item->title.' '.$item->summary);
        $targets=array_map(fn($text)=>TopicMatcher::tokens($text),$claims);
        $list=[];
        foreach (self::MAPS as $host=>$path) {
            if (in_array(self::publisher('https://'.$host),$excluded,true)) continue;
            if (microtime(true)>=$deadline) break;
            $index=$this->read('https://'.$host.$path,$deadline,$host);
            if (!$index) continue;
            foreach ($index as $row) {
                if (!self::allowed($row['canonical_url'],$host)) continue;
                if (abs(strtotime($row['published_at'])-strtotime($item->published_at))>72*3600) continue;
                $tokens=TopicMatcher::tokens($row['title']);
                $common=array_intersect($terms,$tokens);
                $hits=0;
                foreach ($targets as $target) $hits=max($hits,count(array_intersect($tokens,$target)));
                if (count(array_filter($common,fn($x)=>!is_numeric($x)))<($hits>=2?2:3)) continue;
                $row['score']=count($common)/(count($tokens)+count($terms));
                $row['score']+=$hits/20;
                $list[$row['canonical_url']]=$row;
            }
        }
        usort($list,fn($a,$b)=>$b['score']<=>$a['score']);
        $unique=[];
        foreach ($list as $row) $unique[self::publisher($row['canonical_url'])]??=$row;
        return array_slice(array_values($unique),0,6);
    }

    public static function description(string $html): string
    {
        if (!$html || str_contains(strtolower($html),'<!entity')) return '';
        $doc=new \DOMDocument;
        if (!@$doc->loadHTML('<?xml encoding="UTF-8">'.$html,LIBXML_NONET|LIBXML_NO_XXE)) return '';
        $xpath=new \DOMXPath($doc);
        foreach ($xpath->query('//article//p | //div[contains(concat(" ",normalize-space(@class)," ")," news-text ")]//p') as $paragraph) {
            if ($xpath->query('ancestor::aside|ancestor::nav|ancestor::footer|ancestor::figure|.//script|.//style', $paragraph)->length) continue;
            $lead=preg_replace('/\s+/u',' ',trim($paragraph->textContent));
            if (mb_strlen($lead)<65) continue;
            if (preg_match('/^(.{60,320}?[.!?])(?:\s|$)/u',$lead,$m)) return $m[1];
        }
        $meta=[];
        foreach ($doc->getElementsByTagName('meta') as $tag) {
            $key=strtolower($tag->getAttribute('property')?:$tag->getAttribute('name'));
            if (in_array($key,['og:description','description'],true)) {
                $meta[$key]=trim(strip_tags($tag->getAttribute('content')));
            }
        }
        return $meta['og:description']??$meta['description']??'';
    }

    public function find(object $item,array $excluded=[],array $claims=[]): ?array
    {
        if (!$item->published_at || !$item->summary) return null;
        $start=microtime(true);
        $rows=[];
        foreach ($this->rank($item,$start+12,$excluded,$claims) as $row) {
            if (microtime(true)>=$start+20) break;
            $row['summary']=$this->read($row['canonical_url'],$start+20);
            if (mb_strlen($row['summary'])<40) continue;
            $rows[]=$row;
        }
        $match=RadarEvidence::match($item,$rows,true);
        if (!$match && $claims) {
            foreach ($claims as $text) {
                $focus=clone $item;
                $focus->summary=$text;
                $match=RadarEvidence::match($focus,$rows,true,true);
                if ($match) break;
            }
        }
        if ($match) $match['method']='web';
        return $match;
    }
}
