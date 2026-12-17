> **ADDENDUM V6.2 — keputusan terbaru (17 Desember 2026):** **8 role Hermes** (5 lama + Trend Research `last30days`, Instagram Strategist `instagram-agent-skill` yang diadaptasi, dan Humanizer ID sebagai agent tersendiri). Urutan pipeline mengacu pada `29_EIGHT_AGENT_CONTENT_PIPELINE.md`; instalasi skill dan keamanan `30_EXTERNAL_SKILLS_INTEGRATION.md`; skema dan uji `31_AGENT_CONTRACTS_AND_TESTS.md`. OAuth tetap G2/P2 wajib sebelum RSS/AI G3–G4; PostgreSQL+Redis sejak P1; Windows tanpa Horizon; master JPG 1080×1920 9:16; Python 3.12 adalah preferensi bersyarat dan harus lolos compatibility gate.

# Install / Deployment Runbook v6 — Local Development First

**Development baseline:** Windows + EnvKit + FrankenPHP + PostgreSQL + Redis; Laravel 13/PHP 8.5, React/Inertia/Tailwind, Redis worker `queue:work` (native Windows **tanpa Horizon**); local Laravel storage. **Not Nginx, not database queue.** For detailed steps see `21_LOCAL_DEV_ENVKIT_FRANKENPHP.md`, `22_REDIS_POSTGRES_STORAGE.md`, `23_CODEX_ENVKIT_CHECKLIST.md`.

## Gate 0: audit EnvKit + HTTPS OAuth callback tetap (read-only dan tes non-destruktif)

- Identify Windows, project directory, EnvKit project settings, active FrankenPHP version and CLI PHP (they may differ).
- Confirm PostgreSQL and Redis are up and host/ports in local `.env` point to EnvKit-provided instances.
- Confirm PHP extensions, Composer, Node/Vite, valid HTTPS local URL.
- Confirm local storage folder writable, no unexpected public exposure.
- No Docker, no Nginx stack, no duplicated DB/Redis service.
- Tentukan satu domain HTTPS publik stabil untuk callback semua provider, sertifikat valid, exact redirect registration, test GET/callback mock dan tidak mengekspos dashboard EnvKit.

## Gate 1: Laravel foundation

- Install only missing project dependencies after explicit approval, **reuse existing EnvKit services**.
- Copy placeholder config from `config/.env.ai-newsroom.example` only if no `.env` exists; otherwise merge carefully.
- Use Redis for queue and cache; session database; migrations and RBAC before OAuth.
- Start **`queue:work redis` and Scheduler separately** from web server using EnvKit-managed process or safe project commands. **No Horizon on Windows native.**
- Ensure `php artisan storage:link` applies only to explicitly public disk, not private drafts.

## Gate 2: OAuth first (P2)

Configure registered developer apps and provider-specific grants, callback URLs, token lifecycle and multi-account UI per `integrations/social/*.md`. Use mocks/testers; do not assume any Meta or TikTok App Review permission is approved. Test two IG accounts, two Threads accounts, multi-Facebook Pages, multiple TikTok identities. Do not publish live content without explicit authorization.

## Gate 3: News & AI services

Build RSS auto-detect/auto-mapping and deterministic fetch tools first. Then audit platform feasibility for Hermes, 9Router, Laya and Humanizer ID: Python/Node runtimes, Windows support, network isolation. If a service is Linux-only or poorly supported on native Windows, document/test a separate authorized compatible runtime; do **not** pretend EnvKit automatically runs Hermes. Pin versions after actual verification.

## Gate 4: renderer, preview, publishing, analytics

Use dedicated renderer and Redis queues. Test Chromium/Playwright on Windows, limit concurrent renders to one. Keep draft JPG private and validated. For remote social API, provide secure HTTPS access to approved media assets as required; Windows filesystem paths are not public URLs. Publishing queue idempotent, approval pinned to content revision. Analytics sync per account and platform capabilities.

## Gate 5: production migration (separate plan)

Target Ubuntu VPS without Docker is distinct from Windows development. Verify compatibility of FrankenPHP, PHP 8.5, PostgreSQL, Redis, optional Linux Horizon, worker supervisor, scheduler and all AI services. Use separate production credentials and storage, real TLS domain, service hardening, DB/media backups, observability, privacy policy, and provider redirect URIs. Migrate only authorized assets/data, do not access Windows development storage over SMB by default.

## Prohibited shortcuts

`migrate:fresh`/`db:wipe`, Redis FLUSHALL, logging secrets, sharing APP_KEY, uncontrolled cloud tunnel, live posting without approval, changing EnvKit services by assumption.


## Installation sequencing v6.2

**Tidak instal skill AI sebelum G2 OAuth dan G3 RSS selesai.** Pada G4 audit Hermes and Python compatibility (prefer 3.12 for project, Hermes actual runtime may differ). Inspect repo source first. For `last30days`, official Hermes setup references `hermes skills install mvanhorn/last30days-skill/skills/last30days --force` but due `caution` scanner operator must explicitly approve any `--force`; check full install payload rather than copying only SKILL.md. Instagram source is Claude-specific: port selected skills to Hermes after security review and regression tests, do not assume installer works in Hermes. Humanizer ID becomes own profile. Never use Horizon on native Windows. See `30_EXTERNAL_SKILLS_INTEGRATION.md`.

