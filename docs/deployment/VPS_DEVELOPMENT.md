# Akses development AI Newsroom

28 Desember 2026 · [Bukti dan batas pengujian](../gates/VPS-DEVELOPMENT.md)

Aplikasi memakai salinan `newsroom_private`, storage, kunci, dan prefiks Redis sendiri. Perubahan di sini tidak tersinkron ke database utama. Gunakan akun aplikasi development. Provider sosial dan auto-publish nonaktif. Publikasi memerlukan review manusia.

## PC Windows melalui SSH privat

Akses lama di 18080 diganti dengan **https://127.0.0.1:18443/login**. Gunakan PowerShell di direktori kerja pribadi. Ganti target dengan akun dan IP VPS atau alias SSH dari PC yang fingerprint host-nya sudah diverifikasi.

```powershell
$newsroomVps = 'ubuntu@IP_VPS'
scp.exe -o StrictHostKeyChecking=yes "${newsroomVps}:/home/ubuntu/project/ai-news-room/tools/vps/Open-NewsroomDev.ps1" .\Open-NewsroomDev.ps1
.\Open-NewsroomDev.ps1 -SshTarget $newsroomVps -InstallCertificate
```

Parameter `-InstallCertificate` menambahkan CA development ke Trusted Root **akun Windows saat ini**. Skrip menyalin sertifikat publik melalui SSH dan memeriksa SHA-256 sebelum impor. SHA-256 yang diharapkan untuk `newsroom-dev-ca.cer` adalah `7CD5249CA4ED8B64BBBAB84F650A0CC6F6C13AAA85067BE90077A869E8795F8D`. Hentikan bila berbeda. Periksa script sebelum mengizinkan penambahan CA. Jika kebijakan PC membatasi skrip, jalankan langkah berikut satu per satu di PowerShell.

```powershell
$newsroomVps = 'ubuntu@IP_VPS'
scp.exe -o StrictHostKeyChecking=yes "${newsroomVps}:.local/share/ai-newsroom/tls/newsroom-dev-ca.cer" .\newsroom-dev-ca.cer
if ($LASTEXITCODE -ne 0) { throw 'Pengambilan sertifikat gagal' }
if ((Get-FileHash .\newsroom-dev-ca.cer -Algorithm SHA256).Hash -ne '7CD5249CA4ED8B64BBBAB84F650A0CC6F6C13AAA85067BE90077A869E8795F8D') { throw 'SHA-256 berbeda' }
Import-Certificate -FilePath .\newsroom-dev-ca.cer -CertStoreLocation Cert:\CurrentUser\Root
ssh.exe -NT -o StrictHostKeyChecking=yes -o ExitOnForwardFailure=yes -L 127.0.0.1:18443:127.0.0.1:18443 $newsroomVps
```

Biarkan terminal terbuka selama memakai aplikasi. Tutup tunnel dengan Ctrl+C. Untuk sesi berikutnya jalankan hanya perintah SSH atau skrip tanpa `-InstallCertificate`. Apabila browser menolak sertifikat, periksa trust, waktu PC, dan kecocokan hostname. Jangan melewati peringatan TLS.

CA ini dibatasi untuk loopback IPv4 dan localhost. Kunci penandatangan CA hanya digunakan di memori saat penerbitan. Kunci server ada pada host di direktori privat di luar repository. Sertifikat server berakhir 26 Juni 2027 UTC. Sebelum itu terbitkan ulang pasangan sertifikat development, perbarui fingerprint di skrip dan panduan, serta hapus CA lama dari akun Windows melalui `certmgr.msc` setelah mencocokkan thumbprint. Tidak perlu menyentuh APP_KEY.

## PC dan HP melalui Cloudflare Access

Tujuannya membuka https://app.guardianofnight.my.id/login dari browser tanpa meneruskan port SSH. Cloudflare Access memeriksa identitas pengguna, kemudian Laravel meminta login aplikasi. Setelah tunnel VPS aktif, laptop boleh mati untuk akses ke hostname ini. Layanan lama di laptop tetap bergantung pada laptop.

Untuk pemindahan semua alamat lama, ikuti [rencana pemindahan tiga layanan Windows](VPS_INGRESS_PLAN.md#pemindahan-tiga-layanan-windows-ke-vps) dan diagnosis [jika tunnel terhapus](VPS_INGRESS_PLAN.md#pemulihan-setelah-tunnel-lama-dihapus). Ketiga route lama kini memakai tunnel VPS yang sama.

### 1. Periksa pemakaian hostname lama

Masuk ke [dasbor Cloudflare](https://dash.cloudflare.com/) dengan akun yang mengelola zona `guardianofnight.my.id`.

- Di **Networking → Tunnels**, buka tunnel Windows dan lihat **Routes**. Pada tampilan lama, cari **Zero Trust → Networks → Connectors → Cloudflare Tunnels → Published application routes**.
- Periksa **DNS → Records** di zona dan **Zero Trust → Access controls → Applications**. Cari `app.guardianofnight.my.id` serta aturan wildcard yang bisa mencakupnya.
- Jika ada record A, AAAA, CNAME atau route lama persis untuk app, berhenti sebelum membuat route kedua. Catat tujuan lama secara privat dan rencanakan peralihan hanya untuk app. Jika ada aplikasi Access untuk app, periksa dan gunakan aplikasi tersebut. Periksa juga kebijakan khusus path seperti /login. Jangan menghapus tunnel Windows atau mengubah oauth-dev, review, dan newsroom.
- Buat tunnel khusus VPS. Memasang token Windows pada VPS akan membuat [replika tunnel yang sama](https://developers.cloudflare.com/tunnel/configuration/) sehingga lalu lintas masih dapat tiba di laptop.

### 2. Lindungi seluruh hostname dengan Access

1. Gunakan penyedia identitas yang sudah berfungsi atau aktifkan [One-time PIN](https://developers.cloudflare.com/cloudflare-one/integrations/identity-providers/one-time-pin/) melalui **Zero Trust → Integrations → Identity providers → Add new identity provider**. Jika One-time PIN sudah ada, gunakan yang ada.
2. Buka **Zero Trust → Access controls → Applications → Create new application → Self-hosted and private → Add public hostname**. Pada tampilan lama pilih **Add an application → Self-hosted**.
3. Di **Application details → Destinations → Public hostnames**, gunakan baris yang sudah terbuka. Isi Subdomain dengan `app`, pilih Domain `guardianofnight.my.id` dan kosongkan Path agar seluruh hostname tercakup. Biarkan akses RDP, SSH dan VNC melalui browser mati. Bila diminta nama dan durasi sesi, gunakan `AI Newsroom Dev` dan pilihan yang disarankan 8 jam.
4. Di **Access policies**, tambahkan kebijakan **Allow → Include → Emails** dengan alamat email operator secara lengkap. Untuk login kode email, pilih **One-time PIN** pada metode autentikasi. Jangan aktifkan Everyone, Bypass atau pengecualian path publik. Simpan kebijakan dan aplikasi. Periksa kembali hostname dan kebijakan yang terpasang.
5. Pastikan akses HTTP dialihkan ke HTTPS. Jika belum ada pengalihan yang mencakup app, gunakan [Redirect Rule](https://developers.cloudflare.com/rules/url-forwarding/single-redirects/create-dashboard/) khusus hostname ini di zona → Rules → Overview → Create rule → Redirect Rule. Pilih Wildcard pattern, Request URL `http://app.guardianofnight.my.id/*`, Target URL `https://app.guardianofnight.my.id/${1}`, status 301 dan Preserve query string. Hindari perubahan global pada domain lain.

### 3. Hubungkan VPS ke tunnel baru

Di **Networking → Tunnels → Create Tunnel**, pilih Cloudflared bila diminta. Namai `newsroom-dev-vps`. Bila tunnel khusus ini telah dibuat, gunakan kembali setelah memastikan tidak terhubung ke laptop. Cloudflared Linux sudah terpasang secara privat di VPS. Unit pengguna menjalankan berkas berversi lewat jalur lengkap. Pesan `sudo: cloudflared: command not found` muncul jika program privat tidak ada di PATH sudo. Jangan memasang layanan sistem kedua.

**Jika kredensial ikut ditempel di prompt shell**, anggap sudah terekspos meskipun perintah gagal. Identifikasi tunnel asal di dasbor tanpa menampilkan riwayat terminal. Untuk tunnel khusus VPS tanpa pemakai lain, ikuti [rotasi kredensial terpapar](https://developers.cloudflare.com/tunnel/reference/tunnel-tokens/). Buka **Overview → Tunnel token → Rotate token**, pilih **Also disconnect existing replicas** dan konfirmasi. Semua konektor tunnel itu akan terputus. Jika yang terdampak adalah tunnel Windows atau tunnel bersama, koordinasikan rotasi dan pemulihan konektor yang terdampak segera. Rotasi tunnel berbeda tidak mencabut akses lama. Hindari membagikan riwayat, tangkapan layar dan isi clipboard.

Di PowerShell PC, ganti alamat tujuan sesuai SSH yang biasa dipakai.

```powershell
ssh.exe ubuntu@IP_VPS
```

Sesudah masuk ke Ubuntu, jalankan perintah berikut tanpa sudo.

```bash
python3 ~/.local/share/ai-newsroom/connect-tunnel.py
```

Tunggu **Tempel token tunnel VPS, lalu tekan Enter**. Di tunnel VPS buka **Overview → Tunnel token → Copy**. Tempel [token tunnel baru](https://developers.cloudflare.com/tunnel/reference/tunnel-tokens/) dengan Ctrl+Shift+V di Windows Terminal dan tekan Enter sekali. Layar tetap kosong selama pengisian. Jangan tempel pada prompt shell `$` atau di chat. Untuk tampilan lama yang hanya menyediakan satu baris pemasangan Cloudflared, skrip mengenali awalan instalasi Linux dan Windows di prompt tersembunyi dan hanya membaca bagian kredensial. Jangan jalankan baris itu di terminal dan jangan tempel beberapa baris.

Input kosong atau format salah akan diminta ulang. Hindari ID tunnel dan PIN email. Tekan Ctrl+C untuk batal sebelum menyimpan. Skrip memeriksa struktur Base64 dan bidang JSON secara lokal. Validasi ini belum membuktikan keaslian, status atau identitas tunnel. Berkas yang formatnya sesuai tetap dilindungi dari penimpaan. Berkas lama yang formatnya salah hanya diganti secara atomik setelah operator memasukkan data yang lolos pemeriksaan. Berkas privat disimpan dengan izin 0600 di luar repositori, lalu skrip mengaktifkan unit pengguna.

Tunggu pesan **Konektor tersambung** dan status **Healthy** di dasbor. Bila file sudah ada atau koneksi belum siap, gunakan `systemctl --user is-active newsroom-tunnel.service` dan periksa status konektor di dasbor. Jangan membuat token kedua secara otomatis.

#### Cocokkan konektor VPS sebelum membuat route

Di **Networking → Tunnels → newsroom-dev-vps → Overview**, lihat tabel **Replicas** tepat di bawah **Metrics**. Kolom paling kiri **Replica ID** memuat [Connector ID](https://developers.cloudflare.com/tunnel/observability/). Beberapa tampilan menyebut tabel ini **Connectors**. Jalankan perintah ini sendiri di SSH untuk melihat Connector ID yang sedang aktif. Jangan kirim hasilnya ke chat.

```bash
curl -q -fsS --noproxy '*' http://127.0.0.1:20281/ready | python3 -c 'import json,sys; print(json.load(sys.stdin)["connectorId"])'
```

Cocokkan dengan **Replica ID** di tabel. Panel **Tunnel details** memuat Tunnel ID yang mengidentifikasi tunnel secara keseluruhan. Satu konektor bisa membuka beberapa koneksi. Jika ID hanya muncul di tunnel Windows atau ada konektor lain yang belum dikenali, tunda route. Konfirmasikan rotasi kredensial yang sempat masuk shell pada tunnel asal. Status Healthy saja tidak membuktikan rotasi. Jika berkas di VPS sudah sah secara struktur, skrip tidak menimpanya. Rencanakan penggantian secara terpisah dengan operator sebelum melanjutkan.

### 4. Publikasikan hanya aplikasi yang diproteksi

Di tunnel **newsroom-dev-vps** buka **Routes → Add route → Published application**. Gunakan [petunjuk pembuatan route](https://developers.cloudflare.com/tunnel/get-started/) sesuai tampilan akun.

| Kolom | Pilihan |
|---|---|
| Subdomain / Domain | `app` / `guardianofnight.my.id` |
| Path | Kosong |
| Type / URL | HTTP / `127.0.0.1:18081` atau `http://127.0.0.1:18081` bila satu kolom |
| HTTP Host Header | Kosong agar Host asli dipertahankan |
| Additional application settings → Access | **Protect with Access** aktif, pilih **AI Newsroom Dev** |

Jika diminta, pilih tim Zero Trust yang sama dan [Application Audience (AUD) Tag](https://developers.cloudflare.com/cloudflare-one/access-controls/applications/http-apps/authorization-cookie/validating-json/) milik aplikasi ini di Additional settings. Verifikasi tanda tangan dilakukan oleh cloudflared. Pemeriksaan format header di Caddy saja tidak mencukupi. Jika opsi validasi belum ditemukan, tunda penyimpanan route. Pada zona DNS penuh di Cloudflare, penyimpanan route membuat record DNS otomatis. Jangan menambahkan A record ke IP VPS atau membuka port masuk tambahan.

### 5. Periksa dari dua perangkat

1. Buka tab privat baru di PC tanpa sesi Access, lalu buka https://app.guardianofnight.my.id/login. Harus ada autentikasi Access dahulu. Dengan One-time PIN, masukkan email operator dan PIN yang diterima melalui email, kemudian login Laravel. Pastikan alamat tetap di hostname app.
2. Tutup sesi SSH, matikan laptop Windows dan ulangi dengan HP memakai data seluler. Bila HP berhasil setelah laptop mati dan hanya konektor VPS terhubung ke tunnel baru, akses app sudah mandiri. WARP dan sertifikat lokal 18443 tidak diperlukan untuk jalur ini.
3. Jika halaman Laravel bisa dibuka tanpa autentikasi Access dari perangkat tanpa sesi, segera nonaktifkan route **app** dan periksa kebijakan. Jika Cloudflare menunjukkan 502, periksa layanan web privat serta protokol dan port origin. Untuk 403 periksa kebijakan email, Host, HTTPS, dan Protect with Access. Untuk menutup akses, nonaktifkan route app dahulu dan pertahankan kebijakan Access. Hentikan konektor jika tidak dipakai untuk route lain.

[Dokumentasi Cloudflare Access](https://developers.cloudflare.com/cloudflare-one/access-controls/applications/http-apps/self-hosted-public-app/) menjelaskan urutan proteksi dan validasi. [Opsi token-file](https://developers.cloudflare.com/cloudflare-one/networks/connectors/cloudflare-tunnel/configure-tunnels/cloudflared-parameters/run-parameters/#token-file) dan [parameter origin](https://developers.cloudflare.com/tunnel/reference/origin-parameters/) digunakan pada konektor ini.

## Pemisahan origin

| Alamat di VPS | Penggunaan | Batas |
|---|---|---|
| `127.0.0.1:18443` | HTTPS melalui SSH | Host 127.0.0.1. Hanya port ini yang diteruskan dari PC |
| `127.0.0.1:18081` | Origin HTTP setelah TLS dan Access di Cloudflare | Hanya hostname app dan skema https. Tidak untuk browser langsung |
| `127.0.0.1:18083` | Listener callback khusus | Host oauth-dev, HTTPS dari proxy, hanya GET dan empat path persis |
| Socket Unix `php.sock` | Backend FrankenPHP untuk UI | Mode 0600 di dalam direktori privat |
| `127.0.0.1:20281` | Kesiapan cloudflared saat aktif | Lokal saja |

**Route callback sudah diterima VPS.** Akses publik masih terkendala 1033 pada 29 Desember. Pertahankan redirect URI provider. Listener 18083 menerima hanya `/oauth/{instagram,threads,facebook,tiktok}/callback`. Saat ini provider pada salinan privat nonaktif. TikTok ditolak di listener. Tiga jalur Meta diteruskan ke Laravel. Perubahan nyata memerlukan konfigurasi provider development yang sah, URL kembali ke UI yang sesuai, privasi log seluruh jalur, dan pemeriksaan eksternal. Jangan memakai port 18081 untuk oauth-dev atau menerapkan login Access UI pada callback provider.

## Operasi dan pemulihan

Rilis aktif di `~/.local/share/ai-newsroom/release` terpisah dari checkout. Perubahan di checkout tidak otomatis diterapkan. Unit pengguna menggunakan `newsroom-private.target`. Linger aktif untuk ubuntu. Gunakan perintah berikut di VPS untuk membaca status tanpa mengeluarkan log atau kredensial.

```bash
systemctl --user is-active newsroom-private-{web,worker,scheduler,callback}.service
systemctl --user show newsroom-tunnel.service -p ActiveState -p UnitFileState
loginctl show-user ubuntu -p Linger
sudo ufw status verbose
```

- Jika akses publik bermasalah, cabut route baru. Hentikan unit `newsroom-tunnel.service` bila aman. Jalur SSH tetap terpisah. Jika listener callback perlu dipisahkan, hentikan dan nonaktifkan hanya `newsroom-private-callback.service`.
- Bila TLS privat bermasalah, hentikan listener terkait dan perbaiki sertifikat atau konfigurasi. Simpan cadangan Caddyfile lama `~/.local/share/ai-newsroom/Caddyfile.before-dev-https` sebagai referensi. Konfigurasi lama melayani HTTP sehingga tidak boleh dijadikan origin publik. Validasi Caddyfile dari direktori rilis sebelum memuat ulang web privat. Pertahankan sesi Secure.
- Bila akses SSH bermasalah, gunakan sesi kedua yang masih terbuka atau konsol penyedia. Periksa port SSH aktual dan izin 22/tcp untuk kedua keluarga IP. Pertahankan firewall aktif. Perbaiki aturan spesifik saja. Jangan mengubah jalur WireGuard, membuka port data, atau mengosongkan ruleset.
- Bila akses DB untuk integrasi sah terputus, periksa role secara individual dan berikan CONNECT hanya setelah disetujui. Tidak ada perubahan data yang perlu dipulihkan akibat pembatasan ini. Pertahankan kunci dan database tiap lingkungan secara terpisah.
