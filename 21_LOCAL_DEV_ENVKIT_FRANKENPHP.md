> **ADDENDUM V6.2 — keputusan terbaru (17 Desember 2026):** **8 role Hermes** (5 lama + Trend Research `last30days`, Instagram Strategist `instagram-agent-skill` yang diadaptasi, dan Humanizer ID sebagai agent tersendiri). Urutan pipeline mengacu pada `29_EIGHT_AGENT_CONTENT_PIPELINE.md`; instalasi skill dan keamanan `30_EXTERNAL_SKILLS_INTEGRATION.md`; skema dan uji `31_AGENT_CONTRACTS_AND_TESTS.md`. OAuth tetap G2/P2 wajib sebelum RSS/AI G3–G4; PostgreSQL+Redis sejak P1; Windows tanpa Horizon; master JPG 1080×1920 9:16; Python 3.12 adalah preferensi bersyarat dan harus lolos compatibility gate.

# Environment Development — Windows + EnvKit + FrankenPHP

**Status:** rancangan bootstrap. Pengguna menyediakan akses PostgreSQL, Redis dan layanan terkait di EnvKit; dokumen ini **tidak** berisi kredensial sebenarnya.

## Pembagian proses

| Proses | Dijalankan oleh | Catatan |
|---|---|---|
| HTTP Laravel | FrankenPHP dari EnvKit | Tidak mengaktifkan Nginx maupun PHP-FPM ekstra. Verifikasi PHP yang dipakai FrankenPHP vs CLI. |
| Backend | Laravel 13 + PHP 8.5 | Periksa extension `pdo_pgsql`, `pgsql`, `redis`, `openssl`, `mbstring`, `fileinfo`, `intl` sesuai dependensi. |
| Frontend build | Node.js/Vite | React + Inertia + Tailwind, hot reload dev. |
| Database | PostgreSQL EnvKit | Pemilik proyek mengisi `.env` lokal. |
| Redis | Redis EnvKit | Queue/cache/lock. Port loopback/private; jangan expose publik. |
| Queue processing | `php artisan queue:work redis` | Worker **terpisah** dari FrankenPHP, berjalan di Windows; Horizon tidak dipakai. |
| Scheduled tasks | `php artisan schedule:work` (dev) | Jangan menjalankan scheduler ganda. |
| Rendering | Chromium/Playwright worker, bila telah diimplementasikan | Proses terpisah, batasi concurrency dan cek dependensi Windows. |
| Hermes, 9Router, Laya | Layanan AI sesuai dukungan OS | Jangan asumsikan runtime Linux dapat dijalankan native di Windows; siapkan adapter/remote dev bila dibutuhkan dan disetujui. |
| File media | disk `local` dalam `storage/app/private` | Hasil JPG review/private default; publikasi sementara memakai URL yang aman. |

## Prosedur awal Codex (audit read-only)

1. Pastikan proyek berada di folder Windows yang diinginkan pemilik dan EnvKit mengenali aplikasi.
2. Periksa versi dengan `php -v`, `composer --version`, `node --version`, `php -m`; periksa PHP versi aktual pada request FrankenPHP (bukan hanya CLI).
3. Baca `.env` lokal **tanpa pernah menampilkannya di output**, catat hanya nama variable yang ada/kosong.
4. Uji TCP/driver koneksi PostgreSQL dan Redis dari Laravel tanpa menuliskan detail rahasia.
5. Jangan menjalankan `migrate:fresh`, `db:wipe`, `redis-cli FLUSHALL`, mengganti `APP_KEY`, atau menghapus folder storage.
6. Periksa proses queue:work Redis dan Scheduler, jangan memulai dua proses identik; Horizon tidak berjalan pada Windows native.
7. Untuk OAuth, cek kebutuhan URI HTTPS yang benar-benar diterima provider. Jika `*.test` tidak valid, rencanakan domain/tunnel aman sebelum live flow.

## Konfigurasi aman

Copy `config/.env.ai-newsroom.example` menjadi `.env` **hanya jika `.env` belum ada**; untuk proyek yang sudah ada, lakukan merge manual. Gunakan nilai dari EnvKit yang ditetapkan pengguna; angka host/port dalam template adalah contoh, bukan fakta server.

```dotenv
APP_ENV=local
APP_DEBUG=true
DB_CONNECTION=pgsql
QUEUE_CONNECTION=redis
CACHE_STORE=redis
SESSION_DRIVER=database
FILESYSTEM_DISK=local
REDIS_CLIENT=phpredis
```

Rekomendasi initial queue: `feeds`, `agents`, `render`, `publish`, `analytics`, `maintenance`; Pada Windows jalankan `queue:work` per queue bila diperlukan; Horizon hanya opsional untuk Linux kompatibel. `render` dimulai pada concurrency 1. Job posting wajib idempotent. Jangan jalankan publishing asli pada fase OAuth-only.

## Local URLs dan callback

- `APP_URL` harus sesuai URL aplikasi yang benar-benar dilayani FrankenPHP di EnvKit.
- Pengalihan OAuth (redirect URI) harus HTTPS, presisi (scheme+host+path), dan terdaftar pada developer dashboard. `localhost`/domain `.test` tidak selalu diterima oleh platform.
- Jika memakai tunnel, amankan akses dan pastikan callback yang terdaftar konsisten; jangan mengandalkan URL sementara yang berubah tanpa memperbarui provider config.

## Windows → production boundary

- Local development **tidak menuntut** Ubuntu VPS hidup sekarang.
- Production direncanakan pada Ubuntu VPS tanpa Docker; FrankenPHP dapat dipakai untuk konsistensi **jika kompatibel setelah diuji**.
- Gunakan kredensial, DB, Redis, key enkripsi, dan disk yang berbeda dari development.
- Data lokal tidak otomatis ikut saat deploy; rencanakan migration dan upload aset yang memang diizinkan.

## Windows v6.1 final
FrankenPHP web PHP dan CLI PHP diverifikasi terpisah. PostgreSQL dan Redis disediakan pengguna melalui EnvKit. Windows menjalankan `php artisan queue:work redis --queue=oauth,default --sleep=1 --tries=3`; **tidak menjalankan `php artisan horizon`**. Scheduler sebagai proses berbeda sesuai kontrol EnvKit. G0 menyediakan callback HTTPS publik tetap, bukan semata `*.test` lokal. Lihat `25_HTTPS_OAUTH_WINDOWS.md`.



**Catatan v6.2:** penambahan 3 agent dan skill tidak mengubah gate OAuth G2, credentials backend-only, Redis sejak P1, no Horizon pada Windows, atau kontrak renderer master 9:16. Detail pipeline pada `29_EIGHT_AGENT_CONTENT_PIPELINE.md`.
