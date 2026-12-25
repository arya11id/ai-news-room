# Perbaikan halaman putih di Cloudflare Tunnel

Pada 23 Desember 2026, GET /privacy melalui IP lokal mengirim 5.684 byte. Dengan Host publik, origin dan domain HTTPS sama-sama mengirim 200 dengan 0 byte. Caddyfile lama membatasi nama host ke IP lokal.

Aturan baru menerima IP loopback dan hostname publik. Tes port 18948 gagal sebelum perubahan dan lulus sesudahnya, termasuk penolakan Host asing dengan 421. Hanya pratinjau port 18947 yang dimulai ulang dengan izin operator. Proses pengganti berjalan di latar belakang tanpa autostart. Cloudflare, EnvKit utama dan OAuth tidak diubah.

Kelima halaman lewat HTTPS memuat judul, isi dan CSS di Edge. /privacy kembali mengirim 5.684 byte. Verifikasi dilakukan dari PC operator. Jaringan kedua belum dikonfirmasi. Kontak dan draf dapat dilihat publik selama pratinjau dan tunnel aktif. ready=false, App Review belum dikirim, G2 terbuka.
