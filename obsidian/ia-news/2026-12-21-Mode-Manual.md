# Mode pengembangan manual Windows

Menggantikan startup otomatis di [[2026-12-21-Terminal-Startup]]. Buka PowerShell baru setelah EnvKit aktif. Jalankan `newsroom start` dari folder mana saja, `newsroom status` untuk melihat proses dan `newsroom stop` setelah selesai. Jika PATH belum diperbarui, gunakan `& "$env:LOCALAPPDATA\AI-Newsroom\bin\newsroom.cmd" start` atau ganti start dengan stop.

Tiga tugas Windows tetap terdaftar tanpa pemicu dan tanpa restart otomatis. Instalasi menggunakan tools/windows/install-manual.ps1. Cadangan XML lokal ada di %LOCALAPPDATA%\AI-Newsroom\startup-backup. Jangan jalankan skrip registrasi otomatis lama untuk penggunaan harian. Tidak ada perubahan pada EnvKit, PostgreSQL, Redis Server, FrankenPHP utama atau Cloudflare Tunnel.

Stop menunggu scheduler dan koneksi callback aktif, kemudian memakai sinyal Laravel queue:restart melalui cache aplikasi agar worker selesai setelah pekerjaan saat ini. Worker tambahan dengan namespace cache yang sama juga menerima sinyal ini. Saat OFF, halaman web utama dapat tetap dibuka. Callback, pemrosesan antrean, pemeriksaan notifikasi, backup dan refresh terjadwal berhenti. Jadwal terlewat belum tentu dijalankan ulang.

Uji dari luar repo dengan dua start, 54 pemeriksaan listener, dua stop. Tiga tugas OFF. Uji ulang memakai tools/windows/test-manual.ps1 saat OFF. VPS otomatis 24 jam menunggu fase produksi.
