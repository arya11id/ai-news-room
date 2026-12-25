# Konkurensi OAuth dan log aktivitas · 22 Desember 2026

## Cakupan

Admin aktif di lingkungan local atau testing membuka /activity. Dashboard menampilkan tiga entri terbaru. Log menggabungkan social_connection_events dan audit_logs tanpa migrasi. Referensi S dan A membedakan ID asli kedua tabel. Untuk memeriksa pembaruan, pilih Threads dan rentang tanggal WIB, lalu lihat pelaku, status dan alasan. Entri Sistem memiliki actor_id kosong. Nama pengguna mengikuti data pengguna saat dibaca.

Tabel mencakup otorisasi, koneksi, verifikasi, putus, refresh, perubahan tim, cadangan, serta sesi masuk dan keluar yang berhasil. Permintaan ekspor dicatat saat diminta, bukan bukti berkas diterima. Riwayat hanya tersedia untuk kejadian yang pernah dicatat. Tidak ada rekonstruksi kejadian masa lalu, termasuk percobaan refresh dini sebelum fitur ini tersedia. Aplikasi tidak menyediakan rute edit atau hapus log. Administrator PostgreSQL tetap dapat mengubah database. Tidak ada klaim penyimpanan antimanipulasi.

Ekspor CSV dibatasi enam permintaan per menit dan menggunakan filter yang telah diterapkan untuk seluruh halaman. UI dan CSV memakai daftar jenis kejadian dan alasan yang diizinkan, tanpa payload, IP, metadata mentah atau token. Nama pelaku dan ID internal adalah data terbatas. Simpan CSV sesuai kebijakan internal. Ekspor menetralisasi awalan formula pada nama. Daftar menampilkan 25 entri per halaman.

## Hasil pengujian

- node tests/run-g1.mjs --social-browser lulus pada Edge dengan FrankenPHP 8.5.11. Halaman Aktivitas 320, 375, 768, 1024 dan 1366 piksel, filter terbuka dan tertutup pada 320 serta 375. Ekspor unduhan, filter sesi, hasil kosong dan pemulihan lulus. Tidak ditemukan pelanggaran axe atau galat browser. Screenshot sintetis ada di test-results/activity-*.png.

- node tests/run-g1.mjs lulus 46 tes, 993 asersi, Redis, antrean uji dan scheduler. PostgreSQL uji terisolasi. Tidak ada permintaan OAuth nyata.
- ThreadsTest menggunakan kunci Redis asli dengan prefiks uji dan HTTP tiruan. Ketika satu jalur berada dalam panggilan HTTP, tes menjalankan jalur kedua dalam proses yang sama. Dua urutan masing-masing menghasilkan satu permintaan refresh. Tes ini tidak mengukur beban banyak proses. Waktu token uji diatur melalui data sintetis agar jam kunci Redis tidak berbeda dari jam aplikasi.
- Kunci sibuk menghasilkan konflik 409 pada API manual. UI Inertia menerima pesan melalui redirect. Job terjadwal melewati kunci yang sibuk. Permintaan manual terlalu dini juga dicatat. Kesalahan koneksi Predis saat mengambil kunci menghasilkan 503. Simulasi timeout provider mempertahankan kredensial dan uji ulang berhasil.
- ActivityTest menguji izin Admin, penolakan Viewer dan Social Media, batas tengah malam WIB, paginasi, pemisahan pelaku sistem, CSV lintas halaman, penyaringan alasan dan formula. FoundationTest memeriksa login dan logout.
- Pemeriksaan PostgreSQL lokal baca-saja menemukan 46 dari 46 entri lama terpetakan saat audit. Cache rute Laravel diperbarui. Build TypeScript dan Vite lulus dengan 609 modul. Tidak ada perubahan .env atau tugas Windows.

## Antislop DURING · arah editorial G1

### Blok 1
- R-02 PASS. Teks ringkas dengan istilah redaksi.
- R-03 PASS. Header dan daftar memakai tata letak responsif, filter ponsel dapat dilipat.
- R-17 PASS. Waktu dan referensi berasal dari catatan database.
- R-18 N/A. Tidak ada testimoni.
- R-23 PASS. Aset dan font bawaan G1 digunakan kembali.
- R-24 PASS. Navigasi dan tautan dashboard menuju rute Admin yang sama.
- R-25 PASS. Pemeriksaan kontras melalui axe pada halaman Aktivitas.
- R-26 PASS. Terapkan, hapus filter dan ekspor terhubung ke backend.
- R-27 PASS. Hasil kosong menawarkan pemulihan. Permintaan aktif menonaktifkan tombol.
- R-28 N/A. Tidak ada FAQ.
- R-32 PASS. Input, tombol dan tautan native dengan fokus tema G1.
- R-33 PASS. Sumber TSX diedit langsung.
- R-34 PASS. Satu tema mengikuti aplikasi.
- R-35 PASS. Build dan tes integrasi menggunakan browser Edge.
- R-36 PASS. Label ekspor menyatakan permintaan saja.
- R-37 PASS. Arahan G1 digunakan sebelum implementasi.
- R-38 PASS. Data contoh terbatas pada lingkungan tes.
- R-39 PASS. Label eksplisit untuk pilihan. Kontrol filter diperiksa saat terbuka.
- R-40 PASS. Paginasi server, proyeksi kolom dan tanpa media tambahan.

### Blok 2
- R-01 PASS. Warna solid tanpa gradien.
- R-04 N/A. Tidak ada ikon tambahan.
- R-06 PASS. Anton untuk judul, DM Sans untuk data rapat.
- R-07 PASS. Latar polos menjaga keterbacaan.
- R-08 PASS. Paginasi memakai kata arah.
- R-09 PASS. Status berbentuk teks langsung.
- R-10 PASS. Panel tanpa kaca.
- R-12 PASS. Pemisah berupa garis.
- R-13 PASS. Tanpa efek cahaya.
- R-14 PASS. Urutan kronologis dalam daftar.
- R-19 PASS. Buka dan tutup filter tanpa animasi.
- R-22 N/A. Tanpa ilustrasi.

### Blok 3
- PASS. ENERGY 2, RHYTHM 2, MOTION 1 mengikuti G1.
- PASS. Gerak terbatas pada respons kontrol bawaan.
- PASS. Fokus halaman pada judul dan hasil.
- PASS. Jarak memisahkan waktu, aksi dan pelaku.
- PASS. Aksen limau menandai tindakan dan keberhasilan.
- PASS. Referensi berulang memberi pola indeks editorial.
- PASS. Keputusan operator menjadi acuan.

### Blok 4
- C-1 PASS. Tanggal WIB mengikuti operasional tim.
- C-2 PASS. Ekspor mengunduh CSV.
- C-3 PASS. Tiga entri dashboard memudahkan pemantauan.
- C-4 PASS. Perubahan tata letak diuji di Edge.
- C-5 PASS. Tidak ada statistik rekaan.
- R-05 PASS. Hierarki filter, hasil dan navigasi.
- R-11 PASS. Radius kontrol mengikuti kelas field dan secondary.
- R-15 PASS. Teks ekspor membedakan seluruh data dan hasil filter.
- R-16 PASS. Label kerja spesifik.
- R-20 PASS. Masthead dan gaya waktu mengikuti redaksi.
- R-21 PASS. Tema gelap ditetapkan dalam keputusan G1.
- R-29 PASS. Palet G1 dengan warna bahaya untuk kegagalan.
- R-30 PASS. Tidak ada referensi produk luar.
- R-31 PASS. Filter terlipat menghemat ruang baca di layar sempit.
