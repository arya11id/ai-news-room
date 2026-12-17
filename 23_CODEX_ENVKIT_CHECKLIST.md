> **ADDENDUM V6.2 — keputusan terbaru (17 Desember 2026):** **8 role Hermes** (5 lama + Trend Research `last30days`, Instagram Strategist `instagram-agent-skill` yang diadaptasi, dan Humanizer ID sebagai agent tersendiri). Urutan pipeline mengacu pada `29_EIGHT_AGENT_CONTENT_PIPELINE.md`; instalasi skill dan keamanan `30_EXTERNAL_SKILLS_INTEGRATION.md`; skema dan uji `31_AGENT_CONTRACTS_AND_TESTS.md`. OAuth tetap G2/P2 wajib sebelum RSS/AI G3–G4; PostgreSQL+Redis sejak P1; Windows tanpa Horizon; master JPG 1080×1920 9:16; Python 3.12 adalah preferensi bersyarat dan harus lolos compatibility gate.

# OpenAI Codex — Environment Checklist & Acceptance Gates v6

## Phase 0: read-only audit, no installs

- [ ] Pastikan OS development Windows dan proyek terdaftar di EnvKit.
- [ ] Periksa FrankenPHP active; cek actual runtime PHP 8.5 dan `php -v` CLI secara terpisah.
- [ ] Periksa Composer/Node/required PHP extensions (khusus `pdo_pgsql`, `redis`).
- [ ] Periksa status PostgreSQL dan Redis pada EnvKit; **jangan menginstal service baru**.
- [ ] Baca `.env` secara privat tanpa membocorkan nilai; validasi variabel yang diperlukan.
- [ ] Rencanakan URL callback HTTPS yang diterima provider.
- [ ] Periksa hak baca/tulis disk `storage`, `bootstrap/cache`, permissions dan backup.
- [ ] Hasil audit dibuat `docs/audit/LOCAL_ENVKIT_AUDIT.md` dengan bukti versi/status **tanpa credential**.

## Phase 1: verified local foundation

- [ ] Laravel 13, React 19, Inertia, Tailwind, auth+RBAC berjalan di FrankenPHP EnvKit.
- [ ] PostgreSQL migration aman; `users`, `sessions`, oauth schema tanpa drop tabel.
- [ ] Redis queue/cache dan session database terkonfigurasi benar.
- [ ] `queue:work redis` dan scheduler berjalan dengan proses **tersendiri** (tanpa Horizon di Windows), ada observability dan worker restart.
- [ ] Upload image local private + download authorized berjalan.

## Phase 2: social OAuth-first

- [ ] Instagram: dua professional accounts independen dapat di-connect tanpa overwrite.
- [ ] Threads: dua akun di-connect independen; refresh/reauthorization diuji.
- [ ] Facebook Pages: daftar Page dari `/me/accounts` dan multi-select Page benar-benar berfungsi.
- [ ] TikTok: multi-account OAuth dan refresh token rotation; direct posting feature ditandai restricted bila audit belum approved.
- [ ] Semua provider menguji state replay, CSRF, auth user, revoked token, scoped permissions, decrypt failure.
- [ ] API tokens tidak muncul di frontend / logs / job payload.
- [ ] Auto-post OFF, cannot send live posts without explicit authorization.

## Phase 3+: RSS/AI/render/publish/analytics

- [ ] Feed parser auto-detect/auto-map + preview + secure URL fetch.
- [ ] Hermes 8 roles, 9Router, Laya dan Humanizer ID terinstal dan terverifikasi **dengan jalur OS yang benar** (tidak berasumsi Windows native kompatibel).
- [ ] Queue Redis memproses seluruh stage dan mencatat `agent_runs`/`workflow_events` di PostgreSQL.
- [ ] Renderer menghasilkan tepat 5 JPG sesuai template serta revision ID; concurrency limit 1 untuk baseline.
- [ ] Review, Fact Check, target multi-account, calendar, dan analytics sesuai 18 fitur.
- [ ] Publishing per akun idempotent; tidak ada posting tanpa perintah jelas.

## Codex guardrails

- Tidak mengubah config EnvKit, install/reinstall database, Redis, PHP atau FrankenPHP tanpa izin eksplisit.
- Hindari `migrate:fresh`, `db:wipe`, `redis FLUSHALL`, exposure secrets, `APP_KEY` rotation.
- Setiap milestone: dokumentasikan file changes, tests run/result, risiko dan rollback.
- Saat perbedaan source lama dan baseline v6 ditemukan, tulis ADR/migration plan sebelum perubahan besar.

## Checklist tambahan v6.1
- [ ] G0: fixed public HTTPS callback provider routes, TLS, URI exact match, consent tes, allowlist tunnel; debug routes tidak publik.
- [ ] G1: PostgreSQL+Redis EnvKit sejak awal; native Windows queue:work berjalan; Horizon tidak dijalankan.
- [ ] G2: 4 OAuth provider login/mocks serta multi-account, permission flags, external limitations sign-off sebelum G3.
- [ ] G4: Python Laya 3.12, Hermes chosen version compatibility documented; 5 JPG master 1080×1920, Instagram derivative 4:5.



**Catatan v6.2:** penambahan 3 agent dan skill tidak mengubah gate OAuth G2, credentials backend-only, Redis sejak P1, no Horizon pada Windows, atau kontrak renderer master 9:16. Detail pipeline pada `29_EIGHT_AGENT_CONTENT_PIPELINE.md`.
