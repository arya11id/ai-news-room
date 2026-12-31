# Rancangan ingress HTTPS untuk VPS

**29 Desember 2026.** Tunnel aktif adalah `newsroom-dev-vps`. Tunnel Windows telah dihapus. Gunakan satu konektor VPS dengan route terpisah. [Laporan dan pemulihan](../gates/VPS-DEVELOPMENT.md#aktivasi-origin-29-desember-2026).

## Pemindahan tiga layanan Windows ke VPS

### Pemulihan setelah tunnel lama dihapus

29 Desember 2026 pukul 09.14 waktu VPS. Operator mengalihkan tiga record proxied ke newsroom-dev-vps. Pemeriksaan Python HTTP dan HTTPS dari VPS melalui Cloudflare menunjukkan situs informasi, privasi, penghapusan data dan login reviewer 200. Empat callback kosong 400, root oauth-dev 404 sesuai batas path. Error 1033 teratasi. HTTP belum dialihkan ke HTTPS (newsroom 200, review 421, oauth-dev 404). App belum teresolusi. Periksa pengalihan HTTPS, lalu Access khusus app. Login publik, OAuth nyata dan perangkat eksternal belum diuji. Hanya dokumentasi berubah pada langkah ini.

| Host | Tujuan HTTP loopback | Pembatasan |
|---|---|---|
| newsroom | 127.0.0.1 port 18947 | Situs informasi statis |
| review | 127.0.0.1 port 18949 | Login reviewer terisolasi |
| oauth-dev | 127.0.0.1 port 18083 | Empat path callback, tanpa login Access interaktif. TikTok ditolak |
| app | 127.0.0.1 port 18081 | Belum ada route. [Konfigurasikan Access dahulu](VPS_DEVELOPMENT.md) |

Riwayat diagnosis 1033 yang sudah selesai

1. Cocokkan **Tunnel ID** di Overview dengan target CNAME pada **DNS → Records** untuk setiap hostname lama. Resolver publik tidak menunjukkan target proxied.
2. Operator DNS mencatat target lama secara privat dan mengoreksi hanya target yang keliru ke `<Tunnel ID aktif>.cfargotunnel.com` dengan Proxied aktif. Jangan membuat route duplikat. Jika sudah cocok, periksa rincian 1033 di Cloudflare. [Panduan Cloudflare](https://developers.cloudflare.com/support/troubleshooting/http-status-codes/cloudflare-1xxx-errors/error-1033/).
3. Uji HTTPS untuk halaman privasi, login reviewer dan empat callback tanpa parameter. Tunnel yang sudah dihapus tidak dapat dipakai untuk pemulihan.

## Proposal awal untuk produksi
Tanggal: 26 Desember 2026  
Dasar: audit VPS tanggal 25 Desember 2026 dan batas G0 pada `docs/gates/G0.md`.

## Keputusan rancangan

Gunakan Cloudflare Tunnel bernama dengan published application routes. `cloudflared` membuat koneksi keluar ke Cloudflare; origin HTTP hanya bind ke loopback di VPS. Cloudflare menangani TLS publik. Jangan buka port 80/443 ke internet dan jangan gunakan Quick Tunnel. Pakai route berdasarkan hostname dan path dengan aturan penolakan terakhir. Kredensial tunnel tetap di luar repo dan log.

Pilihan ini sesuai dengan penggunaan Cloudflare pada G0 dan menjaga Caddy/FrankenPHP agar tidak menjadi listener publik. Ini proposal topologi, bukan bukti tunnel atau penguasaan zona untuk VPS telah disiapkan.

## Matriks usulan awal 26 Desember

Untuk migrasi alamat Windows gunakan rencana 28 Desember di atas. Pada lingkungan Windows yang dikonfirmasi, newsroom melayani situs informasi dan app disiapkan untuk aplikasi development.

| Hostname | Tujuan tunnel yang diusulkan | Batas route | Status saat ini |
|---|---|---|---|
| `oauth-dev.guardianofnight.my.id` | Laravel/FrankenPHP di loopback setelah VPS-03/04/06 dan G0 origin siap | GET saja; hanya `/oauth/{instagram,threads,facebook,tiktok}/callback`; metode, host, path mentah dan proxy scheme diperiksa lagi di origin | HTTPS root saat audit memberi 404; callback Laravel belum diuji |
| `newsroom.guardianofnight.my.id` | App utama di loopback setelah build, key, DB, storage dan `/up` siap | Host persis; permukaan aplikasi sesuai keputusan akses; tidak berbagi konfigurasi/env reviewer | HTTPS root memberi 502; upstream belum siap |
| `review.guardianofnight.my.id` | **Jangan arahkan ke DB utama.** Hanya pasang bila runtime reviewer terisolasi, key, storage dan DB/role terpisah siap | Host persis; autentikasi dan least privilege; origin khusus reviewer | HTTPS root memberi 502; runtime VPS reviewer belum ada |
| `app.guardianofnight.my.id` | Development melalui Access ke loopback 18081 | Hanya akun operator dan validasi JWT melalui Protect with Access | Origin siap, DNS dan tunnel belum terbukti |
| Hostname lain / default | Tidak ada origin | Fallback tunnel mengembalikan 404; origin juga menolak Host tak dikenal | Harus divalidasi sebelum publikasi |

Jangan membuat route yang menunjuk ke UI EnvKit, port fixture/test, port callback Windows, atau root direktori repo. Origin aplikasi menggunakan hanya `public/` sebagai document root. Callback path harus menuju handler Laravel yang sebenarnya, tidak menuju mock atau fixture.

## Listener dan header

- Tunnel meneruskan ke port loopback eksplisit pada VPS. Jangan bind aplikasi atau tunnel origin ke `0.0.0.0`/`::`.
- Gunakan satu port loopback yang didefinisikan dalam rencana service. Jika callback dan UI memakai port yang sama, Caddy tetap memilah hostname/path secara ketat; jika dipisah, masing-masing origin harus punya unit dan konfigurasi terpisah.
- Origin memvalidasi `Host`, path mentah, metode dan `X-Forwarded-Proto`. Percayai header proxy hanya dari peer lokal yang memang menjadi connector; jangan percaya header tersebut dari permintaan publik lain.
- Laravel harus menetapkan URL HTTPS yang benar di balik proxy. Cookie sesi tetap Secure, HttpOnly dan host-only sesuai kebutuhan. Matikan debug. Terapkan `Cache-Control: no-store` pada callback dan larang cache untuk respons sensitif.
- Redaksi query string pada access log di edge, `cloudflared`, Caddy/FrankenPHP, dan Laravel. Jangan merekam `code`, `state`, token, cookie, atau body callback.
- PostgreSQL dan Redis tetap loopback-only; tidak ada route tunnel ke port database/cache.

## Firewall dan SSH

Target setelah ingress disetujui: kebijakan inbound default-deny, tanpa listener publik 80/443, hanya akses SSH yang operator verifikasi dari PC, dan outbound yang diperlukan untuk tunnel, update/monitoring serta layanan aplikasi. Jangan aktifkan UFW atau mengganti aturan firewall lewat langkah ini. Sebelum mutasi firewall, siapkan matriks port, bukti akses SSH key dan jalur konsol/pemulihan; SSH password dan root login masih tercatat aktif pada audit.

## Urutan implementasi kelak

1. Penuhi VPS-02 sampai VPS-06 yang relevan: Composer/dependency, schema reconciliation pada clone, APP_KEY produksi yang otoritatif, backup/restore teruji, build, storage dan konfigurasi aplikasi. Jangan jalankan migrasi ke DB sumber.
2. Pastikan pemilik zona/domain, rencana Cloudflare Tunnel bernama, status record yang ada, route yang akan dibuat, policy log/retensi, dan akses minimum connector. Catat nilai sensitif hanya pada secret store di host, bukan dokumen atau repo.
3. Siapkan Caddyfile dan unit service sebagai file candidate. Verifikasi konfigurasi tanpa mengaktifkan listener; pastikan host/path allow-list dan default deny. Jangan enable service saat dependency app belum sehat.
4. Susun dan tinjau perubahan firewall serta rencana rollback/akses pemulihan. Jangan mengandalkan asumsi akses SSH; uji login dari PC pada jalur yang akan dipertahankan.
5. Pasang connector dan route satu hostname pada satu waktu, dimulai dari callback hanya setelah handler Laravel siap. Arahkan origin ke loopback; cek route exact match dan fallback 404.
6. Uji origin lokal dahulu, lalu DNS/TLS dari VPS dan jaringan luar. Periksa SAN, rantai, status TLS, metode/path/hostname negatif, `/up`, proxy scheme, cookie dan privasi log. Callback kosong harus memberi respons generik sesuai kontrak G0. Tidak memakai code/state OAuth nyata.
7. Rilis route app/reviewer hanya setelah masing-masing runtime dan boundary datanya lulus. Jangan mengarahkan reviewer ke DB produksi.

## Gate penerimaan dan rollback

Sebelum menyatakan VPS-07 lulus, bukti minimum adalah:

- konfigurasi origin tervalidasi dan listener hanya pada loopback;
- tunnel bernama aktif, hanya route hostname/path yang disetujui, fallback menolak;
- TLS publik valid dari jaringan luar dan route negatif ditolak;
- `/up` benar untuk aplikasi yang sudah disiapkan; callback tanpa parameter memberi respons generik;
- tidak ada `.env`, source, storage privat, log, debug, atau path tak dikenal yang bisa diambil;
- forwarded scheme dan cookie HTTPS benar; log tidak menyimpan query sensitif;
- firewall matrix dan hasil akses SSH/pemulihan tercatat;
- prosedur rollback diuji di jendela perubahan.

Rollback: nonaktifkan route hostname yang baru terlebih dahulu; hentikan connector atau unit baru bila perlu; kembalikan file konfigurasi/unit dari backup akses-terbatas; pastikan origin kembali tidak bisa dicapai dari publik; verifikasi SSH tetap berfungsi. Jangan mengubah DNS record lama atau mematikan jalur lama tanpa catatan serta persetujuan operator. Jangan menghapus DB, flush Redis, atau mengganti APP_KEY sebagai bagian rollback ingress.

## Kendala yang tercatat pada 26 Desember

- Akses Cloudflare/VPS dari sesi ini dan kepemilikan/konflik record belum diverifikasi.
- Runtime aplikasi production belum tersedia; Composer/vendor/build tidak ada pada audit.
- `.env` audit bukan production, APP_KEY kosong dan permission terlalu longgar.
- Backup/restore belum dibuktikan; schema aktual berbeda dari blueprint.
- Firewall ingress belum dibatasi dan jalur pemulihan belum direncanakan.
- App utama, reviewer, callback, dan pemilik `app.` belum siap dipetakan ke origin yang sehat.

Maka proposal ini **tidak mengaktifkan service, connector, route, firewall, DNS, aplikasi, atau OAuth**. Tahap implementasi dimulai setelah blocker dan dependency di atas ditutup serta perubahan konkret siap ditinjau.
