> **ADDENDUM V6.2 — keputusan terbaru (17 Desember 2026):** **8 role Hermes** (5 lama + Trend Research `last30days`, Instagram Strategist `instagram-agent-skill` yang diadaptasi, dan Humanizer ID sebagai agent tersendiri). Urutan pipeline mengacu pada `29_EIGHT_AGENT_CONTENT_PIPELINE.md`; instalasi skill dan keamanan `30_EXTERNAL_SKILLS_INTEGRATION.md`; skema dan uji `31_AGENT_CONTRACTS_AND_TESTS.md`. OAuth tetap G2/P2 wajib sebelum RSS/AI G3–G4; PostgreSQL+Redis sejak P1; Windows tanpa Horizon; master JPG 1080×1920 9:16; Python 3.12 adalah preferensi bersyarat dan harus lolos compatibility gate.

# Architecture Decision Records — Baseline v6.1 (17-12-2026)

**Status:** Keputusan arsitektur target; belum diimplementasikan atau diuji pada PC pengguna. ADR ini menggantikan konflik pada ADR-003 dan ADR-v6 dokumen lama.

| ID | Keputusan wajib | Alasan dan batasan |
|---|---|---|
| ADR-001 | Laravel 13/PHP 8.5, React 19, Inertia, TypeScript, Tailwind CSS 4 | Aplikasi dashboard internal dan editor visual. |
| ADR-002 | Windows + EnvKit + FrankenPHP pada development | Gunakan service pengguna, verifikasi runtime web dan CLI; tidak pakai Nginx. |
| **ADR-003** | **PostgreSQL sebagai source of truth dan Redis Queue/Cache/Lock sejak P1** | Redis dipakai sejak awal, **tidak ada tahap migrasi queue dari database**. PostgreSQL menyimpan state permanen dan audit. |
| **ADR-004** | **Horizon tidak dijalankan/install sebagai supervisor lokal Windows native** | Dependensi `ext-pcntl`/`ext-posix`; native Windows menggunakan `php artisan queue:work redis`, proses terkelola, `queue:failed`, log dan metrics. Horizon boleh di Linux kompatibel kelak, tidak menjadi gate P1 Windows. |
| **ADR-005** | **OAuth HTTPS callback tervalidasi sejak P0, OAuth multi-account selesai di G2/P2 sebelum RSS G3/P3** | Domain tetap HTTPS publik untuk provider yang mensyaratkan, callback exact match, `state` sekali pakai, PKCE jika relevan. P3 terblokir sampai G2 lulus atau pengecualian tertulis hasil audit. |
| ADR-006 | OAuth official provider adapters: Instagram, Threads, Facebook Pages, TikTok | Koneksi tidak berarti publish ready; TikTok audit/App Review dan izin eksternal dapat tetap pending, status jujur. |
| ADR-007 | Delapan role Hermes, satu orchestrator Laravel, gateway 9Router, Laya, Humanizer ID | Tools deterministik untuk RSS, render, social tokens tetap di Laravel. |
| **ADR-008** | **Python 3.12 ditargetkan untuk Laya. Hermes Python 3.12 adalah preferensi bersyarat** | Jangan memaksa latest Hermes bila mewajibkan 3.14. Pilih versi Hermes teruji 3.12 (jika ada dan aman) atau runtime resmi kompatibel; dokumentasikan keputusan dan persetujuan. |
| **ADR-009** | **Master render JPG 1080×1920 (9:16) untuk tiap 5 slide** | Master bukan jaminan bisa dipost sebagai Instagram Feed carousel; buat derivative per destination (contoh 1080×1350) dengan reflow, bukan crop membuang isi. |
| ADR-010 | Local Laravel storage pada PC Windows saat development | Storage produksi terpisah; media yang diakses platform harus tersedia via HTTPS publik terkontrol dan patuh kebijakan provider. |
| ADR-011 | OAuth-first, publish-later | Semua auto publish OFF, quality gate dan approval revision mandatory. |
| ADR-012 | Postgres-first schema + complete Laravel migration reference | Migration terurut, foreign keys/constraints/indexes, deskripsi tabel dan traceability per fitur; jangan jalankan pada DB riil sebelum audit. |
| ADR-013 | Render menggunakan Playwright + Chromium pada worker terpisah | Concurrency=1 awal, pixel checks dan snapshot tests, file checksum, font licensing. |
| ADR-014 | Token hanya di backend Laravel; Hermes tidak memegang credentials provider | DB encrypted casts, secret rotation, audit tanpa token. |
| ADR-015 | Production Ubuntu VPS merupakan target terpisah, belum diputuskan/deploy | Audit ulang sebelum pindah, Horizon opsional di Linux dengan dependencies. |

## Supersession tegas
Semua anjuran lama “Horizon sejak P1 Windows”, “Redis migrasi belakangan”, “RSS gate sebelum OAuth”, “Hermes Python 3.12 pasti didukung”, dan “JPG 9:16 aman untuk semua carousel feed” dinyatakan **tidak berlaku**. Gunakan ADR di atas, bukan paragraph override versi sebelumnya.


## Accepted new architecture decisions — v6.2 supersede ADR-007

| ID | Keputusan | Batasan |
|---|---|---|
| **ADR-016** | **8 Hermes logical roles**, 5 existing + 3 dedicated `trend-research`, `instagram-strategist`, `humanizer-id` | Tidak otomatis 8 server processes; existing **ADR-007 lima role is superseded**. |
| **ADR-017** | `last30days` untuk signal social-trend, bukan verifikasi fakta | Community skill installer `caution`, audit wajib sebelum `--force`, no cookie import by default. |
| **ADR-018** | Adapt subset `instagram-agent-skill` (Claude-origin) ke Hermes | `ig-viral`, `ig-carousel`, `ig-caption`, `ig-plan`, optional `ig-audit` at G6; `ig-human` tidak digunakan karena dedicated Humanizer ID. |
| **ADR-019** | Urutan agent disusun sebelum render/review; Fact Editorial dipanggil 2 kali | Preflight dan final_qa; humanize sebelum QA final; `publication`/`learning` hanya pada gate yang sesuai. |
| **ADR-020** | 56 tabel/12 migration tetap; registry 8 role via seeder | Kontrak dan audit lineage ke JSONB dan agent_runs/workflow_events; migration tambahan tidak wajib. |

**Supersession:** baris ADR-007 dan seluruh teks yang mewajibkan hanya 5 role tidak berlaku sejak v6.2. Rujuk `29`–`31`.

