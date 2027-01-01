# Pipeline G4 dan review manusia

## 2026-12-31 · Pencarian web otomatis untuk fact-editorial

Worker development mencari berita yang diantrekan ke G4 pada indeks publik Metro TV, IDN Times, Liputan6, Suara dan tvOne. Pencocokan lokal judul dan ringkasan memakai jendela 72 jam. Maksimal empat halaman untuk diperiksa dan satu pembanding untuk Hermes. Pemeriksaan memakai judul indeks dan metadata deskripsi halaman, bukan isi lengkap. Rilis terkurasi mendapat prioritas. Jika tidak cocok, bukti lokal dan mekanisme QA sebelumnya tetap berlaku. Manifest privat menyimpan asal pencarian dan tautan. Studio menampilkan tautan setelah review tersedia. Penerbit berbeda tidak menjamin independensi.

Domain dan jalur HTTPS dibatasi, tanpa redirect, IP publik dipasang pada koneksi, TLS diverifikasi, ukuran maks 2 MiB per dokumen. Cache hasil parse 10 menit. Tidak ada API berbayar atau kredensial baru. Worker dimuat ulang saat kosong. Rollback melalui salinan privat web-evidence.PUJRticT dan muat ulang worker sesuai izin.

Uji php -d zend.assertions=1 -d assert.exception=1 untuk tests/G4/web-evidence.php dan tests/G4/radar-evidence.php lulus. Berkas VPS cocok dengan proyek. Radar 551 workflow 66 menemukan Metro TV otomatis. Deskripsi cocok dengan pengambilan HTTPS kedua dan 12 istilah sama. News lulus, trend berhenti karena HTTP 429 Groq RPD 100/100. Fact-editorial, QA akhir dan tampilan Studio belum teruji untuk workflow ini. Belum ada proyek atau publikasi. Auto-publish OFF dan review manusia wajib. Setelah kuota tersedia, uji ulang kandidat yang sama dengan pemeriksaan kesegaran berita.


## 2026-12-31 · Verifikasi multisumber Radar #362

Development memilih satu pembanding dari RSS satu topik berbeda sumber atau katalog rilis resmi terkurasi dalam 72 jam. Katalog awal berisi https://www.jakarta.go.id/siaran-pers/7356-SP-HMS-12-2026 dengan ringkasan manual. Tidak ada pencarian web otomatis. Jika tidak ada kecocokan, aturan satu sumber tetap berlaku. Domain berbeda tidak menjamin independensi. Hermes membandingkan fakta inti dan Laravel memeriksa fragmen kedua dokumen. Sumber dan URL pembanding disimpan pada manifest privat dan ditampilkan di Studio.

#62 dan #63 terhenti saat batas penyedia. #64 REVISE karena perbedaan tafsir jadwal operasi dan tanggal peninjauan. Instruksi diperjelas untuk memisahkan keduanya. #65 needs_review untuk kandidat 362, 7 tahap lulus, 2 sumber, caption dan 5 gambar privat cocok SHA-256. Selisih token dashboard pada #65 saja 23668, tanpa atribusi permanen per workflow. Kategori memakai hasil sebelumnya. Auto-publish OFF, tanpa persetujuan otomatis atau posting. Uji respons Inertia admin lokal, bukan sesi browser publik. Editor perlu meninjau isi dan atribusi.

Uji php -d zend.assertions=1 -d assert.exception=1 tests/G4/radar-evidence.php lulus. Worker dimuat ulang saat kosong setelah koreksi domain dan pembatasan instruksi jadwal. Empat layanan aktif. Tidak ada migrasi. Rollback dengan salinan privat multisource.5Y8WrHG3 dan muat ulang worker sesuai izin. Pertahankan manifest untuk revisi lama.


## 2026-12-30 · Uji Radar #362

Workflow 60 dan 61 melalui Redis, Hermes dan Groq. Keduanya lulus news dan trend, lalu preflight REVISE terkait bukti independen. Status g4_blocked, nol proyek Studio, tanpa persetujuan atau publikasi. Auto-publish OFF. Sumber pembanding Pemprov DKI https://www.jakarta.go.id/siaran-pers/7356-SP-HMS-12-2026 diperiksa terpisah dan tidak masuk ke input agen satu sumber. Jangan ulangi tanpa bukti baru.

Uji respons Inertia dashboard dan data workflow menunjukkan tiga tahap per proses. Selisih metrik enam panggilan 15511 masuk dan 674 keluar, tanpa galat inferensi. Atribusi berdasarkan selisih per agen, tanpa ID workflow pada metrik. Radar memakai klasifikasi sebelumnya. Tahap berikutnya belum teruji. Perlu dukungan bukti tambahan yang dapat ditelusuri sebelum QA ulang.


## 2026-12-30 · Monitoring Hermes development

Menu admin /agents mencakup radar-kategori, enam peran G4 serta G5 dan G6 terkunci. Jeda berlaku untuk klasifikasi berikutnya atau antrean baru G4, tanpa menghentikan proses aktif dan revisi manual. Auto-publish OFF dan review manusia wajib.

Metrik privat tujuh hari UTC berasal dari usage 9Router. Riwayat lama tidak diestimasi. Respons JSON belum berarti lolos validasi. Ringkasan RSS menunggu batch terjadwal. Proses yang dihentikan paksa bisa tidak tercatat. Tidak ada migrasi.

Uji build, TypeScript, render SSR sembilan panel, gate admin, HTTP tamu 302, jeda dan lanjut saat antrean kosong, penolakan kontrol G5/G6, worker aktif. Groq sintetis olahraga 2422 masuk dan 46 keluar. Belum diuji melalui browser login Cloudflare atau seluruh inferensi G4 nyata pada sesi ini. Periksa batch RSS dan alur berikutnya. Rollback melalui salinan privat hermes-monitor.uMkwBJBV dengan pemulihan manifest dan berkas lama lalu muat ulang worker sesuai izin.


## Radar dan Antrean Berita · 30 Desember 2026, 16.08 UTC+8

Pengguna memilih Groq Free Tier untuk klasifikasi judul RSS termasuk berita yang belum dipilih. Scheduler menjalankan radar:categories tiap menit, maksimal 24 judul per batch melalui Hermes dan 9Router. Job menunda saat G4 aktif. Label disimpan dalam cache berdasarkan hash judul hingga 90 hari. Judul yang terdeteksi sensitif dilewati dan ditandai lainnya. Tanpa migrasi. Kategori dihitung sebelum pengelompokan topik dan pemeringkatan. Mode bawaan menyembunyikan politik dan judul yang belum dikategorikan, tersedia pilihan Semua berita.

Antrean Berita di /pipeline memuat daftar ringkas berdasarkan status tanpa isi draf. Nilai yang terlihat saat pemilihan baru dicatat untuk tampilan saja. Antrekan ke G4 tetap tindakan eksplisit setelah pemilihan. /pipeline/berita/{id} hanya memuat satu workflow siap tinjau atau perlu revisi. Persetujuan manusia wajib dan auto-publish OFF.

Verifikasi pada 327 artikel. 14 respons Groq ok selama pengisian, 93 berlabel politik, 234 di mode tanpa politik, nol tertunda. Uji filter mencakup semua halaman dan artikel terkait, tanpa label terlarang. Akurasi semantik label belum diaudit manual. Pemilihan sementara muncul di daftar dengan nilai 87 dan di-rollback, tanpa kiriman G4. Enam tab Inertia berhasil. Workflow 53 dan 55 masing-masing mengembalikan satu draf dan lima gambar. Build TypeScript dan Vite lulus. FrankenPHP mengarahkan akses anonim ke login, aset build aktif HTTP 200. Belum ada uji browser dengan sesi pengguna.

Rollback melalui salinan privat queue-ui.cyMHykaw untuk rute, controller, layanan antrean dan ranking, komponen serta manifest. Pulihkan routes/console.php untuk menghentikan jadwal kategori. Pertahankan histori editorial dan cache hingga kedaluwarsa. Pantau klasifikasi salah dan kuota Groq.


## Radar ke Editorial Studio · 30 Desember 2026 · 15.42 UTC+8

Rilis development memperluas pilot ke berita yang dipilih dan diantrekan secara eksplisit. Pilih berita hanya mencatat pilihan. Antrekan ke G4 mengirim judul, ringkasan dan label sumber artikel utama melalui Hermes dan 9Router ke Groq Free Tier. Artikel terkait dapat dipilih terpisah. Tidak ada pemrosesan otomatis seluruh RSS. Redis membawa ID workflow. Laravel scheduler memeriksa antrean setiap menit, pembatas awal 65 detik dan kunci global mencegah beberapa proses Radar berjalan bersamaan. Profil privat dan penanda satu kali terpisah per workflow. Sumber yang tidak aman atau QA gagal dapat memblokir draf. Regenerasi dan penyimpanan Studio mengacu pada profil berita terkait. Sampul umum memakai ilustrasi geometris orisinal. Jalur lama #257 masih tersedia.

Uji satu berita baru #345. Workflow 54 berhenti pada REVISE. Setelah penajaman instruksi atribusi, workflow 55 diambil scheduler dan tujuh tahap selesai. Inertia admin menampilkan #345 dan #257. Revisi awal #345 memuat target waktu serta perkiraan dampak yang tidak didukung RSS meskipun QA otomatis lolos. Koreksi pertama ditolak QA. Koreksi beratribusi dengan istilah Kalteng sesuai RSS lulus QA. Revisi 2 ID 11 needs_review, lima JPEG privat 1080×1920 tervalidasi hash, nol persetujuan. #257 tetap revisi ID 9, lima aset utuh. Periksa sumber asli dan seluruh teks sebelum persetujuan manusia. Auto-publish OFF.

Uji tambahan. npm run build lulus, manifest aktif di FrankenPHP. tests/G4/radar_gateway.py lulus termasuk isolasi dua profil, replay, path dan urutan. Duplikat #345 ditolak 409. Tidak ada antrean siap atau berjalan setelah tes. Batas bukti hanya satu artikel baru dari detikNews, belum mencakup semua jenis sumber, akses browser login atau pengujian beban. Kuota provider tetap berlaku. Tidak ada migrasi, perubahan firewall, DNS atau kredensial.

Rollback saat antrean kosong dengan memulihkan berkas sebelumnya dari radar-general.o3NNq7P1 ke release dan runtime termasuk manifest, lalu memuat ulang gateway dan worker. Pertahankan profil privat, riwayat, template dan aset. Versi sebelumnya tidak dapat mengedit profil umum.


## Editorial Studio · 30 Desember 2026 · Radar #257

Halaman /pipeline aktif di release development untuk admin. Workflow 53, revisi 2 (ID 9) needs_review. ID 8 tetap utuh. Slide 1 menghindari klaim peluncuran, slide 2 menyebut Pemprov DKI Jakarta tanpa unit lain, slide 5 memisahkan catatan verifikasi redaksi. Caption tetap memuat 6.475 klien dan 7.424 hewan serta atribusi detikNews. Teks bersumber dari ringkasan RSS. Periksa artikel asli sebelum menyetujui.

Regenerasi mengusulkan lima slide dan caption melalui Hermes, 9Router dan Groq khusus #257. Usulan uji tidak disimpan. Simpan menjalankan pemeriksaan lokal dan QA Groq, merender lima JPEG privat dengan sandbox, menyimpan revisi terpisah dan mengulang review. Persetujuan terikat digest serta konfirmasi manusia. Nol persetujuan untuk ID 8 dan 9, auto-publish OFF. Tidak ada migrasi atau publikasi.

Bukti uji. TypeScript dan Vite lulus. Gateway dimuat ulang. QA PASS untuk koreksi, sepuluh aset dua revisi cocok dengan digest dan JPEG privat 1080×1920. Klaim unit terkait, digest salah, revisi lama dan konfirmasi kosong ditolak. Inertia untuk simulasi admin memuat lima slide revisi 2. Origin tunnel anonim 403, FrankenPHP melalui Unix socket mengarahkan akses anonim ke login dan menyajikan build baru. Belum ada uji browser login penuh maupun persetujuan positif pada berita nyata.

Rollback kode dari salinan privat studio.9cozkIhz untuk gateway, ReviewStore, PipelineController, routes/web.php, Pipeline.tsx, AppLayout.tsx dan manifest. Kembalikan manifest terakhir setelah memastikan aset lama tersedia, lalu muat ulang gateway. Pertahankan revisi dan arsip audit. Langkah berikutnya adalah pemeriksaan manusia pada seluruh gambar dan sumber.


## Radar #257 · 30 Desember 2026, 15.02 UTC+8

Status terakhir workflow 53, revisi 8, adalah `needs_review`. Tujuh tahap terakhir selesai. Lima JPEG privat 1080×1920 lolos pemeriksaan SHA-256. Nol persetujuan, auto-publish OFF. Gateway Hermes, worker dan 9Router aktif. Penanda satu kali masih ada. Pemeriksaan ulang hanya membaca data, tanpa inferensi tambahan.

**Catatan editor sebelum persetujuan** — Periksa istilah “diluncurkan” pada slide 1. Hapus atau verifikasi “unit terkait” pada slide 2 karena ringkasan RSS tidak mendukungnya. Pada slide 5 pisahkan catatan verifikasi internal dari pernyataan detikNews. Angka 6.475 klien dan 7.424 hewan sesuai ringkasan RSS. Belum ada verifikasi independen. Minta revisi dan ulangi QA serta render setelah koreksi.

Pilot memakai satu berita dan tiga percobaan. Pemeriksaan fakta awal meminta revisi atribusi. Pada percobaan kedua Humanizer gagal tanpa diagnosis spesifik. Percobaan ketiga lulus setelah pembaruan instruksi. Tercatat 16 respons Groq berhasil. Brain id-public-service-v3 dan template layanan-kota-v1 dibatasi pada workflow ini. Sampul orisinal, font DejaVu dengan salinan lisensi privat dan renderer Canvas dalam sandbox Landlock/seccomp. Tidak ada migrasi.

Untuk rollback, hentikan pengiriman job pilot, pulihkan berkas lama dari salinan privat radar-pilot.envmN2Lo ke lokasi release dan runtime masing-masing, nonaktifkan profil Radar lalu muat ulang gateway dan worker. Pertahankan penanda percobaan, riwayat dan aset review.


G4 · Persiapan pilot Radar 257 pada 30 Desember 2026

Ruang kerja memuat Brain editorial, template layanan kota, ilustrasi orisinal, adaptor Radar dan pembatas satu kali. Uji offline tests/G4/radar_gateway.py lulus untuk urutan tahap, isolasi profil, batas satu artikel, replay setelah restart, dan penolakan tahap publikasi. Sandbox lokal Landlock dan seccomp memblokir jaringan dan akses file tak diizinkan. Lima JPEG contoh berhasil dirender dan teks terlalu panjang ditolak. Font DejaVu Sans memakai lisensi Bitstream Vera dari paket sistem. Chromium tidak diubah. Belum ada deployment atau pengiriman artikel ke Groq pada tahap persiapan ini. Aktivasi menunggu persetujuan perubahan layanan. Auto-publish OFF dan review wajib.


2026-12-30 11.43 UTC+8 · Integrasi permanen Hermes untuk simulasi G4

Layanan Unix privat newsroom-hermes-gateway dan worker Redis development aktif. Dari direktori release, php artisan g4:hermes membaca ringkasan cache 24 jam. Tambahkan --simulate-free untuk meminta simulasi baru pada paket gratis yang dikonfirmasi. Tidak terjadwal. Perintah langsung kembali, cek status lagi setelah worker selesai. Profil 03b01c4fe2d0. Job TestHermesPipeline menjalankan ProcessEditorialPipeline dalam transaksi terisolasi. HermesSimulation hanya mengirim ID acak, tahap dan sidik profil. Gateway memuat Brain dan template sintetis, mengelola urutan, membatasi satu sesi dan jeda 60 detik. Setelah kegagalan mendadak sesi kedaluwarsa dalam 480 detik. /invoke dan input bebas ditolak 403. Uji lokal urutan, profil, publikasi dan duplikat lulus.

Bukti 7 respons Groq ok dengan 4618 token masuk dan 1105 keluar. Tujuh tahap completed, total latensi tahap 18369 ms, lima JPEG 1080×1920, needs_review tanpa persetujuan otomatis. Transaksi di-rollback, aset dibersihkan dan tabel template tidak menyisakan fixture. Perbaikan serialisasi metrik menjadi array diuji pada cache hasil tanpa panggilan AI tambahan. Auto-publish OFF. Jalur kandidat nyata LocalHermes terkunci. Belum ada izin pengiriman berita nyata, Brain/template editorial produksi atau sandbox Chromium yang lolos. Editorial Studio belum dimulai.

Rollback setelah antrean simulasi kosong dengan memulihkan gateway.py, synthetic.py, unit gateway, ReviewStore.php dan console.php dari salinan privat hermes-v2.KN5WVCkQ, lalu daemon-reload dan restart gateway serta worker user. Berkas baru stages.py, HermesSimulation.php dan TestHermesPipeline.php tidak dirujuk versi lama. Tanpa migrasi atau perubahan kredensial.


2026-12-30 11.34 UTC+8 · G4 sintetis penuh lulus

Brain id-synthetic-v1 (084a18a90659) dan template simulasi-id-v1 (435e82cf3ec6) berada di tools/g4 dan release privat. Hanya untuk simulasi. Akun Free Tier dikonfirmasi pemilik. CLI development G4_SYNTHETIC_GROQ=free-confirmed melalui tests/G4/pipeline.php menjalankan Redis terisolasi, Hermes per tahap, 9Router dan Groq openai/gpt-oss-120b. Jalur CLI ini terpisah dari probe.sock satu tahap. Dua percobaan berhenti pada Humanizer, diagnosis kedua facts_changed. Humanizer kini memilih KEEP, EDIT satu body atau REVISE yang memblokir alur. Kontrak dan penjagaan fakta tetap berlaku.

Putaran akhir 7/7 respons ok (4878 masuk, 1075 keluar), total 19 respons termasuk percobaan sebelumnya. News, trend tanpa data eksternal, preflight, strategy, creative, humanize KEEP, final_qa lulus. Render lima JPG 1080×1920 lalu needs_review tanpa persetujuan otomatis. Uji revisi kedaluwarsa ditolak dan permintaan perubahan lulus. Empat skenario negatif lokal diblokir. Rollback data dan pembersihan aset uji, nol template fixture tersisa. Worker, gateway dan router aktif. Auto-publish OFF. A7 dan A8 di luar G4.

Canvas sintetis memakai Landlock, seccomp dan izin Node. python3 -ISB sandbox.py check lulus untuk penolakan socket, baca dan tulis di luar izin. Chromium produksi belum lolos sandbox namespace. Jangan nonaktifkan proteksi host. Berikutnya validasi renderer produksi terisolasi, aset berlisensi, persetujuan Brain/template dan izin data nyata. Jalur live tetap terkunci. Rollback kode privat dari g4-runtime/pre-probe untuk Contract.php, ReviewStore.php, local.before-sandbox.cjs ke local.cjs dan gateway.py. Tidak ada migrasi atau perubahan DNS, firewall, kredensial maupun layanan penyimpanan.


2026-12-30 11.28 UTC+8 · G4 sintetis

PowerShell Groq sukses 03.22 UTC. Uji Redis terisolasi → Laravel → Hermes → 9Router → Groq openai/gpt-oss-120b sukses 03.27 UTC (158 masuk, 76 keluar). Hanya tahap news memakai model, enam tahap berikutnya fixture lokal. Guzzle menolak CURLOPT_PROXY, diperbaiki dengan opsi proxy native Guzzle. Gateway privat probe.sock hanya menerima POST /probe/news dengan objek kosong. /invoke ditolak 403. Worker dimuat ulang. Worker, gateway dan 9Router aktif.

Uji tests/G4/pipeline.php dengan G4_GROQ_PROBE=1 di development melalui bootstrap CLI. Validasi news_analysis.v2, empat skenario blokir, tujuh tahap sampai needs_review, lima JPG sintetis, penolakan revisi usang serta permintaan revisi lulus. Transaksi di-rollback dan aset uji dibersihkan. Auto-publish OFF, review manusia wajib. Tidak ada berita nyata atau posting. Paket gratis belum dapat dibuktikan dari statistik lokal. Live nonaktif, agen aktif 0 dan template aktif 0. Berikutnya verifikasi paket dan siapkan Brain, template, aset berlisensi serta sandbox render sebelum izin data nyata.

Rollback dengan systemctl --user disable --now newsroom-hermes-gateway.service lalu pulihkan LocalHermes.php dari g4-runtime/pre-probe ke release/app/Domain/Pipeline dan muat ulang newsroom-private-worker.service. Tidak perlu migrasi.


Diagnosis lanjutan 9Router 0.6.5 · 404 dilaporkan setelah kirim. Aset klien menggunakan POST /api/dashboard/chat/completions. POST kosong tanpa autentikasi ke jalur itu dan /v1/chat/completions sama-sama menerima 401. Rewrite standar /v1 tersedia. Belum membuktikan inferensi atau respons Groq. Uji terautentikasi dari PC tanpa membagikan kunci.

2026-12-30 11.11 UTC+8 · 9Router 0.6.5. Basic Chat memanggil /api/dashboard/chat/completions yang tidak ditemukan pada manifest rute dan rewrite. OPTIONS tanpa sesi 401. Rute standar /v1/chat/completions tersedia, OPTIONS 200, GET katalog 200. Belum ada uji inferensi. Uji berikutnya dari PC melalui SSH dengan input kunci privat, hanya pada paket gratis.

2026-12-30T11:06+08:00 · 9Router hanya loopback, dua kunci lokal aktif dan satu koneksi Groq berstatus active. GET /v1/models tanpa autentikasi 200, groq/openai/gpt-oss-120b tercantum. Belum membuktikan akses inferensi atau kuota gratis. Gateway G4 belum siap, nol kandidat siap, auto-publish OFF. Berikutnya periksa Require API key dan lakukan tes sintetis Groq dari dashboard pada paket gratis. Tidak ada inferensi atau perubahan layanan.

2026-12-30 10.44 UTC+8 · Port lokal 20128 sebelumnya kosong. Dengan persetujuan operator, unit pengguna newsroom-9router.service diaktifkan saat boot. Linger sudah aktif. Listener hanya 127.0.0.1:20128. Dashboard HTTP 307 menuju /login, login 200. Belum diuji dari PC, reboot atau inferensi. Tidak mengubah firewall, DNS, kredensial atau pengaturan publikasi. Berikutnya login privat lewat SSH dan konfigurasi provider. Untuk membatalkan aktivasi dengan persetujuan operator gunakan systemctl --user disable --now newsroom-9router.service.

2026-12-30T10:17+08:00 · G4 development. Registry delapan peran, worker Redis, kontrak keluaran, tampilan /pipeline dan review Admin terpasang. Fixture lokal lulus sampai needs_review. Delapan peran nonaktif untuk data nyata, nol kandidat ready_for_g4. Tidak mengunduh model, tidak memakai layanan AI berbayar, tidak menerbitkan. Auto-publish OFF. Gate G4 belum lulus.

## Keputusan operator dan batas operasi

Pengguna mengizinkan migrasi G4 development, dependensi privat, restart worker, Hermes dan 9Router lokal. Uji hanya dengan fixture, tanpa mengunduh model. TikTok ditunda. Tidak mengklaim sign-off G2 atau G3.

Buka Radar lalu Antrean editorial dan Lihat pipeline dan review. Admin dan Social Media dapat melihat pipeline. Hanya Admin dapat memberi keputusan. Semua keputusan dikunci ke nomor revisi, caption, hashtag, teks slide dan checksum lima aset. Revisi yang diminta tetap menunggu pengerjaan. Persetujuan tidak memanggil G5.

## Bukti

- Migrasi Laravel 2026_12_30_000009_create_pipeline dijalankan khusus pada development. Registry berisi 8 definisi. Namespace G4 memakai workflow_runs dan workflow_events bersama G3. Setiap tahap menyimpan hash unik, versi skema dan hasil pada agent_runs. Sembilan kontrak Draft 2020-12 dibuat lewat tools/g4/contracts.py. Job hanya membawa ID.
- A1 news-intelligence, A2 trend-research, A3 fact-editorial preflight, A4 instagram-strategist, A5 content-creative, A6 humanizer-id, A3 final QA, render privat dan review. A7 publishing khusus perencanaan G5 setelah persetujuan. A8 performance-learning menunggu data G6.
- Hermes Agent 0.19.0 dari PyPI dengan provenance NousResearch/hermes-agent pada venv hermes-env Python 3.12.3. uv pip check lulus 61 paket. Checkout d8778557d325ba4ad5c7da02ec9717c7e7b72e66 tidak dipakai karena lockfile frozen meminta Python 3.14. Tidak mengubah Python sistem. 9Router 0.6.5 diinstal privat dengan scripts npm dimatikan. Smoke test sementara loopback HTTP 307, proses dihentikan. Tidak ada uji provider 9Router. Lock dependensi berada di g4-runtime/hermes.lock dan g4-runtime/js/package-lock.json di luar repositori.
- tests/G4/hermes.py.fixture memakai transport sintetis tanpa socket dan tanpa tools, delapan peran diuji. tests/G4/pipeline.php dijalankan dari Laravel CLI dengan G4_HERMES_FIXTURE=1, job diproses di Redis uji terisolasi, pemeriksaan skema AJV dan lima JPG 1080×1920 fixture canvas. Tahap ganda tidak menghasilkan revisi duplikat. Uji input tambahan terlarang, BLOCK awal, perubahan 12 menjadi 21, BLOCK akhir, checksum salah dan permintaan revisi lulus. Seluruh fixture DB di-rollback, direktori gambar fixture dibersihkan. Nol persetujuan dan aset uji tertinggal.
- HTML /pipeline melalui kernel Laravel memberi 200. Tanpa CSRF 419, data keputusan kosong 422 dan gambar tidak ada 404. Hak akses peran teruji. TypeScript, Vite, PHP lint dan 15 regresi topik lulus. Worker aktif setelah restart. Scheduler newsroom-g4-dispatch setiap menit, schedule:test lulus. Uji kesiapan menunjukkan kandidat tidak berubah ketika runtime nonaktif.

## Belum terbukti

Tidak ada inferensi nyata. LocalHermes memerlukan gateway privat approved.sock, konfigurasi model lokal, registry yang diaktifkan setelah audit, Brain yang disetujui dan template dengan cover berlisensi. Tidak ada layanan gateway aktif. Laya, last30days, adapter eksternal, kualitas fakta dan turunan platform belum diuji secara nyata. Chromium 158 gagal inisialisasi sandbox pada VPS sehingga jalur Playwright nyata diblokir. Tidak menonaktifkan sandbox atau mengubah kebijakan OS. UI browser interaktif di balik Cloudflare, edit revisi lanjutan dan seluruh AG8 belum tersertifikasi. Jangan aktifkan runtime sebelum pengujian end-to-end dengan bahan berizin dan persetujuan terpisah.

## Rollback

Dengan persetujuan operasional, pulihkan routes/console.php dan routes/web.php lalu berkas lama dan manifest dari staging privat g4.kx2K7dIZ/backup. Pastikan tidak ada job G4 aktif sebelum melepas handler. Muat ulang worker sesuai persetujuan. Pertahankan tabel dan histori. Tidak ada perubahan firewall, DNS, layanan PostgreSQL atau Redis maupun rahasia aplikasi.

## 2026-12-31 · Editorial Studio dan posisi foto

Build development aktif. Sampul berlisensi dapat digeser dan diperbesar 100–300% dalam bingkai 2:1. Posisi disimpan dalam brand_snapshot revisi baru. Arsip ZIP dan sampul asli khusus reviewer. Master tetap lima JPEG 1080 × 1920. QA teks dan tinjauan manusia wajib. Auto-publish OFF.

TypeScript, build, uji klik fixture empat viewport dan transaksi rollback #362 lulus. Respons AI disimulasikan. Belum menguji akun Cloudflare atau perangkat sentuh fisik. Laporan lengkap di docs/audit/2026-12-31-studio-ui.md. Untuk rollback gunakan salinan privat studio-crop.zOOULxi0. Pertahankan aset lama. Langkah berikutnya memeriksa pengalaman pada perangkat editor saat kuota Groq tersedia.

## 2026-12-31 · Foto tiap slide

Studio development menerima JPEG, PNG dan WebP hingga 12 MB per gambar. Browser menyiapkan JPEG hingga 1 MiB dan 2048 px. Server memeriksa izin media, memproses ulang di sandbox dan menyimpan foto privat dengan posisi tiap slide. Teks tetap menjalani QA dan tinjauan manusia. Auto-publish OFF. Lihat docs/audit/2026-12-31-studio-photos.md untuk uji empat viewport dan rollback pengujian #362. Belum menguji Groq nyata. Pertahankan berkas foto revisi lama karena revisi berikutnya dapat merujuknya. Salinan rollback privat photos.yX6H2wba.

## 2026-12-31 · Template dan sorotan per slide

R-37 dan R-31 PASS. Referensi pertama, ENERGY 2 / RHYTHM 2 / MOTION 1. Swatch membedakan dua bidang dan foto penuh. Limau memberi kontras sorotan. Lapisan gelap menjaga teks pada foto penuh terbaca.
R-02, R-03, R-26, R-32, R-35, R-39 PASS untuk kontrol baru. Tombol native, status pilihan, label sorotan dan fokus. Chromium fixture 320, 390, 768, 1366 px. Pilihan tiga template, crop 2:1 dan 9:16, dua sorotan, payload lima slide, reset, unduh, usulan dan keputusan simulasi tanpa galat konsol. Bagian lainnya mengikuti audit Studio sebelumnya.
Uji controller rollback #362 dengan QA simulasi, pilihan lima slide tersimpan, tanpa persetujuan, digest awal pulih. JPEG sandbox ketiga template 1080 × 1920 dengan piksel sorotan. TypeScript dan Vite lulus dengan peringatan ukuran JS 503,37 kB. Tidak menguji Groq nyata atau HP fisik. Auto-publish OFF. Human review wajib. Rollback privat templates.XEl8Zze5. Periksa hasil render tersimpan sebelum persetujuan.

## 2026-12-31 · Susunan slide Studio

Revisi menerima 1–20 slide. Draf AI awal tetap lima. Foto, posisi, sorotan, template, nomor dan ZIP mengikuti urutan. Batas unggahan baru 7 MB per simpan. Gateway dimuat ulang saat idle. Auto-publish OFF dan tinjauan manusia wajib.
R-03, R-26, R-32, R-35, R-39 PASS dalam fixture Chromium 320, 390, 768, 1366 px tanpa galat konsol. Tambah setelah slide aktif, pindah dua arah, hapus dengan konfirmasi dan batal edit. Tombol native tepat di bawah thumbnail untuk mengatur urutan. Tata visual lainnya mengikuti audit Studio sebelumnya.
Transaksi rollback #362 dengan simulasi QA lokal lulus untuk 5, 6, lalu 3 slide. ZIP enam gambar, foto, posisi, template, digest, status review dan penolakan revisi lama diperiksa. Uji batas tests/G4/studio_count.py menerima 1 dan 20, menolak 0 dan 21. TypeScript dan Vite lulus dengan peringatan ukuran JS 505,58 kB. Belum menguji Groq nyata atau HP fisik. Salinan rollback privat slide-order.1r1GoMIy. Revisi lebih dari lima memerlukan versi baru saat dibuka.

### G4 — Jumlah slide draf Radar per berita

Antrean Berita menerima 1–20 slide sebelum Antrekan ke G4, bawaan 5. Perbaikan filter event memisahkan selected dan queued. Target mengikuti ready_for_g4, profil Hermes, strategi, penulisan dan validasi. Review manusia wajib, auto-publish OFF.
Uji VPS development lulus. Fixture tests/G4/draft-count.php dalam transaksi rollback menghasilkan 7 render dan needs_review, jumlah salah ditolak. tests/G4/draft_stages.py memeriksa bawaan, 1, 7, 20 dan input tidak valid. TypeScript dan Vite lulus dengan peringatan ukuran JS 506 kB. Chromium fixture 320/390/768/1366 memeriksa pilihan independen dan POST. Worker dimuat ulang saat kosong. Gateway dan worker aktif, health dan aset HTTP 200, /pipeline anonim 302.
Tanpa migrasi, panggilan Groq nyata atau publikasi. Uji berikutnya dapat memeriksa batas token draf panjang. Untuk rollback, kosongkan antrean dan selesaikan revisi dengan target khusus dahulu, pulihkan berkas aplikasi, gateway dan manifest dari draft-count.KvW8ZQm0 lalu muat ulang kedua layanan saat idle.

### Uji nyata Radar #644 — 7 slide

Run 70 dan 71 terblokir. News-intelligence selesai sekali (Hermes 2454 masuk, 132 keluar, 9Router mencatat 454 masuk dan 132 keluar). Trend dan percobaan ulang news gagal tanpa metrik token. Groq Free Tier HTTP 429, 100/100 permintaan harian. Tidak ada render atau persetujuan. Publikasi otomatis mati.
Subproses gateway mengenali 429 yang dibungkus 5xx untuk satu koneksi aktif dengan waktu galat yang sesuai. Enam uji lokal lulus, health 200, worker aktif. Belum diuji ulang melalui Groq. Rollback dari quota.mGwPHhmn/gateway.py. Antrekan ulang #644 dengan 7 slide setelah kuota cukup untuk seluruh tahap, cek token dan hasil di Studio sebelum review manusia.

### Pemulihan kuota Groq dan token Hermes — 31 Desember 2026

Worker Redis mengembalikan run yang terkena batas Groq ke ready_for_g4. Scheduler memeriksa setiap menit. Jeda bersama 5, 10, 20, 40, lalu 60 menit. Klasifikasi Radar menunggu G4. Hanya tahap yang gagal akibat batas kuota dicoba kembali. Profil, sumber, hasil agen dan kontrak diperiksa sebelum gateway memakai berkas pemulihan privat sekali pakai. QA tetap berlaku, persetujuan manusia wajib dan auto-publish OFF.
Fixture transaksi rollback dengan gangguan trend dan humanize menghasilkan 7 render needs_review tanpa pengulangan tahap selesai. Uji Python memeriksa pemulihan sekali pakai, 6 kasus provider, pencocokan token, hasil ambigu dan sinyal keluar 75. Gateway HTTP 200 dan worker aktif. Uji langsung #644 run 70 melanjutkan trend, sempat gagal meneruskan sinyal kuota, lalu berhasil masuk jeda otomatis pada langkah 307 setelah perbaikan. News hanya sekali, run 71 tetap diblokir. Belum terbukti selesai lewat Groq nyata. Pantau run 70 setelah kuota pulih, jangan membuat run baru.
9Router menambahkan 2000 ke prompt_tokens respons. Metrik baru memakai riwayat 9Router yang cocok unik menurut model, waktu dan jumlah token keluaran. Jika tidak pasti, metrik kosong. Koreksi 108 entri historis dengan kecocokan unik dan selisih tepat 2000. News #644 memakai 454 masukan dan 132 keluaran. Tanpa migrasi. Rollback privat resume.vuYfU8M3, tahan run tertunda sebelum memulihkan kode dan memuat ulang layanan saat idle. Pertahankan entri metrik baru jika memulihkan catatan lama.

### 31 Desember 2026 — Radar #644 masuk Studio

Run 70 mencapai needs_review melalui Redis, Hermes, dan Groq Free Tier. Run 71 tetap diblokir. Setiap tahap memiliki satu hasil selesai dan tidak ada pemanggilan ulang setelah berhasil. Token masuk/keluar pada tujuh panggilan sukses cocok dengan riwayat 9Router berdasarkan model dan waktu. News 454/132, trend 667/93, preflight 768/112, strategy 785/362, creative 1147/760, humanize 836/67, final QA 1653/117. Total 6310/1643 (7953). Percobaan ditolak tanpa metrik tidak dihitung.
Controller Studio /pipeline/berita/70 mengembalikan 7 teks dan 7 master JPEG privat 1080 × 1920. Urutan dan SHA-256 lulus. Pemeriksaan langsung controller tanpa sesi browser pengguna. Studio hanya mencantumkan satu sumber. Editor perlu memeriksa atribusi dan relevansi waktu sebelum persetujuan. Auto-publish OFF, tanpa persetujuan atau publikasi.

### 31 Desember 2026 — Pencarian ulang Fact Editorial

#644 mulai 12.06 UTC, artikel Metro TV terbit 12.25 UTC. Metadata membahas lalu lintas. Pencarian baru membaca paragraf pembuka dan memeriksa irisan judul, isi, waktu serta domain pada indeks penerbit yang diizinkan. Scheduler Redis setiap 10 menit mengambil maksimal satu draf needs_review dalam 24 jam sejak mulai. Hasil kosong dicoba lagi setelah 30 menit. Jika ada pembanding tersimpan, proses berhenti. Tanpa perubahan manifest asli.
Run 70 memakai Fact Editorial lewat Groq gratis. Percobaan tertunda kuota lalu menghasilkan klaim terlalu luas yang ditandai ditolak. Pemeriksaan angka dan intensitas diperketat. Uji ulang menghasilkan insufficient. Hasil itu dikaitkan manual ke artikel Metro TV yang sama setelah penambahan label. Studio menampilkan pembanding untuk pemeriksaan editor, tidak mengesahkan draf. Controller Inertia menunjukkan 2 sumber, revisi ID 21, 7 teks dan 7 JPEG dengan digest valid. Uji duplikat skip. Uji radar-evidence dan web-evidence lulus. Belum menguji lewat browser. Periksa intensitas, waktu, imbauan dan jumlah personel. Auto-publish OFF dan review manusia wajib.
Rollback dari evidence.81ZER5ea, pulihkan controller, WebEvidence, RadarEvidence dan routes/console.php, tunggu antrean kosong dan muat ulang worker. Simpan riwayat pemeriksaan. Tidak ada migrasi.

### 31 Desember 2026 — Pembanding lanjutan dan klaim Studio

Setelah insufficient, job Redis mengecualikan domain penerbit yang telah diperiksa dan mencoba sumber lain lewat kurasi dan indeks publik. Maksimal 5 penerbit dalam 24 jam sejak run dimulai, berhenti setelah matched. Kuota tidak menghabiskan slot penerbit. Satu kecocokan tidak mengonfirmasi seluruh draf. Studio menampilkan kalimat isi slide dan caption tersimpan, dengan tautan bukti. Periksa judul, kalimat majemuk, perubahan redaksi dan catatan internal secara manual.
Uji nyata #644 run 70. Akses ANTARA dari VPS timeout. Ringkasan kurasi dari https://jabar.antaranews.com/berita/727796/update-puncak-bogor-pukul-1710-wib-lalu-lintas-dua-arah-hujan-ringan ditambahkan setelah pemeriksaan manual. Uji indeks otomatis terpisah melewati Metro TV. Scheduler tertunda kuota lalu Fact Editorial memilih ANTARA, 1060 token masuk dan 287 keluar sesuai 9Router. Controller Studio menampilkan 3 penerbit, 1 kalimat terverifikasi (slide 2) dan 7 bagian belum terverifikasi, termasuk catatan internal dan caption. Revisi ID 21, 7 slide, needs_review. Auto-publish OFF. Cek intensitas hujan dan rincian slide 3–6 sebelum keputusan manusia.
Tes claim-review, radar-evidence, web-evidence, TypeScript dan Chromium fixture 320/390/768/1366 lulus. Vite 507,21 kB dengan peringatan ukuran. Health dan aset 200. Rollback privat claims.F3Ge0un6, pulihkan berkas lama dan manifest build sebelum memuat ulang worker idle. Pertahankan riwayat pembanding.

### Pemeriksaan per kalimat — uji VPS 31 Desember 2026 UTC

Scheduler Redis tidak lagi mengecualikan berita yang memiliki satu hasil matched. Fact Editorial membandingkan paling banyak delapan kalimat isi slide dan caption tersimpan per panggilan, memprioritaskan yang paling sedikit diperiksa. Riwayat memakai hash kalimat dan penerbit, dengan validasi revisi sebelum penyimpanan. Hasil lama tetap dipakai. Jendela 24 jam sejak awal run dan batas lima penerbit per berita tetap berlaku. Jika tidak ada kandidat baru, tunggu 30 menit. Setiap kalimat majemuk harus didukung seluruhnya. Judul dan klaim yang tidak aman dikirim ke model tetap memerlukan tinjauan editor.
Run 70, #644, revisi ID 21 tetap needs_review, tujuh slide. Hanya slide 2 didukung ANTARA. Tujuh bagian lain (termasuk catatan redaksi dan caption) diperiksa masing-masing terhadap CNN Indonesia, Metro TV dan ANTARA. Hasil 21 pasangan insufficient. Hermes dan 9Router cocok pada tiga panggilan dengan 912/233, 904/727, 921/178 token masuk/keluar. Job Redis berikutnya unmatched tanpa duplikasi. Tidak ada persetujuan atau publikasi, auto-publish OFF.
Uji regresi claim-continuation, radar-evidence, web-evidence, TypeScript dan Chromium fixture empat ukuran lulus. Controller Inertia dikonfirmasi langsung, tanpa sesi browser editor. Build JS 507,46 kB dengan peringatan ukuran. Health dan aset HTTP 200. Rollback privat perclaim.6NPdK4Yg, pulihkan kode dan manifest bersama saat idle sebelum memuat ulang worker, pertahankan riwayat event. Tinjau bukti manual bila waktu pencarian habis.

### Revisi otomatis Content Creative — 31 Desember 2026 UTC

Job Redis ReviseRadarDraft mengikuti pencarian pembanding pada draf Radar dalam 24 jam pertama. Hanya revisi AI awal, belum diedit dan belum diputus manusia. Agen memilih urutan, judul kutipan dan fakta caption dari kalimat yang didukung tanpa konflik. Kalimat tak didukung, tagar lama dan pengulangan untuk memenuhi target awal dihapus. Bila tidak ada bukti, draf tetap ditahan. Studio memvalidasi digest, atribusi, QA dan render privat. Persetujuan atau suntingan yang terjadi selama proses membatalkan penyimpanan otomatis. Revisi baru tetap perlu review manusia, auto-publish OFF.
Uji #644 run 70. Revisi 1 ID 21 tetap utuh, digest cocok dan tujuh master tersimpan. Revisi 2 ID 22 memuat satu JPEG 1080 × 1920 dan caption tentang 120 personel di lima titik rawan. Bukti ANTARA, QA PASS, needs_review, tanpa persetujuan. Judul cadangan Laporan detikNews dan kapitalisasi awal isi perlu ditinjau. Uji ulang revisi 2 menghasilkan skip. Content Creative 503/350 dan Fact Editorial 679/131 token sesuai 9Router. Dua penolakan kuota saat QA tidak mengulang tahap kreatif. Tes PHP creative-revision, claim-continuation, radar-evidence dan web-evidence lulus. Controller Studio diuji tanpa browser pengguna.
Rollback aplikasi melalui cadangan privat creative.90WRoUbY saat antrean kosong. Pulihkan berkas lama, muat ulang worker dan pertahankan riwayat revisi serta bukti. Tanpa migrasi atau publikasi.

### 1 Januari 2027 — Judul dan kapitalisasi berbasis bukti

Content Creative memilih judul dari pilihan yang diturunkan dari fakta didukung sumber. Sistem mempertahankan negasi, satuan, kata penghubung dan nama dengan kapitalisasi khusus. Jika tidak ada pilihan aman dalam 60 karakter, gunakan atribusi. Penjadwalan tetap terbatas pada draf AI awal. Uji khusus #644 memakai mode eksplisit untuk memperbaiki revisi AI kedua tanpa suntingan atau keputusan manusia.
Run 70 revisi 3 ID 23 berjudul “Polisi Menyiagakan 120 Personel di Puncak Bogor”. Satu klaim didukung ANTARA. Content Creative 549/68 token, QA 690/87 token, PASS. Setelah kuota pulih hanya QA diulang. Controller Studio dan aset privat JPEG 1080 × 1920 teruji langsung, tanpa login browser. Digest revisi 1 dan 2 cocok. Needs_review, nol persetujuan, auto-publish OFF. Tinjauan manusia wajib termasuk relevansi waktu laporan malam Tahun Baru.
Tes creative-revision, claim-continuation, radar-evidence dan web-evidence lulus. Rollback kode dari headline.o9L3YuxV saat worker idle. Pertahankan revisi, bukti dan master privat. Tidak ada migrasi.

### 1 Januari 2027 — Alternatif judul di Studio

Studio menampilkan hingga lima kandidat per slide dari aturan judul Content Creative untuk kalimat yang memiliki bukti tanpa konflik. Tidak ada panggilan model tambahan. Teks yang diubah menyembunyikan pilihan. Klik mengubah draf lokal dan membatalkan centang review. Simpan dan render tetap melalui QA.
Controller aktif #644 mengembalikan tiga alternatif, revisi ID 23 tetap needs_review tanpa persetujuan. Auto-publish OFF. Chromium fixture terisolasi pada 320, 390, 768 dan 1366 piksel lulus untuk pemilihan, pemulihan judul tersimpan, perubahan isi, perpindahan slide dan tanpa POST. Tidak menguji penyimpanan nyata agar revisi tetap utuh. PHP, TypeScript, build serta health dan aset HTTP 200 lulus. Peringatan ukuran JS 508,10 kB. Rollback berkas dan manifest dari alternatives.gTqybAYi.

### 1 Januari 2027 — Diagnosis foto RSS di Studio

Pemeriksaan kode aktif, controller dan transaksi baca PostgreSQL menemukan tautan gambar pada 753 dari 753 kandidat. Radar #644 memiliki satu tautan HTTPS. RadarProfile membuat ilustrasi netral. Studio membaca sampul dan foto unggahan dari revisi tanpa mengambil image_candidates. Revisi 23 menunggu review, hash sampul cocok dan tidak ada foto unggahan.
Pemeriksaan tidak mengunduh gambar penerbit atau menguji browser. Hak penggunaan belum diverifikasi. Editor dapat mengunggah foto berizin. Hanya dokumentasi diperbarui. Auto-publish tetap OFF.

### 1 Januari 2027 · Foto RSS dan hak gambar di Studio

Studio development aktif. Reviewer dengan izin media dapat memakai foto sumber utama di tiap slide. Gambar dimuat saat Studio dibuka. Server mengambil indeks dari kandidat revisi, tanpa menerima URL dari browser. Hanya HTTPS pada akcdn.detik.net.id dan ichef.bbci.co.uk. Semua alamat A harus publik. cURL terikat ke IPv4 yang diperiksa, memverifikasi TLS dan alamat tujuan, tanpa proxy atau redirect. Batas input 2 MiB. JPEG, PNG, dan WebP diperiksa dimensi lalu dikodekan ulang sebagai JPEG di sandbox. Pratinjau disimpan privat per kandidat dan URL. Penyimpanan revisi mencocokkan hash dan menyalin gambar privat beserta asal serta posisi tiap slide. Saat ini cache pratinjau belum memiliki jadwal kedaluwarsa.

Persetujuan memerlukan konfirmasi hak gambar untuk revisi tersimpan, termasuk unggahan manual. Keputusan mencatat digest dan konfirmasi pada event review. Editor tetap harus memeriksa izin dan atribusi sendiri. Minta revisi tetap tersedia tanpa konfirmasi hak. Auto-publish OFF.

Uji CLI development memakai controller dengan pengguna simulasi. #644 revisi 23 mengembalikan satu pilihan JPEG 360 × 203, no-store dan privat 0600. Sampel BBC 240 × 135. Foto dipasang di #644 dengan zoom 177%, dirender ke 1080 × 1920, lalu dibaca kembali beserta posisi dan asal. QA Hermes disimulasikan, transaksi dibatalkan dan berkas revisi uji dibersihkan. Tidak ada persetujuan nyata. Revisi 23 tetap needs_review. Hak hilang atau false ditolak, begitu pula hash berbeda, indeks salah dan pengguna tanpa izin media. Pengujian origin lokal menghasilkan /up 200, aset JS 200, halaman dan foto tanpa sesi 302. Belum menguji sesi editor melalui Cloudflare.

Perintah utama meliputi php -l, php tests/G3/guard.php (40 penolakan dan 2 positif), php tests/G3/preview.php (24), php tests/G4/rss-photo.php, npm run build, php artisan route:list --path=pipeline/rss-photo, curl lewat socket lokal dan node tests/Browser/rss-photo.cjs dengan direktori build aktif dari lingkungan fixture terisolasi. Peringatan Vite untuk JS 510,60 kB. Salinan kode dan manifest sebelum perubahan tersimpan di direktori privat rss-studio.fr50iXXp/backup. Rollback dengan memulihkan berkas dan manifest sebelumnya serta menonaktifkan rute baru. Pertahankan storage dan pemeriksaan hak gambar server bila revisi sudah dipakai.

#### Antislop, lingkup kontrol foto dan persetujuan

- R-37 dan Liveliness PASS. Referensi Studio, ENERGY 2 / RHYTHM 2 / MOTION 1. Kanvas menjadi fokus. Miniatur mengikuti pola pemilih slide.
- R-01, R-06, R-07, R-20, R-21, R-29, R-31 PASS. Permukaan gelap menjaga fokus foto, limau menandai pilihan, DM Sans memudahkan pembacaan label pendek. Grid tipis khusus area kerja disetujui operator.
- R-05, R-11, R-30, C-1, C-3 PASS. Pilihan di dekat unggahan, jarak terpisah dari persetujuan dan radius mengikuti kontrol Studio. Tidak menambah panel atau ilustrasi.
- R-02, R-15, R-16 PASS. Label Pakai di slide dan Atur posisi menjelaskan tindakan. Teks baru tanpa jargon pemasaran atau tanda pisah panjang.
- R-17, R-23, R-36, R-38, C-5 PASS. Foto dan nomor bersumber dari data editor. Izin gambar tidak diasumsikan. Fixture hanya pada pengujian.
- R-03, R-34, C-4 PASS. Chromium pada 320, 390, 768 dan 1366 px, tema gelap Studio. Tidak ada overflow horizontal. Pilihan dan label minimal 44 px.
- R-25 PASS. Teks baru terhadap latar aktif #343c44 minimal 5,14:1. Label berada di luar foto.
- R-27 PASS. Diuji saat kosong, memuat, gagal dan coba lagi hingga foto tampil.
- R-32, R-39 PASS. Enter pada tombol foto memindahkan fokus ke kanvas. Panah menggeser foto. Tombol dan checkbox berlabel, fokus terlihat, kursor serta status tekan dan nonaktif dibedakan.
- R-33, R-40 PASS. Sumber diedit langsung. Miniatur 88 × 52, ruang status dicadangkan. Web Vitals tidak diukur.
- R-26, R-35, C-2 PASS. Build aktif dibaca dari manifest. Klik foto membuka crop. Seret mengubah posisi. Zoom hingga 300%, reset kembali 100%. Slide 2 dapat dipilih, foto dihapus, dipakai ulang dan dipindahkan. Hasil render kembali ke gambar tersimpan. Terapkan mengirim hash serta dua posisi terpisah. Batalkan edit dan Pulihkan sampul mengembalikan gambar. Centang tinjauan saja tetap mengunci Setujui. Centang hak membuka Setujui. Minta revisi berhasil tanpa hak. Kedua keputusan hanya dikirim ke fixture. Empat ukuran bebas error konsol.
- Blok di luar lingkup perubahan tidak dinilai.

### 1 Januari 2027 · Verifikasi koneksi Hermes dengan 9Router

Pada sekitar 13.07 WIB, gateway Hermes dan 9Router aktif. Health gateway dan halaman login router mengembalikan 200. Gateway memakai AIAgent dengan tujuan 127.0.0.1 port 20128 dan menetapkan groq/openai/gpt-oss-120b. Dalam 24 jam, 87 dari 87 catatan Hermes bermeter cocok dengan permintaan sukses di 9Router menurut rentang waktu dan jumlah token masuk serta keluar. Terakhir Trend Research 12.56.04 WIB. Pencocokan memakai metrik, tanpa isi percakapan atau ID permintaan. Koneksi provider lain di router tidak otomatis dipilih gateway. Tidak ada inferensi baru, perubahan layanan atau konfigurasi. Pertahankan rute Groq Free Tier yang disetujui.

### 1 Januari 2027 · Cadangan provider gratis Hermes

HTTP 429 Groq terkonfirmasi di 9Router. Operator menyetujui dua koneksi Gemini Free Tier tanpa penagihan serta OpenRouter Free. Gateway development memprioritaskan groq/openai/gpt-oss-120b, gemini/gemini-3.1-flash-lite, lalu openrouter/openrouter/free. 9Router mengelola kedua koneksi Gemini. Tidak memakai combo lama atau CodeBuddy. Gateway menghormati masa tunggu router dan melewati Groq selama lima menit setelah 429. Waktu inferensi terbatas, sehingga percobaan berikutnya hanya berjalan jika masih ada waktu. Keputusan QA yang valid tidak memicu perpindahan. Sinyal groq_quota dipertahankan untuk kompatibilitas pemulihan antrean. Konfirmasi operator menjadi dasar status akun gratis Gemini. Tagihan akun tidak diperiksa.

Build aktif. Gateway dan worker dimuat ulang saat idle. Status layanan termasuk 9Router aktif, health tujuh tahap dan /up 200. Tanpa migrasi, perubahan kredensial atau publikasi. Auto-publish OFF dan review manusia wajib. Peristiwa baru di dashboard Agen menampilkan provider. Agent run yang selesai mencatat rute model dan tetap memeriksa profil saat melanjutkan tugas.

Uji sintetis dengan 429 simulasi dan jawaban nyata berhasil memakai Gemini lalu OpenRouter Free. Satu percobaan awal OpenRouter mencapai batas keluaran. Uji ulang lulus dan batas minimum keluaran OpenRouter dinaikkan menjadi 3072. Respons terpotong ditolak. Uji aktif Gemini untuk news-intelligence 58 + 53 token dan final_qa satu slide 340 + 34 cocok unik dengan 9Router. Validasi kontrak QA lulus. Uji PHP simulasi menerima ketiga rute dan menolak rute lain. Fixture tujuh slide dengan rollback mencapai needs_review setelah dua penundaan tanpa mengulang tahap sukses. Berita nyata tidak diproses manual. Radar #800 run 73 sudah terblokir oleh keputusan REVISE dengan satu risiko sebelum aktivasi, perlu tinjauan fakta tersendiri.

Pemeriksaan utama memakai systemctl --user, kueri baca SQLite dan PostgreSQL, php -l, python3 -IB tests/G4/free_routes.py, tests/G4/provider_status.py, tools/g4/test_metrics.py, npm run build, tests/G4/draft-count.php dan probe socket privat. Rollback saat idle memakai kode dan manifest yang disimpan di free-routes.BQVprYKK/backup. Pertahankan pembacaan profil model cadangan untuk checkpoint baru jika mengembalikan prioritas hanya ke Groq.

### 1 Januari 2027 · Diagnosis status Terhenti

Sekitar 19.38 WIB, kueri baca sesuai filter Antrean Berita menunjukkan enam proses g4_blocked. Worker, scheduler, gateway Hermes dan 9Router aktif. #738 run 76 gagal pada Trend Research. Metrik Gemini mencatat invalid, tanpa rincian respons. Run 75 sebelumnya meminta revisi karena bukti verifikasi kurang. #800 dan #300 meminta revisi pada pemeriksaan fakta terkait verifikasi independen. #551 dan run 71 #644 mengalami gangguan provider. #644 run 70 tetap siap ditinjau. #363 gagal saat humanize tanpa rincian penyebab. Periksa bukti pembanding sebelum mencoba kembali. Tidak ada pemrosesan ulang, perubahan aplikasi atau publikasi.

### 1 Januari 2027 · Pemulihan Antrean Berita G4

Aktif di development dengan persetujuan operator. Gateway Hermes dan worker dimuat ulang saat idle. Tanpa migrasi, pemrosesan ulang berita nyata, panggilan model eksternal dalam uji, atau publikasi. Auto-publish OFF dan tinjauan manusia tetap wajib.

- Gangguan teknis sementara diberi dua kesempatan otomatis per tahap. Waktu tunggu minimal 90 dan 180 detik, atau 5 dan 10 menit saat penyedia terbatas. Worker memeriksa hasil tahap sebelumnya dan melanjutkan tahap gagal. Waktu eksekusi mengikuti scheduler, jeda global dan ketersediaan penyedia.
- Antrean menampilkan satu entri terkini per berita yang tertahan dan mengutamakan draf yang sudah ada. #644 tetap needs_review. Riwayat kegagalan tidak dihapus.
- Pemeriksaan baca setelah aktivasi menemukan empat berita dengan opsi Lanjutkan tahap. Profil dan hasil terdahulu cocok untuk #877, #757, #551 (riset tren) dan #363 (penyuntingan bahasa). #738, #800 dan #300 memerlukan Cari pembanding. Pilihan ini mengantrekan pencarian baru. Jika tidak ada penerbit pembanding baru, sistem menahan proses sebelum agen pertama.
- Fixture transaksi rollback lulus untuk batas percobaan, permintaan ganda, penolakan profil yang tidak cocok, penahanan tanpa bukti, serta tujuh slide sampai needs_review. Uji Chromium lokal lulus pada 320, 390, 768 dan 1366 piksel. Uji tidak membuktikan keberhasilan respons penyedia nyata berikutnya.
- Berikutnya editor dapat memilih satu berita di Antrean Berita, tab Terhenti, lalu memeriksa hasilnya di Studio. Lihat docs/gates/G4-Pipeline.md untuk bukti dan rollback.

#### Pemeriksaan aktivasi

- Pengecekan awal dan akhir memakai systemctl --user is-active, pemeriksaan proses anak dan koneksi socket, penghitung pekerjaan Redis, serta kueri baca PostgreSQL. Worker, scheduler, Hermes dan 9Router aktif setelah pemasangan. Tidak ada perubahan DNS, firewall, secret atau layanan data.
- Pemeriksaan kode memakai php -l, git diff --check, python3 -IB untuk tests/G4/free_routes.py, provider_status.py, draft_stages.py dan radar_gateway.py. Uji mencakup rotasi rute gratis, batas input, pemakaian checkpoint satu kali, dan pemisahan pembanding fakta dari data tren. Ketiadaan data tren mewajibkan coverage unavailable dan daftar sinyal kosong. Data lama #757 dan #877 menunjukkan ketidaksesuaian sinyal, penyebab spesifik di sisi model belum terbukti.
- Build npm run build lulus dengan peringatan ukuran bundel. Salinan rilis diperiksa dengan cmp. systemctl --user restart dijalankan untuk newsroom-hermes-gateway dan newsroom-private-worker. php artisan route:list --path=recover memperlihatkan POST pemulihan. Endpoint memerlukan pengguna aktif dengan hak select-news. Aksi yang tidak sesuai, percobaan ganda dan profil yang berubah ditolak. Status dibaca lagi di dalam transaksi.
- Probe curl --unix-socket pada origin privat menghasilkan /up 200, /login 200, /pipeline 302 tanpa login, berkas JavaScript 200, dan /health Hermes 200. Verifikasi data memakai controller Inertia dengan transaksi baca saja. Dua belas entri terlihat, tujuh tertahan, dua menunggu tinjauan dan tiga sudah disetujui. Uji tidak melibatkan sesi pengguna di Cloudflare.
- CLI Laravel dengan tests/G4/draft-count.php dan queue-recovery.php memakai data sintetis dalam transaksi rollback. Dua kegagalan format di strategi diikuti keberhasilan. Agen sebelumnya tidak diulang. Tiga kegagalan berturut-turut pada tahap pertama menghasilkan g4_blocked. Saat bukti belum ada, tidak ada profil atau panggilan agen baru. Hasil render fixture dibersihkan.
- Rollback saat idle menggunakan salinan privat queue-recovery.Amk0e3Dl/backup. Pulihkan berkas app, routes, resources, manifest Vite dan tiga skrip runtime (gateway.py, synthetic.py, stages.py) ke lokasi semula. Keluarkan QueueRecovery.php dari rilis setelah route dan pemanggil dipulihkan. Muat ulang gateway dan worker, lalu ulangi probe. Periksa dahulu checkpoint aktif selain groq_quota karena versi lama belum mengenal alasan baru. Jangan menghapus riwayat atau mengulang tahap yang selesai.

#### Antislop DURING · pemeriksaan perubahan terbatas

- R-02, R-15, R-16 PASS. Teks menyebut tahap dan tindakan spesifik. Tidak ada slogan atau tanda pisah panjang.
- R-03 PASS. tests/Browser/queue-recovery.cjs dijalankan dengan node pada aset hasil build. Lebar dokumen sesuai viewport 320, 390, 768 dan 1366 piksel saat daftar terisi dan kosong.
- R-17, R-36, R-38 PASS. Angka antrean berasal dari kueri. Waktu berikutnya adalah batas paling awal dari retry_at. Contoh hanya ada di fixture. Lighthouse dan Web Vitals tidak diukur.
- R-24, R-26 PASS. Filter Terhenti menuju /pipeline?status=blocked. Tombol Lanjutkan tahap mengirim POST recover/resume dan Cari pembanding mengirim POST recover/evidence. Route server terdaftar. Tautan Kembali ke Radar memakai /radar.
- R-25 PASS. Perhitungan luminans terhadap panel #14171c menghasilkan rasio 15,73 untuk teks utama, 8,70 untuk keterangan dan 9,58 untuk status tertahan. Tahap dan alasan terbaca tanpa mengandalkan warna.
- R-27 PASS. Putus koneksi simulasi memunculkan peringatan. Selama permintaan, tombol menampilkan Mengantrekan dan aksi lain terkunci. Setelah kedua permintaan, daftar kosong menampilkan pesan.
- R-32, R-39 PASS. Shift+Tab memindahkan fokus ke tombol dengan garis fokus. Enter menjalankan aksi. Tombol asli bernama per kandidat, tinggi minimal 44 piksel dan kursor pointer.
- R-33, R-34 PASS. Perubahan ditulis langsung pada komponen dan menggunakan tema aplikasi yang ada.
- R-35 PASS. Chromium terisolasi dengan respons fixture memeriksa klik filter, Enter saat koneksi terputus, Enter untuk melanjutkan, dan ketuk atau klik Cari pembanding. Dua POST sukses per ukuran, daftar dimuat ulang dan konsol bersih.
- R-37, R-40 PASS. Tidak ada media, dekorasi atau skrip pihak ketiga baru. Pesan tahap berada di dalam baris berita.
- Liveliness dan C-1 sampai C-5 PASS. ENERGY 2 / RHYTHM 2 / MOTION 1. Hierarki judul, alasan dan tombol mengikuti baris Radar. Aksen limau menandai navigasi aktif dan fokus. Gerak terbatas pada umpan balik kontrol. Identitas dan tipografi aplikasi tetap sama.
- Blok di luar perubahan terbatas ini tidak berlaku.
