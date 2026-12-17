> **ADDENDUM V6.2 — keputusan terbaru (17 Desember 2026):** **8 role Hermes** (5 lama + Trend Research `last30days`, Instagram Strategist `instagram-agent-skill` yang diadaptasi, dan Humanizer ID sebagai agent tersendiri). Urutan pipeline mengacu pada `29_EIGHT_AGENT_CONTENT_PIPELINE.md`; instalasi skill dan keamanan `30_EXTERNAL_SKILLS_INTEGRATION.md`; skema dan uji `31_AGENT_CONTRACTS_AND_TESTS.md`. OAuth tetap G2/P2 wajib sebelum RSS/AI G3–G4; PostgreSQL+Redis sejak P1; Windows tanpa Horizon; master JPG 1080×1920 9:16; Python 3.12 adalah preferensi bersyarat dan harus lolos compatibility gate.

> **BASELINE V6.1 (17 Desember 2026):** Windows + EnvKit + **FrankenPHP**, Laravel 13/PHP 8.5, React 19/Inertia/Tailwind 4, PostgreSQL + Redis sejak P1; **native Windows: queue:work, tanpa Horizon** (Horizon hanya environment kompatibel Linux setelah verifikasi); **OAuth HTTPS sejak P0, OAuth koneksi G2/P2 wajib sebelum RSS G3/P3**; Hermes/Laya **prefer Python 3.12 dengan compatibility gate (Hermes terbaru mungkin mensyaratkan Python 3.14)**; master JPG **1080x1920 (9:16)**, publish variant per-platform; storage lokal Laravel PC Windows; 8 agent, 18 fitur, 4 provider OAuth. Baca `24_DATABASE_MIGRATION_BLUEPRINT.md`, `25_HTTPS_OAUTH_WINDOWS.md`, `26_RENDERER_9x16.md`, `27_PYTHON_HERMES_LAYA_COMPATIBILITY.md`, dan `28_AUDIT_PASCA_REVISI.md`.

> **Update v5:** sebelum pipeline AI, implementasikan OAuth Service Layer dan data social_accounts dengan adapter 4 platform sebagai P2. Diagram lama menggambarkan alur target akhir dan bukan urutan implementasi. Lihat `19_SOCIAL_CONNECTOR_ARCHITECTURE.md`.

# Software Architecture — Laravel 13, React, Hermes (8 roles)

## Context & deployment

```mermaid
flowchart TD
 User[Editor/Admin] --> FE[React 19 + Inertia + Tailwind 4]
 FE <--> L[Laravel 13 / PHP 8.5]
 L <--> PG[(PostgreSQL)]
 L --> Q[Redis Queue + Horizon + Scheduler]
 Q --> O[WorkflowOrchestrator]
 O --> HC[HermesClient / Local API]
 HC --> H[Hermes Runtime: 8 roles + skills]
 H --> R[9Router: models/providers]
 O --> LC[LayaClient / local service]
 H --> T[Controlled Tool Adapters: feed, trends, web, evidence]
 T --> L
 Q --> RW[Renderer Worker / Chromium]
 Q --> SP[Official Social API Adapters]
 Q --> AS[Analytics Sync]
 L --> ASSET[(Private media storage)]
```

Semua layanan di VPS Ubuntu tanpa Docker; FrankenPHP serves hanya app public + OAuth callback. Hermes, 9Router, Laya, tool endpoints terikat loopback/private host, authentication/ACL. SSR Inertia opsional OFF pada MVP agar hemat service/RAM.

## Bounded contexts Laravel

`Accounts`, `Automation`, `Sources`, `Discovery`, `Decision`, `Agents`, `Brain`, `Content`, `Media`, `Rendering`, `Editorial`, `Publishing`, `Analytics`, `Observability`, `Team`. Implementasi bisa modular monolith; bukan microservices wajib.

## Titik integrasi AI

- `app/Services/AI/HermesClient.php` — HTTP transport, auth, timeouts, request envelope, errors.
- `app/Services/AI/LayaClient.php` — typed decision, fail-closed, shadow mode.
- `app/Services/AI/BrainResolver.php` — resolve active Brain/skill versions; immutable snapshot per run.
- `app/Services/AI/AgentRegistry.php` — eight role allowlist, tools, model, JSON schemas, budgets.
- `app/Services/AI/WorkflowOrchestrator.php` — dispatch stages/state transitions, reconcile jobs.
- `app/Jobs/Discovery/RunDiscovery.php`, `RunAgentStage.php`, `RenderContentRevision.php`, `PublishToAccount.php`.
- `app/Services/Feeds/FeedDiscoveryService.php` + `FeedParser.php` + `ArticleExtractor.php` — deterministic fetch/normalize guarded by SSRF protection.
- External tool adapter may be Hermes MCP registered tool or Laravel signed internal API; exact mechanism chosen after runtime API discovery. Never expose arbitrary shell/database writes to AI.

## Workflow execution

Laravel starts `workflow_run` and dispatches queue. It passes candidate IDs, evidence records and active Brain reference; Hermes gets a restricted toolset. It returns schema-versioned JSON. Laravel validates, persists source/method/version, and transitions state in DB transaction. For multi-step tools, trace each tool invocation. No controller should block waiting for a long AI process.

## Data consistency

- Content revisions immutable after approval; saving creates next revision.
- `approve` records `(content_id, revision_id, reviewer_id, gate_snapshot)`; publish target requires same revision as JPG checksum.
- Idempotency key uniqueness on discovery requests, render run, publish target attempts.
- Optimistic locking for editor saves; last-writer-wins forbidden.
- Source XML and article HTML treated as untrusted data only, not system instructions.

## Queues & worker budget

Suggested queues `feeds`, `agents`, `render`, `publish`, `analytics`, `maintenance`. MVP PostgreSQL queue with worker supervisor/systemd; concurrency: render=1 initially, agent=1–2, social posting throttled by API scopes. Measure memory of Chromium, Hermes, 9Router and Laya on actual hardware before raising limits.

## Reliability

Retries with exponential backoff for network; no blind retry on unknown publisher status. Source failure isolated per source. Task timeouts, max response sizes, provider rate limits, queue lag alerts. Circuit breaker for AI services; fallback store-only RSS. Persistent `workflow_events`, `agent_runs`, `tool_calls` with sanitized logs. Laravel model tokens and OAuth keys remain server only.

## Why not make RSS XML an LLM task?

Agent chooses research strategy and sources; fetch/parse/normalization performed by a deterministic tool. This prevents token waste and malformed XML inventing fields. Auto-map first, manual map only when needed.

## Social OAuth First — modul fondasi

- Boundary web: `React/Inertia → Laravel SocialOAuthManager → Meta/Threads/TikTok API`; secret & access tokens tidak boleh diberikan ke frontend ataupun Hermes.
- `social_auth_grants` merekam grant user serta Page access; `social_accounts` merekam setiap tujuan publishing yang dikelola mandiri.
- Callback harus dikonfigurasi HTTPS dan exact match. `state` one-time TTL di backend; PKCE untuk TikTok sesuai docs.
- Worker verifikasi/refresh, error normalization, retry locks, audit, kemampuan per-akun `can_publish`/`can_insights`.
- Jangan menggunakan publishing job pada P2; yang dibangun hanya OAuth connect, verify, disconnect dan integrasi UI. Publishing baru pada P5 setelah gates.

**Provider-specific architecture:** [19 Social Connector](19_SOCIAL_CONNECTOR_ARCHITECTURE.md).


## Runtime/deployment correction v6

```mermaid
flowchart TD
  U[Windows Browser] --> F[EnvKit FrankenPHP]
  F --> L[Laravel 13 + Inertia React]
  L --> PG[(PostgreSQL EnvKit)]
  L --> R[(Redis EnvKit: queues/cache/locks)]
  R --> H[Laravel Horizon workers]
  H --> A[Hermes via approved adapter]
  H --> JPG[Renderer / Chromium]
  L --> FS[(Laravel Local Storage: Windows PC)]
```

Horizon, scheduler, Hermes, 9Router, and Laya are processes **outside** FrankenPHP. Production Ubuntu VPS (proposed) uses its own DB, Redis and filesystem. Prior generic Ubuntu/Nginx schematic is superseded by this development diagram.

## Arsitektur operasional v6.1
Development Windows + EnvKit/FrankenPHP; Redis untuk queue/cache/lock sejak P1 dan `php artisan queue:work redis` sebagai worker, *tidak menjalankan Horizon native Windows*. OAuth public HTTPS gateway fixed-domain diperlukan sejak G0. Laya Python 3.12; Hermes dijalankan di runtime **versi Python yang didukung rilis terpilih** (3.12 hanya bila teruji); source/model tidak dicampur dengan layanan Laravel. Render master JPG 9:16 dengan Playwright Worker; derivative per platform dihasilkan setelah preflight. DB blueprint/migration ada pada `24_DATABASE_MIGRATION_BLUEPRINT.md` dan `reference_migrations`.


## Architecture supplement v6.2

`WorkflowOrchestrator` menjalankan 8 role Hermes dari `agent_definitions`; `trend-research` mengakses approved adapter `last30days`, `instagram-strategist` mengakses subset `ig-*` yang telah porting, `humanizer-id` mengakses Humanizer ID sendiri. Laravel mengatur immutable revision, source provenance, JSON schema dan state gates. Gunakan worker queue Redis native Windows tanpa Horizon. Skill pihak ketiga tidak memiliki OAuth secrets, shell bebas, akses browser cookies, maupun direct publishing. Detail `29`, `30`, `31`.

