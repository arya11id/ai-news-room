<?php

namespace App\Domain\Pipeline;

use RuntimeException;
use Symfony\Component\Process\Process;

final class Contract
{
    public static function local(string $action, array $data): string
    {
        $env = array_fill_keys(array_unique(array_merge(array_keys(getenv()),array_keys($_ENV))),false);
        $env['PATH'] = '/usr/local/bin:/usr/bin:/bin';
        $env['HOME'] = base_path('../g4-runtime/home');
        $env['TMPDIR'] = base_path('../g4-runtime/tmp');
        $command = in_array($action,['fixture','cover','editorial'],true)
            ? ['/usr/bin/python3','-ISB',base_path('tools/g4/sandbox.py'),$action]
            : ['/usr/local/bin/node',base_path('tools/g4/local.cjs'),$action];
        $process = new Process($command,base_path('tools/g4'),$env);
        $process->setInput(json_encode($data,JSON_THROW_ON_ERROR));
        $process->setTimeout(12);
        $process->run();
        if (! $process->isSuccessful()) {
            throw new RuntimeException('invalid_'.$action);
        }
        return $process->getOutput();
    }

    public static function validate(array $envelope, array $previous,int $count=5): void
    {
        if ($count<1 || $count>20 || self::local('validate',['expectedSlides'=>$count]+$envelope) !== 'valid') {
            throw new RuntimeException('invalid_schema');
        }
        $out = $envelope['output'];
        $ids = $envelope['evidence_ids'];
        foreach ($out['shortlist'] ?? [] as $ref) {
            if (! in_array($ref,$ids,true)) {
                throw new RuntimeException('unknown_evidence');
            }
        }
        foreach ($out['claims'] ?? [] as $claim) {
            if (! in_array($claim['evidence_id'],$ids,true)) {
                throw new RuntimeException('unknown_evidence');
            }
        }
        if (isset($out['coverage']) && ($out['coverage'] === 'unavailable') !== empty($out['source_signals'])) {
            throw new RuntimeException('trend_provenance');
        }
        if (isset($out['recommended_hook']) && ! in_array($out['recommended_hook'],array_column($out['hook_candidates'],'text'),true)) {
            throw new RuntimeException('unknown_hook');
        }
        if (isset($out['slides']) && array_column($out['slides'],'index') !== range(1,$count)) {
            throw new RuntimeException('invalid_slides');
        }
        if (isset($out['substantive_change_detected'])) {
            $original = $previous['creative'];
            if ($out['substantive_change_detected'] || $out['hashtags'] !== $original['hashtags']) {
                throw new RuntimeException('facts_changed');
            }
            $fields = static fn ($draft) => array_merge([$draft['caption']],array_column($draft['slides'],'title'),array_column($draft['slides'],'body'));
            $facts = static function ($value) {
                preg_match_all('~https?://\S+|[+-]?\d+(?:[.,:/-]\d+)*%?|"[^"]+"|“[^”]+”|\b\p{Lu}[\p{L}]+~u',$value,$matches);
                return $matches[0];
            };
            $before = $fields($original);
            foreach ($fields($out) as $i=>$value) {
                if ($facts($before[$i]) !== $facts($value)) {
                    throw new RuntimeException('facts_changed');
                }
            }
        }
    }
}
