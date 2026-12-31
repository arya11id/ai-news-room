# Pemeriksaan akses SSH VPS

25 Desember 2026. Tujuan: memeriksa kesiapan akses dari Codex Desktop/HP tanpa mengubah server dan tanpa menampilkan isi kunci.

## Hasil

- Host menjalankan `sshd` dan service SSH berstatus aktif; listener port 22 menerima koneksi pada semua alamat IPv4/IPv6.
- Akun `ubuntu` tersedia sebagai akun non-root dengan shell Bash. `/home/ubuntu/.ssh` bermode 0700 dan `authorized_keys` bermode 0600, berisi satu entri kunci publik.
- Codex CLI tersedia dalam login PATH sebagai `/usr/local/bin/codex`, versi `0.180.0`. Status login CLI belum diperiksa. Tidak ada SSH host alias di akun server; alias Codex Desktop harus berada di SSH config PC.
- Server mengizinkan autentikasi public key, tetapi password authentication dan root login juga masih diizinkan.
- Sesi pemeriksaan berjalan di host, bukan PC operator. Setelah itu operator mengonfirmasi fingerprint PC cocok dengan key server dan tes SSH public-key dari PC menghasilkan `SSH_KEY_LOGIN_OK`. Akses SSH dari PC terverifikasi berdasarkan konfirmasi operator; sesi Codex Desktop/HP belum diuji. Fingerprint dan isi kunci tidak dicatat.
- Pemeriksaan metadata `.ssh` akun lain terhenti karena izin baca. Pemeriksaan ini tidak mengubah konfigurasi atau akses.

## Verifikasi dan batas bukti

Pemeriksaan read-only memakai `id`, `getent passwd`, `systemctl show`, `ss`, `sshd -T` (hanya field kebijakan terpilih), metadata file, dan fingerprint lokal yang tidak disimpan. Pemeriksaan host membuktikan kesiapan sisi server; operator kemudian memberi bukti hasil login PC secara terpisah.

Operator menjalankan tes koneksi dari PC dan melaporkan hasil sukses. Tidak ada tes dari HP atau sesi Codex Desktop. Tidak ada perubahan firewall, akun, authorized key, password, atau konfigurasi `sshd`. Tidak ada pengujian aplikasi.

## Langkah berikutnya

Langkah berikutnya adalah menambahkan host alias ke SSH config PC, mengaktifkannya di Settings > Connections pada Codex Desktop, lalu memilih workspace VPS. Verifikasi autentikasi Codex CLI di VPS bila aplikasi meminta. Jangan menonaktifkan password atau root login sebelum ada rencana hardening, jalur pemulihan, dan persetujuan operator.
