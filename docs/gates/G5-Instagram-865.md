# G5 · Percobaan Instagram Feed #865

1 Januari 2027, VPS development. Siap untuk pemeriksaan operator. Pengiriman nyata belum diuji. Auto-publish OFF. Belum ada persetujuan kirim, target permanen, unggahan ke Meta atau posting. Ruang lingkup terbatas pada Radar #865 revisi 32, satu akun Instagram dan satu carousel.

## Alur operator

1. Masuk sebagai Admin. Buka Antrean Berita, Disetujui, lalu Pratinjau Instagram pada #865. Tautan langsung di https://app.guardianofnight.my.id/publikasi/instagram/865.
2. Periksa kelima slide, urutan, caption dan tagar. Caption masih menyebut belum ada verifikasi independen. Jika belum yakin atas fakta atau hak gambar, hentikan proses di sini.
3. Pilih akun, centang pernyataan pemeriksaan dan pilih Lanjut ke konfirmasi. Batal atau Escape menutup dialog tanpa mengirim.
4. Hanya jika sudah menyetujui posting nyata, ketik frasa yang diminta dan tekan Terbitkan sekarang. Tombol ini mengizinkan satu kiriman Instagram nyata. Pengiriman diproses oleh worker setelah konfirmasi. Tidak ada penjadwalan otomatis berita lain.
5. Tunggu status akhir. Jika status belum pasti, cek langsung pada akun Instagram. Jangan mencoba ulang melalui API, menghapus target, atau memicu ulang permintaan kirim.

## Perubahan dan batas akses

- Migrasi development 2027_01_01_000010_create_publish_targets, batch 7. Satu target per revisi, akun dan operasi dengan kunci unik serta pemeriksaan ulang di bawah kunci baris revisi. Waktu konfirmasi dan polling menyertakan zona waktu eksplisit. Zona waktu PostgreSQL dan Laravel berbeda.
- InstagramEdition memeriksa revisi aktif, hasil QA, persetujuan manusia, hak gambar, digest master dan berkas privat. Renderer Canvas dalam sandbox menata ulang teks dan foto untuk lima JPEG baru 1080×1350. Master 1080×1920 tidak diubah. Digest kiriman mengikat caption, tagar, urutan gambar, akun dan grant. Perubahan memblokir konfirmasi lama.
- Hanya Admin aktif di development dapat membuka gambar dan mengonfirmasi. Route POST memerlukan sesi, CSRF, hak akses, konfirmasi tertulis dan pemeriksaan ulang. Antrean Redis hanya membawa ID target. Worker memeriksa kembali izin Admin dan akun. Tidak ada akses agen ke OAuth.
- Scheduler memeriksa permintaan yang sudah dikonfirmasi tiap menit. Sebelum pengiriman, worker memeriksa identitas dan kuota saat ini. Konfirmasi lebih dari 15 menit ditahan. Setelah lima gambar siap, sistem membuat satu carousel. Permintaan kirim hanya sekali. Bila hasil tidak pasti, sistem membaca status container maksimal lima kali. Status yang belum jelas ditahan untuk pemeriksaan manusia.
- Mengikuti [panduan penerbitan resmi Meta](https://developers.facebook.com/documentation/instagram-platform/content-publishing). Gambar untuk Meta perlu dapat diambil melalui HTTPS. Situs informasi hanya melayani JPEG dengan nama acak dan masa berlaku maksimal 15 menit. File sementara berada di luar web root, tanpa cache atau indeks. Pembersihan berkala menghapus file kedaluwarsa. Jalur ini tidak meneruskan permintaan ke Laravel. Pratinjau dan master tetap privat.
- Tanpa perubahan DNS, firewall, secret, layanan PostgreSQL maupun Redis. Situs informasi dan worker dimuat ulang saat idle. Tidak ada perubahan gateway Hermes.

## Bukti uji

- Konfigurasi diperiksa dengan frankenphp validate. Pemeriksaan curl dengan fixture JPEG sintetis melalui loopback dan HTTPS Cloudflare menghasilkan 200 dengan byte identik. File kedaluwarsa, jalur salah dan akses langsung ke skrip menghasilkan 404. HEAD mengembalikan image/jpeg dan no-store. Fixture dibersihkan. Tidak ada gambar #865 di jalur sementara.
- Pemeriksaan resmi GET identitas dan kuota melalui koneksi Instagram yang ada lulus. Tidak membuat container atau memanggil media_publish ke Meta. Hasil hanya berlaku saat diperiksa.
- php -l, node --check, git diff --check, php artisan migrate --pretend, migrate dan migrate:status dengan path khusus, php artisan route:list --path=publikasi dan php artisan schedule:list lulus. Tiga route dan scheduler instagram-manual-confirmed terdaftar. systemctl --user is-active menunjukkan web, situs informasi, worker dan scheduler aktif.
- tests/G5/instagram.php dijalankan melalui bootstrap CLI Laravel dengan assertion aktif. HTTP eksternal diblokir, Graph dan URL media diganti fixture, transaksi dibatalkan. Tujuh skenario lulus untuk sukses simulasi, timeout terkonfirmasi, media gagal, kuota habis, konfirmasi kedaluwarsa, digest berubah, dan hasil tetap tidak diketahui. Penolakan konfirmasi salah, nonaktif, akun salah, duplikat serta hash slide salah juga lulus. Nol target tersimpan. Simulasi awal menemukan selisih zona waktu, lalu diuji ulang setelah perbaikan.
- npm run build lulus. Vite memperingatkan ukuran bundle sekitar 519 kB sebelum kompresi. node tests/Browser/instagram.cjs dan queue-recovery.cjs dijalankan dengan Chromium terisolasi, fixture lokal dan route tiruan. Lebar 320, 390, 768 dan 1366 lulus. Navigasi panah dan thumbnail, syarat melihat lima slide, pilihan akun, checkbox, Enter, Escape, Batal, frasa salah, satu POST tiruan, status tertahan dan tampilan tanpa akun teruji. Tidak ada overflow horizontal atau error konsol.
- Probe origin /up dan aset JS menghasilkan 200. Pratinjau dan slide tanpa login menghasilkan 302. Cloudflare Access mengarahkan kunjungan anonim ke autentikasi. Uji GET router Laravel dengan sesi admin sementara di memori, versi Inertia aktif dan PostgreSQL baca saja menghasilkan 200 untuk pratinjau serta lima JPEG privat. Tautan antrean sesuai. Tidak ada login pengguna yang diambil alih. Akses dari perangkat operator belum diuji.

## Rollback

Hentikan penerimaan konfirmasi baru dan periksa target aktif terlebih dahulu. Jika ada permintaan dalam perjalanan, rekonsiliasi status Instagram sebelum perubahan. Pertahankan riwayat, revisi dan aset. Cadangan privat g5.e9wd189k/backup berisi manifest, route, penyedia aplikasi, sumber UI lama, renderer dan Caddyfile informasi. Pulihkan berkas lama serta manifest saat idle, keluarkan kelas dan halaman baru dari rilis, lalu muat ulang worker dan situs informasi. Biarkan tabel target tetap ada jika pernah digunakan. Jangan hapus riwayat atau mengulang POST. Periksa kembali /up, autentikasi, halaman informasi dan status layanan.
