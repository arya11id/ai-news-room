<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Redis;
use Illuminate\Support\Facades\Storage;
use Throwable;

class SystemHealth
{
    public function callbacks(): void
    {
        $failed = [];
        foreach (config('social.paths') as $platform => $path) {
            if ($this->checkCallback($platform)) {
                continue;
            }
            $failed[] = $platform;
        }
        Cache::put('health:https', ['time' => now()->timestamp, 'failed' => $failed], 86400);
    }

    public function checkCallback(string $platform): bool
    {
        $path = config('social.paths')[$platform];
        try {
            $response = Http::withoutRedirecting()->connectTimeout(3)->timeout(5)
                ->get('https://oauth-dev.guardianofnight.my.id'.$path);
            if ($response->status() === 400 && $response->body() === 'Invalid callback'
                && $response->header('Cache-Control') === 'no-store'
                && ! $response->header('Location') && ! $response->header('Set-Cookie')) {
                return true;
            }
        } catch (Throwable) {
        }
        return false;
    }

    private function signal(?int $time, int $limit = 180): array
    {
        $state = ! $time ? 'unknown' : (now()->timestamp - $time > $limit ? 'late' : 'ok');

        return compact('state', 'time');
    }

    private function queues(): array
    {
        $queue = Queue::connection('redis');
        $sizes = [];
        foreach (['oauth', 'default'] as $name) {
            $sizes[$name] = [
                'pending' => $queue->pendingSize($name),
                'delayed' => $queue->delayedSize($name),
                'reserved' => $queue->reservedSize($name),
            ];
        }

        return ['state' => 'ok', 'queues' => $sizes];
    }

    private function disk(): array
    {
        $root = Storage::disk('local')->path('');
        $total = disk_total_space($root);
        $free = disk_free_space($root);
        if (! $total || $free === false) {
            throw new \RuntimeException;
        }

        return ['state' => is_writable($root) && $free / $total >= 0.1 ? 'ok' : 'problem', 'free' => $free, 'total' => $total];
    }

    private function archive(): array
    {
        $backup = app(Backups::class)->status();
        $latest = $backup['archives']->first();
        $state = match ($backup['state']) {
            'failed' => 'problem',
            'running','queued' => 'busy',
            default => ! $latest ? 'unknown' : ($backup['time'] && $latest['date'] < now()->subHours(25)->timestamp ? 'late' : 'ok'),
        };

        return ['state' => $state, 'time' => $latest['date'] ?? null, 'daily' => $backup['time']];
    }

    private function https(): array
    {
        $last = Cache::get('health:https');
        $result = $this->signal($last['time'] ?? null, 600);
        if ($result['state'] === 'ok' && $last['failed']) {
            $result['state'] = 'problem';
        }

        return $result + ['failed' => $last['failed'] ?? []];
    }

    protected function manualCycle(): array
    {
        if (! app()->environment('local') || PHP_OS_FAMILY !== 'Windows') {
            return [];
        }
        $path = storage_path('framework/newsroom-cycle.txt');
        $value = trim((string) @file_get_contents($path));

        return preg_match('/^(start|stop) (\d{10})$/', $value, $match)
            ? [$match[1], (int) $match[2]] : [];
    }

    private function checks(): array
    {
        $checks = [];
        $probes = [
            'database' => fn () => ['state' => DB::connection('pgsql')->scalar('select 1') == 1 ? 'ok' : 'problem'],
            'redis' => function () {
                $pong = Redis::connection()->ping();
                $healthy = $pong === true || strtoupper((string) $pong) === 'PONG';

                return ['state' => $healthy ? 'ok' : 'problem'];
            },
            'worker' => fn () => $this->signal(Cache::get('health:worker')),
            'scheduler' => fn () => $this->signal(strtotime(Cache::get('scheduler:last_run', '')) ?: null),
            'queue' => fn () => $this->queues(),
            'failed' => function () {
                $count = DB::table('failed_jobs')->count();

                return ['state' => $count ? 'problem' : 'ok', 'count' => $count];
            },
            'disk' => fn () => $this->disk(),
            'backup' => fn () => $this->archive(),
            'https' => fn () => $this->https(),
        ];
        foreach ($probes as $key => $probe) {
            try {
                $checks[$key] = $probe();
            } catch (Throwable) {
                $checks[$key] = ['state' => 'error'];
            }
        }
        $cycle = $this->manualCycle();
        if ($cycle) {
            [$mode, $since] = $cycle;
            foreach (['worker', 'scheduler', 'https'] as $key) {
                $check = $checks[$key];
                if ($check['state'] === 'error' || ($check['time'] ?? 0) > $since) {
                    continue;
                }
                $limit = $key === 'https' ? 600 : 180;
                $checks[$key] = ['state' => $mode === 'stop' ? 'stopped'
                    : (now()->timestamp - $since > $limit ? 'late' : 'waiting')];
            }
        }

        return $checks;
    }

    public function dashboard(): array
    {
        return [
            'time' => now()->timestamp,
            'manual' => app()->environment('local', 'testing') && PHP_OS_FAMILY === 'Windows',
            'checks' => array_intersect_key($this->checks(), array_flip(['database','redis','worker','scheduler','https','disk','backup'])),
        ];
    }

    public function report(): array
    {
        $checks = $this->checks();
        $time = now()->timestamp;
        try {
            $events = $this->history($checks, $time);
        } catch (Throwable) {
            $events = null;
        }

        return compact('checks', 'time', 'events');
    }

    private function history(array $checks, int $time): array
    {
        $store = Cache::store(app()->environment('testing') ? 'array' : 'file');

        return $store->lock('health:history-lock', 5)->block(2, function () use ($store, $checks, $time) {
            $history = $store->get('health:history', ['states' => [], 'events' => []]);
            foreach ($checks as $key => $check) {
                $state = $check['state'];
                $before = $history['states'][$key] ?? null;
                if ($state === 'busy' || $state === $before) {
                    continue;
                }
                if ($state === 'unknown' && $before === null) {
                    continue;
                }
                if ($state !== 'ok' || $before !== null) {
                    array_unshift($history['events'], compact('time', 'key', 'state'));
                }
                $history['states'][$key] = $state;
            }
            $history['events'] = array_slice($history['events'], 0, 20);
            if (! $store->forever('health:history', $history)) {
                throw new \RuntimeException;
            }

            return $history['events'];
        });
    }
}
