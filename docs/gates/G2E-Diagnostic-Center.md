# G2E | Diagnostic Center | 23 Desember 2026

Di Integrasi, pilih platform dan akun. Uji koneksi membaca identitas melalui penyedia aktif. Facebook Pages turut memeriksa akses ke Halaman. Tidak ada penyimpanan ulang akun, perpanjangan akses atau pengiriman konten. Hasil berlaku pada waktu pemeriksaan. Konfirmasi izin publikasi dan App Review tetap terpisah.

Uji callback HTTPS memanggil jalur tetap tanpa parameter dan tanpa mengikuti pengalihan. Respons yang diterima harus HTTP 400 dengan isi Invalid callback, Cache-Control no-store, tanpa Location dan Set-Cookie. Bila gagal, periksa listener dan tunnel. Uji ini tidak mengonfirmasi registrasi URI developer. Pemantauan terjadwal tetap independen.

Akses mengikuti view-system. Batas gabungan 12 permintaan per menit per pengguna dan kunci 120 detik per sasaran. Audit menyimpan pelaku dan hasil ringkas. Riwayat dan laporan menampilkan maksimal 20 hasil terbaru, tanpa nama pelaku, nama akun, kredensial atau isi respons penyedia. Laporan JSON mengandung nomor akun internal, waktu Unix dalam detik, durasi milidetik dan status lokal. Simpan secara internal.

## QA
- Tes awal rute 404. Regresi node tests/run-g1.mjs lulus 62 tes, 1700 asersi, Redis, antrean dan scheduler terisolasi.
- Simulasi Threads mencakup identitas cocok, kegagalan API, akun tidak berubah, kedaluwarsa tanpa panggilan, platform keliru, penolakan TikTok dan penyaringan ekspor.
- Simulasi HTTPS mencakup penolakan redirect, respons valid, kunci bersamaan dan pembatasan 429. Hak akses diuji pada tiga peran nonadmin.
- npm run build dan cache rute lulus. Empat rute integrasi terdaftar.
- G2 terbuka. Uji langsung tiap akun dan callback masih perlu dilakukan operator. TikTok ditunda. G3 tertahan.

## Antislop DURING
- Arah visual mengikuti Integration Center dengan tipografi redaksi, aksen hijau untuk sukses dan batas tipis. ENERGY 2, RHYTHM 2, MOTION 1. Tidak menambah animasi, ikon dekoratif atau aset eksternal.
- Kontrol berlabel, status teks, tombol nonaktif saat kosong atau sibuk. Hasil menyebut akun atau platform, waktu WIB dan tindakan jika gagal.
- Edge melalui node tests/run-g1.mjs --integration-browser. Enter membuka riwayat kosong. Unduhan JSON berhasil. Ubah platform, pilih akun kedua, klik Uji koneksi, periksa riwayat dan klik Uji callback HTTPS untuk simulasi respons gagal. Filter, rincian dan navigasi lama tetap berfungsi.
- Lulus pada lebar 320, 375, 768, 1024 dan 1366 piksel. Tidak ada luapan horizontal, masalah ukuran kontrol yang diperiksa, temuan axe atau galat browser. Pengujian otomatis memakai data sintetis.
