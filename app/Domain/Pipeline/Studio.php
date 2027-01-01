<?php

namespace App\Domain\Pipeline;

use Illuminate\Support\Facades\{DB,Http,Validator};
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

final class Studio
{
    private RadarHermes $runtime;

    public function __construct(object $workflow)
    {
        $this->runtime = new RadarHermes($workflow);
    }

    private function validateOutput(string $schema,array $output): void
    {
        Contract::validate(['schema_version'=>$schema,'id'=>'studio','correlation_id'=>(string)Str::uuid(),
            'event_time'=>now()->toISOString(),'content_revision'=>1,'evidence_ids'=>[$this->runtime->candidate()],
            'retry'=>0,'output'=>$output],[],$this->runtime->slideCount());
    }

    private function call(string $stage,array $copy=[]): array
    {
        $runtime = $this->runtime;
        if (!$runtime->available()) {
            throw ValidationException::withMessages(['studio'=>'Sumber atau profil AI berubah. Periksa kembali.']);
        }
        $response = Http::withoutRedirecting()->withOptions(['proxy'=>'','curl'=>[
            CURLOPT_UNIX_SOCKET_PATH=>base_path('../g4-runtime/probe.sock'),
        ]])->timeout(45)->post($runtime->endpoint().'/studio',[
            'profile'=>$runtime->profile,'stage'=>$stage,'copy'=>$copy,
        ]);
        if ($response->ok() && $response->json('stage')===$stage && $response->json('profile')===$runtime->profile
            && $response->json('error')==='groq_quota') {
            if (app()->runningInConsole()) throw new \RuntimeException('groq_quota');
            throw ValidationException::withMessages(['studio'=>'Penyedia AI gratis sedang terbatas. Coba lagi beberapa menit lagi.']);
        }
        if ($response->ok() && $response->json('stage')===$stage && $response->json('profile')===$runtime->profile
            && $response->json('error')==='incomplete') {
            throw ValidationException::withMessages(['studio'=>'Jawaban AI tidak lengkap. Revisi tersimpan tetap utuh. Coba lagi.']);
        }
        if (!$response->ok() || $response->json('stage')!==$stage ||
            $response->json('profile')!==$runtime->profile || !in_array($response->json('model'),RadarHermes::MODELS,true) ||
            !is_array($output=$response->json('output'))) {
            if (app()->runningInConsole() && in_array($response->status(),[429,502,503,504],true)) {
                throw new \RuntimeException('studio_unavailable');
            }
            throw ValidationException::withMessages(['studio'=>'Hermes tidak memberikan hasil yang valid. Coba lagi nanti.']);
        }
        $this->validateOutput(Pipeline::STAGES[$stage][1],$output);
        return $output;
    }

    public function suggest(): array
    {
        return $this->call('creative');
    }

    public function check(array $copy): void
    {
        Validator::make($copy,[
            'slides'=>'required|array|list|min:1|max:20','slides.*'=>'array:index,title,body',
            'slides.*.index'=>'required|integer','slides.*.title'=>'required|string|max:70',
            'slides.*.body'=>'required|string|max:220','caption'=>'required|string|max:1200',
            'hashtags'=>'present|array|list|max:10','hashtags.*'=>['string','max:60','regex:/^#[\pL\pN_]+$/u'],
        ])->validate();
        // The five-slide contract applies to generated drafts. Studio validates the edited list separately.
        if (array_column($copy['slides'],'index')!==range(1,count($copy['slides']))) {
            throw ValidationException::withMessages(['slides'=>'Urutan slide tidak valid.']);
        }
        try {
            $this->runtime->verifyCopy($copy);
        } catch (\RuntimeException) {
            throw ValidationException::withMessages(['studio'=>'Periksa angka, atribusi, informasi sensitif dan catatan “Belum diverifikasi secara independen” di caption.']);
        }
        $qa=$this->call('final_qa',$copy);
        if ($qa['verdict']!=='PASS' || $qa['risk_flags']!==[]) {
            throw ValidationException::withMessages(['studio'=>'QA meminta revisi. Periksa fakta dan atribusi terhadap sumber.']);
        }
    }
}
