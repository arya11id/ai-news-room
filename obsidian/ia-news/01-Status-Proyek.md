# Status proyek

[[2026-12-21-Audit-App-Review]] merekomendasikan penundaan pengajuan eksternal. Status resmi Meta dan verifikasi bisnis belum diketahui.

[[2026-12-21-G2E]] mencatat audit seluruh 18 kriteria. Tujuh lulus lokal, delapan sebagian dan tiga ditunda. G2 belum sign-off.

Rekomendasi 21 Desember 2026 di [[2026-12-21-QA-Gabungan]] adalah audit bukti AC-SOC-01 sampai AC-SOC-18. G2 masih terbuka.

Windows menggunakan [[2026-12-21-Mode-Manual]]. Jalankan `newsroom start` sebelum menguji callback, worker dan scheduler. Akhiri dengan `newsroom stop`.

[[2026-12-21-Pusat-Notifikasi]] tersedia bagi pengguna dengan izin melihat akun sosial. Riwayat dimulai sejak fitur diaktifkan.

[[2026-12-21-Siklus-Token]] menambahkan peringatan dan refresh terjadwal. Rotasi langsung ke Meta belum diuji.

[[2026-12-21-QA-Gabungan]] lulus secara lokal untuk tiga platform. Publikasi tetap dinonaktifkan dan G2 masih terbuka.

G2C memiliki satu Halaman terverifikasi. Lihat [[2026-12-21-Facebook-Pages]]. G2 belum sign-off.

Instagram Unified Login dan satu profil Threads terverifikasi. Operator menunda profil Threads kedua. Refresh nyata belum diuji. Lihat [[2026-12-21-QA-Instagram-Threads]].

Diperbarui 21 Desember 2026. Pembuatan memori ini tidak menjalankan ulang pengujian aplikasi.

## Lingkungan

Windows 11 dan EnvKit tanpa Docker. Laravel 13, target PHP 8.5, React 19, TypeScript, Inertia dan Tailwind 4. PHP CLI terakhir teramati 8.5.13, runtime FrankenPHP 8.5.11. PostgreSQL dan Redis disediakan operator. File lokal privat secara default.

Tugas Windows yang telah dibuat adalah AI Newsroom G0 Callback, AI Newsroom G1 Redis dan AI Newsroom G1 Scheduler. Worker memakai queue:work redis, tanpa Horizon. Pengujian login setelah reboot belum terdokumentasi.

Pembaruan 21 Desember 2026 pukul sekitar 08.22 WIB. META_INSTAGRAM_ENABLED diaktifkan setelah verifikasi konfigurasi lokal. Laravel melaporkan instagram_ready=yes dan 54 tes listener lulus. Regresi terbaru lulus 23 tes dan 364 asersi, termasuk tiket callback yang ditolak untuk Admin lain. Login nyata dan dua akun profesional belum diuji.

## Gate

- G0. HTTPS publik lulus delapan pemeriksaan dari runner GitHub pada 19 Desember 2026. Bukti ada pada https://github.com/arya11id/ai-news-room/actions/runs/50503620357. Firewall Public FrankenPHP tetap luas sesuai keputusan operator. Privasi log Cloudflare dan rate limiting publik belum terverifikasi penuh.
- G1. QA lokal lulus. Auth, RBAC, unggah dan unduh privat, backup serta Status Sistem tersedia. Restore terisolasi pernah diuji, tidak diulang pada QA terakhir. Penyempurnaan backup ditunda.
- G2A. Social Account Manager dan adapter Instagram melalui Facebook Login for Business tersedia secara lokal. OAuth nyata belum diuji dan aktivasi Instagram masih nonaktif pada pemeriksaan terakhir.
- G2B. Konfigurasi Threads terbaca. Adapter belum tersedia.
- G2C. Adapter Facebook Pages dan pemilih Page belum selesai.
- G2D. TikTok ditunda karena dokumen belum tersedia.
- G3 sampai G6 menunggu prasyarat. G2 belum sign-off.

## Perbaikan callback terakhir

Callback publik memakai oauth-dev.guardianofnight.my.id melalui loopback 127.0.0.1:18081. tools/windows/callback.ps1 menetapkan PHPRC ke php.ini FrankenPHP EnvKit. Pengalihan awal ke PHP menghasilkan 500. Setelah launcher memakai php.ini EnvKit, 54 pemeriksaan lokal dan delapan pemeriksaan HTTPS publik lulus. Konfigurasi EnvKit tidak diubah.

Hanya GET Instagram yang lolos matcher diteruskan ke Laravel. Threads, Facebook dan TikTok masih mendapat respons statis. Display errors listener nonaktif. Root dan login publik ditolak.

## Bukti pengujian terakhir

npm test lulus 22 tes dan 336 asersi, beserta Redis lock dan queue. Build TypeScript dan Vite sebelumnya lulus. Edge halaman Akun Sosial kosong lulus pada 320, 375, 768, 1024 dan 1366 piksel. Interaksi akun terisi dan callback lintas host belum memiliki bukti browser lengkap. Delivery Gate antislop G2A belum selesai.

## Konfigurasi tanpa nilai rahasia

Pemeriksaan terbaru ada di [[2026-12-21-Pemeriksaan-Meta]]. META_APP_ID telah berubah dari aplikasi yang dahulu diverifikasi. Kredensial terbaca lokal, tetapi bukti dashboard lama tidak otomatis berlaku bagi aplikasi baru.

Instagram membaca META_APP_ID, META_APP_SECRET, META_CONFIG_ID dan META_GRAPH_API_VERSION. Nama lama META_INSTAGRAM_CONFIG_ID dan META_GRAPH_VERSION menjadi fallback. Callback berasal dari SOCIAL_OAUTH_PUBLIC_BASE_URL dan SOCIAL_OAUTH_ALLOWED_CALLBACK_HOSTS, bukan META_REDIRECT_URI.

Threads membaca THREADS_APP_ID, THREADS_APP_NAME dan THREADS_APP_SECRET. Nama operator ID_aplikasi_Threads, Nama_tampilan_Threads dan Threads_APP_SECRET tetap didukung. THREADS_ENABLED default false.

## Pekerjaan berikutnya

Periksa runtime dan konfigurasi aktif, lengkapi pengujian browser G2A dengan akun terisi serta callback lintas host, kemudian aktivasi dan uji OAuth akun nyata sesuai izin operator. Lanjutkan adapter Threads dan Facebook Pages. Jangan menyatakan token valid, izin publish tersedia atau review disetujui hanya karena konfigurasi terisi.

Dokumen rinci ada di docs/gates/G0.md, G1.md, G2A.md dan docs/audit/LOCAL_ENVKIT_AUDIT.md. Worktree memiliki perubahan lokal yang belum dikomit. Pertahankan semuanya dan periksa git status sebelum mengedit.
