> **ADDENDUM V6.2 — keputusan terbaru (17 Desember 2026):** **8 role Hermes** (5 lama + Trend Research `last30days`, Instagram Strategist `instagram-agent-skill` yang diadaptasi, dan Humanizer ID sebagai agent tersendiri). Urutan pipeline mengacu pada `29_EIGHT_AGENT_CONTENT_PIPELINE.md`; instalasi skill dan keamanan `30_EXTERNAL_SKILLS_INTEGRATION.md`; skema dan uji `31_AGENT_CONTRACTS_AND_TESTS.md`. OAuth tetap G2/P2 wajib sebelum RSS/AI G3–G4; PostgreSQL+Redis sejak P1; Windows tanpa Horizon; master JPG 1080×1920 9:16; Python 3.12 adalah preferensi bersyarat dan harus lolos compatibility gate.

> **BASELINE V6.1 (17 Desember 2026):** Windows + EnvKit + **FrankenPHP**, Laravel 13/PHP 8.5, React 19/Inertia/Tailwind 4, PostgreSQL + Redis sejak P1; **native Windows: queue:work, tanpa Horizon** (Horizon hanya environment kompatibel Linux setelah verifikasi); **OAuth HTTPS sejak P0, OAuth koneksi G2/P2 wajib sebelum RSS G3/P3**; Hermes/Laya **prefer Python 3.12 dengan compatibility gate (Hermes terbaru mungkin mensyaratkan Python 3.14)**; master JPG **1080x1920 (9:16)**, publish variant per-platform; storage lokal Laravel PC Windows; 8 agent, 18 fitur, 4 provider OAuth. Baca `24_DATABASE_MIGRATION_BLUEPRINT.md`, `25_HTTPS_OAUTH_WINDOWS.md`, `26_RENDERER_9x16.md`, `27_PYTHON_HERMES_LAYA_COMPATIBILITY.md`, dan `28_AUDIT_PASCA_REVISI.md`.

# UI Implementation Guide — Codex, React/Inertia/Tailwind

## Aturan utama

- Rujukan visual: `08_UI_UX.md` lampiran A dan `16_UI_REFERENCE_CATALOG.md` (20 screenshot asli).
- Sumber kebutuhan: `01_PRD.md` dan `02_BUSINESS_PROCESS.md`, bukan screenshot saja.
- Implementasi harus menggunakan React 19, TypeScript, Inertia.js, Tailwind CSS 4. Tidak mengubah stack menjadi Next.js/Svelte atau menggunakan Bootstrap/MUI/Ant Design.
- Komponen behavior-oriented: sidebar, header, tabs, scorecards, source editor, review slide forms, asset chooser, account target selector, log list, calendar, charts.
- Untuk carousel, konsisten pada desain JPG 5 slide default, hanya ubah pada kebijakan yang disetujui.

## Tabel traceability visual

| Acceptance ID | Kriteria yang dapat diuji | Referensi |
|---|---|---|
| UI-001 | Sumber topik dapat dites dan menampilkan preview 3–5 artikel dengan field auto-map | UI-05 + F05 |
| UI-002 | Brain dapat menyunting Markdown dan publish versioned | UI-06 + F06 |
| UI-003 | Queue review menampilkan cover JPG, skor, sumber, label risiko dan tab status | UI-07 + F07 |
| UI-004 | Viewer dapat berpindah 5 slide dan JPG preview cocok dengan hasil unduh | UI-08, UI-14 + F07 |
| UI-005 | Slide 1 dapat mengganti gambar sumber/upload, headline, kicker, highlight | UI-10 + F07 |
| UI-006 | Slide 2–4 dapat menyunting title/body dan foto opsional | UI-11 + F07 |
| UI-007 | Slide 5 menyimpan kesimpulan dan CTA sesuai Brain | UI-12 + F07 |
| UI-008 | Caption/hashtag dapat diubah; edit visual menandai render stale dan membutuhkan re-render | UI-13 + F07 |
| UI-009 | Claim checklist dan sumber berita/skor dapat dibuka untuk review | UI-15 + F07/F14 |
| UI-010 | Pengguna wajib memilih target akun yang benar-benar terhubung dan eligible, tidak ada pada gambar awal | UI-09/UI-16 + F01/F07 |
| UI-011 | Posting hanya dengan approved revision dan QA pass; jadwal per target akun | UI-09/UI-16 + F07/F09/F14 |
| UI-012 | Dashboard menampilkan 8 agent dan log worker error bukan 4 agent lama | UI-17/UI-18 + F08 |
| UI-013 | Kalender mingguan, status per akun, timezone Asia/Jakarta | UI-19 + F09 |
| UI-014 | Analytics menampilkan nilai aktual dan n/a ketika API tidak mendukung | UI-20 + F10 |
| UI-015 | Halaman akun, mode AI, brand, tim memakai pola visual dan form state yang jelas | UI-01–UI-04 + F01–F04 |
| UI-016 | Seluruh halaman memiliki loading/empty/error/no-access, keyboard focus, mobile layout | Seluruh gambar |

## Layar yang harus dibuat meski belum ada gambar

F11 Radar Berita, F12 Template Studio, F13 Media Library, F14 Editorial Quality Gate, F15 Agent Control Center, F16 AI Content Assistant, F17 Content Experiment, F18 System Health mengacu PRD dan kontrak proses. Codex membuat rancangan sendiri dengan konsistensi design system, bukan mengklaim screenshot dari pengguna.

## Komponen dan naming awal (usulan)

- `components/newsroom/MetricCard.tsx`, `AgentStatusCard.tsx`, `ActivityLogList.tsx`
- `components/sources/RssTestPanel.tsx`, `AutoMappingPreview.tsx`
- `components/review/ReviewQueueCard.tsx`, `CarouselPreview.tsx`, `CoverSlideEditor.tsx`, `TextSlideEditor.tsx`, `ClosingSlideEditor.tsx`, `FactChecklist.tsx`, `SourceScorePanel.tsx`
- `components/publishing/SocialAccountCheckboxList.tsx`, `PublishActions.tsx`
- `components/calendar/ContentCalendar.tsx`, `components/analytics/AccountMetrics.tsx`

## Review visual oleh manusia

Codex harus menyertakan screenshot halaman lokal hasil implementasi dan checklist perbedaan dari referensi. Perbedaan akibat requirement baru dicatat sebagai *intentional deviation*. Jangan dianggap lulus hanya karena terdapat elemen yang tampak mirip: tombol harus terhubung pada server contract dan loading/error state nyata.
