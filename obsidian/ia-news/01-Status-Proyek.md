# Status proyek

[[2026-12-23-G2E-Reviewer-Lokal]] mencatat instans uji reviewer terisolasi yang kini memiliki route HTTPS publik. Login dan batas peran lulus melalui Cloudflare dari PC operator. Callback Meta reviewer dan uji jaringan independen belum ada, sehingga App Review belum siap. G2 tetap terbuka.

Usulan 22 Desember dalam [[2026-12-22-Aktivitas]] adalah indikator kesiapan refresh Threads di Akun Sosial. Belum diimplementasikan.

[[2026-12-22-Aktivitas]] mencatat tes benturan refresh yang lulus serta menu Aktivitas Admin. Uji aktual Threads masih terpisah.

Sebelum refresh aktual, disarankan menguji benturan refresh manual dan terjadwal dalam lingkungan uji. Lihat [[2026-12-22-QA-Meta-Manual]].

[[2026-12-22-QA-Meta-Manual]] mencatat verifikasi langsung tiga koneksi Meta. Refresh aktual Threads menunggu usia minimum 24 jam. G2 tetap terbuka.

Publikasi domain informasi ditunda sampai development selesai. Prioritas yang disarankan adalah uji refresh Threads G2E saat memenuhi syarat.

[[2026-12-22-Halaman-Publik]] tersedia sebagai pratinjau lokal. Kontak, retensi dan penerbitan masih menunggu konfirmasi.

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

23 Desember 2026 · [[2026-12-23-Dashboard-Threads]] Dashboard dan refresh manual Threads lulus. Sinyal worker, scheduler dan HTTPS terlambat. G2 terbuka.

23 Desember 2026 [[2026-12-23-QA-Manual-Monitoring]] QA manual lulus, tiga tugas OFF. HTTPS otomatis lulus. Refresh otomatis aktual masih tertunda.

23 Desember 2026 [[2026-12-23-G2E-Ketahanan-OAuth]] QA simulasi OAuth tiga platform lulus. G2 tetap terbuka.

23 Desember 2026 [[2026-12-23-G2-Multi-Account]] Pengaturan multi-account dan riwayat per akun lulus tes terisolasi. G2 tetap terbuka.

23 Desember 2026 [[2026-12-23-F03-Profil-Brand]] F03 siap diuji Admin. G2 tetap terbuka.

23 Desember 2026 [[2026-12-23-F03-Brand-Kit]] Brand Kit dan panduan penulisan lulus QA terisolasi. G2 tetap terbuka.

23 Desember 2026 [[2026-12-23-F03-Perlindungan-Aset]] QA perlindungan aset dan pemulihan ZIP uji lulus. G2 tetap terbuka.

23 Desember 2026 [[2026-12-23-G2E-Integration-Center]] Menu Integrasi tersedia bagi Admin lokal. G2 tetap terbuka.
23 Desember 2026 [[2026-12-23-G2E-Diagnostic-Center]] Diagnostik tersedia, pengujian langsung belum dilakukan. G2 tetap terbuka.
23 Desember 2026 [[2026-12-23-G2E-Diagnostic-Live]] Uji langsung tiga akun Meta dan tiga callback lulus 6/6. G2 terbuka.
23 Desember 2026 [[2026-12-23-G2E-OAuth-Resilience]] Pemulihan stop/start lulus. Refresh aktual tertahan guard waktu yang sah. G2 terbuka.
23 Desember 2026 [[2026-12-23-G2E-Refresh-Gate]] Job refresh Threads dijalankan dan tertahan guard 24 jam tanpa perubahan status. G2 terbuka.
23 Desember 2026 [[G2E-Meta-App-Review]] Paket kepatuhan App Review Meta dibuat sebagai draf internal. Belum ada pengajuan eksternal. G2 terbuka.
23 Desember 2026 [[2026-12-23-G2E-Compliance-Local]] Tes lima halaman kepatuhan lokal lulus. Kontak meccacoding@gmail.com terpasang dan ready=false, jadi belum siap publikasi. G2 terbuka.
23 Desember 2026 [[2026-12-23-G2E-Compliance-Tunnel]] Host publik diterima oleh pratinjau. Kelima halaman berhasil ditampilkan melalui HTTPS dari PC operator. Draf terlihat publik. G2 tetap terbuka.
23 Desember 2026 [[2026-12-23-G2E-Compliance-Release]] Lima halaman kepatuhan menjadi release candidate. Arya Wiratama dan email publik terpasang. Kebijakan masa simpan dipilih operator. App Review belum diajukan dan G2 terbuka.
23 Desember 2026 [[2026-12-23-G2E-App-Review-Readiness]] URL kepatuhan dan tiga callback diperiksa. Paket App Review diperbarui. Akses reviewer ke aplikasi lokal, uji jaringan kedua dan bukti dashboard masih tertunda. G2 terbuka.
23 Desember 2026 [[2026-12-23-G2E-Media-Trial-Audit]] Halaman pemilihan gambar privat dan akun serta pemeriksaan kesiapan server dibuat. Posting API belum aktif. Instagram dan Threads menunggu izin, Facebook Pages unverified. G2 terbuka.
