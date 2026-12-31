# Rencana Migrasi AI Newsroom ke VPS Ubuntu

> Perkembangan 28 Desember ada di [gate development](../gates/VPS-DEVELOPMENT.md) dan [panduan akses](VPS_DEVELOPMENT.md). Target privat berjalan terpisah dari produksi. Tabel G3–G6 tidak menjadi syarat deployment G2.

Rencana ini untuk deployment non-Docker pada Ubuntu 24.04, FrankenPHP, Laravel 13/PHP 8.5, React 19/TypeScript/Inertia/Tailwind 4, PostgreSQL 18, Redis, Laravel Redis queue, dan scheduler. Dokumen bukan izin eksekusi. Tidak ada perubahan server dalam VPS-01.

## Ringkasan sumber saat audit

- Repo: `main` pada `06837e2c92392f76547e1260ad958a2b6035a613`, worktree operator belum bersih.
- Runtime PHP 8.5.14, FrankenPHP 1.14.3, Node 26.15.1/npm 11.21.3, PostgreSQL 18.7 dan Redis 7.0.15 telah terpasang. Composer/vendor/build belum ada.
- Tiga DB sudah ada dan terisolasi. Main memiliki social account/grant data; reviewer/test tidak memberi CONNECT ke app role.
- Snapshot awal 25 Desember mencatat `.env` bukan production, APP_KEY kosong, dan mode 0664. Verifikasi terbatas 28 Desember menemukan APP_KEY terisi dan mode 0600; kesamaan dengan key Windows belum diverifikasi. Jangan generate atau rotate key.
- Rekonsiliasi 28 Desember menjelaskan 24 tabel dan 7 migrasi pada cakupan G1–G2. Desain 56 tabel dan 12 migrasi referensi mencakup hingga G6.
- UFW inactive dan INPUT ACCEPT. FrankenPHP disabled. HTTPS root: callback host 404, dua app host 502, satu host belum resolve.

## Tahap dan gerbang

Setiap tahap masih rencana dan memerlukan persetujuan operator untuk mutasi server. VPS-01 selesai sebagai audit-only.

### VPS-01 — Audit runtime dan environment (selesai)

- **Dependency:** instruksi operator, akses read-only repo/host.
- **Deliverable:** laporan environment, gate, dan Obsidian journal.
- **Acceptance:** OS/resource/runtime/DB/config/storage/network/worktree dicatat; tidak ada secret dalam bukti.
- **Pengujian:** katalog database dan sequence, runtime versions, service/listener, template variable names, DNS/TLS root.
- **Risiko:** hasil katalog hanya snapshot saat audit; tidak membuktikan login atau backup.
- **Rollback:** tidak perlu; tidak ada mutasi.
- **Bukti:** `docs/audit/VPS_ENVIRONMENT_AUDIT.md`, `docs/gates/VPS-01.md`.

### VPS-02 — Instalasi serta penyesuaian dependency

- **Dependency:** VPS-01, commit release disetujui, backup/restore tersedia sebelum perubahan paket.
- **Deliverable:** Composer tervalidasi dan dependency PHP terpasang; cek versi PHP/extension. FrankenPHP, PHP 8.5, PG18, Redis, Node sudah ada sehingga jangan install ulang otomatis.
- **Acceptance:** Composer lock dapat dipasang tanpa perubahan tak terkunci; `composer check-platform-reqs` lulus; tidak ada Horizon.
- **Pengujian:** versi binary/runtime dan pemeriksaan platform setelah instalasi.
- **Risiko:** perubahan paket memengaruhi layanan terpasang atau dependency rentan.
- **Rollback:** simpan inventory paket; revert package/config secara terkontrol dan pulihkan release sebelumnya.
- **Bukti:** log versi dan hasil Composer tanpa credential/output `.env`.

### VPS-03 — Konfigurasi Laravel dan akses database

- **Dependency:** VPS-02; migration/schema difahami; daftar least privilege disetujui.
- **Deliverable:** konfigurasi Laravel main DB pada loopback; role app hanya untuk database utama. Reviewer dan G1 test tetap terisolasi sampai konfigurasi user khusus disetujui.
- **Acceptance:** config target production; app dapat connect main; reviewer/test tidak dapat diakses main role; tidak membuka PG internet.
- **Pengujian:** connection test aman dan privilege catalog; tanpa Artisan migrate.
- **Risiko:** salah arah DB atau broad grants.
- **Rollback:** kembalikan config/privilege snapshot dan arahkan ke release lama; jangan ubah owner/drop DB.
- **Bukti:** hasil status koneksi/grants tersanitasi.

### VPS-04 — Transfer APP_KEY dan secret secara privat

- **Dependency:** key asli Windows/production diidentifikasi otoritatif; kanal aman dan backup konfigurasi disetujui. Rencanakan rotasi DB password yang pernah dibagikan setelah backup.
- **Deliverable:** transfer APP_KEY dan secret terpisah dengan permission ketat/atomic install, key lama dipertahankan, credential DB diputar dan aplikasi dipindahkan tersinkron.
- **Acceptance:** key sama diverifikasi tanpa mencetak nilainya; aplikasi dapat membaca encrypted data pada clone; credential baru berfungsi lalu lama direvoke; no secret in repo/log/props/queue/agent.
- **Pengujian:** decryptability hanya dengan test ciphertext non-production atau smoke test yang disetujui; validasi koneksi DB dengan credential baru; jangan mengubah grant/token.
- **Risiko:** key mismatch membuat ciphertext lama tidak terbaca; credential/permission race dapat memutus koneksi atau leak secret.
- **Rollback:** pulihkan konfigurasi/key dan DB dari backup point konsisten. Jika DB password baru gagal, buat credential baru lagi; jangan aktifkan kembali password lama yang terekspos. Jangan generate APP_KEY.
- **Bukti:** status match/koneksi tersanitasi dan catatan rotasi tanpa nilai credential.

### VPS-05 — Migrasi storage dan aset privat

- **Dependency:** inventory PC Windows, DB/storage backup, checksum tool dan tujuan privat yang disetujui.
- **Deliverable:** transfer hanya file yang dirujuk dan sah; audit path, owner, permission, checksum.
- **Acceptance:** seluruh file sumber yang disetujui cocok checksum; storage tetap private; akses unduh mengikuti authorization.
- **Pengujian:** rsync/SCP dry-run dulu; manifest SHA-256; uji restore/akses pada clone.
- **Risiko:** file hilang, salah arah, oversharing, atau path DB orphan.
- **Rollback:** pindahkan release kembali ke storage sebelumnya; restore backup point yang konsisten; jangan hapus source laptop.
- **Bukti:** manifest count/hash tanpa mempublikasikan isi/nama sensitif.

### VPS-06 — Build frontend dan optimasi Laravel

- **Dependency:** VPS-02, source commit disetujui, environment staging terjaga.
- **Deliverable:** frontend build React/TypeScript/Inertia/Tailwind 4 dan Laravel cache yang aman untuk production.
- **Acceptance:** build manifest ada, asset version cocok release, debug false, cache tidak menyematkan secret lama.
- **Pengujian:** build dari lockfile; static asset check; config/cache clear-rebuild pada release staging saja.
- **Risiko:** build salah environment atau cached secrets usang.
- **Rollback:** kembali ke symlink release sebelumnya dan hapus hanya artifact release baru.
- **Bukti:** build exit status, commit, manifest hash.

### VPS-07 — Konfigurasi FrankenPHP dan HTTPS

- **Dependency:** VPS-03/04/06; rancangan Cloudflare Tunnel/reverse proxy disetujui; firewall ingress matrix tersedia.
- **Rancangan awal:** `docs/deployment/VPS_INGRESS_PLAN.md` mengusulkan Cloudflare Tunnel bernama, origin loopback, allow-list hostname/path, dan fallback 404. Proposal ini belum diterapkan atau disetujui sebagai perubahan host.
- **Deliverable:** Caddyfile/vhost, document root, health endpoint dan origin bind aman.
- **Acceptance:** TLS valid, `/up` benar, trusted proxy benar, private paths/env/log tidak dapat diakses; service enablement disetujui.
- **Pengujian:** localhost lalu probe HTTPS dari jaringan luar; uji negative paths.
- **Risiko:** listener terbuka tanpa proteksi atau callback rusak.
- **Rollback:** stop service baru, pulihkan konfigurasi/unit sebelumnya; belum cutover DNS.
- **Bukti:** status HTTP/TLS dan negative path tanpa body rahasia.

### VPS-08 — Redis Worker dan Scheduler 24 jam

- **Dependency:** Laravel env/DB/Redis sehat dan test job non-publish disetujui.
- **Deliverable:** systemd queue worker Redis serta scheduler timer/cron yang tidak tumpang tindih; restart policy, user dan log policy.
- **Acceptance:** worker/scheduler aktif dan pulih saat proses gagal; Redis loopback; tidak menggunakan Horizon.
- **Pengujian:** queue non-publish, failure/retry, schedule due job, restart rehearsal.
- **Risiko:** duplicate job, process loop, secret dalam job/log, scheduler overlap.
- **Rollback:** stop unit, simpan failed/pending job, revert unit/log config; jangan flush Redis.
- **Bukti:** systemd state, test job ID tersanitasi, log hygiene.

### VPS-09 — Konfigurasi domain dan callback OAuth

- **Dependency:** VPS-07 HTTPS lulus, domain/tunnel owner dan provider callback list disetujui.
- **Deliverable:** route untuk empat host; exact callback URI per provider tanpa expose dashboard admin.
- **Acceptance:** DNS/TLS/forwarding exact; callback state/PKCE/host checks benar; G2 status jujur dan belum sign-off otomatis.
- **Pengujian:** mocked invalid/replay callback, external TLS dan callback response aman; real OAuth hanya dengan persetujuan akun uji.
- **Risiko:** DNS callback mengarah ke origin salah atau authorization data leak.
- **Rollback:** kembalikan tunnel/route/URI sesuai plan; DNS change hanya dengan operator approval dan TTL window.
- **Bukti:** HTTP/TLS/negative callback hasil tersanitasi; tidak menyimpan auth code/token.

### VPS-10 — QA login, dashboard dan koneksi Meta

- **Dependency:** VPS-07/09; test account, backup dan test window tersedia.
- **Deliverable:** bukti login/dashboard dan OAuth Instagram/Threads/Facebook Pages; TikTok tetap pending bila provider gate belum ada.
- **Acceptance:** RBAC, account separation, encrypted token lifecycle, notification, human review; Auto-publish OFF.
- **Pengujian:** login, role boundary, callback mock/authorized real test, reconnect/status; tanpa publikasi nyata.
- **Risiko:** sesi lintas host, app review/scope limitation, token rotation.
- **Rollback:** disable integration route/service via approved config, preserve encrypted rows, kembali ke release sebelumnya.
- **Bukti:** sanitized QA report; tanpa identitas pribadi, token, atau screenshot consent berisi secret.

### VPS-11 — Konfigurasi reviewer terisolasi

- **Dependency:** reviewer data dan owner strategy diverifikasi; role khusus dan boundary disetujui.
- **Deliverable:** reviewer runtime/DB terpisah dengan akses least privilege.
- **Acceptance:** reviewer tidak memakai main DB credential dan tidak bisa menyentuh production account/token.
- **Pengujian:** negative cross-DB/role access, login reviewer dan callback bila diizinkan.
- **Risiko:** kontaminasi data atau privilege inheritance.
- **Rollback:** disable reviewer release/route dan cabut grants khusus; main tetap tersedia.
- **Bukti:** role/db boundary report tanpa user PII.

### VPS-12 — Backup, restore dan monitoring

- **Dependency:** database/storage final candidate, encryption/key recovery plan dan ruang backup tervalidasi.
- **Deliverable:** backup database + private storage + config/key inventory, retention, monitoring disk/service/HTTPS/queue.
- **Acceptance:** checksummed backup, restore drill ke target terisolasi, alert delivery, access restriction.
- **Pengujian:** checksum lalu restore DB/storage dan smoke test; jangan restore di atas source.
- **Risiko:** backup tidak konsisten, key terpisah, disk penuh.
- **Rollback:** pertahankan backup sebelumnya; disable backup job baru jika salah; restore dari verified set.
- **Bukti:** waktu, ukuran, checksum dan restore results tanpa contents/secret.

### VPS-13 — Deployment GitHub dan rollback

- **Dependency:** commit/tag release disetujui; CI artifacts/checksum dan secret injection aman; gates VPS-01..12 sesuai cakupan.
- **Deliverable:** deploy reproducible per commit melalui GitHub workflow/approved SSH deployment, release directory, atomic symlink dan rollback runbook.
- **Acceptance:** hanya commit disetujui, tidak deploy worktree dirty, deploy idempotent, rollback rehearsed.
- **Pengujian:** deploy ke staging, health smoke, rollback ke commit sebelumnya; tidak `git pull` membabi buta di current.
- **Risiko:** deploy code/schema mismatch atau credential GitHub bocor.
- **Rollback:** pindahkan symlink ke release sebelumnya, stop worker bila perlu, ikuti DB rollback/restore terpisah.
- **Bukti:** commit SHA, artifact checksum, deployment result dan rollback rehearsal.

### VPS-14 — Final production readiness dan cutover

- **Dependency:** seluruh acceptance sebelumnya; G0/G1 lengkap; G2 OAuth sign-off; operator dan rollback window tersedia.
- **Deliverable:** readiness report dan, hanya setelah approval, DNS/route cutover.
- **Acceptance:** `/up`, login, DB, Redis, private storage, backup/restore, callbacks dan notifications lulus; auto-publish OFF; human review wajib.
- **Pengujian:** final smoke dari VPS dan PC/jaringan luar, monitoring/backup check, rollback rehearsal evidence.
- **Risiko:** downtime, cache/DNS propagation, callback mismatch.
- **Rollback:** kembali ke DNS/route dan release sebelumnya, verifikasi login/HTTPS; restore DB baru hanya jika migration memerlukan.
- **Bukti:** signed-off checklist, timestamp, commit, DNS TTL/target dan hasil smoke tanpa secret.

## Urutan produk

G0 audit HTTPS/OAuth → G1 fondasi aplikasi → G2 OAuth Instagram, Threads, Facebook Pages, TikTok dan sign-off → G3 RSS → G4 agent/render/review → G5 publish hanya setelah persetujuan manusia → G6 analytics. Tahap server tidak mengubah urutan ini. Auto-publish tetap OFF. Human review wajib. Token OAuth hanya backend Laravel dan encrypted storage; tidak boleh berada pada agent, browser props, logs, queue payload, repo, atau dokumentasi.

## Rencana rollback lintas tahap

1. Sebelum mutasi, catat commit aktif, file konfigurasi dengan backup akses-terbatas, versi layanan, DB/storage backup, checksum dan waktu snapshot.
2. Deploy sebagai release terpisah dengan symlink current agar code rollback tidak menimpa release aktif.
3. Jangan menjalankan migration destructive atau `migrate:fresh`; migration rollback hanya bila secara eksplisit terbukti reversible pada clone dan disetujui. Untuk schema yang sudah mengubah data, pulihkan backup ke DB baru dan pindahkan koneksi secara terkontrol.
4. Hentikan worker sebelum perubahan queue/schema; simpan status failed/pending jobs. Jangan flush Redis.
5. Kembalikan DB, storage, key, dan konfigurasi dari backup point yang sama. Jangan mencampur APP_KEY dari waktu berbeda dengan encrypted DB rows.
6. Kembalikan route/tunnel atau DNS hanya setelah endpoint lama sehat. Verifikasi HTTPS, login, DB, Redis, storage, dan callback lagi.

## Persetujuan yang diperlukan sebelum tahap terkait

- User deploy/SSH hardening dan firewall rule changes.
- Perubahan service/runtime yang sudah terpasang, database grants/configuration, serta import/restore.
- Transfer APP_KEY/.env dan secret lain, termasuk kanal dan target permission.
- Migration plan yang menyentuh tiap DB; backup transfer; worker/service enablement.
- Cloudflare/reverse proxy/TLS/DNS changes dan cutover.
- OAuth callback/dashboard/provider changes dan penggunaan akun uji.

Persetujuan harus menunjuk tahap dan rencana konkret setelah deliverable, backup, serta rollback siap ditinjau. VPS-01 tidak meminta persetujuan blanket untuk semua tahap.
