# Pusat Notifikasi

Lanjutan [[2026-12-21-Siklus-Token]]. Lonceng di layout bersama membuka /notifications. Pengguna dengan social.view melihat jumlah peringatan aktif belum dibaca, riwayat, tautan akun, dan aksi baca per akun atau massal. Scheduler dan browser memeriksa tiap menit.

Dua tabel baru oauth_alerts dan oauth_alert_reads. Cache konfigurasi menyebabkan pemeriksaan target uji awal gagal tetapi PHP keluar dengan kode 0. Migrasi aditif diterapkan di database pengembangan sebelum uji. Guard diperbaiki dan diuji mengembalikan 1 untuk target yang salah. Migrasi uji terpisah berhasil. Cache rute dibangun ulang. Permintaan tamu lokal dialihkan ke login dengan HTTP 302.

36 tes dan 784 asersi lulus. Redis, worker uji dan scheduler lulus. Build 608 modul. Edge tanpa temuan axe atau galat browser. Lihat docs/gates/G2-Notifications.md. Tidak ada OAuth langsung atau publikasi. G2 tetap terbuka.
