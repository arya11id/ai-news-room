> **ADDENDUM V6.2 — keputusan terbaru (17 Desember 2026):** **8 role Hermes** (5 lama + Trend Research `last30days`, Instagram Strategist `instagram-agent-skill` yang diadaptasi, dan Humanizer ID sebagai agent tersendiri). Urutan pipeline mengacu pada `29_EIGHT_AGENT_CONTENT_PIPELINE.md`; instalasi skill dan keamanan `30_EXTERNAL_SKILLS_INTEGRATION.md`; skema dan uji `31_AGENT_CONTRACTS_AND_TESTS.md`. OAuth tetap G2/P2 wajib sebelum RSS/AI G3–G4; PostgreSQL+Redis sejak P1; Windows tanpa Horizon; master JPG 1080×1920 9:16; Python 3.12 adalah preferensi bersyarat dan harus lolos compatibility gate.

# Data, Queue, Cache, dan Storage — PostgreSQL + Redis + Laravel Local Disk

## Sumber kebenaran

- **PostgreSQL**: accounts, OAuth grants, audit logs, source/topics, agent runs, content revisions, approvals, publish targets, metrics, konfigurasi, dan relasi aset.
- **Redis**: antrean, cache, locks, rate limiting. Redis **bukan** penyimpan permanen metadata newsroom maupun satu-satunya catatan publish.
- **Laravel Local Storage**: file fisik sumber gambar, media, template, thumbnail, dan JPG hasil render; PostgreSQL menyimpan path, checksum, revision, visibility dan licensing metadata.

## Konfigurasi aplikasi

```dotenv
DB_CONNECTION=pgsql
QUEUE_CONNECTION=redis
CACHE_STORE=redis
SESSION_DRIVER=database
REDIS_CLIENT=phpredis
REDIS_HOST=127.0.0.1
REDIS_PORT=6379
FILESYSTEM_DISK=local
```

Nilai host/port di atas **placeholder**; gunakan konfigurasi EnvKit nyata. Jika Redis memerlukan ACL/username/password/TLS, konfigurasi melalui `.env` rahasia. **Jangan membuka Redis ke jaringan publik**.

## Locking dan job semantics

- Gunakan Redis lock untuk schedule overlap, OAuth refresh token, feed fetch per source, dan render per revision, dengan TTL serta pemulihan lock.
- Redis queue tidak menjamin exactly-once publish; gunakan **unique idempotency key** dan tabel `publish_attempts` di PostgreSQL.
- Simpan state machine di PostgreSQL dalam transaksi; job hanya membawa ID dan mengambil state terbaru yang sesuai.
- `retry` pada posting diperbolehkan jika status remote telah direkonsiliasi. Jangan unggah ulang akun yang sudah sukses.
- Set timeout dan `retry_after` sesuai job; gunakan separated queues supaya AI/Chromium tidak menghambat publishing.
- Monitor Laravel queue worker (`queue:failed`), queue lag, failed jobs, Redis memory pressure dan persistent PostgreSQL logs.

## Disk local Windows (development)

```text
D:\Projects\ai-newsroom\
  storage\app\private\
    media\originals\
    media\licensed\
    content\{content-id}\revisions\{revision-id}\
      slide-01.jpg ... slide-05.jpg
    oauth\exports\   # hindari menyimpan token/file sensitif di sini
    tmp\render\
  storage\app\public\
    brand\
    approved-assets\
```

Path Windows hanya **contoh**. Semua path internal disimpan relatif terhadap Laravel disks, bukan drive letter hardcoded. Draft JPG yang belum approved disimpan private. `storage:link` hanya untuk aset yang memang publik. Endpoint private download menggunakan policy/authorization dan `Content-Disposition` sesuai kebutuhan.

### Social API membutuhkan URL media HTTPS

Beberapa platform (terutama posting media via API) membutuhkan URL gambar yang dapat diambil oleh server platform. **File di `D:\...` tidak otomatis bisa diakses Meta/TikTok**. Gunakan delivery URL HTTPS yang memenuhi syarat provider (TikTok mungkin perlu verified domain/prefix), dengan akses sementara, validasi file, dan kebijakan lisensi. Jangan memindahkan draft menjadi public hanya untuk menghindari autentikasi.

## Production dan backup

- VPS Ubuntu menyimpan disk Laravel **pada VPS** bila full deployment dipilih. Storage di PC Windows hanya dev.
- Backup PostgreSQL **dan** Laravel local media (termasuk private) secara terjadwal, dengan restore test.
- Redis cache tidak masuk cakupan backup data permanen; queue kritis dan status final selalu direkonsiliasi dengan PostgreSQL.
- Implementasikan retensi: temporary files dirapikan, original/source media sesuai izin, approved/revision JPG mengikuti policy, dan cek sisa disk.

## Acceptance criteria

- Koneksi DB/Redis dapat dites tanpa menampilkan secret.
- `queue:work` memproses demo job dan mencatat completion/failure; tidak menjalankan Horizon Windows.
- Lock Redis mencegah job duplikat.
- File JPG uji disimpan private dan di-download hanya dengan permission.
- Data tetap ada setelah restart web server; queue tidak mengirim posting duplikat setelah retry.

## Redis + PostgreSQL v6.1
Redis **wajib sejak G1/P1**, queue/cache/locks; `SESSION_DRIVER=database`. Worker native Windows menggunakan `php artisan queue:work redis` dan monitoring queue/custom logs (`queue:failed`, hooks/metrics), **bukan Horizon**. Horizon bisa dipakai di production Linux kompatibel setelah migrasi dan verifikasi `pcntl`/`posix`, tanpa perubahan logika bisnis.



**Catatan v6.2:** penambahan 3 agent dan skill tidak mengubah gate OAuth G2, credentials backend-only, Redis sejak P1, no Horizon pada Windows, atau kontrak renderer master 9:16. Detail pipeline pada `29_EIGHT_AGENT_CONTENT_PIPELINE.md`.
