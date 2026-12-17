> **ADDENDUM V6.2 — keputusan terbaru (17 Desember 2026):** **8 role Hermes** (5 lama + Trend Research `last30days`, Instagram Strategist `instagram-agent-skill` yang diadaptasi, dan Humanizer ID sebagai agent tersendiri). Urutan pipeline mengacu pada `29_EIGHT_AGENT_CONTENT_PIPELINE.md`; instalasi skill dan keamanan `30_EXTERNAL_SKILLS_INTEGRATION.md`; skema dan uji `31_AGENT_CONTRACTS_AND_TESTS.md`. OAuth tetap G2/P2 wajib sebelum RSS/AI G3–G4; PostgreSQL+Redis sejak P1; Windows tanpa Horizon; master JPG 1080×1920 9:16; Python 3.12 adalah preferensi bersyarat dan harus lolos compatibility gate.

> **BASELINE V6.1 (17 Desember 2026):** Windows + EnvKit + **FrankenPHP**, Laravel 13/PHP 8.5, React 19/Inertia/Tailwind 4, PostgreSQL + Redis sejak P1; **native Windows: queue:work, tanpa Horizon** (Horizon hanya environment kompatibel Linux setelah verifikasi); **OAuth HTTPS sejak P0, OAuth koneksi G2/P2 wajib sebelum RSS G3/P3**; Hermes/Laya **prefer Python 3.12 dengan compatibility gate (Hermes terbaru mungkin mensyaratkan Python 3.14)**; master JPG **1080x1920 (9:16)**, publish variant per-platform; storage lokal Laravel PC Windows; 8 agent, 18 fitur, 4 provider OAuth. Baca `24_DATABASE_MIGRATION_BLUEPRINT.md`, `25_HTTPS_OAUTH_WINDOWS.md`, `26_RENDERER_9x16.md`, `27_PYTHON_HERMES_LAYA_COMPATIBILITY.md`, dan `28_AUDIT_PASCA_REVISI.md`.

# Product Requirements Document (PRD) — AI Newsroom

## 1. Produk

Sistem satu organisasi untuk menemukan berita dari RSS/Atom, Trends, dan riset web; memprioritaskan dengan Laya + Hermes; verifikasi fakta; membuat carousel berita otomatis **5 slide JPG**; review/redaksi; posting terarah ke akun Instagram, Threads, Facebook Pages, TikTok; menyimpan analytics dan insight pembelajaran. Semua keputusan produksi dicatat sebagai audit trail.

## 2. Persona dan akses

- **Admin:** administrasi, Brain publish, agent settings, media, approval, posting, audit.
- **Social Media:** review, edit, approve, pilih akun, jadwal/publikasi sesuai permission, edit bagian Brain yang didelegasikan.
- **KOL Specialist:** hak terbatas / modul KOL masa depan, dashboard sesuai izin.
- **Viewer:** baca tanpa mutasi.
- Role dan permission dipaksakan di Laravel Policies, bukan hanya menu React.

## 3. Register 18 fitur

| ID | Fitur | Kriteria penerimaan ringkas |
|---|---|---|
| F01 | Social Account Manager | OAuth resmi, multi akun IG/Threads/FB Pages/TikTok, status dan reconnect, encrypted credential, izin per akun; kesalahan platform tidak membatalkan akun lain |
| F02 | AI Automation Settings | manual/semi/full, autopilot toggle, jadwal 07–22 WIB default, interval RSS 30 menit, threshold 70/85 contoh, maksimum draft/hari; auto-draft terpisah dari auto-publish |
| F03 | Brand Identity | nama/handle/logo/warna/font/template, snapshot brand per revision untuk reproduksi JPG |
| F04 | Tim & Akses | invite, status aktif/nonaktif, role, reset aman, audit perubahan, revoke session |
| F05 | Sumber Topik | add RSS/Atom atau Trends, **auto-map field, preview artikel, test fetch, health, advanced mapping**, aktif/nonaktif |
| F06 | AI Brain Studio | Markdown versioning, draft/publish/rollback, agent-specific access, snapshot pada setiap run |
| F07 | Antrian Review & Content Editor | auto JPG, 5 slide editable, cover dari sumber/upload, hook, isi 2–4, CTA 5, caption/hashtag, checklist fakta, source evidence, save/render ulang, checkbox akun tujuan, approval |
| F08 | Ruang Redaksi | KPI, **8 role agent** + worker non-AI, error/log, detail run dan tombol discovery manual |
| F09 | Kalender Konten | view minggu/bulan, filter akun/platform/status, entry per destination, reschedule, external URL & history |
| F10 | Social Analytics | per akun/platform, periode, views/reach/engagement (jika tersedia), sync time, per-post stats, unavailable != zero |
| F11 | Radar Berita | cluster topik, skor & reasoning, evidence, risiko, buat draft manual, filter relevansi dan freshness |
| F12 | Template Studio | edit layer teks/gambar/shape, safe area, preview, versioned templates, render parity |
| F13 | Media Library | ingest/unggah, lisensi/sumber foto, fokus crop, asset version, safe-fetch, reuse |
| F14 | Editorial Quality Gate | claim evidence, pemeriksaan sumber, gambar/izin, policy risiko; high risk block auto publish |
| F15 | Agent Control Center | **8 agent** enable/disable, model via 9Router, skill, Brain, tool permission, token budget, timeout, retry, test |
| F16 | AI Content Assistant | rewrite sebagian slide/hook/caption, diff, human approve, re-QA pada perubahan substantif |
| F17 | Content Experiment & Learning | evaluasi prediksi vs real performance, experiment variant, audit rekomendasi, no auto policy mutation |
| F18 | System Health & Cost | queue lag, failed jobs, API credential health, render failures, disk/RAM alert, usage tokens/cost |

## 4. Lima AI Agent final

A1 News Intelligence (Scout/Trend/Evaluator), A2 Fact Check & Editorial (Fact Checker/Creative QA), A3 Content Creative (Strategist/Hook/Carousel/Visual), A4 Publishing (publishing strategy only), A5 Performance & Learning (Performance/Audience/Experiment). **A4 opsional pada MVP**; Laravel publish job tetap berjalan jika A4 disabled. Skill spesialis banyak boleh, role aktif hanya lima.

## 5. Acceptance nonfungsional

- Tidak ada autopublish saat instalasi/awal produksi; default OFF.
- Semua output agent divalidasi JSON Schema dan sumber evidence; jika LLM atau Laya gagal, fail-safe review/manual.
- URL sumber maupun gambar diperlakukan sebagai input tidak dipercaya; SSRF, XSS dan prompt injection diproteksi.
- Satu konten bisa punya beberapa tujuan akun dengan hasil sukses/gagal independen; idempotent retries.
- Publishing hanya boleh memakai render **revision yang sama** dengan revision approved.
- Sumber RSS non-standar tidak menggagalkan seluruh batch; log per source dan preview.
- Raw RSS, HTML dan berita hasil ekstraksi tidak boleh menjadi instruksi sistem Hermes.
- Semua posting foto/video mengikuti permission dan batas format API yang benar-benar tersedia.

## 6. MVP vertical slice

`RSS URL → test fetch → auto-map/preview → discovery queue → News Intelligence → evidence check → Content Creative → QA → render JPG5 → Antrian Review (no live publish)`. Sesudah lulus: multi-account publish, kalender, analytics, learning.

## 7. Yang belum diverifikasi

Versi OS, ketersediaan PHP 8.5, release CLI/API Hermes/9Router/Laya/Humanizer yang aktual, scopes OAuth, dukungan carousel TikTok, kuota, storage/CPU VPS, dan konten awal brand. Detail tersebut diuji pada P0 dan P1 tanpa mengubah tujuan produk.


## 8. Lampiran referensi UI

Dokumen ini memiliki 20 screenshot asli pengguna yang ditautkan dan dijelaskan pada [`08_UI_UX.md`](08_UI_UX.md), dengan mapping menyeluruh pada [`16_UI_REFERENCE_CATALOG.md`](16_UI_REFERENCE_CATALOG.md) dan kriteria implementasi pada [`17_UI_IMPLEMENTATION_GUIDE.md`](17_UI_IMPLEMENTATION_GUIDE.md). Screenshot adalah acuan desain, sedangkan kebutuhan yang sudah diperbarui (5 AI Agent, RSS auto-mapping, checkbox target posting) tetap menjadi persyaratan.

## Perubahan v5 — F01 OAuth-first (Wajib fase awal)

Sebelum membangun News Scout dan carousel AI, implementasikan koneksi akun multi-platform dengan OAuth resmi. Alur tidak boleh menuntut password platform; tiap akun menyimpan grant/token/capabilities independen. **Instagram + Threads + TikTok** mendukung banyak akun platform yang sama. **Facebook Pages** memungkinkan multi-select setelah satu login dan menyimpan setiap Page sebagai akun terpisah.

**Prioritas baru:** P0 audit/developer apps → P1 Laravel/DB/auth → P2 OAuth semua provider → P3 RSS → P4 AI + JPG → P5 posting terverifikasi → P6 analytics. App Review/Advanced Access merupakan dependensi eksternal; limitasi TikTok untuk penggunaan internal harus ditampilkan terbuka dan tidak menghentikan aplikasi lainnya.

**Kriteria F01 tambahan:** AC-SOC-01–18 di `11_TEST_PLAN.md`. OAuth connected ≠ permission publish; UI harus menampilkan `can_publish`, `can_read_insights`, `permission_status` berdasarkan capability check, bukan hasil dugaan. Auto-publish selalu OFF pada fase ini.

**Spesifikasi:** [Social Connector Architecture](19_SOCIAL_CONNECTOR_ARCHITECTURE.md), [OAuth-first implementation](20_OAUTH_FIRST_IMPLEMENTATION_PLAN.md).


## Nonfunctional requirement v6: local development/runtime

Development Windows+EnvKit+FrankenPHP; PHP runtime 8.5 verified. PostgreSQL authoritative; Redis queue/cache/locks + native Windows `queue:work` from P1 (Horizon not run on Windows); user-managed service access via local `.env`; Laravel local storage on Windows PC. OAuth-first P2 unchanged. See environment spec v6.

## Perubahan PRD v6.1
- F01 Sosial OAuth adalah **release gate G2**: koneksi multi akun 4 provider, callback HTTPS yang diregistrasi sejak G0, capability per akun; sebelum F05 RSS dimulai sebagai fase P3. External App Review dapat tetap `pending_review` dengan exception tertulis dan test login tester/mock yang sah.
- F07/F12 render: 5 slide master JPG **1080×1920 (9:16)**; setiap platform menerima **variant hasil transformasi reflow** bila master tidak memenuhi spesifikasi Feed, khususnya IG 4:5 (1080×1350) sebagai target awal; tidak boleh crop informasi penting.
- Stack: PostgreSQL+Redis sejak P1; **native Windows tanpa Horizon**, queue worker Laravel biasa.
- AI runtime: Python 3.12 untuk Laya; Hermes Python 3.12 adalah preferensi bersyarat pada versi agent yang kompatibel.


## Requirement tambahan v6.2 — agent-driven content production

F15 menampilkan **8 role** Hermes dan status skill masing-masing; A2 Trend Research dengan sumber last30days; A4 Instagram Strategist dengan subset skills Instagram yang legal/terverifikasi; A6 Humanizer ID dedicated; A3 Fact Editorial preflight + final quality check. Pada Antrian Review tampilkan sumber *trend evidence*, status partial/fallback, source attribution, per-role trace dan diff Humanizer. Keputusan editor selalu final; source popularity tidak sama dengan proof. Semua fitur tetap 18 modul, bukan penambahan modul produk baru. Lihat `29_EIGHT_AGENT_CONTENT_PIPELINE.md`.

