# QA Akun Sosial · 21 Desember 2026

2026-12-29T16:29+08:00 · Operator menunda OAuth TikTok dan mengizinkan mulai G3 RSS. Pengecualian urutan ini tidak meluluskan G2 penuh. Bukti TikTok dan sign-off akhir G2 masih terbuka. G3 baru pratinjau XML lokal, belum dipasang di aplikasi aktif.

QA lokal Instagram, Threads dan Facebook Pages lulus. G2 masih terbuka.

## Bukti lokal

- `node tests/run-g1.mjs --social` lulus 17 tes dengan 529 asersi pada PHP CLI 8.5.13 dan PostgreSQL uji. Cakupan mencakup status token, batas akses, kemampuan dan pemblokiran publikasi.
- `npm.cmd run build` berhasil memproses 605 modul.
- `node tests/run-g1.mjs --social-browser` lulus di Edge dengan FrankenPHP 8.5.11 dan data sintetis. Pada lebar 320, 375, 768, 1024 dan 1366 piksel, tidak ditemukan pelanggaran axe, galat browser atau luapan horizontal.

## Pemeriksaan antislop DURING

- R-02/15/16/36/38. Teks membedakan tanggal verifikasi, kedaluwarsa token dan batas akses pengguna. Tanggal yang tidak tersedia tidak ditebak.
- R-03/25/32/39. Kontrol minimal 44 piksel. Uji keyboard mencakup rincian tugas dan penutupan notifikasi.
- R-17/18/23/24/37. Navigasi dan aset lama dipertahankan. Energi 2, ritme 2, gerak 1 mengikuti G2A.
- R-26/27/35. Diuji pencarian kosong, filter, pilihan Halaman, pembatalan pemutusan, notifikasi dan koneksi lama tanpa tombol tindakan.
- R-33/40. Data izin digabung dalam kueri daftar tanpa kueri tambahan per akun. Nilai token tidak dikirim ke UI.

## Batas bukti

Pemeriksaan baca-saja menemukan tiga koneksi aktif dengan akses terbatas dan satu koneksi Instagram lama. Instagram dan Threads mencatat akses profil. Facebook mencatat izin publikasi dan tugas CREATE_CONTENT. Batas akses Facebook mengikuti otorisasi pengguna. Kelayakan publikasi belum diuji. Semua akun tetap diblokir untuk publikasi.

Tidak ada verifikasi ulang langsung ke Meta atau pengiriman konten. Uji profil Threads kedua, Halaman kedua, pembaruan token saat memenuhi syarat dan TikTok masih tertunda. G3 menunggu persetujuan G2.
