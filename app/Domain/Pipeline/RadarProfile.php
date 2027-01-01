<?php

namespace App\Domain\Pipeline;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

final class RadarProfile
{
    public static function key(object $run): string
    {
        $key = str_replace('-','',$run->correlation_id);
        if (!preg_match('/^[a-f0-9]{32}$/D',$key)) throw new RuntimeException('invalid_run');
        return $key;
    }

    public static function prepare(object $run): void
    {
        $key = self::key($run);
        $events = DB::table('workflow_events')->where('workflow_run_id',$run->id);
        $event = fn($name)=>json_decode((clone $events)->where('event_type','editorial.'.$name)->latest('id')->value('payload')??'{}',true);
        $entry = $event('ready_for_g4');
        $selected = $event('selected');
        $id = $entry['lead_id']??0;
        if (!$id || $id!==($selected['lead_id']??null) || $entry['candidate_ids']!==[$id] ||
            !$entry['human_review_required'] || $entry['auto_publish']!==false ||
            !(clone $events)->where('event_type','editorial.queued')->exists()) throw new RuntimeException('invalid_selection');
        $item = DB::table('news_candidates')->where('topic_cluster_id',$entry['topic_id'])->find($id);
        $host = strtolower(parse_url($item->canonical_url??'',PHP_URL_HOST)??'');
        $text = ($item->title??'').' '.($item->summary??'');
        if (!$item || !trim($item->title) || mb_strlen($text)>4500 ||
            !preg_match('/^[a-z0-9.-]{2,120}$/D',$host) ||
            preg_match('~@|https?://|[a-z0-9_-]{40,}|bearer\s|password|access.token|private.key|\d{10,}~iu',$text)) {
            throw new RuntimeException('source_guard');
        }
        $source = ['id'=>1,'title'=>$item->title,'summary'=>$item->summary,
            'publisher'=>$host==='news.detik.com'?'detikNews':$host];
        $excluded=QueueRecovery::excludedPublishers($item);
        $local = RadarEvidence::find($item,$excluded);
        $web = app(WebEvidence::class)->find($item,$excluded);
        // Prefer curated official releases to news coverage.
        $evidence = str_starts_with($local['url']??'', 'https://www.jakarta.go.id/') ? $local : ($web ?? $local);
        if ($excluded && (!$evidence || in_array(WebEvidence::publisher($evidence['url']),$excluded,true))) {
            throw new RuntimeException('evidence_missing');
        }
        if ($evidence) $source['reference'] = $evidence['data'];
        $manifest = json_encode(['run'=>$key,'candidate'=>$id,'source'=>$source,'reference_url'=>$evidence['url']??null,'lookup'=>$evidence['method']??($local?'local':'unmatched'),
            ...isset($entry['slide_count'])?['slide_count'=>$entry['slide_count']]:[]],JSON_THROW_ON_ERROR);
        $file = base_path('../g4-runtime/jobs/'.$key.'.json');
        if (!is_file($file)) {
            $tmp = tempnam(dirname($file),'draft');
            if (!$tmp || file_put_contents($tmp,$manifest)!==strlen($manifest) || !rename($tmp,$file)) throw new RuntimeException('profile');
        }
        if (!hash_equals($manifest,file_get_contents($file))) throw new RuntimeException('selection_changed');
        $name = 'Radar-'.$run->correlation_id;
        if (DB::table('templates')->where('name',$name)->exists()) return;
        $cover = Contract::local('cover',['neutral'=>true]);
        $asset = hash('sha256',$cover);
        $disk = Storage::disk('local');
        $license = file_get_contents('/usr/share/doc/fonts-dejavu-core/copyright');
        $path = 'g4-licensed/'.$asset;
        if (!str_contains($license,'Bitstream Vera') ||
            !$disk->put($path.'.jpg',$cover,'private') || !$disk->put($path.'.license.txt',$license,'private') ||
            !hash_equals($asset,hash('sha256',$disk->get($path.'.jpg')))) throw new RuntimeException('missing_assets');
        $template = file_get_contents(base_path('tools/g4/radar-master.json'));
        $brain = file_get_contents(base_path('tools/g4/radar-brain.json'));
        $layout = json_decode($template,true,flags:JSON_THROW_ON_ERROR)+[
            'brain'=>json_decode($brain,true,flags:JSON_THROW_ON_ERROR),'brain_sha256'=>hash('sha256',$brain),
            'template_sha256'=>hash('sha256',$template),'licensed_covers'=>[$id=>$asset],
            'font_license_sha256'=>hash('sha256',$license)];
        $json = json_encode($layout,JSON_THROW_ON_ERROR);
        DB::transaction(function () use ($name,$json) {
            $tid = DB::table('templates')->insertGetId(['name'=>$name,'orientation'=>'portrait',
                'is_active'=>false,'created_at'=>now(),'updated_at'=>now()]);
            DB::table('template_revisions')->insert(['template_id'=>$tid,'revision_no'=>1,'layout'=>$json,
                'profile'=>'master','sha256'=>hash('sha256',$json),'created_at'=>now(),'updated_at'=>now()]);
        });
    }
}
