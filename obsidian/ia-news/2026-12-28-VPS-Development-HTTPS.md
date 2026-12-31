# Development privat, HTTPS dan firewall VPS

28 Desember 2026. Lanjutan [[2026-12-26-VPS-Aplikasi-Privat]] dan [[2026-12-28-APP_KEY-Verifikasi]].

## Tujuan dan keputusan

Operator meminta development mandiri, rekonsiliasi skema, HTTPS dan firewall. Operator memilih HTTPS privat dahulu, dilanjutkan Cloudflare Access untuk app.guardianofnight.my.id. Persetujuan mencakup UFW dengan SSH 22 dua keluarga IP, pembatasan CONNECT database utama dan listener callback khusus di loopback. Peralihan publik oauth-dev tetap terpisah.

## Perubahan dan hasil

- Linger ubuntu aktif. Web FrankenPHP, worker Redis, scheduler dan callback berjalan sebagai unit pengguna. Tidak ada Horizon. UFW aktif saat boot dan hanya mengizinkan SSH sebagai aturan pengguna masuk. Koneksi keluar dan jalur WireGuard tetap berfungsi saat pemeriksaan.
- HTTPS privat melalui SSH pada https://127.0.0.1:18443/login menggantikan HTTP 18080. Verifikasi TLS dan login GET lulus, pengalihan login aman, aset 4/4 merespons 200 dan akses path privat ditolak. Sesi Secure dan HttpOnly. Sertifikat server berakhir 26 Juni 2027 UTC.
- Database, Redis, worker, scheduler, disk dan backup pada dashboard privat berstatus ok. Login dengan pengguna nyata dan pemulihan cadangan tidak diulang. Semua provider nyata dan auto-publish tetap OFF.
- Seluruh 17 tabel G1–G2 tersedia. Bersama enam tabel tambahan dan pelacakan migrasi jumlahnya 24. Empat katalog sesuai pada 176 kolom, 55 indeks, 168 constraint, 21 definisi sequence dan tujuh migrasi. Selisih 39 tabel berasal dari G3–G6. Tidak ada migrasi, impor atau seeder. Role development sebelumnya mewarisi CONNECT melalui PUBLIC. Setelah transaksi disetujui, kedua role hanya boleh membuka database masing-masing dari empat DB proyek.
- Origin app pada loopback 18081 menolak permintaan tanpa Access. Origin callback pada loopback 18083 lulus 16 pemeriksaan termasuk empat penolakan kosong. Domain callback publik masih memberi 502. Cloudflared terverifikasi dan disiapkan dalam keadaan nonaktif. DNS app dan proteksi Access belum terverifikasi.
- Kendala sandbox diatasi melalui eksekusi host. Simulasi enable UFW sempat mengubah penanda boot dan perintah penambahan aturan melaporkan kesalahan muat. Peninjauan otomatis semula menolak perubahan. Sesudah persetujuan eksplisit, aturan SSH IPv4 dan IPv6 dipastikan tersimpan, lolos validasi dan diperiksa lagi setelah UFW aktif.

## Batas dan langkah berikutnya

Buka panduan `docs/deployment/VPS_DEVELOPMENT.md`, bukti `docs/gates/VPS-DEVELOPMENT.md` dan berkas `tools/vps/`. Audit VPS-01, rencana migrasi dan ingress diberi koreksi. Belum menguji PC, HP, login dari luar, atau reboot. Operator perlu menghubungkan tunnel khusus melalui prompt SSH privat, lalu memastikan aplikasi dibatasi Access dari jaringan kedua. Jangan menyebarkan data autentikasi ke percakapan atau dokumentasi.

Database privat tetap terpisah. APP_KEY utama tidak dipakai untuk salinan ini. Kesamaan kunci dengan Windows, unggahan asal, rotasi kredensial database dan cutover produksi masih tertunda. Tidak ada perubahan DNS, callback provider, publikasi, atau pekerjaan G3. G2 belum sign-off.

## Panduan Cloudflare dari Windows ke VPS

28 Desember 2026 pukul 14.34 waktu VPS. Operator meminta panduan mengakses app dari PC dan HP secara mandiri. Panduan `docs/deployment/VPS_DEVELOPMENT.md` dan `docs/gates/VPS-DEVELOPMENT.md` diperbarui setelah meninjau dokumentasi resmi Cloudflare dan status lokal. Kendala loopback sandbox diatasi melalui pemeriksaan host dengan izin baca.

Web aktif, loopback 18081 tersedia, unit tunnel nonaktif, berkas autentikasi konektor belum ada, dan app tidak terdeteksi oleh resolver VPS. Skrip, unit dan konfigurasi origin di host cocok dengan checkout. Dasbor operator belum dapat diperiksa. Tidak mengubah server, DNS, Access, firewall atau tunnel lama. Belum ada uji PC dan HP.

Langkah awal adalah memeriksa penggunaan app di tunnel Windows, DNS dan Access. Pertahankan route lama lain. Lindungi seluruh app dengan Access, sambungkan tunnel VPS khusus dari terminal privat, aktifkan Protect with Access untuk origin 18081 dan verifikasi dari HP saat laptop mati.

## Penolakan format saat menghubungkan tunnel

Pukul 14.50 waktu VPS, operator melaporkan penolakan format di skrip konektor. Skrip cocok dengan repositori. Berkas konektor belum ada dan unit masih inactive serta disabled. Validasi terjadi sebelum penyimpanan dan koneksi. Isi input tidak diperiksa sehingga penyebab spesifik belum diketahui. Pemeriksaan ini belum membuktikan status Access ataupun konektivitas ke Cloudflare.

Hanya panduan, gate dan catatan diperbarui. Operator perlu menjalankan ulang skrip di SSH, menunggu prompt tersembunyi, lalu memakai tombol salin pada kartu Tunnel token untuk tunnel khusus VPS. Periksa status Healthy sebelum melanjutkan ke route.

## Pemulihan konektor Cloudflare

Pukul 15.01 waktu VPS. Operator melaporkan kegagalan perintah sudo dan mengonfirmasi kredensial pernah dimasukkan ke baris perintah. Program privat tersedia dengan jalur lengkap di unit pengguna. Pemeriksaan lokal mendeteksi format berkas salah. Layanan keluar dengan status 255 dan mencoba ulang 26 kali. Sesuai persetujuan, hanya unit tunnel dihentikan. Unit masih enabled untuk boot. Web, worker, scheduler dan callback tetap aktif.

`tools/vps/connect-tunnel.py` dan salinan privat mode 0700 sekarang memeriksa struktur sebelum menyimpan dan meminta ulang input yang salah. Berkas lama tetap utuh sampai operator mengisi pengganti yang lolos pemeriksaan. Panduan dan gate diperbarui. Sandbox gagal menyiapkan loopback. Pengujian terisolasi pada host menolak 19 contoh salah dan menguji penyimpanan, pembatalan dan perlindungan berkas. Terminal simulasi pertama berhenti sebelum keluaran terakhir terkirim. Setelah penyesuaian buffer simulasi, pengujian input tersembunyi dan percobaan ulang lulus. Tidak memakai layanan nyata untuk simulasi.

Rotasi pada tunnel asal belum terkonfirmasi. Operator perlu memakai kredensial baru khusus VPS dari dasbor, mengisi lewat SSH, lalu memeriksa Healthy. Belum menguji koneksi publik, Access, PC atau HP. Tidak mengubah kredensial, DNS, firewall atau tunnel Windows.

## Konektor aktif sebelum route app

Pukul 15.04–15.06 waktu VPS. Operator melaporkan tersambung. Unit tunnel berjalan, empat koneksi siap menurut endpoint lokal dan hitungan restart tidak bertambah. Origin mempertahankan 403 tanpa Access. Belum ada aturan hostname pada konektor. DNS publik app menghasilkan NXDOMAIN, domain induk memakai nameserver Cloudflare. Perintah pembanding identitas konektor sudah diperiksa dengan keluaran tersaring.

Operator belum yakin tentang pemisahan tunnel Windows, rotasi kredensial yang pernah masuk shell atau kebijakan Access. Cocokkan Connector ID secara privat dengan daftar di dasbor, pastikan rotasi pada tunnel asal dan batasi Access sebelum membuat route. HTTPS publik, PC dan HP belum diuji. Hanya panduan, gate dan catatan diperbarui.

## Identitas replika VPS

Pukul 15.09 waktu VPS. Tabel Replicas di bawah Metrics memuat satu replika aktif pada newsroom-dev-vps. Replica ID cocok dengan Connector ID lokal. Pemeriksaan kesiapan menghasilkan HTTP 200 dan empat koneksi siap. Dasbor memperlihatkan nol route. Panduan dan gate disesuaikan tanpa menyimpan identitas atau mengubah layanan. Lanjutkan ke Applications untuk memeriksa pembatasan Access. Rotasi kredensial yang terpapar tetap perlu dikonfirmasi sebelum penambahan route.

## Formulir Access

Pukul 15.14 waktu VPS. Gambar operator menunjukkan domain induk terpilih dan subdomain masih kosong. Petunjuk formulir disesuaikan dengan gambar serta dokumentasi Cloudflare. Isi app, kosongkan Path, biarkan akses terminal browser mati, lalu batasi login ke email operator. Belum ada bukti penyimpanan atau uji login. Pastikan rotasi kredensial sebelum membuat route. Hanya panduan, gate dan catatan diperbarui.

## Pemindahan semua alamat Windows

Pukul 15.17–15.19 waktu VPS. Operator mengonfirmasi hanya newsroom, review dan oauth-dev pada tunnel Windows. Tujuannya agar ketiganya dapat beroperasi tanpa laptop. Rencana di `docs/deployment/VPS_INGRESS_PLAN.md` mempertahankan identitas tunnel lama dan memindahkan proses konektor secara terjadwal. Panduan development dan gate diperbarui. Tunnel app tetap terpisah. Periksa tujuan DNS dan aturan lama pada dasbor sebelum eksekusi.

Ketiga alamat lama terdeteksi di DNS. HTTPS /privacy di newsroom, /login di review dan empat callback kosong menghasilkan 502. Empat callback lokal di port 18083 memberi 400. Port Windows 18081 dipakai app di VPS. Belum ada listener VPS pada 18947 dan 18949. Siapkan situs informasi sesuai keputusan publikasi dan lingkungan reviewer terisolasi. Periksa rotasi kredensial, persetujuan peralihan dan kesiapan pemulihan. Tidak mengubah DNS, layanan, data, kredensial atau tunnel. Tidak ada uji login nyata.

## Tunnel lama sudah terhapus

Pukul 15.36–15.37 waktu VPS setelah operator menyatakan tunnel Windows sudah dihapus. Konektor `newsroom-dev-vps` tetap aktif dan empat koneksi lokal siap. Tiga hostname lama masih mempunyai jawaban DNS, tetapi HTTPS newsroom /privacy, review /login dan oauth-dev / memberi 530. App tetap NXDOMAIN. Akun Cloudflare tidak dapat diperiksa, sehingga penghapusan tunnel belum dibuktikan dari dasbor dan target DNS tidak diketahui. Panduan pemulihan diperbarui. Periksa apakah ai-news masih ada dan apakah tiap CNAME mengarah ke tunnel yang hidup sebelum membuat atau menghapus apa pun. Tidak mengubah layanan, DNS atau secret.

## Penghapusan dikonfirmasi

Pukul 15.39 waktu VPS, operator mengonfirmasi tunnel `ai-news` tidak lagi ada. DNS masih menjawab untuk ketiga alamat lama dan HTTPS memberi 530. Domain induk dan hostname `app` tidak berubah dalam percobaan ini. Panduan ingress diperbarui untuk tunnel pengganti khusus tiga layanan, dengan pemeriksaan CNAME sebelum perubahan route. Tujuan CNAME dan layanan origin VPS belum diverifikasi. Tidak ada perubahan DNS atau server.


## Tunnel lama dikonfirmasi terhapus

Pukul 15.39 waktu VPS, operator memastikan tunnel Windows `ai-news` tidak ada. Tunnel `newsroom-dev-vps` tetap active dengan empat koneksi siap. DNS untuk newsroom, review, dan oauth-dev masih menjawab. HTTPS tiga alamat memberi 530. CNAME record di dashboard belum diperiksa sehingga targetnya belum diketahui. Tidak ada perubahan DNS, tunnel, secret, atau server.

Panduan sekarang menganjurkan pemeriksaan CNAME serta target service setiap route. Tunnel development tetap terpisah. Callback VPS tersedia pada 18083; layanan newsroom dan review di port 18947 dan 18949 belum ada. Origin route, Access dan DNS di zona tidak dapat dipastikan dari screenshot. Tidak mengubah Cloudflare atau server.

## Tiga route pada tunnel VPS

Pukul 15.47 waktu VPS. Screenshot operator menunjukkan `newsroom-dev-vps` sehat dengan satu replika dan tiga published routes untuk newsroom, review, dan callback OAuth. Pemeriksaan HTTPS publik ketiga hostname memberi 530. DNS publik memberi jawaban proxied namun tidak mengungkap CNAME target. Callback tersedia di loopback 18083. Listener newsroom dan reviewer belum ada pada port 18947 dan 18949. Update panduan dan gate mencatat bahwa route tidak membuktikan origin siap. Belum ada perubahan infrastruktur.
