<?php

use App\Domain\News\EditorialQueue;
use App\Jobs\PrepareEditorialCandidate;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Symfony\Component\HttpKernel\Exception\HttpException;

if (PHP_SAPI !== 'cli' || ! app()->environment('local','testing') || config('social.auto_publish') !== false) {
    exit(1);
}

$check = static function ($ok,$label) {
    if (! $ok) {
        throw new LogicException($label);
    }
    echo "$label OK\n";
};
$actor = App\Models\User::whereHas('roles',fn ($q)=>$q->where('name','Admin'))->where('is_active',true)->firstOrFail();
$topic = DB::table('news_candidates')->whereNotNull('topic_cluster_id')->groupBy('topic_cluster_id')
    ->havingRaw('count(*) > 1')->value('topic_cluster_id');
$ids = DB::table('news_candidates')->where('topic_cluster_id',$topic)->orderBy('id')->pluck('id')->all();
$q = app(EditorialQueue::class);
$attempt = fn ($id) => DB::table('workflow_events')->where('workflow_run_id',$id)->where('event_type','editorial.queued')->max('id');
$status = fn ($id) => DB::table('workflow_runs')->where('id',$id)->value('status');
$conflict = function ($fn) {
    try {
        $fn();
    } catch (HttpException $e) {
        return $e->getStatusCode() === 409;
    }
    return false;
};
DB::beginTransaction();
try {
    $id = $q->select($ids[1], $actor->id);
    $entry = $q->listing()->firstWhere('id',$id);
    $check($entry->lead_id === $ids[1] && $entry->articles === count($ids), 'Lead and related');
    $check($conflict(fn ()=>$q->select($ids[0],$actor->id)), 'Duplicate topic');
    $q->enqueue($id,$actor->id);
    $check($status($id)==='queued' && $conflict(fn ()=>$q->enqueue($id,$actor->id)), 'Double submission');
    $old = $attempt($id);
    $q->finish($id,$old,true);
    $check($status($id)==='failed', 'Failed');
    $q->enqueue($id,$actor->id);
    $q->finish($id,$old);
    $check($status($id)==='queued', 'Stale retry');
    // Exercise a real Redis round-trip in isolation while the database fixture is uncommitted.
    $redis = Queue::connection('redis');
    $channel = 'test-editorial-'.bin2hex(random_bytes(12));
    $job = new PrepareEditorialCandidate($id,$attempt($id));
    $redis->push($job->beforeCommit(), '', $channel);
    $message = $redis->pop($channel);
    $check($message && ! str_contains($message->getRawBody(),$entry->title),'Redis ID only');
    try {
        $message->fire();
    } finally {
        $message->delete();
    }
    $job->handle($q);
    $events = DB::table('workflow_events')->where('workflow_run_id',$id)->where('event_type','editorial.ready_for_g4');
    $check($status($id)==='ready_for_g4' && $events->count()===1,'Idempotent completion');
    $payload = json_decode($events->value('payload'),true);
    $check($payload['candidate_ids']===$ids && $payload['agent_role']==='news-intelligence'
        && $payload['human_review_required'] && ! $payload['auto_publish'],'Handoff');
    $q->cancel($id,$actor->id);
    $check($status($id)==='cancelled' && $conflict(fn ()=>$q->enqueue($id,$actor->id)), 'Cancel ready');
    $id = $q->select($ids[0],$actor->id);
    $q->enqueue($id,$actor->id);
    $q->cancel($id,$actor->id);
    $q->finish($id,$attempt($id));
    $check($status($id)==='cancelled' && ! $q->listing()->contains('id',$id), 'Cancellation wins');
} finally {
    DB::rollBack();
}
