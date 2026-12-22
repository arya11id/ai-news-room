<?php

namespace App\Jobs;

use App\Services\Backups;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Symfony\Component\Process\Process;
use Throwable;

class CreateBackup implements ShouldQueue
{
    use Queueable;

    public int $tries = 1;

    public int $timeout = 900;

    public function __construct(public string $id, public ?int $actor) {}

    public function handle(Backups $backups): void
    {
        if (! Cache::restoreLock(Backups::LOCK, $this->id)->isOwnedByCurrentProcess()) {
            return;
        }
        $backups->mark($this->id, 'running');
        try {
            $test = app()->environment('testing');
            if (! app()->environment('local', 'testing') || ($test && config('database.connections.pgsql.database') !== 'ai_newsroom_g1_test')) {
                throw new \RuntimeException;
            }
            $process = new Process([PHP_BINARY, base_path('tools/windows/restore-drill.php'), $test ? 'test-archive' : 'archive'], base_path());
            $process->setTimeout(840);
            $process->disableOutput();
            if ($process->run() !== 0) {
                throw new \RuntimeException;
            }
        } catch (Throwable) {
            throw new \RuntimeException('Backup failed. Check storage and PostgreSQL utilities.');
        }
        $this->finish('completed');
    }

    public function failed(?Throwable $exception): void
    {
        $this->finish('failed');
    }

    private function finish(string $state): void
    {
        $lock = Cache::restoreLock(Backups::LOCK, $this->id);
        if (! $lock->isOwnedByCurrentProcess()) {
            return;
        }
        try {
            app(Backups::class)->mark($this->id, $state);
            DB::table('audit_logs')->insert([
                'actor_id' => $this->actor, 'action' => 'backup.'.$state, 'correlation_id' => $this->id,
                'payload' => '{}', 'created_at' => now(), 'updated_at' => now(),
            ]);
        } finally {
            $lock->release();
        }
    }
}
