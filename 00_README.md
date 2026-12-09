# AI Newsroom — Engineering Documentation v4.0 — Screenshot-Enabled

> **Status:** target design / not implemented / not audited on VPS. **Tanggal:** 9 Desember 2026. **Pengganti:** Engineering Docs v3.0; jika terjadi konflik, paket ini menang. Tidak mengklaim code maupun layanan sudah terpasang.

## Keputusan yang dikunci

| Area | Keputusan terkini |
|---|---|
| Backend | Laravel 13, PHP 8.5 (validasi OS, extension dan dependensi pada server) |
| Frontend | React 19 + TypeScript + Inertia.js + Tailwind CSS 4 **saja** untuk styling; tanpa Next.js/Svelte |
| DB | PostgreSQL; Laravel database queue pada MVP; Redis opsional bila terbukti perlu |
| Server | Ubuntu VPS, Nginx/PHP-FPM, tanpa Docker |
| Engineering agent | OpenAI Codex, instruksi di `AGENTS.md` |
| AI runtime | Hermes Agent, **5 logical role**, satu instalasi runtime bila kompatibel |
| Model | 9Router sebagai gateway; provider dan model dipilih pasca setup |
| Decisions | Laya sebagai recommendation/triage, shadow mode dahulu |
| Bahasa | Humanizer ID untuk draft berbahasa Indonesia, tidak mengubah fakta |
| RSS | **Auto-detect + auto-mapping** default; advanced mapping hanya fallback |
| Publishing | Auto draft dan auto publish terpisah; **auto publish OFF** sampai lulus gates dan disetujui |
| Aplikasi | Satu instalasi untuk akun milik pemilik + anggota tim, bukan SaaS publik/multitenant |

## Urutan membaca

1. `01_PRD.md` — 18 fitur, ekspektasi dan acceptance.
2. `02_BUSINESS_PROCESS.md` — proses dan state machine.
3. `03_ARCHITECTURE.md` — arsitektur dan integrasi Laravel–Hermes–Laya–9Router.
4. `04_DATABASE_ERD.md` — tabel dan konsistensi transaksi.
5. `05_API_CONTRACTS.md` — kontrak endpoint dan payload.
6. `06_AGENT_ORCHESTRATION.md` — 5 agent, skill, Brain, tools, schema.
7. `07_RSS_AUTO_MAPPING.md` — spesifikasi mendalam sumber dan ekstraksi.
8. `08_UI_UX.md` — menu dan editor.
9. `09_SECURITY_RBAC.md` — keamanan dan policy.
10. `10_INSTALL_DEPLOY.md` — fresh install VPS dan verifikasi.
11. `11_TEST_PLAN.md` — acceptance tests, termasuk RSS nonstandar.
12. `12_ROADMAP_TRACEABILITY.md` — implementasi berurutan.
13. `13_ADR.md` — keputusan dan asumsi.
14. `14_CODEX_HANDOFF.md` + `AGENTS.md` — instruksi coding agent.
15. `15_CHANGELOG.md` — perbedaan versi.

## Batasan sumber kebenaran

- Screenshot dan kebutuhan dalam percakapan = kebutuhan produk. File lama = bahan perbandingan, bukan sumber yang harus diikuti jika sudah diganti.
- Kode source dan keadaan VPS **belum pernah diaudit** dalam pekerjaan ini. Jangan menganggap keberadaan file starter/ZIP lama berarti fitur berfungsi.
- Semua nama endpoint, nama tabel, path lokal, dan nilai batas default pada dokumen adalah **kontrak target** yang perlu dipastikan sebelum migration pertama.
- Jangan menginstal atau expose AI tools ke internet tanpa autentikasi dan pembatasan tool.
- Contoh integrasi pihak ketiga bersifat panduan; Codex wajib memverifikasi API dan CLI terhadap release terpasang sebelum menulis implementasi final.

## Deliverable implementasi

Setiap milestone harus menghasilkan kode, migrasi aman, tes otomatis, dokumentasi konfigurasi, bukti smoke test, serta ringkasan risiko dan rollback. Tidak boleh menandai fitur `done` hanya karena halaman/tombol tersedia.


## Referensi UI (baru v4)

- `08_UI_UX.md` kini memuat **20 screenshot asli** sebagai gambar Markdown per halaman.
- `16_UI_REFERENCE_CATALOG.md` memetakan setiap screenshot ke fitur dan catatan revisi.
- `17_UI_IMPLEMENTATION_GUIDE.md` menyediakan 16 acceptance checks visual/behavior.
- `assets/screenshots/` menyimpan gambar yang ditautkan secara relatif; jangan memindah file sendiri.
- Screenshot F01–F10 tersedia; F11–F18 ditentukan oleh spesifikasi teks, belum memiliki screenshot langsung.
