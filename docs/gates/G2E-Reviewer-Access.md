# Akses uji reviewer Meta: instans lokal terisolasi

Status 23 Desember 2026: **route HTTPS reviewer aktif dan QA publik awal lulus**. Operator mengizinkan pembukaan route dan mengonfirmasi penyimpanannya di Cloudflare. Belum ada perubahan aplikasi Meta atau pengajuan App Review.
Listener dijalankan manual saat diperlukan. Pada pemeriksaan terakhir, listener aktif dalam mode Https di `127.0.0.1:18949`.

## Batas isolasi

- FrankenPHP melayani `127.0.0.1:18949`. Mode Local memakai `tools/reviewer/Caddyfile`; mode Https memakai `tools/reviewer/Caddyfile.https`. Mode Https menerima hanya hostname `review.guardianofnight.my.id` dengan header `X-Forwarded-Proto: https`, dan mengembalikan 421 untuk permintaan lain. Route Cloudflare `review.guardianofnight.my.id` menuju `http://127.0.0.1:18949` terpasang tanpa Path.
- Database PostgreSQL baru `ai_newsroom_review` dibuat dengan migrasi aplikasi. Database utama tidak dimigrasi atau diisi ulang.
- `APP_KEY`, direktori storage, session cookie, cache Laravel, prefix Redis dan callback OAuth terpisah dari instans utama. Nilai rahasia lokal dilindungi DPAPI Windows dalam `storage/reviewer/`, yang diabaikan Git.
- Ada satu pengguna `Reviewer` dengan izin `social.view` dan `social.connect`. Ia tidak memiliki izin manajemen tim, pemutusan akun, atau unggah media. Database uji tidak berisi akun sosial operator.
- OAuth eksternal belum bisa dipakai pada host reviewer sampai URI callback produk Meta dan akun uji disiapkan. Jangan sambungkan akun operator ke instans uji.
- Mode Https memakai cookie sesi Secure dan menghasilkan URL aset serta pengalihan login HTTPS. Mode Local hanya untuk uji HTTP loopback. Jangan membuka route publik ketika status menunjukkan `Reviewer Local ON`.

## Menjalankan secara lokal

Di PowerShell dalam root repo, pertama kali jalankan `& tools/reviewer/reviewer.ps1 -Action setup`. Setelah itu gunakan `-Action start -Mode Local` untuk login loopback atau `-Action start -Mode Https` untuk route tunnel, `-Action status`, `-Action verify`, dan `-Action stop`. Mode Https tidak melayani login HTTP loopback biasa; gunakan URL publik setelah route terpasang. `-Action credentials` menampilkan nama pengguna dan sandi acak hanya kepada operator di terminal privat. Jangan salin ke chat, commit, log, atau rekaman.
Kredensial `https://ai-newsroom.test/login` tidak berlaku pada instans reviewer karena databasenya terpisah. Gunakan email reviewer yang ditampilkan oleh `-Action credentials` dan sandi acak yang sama; jangan menjalankan ulang `setup` untuk mencoba mengganti sandi.

Jika PowerShell menolak `.ps1` dengan `PSSecurityException`, jalankan dari folder `tools/reviewer` dengan `powershell.exe -NoProfile -ExecutionPolicy Bypass -File .\reviewer.ps1 -Action start`. Ganti `start` dengan `status`, `verify` atau `stop` sesuai kebutuhan. Opsi `-ExecutionPolicy Bypass` berlaku hanya pada proses tersebut; tidak mengubah kebijakan pengguna atau mesin. Jangan mengubah execution policy global untuk menjalankan reviewer.

Instans ini tidak otomatis dimulai oleh `newsroom start`, sehingga tidak sengaja terbuka ketika development utama dimulai. Proses hanya berjalan jika operator memulai `reviewer.ps1 -Action start`; akhiri dengan `-Action stop`.
Menjalankan `start` lagi saat listener reviewer yang sama sudah aktif hanya menampilkan `already ON`. Jika port 18949 dipakai proses lain, skrip tetap menolak startup. `status` memeriksa identitas proses, bukan hanya keterisian port.

## Bukti uji lokal

- `-Action verify`: database dan storage reviewer terpisah; akun sosial kosong; satu akun reviewer aktif; sandi cocok; izin terbatas. Saat listener hidup, perintah itu juga menguji POST login dengan CSRF dan halaman terautentikasi tanpa menampilkan sandi.
- `GET /login`: 200; `GET /.env`: 404; hostname asing: 421; hostname reviewer ke listener lokal: 200.
- PHP CLI EnvKit 8.5.13 menjalankan migrasi, sedangkan FrankenPHP 8.5.11 melayani HTTP. Launcher reviewer memakai `php.ini` FrankenPHP EnvKit melalui `PHPRC`, sama dengan listener callback proyek.
- Cloudflare menampilkan route `review.guardianofnight.my.id` ke port 18949 dan menyatakan CNAME dibuat. Melalui domain publik, `/` mengalihkan ke login HTTPS, `/login` memberi 200, dan `/.env` memberi 404.
- `-Action verify-public` lulus: cookie sesi Secure, login CSRF melalui HTTPS, `/social` memberi 200, sedangkan `/team` dan `/integrations` memberi 403. Pengujian ini berasal dari PC operator melalui Cloudflare; jaringan independen belum diuji.
- Edge menampilkan form login AI Newsroom pada `https://review.guardianofnight.my.id/login` dengan kolom email dan kata sandi; ini memeriksa tampilan JavaScript selain respons HTTP.

## Instruksi akses untuk reviewer

URL aplikasi uji adalah `https://review.guardianofnight.my.id/login`. Nama pengguna adalah `reviewer@ai-newsroom.test`. Sandi acak diperoleh operator melalui `-Action credentials` dan hanya boleh dimasukkan ke kolom kredensial resmi App Review setelah seluruh prasyarat di bawah lulus. Akun ini mempunyai akses terbatas ke Akun Sosial dan tidak dapat membuka Tim atau Integration Center. Belum ada akun sosial contoh di instans ini, sehingga alur OAuth belum dapat didemonstrasikan kepada reviewer.

## Sebelum akses reviewer eksternal

1. Uji login HTTPS dan batas akses dari jaringan independen. Pertimbangkan ketersediaan PC dan tunnel sepanjang jendela review; instans lokal ini berhenti jika laptop mati.
2. Daftarkan URI callback reviewer yang tepat di produk Meta yang diperlukan, lalu uji alur OAuth dengan akun uji terpisah. Jangan gunakan token atau akun sosial operator.
3. Verifikasi izin dan status App Review aktual di dashboard Meta, siapkan video alur, URL kepatuhan, dan instruksi reviewer.
4. Uji login dan batas izin dari jaringan lain, lalu putuskan kapan kredensial reviewer boleh dibagikan melalui kolom resmi App Review. Rotasi kredensial setelah review selesai.

G2 tetap terbuka sampai refresh token aktual serta bukti App Review yang relevan selesai. G3 belum dibuka.
