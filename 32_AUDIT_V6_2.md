# Audit ulang dokumentasi AI Newsroom v6.2

**Tanggal:** 17 Desember 2026

## Hasil

- **8 logical role Hermes**, 5 lama + 3 baru: `trend-research`, `instagram-strategist`, `humanizer-id`.
- **G0-G2 OAuth-first tidak berubah**; G3 RSS; G4 memasang skills/agents dan render.
- **PostgreSQL + Redis dari P1; Windows EnvKit + FrankenPHP tanpa Horizon**.
- **56 tabel PostgreSQL dan 12 PHP reference migrations tetap** (8 agent via seeded records dalam `agent_definitions`).
- Master 5 JPG masing-masing 1080×1920 (9:16); untuk Instagram Feed turunan format kompatibel (misalnya 4:5).
- Skill `last30days` punya panduan Hermes namun `--force` hanya setelah review keamanan; `instagram-agent-skill` origin Claude dan perlu adaptasi/tes; Humanizer ID menjadi role mandiri.
- `fact-editorial` preflight dan final QA di dua titik; merevisi setelah Humanizer, sebelum render.
- Tidak ada script pihak ketiga yang dijalankan dan tidak ada klaim bahwa service/skill sudah terinstal.

## Status validasi statis

- eight_profiles: **True**
- 12_php_migrations: **True**
- no_broken_markdown_links: **True**
- oauth_first: **True**
- windows_no_horizon: **True**
- master_1080x1920: **True**
- 3_external_skill_docs: **True**
- migrations_php_syntax: **True**

- Markdown files: 46; broken local links: 0; roles: 8; PHP migrations: 12.
- Repo source terakhir diverifikasi via GitHub pada 17 Desember 2026; commit SHA harus di-pin oleh Codex sebelum install.

## Catatan terbuka

- **Tidak diuji di Windows/EnvKit pengguna**: instalasi Hermes, compatibility Python 3.12, kesesuaian format skill, token eksternal, OAuth, renderer, migrasi DB.
- `instagram-agent-skill` berasal dari Claude dan tidak boleh disebut siap jalan di Hermes tanpa porting dan uji.
- `last30days` dapat membaca browser cookies dalam setup opsional; instalasi harus review dan sumber research diberi batas/izin.
- Sebagian referensi historis dan changelog lama boleh menyebut 5 role sebagai catatan versi terdahulu; ketentuan implementasi v6.2 adalah 8 role sesuai registry.
