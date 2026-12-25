# Instans reviewer lokal G2E

Operator mengizinkan instans uji lokal terisolasi, tanpa route publik atau perubahan Meta. Database `ai_newsroom_review` baru dibuat dan dimigrasi; tidak ada migrasi database utama. Instans FrankenPHP memakai loopback `127.0.0.1:18949`, APP_KEY dan storage sendiri, session cookie serta prefix Redis berbeda. Satu peran Reviewer hanya diberi `social.view` dan `social.connect`; data akun sosial reviewer kosong.

Launcher `tools/reviewer/reviewer.ps1` menyediakan setup/start/stop/status/verify/credentials. Rahasia disimpan sebagai DPAPI di `storage/reviewer/` yang diabaikan Git. Verifikasi lokal lulus: login 200, POST login dengan CSRF dan halaman terautentikasi, `.env` 404, hostname asing 421, database/storage/izin terpisah. Kesalahan 500 awal disebabkan FrankenPHP tanpa `mbstring`; launcher kini memakai php.ini FrankenPHP EnvKit melalui PHPRC. Cookie sesi saat ini untuk HTTP loopback; wajib berflag Secure sebelum route publik. Tidak ada route Cloudflare dan callback Meta reviewer belum didaftarkan. Panduan lengkap di [[G2E-Reviewer-Access]]. G2 terbuka, G3 tertahan.

Operator mendapat PSSecurityException saat menjalankan `.ps1` langsung. Execution policy efektif pada sesi pemeriksaan adalah RemoteSigned tanpa Zone.Identifier pada skrip. Perintah sekali jalan `powershell.exe -NoProfile -ExecutionPolicy Bypass -File .\reviewer.ps1 -Action start` dari `tools/reviewer` berhasil tanpa perubahan policy permanen. Listener kini aktif dan GET `/login` memberi 200.

Operator mengulang `start` lalu menerima galat port terpakai, sebab listener yang sama masih aktif. Skrip kini memverifikasi PID, nama executable, Caddyfile, alamat bind dan port. `start` dua kali menghasilkan `already ON`; `status` menghasilkan ON. Proses lain yang menempati port tetap ditolak. Tidak ada restart listener pada perbaikan ini.

Rekomendasi setelah instans lokal siap: lakukan QA akses reviewer melalui browser dan batas izin dengan data sintetis, lalu siapkan akses HTTPS terpisah hanya setelah operator memutuskan membukanya. Refresh Threads aktual tetap menunggu umur token minimum 24 jam; App Review belum diajukan dan G2 belum sign-off.

Operator mencoba kredensial aplikasi utama pada login reviewer dan mendapat gagal login. Ini sesuai isolasi database; `-Action verify` kembali lulus termasuk login HTTP dengan akun reviewer khusus. Operator perlu menjalankan `-Action credentials` di terminal privat untuk melihat sandi lokal, tanpa mengirimkannya melalui chat.

Operator kemudian mengizinkan pembukaan route HTTPS reviewer setelah pengamanan lulus. Mode Https baru pada `reviewer.ps1` menggunakan Caddyfile.https, cookie Secure, URL aset HTTPS dan redirect login HTTPS. Listener hanya bind loopback serta menolak host/skema salah (421); `.env` 404. Perintah verify lulus dan listener sekarang `Reviewer Https ON` di port 18949. Route Cloudflare belum terpasang, Meta belum diubah.

Operator mengonfirmasi tombol Add route Cloudflare. Route `review.guardianofnight.my.id` ke `http://127.0.0.1:18949` tersimpan pada tunnel ai-news, CNAME dibuat. Uji via HTTPS publik dari PC operator lulus: login 200, `.env` 404, cookie Secure, login reviewer dengan CSRF, `/social` 200, `/team` dan `/integrations` 403. Jaringan independen belum diuji; callback reviewer dan akun uji Meta belum disiapkan, sehingga App Review belum siap. Listener Https tetap aktif.

Edge juga menampilkan form login AI Newsroom pada domain reviewer, membuktikan frontend termuat. Instruksi login dan batas akses reviewer ditulis di docs/gates/G2E-Reviewer-Access.md tanpa sandi. Jangan memasukkan sandi ke chat atau repo; bagi hanya melalui kolom resmi App Review setelah callback dan QA jaringan independen lulus.
