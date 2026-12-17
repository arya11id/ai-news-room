> **ADDENDUM V6.2 — keputusan terbaru (17 Desember 2026):** **8 role Hermes** (5 lama + Trend Research `last30days`, Instagram Strategist `instagram-agent-skill` yang diadaptasi, dan Humanizer ID sebagai agent tersendiri). Urutan pipeline mengacu pada `29_EIGHT_AGENT_CONTENT_PIPELINE.md`; instalasi skill dan keamanan `30_EXTERNAL_SKILLS_INTEGRATION.md`; skema dan uji `31_AGENT_CONTRACTS_AND_TESTS.md`. OAuth tetap G2/P2 wajib sebelum RSS/AI G3–G4; PostgreSQL+Redis sejak P1; Windows tanpa Horizon; master JPG 1080×1920 9:16; Python 3.12 adalah preferensi bersyarat dan harus lolos compatibility gate.

> **BASELINE V6.1 (17 Desember 2026):** Windows + EnvKit + **FrankenPHP**, Laravel 13/PHP 8.5, React 19/Inertia/Tailwind 4, PostgreSQL + Redis sejak P1; **native Windows: queue:work, tanpa Horizon** (Horizon hanya environment kompatibel Linux setelah verifikasi); **OAuth HTTPS sejak P0, OAuth koneksi G2/P2 wajib sebelum RSS G3/P3**; Hermes/Laya **prefer Python 3.12 dengan compatibility gate (Hermes terbaru mungkin mensyaratkan Python 3.14)**; master JPG **1080x1920 (9:16)**, publish variant per-platform; storage lokal Laravel PC Windows; 8 agent, 18 fitur, 4 provider OAuth. Baca `24_DATABASE_MIGRATION_BLUEPRINT.md`, `25_HTTPS_OAUTH_WINDOWS.md`, `26_RENDERER_9x16.md`, `27_PYTHON_HERMES_LAYA_COMPATIBILITY.md`, dan `28_AUDIT_PASCA_REVISI.md`.

> **Prioritas v5:** proses BP-00 *Connect Social Accounts* diwajibkan sebelum implementasi discovery/AI. Alur bisnis berita tetap sama setelah koneksi disiapkan. Lihat `20_OAUTH_FIRST_IMPLEMENTATION_PLAN.md`.

# Business Process, SOP & State Machines

## BP-01: Sumber RSS (tanpa mapping wajib)

1. Admin menambahkan nama, URL, bahasa/negara, tipe RSS/Atom/Trends.
2. Laravel **test-fetch** dengan keamanan URL, batas byte, batas waktu; deteksi XML RSS 2.0, Atom, namespace.
3. Parser memetakan fields otomatis (lihat `07_RSS_AUTO_MAPPING.md`) dan menampilkan contoh 3–5 entri; `title + canonical_url` wajib untuk kandidat yang dipakai.
4. Jika berhasil: simpan source + mapping detected + evidence + health. Jika gagal: simpan draft source dengan diagnostic; Advanced Mapping dan URL perbaikan tersedia, tetapi tidak memaksa user memetakan setiap source.
5. Scheduler memakai source aktif, mencatat fetch attempts dan update status kesehatan; tidak menghapus data historis saat source dinonaktifkan.

## BP-02: Discovery hybrid agent-driven

1. Laravel Scheduler menjalankan `DiscoveryRun` saat active window dan autopilot policy mengizinkan.
2. News Intelligence via Hermes dapat **memilih tools** `feed.fetch`, `trends.query`, `web.search` berdasarkan brain dan budget. Implementasi tools deterministik menarik/parse XML, bukan mengirim XML mentah ke LLM.
3. Laravel menormalisasi, melakukan exact URL hash / GUID / canonical dedup; semantic clustering dapat dibantu A1.
4. Laya memberikan rekomendasi prioritas `auto/review/abstain` jika versi layanan mendukung, dalam shadow mode dahulu; hasilnya tidak pernah menjadi izin posting.
5. A1 menilai kandidat, dengan skor dan penjelasan; A2 melakukan verifikasi berbasis evidence. Berita tidak layak masuk Radar/arsip atau manual review.
6. Jika mode dan ambang mengizinkan, dispatch A3 membuat draft. Worker non-AI merender JPG versi konten.
7. Jika Hermes down, fallback polling RSS deterministik tetap dapat menyimpan kandidat yang belum dinilai, tanpa melakukan creative/publishing otomatis.

## BP-03: Produksi dan review

1. A3 menghasilkan JSON struktur 5 slide: slide 1 cover (foto sumber/upload, hook/headline), slide 2–4 isi, slide 5 penutup/CTA follow/subscribe, caption + hashtags + referensi asset.
2. Humanizer ID menyesuaikan gaya bahasa tanpa mengubah fakta; A2 melakukan quality check akhir.
3. Laravel membuat `content_revision`, snapshot brand/template/Brain, dan render job; JPG disimpan per slide dengan checksum.
4. Draft tampil di Antrian Review dengan preview dan checklist fakta/sumber topik.
5. Editor boleh edit slide, foto, caption, hashtag, catatan tim. Mengubah visual menandai `render_stale`; simpan & render ulang; perubahan caption-only tidak butuh JPG baru kecuali ikut tercetak pada slide.
6. Editor mencentang akun social yang sudah tertaut dan sesuai format, lalu approve per revision. Konten berisiko tinggi memerlukan human override berizin dan catatan alasan; kebijakan hard block tidak dapat dilewati.

## BP-04: Publikasi multi-account

1. Target publikasi per account dibuat dari pilihan editor, dengan `schedule_at` per destination dan timezone ditampilkan Asia/Jakarta, disimpan UTC.
2. Laravel mengecek approval+render version match+quality gate+token/platform scopes.
3. Publishing strategy A4 (opsional) menyarankan jadwal/caption; **Laravel yang memanggil official social APIs**, tidak memberikan token kepada agent.
4. Setiap target punya attempt, external id, error, retry idempotent. Status unknown-after-timeout harus direkonsiliasi sebelum retry untuk menghindari posting ganda.
5. Kalender memuat satu entry per account+schedule; analytics menautkan post external id.

## BP-05: Analytics & learning

1. Laravel mengambil metrik sesuai API scopes dan menyimpan snapshot bertimestamp. Data unavailable bukan angka nol.
2. A5 menganalisis hasil vs prediksi, membangun rekomendasi perbaikan Brain/scoring/slot jadwal.
3. Perubahan policy/Brain selalu melalui draft, review, publish version; tidak ada self-modification otomatis.

## State machines terpisah

```
editorial: candidate -> draft -> needs_review -> approved | rejected
render: queued -> rendering -> ready | failed; changed revision -> stale -> queued
publish_target: draft -> scheduled|queued -> publishing -> published | failed | uncertain | cancelled
agent_run: queued -> running -> succeeded | failed | timed_out | cancelled
source_fetch: queued -> fetched|partial|failed ; source_health = healthy|partial|unhealthy
```

## Mode automasi

- **Manual**: source polling dapat dicadangkan sesuai konfigurasi; A1/A3 hanya via perintah manual. Definisi default harus ditampilkan jelas pada UI.
- **Semi otomatis**: scouting/evaluation otomatis, draft/review membutuhkan approval human.
- **Otomatis penuh untuk draft**: scouting→A3→render otomatis. `auto_publish` tetap kontrol terpisah (OFF default) dan selalu tunduk pada hard quality gates.
- Global autopilot OFF menghentikan jobs otomatis baru, **bukan** menghentikan jobs yang sudah melakukan panggilan publikasi secara tidak aman; gunakan cancellation guard dan reconcile.

## Operational SOP

Admin audit sources/fetch failures, edit mapping bila perlu, cek Radar, review fact evidence, final render, centang tujuan, approve, schedule, monitor publish+analytics. Insiden critical: pause auto-publish, nonaktifkan source/agent bermasalah, simpan trace dan revisi policy.

## BP-00 — Hubungkan akun sosial media (fase awal)

1. Admin login ke Laravel dan membuka Social Account Manager.
2. Admin memilih Instagram, Threads, Facebook Pages, atau TikTok; Laravel membuat OAuth session dengan state one-time (dan PKCE jika disyaratkan).
3. Browser diarahkan ke halaman resmi provider dan pengguna menyetujui scope yang ditampilkan.
4. Callback Laravel memvalidasi session/state, menukar code, mengambil identitas yang benar serta grant dan capability aktual.
5. Facebook Pages masuk langkah pemilihan beberapa Page; provider lain langsung menampilkan profil yang terhubung.
6. Token disimpan terenkripsi, koneksi diupsert menurut provider+ID platform. Koneksi lain tidak terhapus.
7. Laravel mencatat event tanpa token, memvalidasi izin, menjalankan refresh/pemeriksaan terjadwal, dan menampilkan reconnect apabila grant berakhir.
8. Status `connected_limited` harus dapat disimpan sebagai hasil sah walaupun App Review publishing masih pending. Tidak boleh otomatis memublikasikan konten.

**Manual acceptance:** 2 IG + 2 Threads + 2 Facebook Pages + 2 TikTok test accounts bila tester/izin tersedia. Bila provider menolak akses produksi, catat hasil uji sebagai BLOCKED_EXTERNAL, bukan sebagai software failure atau sebagai READY.


## Operational process v6

During development, browser → EnvKit FrankenPHP → Laravel → PostgreSQL; queued jobs through Redis and Laravel queue:work (Windows); files through Laravel local disk. Producer AI and renderer are independent processes. A Windows-PC shutdown suspends scheduled work and is not a production deployment. OAuth callbacks need provider-approved HTTPS domain; only approved assets may be made accessible for social posting.

## Business gate v6.1
Sebelum workflow RSS/AI diaktifkan sebagai milestone, G2 OAuth harus lulus: login 4 platform dengan callback HTTPS, daftar multi-account, reconnect, status permission dan token encryption. Auto publish tetap disabled. Setelahnya Discovery → 5 JPG master 9:16 → Quality Gate → Editor → pilih akun → generate derivative per platform → publikasi oleh Laravel bila approved.


## BP-02/BP-03 replacement v6.2 (menggantikan urutan agent lama)

Setelah G2 OAuth dan G3 RSS: `news-intelligence` → `trend-research(last30days)` → `fact-editorial:preflight` → `instagram-strategist(ig-viral/ig-carousel/ig-caption/ig-plan)` → `content-creative` → **`humanizer-id` role tersendiri** → `fact-editorial:final_qa` → renderer 5x1080×1920 → editor review → optional `publishing` strategy → Laravel social adapters (G5) → `performance-learning` (G6). Semua blocking/fallback menurut `29_EIGHT_AGENT_CONTENT_PIPELINE.md`. Bagian lama yang menyebut Humanizer di A3 atau A2/A4/A5 semata adalah riwayat dan **tidak boleh menjadi dasar implementasi**.

