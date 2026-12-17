> **ADDENDUM V6.2 — keputusan terbaru (17 Desember 2026):** **8 role Hermes** (5 lama + Trend Research `last30days`, Instagram Strategist `instagram-agent-skill` yang diadaptasi, dan Humanizer ID sebagai agent tersendiri). Urutan pipeline mengacu pada `29_EIGHT_AGENT_CONTENT_PIPELINE.md`; instalasi skill dan keamanan `30_EXTERNAL_SKILLS_INTEGRATION.md`; skema dan uji `31_AGENT_CONTRACTS_AND_TESTS.md`. OAuth tetap G2/P2 wajib sebelum RSS/AI G3–G4; PostgreSQL+Redis sejak P1; Windows tanpa Horizon; master JPG 1080×1920 9:16; Python 3.12 adalah preferensi bersyarat dan harus lolos compatibility gate.

> **BASELINE V6.1 (17 Desember 2026):** Windows + EnvKit + **FrankenPHP**, Laravel 13/PHP 8.5, React 19/Inertia/Tailwind 4, PostgreSQL + Redis sejak P1; **native Windows: queue:work, tanpa Horizon** (Horizon hanya environment kompatibel Linux setelah verifikasi); **OAuth HTTPS sejak P0, OAuth koneksi G2/P2 wajib sebelum RSS G3/P3**; Hermes/Laya **prefer Python 3.12 dengan compatibility gate (Hermes terbaru mungkin mensyaratkan Python 3.14)**; master JPG **1080x1920 (9:16)**, publish variant per-platform; storage lokal Laravel PC Windows; 8 agent, 18 fitur, 4 provider OAuth. Baca `24_DATABASE_MIGRATION_BLUEPRINT.md`, `25_HTTPS_OAUTH_WINDOWS.md`, `26_RENDERER_9x16.md`, `27_PYTHON_HERMES_LAYA_COMPATIBILITY.md`, dan `28_AUDIT_PASCA_REVISI.md`.

> **Update v5 UI F01:** Social Account Manager adalah modul UI pertama setelah autentikasi. Setiap platform memiliki tombol Hubungkan, banyak baris akun, status connected/limited/expired, permission capabilities, reconnect dan disconnect. Untuk Facebook Pages wajib multi-page picker setelah callback. UI screenshot terdahulu tetap referensi visual, tetapi ketentuan baru ini menang apabila berbeda.

# UI/UX Screen Specification — React + Inertia + Tailwind

## Visual convention

Dashboard dark editorial as supplied screenshots, responsive desktop/mobile, WCAG keyboard and contrast. Styling via Tailwind CSS 4 only, no Bootstrap/Ant Design/MUI/shadcn UI requirement. React third-party functional libraries allowed where practical (charts/calendar/canvas) as long as styling remains Tailwind. No fabricated live telemetry or dummy metrics in production.

## Nav & screens

| Screen | Components/behavior |
|---|---|
| Ruang Redaksi (F08) | topik masuk, lolos analisis, siap direview, terjadwal; 5 AI role cards + non-AI fetch/render/publish worker statuses; activity log searchable/filtered, error details, trigger discovery now |
| Radar Berita (F11) | cluster stories, score dimensions, evidence, source links, risk flags, create draft |
| Antrian Review (F07) | cards preview JPG, score, source, created time, risk, filter status; item click editor |
| Detail Review (F07) | review status, render preview+thumbnails, slide 1 cover source/upload+headline+hook/highlight, slide 2–4 body text/photo, slide 5 conclusion+CTA, caption+hashtags, team notes, save/edit/render, claim checklist, original topic/evidence and score bars |
| Tujuan publikasi (F07/F01) | checkbox each linked account: IG/Threads/FB Pages/TikTok, show capability/token validity and media format validation; selection persisted per draft/target |
| Kalender (F09) | weekly/monthly, per-target cards, scheduling and published status, external URL, platform/account filter |
| Analitik (F10) | account, platform, period 7/28/90, real views/reach/followers/engagement where supported; top-post tables; unavailable metrics visibly marked |
| Sumber Topik (F05) | name/URL/type/language; `Test Fetch` and auto-mapping preview; source health and per-source logs; advanced mapping collapsible |
| AI Brain Studio (F06) | Markdown editor, version diff, publish, rollback, access per role |
| Brand Settings (F03) | logo, name, handle, colors, template snapshot |
| Team & Access (F04) | invite, status, role, audit |
| Template Studio (F12) | layer edit text/image/shape, crop and font safe area, template version |
| Media Library (F13) | upload/extracted photos, source/licensing/focal info |
| Agent Control Center (F15) | only 8 roles, tools/model/skills/Brain/budget/status/test each |
| Analytics & Learning (F17) | prediction vs actual, experiments, recommendation draft |
| System Health (F18) | background queues, provider status, render, disk and costs |

## Slide editor exact default layout

1. Top controls status, source link, account selection and editorial actions; posting controls disabled until approved revision + ready render + quality gate.
2. Left column JPG preview with slide thumbnails and image position tool; right column five slide forms.
3. Slide 1: kicker, cover template, image by source or upload, headline, alternate headline, highlighted phrase and source label.
4. Slide 2–4: heading, body, optional header image, order locked initially for fixed-five-slide MVP.
5. Slide 5: conclusion and CTA customized from Brand Brain (follow/subscribe).
6. Bottom caption/hashtags, internal notes, Save Text, Save & Re-render; fact checklist and source topic with scoring details.
7. Edits to visual fields mark render as stale. Save Text only skips render if changes truly do not affect visual.
8. All editors display original cited claims and flags. Images fetched from web need rights review.

## Empty/error states

No linked accounts = prompt to connect; RSS feed test fails = diagnosed response and editable URL, no fake preview; API metrics unavailable = n/a (not zero); renderer fails = job id/retry; source evidence missing = block approve/mark manual review; concurrent editor conflict = explicit warning with compare versions.

## Frontend component hierarchy example

`Pages/NewsSources/Index.tsx`, `Components/Feeds/SourceTestPreview.tsx`, `Pages/Review/Show.tsx`, `Components/Content/SlideEditor.tsx`, `Components/Publishing/AccountTargets.tsx`, `Pages/Dashboard/Index.tsx`, `Pages/Agents/Index.tsx`. Keep API mutations in typed hooks/clients, Laravel Policies server-side.


---

# Lampiran A — Screenshot UI Asli dan Kontrak Tampilan

> Seluruh gambar berikut adalah **referensi yang disediakan pengguna**, bukan tampilan aplikasi yang telah diimplementasikan. Jika gambar bertentangan dengan perubahan terbaru, **PRD dan keputusan baru menang**: 8 role agent (bukan empat nama lama), pemilihan akun dengan checkbox (meskipun belum ada di screenshot), RSS auto-mapping, dan approval sebelum publikasi.

## A1. Koneksi Akun & Otomatisasi

F01–F02: status koneksi, reconnect, mode manual/semi/full, interval, toggle autopilot, pemisahan auto-draft dan auto-publish.

### F01 Social Account Manager — Settings: koneksi Instagram, status, hubungkan ulang, putuskan

![Settings: koneksi Instagram, status, hubungkan ulang, putuskan](./assets/screenshots/01-social-account-settings.webp)

**Keputusan implementasi:** ikuti struktur informasi dan affordance visual pada gambar, bukan teks merek, skor contoh, nama sumber, atau angka demo sebagai data produksi.

### F02 AI Automation — Mode semi/full/manual, threshold, interval, jam aktif, autopilot

![Mode semi/full/manual, threshold, interval, jam aktif, autopilot](./assets/screenshots/02-ai-automation.webp)

**Keputusan implementasi:** ikuti struktur informasi dan affordance visual pada gambar, bukan teks merek, skor contoh, nama sumber, atau angka demo sebagai data produksi.

## A2. Brand, Tim, Sumber, Brain

F03–F06: form brand kit, manajemen akses RBAC, sumber RSS dan Trends, penyunting Markdown. Tambahkan Test Fetch, preview nyata dan Advanced Mapping ke layar sumber.

### F03 Brand Identity — Nama brand, handle, warna aksen dan utama

![Nama brand, handle, warna aksen dan utama](./assets/screenshots/03-brand-identity.webp)

**Keputusan implementasi:** ikuti struktur informasi dan affordance visual pada gambar, bukan teks merek, skor contoh, nama sumber, atau angka demo sebagai data produksi.

### F04 Team & Access — Undangan, role, status anggota, reset password

![Undangan, role, status anggota, reset password](./assets/screenshots/04-team-access.webp)

**Keputusan implementasi:** ikuti struktur informasi dan affordance visual pada gambar, bukan teks merek, skor contoh, nama sumber, atau angka demo sebagai data produksi.

### F05 Sumber Topik — Tambah RSS/Google Trends, status sumber, jumlah topik, error

![Tambah RSS/Google Trends, status sumber, jumlah topik, error](./assets/screenshots/05-news-sources.webp)

**Keputusan implementasi:** ikuti struktur informasi dan affordance visual pada gambar, bukan teks merek, skor contoh, nama sumber, atau angka demo sebagai data produksi.

### F06 AI Brain Studio — File Markdown untuk pedoman agent dan editor

![File Markdown untuk pedoman agent dan editor](./assets/screenshots/06-ai-brain-studio.webp)

**Keputusan implementasi:** ikuti struktur informasi dan affordance visual pada gambar, bukan teks merek, skor contoh, nama sumber, atau angka demo sebagai data produksi.

## A3. Antrian Review & Editor Carousel

F07: grid kartu, preview dan thumbnail JPG, form cover, slide isi 2–4, slide penutup 5, caption/hashtag, cek fakta, penjelasan skor dan tombol aksi. **Tambahkan panel checkbox akun tujuan IG/Threads/FB Pages/TikTok di atas aksi posting**, karena tidak ada pada screenshot.

### F07 Antrian Review — Grid draft carousel, skor, label risiko, tab status

![Grid draft carousel, skor, label risiko, tab status](./assets/screenshots/07-review-queue.webp)

**Keputusan implementasi:** ikuti struktur informasi dan affordance visual pada gambar, bukan teks merek, skor contoh, nama sumber, atau angka demo sebagai data produksi.

### F07 Detail Review — Render — Preview JPG slide utama dan navigasi thumbnail

![Preview JPG slide utama dan navigasi thumbnail](./assets/screenshots/08-review-render-preview.webp)

**Keputusan implementasi:** ikuti struktur informasi dan affordance visual pada gambar, bukan teks merek, skor contoh, nama sumber, atau angka demo sebagai data produksi.

### F07 Detail Review — Actions — Status dan aksi posting, setujui, jadwal, manual, tolak, hapus

![Status dan aksi posting, setujui, jadwal, manual, tolak, hapus](./assets/screenshots/09-review-actions-original.webp)

**Keputusan implementasi:** ikuti struktur informasi dan affordance visual pada gambar, bukan teks merek, skor contoh, nama sumber, atau angka demo sebagai data produksi.

### F07 Editor Slide 1 — Template, headline, highlight, nama sumber, foto cover

![Template, headline, highlight, nama sumber, foto cover](./assets/screenshots/10-review-slide1-cover.webp)

**Keputusan implementasi:** ikuti struktur informasi dan affordance visual pada gambar, bukan teks merek, skor contoh, nama sumber, atau angka demo sebagai data produksi.

### F07 Editor Slide 2–4 — Judul, isi, batas karakter, foto header dan upload

![Judul, isi, batas karakter, foto header dan upload](./assets/screenshots/11-review-slide2-body.webp)

**Keputusan implementasi:** ikuti struktur informasi dan affordance visual pada gambar, bukan teks merek, skor contoh, nama sumber, atau angka demo sebagai data produksi.

### F07 Editor Slide 5 — Kesimpulan dan CTA follow/subscribe

![Kesimpulan dan CTA follow/subscribe](./assets/screenshots/12-review-slide5-closing.webp)

**Keputusan implementasi:** ikuti struktur informasi dan affordance visual pada gambar, bukan teks merek, skor contoh, nama sumber, atau angka demo sebagai data produksi.

### F07 Caption dan Simpan — Caption, hashtag, catatan tim, simpan dan render ulang

![Caption, hashtag, catatan tim, simpan dan render ulang](./assets/screenshots/13-review-caption-save.webp)

**Keputusan implementasi:** ikuti struktur informasi dan affordance visual pada gambar, bukan teks merek, skor contoh, nama sumber, atau angka demo sebagai data produksi.

### F07 Pratinjau & Download — Download semua JPG, copy caption, render, rewrite AI

![Download semua JPG, copy caption, render, rewrite AI](./assets/screenshots/14-review-download-render.webp)

**Keputusan implementasi:** ikuti struktur informasi dan affordance visual pada gambar, bukan teks merek, skor contoh, nama sumber, atau angka demo sebagai data produksi.

### F07 Cek Fakta & Sumber Topik — Checklist klaim, tautan berita, breakdown skor AI

![Checklist klaim, tautan berita, breakdown skor AI](./assets/screenshots/15-review-fact-source.webp)

**Keputusan implementasi:** ikuti struktur informasi dan affordance visual pada gambar, bukan teks merek, skor contoh, nama sumber, atau angka demo sebagai data produksi.

### F07 Status dan Posting — Aksi publikasi dan jadwal pada detail review

![Aksi publikasi dan jadwal pada detail review](./assets/screenshots/16-review-posting-actions.webp)

**Keputusan implementasi:** ikuti struktur informasi dan affordance visual pada gambar, bukan teks merek, skor contoh, nama sumber, atau angka demo sebagai data produksi.

## A4. Ruang Redaksi dan Log

F08: KPI dan activity log. **Ganti kartu Scout/Analis/Copywriter/Designer lama dengan 8 role agent** dan tampilkan worker non-AI terpisah. Semua metrik harus bersumber dari backend.

### F08 Ruang Redaksi — Empat KPI, status agent, cari topik sekarang

![Empat KPI, status agent, cari topik sekarang](./assets/screenshots/17-newsroom-dashboard.webp)

**Keputusan implementasi:** ikuti struktur informasi dan affordance visual pada gambar, bukan teks merek, skor contoh, nama sumber, atau angka demo sebagai data produksi.

### F08 Agent Activity Logs — Log aktivitas, keberhasilan, kegagalan RSS

![Log aktivitas, keberhasilan, kegagalan RSS](./assets/screenshots/18-newsroom-agent-logs.webp)

**Keputusan implementasi:** ikuti struktur informasi dan affordance visual pada gambar, bukan teks merek, skor contoh, nama sumber, atau angka demo sebagai data produksi.

## A5. Kalender & Analitik

F09–F10: tanggal/jam WIB, status posting per akun, filter platform, metrik yang tersedia di API, sync state, nilai unavailable bukan nol.

### F09 Kalender Konten — Kalender minggu, thumbnail, jam dan status

![Kalender minggu, thumbnail, jam dan status](./assets/screenshots/19-content-calendar.webp)

**Keputusan implementasi:** ikuti struktur informasi dan affordance visual pada gambar, bukan teks merek, skor contoh, nama sumber, atau angka demo sebagai data produksi.

### F10 Social Analytics — KPI, grafik, performa post, pilih periode

![KPI, grafik, performa post, pilih periode](./assets/screenshots/20-social-analytics.webp)

**Keputusan implementasi:** ikuti struktur informasi dan affordance visual pada gambar, bukan teks merek, skor contoh, nama sumber, atau angka demo sebagai data produksi.

## A6. Standar implementasi visual

- Gunakan React 19 + Inertia + TypeScript + Tailwind CSS 4 tanpa framework styling tambahan.
- Tema dark editorial; warna dan logo berasal dari Brand Settings, bukan hardcode brand screenshot.
- Responsif untuk desktop/tablet/mobile; editor 2 kolom pada desktop dan stacked pada mobile.
- State loading, empty, error, no-permission, token-expired, stale-render, concurrent-edit wajib ada.
- Icon, teks, control, tab dan navigasi keyboard harus dapat diakses; gambar cover memiliki alt text.
- Preview render JPG wajib identik dengan file yang diekspor untuk revision yang sama.
- Data screenshot referensi bukan benchmark, dummy seed atau bukti integrasi berjalan.
- UI F11–F18 yang belum memiliki screenshot tetap wajib diimplementasikan berdasarkan PRD/UI spec; jangan menciptakan screenshot seolah-olah dari pengguna.

Lihat [`16_UI_REFERENCE_CATALOG.md`](16_UI_REFERENCE_CATALOG.md) untuk daftar mapping lengkap dan [`17_UI_IMPLEMENTATION_GUIDE.md`](17_UI_IMPLEMENTATION_GUIDE.md) untuk acceptance visual.

## Social Accounts — additional screens (P2)

1. **Social Account Manager:** empat platform, beberapa akun di satu platform, account card/status, `can_publish`/`can_insights`, scopes, last verified, connect/reconnect/disconnect; info App Review/limited.
2. **OAuth Result:** success, cancelled, denied, error, expired-state, with safe return route. Never expose code/token in Inertia props.
3. **Facebook Pages Selector:** daftar Page dari server-side OAuth session, checkbox multi-select, submit; halaman harus melindungi Page belonging to other user.
4. **Connection Health:** token/grant expiry, reconnect warnings, permission denied, explicit external blocker for TikTok production posting.
5. **Review Queue integration (P5):** checkbox per publishable account; disabled akun yang hanya connected_limited, with explainable reason.

**UI acceptance:** no password fields for social providers; second Instagram account must not replace first; successful connect displays correct username/account IDs; failures must be actionable but not leak secrets.

## Perubahan UI v6.1
Social Account Manager (fase G2) tampil paling awal. Tampilkan HTTPS callback readiness, koneksi/capability/approval berbeda, multi akun dan account picker. Editor memperlihatkan preview master **9:16 1080×1920**, serta preview derivative 4:5 Instagram per destination; bagian teks tidak dipotong. Delapan role Hermes, bukan empat kartu dari screenshot lama.


## UI v6.2

Agent Control Center: tampilkan 8 role termasuk `trend-research`, `instagram-strategist`, `humanizer-id`; kolom status skill installation/audit, commit SHA, timeout, tool permissions. Review Queue: tab `Tren & Sumber`, `Strategi Instagram`, `Humanizer diff`, `Fakta`, dan 5 JPG preview. Tampilkan fallback/partial source jelas. Jangan tampilkan scrape/engagement sebagai fakta terverifikasi.

