# REST/API Contracts — Laravel ↔ React and AI Services

## General

Authenticated Laravel session + CSRF for Inertia same-origin; JSON internal endpoints authorize via Policies. All mutation endpoints return trace ID; supports `Idempotency-Key` for expensive/multi-attempt actions, `If-Match`/revision for optimistic lock. 422 validation, 401/403 auth, 409 conflict, 429 quota, 502/503 external connector; never return raw token/prompt secrets.

## Public dashboard & internal app routes (target)

| Method | Path | Purpose | Required permission |
|---|---|---|---|
| POST | `/api/news-sources/test` | validate URL, fetch+auto-detect+preview no save | sources.manage |
| GET | `/api/news-sources` | list status/filter | sources.view |
| POST | `/api/news-sources` | create with autodetect result or auto test | sources.manage |
| PATCH | `/api/news-sources/{id}` | enable/disable/custom mapping | sources.manage |
| POST | `/api/news-sources/{id}/retest` | refresh mapping/test sample | sources.manage |
| GET | `/api/news-sources/{id}/fetch-logs` | show parser errors | sources.view |
| POST | `/api/discovery/runs` | trigger manual discovery | discovery.run |
| GET | `/api/discovery/runs/{id}` | status and candidate counts | discovery.view |
| GET | `/api/radar` | scored/clustered topics | radar.view |
| POST | `/api/radar/{id}/create-draft` | controlled draft job | content.create |
| GET | `/api/review-queue` | needs review | review.view |
| GET | `/api/content/{id}` | content revision + slide render | review.view |
| POST | `/api/content/{id}/revisions` | save edits new revision | content.edit |
| POST | `/api/content/{id}/render` | render current revision | content.render |
| POST | `/api/content/{id}/quality-gate` | recheck evidence | review.approve |
| POST | `/api/content/{id}/approve` | approve revision, gate match | review.approve |
| PUT | `/api/content/{id}/publish-targets` | checkbox account selection | publishing.manage |
| POST | `/api/content/{id}/publish-now` | validated per-target dispatch | publishing.publish |
| POST | `/api/content/{id}/schedule` | assign UTC schedule | publishing.schedule |
| GET | `/api/calendar` | week/month per target | calendar.view |
| GET | `/api/analytics/overview` | metrics actual | analytics.view |
| POST | `/api/analytics/sync` | async sync | analytics.sync |
| GET | `/api/agents` | 5 roles/config/health | agents.view |
| PATCH | `/api/agents/{role}` | budgets, tools, model | agents.manage |
| GET | `/api/dashboard/activity` | sanitized workflow & agent logs | dashboard.view |
| GET | `/api/brain` | markdown drafts/releases | brain.view |
| POST | `/api/brain/releases` | publish immutable release | brain.publish |

## Example auto-mapping test

`POST /api/news-sources/test`

```json
{"url":"https://example.org/rss.xml","type":"rss_atom","language":"id"}
```

`200 OK` (example only):

```json
{
 "feed_format":"rss2","health":"healthy","items_seen":24,
 "detected_mapping":{"title":"item.title","url":"item.link","summary":"item.description","published_at":"item.pubDate","image_url":"item.media:content.@url"},
 "preview":[{"title":"Contoh berita","url":"https://example.org/berita","published_at":null,"image_url":null,"warnings":["publication_date_missing"]}],
 "warnings":[],"test_id":"test_001"
}
```

Response maps may differ by RSS/Atom data; nulls do not become fabricated values. Preview sanitized; no fetch result to frontend if source URL rejected by SSRF guard.

## Example agent run contract

Request Laravel→internal orchestrator:

```json
{"workflow_run_id":"wf_001","agent_role":"news-intelligence","candidate_ids":["nc_12"],"brain_release_id":"br_4","tool_allowlist":["feed.fetch","evidence.search"],"max_cost_usd":0.05,"output_schema":"news_analysis.v1"}
```

Response (validated before DB write):

```json
{"schema":"news_analysis.v1","candidate_id":"nc_12","score_total":78,"score_breakdown":{"relevance":17,"timing":18,"novelty":14,"emotion":13,"shareability":16},"rationale":"...","evidence_ids":["ev_2"],"recommended_action":"research"}
```

Scoring numeric bounds and weights policy-configurable, calculation deterministic in Laravel; examples not actual agent output.

## Boundary security

Hermes/9Router/Laya internal API contracts are adapter-specific and **must be verified against installed releases**. These endpoint paths are Laravel app API targets, not assertions about third-party endpoints.
