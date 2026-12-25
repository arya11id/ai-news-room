# G2E · Audit OAuth 21 Desember 2026

## Pembaruan 22 Desember 2026 WIB

Ketiga tugas Windows sudah ON dengan nol pemicu otomatis. Start ulang saat ON mempertahankan satu proses per tugas. Tidak dilakukan stop atau reboot dalam sesi ini. Dua pengamatan heartbeat membuktikan scheduler dan worker berjalan. Pada 14.45.26 umur heartbeat 25 dan 22 detik, tanpa job gagal tercatat dalam satu jam terakhir. Pemindaian Threads terdaftar menit ke-15 setiap jam.

Laravel CLI 8.5.13 memanggil SocialAccounts::verify tanpa refresh pada konfigurasi aktif. Event verified tercatat untuk Instagram Unified pukul 14.43.31, Threads 14.43.32 dan Facebook Pages 14.43.35. Identitas cocok. Ciphertext akun dan referensi grant tetap sama. Status connected_limited dan publish=false untuk ketiganya. Hasil ini tidak membuktikan izin posting, login baru atau status App Review.

Listener sempat timeout pada batas 3 detik. Dua pengulangan tanpa restart lulus 54 pemeriksaan masing-masing. Delapan pemeriksaan HTTPS publik dari PC yang sama lulus. Belum ada bukti baru dari jaringan independen. Regresi terisolasi node tests/run-g1.mjs --social lulus 25 tes, 726 asersi.

AC-SOC-08 masih sebagian. Waktu paling awal untuk refresh manual dari issued_at adalah 22 Desember 2026 pukul 21.08.10 WIB. Uji pengaman sebelum waktunya dengan HTTP keluar diblokir dan transaksi dibatalkan menghasilkan HTTP 409 dan ciphertext tetap. Tidak ada refresh aktual dalam pengujian ini. Pemindaian otomatis memerlukan sisa masa berlaku maksimal 14 hari. Uji aktual perlu memeriksa event refreshed, perpanjangan tanggal token, identitas yang sama, dan batas grant yang tidak berubah.

**G2 terbuka. G3 belum dapat dimulai.** Kriteria diambil dari 11_TEST_PLAN.md, keputusan gate dari 12_ROADMAP_TRACEABILITY.md dan 20_OAUTH_FIRST_IMPLEMENTATION_PLAN.md. Bukti lokal menggunakan HTTP tiruan dan PostgreSQL uji. Kolom terakhir menjelaskan batas bukti dan hal yang masih perlu dilakukan.

## Inventaris

Ringkasan 18 kriteria mencakup 7 lulus lokal, 8 dengan bukti sebagian, dan 3 ditunda. Regresi Edge aplikasi utama lulus pada desktop dan seluler tanpa temuan axe atau galat browser.

Referensi pembanding meliputi [Instagram API](https://www.postman.com/meta/instagram/documentation/6yqw8pt/instagram-api), [Threads Refresh Access Token](https://www.postman.com/meta/threads/request/34203612-7a45f35b-0646-4d4e-ace7-5b32ad56f327) dan [Pages API](https://developers.facebook.com/docs/pages-api/getting-started/). Dokumentasi umum tidak membuktikan konfigurasi Unified Login atau hak akses aplikasi tertentu.

Transaksi baca-saja di database pengembangan melalui AccountDirectory menemukan satu akun pada konfigurasi aktif masing-masing platform Meta. Ketiganya memiliki verified_at, connected_limited dan publish=false. Ketiga platform mencatat review_status=pending secara lokal. Dashboard provider dan validitas token saat ini tidak diperiksa langsung.

| Platform | Bukti dan batas |
|---|---|
| Instagram Unified | Satu koneksi saat ini tanpa tanggal kedaluwarsa. Satu koneksi lama dikecualikan. Dua profil profesional berbeda belum terbukti. |
| Threads | Satu profil. Refresh belum memenuhi syarat saat diperiksa. Masa otorisasi dicatat terpisah. |
| Facebook Pages | Satu Halaman. Izin dan tugas tersimpan tidak membuktikan persetujuan publikasi. Periksa kembali cakupan izin aplikasi sebelum rilis. |
| TikTok | Login Kit ditunda operator. Belum ada adapter aktif atau bukti keputusan audit. |

## Matriks bukti

Nama tes merujuk ke tests/Feature. Lulus lokal hanya mencakup skenario yang disebutkan. Baris lintas platform belum mencakup TikTok.

| AC-SOC | Hasil | Bukti dan batas |
|---|---|---|
| 01 | Lulus lokal | InstagramTest, DirectInstagramTest, ThreadsTest, FacebookPagesTest memeriksa redirect Admin dan parameter aplikasi. OAuthStateTest mengikat sesi dan aktor. Tidak ada input sandi sosial. |
| 02 | Lulus lokal | InstagramTest menolak callback ganda sebelum finish, parameter ambigu dan tiket ulang. OAuthStateTest menguji konsumsi sekali dan kedaluwarsa. ThreadsTest menolak pertukaran lintas platform. Uji HTTP memakai cache array. |
| 03 | Lulus lokal | InstagramTest memeriksa pembatalan, pesan UI dan nol akun. FacebookPagesTest dan ThreadsTest menguji pembatalan tanpa pertukaran kode. |
| 04 | Sebagian | Host dan redirect salah ditolak. Konfigurasi lokal secure session aktif dan debug mati. Bukti HTTPS historis di G2C.md. Belum ada pengujian lintas host baru pada sesi ini. |
| 05 | Sebagian | DirectInstagramTest menyimpan dua profil Unified dan InstagramTest dua profil jalur Facebook. Perlu dua profil nyata atau pengecualian terdokumentasi. |
| 06 | Lulus lokal | Reconnect Unified menolak profil lain, jumlah tetap dua, ciphertext profil kedua tetap sama setelah disconnect pertama. |
| 07 | Sebagian | ThreadsTest menyimpan dua akun dengan grant independen. Profil nyata kedua ditunda. |
| 08 | Sebagian | ThreadsTest menguji batas umur, grant tidak aktif, reconnect, rotasi gagal dan sukses, identitas berubah serta isolasi. Refresh nyata masih terbuka. |
| 09 | Sebagian | FacebookPagesTest memeriksa dua halaman hasil paginasi dengan grant bersama dan token terpisah. Pemilihan dua Halaman nyata belum diuji. |
| 10 | Sebagian | FacebookPagesTest menolak izin kurang dan ID di luar daftar. SocialStatusTest memblokir tugas CREATE_CONTENT yang tidak ada. Konfirmasi izin minimum di dashboard masih diperlukan. |
| 11 | Ditunda | MockProviderTest menguji PKCE generik. Belum ada pembuktian verifier TikTok. |
| 12 | Ditunda | Dua open_id dan rotasi atomik TikTok belum diuji. |
| 13 | Sebagian | OAuthStateTest memeriksa ciphertext dan serialisasi. Tes provider memeriksa props, API, event dan payload job. Pemindaian tiga berkas storage/logs menemukan nol kecocokan penanda fixture terpilih dan parameter URL sensitif. Tidak mencakup semua format log, tunnel atau telemetri eksternal. |
| 14 | Lulus lokal | SocialStatusTest memeriksa HTTP 403 untuk Viewer saat connect dan disconnect ketiga platform serta tidak ada perubahan status. |
| 15 | Lulus lokal | SocialStatusTest memeriksa izin dan tugas. Publikasi selalu diblokir di fase ini termasuk saat izin tercatat. Kebijakan penerbitan G5 belum diuji. |
| 16 | Sebagian | Tes tiap platform memisahkan putus lokal dari pencabutan provider. FacebookPagesTest menyimulasikan pencabutan. Tidak ada akses nyata yang dicabut. |
| 17 | Lulus lokal | ThreadsTest menyimulasikan 503, memeriksa metadata aman, nol akun baru dan redirect Instagram tetap berfungsi. Tidak menyimulasikan gangguan semua API sekaligus. |
| 18 | Ditunda | Belum ada pencatatan keputusan audit dan pembatasan posting TikTok yang diuji pada adapter resmi. |

## Perubahan dan reproduksi

- `node tests/run-g1.mjs --social-browser` lulus di Edge dengan data sintetis. Akun Sosial terisi pada lebar 320, 375, 768, 1024 dan 1366 piksel, notifikasi kosong dan aktif pada 375 dan 1366 piksel. Tidak ditemukan pelanggaran axe atau galat browser.

- InstagramCallback menangani tiga jalur Meta. Parameter ganda, array, dan kombinasi code dengan error ditolak sebelum reservasi. Cache::add memakai hash state selama 600 detik. Konsumsi final tetap dikunci di PostgreSQL. Jika tiket kedaluwarsa, mulai ulang dari tombol Hubungkan.
- SocialAccounts memeriksa grant aktif pada aplikasi yang sesuai sebelum mengirim permintaan dan memeriksa kembali status sebelum menyimpan keberhasilan.
- Sebelum perbaikan dua callback menghasilkan 303 alih-alih 400. Tes grant tidak aktif juga mencatat satu permintaan berlebih. Semua regresi tersebut kini lulus.
- `node tests/run-g1.mjs --social` lulus 25 tes dan 726 asersi termasuk OAuthStateTest dan MockProviderTest. `node tests/run-g1.mjs --browser` menjalankan 40 tes backend dengan 889 asersi termasuk subset OAuth. PHP CLI 8.5.13, FrankenPHP uji 8.5.11. Redis lock, cache, worker uji dan scheduler lulus.

## Keputusan berikutnya

Catat dua identitas per provider atau bukti keterbatasan izin dan persetujuan eksplisit sesuai roadmap. Lengkapi bukti refresh Threads dan keputusan review. Saat dokumen tersedia, lanjutkan G2D lalu ulangi pemeriksaan lintas empat provider. Jangan menghitung tes tiruan sebagai persetujuan provider. Auto-publish tetap mati.
