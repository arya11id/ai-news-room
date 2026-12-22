# Siklus token OAuth

Lanjutan [[2026-12-21-QA-Gabungan]]. Akun Sosial menampilkan peringatan saat halaman dimuat dan filter untuk akun yang perlu diperiksa. Ambang peringatan 14 hari. Koneksi lama dan akun yang diputus sengaja dikecualikan.

Laravel memeriksa antrean refresh setiap jam pada menit 15. Threads dan Instagram Login langsung memakai job RefreshSocialToken dengan Redis lock per akun. Token harus masih berlaku, berusia minimal 24 jam dan tersisa maksimal 14 hari. Otorisasi Threads tetap terpisah. Instagram Unified dan Facebook Pages memakai verifikasi dan otorisasi ulang. Tidak ada refresh paksa, restart atau publikasi.

Uji lokal node tests/run-g1.mjs --social lulus 18 tes dan 567 asersi. Build berhasil. Edge --social-browser lulus pada 320, 375, 768, 1024 dan 1366 px termasuk filter peringatan, tanpa temuan axe atau galat browser. artisan schedule:list memuat dua jadwal. Tugas Windows Redis dan Scheduler berjalan. Hasil rotasi dari Meta masih menunggu akun memenuhi syarat. G2 tetap terbuka.

Rujukan [Instagram Login](https://developers.facebook.com/docs/instagram-platform/instagram-api-with-instagram-login/business-login/) dan [Threads](https://www.postman.com/meta/threads/request/34203612-7a45f35b-0646-4d4e-ace7-5b32ad56f327).
