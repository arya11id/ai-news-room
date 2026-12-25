# G2E | Integration Center | 23 Desember 2026

Menu Integrasi di /integrations tersedia bagi Admin lokal melalui view-system. Data dibaca tiap 60 detik dari Laravel, tanpa panggilan OAuth. Tidak ada tindakan yang mengesahkan G2 atau mengubah izin. Akun dihitung dari konfigurasi saat ini dengan verifikasi tersimpan dan status connected_limited atau connected_ready. Catatan pending adalah nilai bawaan registri. Konfirmasi pengajuan memerlukan pemeriksaan dashboard developer oleh operator.

Pemeriksaan CLI lokal menunjukkan satu akun pada tiap konektor Meta, tiga konfigurasi siap, tiga callback normal menurut probe terakhir, worker dan scheduler normal. TikTok ditunda. Tidak ada pengujian dari jaringan kedua. Acuan checklist manual di docs/gates/G2E.md, docs/audit/META_APP_REVIEW.md dan docs/gates/Public-Compliance.md. Daftar audit bertanggal perlu diperbarui ketika keputusan berubah.

## QA
node tests/run-g1.mjs lulus 61 tes dengan 1647 asersi. SocialStatusTest memeriksa izin, registri lama, status dicabut, callback per platform, akun putus, penyaringan kredensial dan nol permintaan HTTP. TypeScript dan Vite lulus. Cache rute dibuat ulang. node tests/run-g1.mjs --integration-browser menggunakan Edge dan FrankenPHP 8.5.11 dengan akun uji dan respons sintetis. Bukti lokal test-results/integrations-*.png.

## Antislop DURING | PASS

### 1. Pemeriksaan wajib
- PASS Teks baru tanpa em dash.
- PASS Tidak ada luapan horizontal di 320, 375, 768, 1024 dan 1366 piksel.
- PASS Jumlah dihitung dari ringkasan akun.
- PASS Tanpa testimoni.
- PASS Tanpa aset eksternal.
- PASS Navigasi Integrasi membuka halaman pada rute terdaftar.
- PASS Axe tanpa temuan di layar yang diuji.
- PASS Muat ulang menampilkan tiga akun uji. Filter menghasilkan dua platform bermasalah lalu kembali ke empat.
- PASS Keadaan kosong diuji, proses memuat dan kegagalan memiliki teks.
- PASS Tidak ada FAQ.
- PASS Enter membuka rincian platform.
- PASS Sumber React dan Laravel menggunakan alur build proyek.
- PASS Tema tunggal yang diwariskan.
- PASS Build dan browser dijalankan.
- PASS Status lokal dibedakan dari bukti eksternal.
- PASS Arah mengikuti halaman Akun Sosial dan Status Sistem.
- PASS Data simulasi hanya digunakan di tes.
- PASS Kontrol native atau gaya interaktif aplikasi.
- PASS Tidak ada media yang memerlukan dimensi.

### 2. Alasan visual
- PASS Tanpa gradasi.
- PASS Tanpa ikon dekoratif.
- PASS Anton untuk judul redaksi, DM Sans untuk informasi operasional.
- PASS Tanpa pola latar.
- PASS Penanda buka dan tutup memakai summary native.
- PASS Status teks tanpa kapsul.
- PASS Tanpa efek kaca.
- PASS Garis pemisah untuk baris platform.
- PASS Tanpa efek cahaya.
- PASS Daftar berurutan mendukung perbandingan.
- PASS Interaksi langsung tanpa animasi tambahan.
- PASS Tanpa ilustrasi stok.

### 3. Hierarki
- PASS ENERGY 2, RHYTHM 2, MOTION 1.
- PASS Ritme ringkasan, rincian, langkah berikutnya.
- PASS Fokus pada keputusan G2 dan tindakan yang tertunda.
- PASS Jarak memisahkan status sistem dan platform.
- PASS Aksen hijau aplikasi untuk kondisi normal.
- PASS Titik pada judul mengikuti motif redaksi.
- PASS Arah visual ditentukan sebelum implementasi.

### 4. Mutu
- PASS C1 Panel platform membuat daftar panjang dapat ditelusuri.
- PASS C2 Tautan syarat diklik, tautan akun membuka /social#account-2, layanan membuka /system, log membuka /activity. Tujuan tiga tautan kelola akun diverifikasi ke /social.
- PASS C3 Setiap bagian mendukung penilaian G2.
- PASS C4 Uji keadaan kosong dan rincian terbuka tanpa galat browser.
- PASS C5 Tidak ada klaim persetujuan eksternal.
- PASS Struktur menggunakan daftar dan rincian sesuai kebutuhan operator.
- PASS Tombol mengikuti bentuk pada halaman lain.
- PASS Tindakan memiliki nama spesifik.
- PASS Bahasa operasional tanpa promosi.
- PASS Probe callback, waktu WIB dan batas otorisasi sesuai proyek.
- PASS Tema gelap mengikuti aplikasi.
- PASS Palet dari token warna aplikasi.
- PASS Navigasi konsisten dengan redaksi.
- PASS Ringkasan tetap terbaca saat rincian ditutup.
