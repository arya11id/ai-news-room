> **ADDENDUM V6.2 — keputusan terbaru (17 Desember 2026):** **8 role Hermes** (5 lama + Trend Research `last30days`, Instagram Strategist `instagram-agent-skill` yang diadaptasi, dan Humanizer ID sebagai agent tersendiri). Urutan pipeline mengacu pada `29_EIGHT_AGENT_CONTENT_PIPELINE.md`; instalasi skill dan keamanan `30_EXTERNAL_SKILLS_INTEGRATION.md`; skema dan uji `31_AGENT_CONTRACTS_AND_TESTS.md`. OAuth tetap G2/P2 wajib sebelum RSS/AI G3–G4; PostgreSQL+Redis sejak P1; Windows tanpa Horizon; master JPG 1080×1920 9:16; Python 3.12 adalah preferensi bersyarat dan harus lolos compatibility gate.

> **BASELINE V6.1 (17 Desember 2026):** Windows + EnvKit + **FrankenPHP**, Laravel 13/PHP 8.5, React 19/Inertia/Tailwind 4, PostgreSQL + Redis sejak P1; **native Windows: queue:work, tanpa Horizon** (Horizon hanya environment kompatibel Linux setelah verifikasi); **OAuth HTTPS sejak P0, OAuth koneksi G2/P2 wajib sebelum RSS G3/P3**; Hermes/Laya **prefer Python 3.12 dengan compatibility gate (Hermes terbaru mungkin mensyaratkan Python 3.14)**; master JPG **1080x1920 (9:16)**, publish variant per-platform; storage lokal Laravel PC Windows; 8 agent, 18 fitur, 4 provider OAuth. Baca `24_DATABASE_MIGRATION_BLUEPRINT.md`, `25_HTTPS_OAUTH_WINDOWS.md`, `26_RENDERER_9x16.md`, `27_PYTHON_HERMES_LAYA_COMPATIBILITY.md`, dan `28_AUDIT_PASCA_REVISI.md`.

> **Update v5:** implementasikan kontrak OAuth F01 lebih dulu pada P2. `connect` tidak pernah menerima username/password media sosial, `callback` memproses OAuth code server-side, semua response disanitasi.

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
| GET | `/api/agents` | 8 roles/config/health | agents.view |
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

## OAuth Multi-account — endpoint prioritas P2

| Method | Endpoint target | Hak | Fungsi |
|---|---|---|---|
| GET | `/api/social/providers` | social.view | provider enabled, configured, permissions/capabilities |
| GET | `/api/social/accounts` | social.view | list connections, statuses, capabilities; NO tokens |
| POST | `/api/social/{platform}/connect` | social.connect | create OAuth session, safe provider redirect |
| GET | `/integrations/{platform}/callback` | session + state | code exchange and account resolve; redirect to result UI |
| GET | `/api/social/oauth-sessions/{id}` | social.view | sanitized state/result |
| GET | `/api/social/facebook-pages/pending-selection/{id}` | social.connect | chooser for Pages returned by grant |
| POST | `/api/social/facebook-pages/selection` | social.connect | choose Page IDs, not tokens |
| POST | `/api/social/accounts/{id}/verify` | social.connect | check token, task, scopes |
| POST | `/api/social/accounts/{id}/reconnect` | social.connect | initiate new consent |
| DELETE | `/api/social/accounts/{id}` | social.disconnect | disconnect and prevent future jobs |

**Error contract:** 400 bad auth response, 401 not authenticated, 403 policy/insufficient grant, 409 duplicate in-progress OAuth, 410 expired state, 422 invalid chosen Page, 429 rate limited, 502 provider failure, 503 provider temporarily unavailable. Do not embed secrets in error details. Start callback via HTTPS and compare state in constant-time; single-use state consumption atomic.

**Example sanitized account**:

```json
{"id":"local-uuid","platform":"instagram","platform_account_id":"provider-id","username":"@news.brand","connection_status":"connected_limited","capabilities":{"publish":"unknown","insights":"unknown"},"last_verified_at":null}
```

Full state machine and OAuth path rules: `19_SOCIAL_CONNECTOR_ARCHITECTURE.md`.


## v6 service boundary

HTTP requests are handled by FrankenPHP/Laravel in local development. Background endpoints dispatch Redis jobs and return run IDs, never block waiting for Hermes or render. Do not expose EnvKit PostgreSQL/Redis credentials or internal AI endpoints to React. Ensure OAuth callback URL is configured per provider and HTTPS authority.

## API v6.1 penambahan kontrak
`GET /internal/oauth/health` (admin) menampilkan status domain/callback per provider tanpa secret; `GET /api/social/capabilities` per akun & format; callback hanya melalui registered provider routes. `POST /api/render/{revision}/render-master` membuat 5 master JPG 1080×1920. `POST /api/render/{revision}/variants` membuat derivatives berdasarkan target (IG Feed `1080x1350`). Semua endpoints yang mutasi memerlukan auth, RBAC, CSRF/idempotency, request validation. Lihat `25_HTTPS_OAUTH_WINDOWS.md`, `26_RENDERER_9x16.md`.


## AI workflow endpoints v6.2 (desain target)

Gunakan endpoint yang sudah ada untuk create workflow dan review, dan tambah internal endpoints hanya jika adapter nyata membutuhkan: `GET /api/agent-definitions` (8 roles, no secrets), `GET /api/workflows/{id}/agent-runs` (RBAC, sanitized stage traces), `POST /api/content-projects/{id}/regenerate` (new revision, idempotency), `GET /api/content-projects/{id}/humanizer-diff` (authorized editor only). Body/output memakai `trend_brief.v1`, `instagram_strategy.v1`, `humanized_draft.v1`; **belum OpenAPI final**. Jangan memberikan direct OAuth token ke React/Hermes. lihat `31_AGENT_CONTRACTS_AND_TESTS.md`.

