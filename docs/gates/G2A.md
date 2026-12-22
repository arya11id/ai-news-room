# G2A Instagram

## Unified Login untuk ige-news

Dashboard menyatakan login Instagram lama tidak tersedia untuk aplikasi baru ini. INSTAGRAM_ENABLED=true dengan INSTAGRAM_UNIFIED_CONFIG_ID memilih UnifiedLoginProvider sebelum InstagramLoginProvider. Gunakan ID dan secret induk Meta untuk aplikasi yang memiliki konfigurasi tersebut. Pertahankan callback Instagram. URL dialog Facebook memakai prompt=login untuk memilih Instagram. Portofolio bisnis diperlukan, Page tidak diperlukan. Dashboard mengunci instagram_basic dan instagram_manage_messages. Kode hanya membaca identitas bisnis dan daftar profil yang dibagikan melalui me/assigned_instagram_accounts. Tidak ada akses pesan atau publikasi. Token sistem tanpa tanggal berakhir disimpan dengan expiry kosong dan tetap dapat dicabut.

Parameter URL dari dashboard selain state cocok dengan Laravel. State dibuat per sesi. Pengujian lokal lulus 12 tes, 309 asersi, build dan 54 pemeriksaan listener. Uji langsung menunggu persetujuan login operator. [Panduan Meta](https://developers.facebook.com/documentation/instagram-platform/instagram-api-with-unified-login/get-started).

## Login langsung Instagram

Jika INSTAGRAM_ENABLED=true, Laravel memilih InstagramLoginProvider. Gunakan INSTAGRAM_APP_ID dan INSTAGRAM_APP_SECRET dari penyiapan Instagram Login serta INSTAGRAM_REDIRECT_URI yang sama persis dengan SOCIAL_OAUTH_PUBLIC_BASE_URL diikuti /oauth/instagram/callback. Perbarui cache dengan `php artisan config:cache` setelah mengedit konfigurasi lokal. Konfigurasi yang tidak lengkap saat mode langsung aktif memblokir login. Mode lama tersedia lewat INSTAGRAM_ENABLED=false dan pengaturan META_* sebelumnya.

Koneksi langsung meminta instagram_business_basic untuk profil. Provider lama dan baru memiliki registrasi serta tiket terpisah. Akun lama tetap tersimpan. Pengujian lokal memakai respons tiruan, tanpa bukti penerimaan kredensial langsung oleh Instagram. Threads memeriksa THREADS_REDIRECT_URI jika terisi.

## 21 Desember 2026

Satu akun nyata terhubung pukul 14.47.55 WIB dan terverifikasi pukul 14.48.03 WIB. Status connected_limited dan waktu verifikasi sama sebelum serta sesudah pengujian. Publikasi nonaktif. Tidak ada pemutusan atau otorisasi ulang terhadap akun operator.

QA lokal lulus. Lima tes Instagram mencakup dua akun, verifikasi, reconnect, pemutusan terisolasi, izin, penolakan tiket kedaluwarsa, pengikatan sesi dan enkripsi. Runner gabungan dengan Threads lulus 9 tes dan 256 asersi. Edge dengan data tampilan sintetis menguji daftar terisi, pencarian, pembatalan pemutusan dan axe pada alur yang dijelaskan di G2B.md. Callback lintas host menggunakan fixture HTTP di tes Laravel. Pengujian dua akun Instagram nyata dan hak publikasi belum dilakukan.

Catatan berikut merupakan riwayat sebelum koneksi nyata dan implementasi G2B.

Pembaruan runtime pada 20 Desember 2026. Tugas AI Newsroom G0 Callback memakai tools/windows/callback.ps1 yang menetapkan PHPRC ke php.ini FrankenPHP EnvKit. Konfigurasi EnvKit tidak diubah. Listener port 18081 meneruskan hanya GET Instagram yang lolos matcher ke Laravel. Display errors dinonaktifkan untuk listener ini. Platform lain tetap menolak callback secara statis. Sesudah perbaikan, 54 pemeriksaan lokal, delapan pemeriksaan HTTPS publik dan 22 tes backend dengan 336 asersi lulus. Aktivasi Instagram tetap nonaktif dan login nyata belum diuji. Pernyataan historis di bawah tentang listener statis Instagram telah digantikan oleh pembaruan ini.

Pembaruan 20 Desember 2026 menambahkan pembacaan konfigurasi Threads terpisah. Nama THREADS_APP_ID, THREADS_APP_NAME dan THREADS_APP_SECRET menjadi nama utama. Nama operator ID_aplikasi_Threads, Nama_tampilan_Threads dan Threads_APP_SECRET tetap didukung. Ketiga nilai terbaca di Laravel tanpa dicetak. THREADS_ENABLED tetap false karena adapter Threads belum tersedia. Ini hanya integrasi konfigurasi dan belum memenuhi P2B.

Pengambilan tiket callback kini dilindungi cache lock agar permintaan paralel tidak membaca tiket yang sama melalui operasi pull nonatomik. Regresi npm test lulus 22 tes dengan 336 asersi serta pemeriksaan Redis lock dan queue. Tidak ada perubahan UI dalam pembaruan ini.

Implementasi lokal memakai Facebook Login for Business sesuai aplikasi Meta yang tercatat pada G0. Threads dan Facebook Pages mengikuti P2B dan P2C. Status belum sign-off.

Halaman /social menyediakan daftar, pencarian, pilihan akun profesional, verifikasi, reconnect dan putus koneksi lokal. Token tidak dikirim melalui properti Inertia. Callback tanpa sesi mengembalikan tiket 60 detik yang terikat pengguna dan sesi asal. Pemilihan akun tersedia lima menit. State dikonsumsi dengan transaksi database. Koneksi disimpan sebagai connected_limited dan publikasi nonaktif.

Pengujian backend lulus 22 tes dengan 336 asersi. Build TypeScript dan Vite lulus. Uji mencakup dua akun independen, reconnect terarah, putus koneksi, penolakan izin, pembatalan, tiket kedaluwarsa dan respons tanpa token. Respons Meta pada tes merupakan fixture.

Aktivasi membutuhkan META_APP_ID, META_APP_SECRET, META_CONFIG_ID, META_GRAPH_API_VERSION, basis callback HTTPS dan allowlist host pada konfigurasi lokal. META_INSTAGRAM_ENABLED tetap false secara default. Versi Graph harus dipilih sesuai dashboard. UI harus memakai HTTPS dengan cookie host-only. Listener G0 saat ini tetap menolak callback sehingga login nyata belum tersedia.

Nama utama mengikuti konfigurasi operator. META_INSTAGRAM_CONFIG_ID dan META_GRAPH_VERSION tetap diterima sebagai nama lama jika nama utama tidak tersedia. Callback dibentuk dari SOCIAL_OAUTH_PUBLIC_BASE_URL dan path platform pada config/social.php. META_REDIRECT_URI tidak dibaca oleh adapter.

Sumber alur Instagram melalui Facebook tersedia pada [koleksi resmi Meta](https://www.postman.com/meta/instagram/documentation/6yqw8pt/instagram-api). Izin dasar yang diperiksa mencakup instagram_basic, pages_show_list dan pages_read_engagement. Tidak ada pengujian posting atau persetujuan App Review.

Pengujian Edge halaman kosong lulus pada 320, 375, 768, 1024 dan 1366 piksel. Navigasi Akun Sosial menuju halaman dengan pemberitahuan konfigurasi Meta. Runner selesai dengan kode 0 tanpa kesalahan browser atau pelanggaran axe terdeteksi. Interaksi akun terisi dan callback lintas host belum mendapat bukti browser. Delivery Gate antislop belum dinyatakan selesai. Arah desain mengikuti G1 dengan ENERGY 2, RHYTHM 2, MOTION 1. Warna limau menandai tindakan utama, Anton mempertahankan judul editorial dan DM Sans memudahkan pembacaan nama akun. Baris akun dipisahkan garis untuk pemindaian tanpa kartu dekoratif.
