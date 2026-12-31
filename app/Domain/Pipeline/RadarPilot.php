<?php

namespace App\Domain\Pipeline;

use App\Domain\News\EditorialQueue;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

final class RadarPilot
{
    public function prepare(int $candidate,string $approvedDigest, array $quantities): int
    {
        $file = base_path('../g4-runtime/radar.json');
        if (!app()->environment('local') || !app()->runningInConsole() || config('social.auto_publish')!==false ||
            file_exists($file) || file_exists(base_path('../g4-runtime/radar.used'))) throw new RuntimeException('guard');

        $cover = Contract::local('cover',[]);
        $asset = hash('sha256',$cover);
        $disk = Storage::disk('local');
        $path = 'g4-licensed/'.$asset.'.jpg';
        $license = file_get_contents('/usr/share/doc/fonts-dejavu-core/copyright');
        if (!str_contains($license,'Bitstream Vera') || !$disk->put($path,$cover,'private') ||
            hash('sha256',$disk->get($path))!==$asset ||
            !$disk->put('g4-licensed/'.$asset.'.license.txt',$license,'private')) throw new RuntimeException('license');
        $template = file_get_contents(base_path('tools/g4/master.json'));
        $brain = file_get_contents(base_path('tools/g4/production.json'));
        $layout = json_decode($template,true,flags:JSON_THROW_ON_ERROR);
        $layout += ['licensed_covers'=>[$candidate=>$asset],'brain_sha256'=>hash('sha256',$brain),
            'template_sha256'=>hash('sha256',$template),'font_license_sha256'=>hash('sha256',$license),
            'brain'=>json_decode($brain,true,flags:JSON_THROW_ON_ERROR)];
        $test = Contract::local('editorial',['index'=>1,'brand'=>$layout['brand'],'cover'=>base64_encode($cover),
            'title'=>'Uji tata letak','body'=>'Draf editorial untuk review manusia.']);
        if (array_slice(getimagesizefromstring($test),0,3)!==[1080,1920,IMAGETYPE_JPEG]) throw new RuntimeException('render');
        $layout = json_encode($layout,JSON_THROW_ON_ERROR);
        $queue = app(EditorialQueue::class);
        $run = DB::transaction(function () use ($candidate,$approvedDigest,$quantities,$queue,$layout,$file) {
            $item = DB::table('news_candidates')->lockForUpdate()->find($candidate);
            if (!$item || !hash_equals($approvedDigest,hash('sha256',$item->title."\n".$item->summary)) ||
                DB::table('news_candidates')->where('topic_cluster_id',$item->topic_cluster_id)->count()!==1) {
                throw new RuntimeException('selection_changed');
            }
            foreach ($quantities as $fact) if (!str_contains($item->summary,$fact)) throw new RuntimeException('facts');
            $run = $queue->select($candidate,null);
            $uuid = DB::table('workflow_runs')->where('id',$run)->value('correlation_id');
            $template = DB::table('templates')->insertGetId(['name'=>'Radar-'.$uuid,'orientation'=>'portrait',
                'is_active'=>false,'created_at'=>now(),'updated_at'=>now()]);
            DB::table('template_revisions')->insert(['template_id'=>$template,'revision_no'=>1,'layout'=>$layout,
                'profile'=>'master','sha256'=>hash('sha256',$layout),'created_at'=>now(),'updated_at'=>now()]);
            $manifest = json_encode(['run'=>str_replace('-','',$uuid),'candidate'=>$candidate,'quantities'=>$quantities,
                'source'=>['id'=>1,'title'=>$item->title,'summary'=>$item->summary]],JSON_THROW_ON_ERROR);
            $f = fopen($file,'xb');
            if (!$f || !chmod($file,0600) || fwrite($f,$manifest)!==strlen($manifest)) throw new RuntimeException('profile');
            fclose($f);
            return $run;
        });
        $queue->enqueue($run,null);
        return $run;
    }
}
