# Profil Brand F03 | 23 Desember 2026

## Antislop DURING | PASS untuk halaman yang diuji

Rujukan visual assets/screenshots/03-brand-identity.webp. Build npm.cmd run build lulus. node tests/run-g1.mjs lulus 58 tes dengan 1528 asersi. node tests/run-g1.mjs --brand-browser menggunakan Edge, FrankenPHP dan PostgreSQL uji. Tangkapan layar lokal test-results/brands-{320,375,768,1024,1366}.png dan brand-links-{375,1366}.png.

### 1. Pemeriksaan wajib

- PASS Teks baru memakai tanda baca biasa tanpa em dash.
- PASS Lima lebar tanpa luapan horizontal, satu H1 per halaman.
- PASS Tidak ada statistik promosi.
- PASS Tidak ada testimoni.
- PASS Logo berasal dari unggahan. PNG sintetis hanya ada dalam pengujian.
- PASS Navigasi Profil Brand membuka /brands. Tiga rute terdaftar.
- PASS Axe tanpa temuan pada keadaan yang diuji. Teks pratinjau memilih hitam atau putih berdasarkan luminansi.
- PASS Kontrol terhubung ke perubahan formulir, server atau pembatalan.
- PASS Profil baru, daftar akun kosong, proses simpan dan pesan kesalahan tersedia.
- PASS Tidak ada FAQ.
- PASS Kontrol HTML berlabel. Space mengubah pilihan Instagram dalam tes.
- PASS Implementasi pada sumber Laravel dan React, tanpa modifikasi DOM setelah build.
- PASS Tema mengikuti aplikasi, tanpa sakelar lokal.
- PASS Build, pengujian PHP dan Edge dijalankan.
- PASS Klaim pengujian terbatas pada lingkungan uji.
- PASS Arah visual ditentukan sebelum komponen dibuat.
- PASS Contoh judul diberi keterangan pratinjau.
- PASS Tombol dan input mengikuti gaya interaktif aplikasi dan kontrol bawaan.
- PASS Logo menggunakan kotak 56 piksel dan object-contain.

### 2. Alasan visual

- PASS Latar polos tanpa gradasi.
- PASS Tidak ada ikon dekoratif tambahan.
- PASS Anton mengikuti masthead redaksi, DM Sans untuk isian panjang.
- PASS Tidak ada pola latar.
- PASS Tombol menggunakan kata kerja tanpa panah dekoratif.
- PASS Status nonaktif berupa teks dalam pemilih media.
- PASS Tanpa efek kaca.
- PASS Pemisah garis menggantikan bayangan.
- PASS Tanpa efek cahaya.
- PASS Formulir dan contoh judul memiliki bobot berbeda.
- PASS Pratinjau langsung tanpa animasi berulang.
- PASS Tidak ada ilustrasi stok.

### 3. Hierarki

- PASS ENERGY 2, RHYTHM 2, MOTION 1.
- PASS Ritme tenang, perubahan langsung saat mengisi.
- PASS Judul dan identitas menjadi fokus awal.
- PASS Jarak memisahkan identitas, editorial dan akun.
- PASS Aksen hijau aplikasi menandai aksi simpan.
- PASS Judul editorial bertitik mengikuti halaman lain.
- PASS Referensi F03 dipakai sebelum menyusun antarmuka.

### 4. Mutu

- PASS C1 Pemilih media mendukung pergantian profil.
- PASS C2 Interaksi tercatat di bawah.
- PASS C3 Semua bagian memuat data profil atau pratinjau.
- PASS C4 Formulir lulus lima lebar, tautan akun diuji di 375 dan 1366.
- PASS C5 Tidak ada klaim pemasaran.
- PASS Tata letak formulir dengan pratinjau samping.
- PASS Input persegi bersudut kecil mengikuti aplikasi.
- PASS Label Simpan brand dan Simpan perubahan sesuai keadaan.
- PASS Bahasa operasional redaksi.
- PASS Contoh judul, ringkasan dan akun sosial khusus alur redaksi.
- PASS Tema gelap sesuai F03.
- PASS Warna pilihan pengguna terisolasi dalam contoh dan input.
- PASS Pola navigasi mengikuti AI Newsroom.
- PASS Dua kolom desktop menjaga pratinjau dekat isian, satu kolom di ponsel.

### Bukti interaksi

- Profil Brand membuka editor. Tambah brand mengosongkan isian. Simpan tanpa nama memicu validasi.
- Nama, handle, kode warna dan pemilih warna mengubah contoh. Pemilihan DM Sans dan Ringkasan menampilkan contoh ringkas.
- Pembaca dan panduan gaya diisi. Logo dipilih, dibatalkan, dipilih lagi dan disimpan.
- Muat ulang dan pilih media menemukan nama yang tersimpan. Browser berhasil mendekode logo privat.
- Batalkan perubahan mengembalikan nama sebelumnya. Hapus, pulihkan dan hapus logo kembali diuji.
- Nonaktifkan dan simpan mempertahankan profil setelah muat ulang. Mengaktifkan kembali dan menyimpan berhasil.
- Pilihan akun sintetis menerima Instagram dan Threads, Facebook Pages milik brand lain dinonaktifkan. Pembatalan memulihkan pilihan.
- Laravel menguji penyimpanan relasi pada database terisolasi, konflik versi, izin dan riwayat. Tidak ada pengujian terhadap akun nyata maupun pemulihan backup logo.

## Perluasan Brand Kit dan panduan penulisan | 23 Desember 2026

Antislop DURING, laporan perubahan bagian editor. ENERGY 2, RHYTHM 2, MOTION 1. Bukti di test-results/brands-*.png. Build TypeScript dan Vite lulus. node tests/run-g1.mjs lulus 59 tes dengan 1569 asersi. node tests/run-g1.mjs --brand-browser lulus setelah perbaikan URL sementara.

- PASS R-02, R-15, R-16, R-36, R-38. Label Indonesia menyebut tindakan spesifik untuk tambah dan hapus warna, batal pilih dan pulihkan logo. Contoh aturan ditandai sebagai contoh.
- PASS R-25, R-39. Edge menguji lebar 320, 375, 768, 1024 dan 1366. Tidak ada luapan, target kontrol di bawah 44 piksel, temuan axe atau galat browser pada pengujian akhir. Warna tambahan hanya sebagai sampel dan kode.
- PASS R-26, R-35 logo. Pilih kedua variasi, batalkan, pilih kembali, simpan, muat ulang. Latar utama gelap dan terang memilih URL privat yang berbeda. Hapus, pulihkan, lalu hapus dan simpan ketiga logo. Akses Viewer ditolak di tes Laravel.
- PASS R-26, R-35 palet. Tambah dua warna, ubah lewat pemilih dan kode, hapus satu, simpan dan periksa nilai yang tersisa. Server menolak duplikat, warna tidak valid dan lebih dari enam warna.
- PASS R-26, R-35 editorial. Isi aturan dan frasa, ganti platform untuk empat CTA. Peringatan langsung saat ada pelanggaran. Kirim saat platform lain terbuka, server menolak dan editor memilih Threads. Koreksi, simpan, muat ulang dan cocokkan seluruh CTA serta daftar frasa tanpa duplikat.
- PASS hierarki F03. Blok variasi disandingkan pada desktop dan bertumpuk di layar kecil. Pratinjau memakai logo utama bila variasi kosong. Logo uji sintetis. Tidak ada aset operator yang diunggah.
- Di luar perubahan ini, navigasi, tema, peran, dan tata letak halaman lain mengikuti laporan sebelumnya. Tidak ada pengujian penerbitan atau restore logo.

## Perlindungan aset dan riwayat brand | 23 Desember 2026

Antislop DURING. Laporan perubahan editor F03. ENERGY 2, RHYTHM 2, MOTION 1. Dua panel lipat memisahkan tindakan pada salinan tersimpan dari penyuntingan profil.

- PASS R-02, R-15, R-16, R-36, R-38. Tombol menjelaskan target versi dan hasil impor nonaktif. Konfirmasi menyebut tautan akun dan status aktif yang dipertahankan.
- PASS R-25 dan R-39. Edge pada FrankenPHP 8.5.11 memeriksa 320, 375, 768, 1024 dan 1366 piksel. Tidak ada luapan horizontal, kontrol terukur di bawah 44 piksel, temuan axe atau kesalahan browser. Bukti lokal test-results/brand-history-*.png.
- PASS R-26 dan R-35. Buka riwayat, periksa hasil logo kosong, batalkan pemulihan, konfirmasi versi pertama, dekode logo dan periksa tiga hasil cocok. Unduh JSON, isi nama salinan, impor berkas yang diunduh dan pastikan profil nonaktif tanpa logo. Pemilihan akun diuji dengan keyboard.
- PASS node tests/run-g1.mjs, 61 tes dan 1621 asersi. Termasuk konflik versi, penolakan Viewer, deteksi perubahan file, penolakan riwayat rusak tanpa cadangan dan pemulihan aset dari ZIP uji terenkripsi. Build TypeScript dan Vite lulus. Tujuh rute brand terdaftar.
- PASS node tests/run-g1.mjs --brand-browser dilanjutkan node tests/run-g1.mjs --brand-drill. Pada uji terakhir, checksum 16 file brand dan 22 unggahan diverifikasi, 24 tabel cocok, database sementara dihapus. Data uji terisolasi. Uji ZIP memeriksa ekstraksi, checksum dan pemetaan file. Tidak menimpa instalasi operator.
- Di luar perubahan ini, tema, navigasi dan alur OAuth tetap mengikuti QA sebelumnya.

### Penggunaan

Admin menyimpan profil agar perubahan dan checksum tersimpan. Profil lama tanpa checksum dapat memiliki status belum terverifikasi. Versi terdahulu yang tidak pernah direkam tidak dapat direkonstruksi. Pemulihan menyalin identitas, logo dan panduan sebagai versi baru. Versi dan relasi di database diperlukan untuk pemulihan melalui editor. Jika aset riwayat tidak cocok, aplikasi mencari salinan dengan checksum yang sama di ZIP lokal. Arsip lama yang belum memuat manifest brand tidak menjadi sumber pemulihan logo.

Gunakan Cadangan di Ruang Redaksi untuk ZIP lengkap. Pertahankan kunci aplikasi yang sesuai secara terpisah. Ekspor JSON memuat konfigurasi editorial tanpa enkripsi, tanpa logo, token atau tautan akun. Impor membuat profil baru nonaktif. Riwayat dan file privat versi tersimpan tanpa pemangkasan otomatis.
