# Status Sistem

19 Desember 2026 WIB · antislop DURING · ENERGY 2 · RHYTHM 2 · MOTION 1

Admin dapat memeriksa layanan lokal, menemukan antrean yang tertahan dan melihat kapan gangguan terjadi atau pulih. [Halaman React](../../resources/js/Pages/System.tsx) menggunakan tema gelap G1. [Pengujian Edge](../../tests/Browser/foundation.mjs) memakai akun dan database uji terpisah.

| Aturan | Hasil dan bukti |
|---|---|
| R-02, R-17, R-18 | PASS. Label bahasa Indonesia, waktu WIB dan angka dari layanan. Tidak ada testimoni. |
| R-03 | PASS. Lebar 320, 375, 768, 1024 dan 1366 px tanpa luapan horizontal. Target kontrol minimal 44 px. |
| R-23, R-24 | PASS. Navigasi Admin menuju halaman yang terdaftar. Viewer tidak melihat tautan. |
| R-25, R-35 | PASS. Build berhasil. Edge dan axe tidak melaporkan kesalahan dalam skenario uji. |
| R-26, R-27 | PASS. Respons rusak memunculkan peringatan. Enter pada Periksa ulang memulihkan tampilan. Edge desktop menerima pembaruan otomatis berikutnya. |
| R-28 | Tidak berlaku. Tidak ada FAQ. |
| R-32, R-39 | PASS. Tombol native, judul tunggal, daftar definisi, tabel dengan header dan caption, aria-live dan role alert. |
| R-33, R-34, R-37 | PASS. Implementasi React mengikuti tema dan parameter desain yang dipilih sebelum pengerjaan. |
| R-36, R-38 | PASS. Akses Admin diperiksa server. Uji callback kosong terpisah dari login sosial. |
| R-40 | PASS. Tanpa media atau skrip eksternal baru. Hasil lama tetap tampil selama pemuatan ulang. Web Vitals lapangan belum diukur. |

## Tujuan dan keterbacaan

R-01, R-04, R-06 sampai R-10, R-12 sampai R-14, R-19 dan R-22. Judul memakai Anton, rincian memakai DM Sans. Nama layanan mendahului status dan bukti waktunya. Warna peringatan didampingi teks. Riwayat berpindah ke bawah daftar layanan di layar sempit.

R-05, R-11, R-15, R-16, R-20, R-21 dan R-29 sampai R-31. Garis pemisah mengelompokkan baris, angka tabular membantu perbandingan antrean. Satu tombol memperbarui laporan tanpa animasi dekoratif.

C-1 sampai C-5. Admin dapat membandingkan waktu laporan dengan waktu pemeriksaan terakhir. Saat scheduler berhenti, hasil lama dapat ditandai terlambat. Riwayat bergantung pada cache lokal.
