# G3 · Seleksi editorial

## Radar dan Antrean Berita · 30 Desember 2026, 16.08 UTC+8

Pengguna memilih Groq Free Tier untuk klasifikasi judul RSS termasuk berita yang belum dipilih. Scheduler menjalankan radar:categories tiap menit, maksimal 24 judul per batch melalui Hermes dan 9Router. Job menunda saat G4 aktif. Label disimpan dalam cache berdasarkan hash judul hingga 90 hari. Judul yang terdeteksi sensitif dilewati dan ditandai lainnya. Tanpa migrasi. Kategori dihitung sebelum pengelompokan topik dan pemeringkatan. Mode bawaan menyembunyikan politik dan judul yang belum dikategorikan, tersedia pilihan Semua berita.

Antrean Berita di /pipeline memuat daftar ringkas berdasarkan status tanpa isi draf. Nilai yang terlihat saat pemilihan baru dicatat untuk tampilan saja. Antrekan ke G4 tetap tindakan eksplisit setelah pemilihan. /pipeline/berita/{id} hanya memuat satu workflow siap tinjau atau perlu revisi. Persetujuan manusia wajib dan auto-publish OFF.

Verifikasi pada 327 artikel. 14 respons Groq ok selama pengisian, 93 berlabel politik, 234 di mode tanpa politik, nol tertunda. Uji filter mencakup semua halaman dan artikel terkait, tanpa label terlarang. Akurasi semantik label belum diaudit manual. Pemilihan sementara muncul di daftar dengan nilai 87 dan di-rollback, tanpa kiriman G4. Enam tab Inertia berhasil. Workflow 53 dan 55 masing-masing mengembalikan satu draf dan lima gambar. Build TypeScript dan Vite lulus. FrankenPHP mengarahkan akses anonim ke login, aset build aktif HTTP 200. Belum ada uji browser dengan sesi pengguna.

Rollback melalui salinan privat queue-ui.cyMHykaw untuk rute, controller, layanan antrean dan ranking, komponen serta manifest. Pulihkan routes/console.php untuk menghentikan jadwal kategori. Pertahankan histori editorial dan cache hingga kedaluwarsa. Pantau klasifikasi salah dan kuota Groq.


2026-12-30T09:44+08:00 · G3 seleksi editorial di Radar aktif. Pilih berita lalu Antrekan ke G4. Admin dan Social Media dapat memilih, Viewer hanya membaca. Job Redis berhenti pada ready_for_g4. G4 tidak dijalankan, auto-publish OFF dan tinjauan manusia tetap wajib.

## Operasi

- Pilih berita utama di kartu atau artikel terkait. Satu pilihan aktif per topik. Daftar ID artikel terkait dikunci saat dipilih, termasuk yang tersembunyi oleh filter. Artikel baru sesudah itu tidak ditambahkan otomatis. Batalkan dan pilih ulang untuk memperbarui pilihan.
- Panel Antrean editorial tersedia di Radar lintas halaman dan filter. Pilihan berubah dari selected menjadi queued lalu ready_for_g4 setelah worker memeriksa kembali keanggotaan topik. Percobaan ulang tersedia untuk failed atau queued lebih dari lima menit. Pembatalan berlaku sebelum eksekusi G4 dan tidak menghapus artikel.
- workflow_runs dan workflow_events menyimpan antrean serta peristiwa. audit_logs merekam tindakan. Tidak perlu migrasi. Job Redis hanya membawa ID workflow dan percobaan. Peristiwa siap berisi referensi kandidat untuk news-intelligence. G4 kelak wajib memeriksa dan mengunci status terkini sebelum mengambil pekerjaan. Tidak ada pemanggilan model, draf atau publikasi.

## Bukti VPS development

- TypeScript, Vite, lint PHP dan perbandingan release lulus. Regresi parser 24, proteksi URL 36 dan topik 15 lulus.
- tests/G3/editorial.php dijalankan lewat bootstrap Laravel dalam transaksi rollback. Sepuluh cek lulus termasuk topik ganda, pengiriman Redis terisolasi, handler, kegagalan, retry lama, idempotensi dan pembatalan. Worker default menerima job tanpa kandidat ID 0. Antrean default kosong dan tidak ada tambahan failed job.
- Kernel Laravel sesi memori. Radar HTML dan API 200, tanpa CSRF 419, pilih 201, duplikat 409, antrekan 202, batalkan 204. Peran sintetis sesuai gate. Setelah rollback tidak ada workflow atau catatan editorial uji tersisa. Tidak ada kandidat nyata yang diantrekan untuk operator.
- Belum diuji interaktif setelah login Cloudflare. Berikutnya QA redaksi dan sign-off sebelum eksekusi G4. TikTok tetap tertunda.
- Rollback menggunakan salinan privat editorial.ELrgwD4s/backup. Pastikan job persiapan selesai sebelum memulihkan kode dan manifest. Pertahankan riwayat workflow dan audit.
