# Audit lokal AI Newsroom v6.2

18 Desember 2026 WIB · Windows 11 Pro · Git `main` pada `d32266b` dengan perubahan lokal · **G0 masih terbuka**

## Hasil terbaru setelah persetujuan operator, 18 Desember 2026 pukul 12.53 WIB

- CLI PHP 8.5.13 memuat pdo_pgsql melalui baris yang diaktifkan di INI CLI EnvKit. Kunci pertama dibuat dengan 32 byte acak di .env lokal. Debug mati dan Laravel memakai Predis. Tidak ada restart layanan. Jangan membuat ulang kunci ini setelah data terenkripsi tersimpan.
- Pemeriksaan Laravel memastikan target PostgreSQL lokal sama dengan konfigurasi operator, skema public dan nol tabel pengguna. Cadangan sebelum migrasi ada di `storage/app/private/g0-pre-migration.dump`. Perintah `pg_dump -Fc` dan `pg_restore --list` berhasil. Pemulihan penuh belum diuji. Git mengabaikan cadangan dan .env.
- Artisan migrate dan db:seed melalui API Laravel berhasil. `php artisan migrate:status` menunjukkan enam Ran pada batch 1. Skema public berisi 22 tabel. Seeder menghasilkan empat peran, lima izin dan tujuh relasi. Belum ada pengguna, akun sosial atau grant.
- Probe HTTPS loopback dengan `node --use-system-ca` memvalidasi SAN dan rantai sertifikat. FrankenPHP dengan PHP 8.5.11 merespons 200 pada /up dan /login. Respons login memuat cookie Secure dan HttpOnly. PostgreSQL menyimpan satu sesi.
- Pemeriksaan Laravel dengan konfigurasi operator berhasil menulis dan membaca cache sementara, menguji persaingan lock dan membaca ukuran antrean Redis. Kunci tes dibersihkan. `npm.cmd test` pada database uji lulus 11 tes dan 123 assertion, satu job serta heartbeat. `node tests/G0/listener.mjs` lulus 54 pemeriksaan.

Bagian berikut merekam riwayat sebelum perubahan ini.

## Pemeriksaan fondasi lokal pada 18 Desember 2026 pukul 12.47 WIB

Sebelum perubahan konfigurasi, PostgreSQL 18.7 melaporkan nol tabel di luar skema sistem dan hak CREATE di public dalam transaksi baca-saja. Redis 7.4.2 merespons PING. CLI PHP 8.5.13 dapat memuat PDO PG melalui opsi per proses. File INI CLI masih menonaktifkan ekstensi tersebut. Predis tersedia di dependensi proyek. File lokal belum memiliki APP_KEY dan memilih PhpRedis.

Perintah `npm.cmd test` memeriksa target PostgreSQL uji terpisah sebelum menjalankan 11 tes dengan 123 assertion. Semua lulus. Pemeriksaan Redis meliputi persaingan lock, pelepasan lock, cache dan satu job worker. Scheduler menjalankan heartbeat dan tidak menemukan job gagal. Pengujian menggunakan kunci sementara.

## HTTPS publik pada 18 Desember 2026 WIB

Dari PC Windows pengembangan, DNS untuk `oauth-dev.guardianofnight.my.id` menghasilkan 104.21.69.146 dan 172.67.209.90. Pukul 10.45, probe Node melalui stdin dengan `--use-system-ca` memverifikasi kedua alamat dengan SNI hostname publik. Rantai sertifikat dipercaya dan SAN `*.guardianofnight.my.id` cocok. Sertifikat berlaku hingga 7 Maret 2027 pukul 03.27.13 UTC.

Pukul 10.47, `node tests/G0/public-https.mjs` dengan DNS biasa dan verifikasi bawaan Node lulus 8/8 melalui TLS 1.3. Kedua proses memerlukan akses jaringan Windows setelah sandbox mengembalikan EACCES. Respons menyertakan header Cloudflare dan CF-Ray.

- GET tanpa query untuk Instagram, Threads, Facebook Pages dan TikTok menghasilkan 400 dengan isi persis `Invalid callback`, no-store, no-referrer dan nosniff. Tidak ada cookie atau redirect. Hasil sesuai listener statis. Belum ada validasi state atau pertukaran token di endpoint publik.
- GET root, login, callback Instagram dengan slash tambahan serta HEAD callback Threads menghasilkan 404. `node tests/G0/listener.mjs` juga lulus 54 pemeriksaan lokal.
- Alat web eksternal tidak dapat membuka keempat URL dan tidak memberikan status HTTP. Setelah uji awal dari PC, [GitHub Actions](https://github.com/arya11id/ai-news-room/actions/runs/50503620357) mengonfirmasi akses jaringan kedua pada 19 Desember 2026 pukul 22.15 WIB. Semua delapan pemeriksaan lulus melalui TLS 1.3. Tidak ada perubahan Cloudflare, EnvKit atau kredensial.

## Listener lokal G0 pada 18 Desember 2026

Operator memilih `oauth-dev.guardianofnight.my.id` pada formulir dan meminta listener lokal. Saat pemeriksaan ini, proses dan layanan `cloudflared` sudah ada. Konfigurasi dashboard belum terverifikasi. Tidak ada perubahan pada tunnel, DNS, `.env`, konfigurasi EnvKit atau database.

- `frankenphp validate --config tools/g0/Caddyfile --adapter caddyfile` lulus. `Start-Process -WindowStyle Hidden` menjalankan proses terpisah. Pemeriksaan `Get-NetTCPConnection` dan `Get-CimInstance` menunjukkan PID 16184 memakai konfigurasi proyek dan hanya mendengarkan 127.0.0.1:18081. Proses EnvKit awal tetap berjalan. PID ini hanya berlaku pada saat pemeriksaan.
- `node tests/G0/listener.mjs` mula-mula menghasilkan ECONNREFUSED. Setelah listener siap, 54 pemeriksaan lulus termasuk penolakan host, metode dan path yang keliru. [Panduan listener](../gates/G0.md) menjelaskan respons statis, cara mengulang tes dan cara menghentikan proses secara terpisah.

## Riwayat pemeriksaan setelah fondasi lokal tersedia

Operator mengonfirmasi bahwa ia memiliki domain, belum memilih subdomain dan belum mendaftarkan satu pun URI di console developer. Operator mengizinkan kode dan uji callback tiruan lokal. [Matriks G0](../gates/G0.md) memisahkan hasil simulasi, situs EnvKit aktif dan syarat publik.

| Sasaran | Hasil pemeriksaan ulang |
|---|---|
| Workspace | Aplikasi, dependensi dan [hasil uji G1](../gates/G1.md) kini tersedia. Git menampilkan perubahan lama di `.gitignore` dan `config/.env.ai-newsroom.example` serta berkas aplikasi dan dokumen yang belum terlacak. `.env` tetap diabaikan Git. |
| EnvKit | `sites.json` dan Caddyfile aktif memuat host proyek. Document root mengarah ke `public/`. DNS `.test` menuju loopback. Metadata Share tidak menunjukkan pemetaan proyek. Pemeriksaan PATH, proses dan folder EnvKit yang terbaca tidak menemukan `cloudflared`. Status akun Cloudflare belum diketahui. |
| HTTPS situs aktif | Node dengan trust store Windows di luar sandbox memvalidasi rantai TLS lokal dan SAN persis. Sertifikat berlaku sampai 19 Januari 2028 pukul 02.55.23 UTC. `GET /robots.txt` mendapat 200. `/up`, `/login` dan empat path callback tanpa query mendapat 500, tanpa redirect atau Set-Cookie. Respons dinamis melaporkan PHP 8.5.11. TLS publik belum diuji. |
| Penyebab HTTP 500 | Log Laravel memuat `MissingAppKeyException`. `APP_KEY` tidak ada di file lokal. Debug aktif. Jangan membuka situs ini ke internet. Sebelum menyiapkan [enkripsi Laravel](https://laravel.com/docs/13.x/encryption), pastikan pemilik tidak menyimpan kunci lama di luar repo. Pembuatan kunci pertama perlu izin tersendiri. |
| CLI dan paket | CLI PHP 8.5.13, Composer 2.11.3, Node 22.20.0, npm 10.9.3. CLI standar belum memuat PDO PG, pgsql atau PhpRedis. Opsi `-d extension=pdo_pgsql` berhasil hanya untuk proses audit. Konfigurasi lokal memilih PhpRedis. Predis tersedia dan dipakai oleh tes saja. |
| Database operator | PostgreSQL 18.7. Transaksi `BEGIN READ ONLY` mengonfirmasi `transaction_read_only=on`. `to_regclass` tidak menemukan `public.sessions`, `users`, `migrations`, `social_oauth_sessions` atau `social_provider_apps` di skema public. Kunci aplikasi saja belum cukup untuk [sesi database](https://laravel.com/docs/13.x/session). Tidak ada inspeksi isi tabel atau migrasi. |
| Redis dan disk | Redis 7.4.2 menjawab PONG. Port PostgreSQL dan Redis masing-masing memiliki satu listener loopback dan nol listener lain saat diperiksa. ACL identitas audit mengizinkan baca/tulis pada storage, storage/app/private, storage/framework, storage/logs dan bootstrap/cache. Tidak ada public/storage. Izin efektif worker dan pemulihan backup belum terbukti. |
| Kontrak aplikasi | Empat path unik di [config/social.php](../../config/social.php) cocok dengan spesifikasi 25. Auto-publish OFF. Base URL publik dan allowlist kosong. [Route web](../../routes/web.php) hanya mendefinisikan pemeriksaan OAuth internal. Tidak ada handler callback di aplikasi aktif. |

### Perintah dan bukti tambahan

- `git --no-optional-locks status --short --branch`, `git rev-parse --short HEAD`, `git check-ignore .env`, `git diff --stat`, `Get-Content`, `Get-ChildItem`, `Get-Acl`, `Get-Process`, `Get-Command`, `GetActiveTcpListeners()` dan pembacaan metadata EnvKit tersaring menghasilkan inventaris di atas. Pemeriksaan log hanya mengeluarkan nama kelas exception dan jumlah kecocokan.
- `php -v`, `php -m`, `composer --version --no-plugins --no-scripts`, `node --version`, `npm.cmd --version` mengonfirmasi versi. Skrip dari stdin ke `php -d display_errors=0 -d extension=pdo_pgsql` memeriksa metadata PostgreSQL, melakukan rollback transaksi baca-saja dan memanggil PING serta INFO server lewat Predis.
- `curl.exe` lokal gagal pada Schannel dengan kode 35. `node --use-system-ca` di sandbox gagal memverifikasi penerbit. Pengulangan Node dengan trust store Windows berhasil. Probe mematok alamat koneksi ke 127.0.0.1, memakai SNI host lokal dan memeriksa sertifikat. Tidak ada opsi TLS tidak aman untuk situs EnvKit.
- Skrip PHP sementara melalui stdin memeriksa registry dan menjalankan `OAuthSessionService` serta `SocialOAuthManager` dengan DB dan aktor tiruan di memori. Setelah memperbaiki cara fixture menyalin baris, 67 pemeriksaan respons negatif lulus, termasuk redirect yang berubah, izin, sesi, aktor, replay, TTL, pembatalan dan PKCE Instagram sintetis. Uji ini tidak mengukur konkurensi DB. Skrip sementara tidak masuk repo.
- `php -l tests/G0/site/index.php`, `php vendor/bin/pint --test tests/G0/site/index.php`, `node --check tests/G0/probe.mjs` dan `node tests/G0/probe.mjs` lulus. Runner mula-mula mendapat 404 sebelum handler tersedia. Pengujian akhir memakai Edge dan FrankenPHP sementara di loopback. Lihat [hasil per skenario](../gates/G0.md#2-uji-penerimaan-g0).
- Fixture memakai prefix Redis acak per proses dan TTL maksimal 360 detik. Proses tes menutup port 19443 dan menghapus pasangan kunci serta sertifikat sementaranya. Tidak ada perubahan pada `.env`, konfigurasi EnvKit, DNS, layanan aktif, database operator atau aplikasi utama. Tidak ada koneksi OAuth nyata.

### Pemeriksaan naskah antislop

| Aturan | Hasil untuk dua dokumen G0 |
|---|---|
| R-02 | PASS. Pemindaian kedua berkas menemukan nol em dash. |
| R-15 | PASS. Langkah berikutnya menyebut pemilihan hostname dan verifikasi DNS serta sertifikat. |
| R-16 | PASS. Laporan memakai status HTTP dan nama perintah untuk menjelaskan hasil teknis. |
| R-17 dan R-18 | PASS. Operator mengonfirmasi belum ada pendaftaran. Laporan tidak mengklaim persetujuan provider. |
| R-36 | PASS. Laporan membedakan hasil situs EnvKit, simulasi Edge dan pemeriksaan publik yang masih tertunda. |
| R-37 | PASS. Naskah memakai bahasa Indonesia teknis untuk operator dan reviewer proyek. |
| R-38 | PASS. Dokumen menandai host contoh, usulan subdomain dan sesi sintetis. Pemeriksaan 24 tautan lokal menemukan nol target berkas yang hilang. |

Pemeriksaan tampilan dan aset visual tidak berlaku karena perubahan ini tidak menyentuh antarmuka aplikasi.

## Arsip audit pertama

Bagian 1 sampai 4 berikut merekam kondisi sebelum aplikasi tersedia. Untuk temuan yang berubah, gunakan pemeriksaan ulang di atas.

## 1. Bukti dari workspace

| Pemeriksaan | Hasil |
|---|---|
| Git awal | `main...origin/main` menurut referensi lokal. Satu perubahan sudah ada di `config/.env.ai-newsroom.example` (dua baris tambah dan dua hapus pada bidang koneksi DB). Tidak disentuh. Tidak ada fetch, staging atau commit. |
| Struktur | [AGENTS.md](../../AGENTS.md) dan 33 spesifikasi bernomor 00–32 ada di root. `docs/specs/v6.2/` dan direktori `docs/` belum ada sebelum audit. Ada panduan IDE, arsip, manifest, empat panduan `integrations/social/` dan delapan templat `hermes_profiles/*/SKILL.md`. Tidak ada bukti instalasi agent dari templat. |
| Aplikasi | Tidak ada `artisan`, `composer.json`, `package.json`, `app/`, `routes/`, `public/index.php`, `vendor/`, `database/` atau `tests/` di root. Belum ada aplikasi Laravel yang dapat diuji di sini. |
| DB | [Blueprint 24](../../24_DATABASE_MIGRATION_BLUEPRINT.md) dan `reference_migrations/` berisi 12 berkas acuan. Hitungan statis 11 + 6 + 6 + 23 + 3 + 7 = 56 deklarasi tabel, tiap fase punya berkas FK sendiri. Lint PHP lulus 12/12. Tidak ada eksekusi migration, inspeksi data bisnis atau klaim bahwa tabel sudah ada. |
| UI | 21 gambar dibaca sebagai pratinjau di memori. SHA-256 cocok untuk 20/20 entri [manifest 18](../../18_SCREENSHOT_MANIFEST.md). Gambar consent Threads tambahan di luar daftar itu. Berkas `01-social-account-settings.webp` berisi PNG, sehingga pembaca WebP murni gagal. Pembaca berdasarkan isi berhasil. Tidak ada gambar yang diubah. |
| Disk dan operasi | `storage/` dan `bootstrap/cache/` belum ada. Hak tulis runtime, isolasi file privat, backup dan pemulihan belum terbukti. Bisa menulis dokumentasi tidak membuktikan akses akun web/worker. |

## 2. Hasil lingkungan

| Komponen | Pengamatan | Implikasi |
|---|---|---|
| Windows dan EnvKit | CIM mengonfirmasi Windows 11 Pro, build 26300. Registry menampilkan 26H2, build 26300.10251 dan label ProductName lama Windows 10. EnvKit 1.0.11, EnvKit daemon dan FrankenPHP aktif. | Gunakan hasil CIM dan [pemetaan build Microsoft](https://learn.microsoft.com/en-us/windows/release-health/windows11-release-information). |
| PHP CLI EnvKit | 8.5.13 NTS x64. INI aktif di `envkit/conf/php/php.ini`. PDO, OpenSSL, mbstring, fileinfo, intl, cURL, DOM, XML, tokenizer, session, GD dan ZIP terdeteksi. **Tidak ada `pdo_pgsql`, `pgsql`, `redis`** pada `php -m`. | PHP 8.5 sesuai [Laravel 13](https://laravel.com/docs/13.x/releases). CLI belum siap untuk PDO PostgreSQL dan PhpRedis. `pgsql` diperiksa terpisah bila diperlukan. DLL PDO PG dan pgsql tersedia di folder ekstensi CLI, DLL Redis tidak terlihat di sana. |
| FrankenPHP | Biner proses aktif melaporkan FrankenPHP 1.13.0, PHP 8.5.11, Caddy 2.11.7. `php-cli -r` pada biner itu juga memberi 8.5.11. Daftar DLL proses web memuat `php_pdo_pgsql.dll`, OpenSSL, mbstring, fileinfo, intl. DLL pgsql non-PDO dan Redis tidak terlihat. | Patch PHP berbeda dari CLI. Daftar modul proses dan mode CLI bawaan tidak membuktikan ekstensi aktif pada request situs. **ENV-01 belum lulus**. Perlu respons HTTP privat yang hanya mengembalikan versi, SAPI, dan boolean ekstensi. Hindari halaman phpinfo publik. |
| Situs | Pencocokan lokal pada `sites.json` dan `share.json` tidak menemukan path repo, host aplikasi atau nama proyek. Resolusi DNS host HTTPS lokal berakhiran `.test` gagal (SocketException), sehingga pemeriksaan HEAD bersyarat tidak terkirim. | Pendaftaran proyek, document root, TLS lokal dan runtime web belum terverifikasi. Tidak menyimpulkan bahwa semua situs EnvKit mati. |
| Composer dan frontend | Composer 2.11.3 berjalan dengan PHP 8.5.13. Node.js 22.20.0 dan npm 10.9.3. | Node memenuhi [syarat dasar Vite](https://vite.dev/guide/). Kompatibilitas paket terkunci, React 19, TS, Inertia dan Tailwind 4 masih harus diuji saat tersedia manifest. |
| PostgreSQL | Proses EnvKit terlihat, TCP berhasil. Klien psql 18.7 dan server 18.7. `SHOW server_version` berhasil dengan koneksi DB dari konfigurasi lokal, transaksi default read-only. | Koneksi native terbukti. PDO Laravel, izin CRUD dan database tes kosong belum diuji. |
| Redis | Proses redis-server terlihat. TCP berhasil. redis-cli 7.4.2, `PING` → `PONG`, `INFO server` → 7.4.2. | Koneksi native terbukti. Cache, queue, mutex dan recovery lewat Laravel belum diuji. |
| Paparan dan worker | Pada saat observasi, masing-masing port DB dan Redis terkonfigurasi memiliki satu listener TCP loopback, nol non-loopback. Tidak terdeteksi proses `php.exe` Artisan dengan `queue:work`, `schedule:work` atau Horizon. | Tidak membuktikan firewall, kebijakan autentikasi, task terjadwal atau keamanan tunnel. Worker dan scheduler terpisah baru diuji pada G1. |

### Konfigurasi yang diperiksa secara privat

- `.env` root tersedia, diabaikan Git dan tidak terlacak. `config/.env` tidak ditemukan di disk walaupun tercantum di konteks IDE. Template terlacak berbeda dari file lokal. Jangan menimpa file lokal atau menyalin nilai privat ke template. Tinjau perubahan template milik operator sebelum staging.
- Ada 19 nama variabel di file lokal. `APP_NAME`, `APP_ENV`, `APP_URL`, `APP_DEBUG` terisi. Debug lokal aktif. Jangan membuka situs ini melalui tunnel umum.
- `DB_CONNECTION`, `QUEUE_CONNECTION`, `CACHE_STORE`, `SESSION_DRIVER`, `REDIS_CLIENT`, `FILESYSTEM_DISK` sesuai target PostgreSQL, Redis queue/cache, sesi database, PhpRedis dan disk local. Lock aktual dan visibilitas disk belum diuji.
- `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `REDIS_HOST`, `REDIS_PORT` terisi. `DB_PASSWORD`, `REDIS_USERNAME`, `REDIS_PASSWORD` kosong atau null. Uji native tidak memasok kata sandi. Verifikasi kebijakan akses lokal sebelum membuat jalur publik. Jangan menyimpulkan metode autentikasi server dari isian file.
- `APP_KEY`, `SESSION_SECURE_COOKIE`, `SOCIAL_OAUTH_PUBLIC_BASE_URL`, `SOCIAL_OAUTH_ALLOWED_CALLBACK_HOSTS` dan variabel aplikasi/redirect empat provider tidak terdeteksi. Kunci Laravel menjadi kebutuhan G1. Status secret store terpisah serta dashboard developer belum diketahui. Tidak ada nilai rahasia yang dicatat.

## 3. Kesiapan OAuth dan risiko eksternal

Saat audit pertama belum ada bukti domain tetap milik operator, DNS/TLS publik, empat URI yang diterima console, mode aplikasi, scope, akun tester maupun persetujuan. Tidak ada akses dashboard privat atau permintaan ke endpoint otorisasi. Alamat pada dokumen contoh tidak diuji. Status **belum diverifikasi** berlaku untuk keempat platform. Publikasi tetap diblokir secara desain.

| Provider | Yang perlu dibuktikan di console dan saat G2 | Ketergantungan eksternal |
|---|---|---|
| Instagram | Pilih Instagram Login untuk akun profesional bila sesuai use case. Periksa `instagram_business_basic`, dua akun Business/Creator dan role tester. Bila memilih Facebook Login, gunakan kontrak dan scope khusus jalur tersebut. | [Meta Instagram API](https://www.postman.com/meta/instagram/documentation/6yqw8pt/instagram-api?entity=request-23987686-ab559ffb-8e2c-4b0a-b43a-5737b6d2f672) dan [perubahan API](https://developers.facebook.com/docs/instagram/platform/instagram-api/changelog/). Jangan mencampur grant kedua jalur. |
| Threads | Verifikasi konfigurasi aplikasi Threads, tester, `threads_basic`, redirect, refresh sebelum kedaluwarsa dan reauthorization. | [Meta Threads API](https://www.postman.com/meta/threads/documentation/dht3nzz/threads-api). Izin konten dan insights diperiksa sendiri. |
| Facebook Pages | Login pengguna, validasi izin daftar Page, `/me/accounts`, tasks dan token per Page di backend. Dua Page harus bisa dipilih dan tidak boleh memilih aset di luar grant. | [Meta Facebook API](https://www.postman.com/meta/facebook/documentation/r56bjfd/facebook-api). Visibilitas Page belum membuktikan hak posting. |
| TikTok | Verifikasi Login Kit Web, redirect HTTPS absolut statis tanpa query/fragmen, `user.info.basic`, dua identitas `open_id` dan rotasi refresh. | [Login Kit Web](https://developers.tiktok.com/docs/en/login-kit-web) dan [cakupan PKCE](https://developers.tiktok.com/docs/en/login-kit-overview). Risiko tinggi bila aplikasi hanya untuk tim internal. |

Untuk Meta, bedakan akses role aplikasi dengan akses pihak luar. Verifikasi kebutuhan Advanced Access, App Review, verifikasi bisnis dan pemrosesan data per izin di [panduan akses Meta](https://developers.facebook.com/docs/resp-plat-initiatives/individual-processes/data-handling-questions/faqs/). Siapkan domain, kebijakan privasi, ketentuan, instruksi penghapusan data, alur reviewer dan rekaman demo tersanitasi sesuai permintaan platform.

Untuk TikTok, [kriteria App Review](https://developers.tiktok.com/docs/en/app-review-guidelines) membatasi aplikasi privat/personal. [Pedoman Direct Post](https://developers.tiktok.com/docs/en/content-sharing-guidelines) mengecualikan alat khusus kelompok internal dan membatasi klien yang belum diaudit ke visibilitas privat. Risiko ini dapat memengaruhi persetujuan aplikasi sekaligus posting publik. Catat hasil Login Kit, izin dan audit posting terpisah. Jangan menjanjikan akses produksi atau mencoba posting sebagai tes G0.

## 4. Jejak pemeriksaan

Ringkasan perintah aktual PowerShell. Argumen privat, path pengguna dan detail pembungkus disamarkan. Variabel proses untuk probe native hanya berlaku di proses audit.

| Perintah atau operasi | Hasil |
|---|---|
| `git --no-optional-locks status --short --branch`, `git rev-parse --short HEAD`, `git check-ignore -v`, `git ls-files`, `git diff --numstat`, `git diff` dan `git show` dengan filter metadata | Baseline dan status file di §1. Git memberi peringatan konversi LF/CRLF pada template. |
| `Get-ChildItem`, `Test-Path`, `Get-Content`, `Select-String`, `Get-FileHash`, pembacaan privat .NET | Spesifikasi, konflik, berkas acuan, SHA-256 dan klasifikasi variabel. Path spesifikasi panduan dan `config/.env` tidak ditemukan. |
| `Get-ItemProperty`, `Get-Command`, `Get-Process`, `Get-CimInstance`, `GetActiveTcpListeners()` | CIM dan pembacaan metadata Share awal ditolak sandbox. Pengulangan baca-saja dengan izin berhasil. Hasil tersaring di §2. |
| `php -v`, `php -m`, `php --ini`, `composer --version --no-plugins --no-scripts`, `node --version`, `npm.cmd --version` | Versi dan kekurangan driver di §2. |
| `frankenphp version`, `frankenphp php-cli -r` untuk versi dan modul, `frankenphp php-cli --ini` dan `-m` | Dua opsi terakhir dilaporkan tidak tersedia pada PHP bawaan ini. Modul dilihat melalui `get_loaded_extensions()` dan DLL proses terpisah. |
| `TcpClient.ConnectAsync`, `psql --version`, `psql -X -w -qAt … -c 'SHOW server_version'`, `redis-cli --version`, `redis-cli … PING`, `redis-cli … INFO server` | Kedua layanan merespons. Klien dari folder EnvKit, tidak ditemukan langsung melalui PATH. Tidak ada operasi tulis DB/Redis. |
| `[Net.Dns]::GetHostAddresses(...)` | Gagal untuk host lokal. Tidak ada URL publik aktual untuk diperiksa. |
| `php -l` per berkas acuan dan `php -r` untuk inspeksi gambar di memori | 12/12 valid secara sintaks dan 21 gambar terbaca setelah deteksi format. |
| Peninjauan referensi resmi publik yang ditautkan di atas | Pemeriksaan kompatibilitas dan risiko provider. Tidak memverifikasi akun operator. |

Pada audit pertama tidak ada bootstrap, migrasi, perubahan EnvKit, instalasi, proses worker baru, OAuth live, pembelian atau posting. Pembatalan audit cukup dengan menarik dua dokumen baru jika diinginkan. Tidak ada perubahan layanan untuk dipulihkan.
