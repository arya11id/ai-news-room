# Situs informasi AI Newsroom · 22 Desember 2026

Pada 23 Desember 2026, lima halaman tersedia melalui https://newsroom.guardianofnight.my.id selama tunnel dan origin lokal aktif. Arya Wiratama ditampilkan sebagai pengelola dengan kontak meccacoding@gmail.com. Masa simpan data akun sosial, log aktivitas dan cadangan mengikuti permintaan penghapusan yang telah diverifikasi. Situs tidak menyediakan formulir atau penghapusan otomatis.

## Hasil finalisasi halaman

- Versi rilis dibuat dengan `npm.cmd run build:public -- --release`. Label pratinjau dan `noindex` hilang, sementara `robots.txt` mengizinkan perayapan.
- Kelima URL publik mengembalikan HTTP 200 dan HTML. Halaman privasi memuat nama pengelola dan kebijakan masa simpan yang dipilih operator.
- Cloudflare menyamarkan alamat email pada HTML awal sehingga tautan tidak berfungsi karena situs tidak menjalankan skrip. Pembatas `email_off` resmi dipasang hanya di sekitar tautan email. Respons publik kini memuat alamat dan `mailto:` yang dapat digunakan.
- Tes lokal `npm.cmd run test:public` dan pemeriksaan respons publik lulus. Ketersediaan dari jaringan kedua dan kemampuan menerima serta membalas email belum dibuktikan.
- Origin berjalan pada PC Windows dalam Manual Development Mode. Jika PC, tunnel atau pratinjau berhenti, halaman tidak tersedia bagi reviewer Meta. Pengajuan App Review belum dilakukan.

## Verifikasi tunnel pada 23 Desember 2026

Sebelumnya GET /privacy membawa 5.684 byte melalui IP lokal dan 0 byte melalui hostname publik meskipun keduanya berstatus 200. Alamat situs Caddy lama hanya cocok dengan Host lokal. Aturan baru membatasi listener ke 127.0.0.1 dan menerima Host 127.0.0.1 serta newsroom.guardianofnight.my.id. Host lain mendapat 421. Pertahankan Path kosong dan Service URL http://127.0.0.1:18947 pada tunnel.

Tes regresi npm.cmd run test:public menggunakan loopback 18948 agar terpisah dari pratinjau. Tes memeriksa isi lima halaman terhadap berkas HTML dengan Host publik. Verifikasi HTTPS melalui Edge di PC operator menunjukkan lima halaman berisi teks dan CSS, termasuk /privacy dengan 5.684 byte HTML. Akses jaringan kedua belum terverifikasi.

## Pratinjau dan penerbitan

Jika port 18947 belum dipakai, jalankan `npm.cmd run preview:public` dari root. Buka http://127.0.0.1:18947/ dan tekan Ctrl+C di terminal tersebut setelah selesai. Server khusus FrankenPHP hanya melayani dist/compliance di loopback. Tidak bergantung pada worker, dashboard atau listener OAuth. Selama tunnel aktif, menjalankan pratinjau membuat isinya dapat diakses publik.

1. Nama pengelola, kontak dan dasar masa simpan telah dipilih operator. Prosedur verifikasi dan penghapusan manual harus dijalankan saat permintaan diterima. Tinjau dampak pada cadangan sebelum mengonfirmasi penghapusan.
2. Perintah `npm.cmd run build:public -- --release` kini lulus. Sebelum menyalin artefak ke hosting lain, pastikan hanya `dist/compliance` yang dibawa. Jangan mengunggah root repo, public Laravel, config, .env atau data uji.
3. Jalankan `npm.cmd run test:public`. Periksa tampilan dan uji kirim email dari perangkat luar untuk membuktikan kontak berfungsi.
4. Setelah persetujuan publikasi, gunakan proyek [Cloudflare Pages Direct Upload](https://developers.cloudflare.com/pages/get-started/direct-upload/) terpisah. Hubungkan subdomain melalui [Custom domains](https://developers.cloudflare.com/pages/configuration/custom-domains/). Pertahankan host OAuth. Periksa TLS, [rute dan 404](https://developers.cloudflare.com/pages/configuration/serving-pages/), [header](https://developers.cloudflare.com/pages/configuration/headers/) serta akses tanpa login dari jaringan luar.
5. Setelah uji publik berhasil, gunakan /privacy dan /data-deletion sebagai URL kebijakan dan instruksi sesuai opsi [Meta](https://developers.facebook.com/docs/development/create-an-app/app-dashboard/data-deletion-callback/). Halaman instruksi bukan endpoint POST callback penghapusan.

## Antislop DURING · QA pratinjau

### Blok 1
- R-02 PASS. Teks Indonesia langsung, tanpa em dash.
- R-03 PASS. Kelima rute tanpa overflow di Edge 320, 375, 768, 1366 px.
- R-17 PASS. Nomor bagian mengikuti urutan konten. Batas lima menit sesuai cache pilihan.
- R-18 PASS. Tidak ada testimoni.
- R-23 PASS. Aset berupa tanda tipografi lokal dan font berlisensi. Detail operator telah diminta.
- R-24 PASS. Empat tautan menu dan kembali ke beranda diuji.
- R-25 PASS. Axe tanpa temuan kontras di 375 dan 1366 px.
- R-26 PASS. Semua href diperiksa. Tidak ada tombol pengiriman semu.
- R-27 PASS. Konten statis dan dokumen 404. Enam jalur sensitif diuji 404.
- R-28 N/A. Tidak ada FAQ.
- R-32 PASS. Tab dan Enter mengaktifkan tautan lewati navigasi.
- R-33 PASS. Sumber diedit langsung, Vite menghasilkan aset CSS.
- R-34 PASS. Satu tema editorial sesuai G1.
- R-35 PASS. Build dan tes Edge lulus. Tangkapan di test-results/compliance-*.
- R-36 PASS. Tidak ada klaim persetujuan Meta atau durasi retensi rekaan.
- R-37 PASS. Arahan G1 dari keputusan operator, editorial gelap.
- R-38 PASS. Semua halaman menandai pratinjau dan kontak yang belum dikonfirmasi.
- R-39 PASS. Tautan native, fokus terlihat, area minimal 44 px dan satu h1.
- R-40 PASS. CSS terkompilasi, font lokal, SVG berdimensi, tanpa skrip klien atau permintaan lintas origin saat uji.

### Blok 2
- R-01 PASS. Latar polos dan satu aksen limau.
- R-04 PASS. Chevron menunjukkan baris yang membuka halaman.
- R-06 PASS. Anton melanjutkan masthead G1, DM Sans untuk teks panjang.
- R-07 PASS. Latar tanpa pola agar mudah dibaca.
- R-08 PASS. Chevron terbatas pada daftar navigasi.
- R-09 PASS. Informasi pratinjau berupa teks.
- R-10 PASS. Tidak ada panel transparan.
- R-12 PASS. Pemisah memakai garis tipis tanpa bayangan.
- R-13 PASS. Tidak ada efek cahaya.
- R-14 PASS. Indeks memakai baris editorial.
- R-19 PASS. Navigasi langsung tanpa animasi.
- R-22 N/A. Tidak ada ilustrasi stok.

### Blok 3
- PASS. ENERGY 2, RHYTHM 2, MOTION 1 mengikuti keputusan proyek.
- PASS. Hierarki dua tingkat dan transisi halaman native.
- PASS. Judul utama menjadi fokus setiap rute.
- PASS. Spasi memisahkan pembuka, indeks dan isi.
- PASS. Aksen warna menandai navigasi dan nomor bagian.
- PASS. Pola nomor dua digit dan garis dipakai berulang.
- PASS. Arahan editorial G1 dipilih sebelum pembuatan halaman.

### Blok 4
- C-1 PASS. Nomor bagian mendukung orientasi dokumen.
- C-2 PASS. Daftar isi dan menu diuji.
- C-3 PASS. Tiap halaman menjawab satu kebutuhan pengguna.
- C-4 PASS. Uji empat ukuran layar lulus setelah koreksi posisi chevron.
- C-5 PASS. Kontak dan retensi tanpa data rekaan.
- R-05 PASS. Indeks dokumen menggantikan susunan promosi.
- R-11 PASS. Garis pemisah dan tautan teks tanpa kapsul.
- R-15 PASS. Tujuan tautan disebut secara spesifik.
- R-16 PASS. Teks menjelaskan tindakan pada akun.
- R-20 PASS. Masthead dan kosakata mengikuti Akun Sosial.
- R-21 PASS. Tema sesuai identitas aplikasi.
- R-29 PASS. Warna netral dan limau konsisten.
- R-30 PASS. Tata letak mengacu identitas internal.
- R-31 PASS. Daftar isi di samping memudahkan pemindaian desktop dan berpindah ke atas pada seluler.
