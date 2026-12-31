# G3 RSS dan Atom

2026-12-30T09:44+08:00 · G3 seleksi editorial di Radar aktif. Pilih berita lalu Antrekan ke G4. Admin dan Social Media dapat memilih, Viewer hanya membaca. Job Redis berhenti pada ready_for_g4. G4 tidak dijalankan, auto-publish OFF dan tinjauan manusia tetap wajib. Lihat docs/gates/G3-Seleksi-Editorial.md.

30 Desember 2026 pukul 09.30 UTC+8 · Radar prioritas G3 aktif. Siklus terjadwal selesai dengan 3 kandidat baru, nol sumber gagal. Total 255 artikel dalam 238 topik, nol kandidat tanpa kelompok, seluruhnya awaiting_analysis. Skor berdasarkan metadata dan fokus redaksi. Belum ada validasi kelompok oleh editor atau uji browser interaktif. G4 belum dijalankan, auto-publish OFF. Lihat docs/gates/G3-Radar-Prioritas.md.

2026-12-29T16:55+08:00 · G3 development. Radar Berita /radar dan polling 15 menit aktif untuk sumber yang diaktifkan. Dua sumber diperiksa, 133 kandidat pertama. Uji ulang jadwal menerima 1 baru dan melewati 132 duplikat. Total 134 URL unik saat pengecekan, semuanya awaiting_analysis. Auto-publish OFF, TikTok ditunda dan sign-off G2 penuh tetap terbuka.

## Bukti polling dan Radar

- Migrasi 2026_12_29_000007_create_discovery dijalankan sendiri sesuai persetujuan. Tabel discovery_runs, news_candidates, news_candidate_sources dan relasi log tersedia. Worker serta scheduler privat di-restart dan aktif, heartbeat baru. Jadwal newsroom-rss-poll setiap 15 menit di environment local VPS development. Satu job Redis default per sumber dengan ID saja.
- php artisan schedule:list serta php artisan schedule:test --name=newsroom-rss-poll --no-interaction berhasil. Pengujian kedua memicu jadwal terpilih secara manual. Belum mengamati tick otomatis berikutnya. Empat HTTP 200, nol job RSS gagal. Kedua feed tidak memberikan validator cache yang tersimpan. HTTP 304 diuji melalui fixture.
- Deduplikasi URL kanonik secara global, GUID per feed, sidik judul dan isi atau ringkasan yang dinormalisasi minimal 160 karakter. Tautan antarsumber tetap tercatat. Uji transaksi tests/G3/discovery.php di-bootstrap melalui Laravel CLI dan di-rollback. Sebelas kemunculan menghasilkan sembilan kandidat, job ulang idempoten, GUID sama antarfeed terpisah, kegagalan terisolasi. php dan frankenphp php-cli meluluskan 24 cek preview serta 36 cek guard. TypeScript dan Vite lulus.
- Kernel Laravel memberi 200 untuk HTML Radar, API, halaman kedua, filter judul, waktu, sumber, banyak sumber dan status run. Luar tanpa login 302. Belum diuji interaktif di balik Cloudflare Access. Admin dapat memicu polling, Social Media dan Viewer dapat membaca. KOL Specialist belum diberi akses karena pembatasan cakupan belum diterapkan.
- Rollback dengan menonaktifkan jadwal RSS lewat pemulihan routes/console.php dari staging privat radar.gPn8qucz/backup. Tunggu pekerjaan RSS selesai sebelum memulihkan kode, rute dan manifest sebelumnya, lalu muat ulang worker dan scheduler sesuai persetujuan. Pertahankan tabel beserta data. Tidak ada perubahan DNS, firewall, secret, layanan database atau Redis.
- Berikutnya QA browser, mapping khusus, pengelompokan semantik dan penilaian editorial sesuai gate. Belum membuat draf atau melakukan publikasi.


2026-12-29T16:38+08:00 · G3 Test Fetch dan Sumber RSS aktif di development pada /news-sources untuk Admin. Migrasi khusus news_sources dan source_fetch_logs disetujui dan selesai. Tidak ada sumber contoh tersimpan. Auto-publish OFF, TikTok tertunda, G3 belum sign-off.

## Hasil dan batas bukti

- Delapan rute Laravel untuk halaman, daftar, tes, tambah, edit, uji ulang, riwayat dan hapus. URL publik baru atau berubah membutuhkan hasil tes sukses milik admin yang sama dalam 10 menit. Hapus memerlukan konfirmasi UI dan menghapus log sumber terkait.
- Batas jaringan HTTP/HTTPS port standar, domain publik dengan A IPv4, validasi semua jawaban A dan pin IP cURL tanpa proxy, maksimum tiga redirect tervalidasi tanpa downgrade, 2 MiB per respons. Anggaran HTTP 10 detik, koneksi 3 detik, resolver OS sinkron dapat menambah waktu. Rate limit per host dan pengguna. DTD dan XXE ditolak. Pratinjau teks tanpa memuat gambar. Tidak mendukung URL dengan kredensial.
- php tests/G3/preview.php dan frankenphp php-cli tests/G3/preview.php masing-masing 24 pemeriksaan lulus. tests/G3/guard.php dengan autoload dependensi release pada kedua runtime meluluskan 34 penolakan dan 2 tujuan valid. TypeScript, Vite, PHP lint dan git diff --check lulus.
- BBC dan detik HTTP 200 masing-masing lima artikel. Antara timeout dua kali. POST /api/news-sources/test melalui kernel Laravel dengan sesi admin sementara mengembalikan 200, lima artikel detik dan bukti tes. Tanpa CSRF mendapat 419. Gate menolak nonadmin. HTML dan API daftar 200 pada kernel lokal. Inertia tanpa versi aset 409 sesuai mekanisme reload. Origin langsung 403 tanpa Access, domain HTTPS 302 tanpa login. Belum ada uji browser interaktif di balik Cloudflare Access.
- Tambah, ubah, uji ulang, cek dua log, hapus dan penolakan URL berbeda diuji via controller dalam transaksi rollback. Hitungan setelah tes nol untuk sumber dan log. Tes tidak menyimpan artikel.
- Alih balik aplikasi dengan memulihkan berkas lama dan manifest dari staging privat g3.grk0tKDt/backup, nonaktifkan rute baru dahulu. Biarkan tabel dan data tetap ada. Jangan jalankan rollback migrasi tanpa persetujuan.
- Selanjutnya uji browser, mapping kustom berversi, polling queue Redis dan scheduler, cache kondisional, deduplikasi lintas polling, Radar Berita. Status aktif sumber saat ini hanya penanda kesiapan untuk polling.


2026-12-29T16:29+08:00 · Operator menunda OAuth TikTok dan mengizinkan mulai G3 RSS. Pengecualian urutan ini tidak meluluskan G2 penuh. Bukti TikTok dan sign-off akhir G2 masih terbuka. G3 baru pratinjau XML lokal, belum dipasang di aplikasi aktif.

## Bukti G3 awal

- AC05A sebagian. Pratinjau maksimal lima kandidat RSS 2.0 atau Atom, pemetaan otomatis, tanggal UTC dengan penanda updated, teks bersih, URL, GUID dan deteksi duplikat dalam satu feed.
- AC05B sebagian. Uji batch tiga berkas memberi healthy, mapping_error, healthy dan exit 1 sesuai kegagalan berkas kedua.
- AC05C sebagian. XML dibatasi 2 MiB dan 500 entri, DTD ditolak, tidak ada pengambilan jaringan. URL hasil pratinjau belum mendapat izin untuk diunduh.
- php tests/G3/preview.php dan frankenphp php-cli tests/G3/preview.php masing-masing lulus 24 pemeriksaan.
- Uji batch dengan php tools/feed-preview.php tests/G3/rss.xml tests/G3/malformed.xml tests/G3/atom.xml dan padanannya melalui frankenphp php-cli.
- Tidak ada migrasi, deploy, perubahan layanan atau publikasi. Auto-publish tetap OFF.

## Berikutnya

Bangun Test Fetch dengan validasi DNS publik, penguncian IP, validasi setiap redirect, batas waktu dan ukuran. Lanjutkan ke UI pratinjau, penyimpanan sumber, deduplikasi lintas polling dan Radar Berita. G3 belum lulus.
