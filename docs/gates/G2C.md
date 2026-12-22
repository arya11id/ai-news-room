# G2C Facebook Pages

## Uji langsung 21 Desember 2026

Satu Halaman tersimpan pukul 21.26.57 WIB dan berhasil diverifikasi pada 21.27.11 WIB. Callback diproses 21.26.43 WIB. Status connected_limited. PostgreSQL mencatat tujuh tugas Halaman. Waktu verifikasi Instagram dan Threads tidak berubah.

Meta mengembalikan 12 izin pengguna, termasuk pages_manage_posts dan business_management. Konektor memerlukan pages_show_list dan pages_read_engagement. Tinjau kembali hak tambahan di konfigurasi Facebook Login for Business sebelum penggunaan lebih luas. Tidak ada penerbitan konten. Auto-publish tetap nonaktif.

## Implementasi

Variabel META_FACEBOOK_* terpisah di config/social.php. Laravel mengikat state, tiket dan pilihan Halaman ke sesi. Listener tools/g0/Caddyfile meneruskan GET /oauth/facebook/callback. FacebookPagesProvider memakai ID konfigurasi dan menelusuri /me/accounts dengan cursor. Token pengguna disimpan terenkripsi pada grant. Tiap Halaman mempunyai token terenkripsi sendiri dan daftar tugas. Batas akses lokal mengikuti masa berlaku token pengguna. Itu bukan pengukuran kedaluwarsa token Halaman secara mandiri.

SocialController hanya meneruskan ID, nama dan tugas ke pemilih Halaman. Verifikasi memeriksa identitas token Halaman, grant pengguna dan akses Halaman terkini. Pemutusan terakhir membersihkan token grant lokal. Rujukan [koleksi Facebook resmi Meta](https://www.postman.com/meta/facebook/http-request/23987686-4437f4e3-569e-4982-95ba-69a9c2452500).

## Bukti QA

- node tests/run-g1.mjs --social lulus 16 tes dan 496 asersi. Mencakup dua Halaman sintetis, pagination, pilihan tidak sah, pembatalan, perubahan grant, pemutusan terisolasi dan token dicabut.
- npm.cmd run build dan node tests/run-g1.mjs --social-browser lulus. Edge dengan data sintetis pada 320, 375, 768, 1024 dan 1366 piksel. Tombol simpan diuji untuk nol serta dua pilihan. Tidak ada pelanggaran axe yang terdeteksi.
- Cache konfigurasi dan rute diperbarui. Hanya listener callback 18081 dimuat ulang dengan izin operator. Lulus 54 tes lokal dan 8 pemeriksaan HTTPS publik dari PC.

Uji dua Halaman nyata dari satu login masih terbuka. Sign-off G2 juga menunggu persyaratan konektor lain. Untuk menonaktifkan Facebook Pages, atur META_FACEBOOK_ENABLED=false dan perbarui cache konfigurasi. Pertahankan APP_KEY serta koneksi lama.
