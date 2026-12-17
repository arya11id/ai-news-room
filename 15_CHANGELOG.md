> **ADDENDUM V6.2 — keputusan terbaru (17 Desember 2026):** **8 role Hermes** (5 lama + Trend Research `last30days`, Instagram Strategist `instagram-agent-skill` yang diadaptasi, dan Humanizer ID sebagai agent tersendiri). Urutan pipeline mengacu pada `29_EIGHT_AGENT_CONTENT_PIPELINE.md`; instalasi skill dan keamanan `30_EXTERNAL_SKILLS_INTEGRATION.md`; skema dan uji `31_AGENT_CONTRACTS_AND_TESTS.md`. OAuth tetap G2/P2 wajib sebelum RSS/AI G3–G4; PostgreSQL+Redis sejak P1; Windows tanpa Horizon; master JPG 1080×1920 9:16; Python 3.12 adalah preferensi bersyarat dan harus lolos compatibility gate.

> **BASELINE V6.1 (17 Desember 2026):** Windows + EnvKit + **FrankenPHP**, Laravel 13/PHP 8.5, React 19/Inertia/Tailwind 4, PostgreSQL + Redis sejak P1; **native Windows: queue:work, tanpa Horizon** (Horizon hanya environment kompatibel Linux setelah verifikasi); **OAuth HTTPS sejak P0, OAuth koneksi G2/P2 wajib sebelum RSS G3/P3**; Hermes/Laya **prefer Python 3.12 dengan compatibility gate (Hermes terbaru mungkin mensyaratkan Python 3.14)**; master JPG **1080x1920 (9:16)**, publish variant per-platform; storage lokal Laravel PC Windows; 8 agent, 18 fitur, 4 provider OAuth. Baca `24_DATABASE_MIGRATION_BLUEPRINT.md`, `25_HTTPS_OAUTH_WINDOWS.md`, `26_RENDERER_9x16.md`, `27_PYTHON_HERMES_LAYA_COMPATIBILITY.md`, dan `28_AUDIT_PASCA_REVISI.md`.

# Changelog — Engineering Docs v3 vs v2.1

## Replaced decisions

| Previous v2.1 | Current v3 |
|---|---|
| 13 agent roles / 13 role skills | **8 agent roles**, specialized skills retained; publishing agent optional |
| Laravel pulls RSS then AI merely evaluates | News Intelligence can initiate adaptive source/tool research, but parser/fetch remains deterministic tool with Laravel orchestration |
| Generic RSS source manager | **Auto-detect/auto-mapping/preview** default, advanced mapping fallback, malformed XML diagnostics, article enrichment |
| Laravel 13 PHP 8.5 React Tailwind Codex | Unchanged, explicitly confirmed |
| Hermes/9Router/Laya/Humanizer fresh bootstrap | Superseded in v6.2: eight Hermes logical roles |
| Basic review/editor | Preserved + revision consistency and source evidence/checkbox account target detail |
| 18 features | Preserved, with updated role counts and source workflow dependencies |

## Supersession

This v3 pack fully supersedes prior v2/v2.1 engineering docs and older Master v4.x where they conflict. Do **not** merge by concatenating old files, as old 13-agent deployment instructions are no longer valid. Source code and actual VPS remain unverified.


## v4.0 (9 Desember 2026) — Screenshot documentation

- Menambahkan 20 screenshot asli ke `assets/screenshots/` sebagai asset dokumentasi.
- Menautkan screenshot ke spesifikasi `08_UI_UX.md`.
- Menambahkan katalog dan panduan implementasi UI/visual acceptance.
- Mempertahankan Laravel 13, React 19/Inertia, Tailwind CSS 4, lima agent Hermes, RSS auto-mapping dan 18 fitur.
- Tidak mengubah status implementasi: spesifikasi saja; server belum diverifikasi.

## v5.0 — 15 Desember 2026

- Memprioritaskan F01 Social Account Manager OAuth multi-account pada P2 (sebelum RSS, Hermes dan carousel).
- Mengintegrasikan empat rancangan OAuth provider sebagai `integrations/social/*.md`.
- Menambahkan `19_SOCIAL_CONNECTOR_ARCHITECTURE.md` dan `20_OAUTH_FIRST_IMPLEMENTATION_PLAN.md`.
- Menyelaraskan PRD, proses bisnis, arsitektur, database, API, UI, security, deployment, test plan, roadmap, ADR, Codex handoff, dan AGENTS.md.
- Mempertahankan 18 fitur, 8 agent, React+Laravel13, RSS Auto-Mapping, 20 screenshot dan auto-publish OFF.
- Menandai risiko App Review TikTok untuk aplikasi internal dan memisahkan connection status dari publish capability.


## v6.0 — 16 Desember 2026

- Development lokal **Windows + EnvKit**.
- HTTP **FrankenPHP** menggantikan Nginx; PHP web runtime diperiksa terpisah dari CLI.
- **PostgreSQL + Redis** sejak awal; Laravel Redis Queue/Cache/Locks + Windows `queue:work` tanpa Horizon menggantikan database queue.
- Pengguna menyediakan config akses local EnvKit; tidak ada instalasi duplikat dan secrets di dokumen.
- Media memakai **Laravel Local Storage** pada disk PC Windows selama development; batasan akses production dipertegas.
- Menambahkan `21_LOCAL_DEV_ENVKIT_FRANKENPHP.md`, `22_REDIS_POSTGRES_STORAGE.md`, `23_CODEX_ENVKIT_CHECKLIST.md`, serta template `.env`.
- Mempertahankan OAuth-first, 18 features, 5 Hermes roles, 4 provider designs dan UI screenshots.

## v6.1 (17 Desember 2026) — Audit repair
- OAuth-first gates G0–G6 diselaraskan; P2 harus selesai sebelum P3 RSS.
- ADR-003 PostgreSQL/Redis sejak P1; ADR-004 Windows tanpa Horizon.
- Laya Python 3.12; Hermes Python 3.12 conditioned on version support (latest may require 3.14).
- Full migration blueprint, executable reference migration templates, table-feature map.
- Fixed public HTTPS callback setup Windows pada G0.
- Five JPG master 1080×1920 9:16 + per-platform variants (Instagram Feed 4:5).
- Post-revision static audit and risk register.


## v6.2 — 17 Desember 2026

- +3 Hermes logical roles (Trend Research, Instagram Strategist, Humanizer ID) -> **8 total**.
- Added pipeline step-by-step, upstream GitHub skill integration policy, JSON contracts, 16 tests.
- Normalized Windows no-Horizon wording in Codex handoff.
- P4 agent seeder updates while 56-table schema and 12 Laravel migration references unchanged.
- OAuth-first G2/G3, Redis P1, master render 9:16 unchanged.

