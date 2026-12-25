# Dashboard dan refresh Threads · 23 Desember 2026

Tujuan G2E adalah membaca kesiapan akses dari Dashboard dan Akun Sosial serta menguji pembaruan aktual sekali. Perhitungan server membatasi periode menurut waktu penerbitan, kedaluwarsa token dan otorisasi. Dashboard menyaring izin, koneksi lama dan akun terputus. React menampilkan WIB, notifikasi, layanan serta status publikasi. Pemeriksaan berkala setiap menit.

Tes awal gagal karena properti belum tersedia. Setelah implementasi, 29 tes sosial lulus lalu 47 tes regresi dengan 1.035 asersi lulus termasuk pemeriksaan batas waktu dan peran. Uji lock Redis, worker sekali dan scheduler tes lulus. Build dan cache rute berhasil. CLI PHP 8.5.13, FrankenPHP PHP 8.5.11.

Antislop DURING · PASS untuk pemeriksaan tampilan yang diuji. Hierarki mengikuti Ruang Redaksi, baris akun responsif, status tertulis, aksi minimal 44 piksel. Edge dengan data sintetis pada lebar 320, 375, 768, 1024 dan 1366 tanpa overflow, temuan axe atau galat browser. Bukti lokal test-results/overview-*.png.

Refresh manual melalui layanan Laravel berhasil 11.32.21 WIB dengan penguncian Redis. Satu peristiwa refreshed tercatat. Akses berakhir 21 Februari 2027 pukul 11.32.20 WIB. Otorisasi tetap hingga 21 Maret 2027 pukul 21.08.10 WIB. Manual berikutnya mulai 24 Desember 2026 pukul 11.32.21 WIB. Otomatis paling awal 7 Februari 2027 pukul 11.32.20 WIB jika akses tidak berubah. Tiga koneksi terbatas, publikasi terkunci.

Sinyal worker, scheduler dan HTTPS terlambat. Database, Redis, disk dan backup normal. Belum membuktikan refresh otomatis aktual. Berikutnya periksa heartbeat dalam mode manual. TikTok tertunda, G2 tetap terbuka.
