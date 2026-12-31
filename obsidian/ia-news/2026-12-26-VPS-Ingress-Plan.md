# Rancangan ingress HTTPS VPS

26 Desember 2026. Melanjutkan catatan VPS 25 Desember.

## Tujuan

Menyiapkan rancangan HTTPS/reverse proxy sebelum mengaktifkan FrankenPHP. Tidak ada perubahan pada VPS, Cloudflare, DNS, firewall, atau aplikasi.

## Hasil

- Dibuat `docs/deployment/VPS_INGRESS_PLAN.md` sebagai proposal Cloudflare Tunnel bernama dengan TLS edge, origin loopback, host/path allow-list, fallback 404, privasi log dan urutan rollback.
- Matriks mencatat callback, newsroom, reviewer dan `app.` secara terpisah. Reviewer tidak boleh diarahkan ke DB utama; hostname `app.` belum dialokasikan.
- `docs/deployment/VPS_MIGRATION_PLAN.md` mengarah ke proposal ini pada VPS-07.
- VPS-07 belum siap dieksekusi. Dependency aplikasi, APP_KEY production otoritatif, backup/restore, rekonsiliasi schema dan ingress/firewall masih menjadi blocker. VPS-02/03/04/06 perlu ditutup sesuai cakupannya sebelum konfigurasi web.

## Verifikasi dan batas bukti

Rancangan dibandingkan dengan `docs/gates/G0.md` serta audit VPS 25 Desember. Tidak menjalankan tes atau koneksi host; proposal belum memverifikasi kepemilikan domain, Cloudflare Tunnel VPS, DNS, route, akses origin, firewall, TLS dari jaringan luar atau kesehatan Laravel.

## Langkah berikutnya

Tutup dependency runtime dan data lebih dulu. Sesudah file konfigurasi dan matriks firewall siap ditinjau serta jalur pemulihan SSH terverifikasi, implementasi VPS-07 dapat direncanakan per hostname. Jangan mengaktifkan FrankenPHP atau connector sebelum aplikasi dan backup siap.
