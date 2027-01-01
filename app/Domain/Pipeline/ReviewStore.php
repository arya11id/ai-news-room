<?php

namespace App\Domain\Pipeline;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

final class ReviewStore
{
    private function insert(string $table,array $row): int
    {
        return DB::table($table)->insertGetId($row+['created_at'=>now(),'updated_at'=>now()]);
    }

    public function create(object $run,array $entry,array $outputs,string $runtime): void
    {
        $fixture = ($runtime === 'fixture' || (app()->environment('local') && str_starts_with($runtime,'synthetic:'))) && app()->runningInConsole() && DB::transactionLevel() > 0;
        if ($outputs['final_qa']['verdict'] !== 'PASS') {
            throw new RuntimeException('missing_assets');
        }
        $copy = $outputs['humanize'];
        $dir = 'g4/'.$run->correlation_id;
        try {
            DB::transaction(function () use ($copy,$dir,$run,$entry,$fixture,$runtime) {
                $radar = str_starts_with($runtime,'radar:');
                if ($fixture) {
                    $template = $this->insert('templates',['name'=>'fixture-'.$run->correlation_id,'orientation'=>'portrait']);
                    $layout = file_get_contents(base_path('tools/g4/editorial.json'));
                    $brainHash = hash_file('sha256',base_path('tools/g4/brain.json'));
                    $version = $this->insert('template_revisions',['template_id'=>$template,'revision_no'=>1,
                        'layout'=>$layout,'profile'=>'master','sha256'=>hash('sha256',$layout)]);
                    $brand = ['fixture'=>true,'brain_sha256'=>$brainHash];
                } else {
                    $template = DB::table('templates as t')->join('template_revisions as v','v.template_id','=','t.id')
                        ->when($radar,fn ($q)=>$q->where('t.name','Radar-'.$run->correlation_id),
                            fn ($q)=>$q->where('t.is_active',true))->where('v.profile','master')->latest('v.id')->first(['v.id','v.layout']);
                    $layout = json_decode($template->layout ?? '{}',true);
                    $general = ($layout['version']??null)==='radar-brief-v1';
                    $asset = $layout['licensed_covers'][$entry['lead_id']] ?? null;
                    if (! $template || ! is_string($layout['brand'] ?? null) || ! preg_match('/^[0-9a-f]{64}$/D',(string)$asset)) {
                        throw new RuntimeException('missing_assets');
                    }
                    $image = Storage::disk('local')->get('g4-licensed/'.$asset.'.jpg');
                    if (! $image || strlen($image)>8388608 || ! hash_equals($asset,hash('sha256',$image))) {
                        throw new RuntimeException('missing_assets');
                    }
                    $version = $template->id;
                    $brand = ['name'=>$layout['brand'],'cover'=>$asset];
                    if ($radar) {
                        $brand['creative_recheck']=true;
                        if (($layout['renderer']??null)!=='canvas-landlock-v1' ||
                            $layout['brain_sha256']!==hash_file('sha256',base_path($general?'tools/g4/radar-brain.json':'tools/g4/production.json')) ||
                            $layout['template_sha256']!==hash_file('sha256',base_path($general?'tools/g4/radar-master.json':'tools/g4/master.json'))) {
                            throw new RuntimeException('missing_assets');
                        }
                        $brand += ['neutral'=>$general,'brain_sha256'=>$layout['brain_sha256'],'runtime'=>$runtime];
                    }
                }
                $project = $this->insert('content_projects',['workflow_run_id'=>$run->id,'topic_cluster_id'=>$entry['topic_id'],
                    'title'=>$copy['slides'][0]['title'],'editorial_status'=>'needs_review']);
                $this->persist($run,$project,$copy,$version,$brand,$image??null,$fixture,$radar,$dir);
            });
        } catch (\Throwable $e) {
            Storage::disk('local')->deleteDirectory($dir);
            throw $e;
        }
    }

    private function persist(object $run,int $project,array $copy,int $version,array $brand,?string $image,
        bool $fixture,bool $radar,string $dir,int $number=1,?int $actor=null,?int $previous=null): int
    {
        $rev = $this->insert('content_revisions',['content_project_id'=>$project,'revision_no'=>$number,'authored_by'=>$actor,'caption'=>$copy['caption'],
            'hashtags'=>json_encode($copy['hashtags']),'brand_snapshot'=>json_encode($brand),'template_revision_id'=>$version,
            'render_status'=>'pending','revision_hash'=>hash('sha256',json_encode($copy,JSON_THROW_ON_ERROR))]);
        $this->insert('quality_gate_runs',['content_revision_id'=>$rev,'gate_version'=>'editorial_gate.v2',
            'result'=>'PASS','risk_flags'=>'[]','checked_at'=>now()]);
        $job = $this->insert('render_jobs',['content_revision_id'=>$rev,'template_revision_id'=>$version,'status'=>'running',
            'renderer_version'=>$fixture?'fixture-landlock-v1':($radar?'canvas-landlock-v1':'playwright-v1'),'started_at'=>now()]);
        foreach ($copy['slides'] as $slide) {
            $i = $slide['index'];
            $photo = $brand['photos'][$i]??null;
            $style = $brand['styles'][$i]??null;
            $this->insert('content_slides',['content_revision_id'=>$rev,'slide_index'=>$i,
                'slide_type'=>match ($i) {1=>'cover',count($copy['slides'])=>'closing',default=>'body'},'title'=>$slide['title'],
                'body'=>$slide['body'],'kicker'=>$fixture?'UJI INTERNAL':$brand['name'],'layout_overrides'=>json_encode($style??(object)[])]);
            $bytes = $fixture ? Contract::local('fixture',$slide) : Contract::local($radar?'editorial':'master',$slide+[
                'brand'=>$brand['name'],'neutral'=>$brand['neutral']??false,'cover'=>$i===($brand['coverIndex']??1) ? base64_encode($image) : null,
                'crop'=>$i===($brand['coverIndex']??1) ? ($brand['crop']??null) : null,
                'total'=>count($copy['slides']),
                'photo'=>$photo ? base64_encode($this->photo($photo)) : null,
                'position'=>$photo['position']??null,
                'style'=>$style,
            ]);
            $size = getimagesizefromstring($bytes);
            if (! $size || [$size[0],$size[1],$size[2]] !== [1080,1920,IMAGETYPE_JPEG]) {
                throw new RuntimeException('render_failed');
            }
            $path = "$dir/$rev/$i.jpg";
            if (!Storage::disk('local')->put($path,$bytes,'private') ||
                !hash_equals(hash('sha256',$bytes),hash('sha256',Storage::disk('local')->get($path)??''))) {
                throw new RuntimeException('render_failed');
            }
            $this->insert('render_assets',['content_revision_id'=>$rev,'render_job_id'=>$job,'slide_index'=>$i,
                'profile'=>'master','storage_path'=>$path,'width'=>1080,'height'=>1920,'mime_type'=>'image/jpeg',
                'sha256'=>hash('sha256',$bytes),'size_bytes'=>strlen($bytes)]);
        }
        DB::table('render_jobs')->where('id',$job)->update(['status'=>'completed','completed_at'=>now()]);
        DB::table('content_revisions')->where('id',$rev)->update(['render_status'=>'rendered']);
        DB::table('content_projects')->where('id',$project)->update(['current_revision_id'=>$rev,'editorial_status'=>'needs_review','title'=>$copy['slides'][0]['title'],'updated_at'=>now()]);
        $digest = $this->digest(DB::table('content_revisions')->find($rev));
        Pipeline::transition($run->id,'needs_review',['revision_id'=>$rev,'digest'=>$digest,'previous_revision'=>$previous,'actor_id'=>$actor]);
        return $rev;
    }

    public function editable(int $id,string $digest,bool $lock=false): array
    {
        abort_unless(config('social.auto_publish')===false && app()->environment('local'),403);
        $rev = DB::table('content_revisions')->when($lock,fn($q)=>$q->lockForUpdate())->find($id);
        abort_unless($rev && $rev->render_status==='rendered',409);
        $project = DB::table('content_projects')->when($lock,fn($q)=>$q->lockForUpdate())->find($rev->content_project_id);
        abort_unless($project && $project->current_revision_id===$id &&
            in_array($project->editorial_status,['needs_review','changes_requested'],true),409);
        $run = DB::table('workflow_runs')->find($project->workflow_run_id);
        $events = DB::table('workflow_events')->where('workflow_run_id',$run->id);
        $entry = json_decode((clone $events)->where('event_type','editorial.ready_for_g4')->value('payload'),true);
        $snapshot = json_decode((clone $events)->where('event_type','pipeline.needs_review')->latest('id')->value('payload'),true);
        abort_unless(in_array($run->status,['needs_review','review_changes_requested'],true) &&
            ($entry['candidate_ids']??[])===[$entry['lead_id']??0] && ($entry['human_review_required']??null)===true &&
            ($entry['auto_publish']??null)===false && ($snapshot['revision_id']??null)===$id &&
            hash_equals($snapshot['digest']??'',$digest) && hash_equals($this->digest($rev),$digest),409);
        return [$rev,$project,$run];
    }

    public function photo(array $photo): string
    {
        abort_unless(preg_match('~^g4/studio/[0-9a-f-]{36}/photo-(?:[1-9]|1[0-9]|20)\.jpg$~D',$photo['path']),409);
        $bytes=Storage::disk('local')->get($photo['path']);
        abort_unless($bytes && hash_equals($photo['hash'],hash('sha256',$bytes)),409);
        return $bytes;
    }

    public function revise(int $id,string $digest,array $copy,?int $actor,?array $crop=null,array $media=[]): int
    {
        [$current,, $workflow] = $this->editable($id,$digest);
        $snapshot=json_decode($current->brand_snapshot,true);
        $oldCount=DB::table('content_slides')->where('content_revision_id',$id)->count();
        $order=array_map('intval',$media['order']??range(1,$oldCount));
        $used=array_filter($order);
        if (!is_array($copy['slides']??null) || count($order)!==count($copy['slides']) ||
            count(array_unique($used))!==count($used) || max($order)>$oldCount) {
            throw \Illuminate\Validation\ValidationException::withMessages(['order'=>'Susunan slide tidak valid.']);
        }
        foreach (['photos','rss','styles','positions'] as $field) {
            foreach (array_keys($media[$field]??[]) as $key) {
                abort_unless(is_int($key) && $key>=1 && $key<=count($order),422);
            }
        }
        $coverIndex=0;
        $retained=[];
        foreach ($order as $offset=>$old) {
            if ($old && $old===($snapshot['coverIndex']??1)) $coverIndex=$offset+1;
            if ($old && isset($snapshot['photos'][$old])) $retained[$offset+1]=$snapshot['photos'][$old];
        }
        $styles=$media['styles']??(isset($media['order'])?[]:($snapshot['styles']??[]));
        $media['styles']=$styles;
        foreach ($styles as $index=>$style) {
            $existing=isset($retained[$index]) && !in_array($index,$media['clear']??[]);
            if ($style['template']==='full' && $index!==$coverIndex && !$existing && !isset($media['photos'][$index]) && !isset($media['rss'][$index])) {
                throw \Illuminate\Validation\ValidationException::withMessages(['styles'=>"Unggah foto untuk slide $index."]);
            }
            $slide=$copy['slides'][$index-1]??[];
            foreach (explode(',',$style['highlight']??'') as $term) {
                $term=trim($term);
                if ($term!=='' && !mb_stristr($slide['title']??'',$term) && !mb_stristr($slide['body']??'',$term)) {
                    throw \Illuminate\Validation\ValidationException::withMessages(['styles'=>"Periksa kata sorotan pada slide $index."]);
                }
            }
        }
        $dir = 'g4/studio/'.\Illuminate\Support\Str::uuid();
        try {
            $photos=[];
            if (!empty($media['rss'])) {
                $candidate=(new RadarHermes($workflow))->candidate();
                $selected=[];
                foreach ($media['rss'] as $i=>$choice) {
                    abort_if(isset($media['photos'][$i]) || in_array($i,$media['clear']??[]),422);
                    $key=$choice['index'].'/'.$choice['hash'];
                    if (!isset($selected[$key])) {
                        [$clean,$source]=RssPhoto::selected($candidate,(int)$choice['index'],$choice['hash']);
                        $path="$dir/photo-$i.jpg";
                        if (!Storage::disk('local')->put($path,$clean,'private')) throw new RuntimeException('photo_failed');
                        $selected[$key]=['path'=>$path,'hash'=>$choice['hash'],'rss'=>$source,'position'=>['x'=>500,'y'=>500,'zoom'=>100]];
                    }
                    $photos[$i]=$selected[$key];
                }
            }
            foreach ($media['photos']??[] as $i=>$upload) {
                $bytes=$upload->get();
                $size=@getimagesizefromstring($bytes);
                if (!$size || $size[2]!==IMAGETYPE_JPEG || max($size[0],$size[1])>2048 || min($size[0],$size[1])<100) {
                    throw \Illuminate\Validation\ValidationException::withMessages(['photos'=>'Ukuran foto tidak sesuai. Pilih foto lain.']);
                }
                $clean=Contract::local('cover',['upload'=>base64_encode($bytes),'width'=>$size[0],'height'=>$size[1]]);
                $path="$dir/photo-$i.jpg";
                if (!Storage::disk('local')->put($path,$clean,'private')) throw new RuntimeException('photo_failed');
                $photos[$i]=['path'=>$path,'hash'=>hash('sha256',$clean),'position'=>['x'=>500,'y'=>500,'zoom'=>100]];
            }
            (new Studio($workflow))->check($copy);
            return DB::transaction(function () use ($id,$digest,$copy,$actor,$dir,$crop,$media,$photos,$coverIndex,$retained) {
                [$rev,$project,$run] = $this->editable($id,$digest,true);
                $brand = json_decode($rev->brand_snapshot,true,flags:JSON_THROW_ON_ERROR);
                if ($actor===null && ($media['automatic']??false)) {
                    $eligible=($media['polish']??false)
                        ? $rev->revision_no===2 && !empty($brand['creative_revision_of'])
                        : $rev->revision_no===1;
                    abort_unless($eligible && $rev->authored_by===null &&
                        $run->status==='needs_review' && $project->editorial_status==='needs_review' &&
                        !AgentMonitor::held() && !DB::table('editorial_approvals')->where('content_revision_id',$id)->exists(),409);
                }
                if ($actor===null && ($media['automatic']??false)) {
                    $brand['creative_revision_of']=$id;
                } else {
                    unset($brand['creative_revision_of']);
                }
                $brand['photos']=$retained;
                $brand['coverIndex']=$coverIndex;
                if ($crop) $brand['crop'] = array_map('intval',$crop);
                if (isset($media['styles'])) $brand['styles']=$media['styles'];
                foreach ($media['clear']??[] as $i) {
                    unset($brand['photos'][$i]);
                    if ((int)$i===$coverIndex) unset($brand['crop']);
                }
                foreach ($photos as $i=>$photo) $brand['photos'][$i]=$photo;
                foreach ($media['positions']??[] as $i=>$position) {
                    abort_unless(isset($brand['photos'][$i]),409);
                    $brand['photos'][$i]['position']=array_map('intval',$position);
                }
                $layout = json_decode(DB::table('template_revisions')->find($rev->template_revision_id)->layout,true);
                $general = ($layout['version']??null)==='radar-brief-v1';
                $asset = $layout['licensed_covers'][(new RadarHermes($run))->candidate()]??'';
                abort_unless(preg_match('/^[a-f0-9]{64}$/D',$asset) && $asset===$brand['cover'] &&
                    $brand['brain_sha256']===hash_file('sha256',base_path($general?'tools/g4/radar-brain.json':'tools/g4/production.json')) &&
                    $layout['template_sha256']===hash_file('sha256',base_path($general?'tools/g4/radar-master.json':'tools/g4/master.json')),409);
                $image = Storage::disk('local')->get('g4-licensed/'.$asset.'.jpg');
                abort_unless($image && hash_equals($asset,hash('sha256',$image)),409);
                return $this->persist($run,$project->id,$copy,$rev->template_revision_id,$brand,$image,
                    false,true,$dir,$rev->revision_no+1,$actor,$id);
            });
        } catch (\Throwable $e) {
            Storage::disk('local')->deleteDirectory($dir);
            throw $e;
        }
    }

    public function digest(object $rev): string
    {
        $assets = DB::table('render_assets')->where('content_revision_id',$rev->id)->where('profile','master')->orderBy('slide_index')->get();
        abort_unless($assets->count()>=1 && $assets->count()<=20 && $assets->pluck('slide_index')->all()===range(1,$assets->count()),409);
        foreach ($assets as $asset) {
            abort_unless(hash_equals($asset->sha256,hash('sha256',Storage::disk('local')->get($asset->storage_path))),409);
        }
        $slides = DB::table('content_slides')->where('content_revision_id',$rev->id)->orderBy('slide_index')->get(['slide_index','title','body']);
        abort_unless($slides->pluck('slide_index')->all()===$assets->pluck('slide_index')->all(),409);
        return hash('sha256',json_encode([$rev->revision_hash,$rev->caption,$rev->hashtags,$slides,$assets->pluck('sha256')],JSON_THROW_ON_ERROR));
    }

    public function decide(int $id,int $actor,string $digest,string $decision,bool $rights=false): void
    {
        if ($decision==='approved' && !$rights) {
            throw \Illuminate\Validation\ValidationException::withMessages(['rights'=>'Konfirmasi hak penggunaan gambar sebelum menyetujui.']);
        }
        DB::transaction(function () use ($id,$actor,$digest,$decision,$rights) {
            $rev = DB::table('content_revisions')->lockForUpdate()->find($id);
            abort_unless($rev && $rev->render_status==='rendered',409);
            $project = DB::table('content_projects')->lockForUpdate()->find($rev->content_project_id);
            abort_unless($project && $project->current_revision_id===$id && $project->editorial_status==='needs_review'
                && DB::table('quality_gate_runs')->where('content_revision_id',$id)->latest('id')->value('result')==='PASS'
                && in_array($decision,['approved','changes_requested'],true)
                && hash_equals($this->digest($rev),$digest),409);
            $snapshot = DB::table('workflow_events')->where('workflow_run_id',$project->workflow_run_id)
                ->where('event_type','pipeline.needs_review')->latest('id')->value('payload');
            $snapshot = json_decode($snapshot ?? '{}',true);
            abort_unless(($snapshot['revision_id'] ?? null)===$id && hash_equals($snapshot['digest'] ?? '',$digest),409);
            $this->insert('editorial_approvals',['content_revision_id'=>$id,'approved_by'=>$actor,'approved_at'=>now(),
                'approval_status'=>$decision,'approved_asset_set_hash'=>$digest]);
            DB::table('content_projects')->where('id',$project->id)->update(['editorial_status'=>$decision,'updated_at'=>now()]);
            $event=['revision_id'=>$id];
            if ($decision==='approved') $event+=['image_rights_confirmed'=>$rights,'asset_digest'=>$digest];
            Pipeline::transition($project->workflow_run_id,'review_'.$decision,$event);
        });
    }
}
