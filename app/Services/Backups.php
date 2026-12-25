<?php

namespace App\Services;

use App\Jobs\CreateBackup;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class Backups
{
    public const STATE = 'backup:current';

    public const LOCK = 'backup:exclusive';

    public const TTL = 1800;

    private function time(): ?string
    {
        return json_decode(DB::table('app_settings')->where('key', 'backup.daily')->value('value') ?? 'null', true);
    }

    public function schedule(?string $time, int $actor): void
    {
        DB::table('app_settings')->upsert([[
            'key' => 'backup.daily', 'value' => json_encode($time), 'updated_by' => $actor,
            'created_at' => now(), 'updated_at' => now(),
        ]], ['key'], ['value', 'updated_by', 'updated_at']);
        ActivityLog::record($time ? 'backup.scheduled' : 'backup.disabled', $actor);
    }

    public function daily(): void
    {
        $now = now('Asia/Jakarta');
        if ($this->time() === $now->format('H:i') && Cache::add('backup:day:'.$now->toDateString(), true, 86400)) {
            $this->start(null);
        }
    }

    public function start(?int $actor): bool
    {
        $id = (string) Str::uuid();
        $lock = Cache::lock(self::LOCK, self::TTL, $id);
        if (! $lock->get()) {
            return false;
        }
        $job = new CreateBackup($id, $actor);
        try {
            $this->mark($id, 'queued');
            Queue::connection('redis')->pushOn('default', $job);
        } catch (\Throwable $error) {
            $job->failed($error);
            throw $error;
        }

        return true;
    }

    public function mark(string $id, string $state): void
    {
        Cache::put(self::STATE, ['id' => $id, 'state' => $state], 86400);
    }

    public function status(): array
    {
        $current = Cache::get(self::STATE);
        $state = $current['state'] ?? 'idle';
        if (in_array($state, ['queued', 'running'], true) && ! Cache::restoreLock(self::LOCK, $current['id'])->isOwnedByCurrentProcess()) {
            $state = 'failed';
        }
        $disk = Storage::disk('local');
        $archives = collect($disk->files('backups'))->filter(fn ($file) => preg_match('~^backups/newsroom-\d{8}-\d{6}-[a-f0-9]{20}\.zip$~D', $file))->sortDesc()->take(3)->values()->map(fn ($file) => [
            'date' => $disk->lastModified($file), 'bytes' => $disk->size($file),
        ]);

        return ['state' => $state, 'time' => $this->time(), 'archives' => $archives];
    }
}
