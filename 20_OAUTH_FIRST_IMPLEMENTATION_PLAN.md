> **ADDENDUM V6.2 — keputusan terbaru (17 Desember 2026):** **8 role Hermes** (5 lama + Trend Research `last30days`, Instagram Strategist `instagram-agent-skill` yang diadaptasi, dan Humanizer ID sebagai agent tersendiri). Urutan pipeline mengacu pada `29_EIGHT_AGENT_CONTENT_PIPELINE.md`; instalasi skill dan keamanan `30_EXTERNAL_SKILLS_INTEGRATION.md`; skema dan uji `31_AGENT_CONTRACTS_AND_TESTS.md`. OAuth tetap G2/P2 wajib sebelum RSS/AI G3–G4; PostgreSQL+Redis sejak P1; Windows tanpa Horizon; master JPG 1080×1920 9:16; Python 3.12 adalah preferensi bersyarat dan harus lolos compatibility gate.

> **BASELINE V6.1 (17 Desember 2026):** Windows + EnvKit + **FrankenPHP**, Laravel 13/PHP 8.5, React 19/Inertia/Tailwind 4, PostgreSQL + Redis sejak P1; **native Windows: queue:work, tanpa Horizon** (Horizon hanya environment kompatibel Linux setelah verifikasi); **OAuth HTTPS sejak P0, OAuth koneksi G2/P2 wajib sebelum RSS G3/P3**; Hermes/Laya **prefer Python 3.12 dengan compatibility gate (Hermes terbaru mungkin mensyaratkan Python 3.14)**; master JPG **1080x1920 (9:16)**, publish variant per-platform; storage lokal Laravel PC Windows; 8 agent, 18 fitur, 4 provider OAuth. Baca `24_DATABASE_MIGRATION_BLUEPRINT.md`, `25_HTTPS_OAUTH_WINDOWS.md`, `26_RENDERER_9x16.md`, `27_PYTHON_HERMES_LAYA_COMPATIBILITY.md`, dan `28_AUDIT_PASCA_REVISI.md`.

# OAuth-First Implementation Plan — Codex (P0–P8)

**Keputusan produk 15 Desember 2026:** Koneksi media sosial **didahulukan** dalam development, tetapi publikasi otomatis tetap tahap lanjut. Tidak ada asumsi app developer sudah diregistrasi atau disetujui.

## 1. Milestone gate

| Phase | Scope | Definition of Done | External dependencies |
|---|---|---|---|
| **P0** | Audit Windows/EnvKit + fixed public HTTPS callback, backup, FrankenPHP/PHP 8.5 feasibility; inventaris akun Professional/Page; platform feasibility | audit tertulis, keamanan dan prosedur rollback | domain, akses VPS, kredensial developer di luar repo |
| **P1** | Laravel 13 + React/Inertia/Tailwind, PostgreSQL, RBAC, SocialAccount schema, OAuth service skeleton, mock provider | test auth/RBAC/migration/callback state mock, UI screenshot-based | Windows EnvKit + fixed HTTPS OAuth callback siap |
| **P2A** | **Instagram multi-account OAuth** | dua IG Professional terhubung tanpa overwrite, verify/reconnect/disconnect, token encrypted | Meta app, test accounts, valid permissions |
| **P2B** | **Threads multi-account OAuth** | dua Threads akun terhubung, grant/refresh status benar | Threads app credentials, tester/permissions |
| **P2C** | **Facebook Pages OAuth + Page picker** | satu login mengambil beberapa Page, pilih dua, simpan dua koneksi, correct Page tokens/tasks | Facebook Login use case, Page assets |
| **P2D** | **TikTok OAuth multi-account** | dua test accounts connect dengan PKCE dan token rotation; publishing capability dicatat unknown/blocked jika belum approved | TikTok developer app, app review constraints |
| **P2E** | Integrasi OAuth provider menyeluruh + callback audit + token refresh + Social Account Manager | AC-SOC-01–AC-SOC-18 lulus, tanpa token leak | Approval/permission status per provider dicatat |
| **P3** | RSS Auto-Mapping + Radar + News Intelligence discovery | fixture RSS tests, dedup, source health | Tidak menunggu App Review TikTok |
| **P4** | 9Router, Hermes 8 roles, Laya, Humanizer, Brain + pipeline 5-slide JPG | mock → real smoke test, quality gate, review | AI/API credentials disimpan aman |
| **P5** | Publishing adapter + choose per account + calendar | publish per target status, idempotency, approved revisions only | Hanya provider/scopes yg telah disetujui |
| **P6** | Analytics sync, monitoring, Learning Engine | correct per-platform metrics, missing metric=unavailable | insights permissions |
| **P7–P8** | Template Studio, Media Library, experiments, optimization | acceptance sesuai PRD | P4/P5 |

**Aturan blocking:** Kegagalan mendapatkan persetujuan produksi TikTok tidak menghentikan pembangunan RSS, AI, UI dan connector lain. Feature-gate TikTok Direct Post dan sediakan manual export/draft sesuai izin yang ada.

## 2. Order of operations: P2

1. Daftarkan semua developer apps dan akses tester secara manual; jangan memasukkan secrets ke chat, Git, atau prompt Codex.
2. Selesaikan database migrations `social_provider_apps`, `social_oauth_sessions`, `social_auth_grants`, `social_accounts`, `social_connection_events`, dan capability checks.
3. Buat provider registry, callback state (atomic one-time), PKCE where applicable, HTTPS allowlist, error normalization, token casts dan permissions.
4. Implementasikan **Instagram** provider → test two accounts + reconnect.
5. Implementasikan **Threads** provider → test different two accounts + refresh.
6. Implementasikan **Facebook Pages** provider → Page selector with server-side token storage + test 2 Pages.
7. Implementasikan **TikTok** Login Kit/OAuth → test two accounts; jangan menyalakan posting publik sampai approved.
8. Implementasikan Social Account Manager (list, status/capability, connect/reconnect/disconnect, filter), log dan health checks.
9. Jalankan automated tests (provider mock) + protected integration tests per test account; catat bukti dan risk register.
10. Setelah P2E lulus, lanjut ke RSS dan AI. App Review dapat berproses paralel sebagai dependency eksternal tanpa memaksa auto-publish.

## 3. Human acceptance (product owner)

- Klik Hubungkan → redirect provider yang sah → consent → kembali ke AI Newsroom.
- Akun IG pertama tidak hilang saat IG kedua dihubungkan.
- Akun Threads pertama tidak hilang saat yang kedua dihubungkan.
- FB Page chooser menampilkan Page yang punya akses dan dapat memilih lebih dari satu.
- TikTok tersedia untuk login sesuai approved tester/permission; UI transparan mengenai keterbatasan Direct Post.
- Halaman hanya menampilkan capability yang telah diverifikasi; admin bisa reconnect/disconnect.
- Tidak ada token/password muncul di browser, response, log, screenshot, export.

## 4. Testing dan release gates

- P0/P1: CI unit/security tests tanpa provider internet.
- P2: Integration tests nyata memakai akun uji dan developer apps; jangan jalankan test posting publik otomatis.
- Production OAuth: TLS domain, exact redirect, privacy policy, permission scope, verified grant, app review bila berlaku.
- P5 Posting: lakukan publish percobaan hanya setelah izin dan persetujuan manusia; idempotency audit & retries.
- `APP_ENV=production`, `APP_DEBUG=false`, encryption key backup, secret rotation, maintenance rollback plan dan health alerts.

## 5. Deliverable Codex per milestone

`audit.md`, migrations, policies, provider adapter + unit tests, Inertia UI, App Review checklist, OAuth QA report with redacted evidence, `docs/decisions` ADR, and rollback procedure. Tidak boleh memberi klaim DONE hanya berdasarkan UI mock atau token response tanpa verifikasi identities/scopes.


## v6 P0/P1 override

Development local Windows + EnvKit; use existing FrankenPHP/PostgreSQL/Redis supplied by user. Verify PHP web/runtime & CLI, configure Redis queue/cache and Windows queue:work before provider OAuth. No Ubuntu/Nginx bootstrap during local P0. Preserve all provider-specific P2 tasks and their external approval gates.

## v6.1 koreksi mandatory
G0 tidak lagi audit VPS: **Windows EnvKit dan stable public HTTPS OAuth callback**; G1 native Windows worker Redis `queue:work`, **tanpa Horizon**. **G2 P2A–E OAuth sign-off mendahului G3 RSS**. App Review external blocking diberi pengecualian tertulis sesuai roadmap, bukan dinyatakan pass otomatis. Lihat `12_ROADMAP_TRACEABILITY.md`.



**Catatan v6.2:** penambahan 3 agent dan skill tidak mengubah gate OAuth G2, credentials backend-only, Redis sejak P1, no Horizon pada Windows, atau kontrak renderer master 9:16. Detail pipeline pada `29_EIGHT_AGENT_CONTENT_PIPELINE.md`.
