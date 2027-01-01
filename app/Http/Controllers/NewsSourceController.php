<?php

namespace App\Http\Controllers;

use App\Domain\News\FeedFetcher;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Inertia\Inertia;

final class NewsSourceController
{
    public function __construct(private FeedFetcher $feeds) {}

    public function index(Request $request)
    {
        $sources = DB::table('news_sources')->orderBy('name')->get([
            'id','name','feed_url','language','feed_format','is_enabled','health_status','last_checked_at',
        ]);

        return $request->is('api/*') ? response()->json($sources) : Inertia::render('NewsSources', [
            'sources'=>$sources,'rssMinutes'=>\App\Domain\News\WorkMode::rss(),
        ]);
    }

    public function test(Request $request)
    {
        $url = $request->validate(['url' => 'required|string|max:2048'])['url'];
        $result = $this->feeds->test($url);
        if ($result['preview']) {
            $ticket = (string) Str::uuid();
            $metadata = $result;
            unset($metadata['preview']);
            Cache::put('rss:test:'.$request->user()->id.':'.$ticket,
                [$this->feeds->normalize($url), $metadata], 600);
            $result['test_id'] = $ticket;
        }

        return response()->json($result, $result['preview'] ? 200 : 422);
    }

    public function save(Request $request, ?int $id = null)
    {
        $fields = $request->validate([
            'name' => 'required|string|max:191', 'language' => ['required','regex:/^[a-z]{2,3}(-[A-Z]{2})?$/D'],
            'is_enabled' => 'required|boolean', 'test_id' => 'nullable|uuid', 'url' => 'required|string|max:2048',
        ]);
        $key = 'rss:test:'.$request->user()->id.':'.($fields['test_id'] ?? '');
        try {
            $saved = DB::transaction(function () use ($request, $fields, $key, $id) {
                $old = $id ? DB::table('news_sources')->lockForUpdate()->find($id) : null;
                abort_if($id && ! $old, 404);
                $values = ['name' => $fields['name'], 'language' => $fields['language'],
                    'is_enabled' => $fields['is_enabled'], 'updated_at' => now()];
                $result = null;
                if (! $old || $old->feed_url !== $fields['url'] || ! empty($fields['test_id'])) {
                    [$url, $result] = Cache::get($key, [null, null]);
                    try {
                        $normalized = $this->feeds->normalize($fields['url']);
                    } catch (\Throwable) {
                        abort(422, 'URL tidak valid.');
                    }
                    abort_unless($result && $url === $normalized, 422, 'Uji URL kembali.');
                    $values += ['etag' => null, 'last_modified_header' => null, 'feed_url' => $url, 'feed_url_hash' => hash('sha256', $url)] + $this->mapping($result);
                }
                if ($old) {
                    DB::table('news_sources')->where('id', $id)->update($values);
                } else {
                    $id = DB::table('news_sources')->insertGetId($values + ['created_at' => now()]);
                }
                if ($result) {
                    $this->log($id, $result);
                }
                $this->audit($request, $id, $old ? 'updated' : 'created');
                return $id;
            });
        } catch (UniqueConstraintViolationException) {
            return response()->json(['message' => 'URL sudah tersimpan.'], 409);
        }
        if (! empty($fields['test_id'])) {
            Cache::forget($key);
        }
        return response()->json(['id' => $saved]);
    }

    public function retest(Request $request, int $id)
    {
        $source = DB::table('news_sources')->find($id);
        abort_unless($source, 404);
        $result = $this->feeds->test($source->feed_url);
        DB::transaction(function () use ($source, $result, $id, $request) {
            $row = DB::table('news_sources')->lockForUpdate()->find($id);
            abort_unless($row && $row->feed_url_hash === $source->feed_url_hash, 409);
            DB::table('news_sources')->where('id', $id)->update($this->mapping($result) + ['updated_at' => now()]);
            $this->log($id, $result);
            $this->audit($request, $id, $result['preview'] ? 'retested' : 'failed');
        });
        return response()->json($result);
    }

    public function logs(int $id)
    {
        return response()->json(DB::table('source_fetch_logs')->where('news_source_id', $id)
            ->latest('id')->limit(10)->get(['checked_at','http_status','fetched_count','error_code','latency_ms']));
    }

    public function destroy(Request $request, int $id)
    {
        DB::transaction(function () use ($id, $request) {
            abort_unless(DB::table('news_sources')->where('id', $id)->delete(), 404);
            $this->audit($request, $id, 'deleted');
        });
        return response()->json(['deleted' => true]);
    }

    private function mapping(array $result): array
    {
        $values = ['health_status' => $result['health'], 'last_checked_at' => now()];
        if (! empty($result['feed_format']) && ! empty($result['detected_mapping'])) {
            $mapping = json_encode($result['detected_mapping'], JSON_THROW_ON_ERROR);
            $values += ['feed_format' => $result['feed_format'], 'detected_mapping' => $mapping,
                'parser_fingerprint' => hash('sha256', 'v1:'.$result['feed_format'].$mapping)];
        }
        return $values;
    }

    private function log(int $id, array $result): void
    {
        DB::table('source_fetch_logs')->insert([
            'news_source_id' => $id, 'http_status' => $result['http_status'],
            'fetched_count' => $result['items_seen'] ?? 0, 'accepted_count' => 0,
            'error_code' => $result['warnings'][0] ?? null, 'latency_ms' => $result['latency_ms'],
            'checked_at' => now(), 'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    private function audit(Request $request, int $id, string $event): void
    {
        DB::table('audit_logs')->insert(['actor_id' => $request->user()->id, 'subject_id' => $id,
            'action' => 'rss.'.$event, 'subject_type' => 'news_source', 'created_at' => now(), 'payload' => '{}']);
    }
}
