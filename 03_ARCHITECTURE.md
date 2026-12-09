# Software Architecture — Laravel 13, React, Hermes (5 roles)

## Context & deployment

```mermaid
flowchart TD
 User[Editor/Admin] --> FE[React 19 + Inertia + Tailwind 4]
 FE <--> L[Laravel 13 / PHP 8.5]
 L <--> PG[(PostgreSQL)]
 L --> Q[Database Queue + Scheduler]
 Q --> O[WorkflowOrchestrator]
 O --> HC[HermesClient / Local API]
 HC --> H[Hermes Runtime: 5 roles + skills]
 H --> R[9Router: models/providers]
 O --> LC[LayaClient / local service]
 H --> T[Controlled Tool Adapters: feed, trends, web, evidence]
 T --> L
 Q --> RW[Renderer Worker / Chromium]
 Q --> SP[Official Social API Adapters]
 Q --> AS[Analytics Sync]
 L --> ASSET[(Private media storage)]
```

Semua layanan di VPS Ubuntu tanpa Docker; Nginx expose hanya app public + OAuth callback. Hermes, 9Router, Laya, tool endpoints terikat loopback/private host, authentication/ACL. SSR Inertia opsional OFF pada MVP agar hemat service/RAM.

## Bounded contexts Laravel

`Accounts`, `Automation`, `Sources`, `Discovery`, `Decision`, `Agents`, `Brain`, `Content`, `Media`, `Rendering`, `Editorial`, `Publishing`, `Analytics`, `Observability`, `Team`. Implementasi bisa modular monolith; bukan microservices wajib.

## Titik integrasi AI

- `app/Services/AI/HermesClient.php` — HTTP transport, auth, timeouts, request envelope, errors.
- `app/Services/AI/LayaClient.php` — typed decision, fail-closed, shadow mode.
- `app/Services/AI/BrainResolver.php` — resolve active Brain/skill versions; immutable snapshot per run.
- `app/Services/AI/AgentRegistry.php` — five role allowlist, tools, model, JSON schemas, budgets.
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
