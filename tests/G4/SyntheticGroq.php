<?php

use App\Domain\Pipeline\Pipeline;
use Symfony\Component\Process\Process;

final class SyntheticGroq
{
    private array $prior = [];
    private array $brain;
    private array $layout;

    public function __construct()
    {
        foreach (['brain'=>'brain','layout'=>'editorial'] as $key=>$file) {
            $raw = file_get_contents(base_path("tools/g4/$file.json"));
            $this->{$key} = json_decode($raw,true,flags:JSON_THROW_ON_ERROR);
            if ($this->{$key}['scope'] !== 'synthetic_only') throw new RuntimeException('scope');
            echo $key.' '.substr(hash('sha256',$raw),0,12)."\n";
        }
    }

    public function stage(string $stage,int $id): array
    {
        if (PHP_SAPI!=='cli' || !app()->environment('local') || DB::transactionLevel()<1 ||
            config('social.auto_publish')!==false || getenv('G4_SYNTHETIC_GROQ')!=='free-confirmed' ||
            (array_keys(Pipeline::STAGES)[count($this->prior)]??null)!==$stage) {
            throw new RuntimeException('synthetic_guard');
        }
        [$role,$schema] = Pipeline::STAGES[$stage];
        $spec = json_decode(file_get_contents(app_path("Contracts/AgentOutputs/$schema.json")),true,flags:JSON_THROW_ON_ERROR);
        $request = ['policy'=>$this->brain['policy'],'role'=>$role,'task'=>$this->brain[$stage],
            'schema'=>$spec['properties']['output'],'layout'=>$this->layout['slides'],'previous'=>$this->prior];
        if ($stage==='humanize') {
            // Constrain edits to one body. Keep immutable titles, hashtags and caption out of the patch.
            $request['previous'] = ['creative'=>$this->prior['creative']];
            $request['schema'] = ['type'=>'object','additionalProperties'=>false,
                'required'=>['action','index','body','reason'],'properties'=>[
                    'action'=>['enum'=>['KEEP','EDIT','REVISE']],
                    'index'=>['type'=>'integer','minimum'=>1,'maximum'=>5],
                    'body'=>['type'=>'string','maxLength'=>480],
                    'reason'=>['type'=>'string','minLength'=>1,'maxLength'=>160],
                ]];
        }
        $root = base_path('../g4-runtime');
        $dir = $root.'/tmp/g4-'.bin2hex(random_bytes(10));
        mkdir($dir,0700);
        try {
            $process = new Process(['/usr/bin/env','-i','PATH=/usr/bin:/bin','HOME='.$dir,'HERMES_HOME='.$dir,
                $root.'/hermes-env/bin/python','-I','-B',$root.'/synthetic.py'],$dir);
            $process->setInput(json_encode($request,JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE));
            $process->setTimeout(50);
            $process->run();
            echo $stage.' exit '.(int)$process->getExitCode()."\n";
            if (!$process->isSuccessful() || !preg_match('/^RESULT (.+)$/m',$process->getOutput(),$match)) {
                throw new RuntimeException('inference_failed');
            }
            $out = json_decode($match[1],true,flags:JSON_THROW_ON_ERROR);
            if ($stage==='humanize') {
                $keys = array_keys($out);
                sort($keys);
                if ($keys!==['action','body','index','reason'] || !is_int($out['index']) ||
                    $out['index']<1 || $out['index']>5 || !is_string($out['reason']) ||
                    !trim($out['reason']) || mb_strlen($out['reason'])>160 ||
                    !is_string($out['body']) || !in_array($out['action'],['KEEP','EDIT'],true) ||
                    ($out['action']==='KEEP')!==($out['body']==='')) {
                    throw new RuntimeException('review_required');
                }
                $patch = $out;
                $out = $this->prior['creative'];
                if ($patch['action']==='EDIT') {
                    $out['slides'][$patch['index']-1]['body']=$patch['body'];
                }
                $out['substantive_change_detected']=false;
                $out['diff_summary']=$patch['action']==='EDIT'?[$patch['reason']]:[];
                echo 'humanize '.$patch['action']."\n";
            }
            try {
                \App\Domain\Pipeline\Contract::validate([
                    'id'=>'synthetic-'.$stage,'correlation_id'=>(string)\Illuminate\Support\Str::uuid(),
                    'event_time'=>now()->toISOString(),'content_revision'=>1,'schema_version'=>$schema,
                    'evidence_ids'=>[1],'retry'=>0,'output'=>$out,
                ],$this->prior);
            } catch (RuntimeException $failure) {
                $reason = $failure->getMessage();
                echo in_array($reason,['facts_changed','invalid_validate','invalid_slides','trend_provenance','unknown_hook','unknown_evidence'],true) ? $reason : 'contract_failed';
                throw $failure;
            }
            if (($out['verdict']??'PASS')!=='PASS' || !empty($out['risk_flags'])) echo "editorial block\n";
            $this->prior[$stage] = $out;
            if ($stage==='news') {
                if (($out['shortlist']??null)!==[1]) throw new RuntimeException('evidence');
                $out['shortlist']=[$id];
            }
            if ($stage==='preflight') {
                foreach ($out['claims'] as &$claim) {
                    if ($claim['evidence_id']!==1) throw new RuntimeException('evidence');
                    $claim['evidence_id']=$id;
                }
                unset($claim);
            }
            return $out;
        } finally {
            Illuminate\Support\Facades\File::deleteDirectory($dir);
        }
    }
}
