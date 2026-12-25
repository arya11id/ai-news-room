# QA Meta dalam mode manual

## Rekomendasi sebelum uji aktual

Inspeksi SocialController, RefreshSocialToken dan ThreadsTest menunjukkan kedua jalur pembaruan memakai kunci yang sama per akun. Belum ditemukan uji khusus benturan manual dan scheduler di ThreadsTest. Rekomendasi berikutnya adalah pengujian terisolasi dengan Redis uji dan respons Meta tiruan. Hanya catatan diperbarui, tanpa tes baru atau penjadwalan.

Tujuan memeriksa integrasi langsung dan kelayakan refresh setelah [[2026-12-21-Mode-Manual]]. Kondisi awal dan akhir tiga tugas ON tanpa pemicu. Start berulang tidak menggandakan proses. Heartbeat scheduler dan worker bergerak, tanpa job gagal dalam satu jam. Listener timeout sekali lalu lulus dua kali masing-masing 54 pemeriksaan. Delapan pemeriksaan HTTPS dari PC yang sama lulus.

Identitas Instagram Unified, Threads dan Facebook Pages terverifikasi langsung melalui Laravel pada 14.43 WIB. Metadata dan event verifikasi diperbarui, kredensial akun tetap. Regresi lokal 25 tes dan 726 asersi lulus. Tidak ada publikasi atau perubahan layanan. Bukti di docs/gates/G2E.md.

Permintaan sebelum waktu minimum terblokir HTTP 409 tanpa panggilan refresh ke Meta. Uji aktual paling awal 22 Desember pukul 21.08.10 WIB. Jadwal satu kali menunggu persetujuan operator. AC-SOC-08 dan G2 masih terbuka. G3 belum dimulai.
