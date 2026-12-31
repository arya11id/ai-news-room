# VPS SSH access audit

**Tanggal:** 2026-12-25  
**Cakupan:** read-only pemeriksaan SSH host dari sesi Codex yang berjalan pada host. Tidak ada perubahan akun, key, firewall, atau `sshd`.

## Temuan

- `sshd` terpasang dan service `ssh.service` aktif.
- SSH listen pada TCP port 22 di `0.0.0.0` dan `[::]`.
- Akun non-root `ubuntu` tersedia (UID 1000), memakai `/bin/bash`.
- Codex CLI tersedia pada login `PATH` akun `ubuntu` sebagai `/usr/local/bin/codex`, versi `0.180.0`. Status autentikasi Codex CLI belum diperiksa.
- Pada akun server tidak ada SSH host alias di `/home/ubuntu/.ssh/config`. Codex Desktop perlu host alias di SSH config milik PC yang menjalankan aplikasi.
- `/home/ubuntu/.ssh` bermode 0700. `authorized_keys` bermode 0600 dan berisi satu entri public key.
- Effective sshd settings: `pubkeyauthentication yes`, `passwordauthentication yes`, `permitrootlogin yes`, `port 22`.
- Pada pemeriksaan awal, kecocokan key PC belum diketahui. Operator kemudian mengonfirmasi kecocokan fingerprint dan keberhasilan login dari PC. Fingerprint dan isi key tidak disimpan dalam laporan.

## Kesimpulan

Sisi server memiliki akun non-root, public key untuk akun `ubuntu`, dan Codex CLI pada login PATH. Operator mengonfirmasi fingerprint PC cocok dan tes SSH public-key dari PC menghasilkan `SSH_KEY_LOGIN_OK`. Akses SSH dari PC terverifikasi berdasarkan laporan operator; sesi Codex Desktop/HP dan status autentikasi Codex CLI VPS belum diuji. Pertahankan jalur pemulihan dan jangan mengubah kebijakan login sebelum rencana hardening disetujui.

## Perintah pemeriksaan utama

`id`; `getent passwd`; `systemctl show -p LoadState -p ActiveState -p SubState ssh.service`; `ss -lnt '( sport = :22 )'`; `sudo -n sshd -T` dengan output dibatasi ke field autentikasi; pemeriksaan metadata `.ssh`; `sudo -n ssh-keygen -lf` dengan output dibatasi ke fingerprint.

Metadata `.ssh` akun lain tidak dapat dibaca oleh akun audit karena permission. Tidak ada data secret atau personal key yang direkam. Tes koneksi dilakukan operator dari PC dan hasilnya dilaporkan ke sesi ini; audit tidak menjalankan tes aplikasi.
