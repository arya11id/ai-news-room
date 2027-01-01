<?php

namespace App\Domain\News;

use App\Domain\Pipeline\{AgentMonitor,Pipeline};
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class WorkMode
{
    public const KEY='editorial.autopilot';
    public const EVENT='editorial.autodraft';
    public const DEFAULTS=[
        'mode'=>'manual','enabled'=>true,'minimum'=>70,'priority'=>85,'interval'=>60,
        'limit'=>3,'start'=>7,'end'=>22,'poll'=>30,
    ];

    public static function read(): array
    {
        $row=DB::table('app_settings')->where('key',self::KEY)->first(['value','updated_by']);
        if (!$row) return ['version'=>0,'poll'=>15]+self::DEFAULTS;
        return json_decode($row->value,true,flags:JSON_THROW_ON_ERROR)+['owner'=>$row->updated_by];
    }

    public static function now(): CarbonImmutable
    {
        return now()->toImmutable()->setTimezone('Asia/Jakarta');
    }

    public static function elapsed(array $mode,CarbonImmutable $at): int
    {
        return (($at->hour-$mode['start']+24)%24)*60+$at->minute;
    }

    public static function active(array $mode,CarbonImmutable $at): bool
    {
        if (!$mode['version']) return true;
        $duration=(($mode['end']-$mode['start']+24)%24)*60;
        return $mode['enabled'] && $mode['mode']!=='manual' && self::elapsed($mode,$at)<$duration;
    }

    public static function automatic(): bool
    {
        return self::active(self::read(),self::now());
    }

    public static function rss(): ?int
    {
        $mode=self::read();
        return $mode['enabled']?$mode['poll']:null;
    }

    private static function lock(): void
    {
        DB::select('select pg_advisory_xact_lock(6203017)');
    }

    public static function save(array $values,int $user): void
    {
        DB::transaction(function () use ($values,$user) {
            self::lock();
            $old=self::read();
            abort_if($old['version']!==(int)$values['version'],409);
            $mode=['version'=>$old['version']+1];
            foreach (self::DEFAULTS as $field=>$default) {
                $mode[$field]=is_int($default)?(int)$values[$field]:$values[$field];
            }
            if ($mode['mode']==='semi' && $mode['priority']<$mode['minimum']) {
                throw ValidationException::withMessages(['priority'=>'Skor prioritas harus sama dengan atau lebih tinggi dari ambang.']);
            }
            if ($mode['start']===$mode['end']) {
                throw ValidationException::withMessages(['end'=>'Jam berhenti harus berbeda dari jam mulai.']);
            }
            $preferences=app(RadarPreferences::class)->load($user);
            $mode['categories']=array_values(array_diff($preferences['categories'],['pending']));
            $mode['source']=$preferences['source'];
            if (!$mode['categories'] && $mode['enabled'] && $mode['mode']!=='manual') {
                throw ValidationException::withMessages(['mode'=>'Simpan minimal satu kategori berita di Radar selain Belum dikategorikan.']);
            }
            $payload=json_encode($mode,JSON_THROW_ON_ERROR);
            DB::table('app_settings')->upsert([['key'=>self::KEY,'value'=>$payload,'updated_by'=>$user,
                'created_at'=>now(),'updated_at'=>now()]],['key'],['value','updated_by','updated_at']);
            DB::table('audit_logs')->insert(['actor_id'=>$user,'action'=>'editorial.work_mode',
                'subject_type'=>'app_settings','payload'=>$payload,'created_at'=>now(),'updated_at'=>now()]);
        });
    }

    private static function today(CarbonImmutable $at)
    {
        return DB::table('workflow_events')->where('event_type',self::EVENT)->where('payload->day',$at->toDateString());
    }

    public static function panel(): array
    {
        $mode=self::read();
        $at=self::now();
        $last=DB::table('workflow_events')->where('event_type',self::EVENT)->latest('id')->value('payload');
        $last=json_decode($last??'{}',true);
        return ['settings'=>$mode['version']?array_intersect_key($mode,self::DEFAULTS):self::DEFAULTS,
            'version'=>$mode['version'],'used'=>self::today($at)->count(),'last'=>$last['candidate']??null,
            'running'=>self::active($mode,$at),'rss'=>$mode['enabled']?$mode['poll']:null];
    }

    public static function scout(): void
    {
        DB::transaction(function () {
            self::lock();
            $at=self::now();
            $poll=self::rss();
            if (!$poll || ($at->hour*60+$at->minute)%$poll!==0) return;
            if (DB::table('discovery_runs')->where('trigger_type','scheduled')
                ->where('started_at','>=',now()->startOfMinute())->exists()) return;
            app(Discovery::class)->start();
        });
    }

    public static function drafts(): void
    {
        if (!app()->environment('local','testing') || config('social.auto_publish')!==false) return;
        DB::transaction(function () {
            self::lock();
            $mode=self::read();
            $at=self::now();
            if (!$mode['version'] || !self::active($mode,$at) || self::elapsed($mode,$at)%$mode['interval']!==0) return;
            if (AgentMonitor::held() || Pipeline::quotaWaiting() || !User::find($mode['owner'])?->can('view-system')) return;
            $today=self::today($at);
            $slot=$at->format('H:i');
            if ($today->count()>=$mode['limit'] || $today->where('payload->slot',$slot)->exists()) return;

            $ranked=app(RadarRanking::class)->page(['categories'=>$mode['categories'],'source'=>$mode['source'],
                'age'=>'24','minimum'=>$mode['minimum']],$mode);
            foreach ($ranked['articles'] as $article) {
                $topic=$article['topic_cluster_id'];
                $row=DB::table('topic_clusters')->where('status','unreviewed')->lockForUpdate()->find($topic);
                if (!$row || DB::table('workflow_events')->where('event_type','editorial.selected')->where('payload->topic_id',$topic)->exists()) continue;
                $candidate=$article['id'];
                $queue=app(EditorialQueue::class);
                $run=$queue->select($candidate,null,$article['score']);
                DB::table('workflow_events')->insert(['workflow_run_id'=>$run,'event_type'=>self::EVENT,
                    'payload'=>json_encode(['day'=>$at->toDateString(),'slot'=>$slot,'mode'=>$mode['mode'],'version'=>$mode['version'],
                        'candidate'=>$candidate,'score'=>$article['score'],'topic'=>$topic],JSON_THROW_ON_ERROR),
                    'occurred_at'=>now(),'created_at'=>now(),'updated_at'=>now()]);
                $queue->enqueue($run,null,5);
                return;
            }
        });
    }
}
