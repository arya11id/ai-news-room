> **ADDENDUM V6.2 — keputusan terbaru (17 Desember 2026):** **8 role Hermes** (5 lama + Trend Research `last30days`, Instagram Strategist `instagram-agent-skill` yang diadaptasi, dan Humanizer ID sebagai agent tersendiri). Urutan pipeline mengacu pada `29_EIGHT_AGENT_CONTENT_PIPELINE.md`; instalasi skill dan keamanan `30_EXTERNAL_SKILLS_INTEGRATION.md`; skema dan uji `31_AGENT_CONTRACTS_AND_TESTS.md`. OAuth tetap G2/P2 wajib sebelum RSS/AI G3–G4; PostgreSQL+Redis sejak P1; Windows tanpa Horizon; master JPG 1080×1920 9:16; Python 3.12 adalah preferensi bersyarat dan harus lolos compatibility gate.

> **BASELINE V6.1 (17 Desember 2026):** Windows + EnvKit + **FrankenPHP**, Laravel 13/PHP 8.5, React 19/Inertia/Tailwind 4, PostgreSQL + Redis sejak P1; **native Windows: queue:work, tanpa Horizon** (Horizon hanya environment kompatibel Linux setelah verifikasi); **OAuth HTTPS sejak P0, OAuth koneksi G2/P2 wajib sebelum RSS G3/P3**; Hermes/Laya **prefer Python 3.12 dengan compatibility gate (Hermes terbaru mungkin mensyaratkan Python 3.14)**; master JPG **1080x1920 (9:16)**, publish variant per-platform; storage lokal Laravel PC Windows; 8 agent, 18 fitur, 4 provider OAuth. Baca `24_DATABASE_MIGRATION_BLUEPRINT.md`, `25_HTTPS_OAUTH_WINDOWS.md`, `26_RENDERER_9x16.md`, `27_PYTHON_HERMES_LAYA_COMPATIBILITY.md`, dan `28_AUDIT_PASCA_REVISI.md`.

# UI Reference Catalog — Screenshot Asli

**Status:** referensi visual dari pengguna. **Versi dokumen:** v4.0 (screenshot-enabled). Semua 20 gambar disertakan di `assets/screenshots/` dan ditampilkan melalui path relatif.

| ID | Fitur / layar | Asset | Apa yang terlihat | Ketentuan baru |
|---|---|---|---|---|
| UI-01 | F01 Social Account Manager | [`01-social-account-settings.webp`](assets/screenshots/01-social-account-settings.webp) | Settings: koneksi Instagram, status, hubungkan ulang, putuskan | Pertahankan sebagai referensi; data contoh bukan data produksi |
| UI-02 | F02 AI Automation | [`02-ai-automation.webp`](assets/screenshots/02-ai-automation.webp) | Mode semi/full/manual, threshold, interval, jam aktif, autopilot | Pertahankan sebagai referensi; data contoh bukan data produksi |
| UI-03 | F03 Brand Identity | [`03-brand-identity.webp`](assets/screenshots/03-brand-identity.webp) | Nama brand, handle, warna aksen dan utama | Pertahankan sebagai referensi; data contoh bukan data produksi |
| UI-04 | F04 Team & Access | [`04-team-access.webp`](assets/screenshots/04-team-access.webp) | Undangan, role, status anggota, reset password | Pertahankan sebagai referensi; data contoh bukan data produksi |
| UI-05 | F05 Sumber Topik | [`05-news-sources.webp`](assets/screenshots/05-news-sources.webp) | Tambah RSS/Google Trends, status sumber, jumlah topik, error | RSS auto-mapping + Test Fetch/preview |
| UI-06 | F06 AI Brain Studio | [`06-ai-brain-studio.webp`](assets/screenshots/06-ai-brain-studio.webp) | File Markdown untuk pedoman agent dan editor | Pertahankan sebagai referensi; data contoh bukan data produksi |
| UI-07 | F07 Antrian Review | [`07-review-queue.webp`](assets/screenshots/07-review-queue.webp) | Grid draft carousel, skor, label risiko, tab status | Pertahankan sebagai referensi; data contoh bukan data produksi |
| UI-08 | F07 Detail Review — Render | [`08-review-render-preview.webp`](assets/screenshots/08-review-render-preview.webp) | Preview JPG slide utama dan navigasi thumbnail | Pertahankan sebagai referensi; data contoh bukan data produksi |
| UI-09 | F07 Detail Review — Actions | [`09-review-actions-original.webp`](assets/screenshots/09-review-actions-original.webp) | Status dan aksi posting, setujui, jadwal, manual, tolak, hapus | Tambah checkbox target akun pada detail review |
| UI-10 | F07 Editor Slide 1 | [`10-review-slide1-cover.webp`](assets/screenshots/10-review-slide1-cover.webp) | Template, headline, highlight, nama sumber, foto cover | Pertahankan sebagai referensi; data contoh bukan data produksi |
| UI-11 | F07 Editor Slide 2–4 | [`11-review-slide2-body.webp`](assets/screenshots/11-review-slide2-body.webp) | Judul, isi, batas karakter, foto header dan upload | Pertahankan sebagai referensi; data contoh bukan data produksi |
| UI-12 | F07 Editor Slide 5 | [`12-review-slide5-closing.webp`](assets/screenshots/12-review-slide5-closing.webp) | Kesimpulan dan CTA follow/subscribe | Pertahankan sebagai referensi; data contoh bukan data produksi |
| UI-13 | F07 Caption dan Simpan | [`13-review-caption-save.webp`](assets/screenshots/13-review-caption-save.webp) | Caption, hashtag, catatan tim, simpan dan render ulang | Pertahankan sebagai referensi; data contoh bukan data produksi |
| UI-14 | F07 Pratinjau & Download | [`14-review-download-render.webp`](assets/screenshots/14-review-download-render.webp) | Download semua JPG, copy caption, render, rewrite AI | Pertahankan sebagai referensi; data contoh bukan data produksi |
| UI-15 | F07 Cek Fakta & Sumber Topik | [`15-review-fact-source.webp`](assets/screenshots/15-review-fact-source.webp) | Checklist klaim, tautan berita, breakdown skor AI | Pertahankan sebagai referensi; data contoh bukan data produksi |
| UI-16 | F07 Status dan Posting | [`16-review-posting-actions.webp`](assets/screenshots/16-review-posting-actions.webp) | Aksi publikasi dan jadwal pada detail review | Tambah checkbox target akun pada detail review |
| UI-17 | F08 Ruang Redaksi | [`17-newsroom-dashboard.webp`](assets/screenshots/17-newsroom-dashboard.webp) | Empat KPI, status agent, cari topik sekarang | 8 role agent + worker non-AI |
| UI-18 | F08 Agent Activity Logs | [`18-newsroom-agent-logs.webp`](assets/screenshots/18-newsroom-agent-logs.webp) | Log aktivitas, keberhasilan, kegagalan RSS | 8 role agent + worker non-AI |
| UI-19 | F09 Kalender Konten | [`19-content-calendar.webp`](assets/screenshots/19-content-calendar.webp) | Kalender minggu, thumbnail, jam dan status | Pertahankan sebagai referensi; data contoh bukan data produksi |
| UI-20 | F10 Social Analytics | [`20-social-analytics.webp`](assets/screenshots/20-social-analytics.webp) | KPI, grafik, performa post, pilih periode | Pertahankan sebagai referensi; data contoh bukan data produksi |

## Prinsip acuan

1. PRD 18 fitur menentukan **apa** yang harus bekerja; screenshot menunjukkan **bagaimana** tampilan diharapkan.
2. Dialog pembahasan terbaru mengungguli bagian screenshot lama yang sudah direvisi.
3. Layar review harus menampilkan checkbox akun terhubung, meskipun screenshot asli tidak menampilkannya.
4. Layar Ruang Redaksi menggambarkan empat kotak lama; implementasi harus memakai lima peran AI final + status worker deterministik.
5. UI screenshot contoh brand *Pansos Creative* bukan keputusan untuk mengunci nama brand aplikasi.
6. Screenshot hanya ada untuk fitur 1–10, terutama F07. F11–F18 belum memiliki visual referensi langsung.
7. Jangan meng-copy foto/artikel/identitas sumber dari contoh ke aplikasi produksi; hak penggunaan foto harus diverifikasi.

## Cara melihat di VS Code

Buka `08_UI_UX.md` atau file ini dan gunakan **Markdown: Open Preview**. Simpan folder `assets/` bersebelahan dengan dokumen sehingga referensi relatif tidak putus.

## Referensi tambahan v5: OAuth consent eksternal

![Contoh halaman persetujuan Threads dari referensi Repliz](assets/screenshots/oauth-threads-consent-repliz-reference.webp)

Gambar ini memperlihatkan **halaman consent resmi provider yang di-host Threads**, bukan halaman yang ditiru/dibangun di Laravel. Laravel hanya perlu mengarahkan user ke consent provider dan memproses callback. Jangan menyalin brand/logo Repliz sebagai identitas AI Newsroom; gunakan Meta App milik sendiri.
