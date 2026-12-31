# G3 · Prioritas editorial di Radar Berita

## Default Radar dan agen klasifikasi · 30 Desember 2026

Filter default per akun mencakup kategori, sumber berita, rentang waktu, nilai minimum dan urutan. Penyimpanan privat atomik mendukung daftar kategori versi lama. Pencarian, fokus, halaman, tampilan dan syarat beberapa sumber tetap sementara. Sumber yang sudah dihapus kembali ke semua sumber. Pilihan sementara dan perpindahan halaman dapat menimpa default tanpa menyimpannya.

Profil Hermes radar-kategori khusus G3 di runtime privat. Laravel scheduler memanggil radar:categories. Instruksi SOUL.md disalin ke sesi sementara tanpa kredensial, riwayat atau alat agen. Transport 9Router dan Groq Free Tier yang sama. Maksimal dua kode relevan per judul. Radar mencocokkan label berdasarkan kategori aktif pengguna tanpa mengirim identitas atau preferensi akun ke model. Jika Politik muncul, kode lain diabaikan. Label Redis v2 per judul, fallback v1 selama transisi. G4 tetap diprioritaskan.

Uji akhir 335 artikel, nol tertunda. Uji lima judul sintetis menunjukkan dua kasus lintas kategori dan satu politik eksklusif. Contoh subset pada data nyata mengubah tiga label tampilan tanpa mengubah politik. Uji regresi lima filter, akun terpisah, format lama, URL sementara, nilai 0, sumber dan rentang kosong, input tidak sah serta penyimpanan ulang lulus. Gabungan ekonomi, olahraga dan hukum memuat 121 artikel pada kedua tampilan. TypeScript, Vite, React SSR, respons Inertia dan aset FrankenPHP lulus. Preferensi akun nyata tidak diubah. Belum ada uji klik browser sesi login atau audit manual seluruh klasifikasi.

Rollback memakai salinan preferences-agent.WhIlhC7O untuk berkas PHP, Radar.tsx, manifest dan categories.py di runtime. Cadangkan preferensi versi baru jika kembali ke format lama. Profil Hermes terpisah dapat dibiarkan nonaktif. Tidak ada migrasi atau perubahan layanan maupun secret.


## Radar multi-kategori · 30 Desember 2026, 16.13 UTC+8

Radar menerima beberapa kategori dengan logika gabungan sebelum pemeringkatan, pengelompokan dan pagination. Terapkan mengubah tampilan sementara. Simpan sebagai default mengikat kategori saja ke akun yang sedang login. Preferensi berada di storage Laravel privat preferences/radar per akun dengan penggantian file atomik. Tidak ada migrasi. URL eksplisit mengesampingkan default sementara. Akun baru memakai Tanpa politik yang juga mengecualikan label tertunda. Opsi Semua mencakup keduanya. Gunakan default mengisi ulang kotak centang, Reset ke default membuka Radar tanpa parameter.

Pengujian tests/G3/radar-preferences.php pada release menggunakan ID simulasi terisolasi dan berkas sementara. Perbaikan pembacaan pertama untuk storage yang melempar exception saat file belum ada. Uji akun baru, isolasi dua akun, penyimpanan ulang, URL lama, filter sementara, redirect dan input invalid lulus. Ekonomi, olahraga dan hukum menghasilkan 97 artikel pada lima halaman di kedua tampilan. Tidak ada perubahan preferensi akun nyata. Build TypeScript dan Vite lulus. Aset JS dan CSS HTTP 200 lewat FrankenPHP, Radar anonim 302. Render React dengan Inertia simulasi menampilkan tiga pilihan aktif. Chromium sandbox tidak tersedia sehingga interaksi browser login belum diuji.

Rollback dengan salinan multi-radar.YAF9CqIm untuk RadarController, RadarRanking, routes/web.php, Radar.tsx dan manifest. Pertahankan file preferensi privat. Langkah berikutnya periksa tampilan pilihan dari PC dan HP dengan akun yang sama.


## Radar dan Antrean Berita · 30 Desember 2026, 16.08 UTC+8

Pengguna memilih Groq Free Tier untuk klasifikasi judul RSS termasuk berita yang belum dipilih. Scheduler menjalankan radar:categories tiap menit, maksimal 24 judul per batch melalui Hermes dan 9Router. Job menunda saat G4 aktif. Label disimpan dalam cache berdasarkan hash judul hingga 90 hari. Judul yang terdeteksi sensitif dilewati dan ditandai lainnya. Tanpa migrasi. Kategori dihitung sebelum pengelompokan topik dan pemeringkatan. Mode bawaan menyembunyikan politik dan judul yang belum dikategorikan, tersedia pilihan Semua berita.

Antrean Berita di /pipeline memuat daftar ringkas berdasarkan status tanpa isi draf. Nilai yang terlihat saat pemilihan baru dicatat untuk tampilan saja. Antrekan ke G4 tetap tindakan eksplisit setelah pemilihan. /pipeline/berita/{id} hanya memuat satu workflow siap tinjau atau perlu revisi. Persetujuan manusia wajib dan auto-publish OFF.

Verifikasi pada 327 artikel. 14 respons Groq ok selama pengisian, 93 berlabel politik, 234 di mode tanpa politik, nol tertunda. Uji filter mencakup semua halaman dan artikel terkait, tanpa label terlarang. Akurasi semantik label belum diaudit manual. Pemilihan sementara muncul di daftar dengan nilai 87 dan di-rollback, tanpa kiriman G4. Enam tab Inertia berhasil. Workflow 53 dan 55 masing-masing mengembalikan satu draf dan lima gambar. Build TypeScript dan Vite lulus. FrankenPHP mengarahkan akses anonim ke login, aset build aktif HTTP 200. Belum ada uji browser dengan sesi pengguna.

Rollback melalui salinan privat queue-ui.cyMHykaw untuk rute, controller, layanan antrean dan ranking, komponen serta manifest. Pulihkan routes/console.php untuk menghentikan jadwal kategori. Pertahankan histori editorial dan cache hingga kedaluwarsa. Pantau klasifikasi salah dan kuota Groq.


30 Desember 2026 pukul 09.30 UTC+8 · Radar prioritas G3 aktif. Siklus terjadwal selesai dengan 3 kandidat baru, nol sumber gagal. Total 255 artikel dalam 238 topik, nol kandidat tanpa kelompok, seluruhnya awaiting_analysis. Skor berdasarkan metadata dan fokus redaksi. Belum ada validasi kelompok oleh editor atau uji browser interaktif. G4 belum dijalankan, auto-publish OFF. Lihat docs/gates/G3-Radar-Prioritas.md.

## Cara menggunakan Radar

Buka [Radar Berita](https://app.guardianofnight.my.id/radar). Pilih **Per topik** untuk melihat satu judul utama beserta artikel terkait. Pilih **Per artikel** untuk melihat masing-masing berita. Tautan sumber membuka berita aslinya.

- Isi **Fokus redaksi** dengan kata penting, misalnya `harga beras`. Radar mengambil maksimal delapan kata unik dengan panjang minimal dua karakter. Kata dicocokkan utuh di judul tanpa membedakan huruf besar dan kecil.
- Kolom **Cari judul** menyaring hasil. Fokus memengaruhi peringkat. Gunakan **Nilai minimum** untuk menyaring skor. Setelah mengubah pengaturan, pilih **Terapkan**.
- Gunakan **Rincian nilai** untuk meninjau angka. Buka artikel terkait dan bandingkan klaim di sumber asli. Jumlah sumber terdaftar tidak membuktikan independensi liputan.
- Urutan prioritas memakai nilai tertinggi, diikuti waktu paling baru lalu ID kelompok. Opsi lain mengutamakan waktu atau jumlah sumber. Filter sumber, waktu, dan judul berlaku sebelum penghitungan.

## Versi pertama

Artikel yang lolos deduplikasi mendapat satu kelompok permanen. Acuan kelompok adalah judul pertama. Waktu artikel harus berada dalam 48 jam dari acuan. Tanpa tanggal sumber, pengelompokan menggunakan waktu penemuan. Tanggal publikasi tidak diisi secara otomatis.

Pencocokan judul memakai hingga 32 kata unik setelah kata umum diabaikan. Minimal tiga kata harus sama, termasuk dua kata nonangka. Koefisien Sørensen–Dice minimal 0,65 untuk tiga kata yang sama atau 0,52 untuk empat atau lebih. Algoritma membandingkan judul dengan acuan awal untuk menghindari penggabungan berantai. Bahasa berbeda, sinonim dan judul pendek bisa terpisah. Peristiwa berbeda dengan kata serupa bisa tergabung. Bandingkan sumber sebelum mengambil keputusan.

| Faktor | Dengan fokus | Tanpa fokus |
|---|---:|---:|
| Proporsi kata fokus di satu judul terbaik | 50 | Tidak dinilai |
| Kebaruan tanggal sumber terbaru | 25 | 50 |
| Sumber terdaftar berbeda, maksimal tiga | 15 | 30 |
| Artikel tambahan, maksimal dua | 10 | 20 |

Poin kebaruan dengan fokus untuk usia di bawah 3, 6, 12, 24, 48 dan 72 jam berturut-turut adalah 25, 22, 18, 14, 8 dan 4. Tanggal hilang, di masa depan atau usia minimal 72 jam mendapat nol. Tanpa fokus, bobot kebaruan dan liputan digandakan. Judul wakil dipilih dari kecocokan terbaik lalu tanggal terbaru. Skor dihitung pada saat Radar dibuka. Ini adalah prioritas G3 berdasarkan metadata. Belum ada penilaian AI, pemeriksaan fakta, draf, ataupun persetujuan publikasi.

## Bukti dan operasi

Migrasi khusus development `2026_12_30_000008_create_topic_clusters.php` membuat tabel topik, indeks serta FK. Backfill pertama mengisi 252 kandidat. Pengulangan mengisi nol kandidat. Worker Redis development dimuat ulang untuk kandidat baru. Scheduler 15 menit tetap memakai pengaturan sebelumnya.

- TypeScript dan Vite lulus. PHP CLI dan FrankenPHP lulus 15 pemeriksaan pencocokan, batas waktu serta skor. Regresi parser 24 dan guard 36 lulus.
- Tes integrasi Laravel CLI dalam transaksi rollback memakai tests/G3/topic-integration.php dan tests/G3/discovery.php. Dua penerbit sintetis, satu kelompok, dua artikel, peringkat 90. Minimum 91 menyaring hasil. Uji deduplikasi, 304 dan kegagalan terisolasi lulus.
- HTML dan API lokal mengembalikan 200 untuk daftar, halaman kedua, fokus serta batas nilai, tampilan artikel, lintas sumber, waktu dan cakupan. Pemeriksaan semua halaman menemukan 236 topik, 12 dengan lebih dari satu artikel. Seluruh 252 ID unik muncul sekali, urutan dan jumlah komponen skor sesuai. Tidak ada kelompok lintas penerbit nyata pada sampel itu.
- Belum ada uji interaktif melalui login Cloudflare atau label kebenaran kelompok dari editor. Berikutnya tinjau sampel redaksi untuk menilai kecocokan.
- Rollback aplikasi menggunakan berkas lama dan manifest di staging privat topic.6uejA4h7/backup, lalu muat ulang worker dengan persetujuan. Pertahankan tabel dan relasi yang sudah terisi. Jangan hapus data atau menjalankan rollback database tanpa persetujuan.
