<?php

namespace App\Domain\News;

use Illuminate\Support\Facades\{Cache,DB,File};
use Symfony\Component\Process\Process;

final class RadarCategories
{
    public const LABELS = [
        'politik'=>'Politik','ekonomi'=>'Ekonomi & bisnis','teknologi'=>'Teknologi & sains',
        'olahraga'=>'Olahraga','hiburan'=>'Hiburan','kesehatan'=>'Kesehatan','pendidikan'=>'Pendidikan',
        'lingkungan'=>'Lingkungan & cuaca','hukum'=>'Hukum & kriminal','publik'=>'Layanan publik',
        'gaya'=>'Gaya hidup','dunia'=>'Internasional','lainnya'=>'Lainnya','pending'=>'Belum dikategorikan',
    ];

    private static function key(string $title): string
    {
        return 'radar:category:v2:'.hash('sha256',$title);
    }

    public static function match(array $labels,array $preferred): string
    {
        if (in_array('politik',$labels,true)) return 'politik';
        foreach ($labels as $label) {
            if (in_array($label,$preferred,true)) return $label;
        }
        return $labels[0]??'pending';
    }

    public static function labels($rows,array $preferred=[],bool $useLegacy=true): array
    {
        $out=[];
        foreach ($rows->chunk(500) as $chunk) {
            $keys = $chunk->mapWithKeys(fn($r)=>[$r->id=>self::key($r->title)])->all();
            $values = Cache::many(array_values($keys));
            $missing = [];
            foreach ($keys as $id=>$key) {
                $stored=$values[$key]??null;
                $labels=is_array($stored)?$stored:[$stored];
                $labels=array_values(array_intersect($labels,array_keys(self::LABELS)));
                $out[$id] = self::match($labels,$preferred);
                if ($useLegacy && !$labels) $missing[$id]=str_replace(':v2:',':v1:',$key);
            }
            if ($missing) {
                $old=Cache::many(array_values($missing));
                foreach ($missing as $id=>$key) {
                    if (isset(self::LABELS[$old[$key]??''])) $out[$id]=$old[$key];
                }
            }
        }
        return $out;
    }

    public function batch(): int
    {
        if (\App\Domain\Pipeline\AgentMonitor::paused('radar-kategori') || !app()->runningInConsole() || !app()->environment('local') || config('social.auto_publish')!==false ||
            Cache::has('radar:cooldown') || DB::table('workflow_runs')->whereIn('status',['ready_for_g4','g4_processing'])->exists()) return 0;
        $lock = Cache::lock('radar:categories:lock',90);
        if (!$lock->get()) return 0;
        try {
            $titles = [];
            foreach (DB::table('news_candidates')->select('id','title')->orderByDesc('id')->lazy(500)->chunk(500) as $group) {
                $rows=$group->collect();
                $labels=self::labels($rows,[],false);
                foreach ($rows as $row) {
                    if ($labels[$row->id]!=='pending') continue;
                    $key=self::key($row->title);
                    $title=trim(strip_tags($row->title));
                    if (!$title || preg_match('~@|https?://|www\.|[a-z0-9_-]{35,}|bearer\s|password|access.token|secret|private.key|\d{10,}~iu',$title)) {
                        Cache::put($key,'lainnya',now()->addDays(30));
                        continue;
                    }
                    $titles[$key]=mb_substr($title,0,240);
                    if(count($titles)===24) break 2;
                }
            }
            if (!$titles) return 0;
            $root=base_path('../g4-runtime');
            $dir=$root.'/tmp/category-'.bin2hex(random_bytes(10));
            mkdir($dir,0700);
            $p=new Process(['/usr/bin/env','-i','PATH=/usr/bin:/bin','HOME='.$dir,'HERMES_HOME='.$dir,
                $root.'/hermes-env/bin/python','-I','-B',$root.'/categories.py'],$dir);
            $p->setTimeout(48);
            $p->setInput(json_encode(array_values($titles),JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE));
            $p->run();
            if (!$p->isSuccessful() || !preg_match('/^RESULT (.+)$/m',$p->getOutput(),$matches)) throw new \RuntimeException();
            $labels=json_decode($matches[1],true,flags:JSON_THROW_ON_ERROR);
            if (!is_array($labels) || count($labels)!==count($titles)) throw new \RuntimeException();
            $updates=[];
            foreach(array_keys($titles) as $i=>$key) {
                $label=$labels[$i+1]??null;
                if (!is_array($label) || !array_is_list($label) || count($label)<1 || count($label)>2) throw new \RuntimeException();
                foreach ($label as $code) {
                    if (!is_string($code) || !isset(self::LABELS[$code]) || $code==='pending') throw new \RuntimeException();
                }
                $updates[$key]=in_array('politik',$label,true)?['politik']:array_values(array_unique($label));
            }
            Cache::putMany($updates,now()->addDays(90));
            Cache::put('radar:last-batch',[
                'time'=>time(), 'titles'=>count($updates),
                'labels'=>array_count_values(array_merge(...array_values($updates))),
            ],now()->addDays(7));
            Cache::put('radar:cooldown',true,14);
            return count($updates);
        } catch (\Throwable) {
            Cache::put('radar:last-batch',['time'=>time(),'titles'=>0,'labels'=>[]],now()->addDays(7));
            Cache::put('radar:cooldown',true,120);
            return -1;
        } finally {
            if (isset($dir)) File::deleteDirectory($dir);
            $lock->release();
        }
    }
}
