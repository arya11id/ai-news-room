# Pusat Notifikasi OAuth

Pengguna aktif dengan izin social.view dapat membuka /notifications. Hak akses diperiksa di server pada daftar, jumlah dan setiap aksi baca. Lonceng menghitung peringatan aktif yang belum dibaca oleh pengguna tersebut. Membuka daftar tidak menandai entri sebagai dibaca. Tombol baca semua berlaku lintas halaman sampai ID terakhir saat daftar dimuat.

Scheduler newsroom-oauth-alerts menggunakan status lokal Akun Sosial setiap menit. Satu peringatan aktif per akun dilindungi indeks unik PostgreSQL dan transaksi. Perubahan jenis peringatan mengakhiri entri lama dan menghasilkan entri baru. Hilangnya kondisi peringatan juga mengakhiri entri. Selesai berarti peringatan sudah tidak berlaku, termasuk saat koneksi sengaja diputus. Riwayat dimulai sejak fitur diaktifkan. Kejadian singkat di antara dua pemeriksaan bisa terlewat.

Browser memperbarui indikator setiap 60 detik selama tab aktif. Daftar menampilkan 20 entri per halaman dengan waktu WIB. Akses token tidak diperlukan. Nama akun diambil dari akun saat ini. Status baca disimpan di oauth_alert_reads, terpisah dari oauth_alerts.

## Pemasangan

Pada basis data baru, terapkan migrasi 2026_12_21_000005_create_oauth_alerts.php setelah tabel G2. Jika rute sudah di-cache, bangun kembali cache rute. Pastikan scheduler G1 aktif. Tidak ada layanan tambahan.

## QA

Uji PostgreSQL memeriksa deduplikasi, riwayat, eskalasi, izin, pemisahan status antaradmin dan batas waktu baca massal berdasarkan ID. Uji Edge menggunakan data sintetis pada 375 dan 1366 piksel. Halaman Akun Sosial diuji ulang pada 320, 375, 768, 1024 dan 1366 piksel. Kontrol minimal 44 piksel dan label aksesibel. Tidak ada perubahan izin OAuth atau publikasi.
