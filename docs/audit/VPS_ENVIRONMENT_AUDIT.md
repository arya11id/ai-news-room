# Audit Lingkungan VPS — VPS-01

> **28 Desember 2026.** Gunakan [status development](../gates/VPS-DEVELOPMENT.md) untuk kondisi terkini. Audit 25 Desember di bawah merupakan catatan historis. Rekonsiliasi G1–G2 selesai, HTTPS privat bekerja, dan UFW aktif.

Tanggal audit: 25 Desember 2026. Cakupan: inspeksi read-only host Ubuntu dan checkout repository AI Newsroom. Tidak ada instalasi, perubahan service/configuration, database write, migrasi, transfer file, perubahan DNS, atau restart pada audit ini.

## Hasil yang terbukti

### Host dan akses

| Pemeriksaan | Bukti aktual | Status |
|---|---|---|
| OS/kernel | Ubuntu 24.04.4 LTS, kernel `6.8.0-138-generic` | Terbukti |
| CPU/memori | 2 vCPU; RAM 7.4 GiB, tersedia 6.6 GiB; swap 1.9 GiB | Terbukti |
| Disk `/` | 79 GiB total, 9.1 GiB digunakan, 67 GiB tersedia (12%) | Terbukti |
| Akun saat audit | Proses berjalan sebagai `ubuntu` non-root | Terbukti |
| SSH | `ssh.service` aktif; listener port 22 pada IPv4 dan IPv6. Operator sebelumnya mengonfirmasi fingerprint PC cocok dan `SSH_KEY_LOGIN_OK` | Terbukti dari host + laporan operator |
| Firewall | UFW inactive; iptables INPUT policy ACCEPT. Ruleset nftables tidak menunjukkan kebijakan input drop yang bisa dipastikan dari pemeriksaan non-root | Risiko tinggi; tidak diubah |

### Runtime dan service

| Komponen | Versi/status aktual | Catatan |
|---|---|---|
| PHP CLI | 8.5.14 ZTS | `pdo_pgsql`, `pgsql`, `redis`, `intl`, `curl`, `mbstring`, `sodium`, `xml`, dan `zip` tersedia |
| FrankenPHP | 1.14.3, PHP runtime 8.5.14, Caddy 2.11.9; inactive/disabled | Versi PHP embedded cocok dengan PHP CLI 8.5.14. Port 80/443 tidak listen. Install package sebelumnya sempat menyalakan `*:80`; service segera dihentikan. Karena firewall menerima koneksi, keterjangkauan eksternal pada jendela singkat tidak dapat dipastikan |
| Composer | Tidak ditemukan di PATH | Laravel dependencies belum dapat disiapkan di host |
| Node/npm | Node 26.15.1, npm 11.21.3 | Node 18 distro juga pernah terdeteksi; `/usr/local/bin` memilih v26 |
| PostgreSQL | 18.7; unit aktif; `listen_addresses=localhost`; SSL `on`; listener `127.0.0.1:5432` | Tidak menerima koneksi eksternal langsung berdasarkan listener saat audit |
| Redis | 7.0.15; aktif; `PONG`; listener loopback IPv4/IPv6 pada 6379 | Tidak menerima koneksi eksternal langsung berdasarkan listener saat audit |
| Worker/scheduler Laravel | Tidak ada proses cocok yang berjalan | Belum disiapkan |

### Database

Catalog dibaca melalui local peer connection sebagai OS `postgres`. Tidak membaca baris token atau kredensial.

| Database | Owner | App role CONNECT | Tabel | Indeks | Constraint | Sequence | `migrations` | `social_accounts` / `social_auth_grants` |
|---|---|---:|---:|---:|---:|---:|---|
| `ai_newsroom` | `ai_newsroom_app` (LOGIN) | Ya | 24 | 55 | 168 | 21 | 7 | 4 / 4 |
| `ai_newsroom_review` | `ai_newsroom_review_owner` (NOLOGIN) | Tidak | 24 | 55 | 168 | 21 | 7 | 0 / 0 |
| `ai_newsroom_g1_test` | `ai_newsroom_g1_test_owner` (NOLOGIN) | Tidak | 24 | 55 | 168 | 21 | 7 | 0 / 0 |

Ketujuh nama migrasi yang tercatat sama pada ketiga database dan sesuai dengan tujuh file migrasi di checkout. Kode berisi 23 `Schema::create`; tabel ke-24 adalah tabel tracking Laravel `migrations`. Pemeriksaan seluruh 21 sequence milik kolom pada setiap database menghasilkan `behind_table_max=0`.

Database aplikasi berisi empat akun sosial dan empat grant dengan status akun `connected_limited`. Pemeriksaan agregat tidak membuka identitas atau isi token. Pertahankan APP_KEY sebelum memakai data utama. Koreksi atas bukti 25 Desember untuk reviewer dan G1 test menunjukkan role utama tidak mempunyai CONNECT pada database atau CREATE pada schema public. Role itu memiliki USAGE pada schema public, yang tidak memberikan hak untuk membuka koneksi. Gunakan role terpisah untuk masing-masing instans.

### Repository dan konfigurasi

- Branch `main`, HEAD `06837e2c92392f76547e1260ad958a2b6035a613` (`m4nuks`), remote `origin` mengarah ke repo GitHub proyek.
- Worktree sudah memiliki perubahan operator yang belum dikomit: dua file Obsidian termodifikasi, dua audit VPS dan dua jurnal Obsidian untracked. Audit ini mempertahankan semua perubahan itu.
- `composer.json`, `composer.lock`, `package.json`, `package-lock.json`, `artisan`, tujuh migration PHP tersedia. `vendor/`, `node_modules/`, dan `public/build/manifest.json` tidak ada.
- PHP platform requirement pada Composer lock adalah `^8.5`. Belum ada Composer di VPS untuk memeriksa/memasang dependency.
- `.env` ada, ignored, dan tidak dibaca/ditampilkan sebagai teks. Pemeriksaan terarah hanya menghasilkan status: `APP_ENV` bukan production, `APP_DEBUG=false`, koneksi/database/user utama cocok dengan target, queue/cache/session masing-masing Redis/Redis/database, dan `APP_KEY` memiliki key tetapi nilainya kosong. Dari 51 key yang terdaftar, APP_KEY satu-satunya yang kosong; key OAuth/Meta dan Redis terdaftar dengan nilai non-kosong, tetapi validitas provider tidak diuji. File berizin `0664` (`ubuntu:ubuntu`): group dapat membaca/menulis dan akun lain dapat membaca file. Ini permission blocker untuk secret; tidak diperbaiki dalam audit.
- Laravel local disk dikonfigurasi ke `storage/app/private` dan visibility private. Direktori storage serta `bootstrap/cache` berizin `0775`; masing-masing `storage/app/private` dan `storage/app/public` memuat satu file kecil. Tidak ada build/dependency aplikasi di checkout VPS.
- Koreksi 28 Desember. Blueprint mencakup G1–G6. Semua 17 tabel G1–G2 tercakup dalam 23 tabel aplikasi saat ini. Tujuh file migrasi aktif sesuai dengan riwayat setiap database. Tidak diperlukan migrasi tambahan untuk tahap ini.
- Path `docs/specs/v6.2/` yang disebut pada instruksi tidak ada di checkout; dokumen spesifikasi yang diminta ada di root repository. AGENTS, README, ADR, roadmap, environment/storage/database/HTTPS/OAuth/pipeline/skill/test specs dan Obsidian status/keputusan/jurnal VPS yang tersedia dibaca. Jurnal VPS-01 belum ada saat mulai dan dibuat sebagai hasil audit ini.
- Status repository target tidak menyatakan deployment pada commit ini: belum ada dependency/build, konfigurasi production valid, atau smoke test aplikasi pada VPS.
- `.env.example` memiliki 45 nama variable; nama 43 tercantum di `.env`, dengan `INSTAGRAM_GRAPH_VERSION` dan `THREADS_APP_NAME` tidak tercantum. Contoh `config/.env.ai-newsroom.example` memiliki 19 variable dan semua namanya tercantum di `.env`. Ini hanya pemeriksaan nama, bukan validasi nilai. File Laravel config memakai 158 nama environment termasuk variable opsional/provider lain; tidak semua harus di-set karena memiliki default. Jangan mengisi nilai rahasia berdasarkan template.
- Pemeriksaan nama config/env menunjukkan key untuk Instagram, Threads, dan Facebook Pages ada dan tidak kosong, tetapi tidak membuktikan App Review, scope, callback, atau token valid. TikTok masih deferred; `config/services.php` belum mempunyai mapping provider TikTok walau callback path didokumentasikan.
- `storage/app/private` dan `storage/app/public` masing-masing hanya berisi satu `.gitignore`; tidak ada aset user di checkout VPS. Aset dan referensi path dari PC Windows tidak dapat dibandingkan karena folder sumber Windows tidak tersedia pada host ini. Tidak ada transfer yang dilakukan.
- `phpunit.xml` mengarahkan tes ke `ai_newsroom_g1_test` dengan environment testing, queue sync dan cache array. Role utama dilarang CONNECT. Pada 25 Desember belum ditemukan unit aplikasi produksi atau cloudflared dan logrotate 3.21.0 tersedia.

### HTTPS/DNS

Pemeriksaan dari VPS menggunakan TLS verification aktif, tanpa menyimpan body/header:

| Host | DNS/TLS/HTTP | Interpretasi |
|---|---|---|
| `oauth-dev.guardianofnight.my.id` | resolve; HTTPS terverifikasi; HTTP 404 | TLS hidup, tetapi respons root bukan bukti callback Laravel sehat |
| `newsroom.guardianofnight.my.id` | resolve; HTTPS terverifikasi; HTTP 502 | Upstream aplikasi tidak sehat/tidak tersedia |
| `review.guardianofnight.my.id` | resolve; HTTPS terverifikasi; HTTP 502 | Upstream reviewer tidak sehat/tidak tersedia |
| `app.guardianofnight.my.id` | tidak resolve; HTTPS tidak tercapai | DNS belum tersedia |

Ini hanya pemeriksaan root URL dari VPS; tidak membuktikan callback path, OAuth provider configuration, atau pengalaman jaringan eksternal kedua. Jangan ubah DNS/tunnel/reverse proxy tanpa persetujuan.

## Temuan pada 25 Desember dan koreksi

1. **APP_KEY kosong di `.env` saat ini.** Jangan buat key baru dan jangan mengganti key yang dipakai saat grant dienkripsi. Ambil key produksi yang otoritatif melalui kanal rahasia dan verifikasi dampaknya sebelum menjalankan Laravel.
2. `.env` bukan konfigurasi produksi dan mode `0664` terlalu longgar untuk file rahasia. Jangan mengirim file laptop dengan overwrite langsung; transfer dan pemasangan harus direncanakan dengan atomic replacement, backup terbatas, owner/mode ketat, serta verifikasi tanpa mencetak nilainya.
3. Rekonsiliasi katalog pada 28 Desember memastikan cakupan tahap aktif sesuai. Tabel G3–G6 tetap menunggu gate masing-masing.
4. HTTPS root memberi 502/404 atau DNS kosong. G0 belum lulus.
5. UFW nonaktif dan input policy ACCEPT; ingress minim belum dibuktikan. Tidak ada port web aktif sekarang, tetapi kebijakan host tidak membatasi koneksi masuk.
6. Composer/vendor/build belum ada; app/login/storage/queue/scheduler belum berjalan.
7. Pertahankan larangan CONNECT dari role utama ke reviewer dan G1 test. Akses aplikasi khusus kedua lingkungan perlu role tersendiri.
8. Ada data OAuth/grant pada database utama. Nilai token tidak diperiksa; preservasi key, backup, access control, dan larangan token pada props/log/queue/agent harus menjadi gate.
9. Operator menyatakan password database pernah dibagikan di percakapan. Siapkan rotasi credential dengan window dan konfigurasi aplikasi yang sinkron setelah backup verified; jangan mencatat nilai credential. Rotasi tidak dilakukan dalam VPS-01.

## Kompatibilitas runtime

- PHP 8.5.14 sesuai target lockfile PHP `^8.5`; modul database, Redis dan modul umum teramati.
- FrankenPHP 1.14.3 menyematkan PHP 8.5.14, sama dengan PHP CLI yang diperiksa. Service sengaja disabled sampai konfigurasi HTTPS dan root dokumen siap.
- PostgreSQL 18.7 dan Redis 7.0.15 hidup dengan bind loopback. Tidak ada bukti aplikasi terkoneksi dari Laravel.
- Node 26.15.1/npm 11.21.3 tersedia; dependency lock belum dipasang dan belum ada build manifest.
- Composer tidak tersedia, sehingga kompatibilitas penuh paket Laravel/Composer belum dapat diverifikasi dengan `composer check-platform-reqs`.
- Host berkapasitas 2 vCPU/7.4 GiB RAM/79 GiB disk. Cukup untuk baseline aplikasi kecil, tetapi kapasitas agent/render/browser worker belum dibuktikan dan perlu batas concurrency/monitoring.

## Kebutuhan migrasi dan pemulihan

- Rekonsiliasi migration lineage aplikasi, tabel aktual, dan blueprint 56 tabel/12 migration; klasifikasikan data yang harus dipertahankan dan perubahan additive.
- Buat backup terpisah database utama, reviewer, test, dan storage privat. Hitung checksum, uji restore pada target terisolasi, dan dokumentasikan owner/ACL.
- Pertahankan database lama; rehearsal restore dan migrasi dilakukan pada salinan baru. Dilarang menguji dengan `migrate:fresh` pada DB sumber.
- Pulihkan APP_KEY produksi yang sama sebelum pembacaan ciphertext OAuth. Jangan pernah mencatat atau mengirimnya lewat ticket/chat/log.
- Setelah backup, siapkan rotasi password DB yang pernah dibagikan melalui perubahan credential tersinkron dengan aplikasi dan revocation credential lama; jangan aktifkan kembali credential lama saat rollback.
- Validasi koneksi role database, grants sequence/table/schema, Redis TLS/bind/auth sesuai topologi yang disetujui, storage private, dan permission worker.
- Buat satu migration plan per perubahan, termasuk backup point, expected lock/duration, reverse strategy, cutover owner, dan bukti hasil.

## Risiko downtime dan rollback

- Saat audit ini aplikasi belum tersaji dari FrankenPHP. Mengaktifkan layanan tanpa vhost/TLS/firewall dapat membuka listener salah; jangan lakukan sampai G0 siap.
- Perubahan schema pada DB yang sudah memiliki akun/grant dapat memblokir login/OAuth dan membuat data tak terbaca. Rollback migration tidak boleh diasumsikan aman; gunakan restore ke DB baru dan cutover terkontrol bila perlu.
- Backup harus memulihkan database, storage privat, APP_KEY, dan konfigurasi yang diperlukan sebagai satu set konsisten. Backup terenkripsi dan checksum diverifikasi sebelum import.
- Rollback setiap tahap: pertahankan DB/snapshot lama; kembali ke commit aplikasi sebelumnya; stop worker sebelum rollback; arahkan service ke salinan DB sebelumnya; pulihkan storage dan key dari paket backup yang sama; kembalikan route HTTPS/DNS hanya setelah endpoint lama tervalidasi.
- UFW, DNS, database/Redis, secret dan service production berada di luar tindakan audit ini. Perubahan di sana memerlukan rencana konkret dan persetujuan operator.

## Perintah yang dijalankan

Perintah inspeksi yang benar-benar dijalankan (semuanya read-only; output secret tidak disimpan):

```text
git status --short; git branch --show-current; git rev-parse HEAD; git log -1 --format=%s
systemctl show ...; ss -lnt
php --version; frankenphp version; composer --version; node --version; npm --version; php -m
ufw status verbose; iptables -S INPUT; nft list ruleset (filter kebijakan saja)
lsb_release -ds; uname -r; nproc; free -h; df -h /
sudo -u postgres psql ... (SHOW version/listen/SSL, database/role metadata, counts, migration names, grants, sequence comparison)
redis-cli ping; redis-cli info server
python3 (metadata manifest, path/permission/count checks; `.env` hanya status key terpilih)
ps (hanya hitungan proses queue/scheduler yang cocok)
getent ahostsv4 <empat host>; curl -sS -I --max-time 10 https://<host>/ (status/TLS saja)
rg --files; rg (migration/config references); git ls-files storage/app/private storage/app/public
systemctl show/list-unit-files/list-timers (web, tunnel, worker, scheduler); logrotate --version
python3 (bandingkan nama key `.env` dengan templates/config; hanya nama dan status)
```

## Batas bukti dan keputusan

Database catalog/sequence check membuktikan struktur/count aktual pada waktu audit, bukan backup sehat atau konsistensi seluruh aplikasi. Tidak ada login browser, route `/up`, OAuth callback, koneksi Laravel ke PostgreSQL/Redis, upload/download, worker, scheduler, notification, atau backup/restore yang diuji. Tahap ini hanya menutup pengumpulan bukti VPS-01; penerapan berikutnya memerlukan persetujuan berdasarkan `docs/deployment/VPS_MIGRATION_PLAN.md`.

## Pembaruan environment — 28 Desember 2026

Atas pemberitahuan operator bahwa APP_KEY telah dimasukkan, dilakukan pemeriksaan ulang terbatas pada `.env`: terdapat satu key APP_KEY dengan nilai terisi; nilainya tidak dibaca ke output. Permission file saat pemeriksaan ulang adalah `0600` (`ubuntu:ubuntu`). Ini menggantikan status APP_KEY kosong dan permission `0664` pada snapshot 25 Desember di atas. Kesamaan APP_KEY dengan key yang digunakan Windows **belum diverifikasi**; jangan anggap encrypted grant dapat dibaca sampai operator memastikan key berasal dari sumber yang sama melalui prosedur privat. Tidak ada perubahan server, Laravel boot, koneksi aplikasi, atau dekripsi token yang dilakukan.
