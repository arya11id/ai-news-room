> **ADDENDUM V6.2 — keputusan terbaru (17 Desember 2026):** **8 role Hermes** (5 lama + Trend Research `last30days`, Instagram Strategist `instagram-agent-skill` yang diadaptasi, dan Humanizer ID sebagai agent tersendiri). Urutan pipeline mengacu pada `29_EIGHT_AGENT_CONTENT_PIPELINE.md`; instalasi skill dan keamanan `30_EXTERNAL_SKILLS_INTEGRATION.md`; skema dan uji `31_AGENT_CONTRACTS_AND_TESTS.md`. OAuth tetap G2/P2 wajib sebelum RSS/AI G3–G4; PostgreSQL+Redis sejak P1; Windows tanpa Horizon; master JPG 1080×1920 9:16; Python 3.12 adalah preferensi bersyarat dan harus lolos compatibility gate.

# AI NEWSROOM — ENGINEERING DOCS V6.1 (AUDITED)

**Dibangun dari paket v6.0 beserta 21 screenshot UI asli.** Revisi ini memperbaiki kontradiksi release gates, Windows Horizon, Redis, Python/Hermes, master rendering, skema database, dan HTTPS OAuth.

**Urutan baca:** `13_ADR.md` → `12_ROADMAP_TRACEABILITY.md` → `24_DATABASE_MIGRATION_BLUEPRINT.md` → `25_HTTPS_OAUTH_WINDOWS.md` → `26_RENDERER_9x16.md` → `27_PYTHON_HERMES_LAYA_COMPATIBILITY.md` → `11_TEST_PLAN.md` → `28_AUDIT_PASCA_REVISI.md`.

# AI Newsroom — Engineering Documentation v6.0 (Windows EnvKit + FrankenPHP + PostgreSQL/Redis)

**Tanggal baseline:** 16 Desember 2026. **Status:** spesifikasi pengembangan, bukan bukti layanan terpasang, koneksi OAuth disetujui, atau aplikasi selesai. **Menggantikan** keputusan environment pada v5. Screenshot UI, 18 fitur, delapan role AI, dan OAuth-first tetap berlaku.

## Keputusan final yang telah dipilih

| Area | Baseline |
|---|---|
| Development OS | **Windows dengan EnvKit**, tanpa Docker untuk proyek lokal |
| Web server development | **FrankenPHP**, bukan Nginx; gunakan layanan EnvKit yang tersedia, verifikasi PHP runtime actual |
| Backend | Laravel 13, target PHP 8.5 (validasi runtime serta ekstensi) |
| Frontend | React 19, TypeScript, Inertia.js, Tailwind CSS 4 saja |
| Database | **PostgreSQL lokal yang dikonfigurasi pengguna pada EnvKit** |
| Queue/cache/lock | **Redis lokal dari EnvKit**, Laravel Redis Queue, Laravel Horizon |
| Sessions | Laravel database session (PostgreSQL) sebagai default desain |
| Assets | **Laravel Local Storage** pada disk Windows untuk development; private by default |
| OAuth | Multi-account Instagram, Threads, Facebook Pages, TikTok, fase awal P2; provider API official |
| AI | Hermes **8 role**, 9Router, Laya, Humanizer ID — instalasi/integrasi bertahap, tidak dianggap telah berjalan |
| News ingestion | RSS/Atom auto-detect + auto-mapping, Google Trends, web research |
| Coding agent | OpenAI Codex dengan repo `AGENTS.md` dan pedoman EnvKit |
| Production | **Rencana terpisah** Ubuntu VPS tanpa Docker, disarankan FrankenPHP; DB/Redis/storage production terpisah dari Windows |
| Publish | Auto-publish OFF; koneksi OAuth tidak sama dengan izin posting |

## Titik masuk Codex

1. `AGENTS.md` — aturan kerja ketat.
2. `21_LOCAL_DEV_ENVKIT_FRANKENPHP.md` — cara menggunakan service Windows yang telah disiapkan pengguna.
3. `22_REDIS_POSTGRES_STORAGE.md` — data, queue, cache, disk, backup, path file.
4. `23_CODEX_ENVKIT_CHECKLIST.md` — audit read-only, acceptance gates, smoke tests.
5. `20_OAUTH_FIRST_IMPLEMENTATION_PLAN.md` + `integrations/social/*.md` — pengembangan OAuth-first.
6. `01_PRD.md`–`19_SOCIAL_CONNECTOR_ARCHITECTURE.md` — 18 fitur dan spesifikasi sistem.
7. `08_UI_UX.md` + `16_UI_REFERENCE_CATALOG.md` + `assets/screenshots/` — referensi UI nyata.

## Aturan perubahan / konflik

- Prioritas terbaru: **Windows + EnvKit + FrankenPHP + PostgreSQL + Redis** mengungguli instruksi Nginx/PHP-FPM atau database queue di arsip terdahulu.
- **Jangan menyentuh service EnvKit yang sudah tersedia** (install/reinstall/remove/reset) sebelum audit, persetujuan, dan rencana rollback.
- Jangan memindahkan `APP_KEY`, password DB, password Redis, secret OAuth, atau token ke Markdown/Git. `.env.example` adalah template placeholder.
- `localhost`, `*.test`, atau tunnel tidak otomatis memenuhi syarat redirect URI OAuth provider. Kebutuhan HTTPS/domain diuji per platform.
- Target production **tidak boleh mengakses drive Windows secara langsung**. Asset production berada pada disk production sendiri atau via mekanisme sinkronisasi aman yang disetujui.
- Version specifics Hermes/9Router/Laya/Meta/TikTok tetap diverifikasi dengan dokumentasi terkini saat instalasi.

## Isi paket

`00_README`–`20_OAUTH_FIRST_IMPLEMENTATION_PLAN`, `21_LOCAL_DEV_ENVKIT_FRANKENPHP`, `22_REDIS_POSTGRES_STORAGE`, `23_CODEX_ENVKIT_CHECKLIST`, `AGENTS.md`, `config/.env.ai-newsroom.example`, `integrations/social/` (4 dokumen OAuth), dan screenshot di `assets/screenshots/`.

## v6.1 perubahan pengikat
Dokumen ini menggantikan v6.0. **Sumber keputusan tunggal:** `13_ADR.md` dan release gates pada `12_ROADMAP_TRACEABILITY.md`; `11_TEST_PLAN.md` sudah mengikuti G0–G6. PostgreSQL + Redis mulai P1; **Windows queue:work tanpa Horizon**; G0 HTTPS fixed callback; G2 OAuth selesai sebelum G3 RSS; Laya Python 3.12, Hermes compatibility gate; 5 JPG master 1080×1920 9:16 + derivative sesuai platform. Rincian implementasi pada `24`–`27` dan audit `28`.


## Pembaruan v6.2 (17 Desember 2026)

AI agent meningkat dari **5 ke 8 logical roles**: `trend-research` (last30days), `instagram-strategist` (skill Instagram Claude diadaptasi ke Hermes), `humanizer-id` (role dedicated). **Semua dokumen lama yang menyebut tepat 5 role adalah historis dan digantikan oleh v6.2.** Baca **`29_EIGHT_AGENT_CONTENT_PIPELINE.md`**, **`30_EXTERNAL_SKILLS_INTEGRATION.md`**, **`31_AGENT_CONTRACTS_AND_TESTS.md`**. Tidak mengubah 18 modul, OAuth G2 wajib, PostgreSQL+Redis, Windows EnvKit/FrankenPHP, atau master JPG 1080×1920.

