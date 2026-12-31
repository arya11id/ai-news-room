# Instalasi runtime VPS

25 Desember 2026. Tujuan: memasang PostgreSQL 18, PHP 8.5, Redis, FrankenPHP dan Node.js pada Ubuntu 24.04 VPS sesuai permintaan operator.

## Perubahan dan hasil

- PostgreSQL 18.7 dipasang dari repository resmi PGDG dengan fingerprint key cocok dengan publikasi PostgreSQL. Package membuat cluster baru `18/main`, mengaktifkan service, dan listen hanya pada localhost. `pg_isready` lulus. Tidak membuat database atau role aplikasi.
- Redis 7.0.15 dipasang dari repository Ubuntu, service aktif, loopback-only; `redis-cli ping` menghasilkan `PONG`. Tidak mengubah konfigurasi/credential.
- Node.js 26.15.1 LTS/npm 11.21.3 dipasang dari archive resmi. Kunci penanda release diverifikasi, signed checksum manifest GPG lulus, dan SHA-256 archive cocok. Archive berada di `/opt`; `/usr/local/bin` menunjuk versi ini. Paket Node 18 Ubuntu tetap ada.
- GitHub CLI 2.45.0 dipasang untuk verifikasi artefak. Versi distro ini tidak memiliki subcommand `gh attestation verify`.
- Setelah operator menyetujui repository, FrankenPHP `1.14.3+php85-1` dan PHP ZTS CLI/runtime `8.5.14` dipasang. Key dari URL repo yang ditunjuk dokumentasi FrankenPHP memiliki fingerprint `71531E1582BE72B3E0479B8BC290E47D98B7D254`; signature metadata InRelease lulus. Ekstensi PDO PostgreSQL, pgsql, Redis, intl, curl, fileinfo, zip, plus modul dasar tersedia.
- Package post-install otomatis mengaktifkan dan menjalankan FrankenPHP dengan listener `*:80`. Saat terdeteksi, service segera dihentikan dan autostart dimatikan. Port 80/443 kini tidak listen. Aplikasi belum dikonfigurasi atau disajikan; karena firewall host menerima koneksi, keterjangkauan eksternal selama jendela singkat tidak dapat dipastikan. Binary/runtime tetap terpasang.

## Verifikasi, batas bukti, dan dampak

`pg_isready` menerima koneksi; `psql` lokal menunjukkan PostgreSQL 18.7 dan `listen_addresses=localhost`. Redis menjawab `PONG` dan listen pada loopback. Node/npm tampil pada versi yang dituju. PHP CLI dan runtime FrankenPHP menunjukkan 8.5.14. Tes HTTP sementara hanya pada `127.0.0.1:18080` menghasilkan 200 dan melaporkan PHP 8.5.14 dengan seluruh modul yang diperlukan. Subcommand `frankenphp php-cli` tidak tersedia dengan PHP 8.5 pada paket ini; CLI PHP terpisah tetap berfungsi. Tidak menjalankan tes aplikasi, migrasi, pembuatan role/database, queue, scheduler, HTTPS, OAuth atau backup/restore. Firewall dan DNS tidak berubah.

Cluster PostgreSQL baru belum berisi data aplikasi. Package setup memulai PostgreSQL dan Redis; sebelumnya unit kedua service tidak ada, jadi tidak ada service data lama yang diganti. Pastikan cluster belum menerima data sebelum rollback paket. Prosedur rinci ada di `docs/audit/VPS_STACK_INSTALL_AUDIT.md`.

Percobaan checksum Node pertama gagal karena nama sementara archive berbeda dari nama dalam manifest; setelah digest manifest dipetakan ke nama file sementara, pemeriksaan lulus. Tidak ada file aplikasi atau data rusak akibat kegagalan itu.

## Langkah berikutnya

Langkah berikutnya: siapkan rencana HTTPS/reverse proxy yang disetujui sebelum mengaktifkan FrankenPHP. Composer belum dipasang. Database aplikasi, role, migrasi, storage, worker, scheduler, OAuth, firewall dan DNS tetap di luar perubahan ini.
