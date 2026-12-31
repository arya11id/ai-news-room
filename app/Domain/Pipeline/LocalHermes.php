<?php

namespace App\Domain\Pipeline;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;

final class LocalHermes implements AgentRuntime
{
    // No external provider or fixture fallback. A separately provisioned Unix gateway
    // must attest a pinned model, approved Brain and sandboxed renderer before use.
    private function socket(): string
    {
        return base_path('../g4-runtime/approved.sock');
    }

    public function version(): string
    {
        return 'hermes-9router-local-v1';
    }

    public function available(): bool
    {
        return config('social.auto_publish') === false && @filetype($this->socket()) === 'socket'
            && DB::table('templates')->where('is_active',true)->exists()
            && DB::table('agent_definitions')->whereIn('code',array_unique(array_column(Pipeline::STAGES,0)))
                ->where('is_active',true)->count() === 6;
    }

    /** CLI smoke test only. Never forward real context or enable live dispatch. */
    public function syntheticNews(): array
    {
        if (! app()->runningInConsole() || ! app()->environment('local') || config('social.auto_publish') !== false) {
            throw new \RuntimeException('probe_disabled');
        }
        $response = Http::withoutRedirecting()->withOptions(['proxy'=>'','curl'=>[
            CURLOPT_UNIX_SOCKET_PATH=>base_path('../g4-runtime/probe.sock'),
        ]])->timeout(45)->withBody('{}','application/json')->post('http://localhost/probe/news');
        if (! $response->ok() || $response->json('shortlist') !== [1]) {
            throw new \RuntimeException('probe_failed_'.$response->status());
        }
        $output = $response->json();
        Contract::validate(['id'=>'synthetic-news','correlation_id'=>(string) \Illuminate\Support\Str::uuid(),
            'event_time'=>now()->toISOString(),'content_revision'=>0,'schema_version'=>Pipeline::STAGES['news'][1],
            'evidence_ids'=>[1],'retry'=>0,'output'=>$output],[]);
        return $output;
    }

    public function generate(string $role, string $stage, string $schema, array $context): array
    {
        if (! $this->available() || (Pipeline::STAGES[$stage] ?? null) !== [$role,$schema]) {
            throw new \RuntimeException('runtime_unavailable');
        }
        $reply = Http::withoutRedirecting()->withOptions(['proxy'=>'','curl'=>[CURLOPT_UNIX_SOCKET_PATH=>$this->socket()]])
            ->timeout(45)->post('http://localhost/invoke',[
                'role'=>$role,'stage'=>$stage,'schema'=>$schema,'context'=>$context,
                'tools'=>[],'max_cost_usd'=>0,'allow_network'=>false,
            ]);
        if (! $reply->ok() || $reply->json('cost_usd') !== 0 || ! is_array($reply->json('output'))) {
            throw new \RuntimeException('invalid_gateway_response');
        }
        return $reply->json('output');
    }
}
