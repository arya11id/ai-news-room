# Gate VPS-01 — Read-only environment audit

> Hasil historis 25 Desember. Lihat [gate development 28 Desember](VPS-DEVELOPMENT.md) untuk layanan aktif, izin database, firewall, dan HTTPS.

Tanggal: 25 Desember 2026  
Status: **PARTIAL — audit selesai, gate readiness BLOCKED**  
Scope: audit repo dan VPS saja; tanpa mutasi server.

## Acceptance

| Kriteria | Hasil | Bukti |
|---|---|---|
| OS/resources/runtime tercatat | PASS | `docs/audit/VPS_ENVIRONMENT_AUDIT.md` |
| Repo branch/commit/worktree tercatat | PASS | main, `06837e2c92392f76547e1260ad958a2b6035a613`; perubahan lokal dipertahankan |
| PostgreSQL/Redis/service/port terinventarisasi | PASS | PG 18.7 loopback; Redis 7.0.15 loopback; FrankenPHP inactive; Composer absent |
| Database expected inventory/divergence dicatat | PASS | Ketiganya 24 table/55 index/168 constraint/21 sequence/7 migrations; blueprint menargetkan 56/12 |
| Sequence positions terhadap data diperiksa | PASS | 21 owned sequences per DB, behind count 0 pada ketiganya |
| Environment tanpa nilai rahasia diperiksa | PASS | Snapshot 25 Desember: APP_KEY kosong/0664. Verifikasi ulang 28 Desember: APP_KEY terisi dan mode 0600; kesamaan dengan key Windows belum diverifikasi |
| Firewall/HTTPS dicatat | PASS | UFW inactive, INPUT ACCEPT; OAuth root 404, dua app host 502, app host keempat unresolved |
| Bukti app runtime/login/queue/storage/backup/OAuth | BLOCKED | Tidak ada vendor/build/worker; tes aplikasi tidak dijalankan |
| Kesiapan produksi | BLOCKED | Pemakaian kunci pada data utama dan ingress publik belum terverifikasi |

## Temuan prioritas

1. APP_KEY kini terisi dan tidak ditampilkan. Kesamaan dengan key sumber Windows belum diverifikasi; jangan generate/rotate atau mengakses ciphertext produksi sebelum key continuity dipastikan.
2. `.env` saat verifikasi ulang berizin 0600. Snapshot audit 25 Desember sebelumnya menunjukkan 0664; audit tidak mengubah permission.
3. Rekonsiliasi 28 Desember menutup selisih jumlah untuk G1–G2. Tujuh migrasi aktif tercatat di keempat database. Tidak perlu menerapkan blueprint G3–G6.
4. Sejak 28 Desember UFW aktif dan web development memakai HTTPS privat. Pemeriksaan callback publik masih gagal.
5. Database utama berisi social account/grant rows. Token plaintext tidak diperiksa; secret/token tetap dilarang dari docs, logs, queue, browser props, dan agent.
6. Password database pernah dibagikan dalam percakapan sesuai catatan operator. Rotasi terencana setelah backup verified; audit tidak melakukan rotasi.

## Hasil yang tidak diuji

Tidak menguji `/up`, login, request dari browser, Laravel DB/Redis/storage, backup/restore, OAuth callback, notifikasi, provider consent, worker/scheduler, eksternal firewall, atau callback dari jaringan kedua. HTTPS check hanya request HEAD ke root dari VPS. Catatan lama instalasi yang menyebut cluster fresh/tanpa database kini stale; database katalog aktual sudah berisi tiga DB di atas.

## Keputusan gate

VPS-01 audit-only dapat ditutup dengan temuan/blocker dicatat. VPS belum siap menerima deployment atau migrasi. Ikuti rencana `docs/deployment/VPS_MIGRATION_PLAN.md` setelah operator menyetujui langkah konkret dan prasyarat key/backup/schema dipenuhi. Pertahankan urutan G0 → G1 → G2 OAuth/sign-off → G3 → G4 → G5 human approval → G6; auto-publish tetap OFF.
