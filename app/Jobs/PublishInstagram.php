<?php

namespace App\Jobs;

use App\Domain\Publishing\{InstagramPublisher,Delivery};
use Illuminate\Contracts\Queue\{ShouldBeUnique,ShouldQueue};
use Illuminate\Foundation\Queue\Queueable;

final class PublishInstagram implements ShouldQueue,ShouldBeUnique
{
    use Queueable;

    public int $tries=1;
    public int $timeout=75;
    public int $uniqueFor=120;

    public function __construct(public int $targetId) {}
    public function uniqueId(): string { return (string)$this->targetId; }

    public static function tick(): void
    {
        if (!app()->environment('local') || config('social.auto_publish')!==false) return;
        Delivery::cleanup();
        // A crashed worker cannot silently repeat a remote write.
        $at=now()->toIso8601String();
        $stale=InstagramPublisher::targets()->where('updated_at','<',now()->subMinutes(3)->toIso8601String());
        (clone $stale)->where('status','sending')->update(['status'=>'verify','check_after'=>$at,'updated_at'=>$at,'polls'=>0]);
        (clone $stale)->where('status','working')->update(['status'=>'uncertain','updated_at'=>$at]);
        foreach (InstagramPublisher::targets()->whereIn('status',['queued','children','carousel','verify'])
            ->where('check_after','<=',$at)->pluck('id') as $id) {
            self::dispatch($id)->onConnection('redis')->onQueue('default');
        }
    }

    public function handle(InstagramPublisher $publisher): void
    {
        $publisher->process($this->targetId);
    }
}
