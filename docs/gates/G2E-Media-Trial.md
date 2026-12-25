# G2E | Persiapan uji media Meta

Pada 23 Desember 2026, operator meminta alur memilih media untuk posting nyata ke Instagram, Threads dan Facebook Pages. Pengiriman nyata akan dilakukan setelah memilih media dan meminta persetujuan manusia. Operator memilih menyiapkan fitur terlebih dahulu dan memperbarui izin Meta kemudian.

## Yang tersedia sekarang

- Dashboard menyimpan JPG, PNG atau WebP hingga 5 MB pada disk lokal privat. Pengguna berizin dapat membuka Uji media sosial.
- Halaman uji menampilkan pratinjau gambar hanya untuk pemilik, memilih maksimal satu akun per platform dan meminta pemeriksaan server. Endpoint hanya mengembalikan ukuran, tipe gambar dan status izin yang aman. Tidak mengirim token atau media ke Meta.
- Pemeriksaan menerima JPG dan PNG. WebP yang tersimpan ditolak untuk alur uji ini. Tidak ada crop atau perubahan pada gambar master.
- Akses halaman dan pratinjau mengikuti kebijakan media privat dan izin melihat akun sosial. Permintaan dibatasi 12 per menit.

## Batas publikasi nyata

Tidak ada tombol atau endpoint posting yang aktif. Pemeriksaan akun aktual menemukan Instagram dan Threads belum mempunyai izin posting. Facebook Pages mencatat izin posting tetapi masih berstatus unverified. Aplikasi utama belum mempunyai jalur media publik sementara yang aman untuk Instagram dan Threads, yang menggunakan URL gambar pada alur pembuatan media. Jangan mempublikasikan berkas dari disk privat atau mengubah listener OAuth tanpa desain dan pengujian keamanan.

Sebelum posting nyata, tambahkan izin resmi yang diperlukan pada Meta, hubungkan ulang akun yang terpengaruh, verifikasi tugas Halaman, siapkan URL media HTTPS sementara dengan kontrol akses dan masa berlaku, lalu bangun adapter API resmi. Setiap tindakan publikasi perlu pratinjau konten, target akun, persetujuan eksplisit, kunci idempotensi, pencatatan respons dan penanganan hasil tak pasti tanpa retry otomatis.

Pengujian API langsung belum dilakukan. G2 tetap terbuka. G3 tidak dimulai.

## QA yang dijalankan

- `npm.cmd run build` lulus untuk React, TypeScript dan aset produksi.
- `node tests/run-g1.mjs` lulus 63 tes dengan 1.717 asersi setelah penyesuaian asersi header privat. Redis, antrean dan scheduler terisolasi ikut lulus.
- `node tests/run-g1.mjs --social` lulus 40 tes dengan 1.367 asersi. Tes memilih gambar 1080×1920 dan akun Threads tiruan, menerima status permission_missing serta membuktikan tidak ada panggilan tambahan ke Meta.
- `php artisan route:cache` lulus dan kedua rute media-trial tercatat.
