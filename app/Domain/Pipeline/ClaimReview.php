<?php

namespace App\Domain\Pipeline;

use Illuminate\Support\Facades\DB;

final class ClaimReview
{
    private static function key(string $text): string
    {
        $text=preg_replace('/^Menurut [\w.-]+,\s*/iu','',trim($text));
        return mb_strtolower(rtrim(preg_replace('/\s+/u',' ',$text),'. '));
    }

    private static function originalSentence(string $key,string $summary,array $rows): string
    {
        // Only a whole sentence copied from the primary RSS may inherit a longer
        // verified statement. Do not use fuzzy similarity for editorial decisions.
        $normalize=static fn(string $s)=>preg_replace('/\bmenyiagakan\b/u','siagakan',$s);
        $verified=$normalize($key);
        foreach (preg_split('/(?<=[.!?])\s+/u',trim($summary)) as $sentence) {
            $original=self::key($sentence);
            if (!isset($rows[$original]) || mb_strlen($original)<30) continue;
            $prefix=$normalize($original);
            if ($verified===$prefix) return $original;
            if (!str_starts_with($verified,$prefix.' ')) continue;
            $context=substr($verified,strlen($prefix));
            if (preg_match('/^ di (?:kawasan )?[\pL -]{3,70}$/u',$context) &&
                !preg_match('/\b(tidak|tanpa|bukan|jika|kecuali|hanya|belum|namun|tetapi|dibantah|salah|hoaks)\b/u',$context)) {
                return $original;
            }
        }
        return $key;
    }

    public static function checks(int $id,array $snapshot): array
    {
        $checks=[];
        if (isset($snapshot['source']['reference'],$snapshot['reference_url']) && str_starts_with($snapshot['reference_url'],'https://')) {
            $report=DB::table('agent_runs')->where('workflow_run_id',$id)->where('stage','preflight')
                ->where('status','completed')->latest('id')->value('output_payload');
            $out=json_decode($report??'{}',true)['output']??[];
            if (($out['verdict']??null)==='PASS' && empty($out['risk_flags'])) {
                foreach ($out['claims']??[] as $claim) {
                    $checks[]=['claim'=>$claim['claim'],'status'=>'matched','reference'=>$snapshot['source']['reference'],
                        'url'=>$snapshot['reference_url'],'initial'=>true];
                }
            }
        }
        foreach (EvidenceRecheck::events($id)->orderBy('id')->pluck('payload') as $raw) {
            $check=json_decode($raw,true,flags:JSON_THROW_ON_ERROR);
            if (isset($check['url'],$check['reference']['publisher'],$check['reference']['title']) &&
                (WebEvidence::allowed($check['url'],$check['reference']['publisher']) || RadarEvidence::reviewed($check['url']))) {
                $checks[]=$check;
            }
        }
        return $checks;
    }

    public static function rows(iterable $slides,string $caption,array $checks,string $summary='',string $publisher=''): array
    {
        $claims=[];
        foreach ($slides as $slide) $claims['Slide '.$slide->index]=$slide->body;
        $claims['Caption']=$caption;
        $rows=[];
        foreach ($claims as $location=>$text) {
            foreach (preg_split('/(?<=[.!?])\s+|\R+/u',trim($text),-1,PREG_SPLIT_NO_EMPTY) as $sentence) {
                $key=mb_strtolower(trim($sentence));
                if ($key==='' || preg_match('/^(?:#|belum diverifikasi secara independen\.?$)/u',$key)) continue;
                if ($location==='Caption' && $publisher!=='' && str_starts_with($sentence,'Menurut '.$publisher.', ')) {
                    $quoted=substr($sentence,strlen('Menurut '.$publisher.', '));
                    $bodies=array_column($rows,'text');
                    if (in_array($quoted,$bodies,true) || in_array(mb_ucfirst($quoted),$bodies,true)) continue;
                }
                $rows[rtrim($key,'. ')]??=['text'=>$sentence,'location'=>$location,'evidence'=>[],'examined'=>[],'conflicts'=>[]];
            }
        }
        foreach ($checks as $check) {
            if (isset($check['results'])) {
                foreach ($rows as $key=>$row) {
                    $result=$check['results'][hash('sha256',$row['text'])]??null;
                    // Sentence-initial capitalization alone preserves the checked wording.
                    if ($result===null && preg_match('/^\p{Lu}\p{Ll}+(?![\pL\d])/u',$row['text'])) {
                        $result=$check['results'][hash('sha256',mb_lcfirst($row['text']))]??null;
                    }
                    if (!$result) continue;
                    $publisher=$check['reference']['publisher'];
                    $rows[$key]['examined'][]=$publisher;
                    if ($result==='conflict') $rows[$key]['conflicts'][]=$publisher;
                    if ($result==='matched') $rows[$key]['evidence'][]=['publisher'=>$publisher,'url'=>$check['url']];
                }
                continue;
            }
            if (($check['status']??null)!=='matched' || empty($check['claim'])) continue;
            $key=self::key($check['claim']);
            if (!isset($rows[$key])) $key=self::originalSentence($key,$summary,$rows);
            $rows[$key]??=['text'=>$check['claim'],'location'=>'Klaim sumber','evidence'=>[],'examined'=>[]];
            $rows[$key]['evidence'][]=['publisher'=>$check['reference']['publisher'],'url'=>$check['url']];
        }
        foreach ($rows as &$row) {
            if (!empty($row['conflicts'])) $row['evidence']=[];
        }
        unset($row);
        return array_values($rows);
    }
}
