<?php

namespace App\Http\Controllers;

use App\Domain\News\Discovery;
use App\Domain\News\{RadarCategories,RadarPreferences};
use Illuminate\Validation\Rule;
use App\Domain\News\EditorialQueue;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;

final class RadarController
{
    private const RUN = ['id','trigger_type','status','started_at','finished_at','sources_total',
        'sources_checked','sources_failed','candidates_found','duplicates'];

    private function filters(Request $request, bool $saving=false): array
    {
        foreach (['source','age'] as $key) {
            if ($request->input($key)==='all') $request->merge([$key=>null]);
        }
        return $request->validate([
            'q' => 'nullable|string|max:100', 'source' => 'bail|nullable|integer|min:1|exists:news_sources,id',
            'age' => 'nullable|in:24,72,168,unknown', 'page' => 'integer|min:1|max:100000',
            'multiple' => 'boolean', 'focus' => 'nullable|string|max:100',
            'view' => 'in:articles,topics', 'sort' => 'in:priority,latest,coverage',
            'category'=>['sometimes','string','prohibits:categories',Rule::in(['clean','all',...array_keys(RadarCategories::LABELS)])],
            'categories'=>[$saving?'required':'sometimes','array','list','min:1','max:'.count(RadarCategories::LABELS)],
            'categories.*'=>['required','string','distinct',Rule::in(array_keys(RadarCategories::LABELS))],
            'minimum' => 'integer|min:0|max:100',
        ]);
    }

    public function preferences(Request $request, RadarPreferences $preferences)
    {
        $filters = $this->filters($request,true);
        $preferences->save($request->user()->id,$filters['categories'],$filters);
        $filters = array_diff_key($filters,RadarPreferences::BASE);
        unset($filters['categories'],$filters['category'],$filters['page']);
        return redirect()->route('radar.index',$filters)->with('notice','Filter default Radar tersimpan untuk akun Anda.');
    }

    public function index(Request $request)
    {
        $filters = $this->filters($request);
        $defaults = app(RadarPreferences::class)->load($request->user()->id);
        $filters += array_intersect_key($defaults,RadarPreferences::BASE);
        $filters['categories'] = RadarPreferences::normalize($filters['categories'] ?? match ($filters['category']??null) {
            null => $defaults['categories'],
            'clean' => RadarPreferences::clean(),
            'all' => array_keys(RadarCategories::LABELS),
            default => [$filters['category']],
        });
        unset($filters['category']);
        $data = app(\App\Domain\News\RadarRanking::class)->page($filters) + [
            'filters' => $filters, 'defaultCategories'=>$defaults['categories'], 'defaultFilters'=>$defaults,
            'canSelect' => $request->user()->can('select-news'),
            'editorial' => app(EditorialQueue::class)->listing(),
            'sources' => DB::table('news_sources')->orderBy('name')->get(['id','name','is_enabled']),
            'run' => DB::table('discovery_runs')->latest('id')->first(self::RUN),
            'canRun' => $request->user()->can('manage-sources'),
            'rssMinutes'=>\App\Domain\News\WorkMode::rss(),
        ];

        return $request->is('api/*') ? response()->json($data) : Inertia::render('Radar', $data);
    }

    public function choose(Request $request, EditorialQueue $queue, int $id)
    {
        // Display-only snapshot of the score visible with the user's current Radar filters.
        $data = $request->validate(['score'=>'nullable|integer|min:0|max:100']);
        return response()->json(['id'=>$queue->select($id, $request->user()->id,$data['score']??null)],201);
    }

    public function enqueue(Request $request, EditorialQueue $queue, int $id)
    {
        $request->validate(['slide_count'=>'sometimes|required|integer|between:1,20']);
        $queue->enqueue($id, $request->user()->id,$request->integer('slide_count',5));
        return response()->json(['id'=>$id],202);
    }

    public function cancel(Request $request, EditorialQueue $queue, int $id)
    {
        $queue->cancel($id, $request->user()->id);
        return response()->noContent();
    }

    public function start(Discovery $discovery)
    {
        return response()->json(['id' => $discovery->start('manual')], 202);
    }

    public function status(int $id)
    {
        $run = DB::table('discovery_runs')->where('id',$id)->first(self::RUN);
        abort_unless($run, 404);
        return response()->json($run);
    }
}
