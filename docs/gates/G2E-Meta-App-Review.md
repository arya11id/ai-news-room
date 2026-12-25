# G2E | Paket Kepatuhan App Review Meta

Status 23 Desember 2026. Paket internal untuk Instagram API, Threads API dan Facebook Pages. Halaman kepatuhan sudah dirilis melalui Cloudflare Tunnel. Dokumen ini belum merupakan pengajuan ke Meta. Tidak berisi App Secret, token atau data akun.

## Ringkasan produk

AI Newsroom menghubungkan akun sosial milik operator untuk menampilkan identitas akun dan menyiapkan publikasi yang selalu memerlukan persetujuan manusia. Auto-publish tetap OFF. Agent tidak menerima token sosial. Diagnostic Center hanya membaca identitas dan memeriksa callback HTTPS.

## Izin minimum yang diminta

| Produk | Izin atau akses | Tujuan reviewer |
|---|---|---|
| Instagram | Izin profil pada konfigurasi Unified Login aktif. Nama izin final harus dicocokkan di dashboard Meta | Menampilkan akun yang dipilih dan memeriksa identitas akun |
| Threads | `threads_basic` | Menampilkan profil Threads yang dipilih |
| Facebook Pages | `pages_show_list`, `pages_read_engagement` dan tugas Halaman yang diperlukan | Menampilkan Halaman yang dikelola dan memeriksa akses profil |

Kode saat ini meminta `threads_basic` dan memeriksa dua izin Facebook Pages tersebut. Instagram menggunakan Unified Login, yang tidak menuliskan scope pada URL karena izin ditentukan konfigurasi Meta. Cocokkan daftar izin Instagram dengan dashboard developer saat pengajuan. Jangan meminta izin posting atau insight sebelum fitur dan demonstrasinya tersedia.

## URL dan hasil verifikasi

| Kebutuhan | URL | Pemeriksaan dari PC operator |
|---|---|---|
| Privacy Policy | https://newsroom.guardianofnight.my.id/privacy | HTTP 200, nama pengelola tampil, tanpa label draf |
| Data Deletion Instructions | https://newsroom.guardianofnight.my.id/data-deletion | HTTP 200, tautan email tampil |
| Kontak | https://newsroom.guardianofnight.my.id/contact | HTTP 200, tautan email tampil |
| Callback Instagram | https://oauth-dev.guardianofnight.my.id/oauth/instagram/callback | GET kosong ditolak HTTP 400 |
| Callback Threads | https://oauth-dev.guardianofnight.my.id/oauth/threads/callback | GET kosong ditolak HTTP 400 |
| Callback Facebook Pages | https://oauth-dev.guardianofnight.my.id/oauth/facebook/callback | GET kosong ditolak HTTP 400 |

HTTP 400 pada callback kosong adalah perilaku yang diharapkan. Pemeriksaan ini tidak membuktikan URI sudah tercatat di dashboard Meta. Kelima halaman kepatuhan bergantung pada PC, preview port 18947 dan tunnel yang tetap menyala. Verifikasi dari jaringan independen masih diperlukan.

## Alur demo reviewer

1. Reviewer membuka halaman login resmi melalui tombol Hubungkan.
2. Reviewer menyetujui izin minimum pada akun penguji.
3. AI Newsroom menerima callback HTTPS pada URI yang terdaftar.
4. Admin memilih satu akun atau Halaman. Sistem menyimpan referensi akun terenkripsi pada backend.
5. Halaman Akun Sosial menampilkan status koneksi, kemampuan dan masa berlaku tanpa menampilkan token.
6. Diagnostic Center menjalankan uji identitas atau callback. Hasil audit hanya menyimpan status aman.
7. Publikasi tetap memerlukan human review dan persetujuan eksplisit.

## Data, privasi dan penghapusan

- Token hanya berada di backend Laravel pada penyimpanan terenkripsi.
- Token tidak masuk props Inertia, browser storage, log, queue payload atau agent Hermes.
- Data akun sosial dipakai untuk koneksi, verifikasi identitas dan operasi yang disetujui operator.
- Pemutusan akun menghapus token lokal. Identitas akun, riwayat dan cadangan dapat tetap tersimpan. Permintaan penghapusan dikirim ke meccacoding@gmail.com, diverifikasi oleh Arya Wiratama, lalu ditangani secara manual beserta peninjauan cadangan yang terkait. Halaman publik menjelaskan kebijakan penyimpanan sampai permintaan yang diverifikasi.
- URL Privacy Policy dan Data Deletion Instructions sudah tersedia. Pengisian dashboard Meta serta pengajuan review belum dilakukan.

## Bukti yang harus dilampirkan

- Tangkapan layar dashboard konfigurasi tiap produk dengan App ID tersamarkan.
- URI callback HTTPS yang tersimpan untuk tiap produk.
- Tangkapan layar alur login dan pemilihan akun tanpa token.
- Video singkat alur demo reviewer.
- URL kebijakan privasi publik.
- URL instruksi penghapusan data publik.
- Kontak dukungan aplikasi dan prosedur penghapusan.
- Bukti Business Verification jika diminta Meta.

## Pemeriksaan sebelum submit

- [ ] Nama aplikasi, domain, logo dan kontak sudah konsisten.
- [ ] Semua URI callback sama persis dengan konfigurasi lokal.
- [ ] Izin yang diminta adalah minimum dan memiliki demonstrasi nyata.
- [ ] Akun penguji memiliki peran yang sesuai pada aplikasi Meta.
- [x] Privacy Policy dan Data Deletion URL dapat diakses tanpa login dari PC operator.
- [ ] Uji kedua URL dari jaringan independen dan pastikan situs tetap tersedia saat reviewer memeriksa. Manual Development Mode saat ini bergantung pada PC operator.
- [ ] Uji kirim dan balas email kontak publik.
- [ ] Pastikan reviewer dapat mengikuti alur OAuth pada instans HTTPS terisolasi menggunakan akun uji Meta. Login aplikasi reviewer sudah lulus; callback reviewer belum terdaftar.
- [ ] Tidak ada secret, token, data pribadi atau URL lokal pada lampiran.
- [ ] App Review belum disubmit tanpa persetujuan operator.

Status saat ini tetap G2 terbuka. Koneksi dan callback langsung lulus 6/6, sedangkan refresh aktual dan bukti eksternal App Review masih tertunda. G3 tetap tertahan.

Instans reviewer terisolasi tersedia melalui HTTPS publik sesuai [panduan akses reviewer](G2E-Reviewer-Access.md). Login dan batas peran lulus dari PC operator melalui Cloudflare. Callback OAuth reviewer belum terdaftar di Meta; jaringan independen dan alur OAuth reviewer belum diuji. Pengajuan review belum siap.
