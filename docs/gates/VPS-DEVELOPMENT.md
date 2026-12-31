# Gate VPS development · 28 Desember 2026

2026-12-30T10:17+08:00 · G4 development. Registry delapan peran, worker Redis, kontrak keluaran, tampilan /pipeline dan review Admin terpasang. Fixture lokal lulus sampai needs_review. Delapan peran nonaktif untuk data nyata, nol kandidat ready_for_g4. Tidak mengunduh model, tidak memakai layanan AI berbayar, tidak menerbitkan. Auto-publish OFF. Gate G4 belum lulus. Lihat G4-Pipeline.md.

2026-12-30T09:44+08:00 · G3 seleksi editorial di Radar aktif. Pilih berita lalu Antrekan ke G4. Admin dan Social Media dapat memilih, Viewer hanya membaca. Job Redis berhenti pada ready_for_g4. G4 tidak dijalankan, auto-publish OFF dan tinjauan manusia tetap wajib. Lihat docs/gates/G3-Seleksi-Editorial.md.

30 Desember 2026 pukul 09.30 UTC+8 · Radar prioritas G3 aktif. Siklus terjadwal selesai dengan 3 kandidat baru, nol sumber gagal. Total 255 artikel dalam 238 topik, nol kandidat tanpa kelompok, seluruhnya awaiting_analysis. Skor berdasarkan metadata dan fokus redaksi. Belum ada validasi kelompok oleh editor atau uji browser interaktif. G4 belum dijalankan, auto-publish OFF. Lihat docs/gates/G3-Radar-Prioritas.md.

2026-12-29T16:55+08:00 · G3 development. Radar Berita /radar dan polling 15 menit aktif untuk sumber yang diaktifkan. Dua sumber diperiksa, 133 kandidat pertama. Uji ulang jadwal menerima 1 baru dan melewati 132 duplikat. Total 134 URL unik saat pengecekan, semuanya awaiting_analysis. Auto-publish OFF, TikTok ditunda dan sign-off G2 penuh tetap terbuka.

2026-12-29T16:38+08:00 · G3 Test Fetch dan Sumber RSS aktif di development pada /news-sources untuk Admin. Migrasi khusus news_sources dan source_fetch_logs disetujui dan selesai. Tidak ada sumber contoh tersimpan. Auto-publish OFF, TikTok tertunda, G3 belum sign-off.

2026-12-29T15:35+08:00 · G2 setelah OAuth ulang. Verifikasi GET Meta Instagram Unified dan Threads berhasil. AccountDirectory menunjukkan connected_ready dan pemeriksaan publish tersimpan allowed untuk keduanya. Instagram mengembalikan instagram_content_publish. Threads lolos pemeriksaan kuota, daftar scope tidak diperiksa langsung. Publish false, auto-publish OFF. Tanpa posting atau uji browser. Lanjutkan evaluasi G2 sebelum sign-off.

2026-12-29T15:22+08:00 · G2 Instagram Unified dan Threads. Kode dan aset verifikasi kuota GET aktif, worker development aktif setelah restart. Profil keduanya lolos, connected_limited dan publish_capability blocked. Instagram tidak memiliki instagram_content_publish pada daftar izin, GET kuota kode 10. Threads hanya meminta threads_basic sebelumnya, GET kuota HTTP 403 kode 10. OAuth berikutnya meminta threads_content_publish juga. Kuota Threads merupakan bukti akses operasional, bukan daftar scope. Sepuluh simulasi, lint PHP, TypeScript, Vite dan pemeriksaan diff lulus. PHPUnit tidak tersedia. Belum ada uji browser atau ready nyata. Auto-publish OFF, publish false, tanpa posting. Operator perlu mengaktifkan izin di konfigurasi Meta, menghubungkan ulang dan memilih Verifikasi. G2 tetap terbuka.

2026-12-29T15:15+08:00 · G2 Facebook Pages di VPS development. Dua verifikasi GET Meta menghasilkan connected_ready, can_post true, pages_manage_posts dan tugas CREATE_CONTENT, MANAGE, MODERATE terpenuhi. Satu hasil publish berstatus allowed di social_capability_checks. AccountDirectory mengembalikan allowed dan publish false. Auto-publish OFF. Build Vite, TypeScript, lint PHP dan delapan simulasi respons atau tugas lulus. PHPUnit tidak tersedia, pengujian browser dan pengiriman nyata tidak dilakukan. Tidak ada posting. Berikutnya cek tampilan Sosial. Persetujuan manusia tetap wajib, G2 belum sign-off.

29 Desember 2026 pukul 15.02. Audit baca saja Facebook Pages. Scope profil dan pages_manage_posts tersedia, tugas CREATE_CONTENT tersedia. Status connected_limited, publish_capability unknown, nol pemeriksaan kemampuan. Verifikasi sukses masih menetapkan limited. Perlu verifikasi kemampuan sesuai spesifikasi 19 sebelum transisi ready. Status App Review eksternal tidak diperiksa. Tidak ada publikasi.

29 Desember 2026 pukul 14.55 waktu VPS. Pemeriksaan PostgreSQL baca saja menunjukkan satu Facebook Page pada development terhubung pukul 14.53.58 dan terverifikasi pukul 14.54.25 (UTC+8). Status connected_limited, grant active. Percobaan setelah perbaikan kedua berhasil. Auto-publish tetap OFF. Belum membuktikan izin publikasi atau sign-off G2.

29 Desember 2026 pukul 12.55 waktu VPS. Tiga percobaan nyata setelah perubahan pertama mengungkap fb_expiry_missing. Perbaikan kedua menerima respons tanpa bidang masa berlaku, mewajibkan pemeriksaan langsung identitas, izin dan Halaman, serta menyimpan tanggal tidak diketahui sebagai null. Nilai eksplisit tidak valid ditolak. Cadangan privat before-fb-pages-n2eljae7. Empat belas simulasi lulus di checkout dan FrankenPHP rilis aktif. Kedua kolom expiry nullable. Tes regresi FacebookPagesTest ditambahkan dan lulus lint, PHPUnit tidak tersedia di rilis. Login nyata setelah perubahan kedua perlu dikonfirmasi.

29 Desember 2026 pukul 12.53 waktu VPS. Dua file provider dan controller Facebook Pages diterapkan setelah lint dan verifikasi versi awal. Cadangan privat before-fb-pages-yltb9jel. Sepuluh simulasi pertukaran dan pemeriksaan akun lulus di checkout dan FrankenPHP rilis aktif. HTTPS callback Facebook kosong 400, Social 302 ke Access. Ketiga provider siap dan auto-publish mati. Uji akun nyata dicatat terpisah.

29 Desember 2026. Dua sesi Facebook Pages telah dikonsumsi, keduanya berakhir invalid_token. Alasan historis tidak membedakan bentuk respons dan penolakan Meta. Perubahan checkout membedakan tahap dan memvalidasi masa berlaku integer atau angka desimal berbentuk teks. Belum terbukti dari login nyata. Tidak ada data akun atau nilai OAuth yang dicatat.

29 Desember 2026 pukul 12.22 waktu VPS. Restart newsroom-private-worker.service berhasil dengan PID baru setelah sinkronisasi Meta. WorkerHeartbeat di default dan oauth memperbarui sinyal. Kedua antrean kosong, failed_jobs 0. Pemeriksaan Laravel di rilis yang sama menunjukkan tiga provider siap dan auto-publish mati. OAuth nyata belum diuji.

29 Desember 2026. Sinkronisasi Meta disetujui dan diterapkan secara atomik ke rilis development. URL app dan callback oauth-dev sesuai. APP_KEY dan pengaturan database tetap identik. Pemeriksaan awal berhenti sebelum penulisan akibat pembacaan indeks provider. Setelah diperbaiki, SocialController melalui PHP dan FrankenPHP CLI mengembalikan configured aktif untuk Instagram, Threads dan Facebook Pages. Auto-publish mati. HTTPS /social 302 ke Access dan tiga callback kosong 400. Belum melihat sesi browser operator atau menjalankan OAuth nyata. Worker lama belum dimuat ulang. G2 tetap terbuka.

29 Desember 2026. Operator berhasil login. Peringatan Social berasal dari pemeriksaan provider Instagram. Pembacaan konfigurasi Laravel terfilter menunjukkan ketiga provider aktif dengan isian aplikasi di checkout, tetapi nonaktif dan tanpa isian di rilis privat. URL UI, basis callback dan daftar host rilis belum sesuai. Perlu persetujuan sinkronisasi terbatas sebelum uji G2. Tidak ada perubahan runtime atau OAuth nyata.

29 Desember 2026 pukul 09.40. Panduan route app dicocokkan dengan konfigurasi FrankenPHP. Gunakan HTTP loopback 18081, Host asli dan Protect with Access khusus app. Simpan kebijakan email terlebih dahulu. Pembuatan route dan login eksternal belum terverifikasi.

29 Desember 2026 pukul 09.14 waktu VPS. Operator mengalihkan tiga record proxied ke newsroom-dev-vps. Pemeriksaan Python HTTP dan HTTPS dari VPS melalui Cloudflare menunjukkan situs informasi, privasi, penghapusan data dan login reviewer 200. Empat callback kosong 400, root oauth-dev 404 sesuai batas path. Error 1033 teratasi. HTTP belum dialihkan ke HTTPS (newsroom 200, review 421, oauth-dev 404). App belum teresolusi. Periksa pengalihan HTTPS, lalu Access khusus app. Login publik, OAuth nyata dan perangkat eksternal belum diuji. Hanya dokumentasi berubah pada langkah ini.

**Siap untuk development privat melalui SSH.** Akses Cloudflare dari PC/HP menunggu operator. G0 publik dan G2 belum ditutup. [Panduan akses dan pemulihan](../deployment/VPS_DEVELOPMENT.md).

## Aktivasi origin 29 Desember 2026

Pukul 09.03 waktu VPS. Setelah persetujuan operator, dua unit pengguna FrankenPHP aktif dan enabled di loopback. Build statis dari checkout basis 06837e2 menghasilkan enam halaman. Salinan reviewer terpisah memakai kode rilis privat, storage sendiri, sesi database Secure, cache file dan antrean sync untuk reviewer. Role baru hanya dapat tersambung ke database reviewer di antara tiga database aplikasi. Satu akun tambahan mendapat peran Reviewer. Berkas kredensial privat mode 0600. Akun lama tetap ada. Tujuh migrasi tercatat tanpa migrasi baru.

| Pemeriksaan lokal | Hasil |
|---|---|
| newsroom 18947 | /, /privacy dan /data-deletion merespons 200 |
| review 18949 | Login dan logout 302, halaman utama dan /social 200, /team dan /integrations 403, akses berkas lingkungan 404 |
| oauth-dev 18083 | Empat GET callback kosong 400 seperti yang diharapkan |
| Tunnel | Empat koneksi siap, tiga tujuan sesuai serta pola callback tepat. Semua URL publik yang diuji memberi 530/1033. Target CNAME belum terlihat dan app belum terdaftar |

Perintah yang digunakan mencakup Python untuk penyiapan direktori dan pemeriksaan HTTP, node tools/compliance/build.mjs --release, psql dalam transaksi, frankenphp validate, systemctl --user enable --now, is-active, is-enabled, ss dan stat. Reboot, login eksternal dan OAuth nyata belum diuji. DNS dikelola operator. Untuk menghentikan kedua origin gunakan `systemctl --user disable --now newsroom-info.service newsroom-review.service`. Pertahankan data reviewer untuk pemulihan dan tangani penonaktifan role secara terpisah. Konektor dipakai bersama.

## Cakupan dan status

Pukul 15.47 waktu VPS. Screenshot operator menunjukkan `newsroom-dev-vps` sehat, satu replika, tiga route bernama newsroom, review, dan OAuth callback. HTTPS ketiga alamat tetap memberi 530. DNS publik yang dijawab melalui proxy tidak menunjukkan ID target tunnel. Detail origin route serta CNAME di zona belum terlihat. Origin callback loopback 18083 aktif. Origin newsroom 18947 dan review 18949 belum tersedia. Jangan menyimpulkan origin siap dari jumlah route.

Pukul 15.39 waktu VPS setelah operator memastikan tunnel `ai-news` sudah tidak ada. Respons ketiga hostname lama tetap 530. DNS publik masih menjawab, tetapi isi record zona dan Tunnel ID tujuan tidak dapat dibaca dari resolver publik tanpa nilai record. Konektor `newsroom-dev-vps` tetap aktif. Panduan kini menempatkan pemulihan tunnel baru setelah pemeriksaan CNAME. Belum ada perubahan Cloudflare atau origin.

Pukul 15.39 waktu VPS setelah operator mengonfirmasi tunnel lama sudah dihapus. Konektor development tetap aktif dengan empat koneksi. DNS ketiga hostname lama masih menjawab dan HTTPS masih memberi 530. CNAME record, target tunnel, serta daftar route Cloudflare belum dapat diperiksa. Langkah pemulihan ada di [VPS_INGRESS_PLAN.md](../deployment/VPS_INGRESS_PLAN.md#pemulihan-setelah-tunnel-lama-dihapus).

Pukul 15.17–15.19 waktu VPS. Operator mengonfirmasi tiga hostname lama pada tunnel Windows dan meminta [panduan pemindahan seluruhnya](../deployment/VPS_INGRESS_PLAN.md#pemindahan-tiga-layanan-windows-ke-vps). Rekomendasi mempertahankan tunnel lama dan DNS-nya bergantung pada pemeriksaan target record serta konfigurasi route di akun operator. Konektor app tetap terpisah. Belum ada persetujuan perubahan.

| Pemeriksaan sebelum pemindahan | Hasil |
|---|---|
| DNS publik via HTTPS | NS domain induk Cloudflare. A, AAAA dan CNAME domain induk tanpa jawaban data. www dan app NXDOMAIN. Ketiga hostname lama memiliki jawaban A dan AAAA. Target tunnel belum dapat disimpulkan dari DNS publik |
| Konektor development | Empat koneksi siap, nol aturan hostname. Konfigurasi web dan callback di VPS cocok dengan template. Port 18081 dan 18083 tersedia, port lama 18947 dan 18949 tidak memiliki listener |
| HTTPS lama | GET newsroom /privacy dan review /login masing-masing 502. Root oauth-dev 404. Empat callback tanpa parameter masing-masing 502 |
| Callback VPS | Empat GET kosong ke loopback 18083 dengan Host callback dan skema HTTPS ditolak 400. Belum menguji login OAuth, penukaran kode atau layanan reviewer |

Pemeriksaan menggunakan `git --no-optional-locks status`, `git rev-parse`, `rg`, `systemctl --user is-active` dan `python3 -I -B` untuk membaca status lokal, daftar listener, kesamaan konfigurasi, DNS dan kode HTTP. Tidak ada perubahan pada tunnel, DNS, secret, firewall, layanan atau data. Persiapan origin informasi dan reviewer, verifikasi rotasi kredensial, Access serta rencana pemulihan masih diperlukan.

Pukul 15.14 waktu VPS, gambar dari operator menunjukkan formulir Access pada bagian Destinations dengan domain induk terpilih dan subdomain masih kosong. [Panduan formulir](../deployment/VPS_DEVELOPMENT.md#2-lindungi-seluruh-hostname-dengan-access) diperjelas. Pembuatan aplikasi, kebijakan email, login dan rotasi kredensial belum terverifikasi. Tidak ada pengujian jaringan atau perubahan infrastruktur pada langkah ini.

Pukul 15.09 waktu VPS, Replica ID pada tabel **Replicas** di tangkapan layar operator cocok dengan Connector ID dari `GET /ready` melalui Python. Hanya hasil perbandingan dicatat. Tunnel `newsroom-dev-vps` terlihat Healthy dengan satu replika aktif dan nol route. VPS melaporkan HTTP 200 dan empat koneksi siap. Identitas replika terverifikasi. Rotasi kredensial yang pernah masuk shell serta kebijakan Access belum terbukti.

Pukul 15.04–15.06 waktu VPS setelah operator melaporkan koneksi berhasil, `systemctl --user show` melaporkan unit tunnel active, running dan enabled. Penghitung restart tidak bertambah. Pemeriksaan Python lokal menemukan HTTP 200 pada `/ready` dengan empat koneksi siap. Konfigurasi aktif belum memuat route hostname dan origin 18081 menolak permintaan tanpa Access dengan 403. Resolver VPS belum menemukan alamat app. DNS melalui HTTPS ke resolver Cloudflare menghasilkan NXDOMAIN untuk A, AAAA dan CNAME. Kedua nameserver domain induk berada di Cloudflare. Pemeriksaan `curl` dan Python memastikan Connector ID dapat dibandingkan secara lokal tanpa mencatat nilainya.

Operator belum yakin tunnel yang dipakai terpisah dari Windows, rotasi sudah dilakukan atau Access sudah dibatasi. [Cocokkan konektor](../deployment/VPS_DEVELOPMENT.md#cocokkan-konektor-vps-sebelum-membuat-route), tangani kredensial yang sempat terpapar pada tunnel asal, lalu periksa kebijakan Access sebelum membuat route. Tidak ada perubahan layanan, DNS, firewall, kredensial atau pengaturan Cloudflare pada pemeriksaan ini.

Pukul 15.01 waktu VPS, unit tunnel berstatus inactive dan enabled setelah operator menyetujui penghentian percobaan ulang serta pembaruan skrip privat. Unit sempat keluar dengan status 255 dan mencoba ulang 26 kali. Pemeriksaan struktur berkas lokal menghasilkan format tidak valid. Isi tidak ditampilkan. Sebelumnya pemeriksaan karakter saja dapat menerima input yang tidak lengkap. Operator mengonfirmasi kredensial pernah masuk ke baris perintah. [Rotasi pada tunnel asal dan pengisian melalui SSH](../deployment/VPS_DEVELOPMENT.md#3-hubungkan-vps-ke-tunnel-baru) masih menunggu operator.

Perintah tambahan meliputi `systemctl --user show`, `systemctl --user stop newsroom-tunnel.service`, `systemctl --user is-active`, pemeriksaan versi dan bantuan CLI dari direktori privat, serta Python untuk validasi lokal, simulasi dan pemasangan atomik `connect-tunnel.py` mode 0700. Skrip terpasang cocok dengan checkout. Sebanyak 19 contoh salah ditolak. Simulasi menguji pembatalan, penggantian, penolakan symlink dan perubahan bersamaan, izin berkas serta input tersembunyi di terminal tiruan. Web, worker, scheduler dan callback tetap aktif. Berkas kredensial tidak diganti, unit tetap enabled saat boot. Belum ada bukti rotasi, koneksi Cloudflare atau uji PC dan HP.

Pukul 14.50 waktu VPS, setelah laporan penolakan format, `systemctl --user show newsroom-tunnel.service -p ActiveState -p UnitFileState` menunjukkan inactive dan disabled. Pemeriksaan metadata menunjukkan berkas konektor belum ada. Skrip terpasang cocok dengan versi repositori dan menolak format sebelum penulisan atau aktivasi. Koneksi ke Cloudflare belum diuji oleh percobaan ini. [Langkah pemulihan](../deployment/VPS_DEVELOPMENT.md#3-hubungkan-vps-ke-tunnel-baru) memerlukan terminal SSH operator.

Pemeriksaan ulang 28 Desember pukul 14.34 waktu VPS untuk [panduan PC dan HP](../deployment/VPS_DEVELOPMENT.md#pc-dan-hp-melalui-cloudflare-access) menemukan unit web aktif dan listener loopback 18081. Unit tunnel belum aktif dan berkas konektor belum tersedia. Resolver VPS belum menemukan hostname app. Daftar route tunnel Windows, aplikasi Access dan record DNS otoritatif perlu dilihat dari akun operator. Belum ada perubahan konfigurasi atau uji eksternal pada proses panduan ini.

| Pemeriksaan | Bukti | Hasil |
|---|---|---|
| Rilis development | Basis `06837e2c92392f76547e1260ad958a2b6035a613`, dua penyesuaian lokal terdahulu. File app, config PHP, bootstrap tanpa cache, resources, routes, migrasi dan lockfile yang dibandingkan cocok dengan checkout | Lulus untuk subset yang diperiksa |
| Startup | `newsroom-private.target` enabled, Linger=yes. Web, worker Redis, scheduler dan callback running dengan Restart=on-failure | Aktif, reboot belum diuji |
| Laravel | Health dalam rilis privat melaporkan database, Redis, worker, scheduler, disk dan backup ok. Antrean default dan oauth kosong saat pemeriksaan. Auto-publish mati dan tiga provider Meta nonaktif | Lulus untuk development, backup belum diuji ulang dengan restore |
| HTTPS privat | Sertifikat terverifikasi untuk 127.0.0.1. GET /up dan /login 200, / mengarah ke login HTTPS dengan 302. JS, CSS dan dua font 200. Sesi Secure dan HttpOnly | Lulus dari VPS |
| Pembatasan UI | Host asing 421. /.env, /storage/ dan callback Instagram di UI 404. Origin app tanpa Access 403. Backend memakai socket Unix 0600 | Lulus lokal |
| SSH dan firewall | UFW aktif saat boot, masuk deny dan keluar allow. Satu aturan pengguna SSH 22/tcp pada IPv4 dan IPv6. SSH aktif dan handshake WireGuard kembali terlihat. PostgreSQL, Redis dan web hanya loopback | Lulus pada host, login baru dari luar belum dibuktikan |
| Callback VPS | Listener loopback 18083. Empat GET kosong dengan host dan protokol yang benar menghasilkan 400 generik tanpa cookie atau Location, dengan no-store. Dua belas variasi akses yang dilarang mendapat 404 | 16/16 lokal |
| Callback publik | Empat GET kosong ke oauth-dev melalui TLS menghasilkan 502 dari VPS. Indikator Callback HTTPS di dashboard membaca host publik tersebut | Belum lulus |
| Tunnel app | Replika VPS cocok dengan newsroom-dev-vps, empat koneksi siap. Belum ada route hostname, DNS app terakhir NXDOMAIN | Koneksi VPS lulus. Rotasi dan Access belum terkonfirmasi. Akses PC/HP belum diuji |
| Data utama | APP_KEY checkout dan development sesuai bentuk kunci yang diharapkan, izin 0600. Kunci development terpisah. Tidak menguji dekripsi grant asli. Satu referensi private_uploads utama dan 22 di G1 test. Storage utama pada checkout tidak memuat unggahan | Tidak memblokir salinan privat, belum siap cutover |

## Rekonsiliasi G1 dan G2

Koreksi atas VPS-01. Angka 56 tabel berasal dari desain enam gate. File di `reference_migrations` adalah acuan. Migrasi aplikasi yang dipakai berada di `database/migrations`.

| Bagian | Jumlah | Keputusan |
|---|---:|---|
| P1 termasuk workflow | 11 | Semua ada |
| P2 OAuth | 6 | Semua ada. Implementasi menambahkan session_hash 64 dan redirect_uri 512 pada social_oauth_sessions dibanding referensi |
| P3, P4, P5, P6 | 6 + 23 + 3 + 7 | 39 tabel ditunda sesuai roadmap |
| Runtime, unggahan dan notifikasi | 6 | sessions, password_reset_tokens, failed_jobs, private_uploads, oauth_alerts, oauth_alert_reads |
| Pelacakan Laravel | 1 | migrations |

Total implementasi 17 + 6 + 1 = 24. Keempat file P1/P2 dibandingkan pada operasi Schema dan Blueprint sesudah normalisasi spasi. Tiga migrasi lain menangani runtime, unggahan dan notifikasi. Ketujuh file aktif di checkout dan rilis identik. Tidak ada nama migrasi yang tertinggal atau tabel tambahan di keempat DB.

Perbandingan katalog PostgreSQL dalam transaksi read-only mencakup nama, tipe, nullability dan default 176 kolom, definisi 55 indeks, 168 constraint, parameter 21 sequence dan nama tujuh migrasi. Tidak ada selisih antar empat database pada bidang tersebut. Seluruh indeks valid. Tidak membandingkan isi baris, nilai sequence berjalan, fungsi, trigger atau hak akses sebagai bagian kesetaraan struktur. Tidak ada import, seeder atau perubahan skema.

## Hak akses efektif pada empat database

| DB | Role utama CONNECT | Role development CONNECT |
|---|---|---|
| ai_newsroom | Ya | Tidak |
| newsroom_private | Tidak | Ya |
| ai_newsroom_review | Tidak | Tidak |
| ai_newsroom_g1_test | Tidak | Tidak |

Awalnya role development mewarisi CONNECT di database utama melalui PUBLIC dan tidak punya hak DML atas tabel utamanya. Tidak ada role LOGIN non-superuser lain selain kedua role aplikasi saat perubahan. Operator menyetujui GRANT CONNECT untuk role utama dan REVOKE CONNECT dari PUBLIC hanya di database utama. Transaksi memeriksa kedua hak sebelum commit, lalu katalog diperiksa ulang. Tidak ada sesi role privat pada database utama. Tidak mengubah owner, kata sandi, konfigurasi PostgreSQL atau Redis.

## Eksekusi, kendala dan pemulihan

- Inspeksi melalui `git status`, `git rev-parse HEAD`, `systemctl --user show`, `loginctl show-user`, `ss`, `ufw status`, `iptables`, `ip6tables`, `wg` dengan keluaran tersaring, `psql -X`, Python, dan health Laravel privat. Sandbox gagal menyiapkan loopback. Pemeriksaan dilanjutkan di host melalui izin eksekusi.
- `loginctl enable-linger ubuntu` memelihara manajer unit pengguna di luar sesi SSH. Linger berlaku bagi akun ubuntu. Hanya target development dan socket sistem bawaan terlihat pada inventaris unit pengguna enabled.
- Simulasi `ufw --dry-run enable` sempat mengubah penanda startup saat aturan belum dimuat. Permintaan aturan SSH awal ditolak peninjauan otomatis. Sesudah izin eksplisit operator, penambahan aturan melaporkan kegagalan pemuatan meski berkas aturan tersimpan. IPv6 dilengkapi terpisah. Kedua aturan ACCEPT diperiksa dan lolos validasi iptables-restore dan ip6tables-restore sebelum `ufw --force enable`. Pemeriksaan setelah aktivasi menggunakan `ufw status verbose` dan `-C` untuk kedua keluarga IP. Tidak mengubah konfigurasi SSH atau menonaktifkan firewall.
- Caddyfile development dan callback lulus `frankenphp validate`. `openssl verify` dan permintaan HTTPS memakai CA privat. Hanya APP_URL dan SESSION_SECURE_COOKIE di rilis privat yang diubah. Web, worker, dan scheduler privat dimuat ulang. Unit callback baru diaktifkan. FrankenPHP sistem tidak diaktifkan.
- `systemd-analyze --user verify` untuk unit tambahan, `cloudflared --version` dan bantuan CLI diperiksa. [Rilis cloudflared](https://github.com/cloudflare/cloudflared/releases/tag/2026.12.2) dipasang di folder privat setelah pemeriksaan checksum. Tidak melakukan perubahan DNS, route Cloudflare, callback provider, APP_KEY atau publikasi. Perubahan checkout di luar lingkup dipertahankan.
- Login browser Windows/HP, kepercayaan sertifikat di Windows, jaringan kedua, reboot, Cloudflare Access dan OAuth nyata belum terbukti. Belum ada sign-off G2. Pertahankan review manusia wajib dan jangan memulai RSS atau pipeline AI.
