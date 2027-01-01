<?php

namespace App\Domain\Pipeline;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class HermesSimulation implements AgentRuntime
{
    public const MODEL = 'groq/openai/gpt-oss-120b';
    public readonly string $profile;
    public readonly string $run;
    public int $completed = 0;

    public function __construct(?string $run=null)
    {
        $this->run = $run ?? bin2hex(random_bytes(16));
        $this->profile = $this->fingerprint();
    }

    protected function fingerprint(): string
    {
        return hash('sha256',file_get_contents(base_path('tools/g4/brain.json')).
            file_get_contents(base_path('tools/g4/editorial.json')));
    }

    protected function client()
    {
        return Http::withoutRedirecting()->withOptions(['proxy'=>'','curl'=>[
            CURLOPT_UNIX_SOCKET_PATH=>base_path('../g4-runtime/probe.sock'),
        ]])->timeout(45);
    }

    public function version(): string
    {
        return 'synthetic:'.self::MODEL.':'.substr($this->profile,0,12);
    }

    public function available(): bool
    {
        if (!app()->runningInConsole() || !app()->environment('local') || config('social.auto_publish')!==false ||
            DB::transactionLevel()<1 || $this->fingerprint()!==$this->profile) return false;
        $response = $this->client()->timeout(3)->get('http://localhost/health');
        return $response->ok() && $response->json('scope')==='synthetic_only' &&
            $response->json('profile')===$this->profile && $response->json('model')===self::MODEL &&
            $response->json('stages')===count(Pipeline::STAGES);
    }

    protected function endpoint(): string
    {
        return 'http://localhost';
    }

    protected function checkSource(array $context): bool
    {
        return $context['untrusted_rss'][0]->title==='Perpustakaan dibuka' &&
            $context['untrusted_rss'][0]->summary==='12 rak buku.';
    }

    public function generate(string $role,string $stage,string $schema,array $context): array
    {
        if (!$this->available() || (array_keys(Pipeline::STAGES)[$this->completed]??null)!==$stage ||
            Pipeline::STAGES[$stage]!==[$role,$schema] || count($context['untrusted_rss'])!==1 ||
            !$this->checkSource($context)) throw new RuntimeException('simulation_guard');
        $r = $this->client()->post($this->endpoint().'/stage',[
            'run'=>$this->run,'stage'=>$stage,'profile'=>$this->profile,
        ]);
        if ($r->ok() && $r->json('error')==='groq_quota' && $r->json('stage')===$stage &&
            $r->json('profile')===$this->profile) throw new RuntimeException('groq_quota');
        if (!$r->ok() || $r->json('model')!==self::MODEL || $r->json('stage')!==$stage ||
            $r->json('profile')!==$this->profile || !is_array($out=$r->json('output'))) {
            throw new RuntimeException('gateway_failed');
        }
        if ($stage==='news') {
            if (($out['shortlist']??null)!==[1]) throw new RuntimeException('unknown_evidence');
            $out['shortlist']=[$context['lead_id']];
        }
        if ($stage==='preflight') {
            foreach ($out['claims'] as &$claim) {
                if ($claim['evidence_id']!==1) throw new RuntimeException('unknown_evidence');
                $claim['evidence_id']=$context['lead_id'];
            }
            unset($claim);
        }
        $this->completed++;
        return $out;
    }

    public function cancel(): void
    {
        if ($this->completed<7) {
            $this->client()->timeout(2)->post($this->endpoint().'/cancel',['run'=>$this->run]);
        }
    }
}
