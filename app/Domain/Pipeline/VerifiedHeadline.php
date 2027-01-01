<?php

namespace App\Domain\Pipeline;

final class VerifiedHeadline
{
    private const PARTICLES = ['di','ke','dari','dan','atau','yang','untuk','pada','dengan','dalam','oleh','antara','sebagai','saat','hingga','serta','tanpa'];

    public static function sentence(string $text): string
    {
        // Keep mixed-case names (iPhone, detikNews) and acronyms intact.
        return preg_replace_callback('/^([\s“"‘(]*)(\p{Ll}+)(?![\pL\d])/u',
            fn($m)=>$m[1].mb_ucfirst($m[2]),trim($text));
    }

    private static function title(string $text): string
    {
        $words=preg_split('/\s+/u',trim($text," \t\n\r.,;:"));
        foreach ($words as $i=>$word) {
            if ($i && in_array($word,self::PARTICLES,true)) continue;
            $words[$i]=self::sentence($word);
        }
        return implode(' ',$words);
    }

    public static function alternatives(object $slide,array $checks,string $summary,string $publisher): array
    {
        $rows=ClaimReview::rows([$slide],'',$checks,$summary,$publisher);
        $options=[];
        foreach ($rows as $row) {
            if ($row['location']!=='Slide '.$slide->index || !$row['evidence'] || !empty($row['conflicts'])) continue;
            $titles=self::choices($row['text'],$publisher);
            if ($publisher!=='' && count($titles)<3 && !preg_match('/^Menurut\b/iu',$row['text'])) {
                $attributed='Menurut '.$publisher.', '.rtrim($row['text'],'.');
                if (mb_strlen($attributed)<=70) $titles[]=$attributed;
            }
            foreach ($titles as $title) {
                $key=mb_strtolower(trim($title));
                if ($title==='Laporan '.$publisher || $key===mb_strtolower(trim($slide->title))) continue;
                $options[$key]=$title;
            }
        }
        return array_slice(array_values($options),0,5);
    }

    public static function choices(string $fact,string $publisher): array
    {
        $text=rtrim(trim($fact),'.');
        $choices=[];
        $add=static function(string $value) use (&$choices) {
            $title=self::title($value);
            $words=explode(' ',$title);
            if (mb_strlen($title)>=10 && mb_strlen($title)<=60 &&
                !in_array(mb_strtolower(end($words)),self::PARTICLES,true)) {
                $choices[]=$title;
            }
        };
        $qualified=preg_match('/\b(tidak|tak|belum|bukan|tanpa|jika|diduga|diperkirakan|mungkin|membantah|hoaks|dikabarkan|gagal|batal|berpotensi|menyangkal|kecuali|namun|tetapi|akan|hingga|sekitar|hampir|lebih|kurang|setidaknya|minimal|maksimal)\b/iu',$text);
        if (!$qualified) {
            // Keep a complete subject, verb and counted object. Only attach an
            // explicit location from the same clause, never a second event.
            if (preg_match('/^([\pL -]+? (?:menyiagakan|mengerahkan|mengirim|menugaskan|menempatkan|menurunkan|menyiapkan) \d[\d.]* [\pL-]+) (?:untuk|di) [\pL\d -]*?\bdi kawasan (\p{Lu}[\pL-]+(?: \p{Lu}[\pL-]+){0,3})\b/u',$text,$m)
                && !preg_match('/\b(dan|atau|dari|menuju|sesudah|sebelum|menggantikan|setelah)\b/iu',$text)) {
                $add($m[1].' di '.$m[2]);
                if (preg_match('/(\d[\d.]* [\pL-]+)$/u',$m[1],$unit) &&
                    preg_match('/\bdi ((?:\d+|dua|tiga|empat|lima|enam|tujuh|delapan|sembilan|sepuluh) titik(?: rawan)?) di kawasan /u',$text,$sites)) {
                    $add($unit[1].' di '.$sites[1].' '.$m[2]);
                }
                $add('Di '.$m[2].', '.$m[1]);
            }
            $prefix=preg_split('/\s+(?:untuk|menjelang|ketika|dalam rangka|pada pukul|pada hari|selama|berdasarkan)\s+/iu',$text,2)[0];
            if (count(explode(' ',$prefix))>=3 && !preg_match('/\d$/u',$prefix)) $add($prefix);
        }
        $add($text);
        return array_values(array_unique($choices)) ?: ['Laporan '.$publisher];
    }
}
