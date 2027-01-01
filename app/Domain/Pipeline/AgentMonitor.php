<?php

namespace App\Domain\Pipeline;

use Illuminate\Support\Facades\DB;

final class AgentMonitor
{
    public const TASKS = [
        'radar-kategori'=>'Klasifikasi judul RSS untuk filter Radar',
        'news-intelligence'=>'Analisis kandidat berita pilihan editor',
        'trend-research'=>'Riset tren dan konteks berita',
        'fact-editorial'=>'Pemeriksaan fakta awal dan QA akhir',
        'instagram-strategist'=>'Strategi dan sudut pandang Instagram',
        'content-creative'=>'Penyusunan slide dan caption',
        'humanizer-id'=>'Penyuntingan bahasa Indonesia',
        'publishing'=>'Publikasi setelah persetujuan manusia · G5',
        'performance-learning'=>'Evaluasi performa konten · G6',
    ];
    private const ERRORS = ['ok'=>'Respons JSON', 'runtime'=>'Gangguan runtime', 'limit'=>'Penyedia terbatas', 'invalid'=>'Respons tidak valid', 'provider'=>'Permintaan ditolak penyedia'];
    private const PROVIDERS = ['groq'=>'Groq','gemini'=>'Gemini','openrouter'=>'OpenRouter Free'];

    public static function path(): string
    {
        return base_path('../g4-runtime/monitor');
    }

    public static function paused(string $code): bool
    {
        return is_file(self::path().'/pause-'.$code);
    }

    public static function held(): bool
    {
        foreach (Pipeline::STAGES as [$role]) {
            if (self::paused($role)) return true;
        }
        return false;
    }

    public function agents(): array
    {
        $agents = [];
        foreach (self::TASKS as $code=>$task) {
            $locked = in_array($code,['publishing','performance-learning'],true);
            $agents[$code] = compact('code','task','locked') + [
                'paused'=>!$locked && self::paused($code), 'calls'=>0, 'errors'=>0,
                'input'=>0,'output'=>0,'measured'=>0,'events'=>[],'runs'=>[],
            ];
        }
        for ($day=0; $day<7; $day++) {
            $file = self::path().'/'.now('UTC')->subDays($day)->toDateString().'.jsonl';
            if (!is_file($file)) continue;
            foreach (array_reverse(file($file, FILE_IGNORE_NEW_LINES) ?: []) as $line) {
                $row = json_decode($line,true,3);
                if (!is_array($row) || !array_is_list($row) || !in_array(count($row),[7,8],true)) continue;
                [$code,$time,$status,$in,$out,$ms,$count] = $row;
                if (!is_string($code) || !isset($agents[$code]) || !is_string($status) ||
                    !isset(self::ERRORS[$status]) || !is_int($time) || !is_int($ms) || !is_int($count)) continue;
                $a = &$agents[$code];
                $a['calls']++;
                if ($status!=='ok') $a['errors']++;
                $tokens = null;
                if (is_int($in) && is_int($out) && min($in,$out)>=0) {
                    $a['input'] += $in;
                    $a['output'] += $out;
                    $a['measured']++;
                    $tokens = $in+$out;
                }
                if (count($a['events'])<10) {
                    $provider=$row[7]??null;
                    $label=is_string($provider) && isset(self::PROVIDERS[$provider]) ? self::PROVIDERS[$provider].' · ' : '';
                    $a['events'][] = compact('time','ms','count','tokens') + ['result'=>$label.self::ERRORS[$status],'ok'=>$status==='ok'];
                }
                unset($a);
            }
        }
        foreach (array_unique(array_column(Pipeline::STAGES,0)) as $role) {
            $runs = DB::table('agent_runs as r')->join('agent_definitions as d','d.id','=','r.agent_definition_id')
                ->join('workflow_runs as w','w.id','=','r.workflow_run_id')
                ->where('d.code',$role)->whereIn('r.stage',array_keys(Pipeline::STAGES))
                ->orderByDesc('r.id')->limit(10)->get(['r.workflow_run_id','r.stage','r.started_at','r.status','w.status as workflow']);
            foreach ($runs as $run) {
                $agents[$role]['runs'][] = [
                    'id'=>(int)$run->workflow_run_id,'stage'=>$run->stage,
                    'time'=>\Illuminate\Support\Carbon::parse($run->started_at)->timestamp,
                    'studio'=>in_array($run->workflow,['needs_review','review_changes_requested'],true),
                    'result'=>match ($run->status) {
                        'completed'=>'Lulus', 'running'=>'Berjalan','blocked'=>'Ditahan QA',
                        'failed'=>'Gagal validasi atau runtime',default=>'Tidak diketahui',
                    },
                ];
            }
        }
        $batch = \Illuminate\Support\Facades\Cache::get('radar:last-batch');
        if (is_array($batch)) {
            $labels = [];
            foreach (\App\Domain\News\RadarCategories::LABELS as $key=>$name) {
                if (isset($batch['labels'][$key])) $labels[] = $name.' '.(int)$batch['labels'][$key];
            }
            $agents['radar-kategori']['batch'] = [
                'time'=>(int)$batch['time'],'titles'=>(int)$batch['titles'],'labels'=>$labels,
            ];
        }
        return array_values($agents);
    }
}
