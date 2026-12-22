# Kesiapan App Review Meta · 21 Desember 2026

**Keputusan audit lokal — tunda pengajuan eksternal.** Pengujian internal terbatas pada pengguna yang memiliki peran di masing-masing aplikasi Meta dapat dilanjutkan sesuai izin yang tersedia. Peran Admin di Laravel tidak memberi peran Meta. Jika pengguna di luar peran akan memberi otorisasi, tentukan cakupan review dan tingkat akses per aplikasi terlebih dahulu. [Ketentuan App Review](https://developers.facebook.com/docs/app-review/)

## Bukti konfigurasi

Pemeriksaan dilakukan pada konfigurasi efektif CLI Laravel dengan cache aktif, perbandingan privat terhadap .env, daftar rute, kode provider, Caddyfile dan transaksi PostgreSQL baca-saja. Tidak ada koneksi ke Graph API atau dashboard privat. Nilai yang sama di cache dan .env tidak menjamin kredensial masih valid. Tidak ada pengujian ulang runtime FrankenPHP atau HTTPS publik pada audit ini.

| Koneksi | Konfigurasi efektif | Izin untuk demonstrasi G2 | Batas bukti |
|---|---|---|---|
| Instagram | UnifiedLoginProvider, Graph v27.0 dari nilai bawaan karena INSTAGRAM_GRAPH_VERSION tidak diisi | Identitas bisnis dan daftar profil yang ditugaskan, id dan username | Provider mengisi instagram_basic secara tetap setelah membaca profil. Konfirmasi izin efektif pada konfigurasi Unified Login. Jangan berasumsi izin Instagram Login langsung berlaku di sini. |
| Threads | ThreadsOAuthProvider, OAuth Threads terpisah | threads_basic untuk id dan username | Scope diminta di URL dan dicatat statis oleh adapter. Pastikan akses produk pada dashboard. [Koleksi resmi Threads](https://www.postman.com/meta/threads/collection/dht3nzz/threads-api) |
| Facebook Pages | FacebookPagesProvider, Graph v27.0 dikonfigurasi | pages_show_list dan pages_read_engagement sesuai pemeriksaan kode | Daftar izin diambil dari me/permissions saat pemeriksaan terakhir. Tugas tiap Halaman diperiksa terpisah. [Pages API](https://developers.facebook.com/docs/pages-api/getting-started/) |

Ketiga provider aktif. ID, secret, redirect URI serta kedua ID konfigurasi yang dipakai sama dengan .env. ID aplikasi Instagram dan Facebook Pages berbeda. Periksa dua dashboard induk secara terpisah dan konfirmasi pemetaan kredensial produk Threads ke aplikasi induknya. Jangan menyimpulkan aplikasi induk dari perbedaan ID produk saja.

Ketiga koneksi memiliki verified_at dan connected_limited. Ketiganya mencatat review_status=pending secara lokal. MetaProvider::appId memberi nilai pending saat registrasi lokal. Ini tidak membuktikan pengajuan pernah dikirim ke Meta. Debug dan publikasi otomatis mati. Hanya peran Laravel Admin memiliki social.connect.

URI berikut cocok dengan pembentukan URL di aplikasi dan daftar jalur listener. Cocokkan persis di produk masing-masing, termasuk skema dan tanpa garis miring tambahan.

- Instagram — https://oauth-dev.guardianofnight.my.id/oauth/instagram/callback
- Threads — https://oauth-dev.guardianofnight.my.id/oauth/threads/callback
- Facebook Pages — https://oauth-dev.guardianofnight.my.id/oauth/facebook/callback

## Prioritas pengurangan izin

Facebook menyimpan 12 izin dari otorisasi terakhir. Daftar ini bisa mencakup izin terdahulu dan tidak mengungkap dengan pasti pilihan konfigurasi terkini.

| Kelompok | Izin tercatat | Tindakan |
|---|---|---|
| Dibutuhkan kode saat ini | pages_show_list, pages_read_engagement | Pertahankan sebagai acuan uji. Tunjukkan pemilih Halaman dan verifikasi identitas. Periksa penggunaan yang diterima Meta untuk setiap izin. |
| Identitas dasar | public_profile | Periksa izin bawaan dari produk login. Jangan menjanjikan penghapusan izin bawaan. |
| Bergantung pada akses aset | business_management | Periksa kepemilikan dan penugasan aset bisnis. Uji konfigurasi terpisah sebelum menyimpulkan izin ini dapat dihapus. |
| Tidak ditemukan kebutuhan pada alur G2 | email, read_insights, pages_manage_metadata, pages_read_user_content, pages_manage_posts, pages_manage_engagement, facebook_creator_marketplace_discovery, facebook_branded_content_ads_brand | Keluarkan dari usulan G2 kecuali ada fitur yang dibuktikan atau dependensi produk terdokumentasi. Jangan mencabut grant aktif saat audit. |

Usulan uji berikutnya adalah konfigurasi Facebook terpisah dengan aset uji. Bandingkan daftar izin efektif sesudah persetujuan, daftar Halaman, tugas tiap Halaman, verifikasi dan reconnect. Jangan mengganti konfigurasi lama sampai hasil berhasil. Jangan meminta izin publikasi Instagram, Threads atau Pages untuk demo koneksi G2.

## Verifikasi bisnis dan akses

1. Untuk masing-masing aplikasi, catat pemilik portofolio, status verifikasi bisnis, mode aplikasi, tipe penggunaan internal atau pihak ketiga, serta Standard/Advanced Access per izin. Semua ini belum terkonfirmasi.
2. Jika dashboard meminta Business Verification, siapkan identitas legal organisasi, alamat, kontak dan bukti kepemilikan yang konsisten sesuai pilihan dokumen pada dashboard. Serahkan dokumen sensitif hanya melalui kanal resmi Meta. Jangan menyimpan salinan di repo.
3. Bila mengelola data bisnis milik klien, periksa kelayakan dan Access Verification untuk Tech Provider secara terpisah. Jangan menganggap status bisnis terverifikasi otomatis memberikan Advanced Access. [Panduan Tech Provider](https://developers.facebook.com/docs/development/release/tech-providers)
4. Catat bukti tersamarkan per aplikasi dari Basic Settings, Permissions and Features, Verification dan status pengajuan. Periksa formulir penanganan data dan permintaan verifikasi identitas bila ditampilkan. [Panduan pengajuan](https://developers.facebook.com/docs/app-review/submission-guide/)

## Privasi dan penghapusan

Tidak ditemukan rute atau halaman publik di repo untuk kebijakan privasi, instruksi penghapusan, callback penghapusan, deauthorization atau syarat penggunaan. Halaman di luar repo belum diperiksa. Periksa apakah produk meminta kolom tambahan seperti syarat penggunaan atau deauthorization. Host OAuth khusus hanya menerima GET pada jalur callback tertentu. Pertahankan batas ini.

- Sediakan halaman HTTPS publik tanpa login di host terpisah. Usulan jalur /privacy dan /data-deletion belum diterbitkan. Periksa akses dari jaringan luar sebelum mengisi Basic Settings.
- Kebijakan perlu mencerminkan operator dan kontak nyata, data profil, ID bisnis dan Halaman, izin, tugas, token terenkripsi, tujuan pemrosesan, pihak pemroses, akses internal, retensi, cadangan, hak pengguna dan cara meminta penghapusan. Konfirmasi periode retensi dan waktu tanggapan dengan operator sebelum publikasi.
- Pilih URL instruksi atau callback sesuai opsi dashboard. Untuk tahap manual, jelaskan kanal permintaan, verifikasi pemilik tanpa meminta kata sandi atau token, cakupan, waktu tanggapan dan konfirmasi hasil. Jika memilih callback, verifikasi signed_request dan kembalikan URL status serta kode konfirmasi. [Ketentuan penghapusan Meta](https://developers.facebook.com/docs/development/create-an-app/app-dashboard/data-deletion-callback/)
- SocialAccounts::disconnect menghapus token lokal akun dan melepas grant jika tidak lagi dipakai. Identitas, riwayat, notifikasi dan kemungkinan salinan cadangan memerlukan proses terpisah. Uji permintaan pada data sintetis termasuk grant bersama, dokumentasikan retensi yang sah dan penanganan setelah restore. Disconnect saja belum membuktikan penghapusan menyeluruh.

## Paket pengajuan eksternal

- [ ] Konfirmasi nama aplikasi, ikon, kategori, tujuan, kontak aktif, domain dan setiap URL publik pada dashboard yang tepat.
- [ ] Sediakan lingkungan demonstrasi HTTPS terisolasi dan stabil selama review. UI .test tidak dapat dijangkau reviewer eksternal. Mode manual dapat mematikan callback. Jangan membuka seluruh development atau memberi akses ke Admin nyata. Siapkan otorisasi terbatas untuk demonstrasi di lingkungan uji.
- [ ] Siapkan instruksi masuk, aset uji dan langkah per izin. Sertakan panggilan API berhasil sesuai jendela waktu yang diminta dashboard. Panduan pengajuan menyebut 30 hari. Pastikan kembali syarat terkini setiap produk.
- [ ] Rekam alur dari masuk, Akun Sosial, persetujuan, pemilihan profil atau Halaman, verifikasi hingga putus lokal. Tunjukkan manfaat setiap izin. Gunakan keterangan bahasa Inggris jika UI Indonesia. Hindari merekam rahasia, URL callback lengkap dan profil nyata.
- [ ] Uji tautan dan demo dari luar jaringan. Dokumentasikan keputusan tiap izin, pembatasan dan tanggal pemeriksaan. Jangan mengubah status lokal menjadi approved tanpa bukti.

## Cara memeriksa ulang

Periksa config/social.php, app/Domain/Social/Providers, SocialAccounts.php, routes/web.php, bootstrap/app.php dan tools/g0/Caddyfile. Gunakan php artisan route:list --json dan periksa hanya kolom URI. Bandingkan nilai konfigurasi secara lokal sebagai boolean. Jangan menyalin konfigurasi utuh. Untuk izin gunakan hanya scopes dan status dari baris konfigurasi aktif dalam transaksi baca-saja. Lihat [audit G2E](../gates/G2E.md) untuk batas bukti multi-account dan tes tiruan. App Review tidak menggantikan syarat G2 maupun persetujuan manusia untuk publikasi.
