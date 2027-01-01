<?php

namespace App\Domain\News;

use Illuminate\Support\Facades\DB;

final class RadarRanking
{
    public function page(array $filters,?array $automation=null): array
    {
        $topics = ($filters['view'] ?? 'topics') === 'topics';
        $terms = array_slice(TopicMatcher::words($filters['focus'] ?? ''), 0, 8);
        $group = $topics ? 'coalesce(c.topic_cluster_id,-c.id)' : 'c.id';
        $query = DB::table('news_candidates as c');
        if ($automation) {
            $query->whereNotNull('c.topic_cluster_id')->whereNotNull('c.summary')->whereRaw("btrim(c.summary) <> ''")
                ->whereExists(fn($q)=>$q->from('news_sources as src')->whereColumn('src.id','c.news_source_id')->where('src.is_enabled',true))
                ->whereExists(fn($q)=>$q->from('topic_clusters as tc')->whereColumn('tc.id','c.topic_cluster_id')->where('tc.status','unreviewed'))
                ->whereNotExists(fn($q)=>$q->from('workflow_events as e')->where('e.event_type','editorial.selected')
                    ->whereRaw("(e.payload->>'topic_id')::bigint=c.topic_cluster_id"));
        }
        if (($filters['q'] ?? '') !== '') {
            $query->where('c.title','ilike','%'.addcslashes($filters['q'], '%_\\').'%');
        }
        if ($source = $filters['source'] ?? null) {
            $query->whereExists(fn ($q) => $q->selectRaw('1')->from('news_candidate_sources as x')
                ->whereColumn('x.news_candidate_id','c.id')->where('x.news_source_id',$source));
        }
        if ($age = $filters['age'] ?? null) {
            $age === 'unknown' ? $query->whereNull('published_at') : $query->whereBetween('published_at',[now()->subHours((int) $age),now()]);
        }
        // Apply the category before grouping, scoring and pagination, including related items.
        $allowed = $filters['categories'] ?? match ($filters['category'] ?? 'clean') {
            'clean'=>RadarPreferences::clean(),
            'all'=>array_keys(RadarCategories::LABELS),
            default=>[$filters['category']],
        };
        $labels = RadarCategories::labels((clone $query)->get(['c.id','c.title']),$allowed);
        $counts = array_count_values($labels);
        $selected = array_intersect($labels,$allowed);
        if (count($selected)!==count($labels)) {
            $query->whereIntegerInRaw('c.id',array_keys($selected));
        }
        $matches = $terms ? implode(' + ', array_fill(0,count($terms),
            "case when ? = any(regexp_split_to_array(lower(c.title), '[^[:alnum:]]+')) then 1 else 0 end")) : '0';
        $summary = (clone $query)->leftJoin('news_candidate_sources as s','s.news_candidate_id','=','c.id')
            ->selectRaw("$group as gid, count(distinct c.id) as n, count(distinct s.news_source_id) as sources,
                max(c.published_at) as published, max(coalesce(c.published_at,c.created_at)) as latest,
                max($matches) as hits", $terms)->groupByRaw($group);
        if ($filters['multiple'] ?? false) {
            $summary->havingRaw('count(distinct s.news_source_id)>1');
        }
        $now = now()->timestamp;
        $ranked = [];
        foreach ($summary->cursor() as $g) {
            $hours = $g->published ? (int) floor(($now - strtotime($g->published))/3600) : null;
            $score = EditorialRank::score($hours, $g->sources, $g->n, $g->hits, count($terms));
            if ($score['score'] < ($filters['minimum'] ?? 0)) {
                continue;
            }
            $ranked[] = $score + ['group'=>$g->gid,'count'=>$g->n,'sources'=>$g->sources,
                'latest'=>$g->latest,'hits'=>$g->hits,'published'=>$g->published];
        }
        $sort = $filters['sort'] ?? 'priority';
        usort($ranked, static function ($a,$b) use ($sort,$automation) {
            if (($automation['mode']??null)==='semi') {
                return self::semiOrder($a,$b,$automation['priority']);
            }
            $order = match ($sort) {
                'latest' => 0,
                'coverage' => $b['sources'] <=> $a['sources'] ?: $b['count'] <=> $a['count'],
                default => $b['score'] <=> $a['score'],
            };
            return $order ?: $b['latest'] <=> $a['latest'] ?: $b['group'] <=> $a['group'];
        });
        $last = max(1, (int) ceil(count($ranked)/20));
        $current = min($last, (int) ($filters['page'] ?? 1));
        $slice = array_slice($ranked, ($current-1)*20, 20);
        $rows = $query->whereIn(DB::raw($group), array_column($slice,'group'))
            ->selectRaw("$group as gid, c.id, c.topic_cluster_id, c.title, c.published_at, c.created_at, c.warnings,
                left(c.summary, 420) as excerpt, ($matches) as hits", $terms)
            ->orderByDesc('hits')->orderByRaw('coalesce(c.published_at,c.created_at) desc, c.id desc')->get();
        $links = DB::table('news_candidate_sources as s')->leftJoin('news_sources as n','n.id','=','s.news_source_id')
            ->whereIn('s.news_candidate_id', $rows->pluck('id'))->selectRaw('s.news_candidate_id, coalesce(n.name,s.source_name) as name, s.article_url as url')
            ->distinct()->orderBy('name')->get()->groupBy('news_candidate_id');
        foreach ($rows as $row) {
            $row->category = RadarCategories::LABELS[$labels[$row->id]??'pending'];
            $row->updated = in_array('date_from_updated', json_decode($row->warnings,true),true);
            unset($row->warnings);
            $row->links = $links->get($row->id, []);
        }
        $members = $rows->groupBy('gid');
        $articles = [];
        foreach ($slice as $rank) {
            $list = $members->get($rank['group']);
            if ($list) {
                $articles[] = $rank + (array) $list->first() + ['related'=>$list->slice(1)->values()];
            }
        }

        return ['categoryCounts'=>$counts,'categories'=>RadarCategories::LABELS,'articles'=>$articles, 'total'=>count($ranked), 'current'=>$current, 'last'=>$last,
            'terms'=>$terms, 'articleCount'=>array_sum(array_column($ranked, 'count'))];
    }

    public static function semiOrder(array $a,array $b,int $priority): int
    {
        return ($b['score']>=$priority)<=>($a['score']>=$priority)
            ?: $b['latest']<=>$a['latest'] ?: $b['score']<=>$a['score'] ?: $b['group']<=>$a['group'];
    }
}
