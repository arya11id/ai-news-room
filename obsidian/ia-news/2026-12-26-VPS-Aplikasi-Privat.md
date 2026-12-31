# Aplikasi privat di VPS

> Pembaruan 28 Desember di [[2026-12-28-VPS-Development-HTTPS]] menggantikan petunjuk HTTP 18080 di bawah. Gunakan HTTPS 18443 melalui SSH dan panduan `docs/deployment/VPS_DEVELOPMENT.md`.

26 Desember 2026. Operator meminta aplikasi dapat berjalan seperti pada Windows 11. Lanjutan [[2026-12-26-VPS-02-Preflight]].

## Akses dan operasi

Di PowerShell ganti HOST_VPS dengan alamat SSH yang sudah digunakan dari PC. Biarkan sesi terbuka lalu buka http://127.0.0.1:18080/login dan gunakan akun aplikasi lama.

```powershell
ssh -o ExitOnForwardFailure=yes -L 127.0.0.1:18080:127.0.0.1:18080 ubuntu@HOST_VPS
```

Unit pengguna di ~/.config/systemd/user mengikuti sesi login. Linger tidak diaktifkan. Target diaktifkan untuk sesi pengguna, tanpa menyalakan unit FrankenPHP bawaan. Perintah di VPS untuk memeriksa, menghentikan dan menjalankan kembali aplikasi adalah sebagai berikut.

```bash
systemctl --user is-active newsroom-private-{web,worker,scheduler}.service
systemctl --user stop newsroom-private.target
systemctl --user start newsroom-private.target
```

Untuk menghentikan dan membatalkan startup saat login, jalankan `systemctl --user disable --now newsroom-private.target`. Pertahankan database dan cadangan. Tidak ada perubahan DNS, firewall, tunnel publik, skema database sumber atau izin posting.

## Cakupan data dan rilis

- Rilis terpisah di ~/.local/share/ai-newsroom/release dari 06837e2c92392f76547e1260ad958a2b6035a613 dengan dua penyesuaian lokal. Edit di checkout tidak otomatis diterapkan ke rilis. Caddyfile dan Composer privat berada di direktori induk. Mode local dengan debug mati, cookie sesi HTTP hanya untuk akses loopback melalui SSH. Jangan arahkan domain publik ke port ini.
- Izin .env proyek dibatasi menjadi 0600. APP_KEY sumber masih kosong. Salinan newsroom_private memakai role, kunci baru khusus salinan, storage dan prefiks Redis terpisah. Salinan hanya memuat struktur, riwayat migrasi, pengguna, peran, izin dan profil brand tanpa tautan sosial. Login memakai hash lama. Riwayat, undangan, sesi, token, akun sosial dan unggahan lama tidak dimasukkan. Tidak ada sinkronisasi otomatis. Auto-publish mati.
- Sebelum instalasi, tiga database dan storage VPS diarsipkan secara terenkripsi di ~/.local/share/ai-newsroom/backup dengan kunci cadangan terpisah pada host yang sama. Arsip dibaca ulang, integritas diperiksa dan pemulihan setiap DB dilakukan dalam transaksi yang dibatalkan pada database privat kosong. Ketiganya menunjukkan 24 tabel dan 7 migrasi. Pemulihan tanpa owner dan ACL tidak menguji pemulihan hak akses. Isi storage dibandingkan dengan disk VPS. Cadangan ini belum mencakup media yang ada di Windows atau pemulihan di host lain.

## Pemeriksaan dan pemulihan

- Sandbox gagal membuat loopback. Perintah dilanjutkan melalui eksekusi host yang disetujui. Kueri pertama setelah restore gagal karena search_path kosong. Pengulangan dengan public eksplisit berhasil. Database sumber tetap utuh.
- Unduhan Composer pertama kehabisan waktu. Rilis resmi GitHub 2.11.4 cocok dengan SHA-256 yang diperoleh dari getcomposer.org. Unduhan yang berlebih dihentikan. Validasi Composer, instalasi 76 paket runtime dari lockfile, check-platform-reqs, package discovery, npm ci, TypeScript dan Vite berhasil. Laravel 13.48.0, PHP CLI 8.5.14 dan FrankenPHP 1.14.3. Ketujuh migrasi sudah tercatat. Tidak menjalankan migrasi baru.
- app/Services/SystemHealth.php menerima respons phpredis true dan PONG. Sebelumnya Redis dilaporkan bermasalah meskipun antrean berjalan. tools/windows/restore-drill.php memakai utilitas PostgreSQL di /usr/bin pada Ubuntu dan mempertahankan jalur EnvKit di Windows. Lint PHP berhasil. Worker menyelesaikan satu cadangan aplikasi privat terenkripsi. Database, Redis, worker, scheduler, antrean, failed jobs, disk dan backup dilaporkan ok.
- Validasi Caddyfile berhasil. Hanya 127.0.0.1 port 18080 yang digunakan untuk web. /up, /login, JS, CSS dan dua font merespons 200. Root tanpa sesi merespons 302. Host asing mendapat 421. Path .env, storage, vendor dan callback Instagram mendapat 404. Belum menguji kata sandi pengguna, browser dari Windows, reboot, pengujian penuh, atau callback publik.

## Berikutnya

Pulihkan APP_KEY yang mengenkripsi grant asli melalui kanal privat ke .env checkout utama. Jangan mengganti kunci salinan. Verifikasi kesesuaian pada clone sebelum penggunaan data utama. Satu referensi unggahan di sumber belum memiliki file privat pada VPS. Inventaris dan cocokkan checksum dari PC. Rekonsiliasi perubahan yang dibuat di salinan sebelum peralihan. Tinjau rotasi kredensial DB yang tercatat di VPS-01, ingress HTTPS, dan callback secara terpisah. G2 dan cutover produksi tetap terbuka.
