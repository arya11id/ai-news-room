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
| F08 | Ruang Redaksi | KPI, **5 role agent** + worker non-AI, error/log, detail run dan tombol discovery manual |
| F09 | Kalender Konten | view minggu/bulan, filter akun/platform/status, entry per destination, reschedule, external URL & history |
| F10 | Social Analytics | per akun/platform, periode, views/reach/engagement (jika tersedia), sync time, per-post stats, unavailable != zero |
| F11 | Radar Berita | cluster topik, skor & reasoning, evidence, risiko, buat draft manual, filter relevansi dan freshness |
| F12 | Template Studio | edit layer teks/gambar/shape, safe area, preview, versioned templates, render parity |
| F13 | Media Library | ingest/unggah, lisensi/sumber foto, fokus crop, asset version, safe-fetch, reuse |
| F14 | Editorial Quality Gate | claim evidence, pemeriksaan sumber, gambar/izin, policy risiko; high risk block auto publish |
| F15 | Agent Control Center | **5 agent** enable/disable, model via 9Router, skill, Brain, tool permission, token budget, timeout, retry, test |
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
