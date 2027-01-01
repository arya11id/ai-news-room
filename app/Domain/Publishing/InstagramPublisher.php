<?php

namespace App\Domain\Publishing;

use App\Models\User;
use Illuminate\Support\Facades\DB;

final class InstagramPublisher
{
    public function __construct(private InstagramEdition $edition,private InstagramGraph $graph) {}

    public static function targets()
    {
        return DB::table('publish_targets')->where('operation',InstagramEdition::OP)
            ->where('content_revision_id',InstagramEdition::REVISION);
    }

    public function confirm(User $user,int $accountId,string $digest): int
    {
        abort_unless($user->can('publish-instagram') && Delivery::ready(),403);
        return DB::transaction(function () use ($user,$accountId,$digest) {
            $snapshot=$this->edition->snapshot(true);
            [$current]=$this->edition->bind($snapshot,$accountId,true);
            abort_unless(hash_equals($current,$digest),409);
            // The pilot authorizes at most one target, even if another account is connected later.
            abort_if(self::targets()->exists(),409);
            // PostgreSQL and the Laravel worker may have different default time zones.
            $at=now()->toIso8601String();
            return DB::table('publish_targets')->insertGetId([
                'operation'=>InstagramEdition::OP,'content_revision_id'=>InstagramEdition::REVISION,
                'social_account_id'=>$accountId,'confirmed_by'=>$user->id,'confirmed_at'=>$at,
                'digest'=>$current,'status'=>'queued','check_after'=>$at,'created_at'=>$at,'updated_at'=>$at,
            ]);
        });
    }

    private function move(int $id,string $from,string $to,array $extra=[],bool $later=false): void
    {
        $changed=self::targets()->where('status',$from)->where('id',$id)->update([
            'status'=>$to,'updated_at'=>now()->toIso8601String(),'check_after'=>$later?now()->addMinute()->toIso8601String():null,
        ]+$extra);
        if (!$changed) throw new \RuntimeException('target_changed');
    }

    private function wait(object $target,string $next): void
    {
        $count=$target->polls+1;
        $this->move($target->id,'working',$count<5?$next:($next==='verify'?'uncertain':'held'),['polls'=>$count],$count<5);
    }

    public function process(int $id): void
    {
        if (!app()->environment('local','testing') || config('social.auto_publish')!==false) return;
        $target=DB::transaction(function () use ($id) {
            $row=self::targets()->whereIn('status',['queued','children','carousel','verify'])
                ->where('check_after','<=',now()->toIso8601String())->lockForUpdate()->find($id);
            if (!$row) return null;
            $this->move($id,$row->status,'working');
            return $row;
        });
        if (!$target) return;
        $sent=false;
        try {
            $actor=User::find($target->confirmed_by,['id','is_active']);
            abort_unless($actor?->can('publish-instagram'),403);
            $snapshot=$this->edition->snapshot();
            [$current,$account]=$this->edition->bind($snapshot,$target->social_account_id);
            abort_unless(hash_equals($current,$target->digest),409);
            if ($target->status==='verify') {
                // A timeout after media_publish can never trigger another POST.
                if ($this->graph->status($account,$target->container_id)==='PUBLISHED') {
                    $this->move($id,'working','published');
                } else $this->wait($target,'verify');
                return;
            }
            abort_if(now()->subMinutes(15)->gt($target->confirmed_at),409);
            if ($target->status==='queued') {
                $this->graph->preflight($account);
                $children=[];
                foreach ($snapshot['images'] as $bytes) $children[]=$this->graph->child($account,$bytes);
                $this->move($id,'working','children',['children'=>json_encode($children,JSON_THROW_ON_ERROR)],true);
                return;
            }
            if ($target->status==='children') {
                $children=json_decode($target->children,true,flags:JSON_THROW_ON_ERROR);
                abort_unless(count($children)===5,409);
                $states=array_map(fn($c)=>$this->graph->status($account,$c),$children);
                if (array_diff($states,['FINISHED','IN_PROGRESS'])) throw new \RuntimeException('child_failed');
                if (in_array('IN_PROGRESS',$states,true)) { $this->wait($target,'children'); return; }
                $container=$this->graph->carousel($account,$children,$snapshot['caption']);
                $this->move($id,'working','carousel',['container_id'=>$container,'polls'=>0],true);
                return;
            }
            $state=$this->graph->status($account,$target->container_id);
            if ($state==='IN_PROGRESS') { $this->wait($target,'carousel'); return; }
            if ($state!=='FINISHED') throw new \RuntimeException('carousel_failed');
            $this->graph->preflight($account);
            $this->move($id,'working','sending');
            $sent=true;
            $media=$this->graph->publish($account,$target->container_id);
            $this->move($id,'sending','published',['media_id'=>$media]);
        } catch (\Throwable) {
            if ($sent) $this->move($id,'sending','verify',['polls'=>0],true);
            elseif ($target->status==='verify') $this->wait($target,'verify');
            else $this->move($id,'working','held');
        }
    }
}
