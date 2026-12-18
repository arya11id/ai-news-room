# G1 · Bukti UI dan Anti Slop

18 Desember 2026 · mode DURING · **PASS untuk cakupan UI yang diuji**. Status rilis mengikuti [G1](G1.md).

Arah desain ditetapkan sebelum implementasi dari [08](../../08_UI_UX.md), [16](../../16_UI_REFERENCE_CATALOG.md), [17](../../17_UI_IMPLEMENTATION_GUIDE.md), dan gambar 04 serta 17. Layar internal untuk tim redaksi dengan karakter editorial gelap. ENERGY 2 / RHYTHM 2 / MOTION 1. Tampilan G1 hanya berisi fungsi tersedia. Peran Hermes, metrik produksi dan koneksi provider menunggu gate masing-masing.

Bukti dari [skrip browser](../../tests/Browser/foundation.mjs) memakai akun dan gambar uji sintetis. [Masuk desktop](evidence/G1/login-1366.png) · [Masuk seluler](evidence/G1/login-375.png) · [Ruang Redaksi](evidence/G1/dashboard-1366.png) · [Lebar 320](evidence/G1/workspace-320.png) · [Tim desktop](evidence/G1/team-1366.png) · [Tim seluler](evidence/G1/team-375.png) · [Undangan](evidence/G1/invitation-375.png).

## Interaksi browser

Kedua alur 1366 dan 375 px selesai tanpa error konsol. Pemeriksaan axe meliputi WCAG 2 A/AA, 2.1 AA dan 2.2 AA pada layar yang diperiksa. Hasil otomatis ini belum mencakup audit manual pembaca layar atau perangkat fisik.

| Elemen | Hasil |
|---|---|
| Email dan kata sandi | PASS. Tab masuk ke email dengan fokus terlihat. Submit kosong terhalang. Enter dengan sandi salah memberi pesan. Kredensial fixture yang benar membuka dashboard. |
| Pilih berkas dan Unggah gambar | PASS. PNG sintetis masuk ke penyimpanan privat dan notifikasi tampil. PHPUnit menolak file palsu. |
| Unduh | PASS. Byte unduhan identik dengan yang diunggah. Viewer ditolak oleh policy. |
| Tim & Akses | PASS. Admin membuka halaman tim. Link ini tidak tampil untuk Viewer. |
| Pilih peran dan Simpan | PASS. Memilih peran berbeda mengaktifkan simpan. Nilai baru tampil setelah respons. |
| Nonaktifkan dan Aktifkan | PASS. Kedua perubahan status berhasil dan label aksi mengikuti keadaan aktual. |
| Email anggota, peran awal dan Buat undangan | PASS. Membuat tautan privat untuk fixture Viewer. Kolom dapat difokuskan dan disembunyikan. |
| Terima undangan | PASS. Nama dan sandi disimpan lalu pengguna kembali ke login. |
| Reset kata sandi | PASS. Buat dan sembunyikan tautan. Simpan sandi pengganti dan login sebagai Viewer berhasil. |
| Kembali, Ruang Redaksi, Keluar | PASS. Link dari akses tanpa token membuka login. Navigasi dashboard bekerja. Keluar pada kedua peran kembali ke login. |

## 1. Hard Gate

| Aturan | Bukti |
|---|---|
| R-02 | PASS. Teks UI berbahasa Indonesia tanpa em dash. |
| R-03 | PASS. Tidak ada overflow horizontal dan ukuran kontrol terukur minimal 44 px pada sampel 320, 375, 768, 1024, 1366 px. |
| R-17 | PASS. Nomor berkas dan waktu berasal dari record, tanggal dari jam sistem WIB. |
| R-18 | PASS. Tidak ada testimoni. |
| R-23 | PASS. Nama produk berupa teks. Tidak ada logo baru, avatar atau foto rekaan. Navigasi mengikuti F04 dan F08. |
| R-24 | PASS. Menu menuju dua route GET aktif sesuai izin. |
| R-25 | PASS. Kontras terendah teks muted di panel 8,70 banding 1, teks utama 15,73, batas input 4,56 dan teks tombol utama 17,53. Perhitungan luminansi sRGB dan axe. |
| R-26 | PASS. Bukti tindakan per kontrol pada tabel interaksi. |
| R-27 | PASS. Pesan gambar kosong, anggota tunggal, proses submit, kegagalan koneksi dan validasi tersedia. |
| R-28 | PASS. Tidak ada FAQ. |
| R-32 | PASS. Kontrol native, outline fokus 3 px, Tab dan Enter diuji pada login. Urutan DOM mengikuti layar. Tidak ada modal. |
| R-33 | PASS. Komponen TSX dan CSS Tailwind ditulis langsung. |
| R-34 | PASS. Satu tema editorial gelap sesuai spesifikasi, tanpa sakelar tema. |
| R-35 | PASS. Build produksi dan alur browser di atas berhasil. |
| R-36 | PASS. UI tidak menyatakan persetujuan provider atau performa yang belum diukur. |
| R-37 | PASS. Arah dari spesifikasi dan screenshot telah ditetapkan sebelum pembuatan UI. |
| R-38 | PASS. Data akun dan gambar berasal dari sesi dan PostgreSQL. Fixture hanya pada pengujian. |
| R-39 | PASS. Label, tombol, tautan, fokus, cursor, active, hover, disabled dan reduced motion di sumber. Bahasa id, judul per route, satu h1 dan landmark sesuai fungsi. Zoom diperbolehkan. |
| R-40 | PASS. Tidak ada hero image, video, iframe atau script pihak ketiga. Font lokal dan ruang status disediakan. Web Vitals tidak diukur. |

## 2. Purpose-Gate

| Aturan | Bukti |
|---|---|
| R-01 | PASS. Aksen kuning kehijauan mengikuti referensi tindakan utama dan posisi menu. |
| R-04 | PASS. Label tindakan eksplisit tanpa ikon dekoratif. |
| R-06 | PASS. Anton untuk judul padat ala halaman redaksi. DM Sans untuk kejelasan field dan nama anggota. |
| R-07 | PASS. Bidang gelap polos menjaga keterbacaan. |
| R-08 | PASS. Tindakan menggunakan kata kerja tanpa panah hiasan. |
| R-09 | PASS. Status anggota disampaikan sebagai teks. |
| R-10 | PASS. Tidak memakai blur. |
| R-12 | PASS. Garis tipis memisahkan anggota tanpa bayangan. |
| R-13 | PASS. Fokus memakai outline kontras tanpa glow. |
| R-14 | PASS. Daftar anggota dan unggahan mengikuti isi, tanpa susunan kartu promosi. |
| R-19 | PASS. Umpan balik tekan dan progres mengikuti permintaan pengguna. |
| R-22 | PASS. Tidak ada ilustrasi tanpa hubungan dengan pekerjaan redaksi. |

## 3. Liveliness

| Pemeriksaan | Bukti |
|---|---|
| Dial | PASS. ENERGY 2 / RHYTHM 2 / MOTION 1. |
| Konsistensi | PASS. Judul tegas, isi rapat terstruktur, gerak hanya selama interaksi. |
| Fokus | PASS. Masuk, unggah, buat undangan atau simpan sandi menjadi tindakan utama sesuai layar. |
| Ruang | PASS. Jarak besar memisahkan bagian, jarak kecil mengikat label ke field. |
| Aksen | PASS. Kuning menandai keputusan utama dan posisi saat ini. |
| Identitas | PASS. Judul kondensasi dan tanda titik warna aksen berulang. |
| Design Read | PASS. Sasaran pengguna dan bahasa visual ditetapkan sebelum generasi. |

## 4. Craftsmanship dan Quality Locks

| Aturan | Bukti |
|---|---|
| C-1 | PASS. Warna, jenis huruf, jarak dan urutan mengikuti fungsi. |
| C-2 | PASS. Interaksi diuji pada dua lebar. |
| C-3 | PASS. Tidak ada grafik atau modul pengisi. |
| C-4 | PASS. Navigasi membungkus pada lebar kecil dan baris anggota menjadi tumpukan. |
| C-5 | PASS. Pengguna dan unggahan bersumber dari backend. |
| R-05 | PASS. Login dua kolom, dashboard berkas dan informasi akun, tim berbentuk daftar. |
| R-11 | PASS. Radius kecil konsisten pada kontrol. |
| R-15 | PASS. Tombol menyebut tindakan konkret. |
| R-16 | PASS. Pesan singkat dan operasional. |
| R-20 | PASS. Ritme halaman, tipografi dan istilah sesuai ruang redaksi Indonesia. |
| R-21 | PASS. Tema gelap berasal dari referensi operator. |
| R-29 | PASS. Netral gelap, aksen utama dan merah untuk error. |
| R-30 | PASS. Tata letak dibangun dari kebutuhan G1 dan referensi lokal. |
| R-31 | PASS. Alasan visual dan perbedaan terhadap referensi dicatat di atas. |
