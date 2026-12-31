<?php

namespace App\Domain\Pipeline;

use RuntimeException;

final class RadarHermes extends HermesSimulation
{
    private array $manifest;

    private string $file;
    public readonly bool $general;

    public function __construct(object $workflow)
    {
        $key = RadarProfile::key($workflow);
        $path = base_path('../g4-runtime/jobs/'.$key.'.json');
        $this->general = is_file($path);
        $this->file = $this->general ? $path : base_path('../g4-runtime/radar.json');
        $this->manifest = json_decode(file_get_contents($this->file),true,flags:JSON_THROW_ON_ERROR);
        if ($this->manifest['run']!==$key) throw new RuntimeException('profile_mismatch');
        parent::__construct($key);
    }

    public function candidate(): int {return $this->manifest['candidate'];}

    public function verifyCopy(array $copy): void
    {
        $source = $this->manifest['source'];
        $text = implode("\n",array_merge([$copy['caption']],array_column($copy['slides'],'title'),
            array_column($copy['slides'],'body'),$copy['hashtags']));
        if (!str_contains(mb_strtolower($copy['caption']),mb_strtolower($source['publisher']??'detikNews')) ||
            !str_contains(mb_strtolower($copy['caption']),'belum diverifikasi secara independen') ||
            preg_match('~@|https?://|[a-z0-9_-]{40,}|bearer\s|password|access.token|private.key~iu',$text)) {
            throw new RuntimeException('facts_changed');
        }
        if ($this->general) {
            preg_match_all('/\d+(?:[.,:\/-]\d+)*/u',$source['title'].' '.$source['summary'].' '.$source['publisher'],$facts);
            preg_match_all('/\d+(?:[.,:\/-]\d+)*/u',$text,$actual);
            if (array_diff($actual[0],$facts[0])) throw new RuntimeException('facts_changed');
        } else {
            foreach ($this->manifest['quantities'] as $fact) {
                if (!str_contains($copy['caption'],$fact)) throw new RuntimeException('facts_changed');
                $text = str_replace($fact,'',$text);
            }
            if (preg_match('/\pN|unit terkait/iu',$text) || preg_match('/detiknews/iu',$copy['slides'][4]['body'])) {
                throw new RuntimeException('facts_changed');
            }
        }
    }

    protected function fingerprint(): string
    {
        return hash('sha256',file_get_contents(base_path($this->general?'tools/g4/radar-brain.json':'tools/g4/production.json')).
            file_get_contents(base_path($this->general?'tools/g4/radar-master.json':'tools/g4/master.json')).file_get_contents($this->file));
    }

    public function endpoint(): string
    {
        return $this->general ? 'http://localhost/jobs/'.$this->run : 'http://localhost/radar';
    }

    public function version(): string
    {
        return 'radar:'.self::MODEL.':'.$this->profile;
    }

    public function available(): bool
    {
        if (!app()->environment('local') || config('social.auto_publish')!==false ||
            !hash_equals($this->profile,$this->fingerprint())) return false;
        $r = $this->client()->timeout(3)->get($this->endpoint().'/health');
        return $r->ok() && $r->json('scope')==='editorial_review' && $r->json('profile')===$this->profile &&
            $r->json('model')===self::MODEL && $r->json('stages')===7;
    }

    protected function checkSource(array $context): bool
    {
        $item = $context['untrusted_rss'][0];
        return $item->id===$context['lead_id'] && $item->id===$this->manifest['candidate'] &&
            $item->title===$this->manifest['source']['title'] && $item->summary===$this->manifest['source']['summary'];
    }

    public function generate(string $role,string $stage,string $schema,array $context): array
    {
        $out = parent::generate($role,$stage,$schema,$context);
        if ($stage==='preflight' && isset($this->manifest['source']['reference'])) {
            RadarEvidence::compare($this->manifest['source'],$out);
        }
        if (in_array($stage,['creative','humanize'],true)) {
            $this->verifyCopy($out);
        }
        return $out;
    }
}
