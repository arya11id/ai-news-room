> **ADDENDUM V6.2 — keputusan terbaru (17 Desember 2026):** **8 role Hermes** (5 lama + Trend Research `last30days`, Instagram Strategist `instagram-agent-skill` yang diadaptasi, dan Humanizer ID sebagai agent tersendiri). Urutan pipeline mengacu pada `29_EIGHT_AGENT_CONTENT_PIPELINE.md`; instalasi skill dan keamanan `30_EXTERNAL_SKILLS_INTEGRATION.md`; skema dan uji `31_AGENT_CONTRACTS_AND_TESTS.md`. OAuth tetap G2/P2 wajib sebelum RSS/AI G3–G4; PostgreSQL+Redis sejak P1; Windows tanpa Horizon; master JPG 1080×1920 9:16; Python 3.12 adalah preferensi bersyarat dan harus lolos compatibility gate.

# Handoff to OpenAI Codex — AI Newsroom v6

You are responsible for implementing the AI Newsroom specification carefully, one vertical slice at a time.

**Read in order:** `AGENTS.md`, `00_README.md`, `21_LOCAL_DEV_ENVKIT_FRANKENPHP.md`, `22_REDIS_POSTGRES_STORAGE.md`, `23_CODEX_ENVKIT_CHECKLIST.md`, `19_SOCIAL_CONNECTOR_ARCHITECTURE.md`, `20_OAUTH_FIRST_IMPLEMENTATION_PLAN.md`, and provider docs at `integrations/social/`.

## Current baseline

Windows + EnvKit (development), **FrankenPHP** (not Nginx), Laravel 13, PHP 8.5, React 19/Inertia/TypeScript/Tailwind 4, PostgreSQL + Redis Queue/Cache/Locks + Windows `queue:work redis` (tanpa Horizon), Laravel local disk. User prepares local service connections. Production Ubuntu VPS is a separately staged goal, not assumed to exist or have installed services. 18 features, eight Hermes role agents, 9Router, Laya, Humanizer ID; prioritise OAuth first.

## Your FIRST task: READ-ONLY audit

1. Identify project path, existing code and branch; do not overwrite existing work.
2. Inspect local Windows + EnvKit services using its approved UI/MCP or safe shell; ensure FrankenPHP serves app and verify runtime PHP separately from CLI PHP.
3. Check PostgreSQL/Redis connectivity using existing local `.env`, but never print credentials. Do not install/reinstall services.
4. Inspect Laravel migrations, auth, RBAC, Redis config, Horizon and local `storage/` permissions. Do not migrate destructively.
5. Assess OAuth provider developer-app prerequisites and HTTPS callback; do not initiate live login or publishing autonomously.
6. Write `docs/audit/LOCAL_ENVKIT_AUDIT.md` with environment, gaps, dependency risks and initial milestone plan; redact secrets.

## After approval

P1 project foundation and tests → P2 Instagram/Threads/Facebook Pages/TikTok OAuth multi-account → P3 RSS auto-mapping → P4 Hermes/9Router/Laya/Humanizer + 5-agent pipeline, JPG renderer and review → P5 approved publishing → P6 analytics/learning.

For every stage show file diffs, migrations, tests, observed outcomes, security checks and rollback. Treat documentation as targets not evidence of implementation. No production posting or billable AI activity without user authorization.

## Instruksi prioritas v6.1 untuk Codex
1. Baca `13_ADR.md`, `12_ROADMAP_TRACEABILITY.md`, serta dokumen 24–28 sebelum coding. Audit EnvKit secara read-only.
2. **G0 HTTPS OAuth sebelum G1; G2 OAuth multi-account benar-benar diselesaikan sebelum memulai P3 RSS.**
3. Redis+PostgreSQL sejak P1; native Windows `php artisan queue:work redis`, **jangan jalankan Horizon**.
4. Gunakan migration reference di `reference_migrations`, **jangan menjalankan `migrate:fresh` terhadap database pengguna**; rekonsiliasi Laravel default & Spatie migrations, lalu dry-run pada database kosong terpisah.
5. Hermes 3.12 bukan asumsi; jalankan compatibility gate. Laya gunakan 3.12.
6. Renderer 5 slide 1080×1920 JPG master 9:16, derivative terpisah sesuai API destination.
7. Hasil berupa bukti test, mismatch, sign-off tiap release gate.


## Mandatory handoff delta v6.2

Replace old five-agent implementation directive by **eight logical roles** and 3 separate skill adapters. During G4 build stage machine described `29_EIGHT_AGENT_CONTENT_PIPELINE.md`; read third-party safety/install guidance in `30_EXTERNAL_SKILLS_INTEGRATION.md`; validate contracts and AG8-01..16 in `31_AGENT_CONTRACTS_AND_TESTS.md`. Humanizer ID is independent role, not internal helper. No direct social posts by agents. On Windows use Redis queue worker, **not Horizon**, despite stale older introductory text; oauth G2 remains before G3.

