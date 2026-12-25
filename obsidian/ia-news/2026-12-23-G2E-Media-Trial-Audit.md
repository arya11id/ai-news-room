# Audit awal uji unggah media ke Meta

Tujuan operator adalah membuat fitur untuk mencoba unggah media ke Instagram, Threads dan Facebook Pages sampai posting nyata setelah memilih media. Operator memilih menyiapkan fitur terlebih dahulu dan memperbarui izin Meta kemudian.

Repo saat ini memiliki unggah gambar privat pada Dashboard. Berkas JPG, PNG atau WebP maksimal 5 MB disimpan pada disk lokal dan hanya pemilik yang dapat mengunduhnya. Belum ada endpoint publikasi media ke tiga platform. Auto-publish OFF.

Status aman dari AccountDirectory tanpa token atau identitas akun menunjukkan satu akun Facebook Pages mempunyai izin posting yang tercatat dengan kesiapan unverified. Akun Instagram dan Threads masing-masing memiliki permission_missing untuk posting. Koneksi ketiganya tetap connected_limited. Karena itu uji posting nyata belum dapat dilakukan untuk ketiganya pada konfigurasi saat ini.

Halaman Uji media sosial dan pemeriksaan server dibuat. Halaman memilih gambar privat dan akun, menampilkan pratinjau untuk pemilik, serta menyajikan status izin tanpa memanggil API Meta. Build frontend lulus. Regresi penuh 63 tes dan 1.717 asersi lulus. Regresi sosial 40 tes dan 1.367 asersi lulus. Detail dan batas di docs/gates/G2E-Media-Trial.md.

Belum ada endpoint posting nyata. Instagram dan Threads menunggu izin Meta. Facebook Pages masih unverified. Media privat belum memiliki jalur HTTPS sementara bagi API Instagram dan Threads. Tidak ada API publish yang dipanggil atau berkas pengguna yang dikirim.
