# G2B Threads

## Bukti koneksi nyata 21 Desember 2026

Satu profil terhubung pukul 21.08.10 WIB dan terverifikasi lewat aksi Verifikasi pukul 21.08.17 WIB. Callback diproses pukul 21.07.59 WIB. Status connected_limited dengan cakupan lokal threads_basic dan grant aktif. Auto-publish nonaktif. Kedua catatan koneksi Instagram mempertahankan waktu verifikasi semula.

Aktivasi disetujui operator. Operator mengisi callback di Meta. Laravel membaca THREADS_APP_SECRET terbaru setelah nama lama yang hanya berbeda kapitalisasi dipindahkan ke THREADS_LEGACY_APP_SECRET. Jangan memakai kedua variasi kapitalisasi sekaligus di Windows. Cache konfigurasi diperbarui. Proses listener khusus 18081 telah diganti dan tugas berjalan. Pemeriksaan ulang lulus 54 tes lokal dan 8 tes HTTPS.

Token pertama dijadwalkan kedaluwarsa 19 Februari 2027 pukul 21.08 WIB. Batas grant lokal konservatif 21 Maret 2027. Jadwal newsroom-threads-refresh terdaftar. Pengujian refresh langsung menunggu usia token 24 jam. Operator menunda profil kedua. Sign-off lengkap tetap terbuka dan tidak ada publikasi.

## Lingkup 21 Desember 2026

Laravel membaca ID dan secret Threads dari konfigurasi lokal. Provider hanya meminta `threads_basic`. Alur menggunakan kode otorisasi, pertukaran token jangka panjang dan pengecekan identitas melalui profil. Referensi [koleksi Threads resmi Meta](https://www.postman.com/meta/threads/documentation/dht3nzz/threads-api) dan [desain proyek](../../integrations/social/THREADS_OAUTH.md).

Callback `/oauth/threads/callback` memakai tiket terpisah selama 60 detik. Pilihan akun terenkripsi berlaku lima menit. Aplikasi memeriksa identitas saat menghubungkan ulang dan memperbarui akses. Simpan akun kedua secara terpisah. Publikasi tetap nonaktif.

Token memakai waktu kedaluwarsa dari provider. Batas otorisasi lokal konservatif 90 hari sejak koneksi, tanpa mengasumsikan perpanjangan izin saat refresh. Tombol pembaruan tersedia setelah 24 jam. Scheduler pukul 09.15 zona aplikasi mengirim ID akun yang jatuh tempo dalam 14 hari ke Redis default. Worker memeriksa ulang status, identitas dan batas waktu di bawah kunci per akun. Kegagalan sementara ditinjau ulang pada putaran harian. Periksa worker setelah peluncuran karena proses lama dapat memuat konfigurasi terdahulu.

## Bukti terisolasi

- `node tests/run-g1.mjs --social` lulus 9 tes, 256 asersi pada PHP CLI 8.5.13 dan PostgreSQL ai_newsroom_g1_test. HTTP Meta disimulasikan. Termasuk dua akun, isolasi platform, penolakan replay, izin pengguna, pembaruan dan batas grant.
- `npm.cmd run build` lulus. `node tests/run-g1.mjs --social-browser` lulus pada FrankenPHP 8.5.11. Edge menguji daftar sintetis pada 320, 375, 768, 1024 dan 1366 piksel. Pencarian dan batal putus diuji pada dua sesi browser. Tidak ada pelanggaran axe yang terdeteksi.
- `php artisan route:cache` memuat delapan rute Threads. Validasi Caddyfile lulus. `node tests/G0/listener.mjs` lulus 54 pemeriksaan pada proses yang berjalan. Pemeriksaan penolakan callback kosong tidak membuktikan pertukaran kode.

## Aktivasi dan pemulihan

Pastikan produk Threads memiliki URI tepat yang dibentuk dari SOCIAL_OAUTH_PUBLIC_BASE_URL dan path callback, dengan akses tester yang diperlukan. Aktifkan THREADS_ENABLED dan muat ulang tugas AI Newsroom G0 Callback setelah persetujuan. Ulangi tes listener dan HTTPS. Hubungkan dua profil yang berbeda, simpan dan verifikasi masing-masing. Pastikan profil pertama tidak berubah. Uji refresh setelah memenuhi usia minimum. Sign-off G2B menunggu bukti langsung ini.

Untuk menonaktifkan koneksi baru, set THREADS_ENABLED=false dan pastikan runtime membaca ulang pengaturan. Pertahankan database, APP_KEY dan konfigurasi Instagram. Jangan mencabut izin atau menghapus akun sebagai bagian rollback.
