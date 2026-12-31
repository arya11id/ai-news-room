# VPS-02 — preflight read-only

Tanggal: 26 Desember 2026.

## Tujuan

Memeriksa prasyarat VPS-02 (dependency aplikasi) tanpa memasang paket, menjalankan Composer install, mengubah service, atau membuka `.env`.

## Hasil

- Repo berada pada branch `main`, HEAD `06837e2c92392f76547e1260ad958a2b6035a613`, sama dengan checkout yang dicatat VPS-01. Worktree memiliki catatan audit/deployment/memori lokal belum dikomit; dipertahankan.
- PHP CLI 8.5.14. Ekstensi yang teramati: curl, fileinfo, intl, mbstring, openssl, pdo_pgsql, pgsql, redis, sodium, xml, zip.
- Node.js v26.15.1 dan npm 11.21.3.
- `composer` belum tersedia di PATH. `apt-cache policy` menampilkan kandidat distro 2.7.1-2; paket belum dipasang. Dengan demikian `composer validate` dan `composer check-platform-reqs` tidak dapat dijalankan.
- `composer.lock` dapat dibaca sebagai JSON: 76 paket runtime dan 29 dev; PHP `^8.5`; Laravel 13.48.0, Inertia Laravel 3.8.0, Predis 3.8.1. Ini hanya inspeksi lockfile, bukan validasi Composer.
- `vendor/`, `node_modules/`, dan `public/build/manifest.json` tidak ada. Root filesystem menunjukkan 67 GiB tersedia.
- PostgreSQL dan Redis aktif; PostgreSQL listener loopback 5432, Redis loopback 6379. FrankenPHP inactive dan disabled; port 80/443 tidak listen. SSH tetap listen pada port 22 IPv4/IPv6.
- `git diff --check` selesai tanpa temuan.

## Keputusan dan blocker

Preflight tidak mengubah host dan tidak menutup VPS-02. Kandidat Composer dari cache indeks APT bukan persetujuan instalasi atau bukti bahwa instalasi dari sumber tersebut telah disetujui. Rencana migrasi masih mensyaratkan release commit yang disetujui serta backup/restore sebelum perubahan paket. APP_KEY produksi, rekonsiliasi schema, dan bukti backup/restore tetap blocker untuk tahapan aplikasi berikutnya.

## Batas bukti

Pembacaan dilakukan pada host sesi ini; status layanan/ruang adalah snapshot saat pemeriksaan. Tidak memverifikasi paket Composer atau dependency dari jaringan, tidak menguji aplikasi, DB connection Laravel, backup, restore, schema, OAuth, worker, scheduler, atau TLS publik. Tidak membaca nilai `.env`.

## Langkah berikutnya

Tentukan commit release yang akan dipasang dan siapkan bukti backup/restore yang tervalidasi. Setelah prasyarat tersebut ada dan tahap konkret disetujui, pasang Composer/dependency sesuai lockfile dalam release candidate; lalu rekam `composer validate`, `composer install` non-interaktif berbasis lockfile, dan `composer check-platform-reqs`. Jangan arahkan release ke database utama atau mengaktifkan FrankenPHP pada tahap ini.
