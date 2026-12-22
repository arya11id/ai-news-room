# Pemeriksaan panel Cadangan

19 Desember 2026 WIB · antislop DURING · lingkup komponen di Ruang Redaksi

Arah desain mengikuti [spesifikasi UI](../../08_UI_UX.md) dan [tampilan G1](G1-UI.md). Panel operasional untuk admin redaksi memakai ENERGY 2, RHYTHM 2 dan MOTION 1. Bukti interaksi ada di [pengujian Edge](../../tests/Browser/foundation.mjs). Data uji memakai database dan penyimpanan terpisah.

| Aturan | Hasil dan bukti |
|---|---|
| R-02 | PASS. Bahasa Indonesia langsung dan tanpa tanda pisah panjang. |
| R-03 | PASS. Lebar 320, 375, 768, 1024 dan 1366 px tanpa luapan horizontal. Pemeriksaan kontrol aktif minimal 44 px. |
| R-17 | PASS. Waktu dan ukuran berasal dari metadata arsip lokal. |
| R-18 | PASS. Tidak ada testimoni. |
| R-23 | PASS. Menggunakan halaman, navigasi dan identitas yang tersedia. Tidak membuat aset. |
| R-24 | PASS. Navigasi tetap memakai halaman dashboard yang sudah tersedia. |
| R-25 | PASS. Pemeriksaan axe di halaman gelap termasuk keadaan formulir dan hasil backup. |
| R-26 | PASS. Buat cadangan mengantrekan pekerjaan dan menghasilkan arsip. Atur jadwal membuka formulir. Batal menutupnya. Simpan jadwal menolak isian kosong lalu menyimpan 02.30 WIB. Ubah jadwal membuka kembali formulir. Nonaktifkan jadwal mengembalikan kontrol awal. |
| R-27 | PASS. Status awal memuat data, antrean menonaktifkan tombol dan hasil tampil setelah worker selesai. Respons uji yang tidak dapat dibaca memunculkan Periksa kembali. Klik ulang memuat keadaan tanpa arsip. |
| R-28 | PASS. Tidak ada FAQ. |
| R-32 | PASS. Tombol native, input waktu berlabel dan fokus tampak. Enter pada Atur jadwal membuka formulir. |
| R-33 | PASS. Perubahan langsung pada komponen React. |
| R-34 | PASS. Memakai tema editorial gelap G1 yang diuji. |
| R-35 | PASS. Build TypeScript dan Vite berhasil. Interaksi desktop dan seluler pada Edge mencakup aksi di R-26. Pemeriksaan browser dan axe tidak melaporkan masalah. |
| R-36 | PASS. UI menyebut pembuatan ZIP dan lokasi lokal. Pemulihan penuh hanya tersedia melalui skrip terpisah. |
| R-37 | PASS. Arah desain dan ketiga parameter ditetapkan sebelum implementasi. |
| R-38 | PASS. Panel hanya tampil bagi admin. Tidak menampilkan data contoh pada aplikasi aktif. |
| R-39 | PASS. Region berjudul Cadangan, status aria-live, label waktu, tombol native dan gaya fokus, hover, aktif serta disabled bawaan proyek. |
| R-40 | PASS. Tidak ada media atau skrip eksternal baru. Area status memiliki tinggi minimum. Web Vitals lapangan tidak diukur. |
| R-01, R-06, R-20, R-21, R-29 | PASS. DM Sans dan angka tabular menjaga keterbacaan jam serta ukuran. Aksen limau tetap menandai fokus dan aksi utama redaksi. |
| R-05, R-11, R-14, R-31 | PASS. Garis pemisah dan jarak atas membedakan pengelolaan data dari identitas akun. Tombol sekunder selebar panel memudahkan akses satu tangan. Jadwal terbuka sesuai kebutuhan. |
| R-15, R-16 | PASS. Setiap label menyebut tindakan dan objek yang dikelola. |
| R-19, R-30 | PASS. Umpan balik mengikuti interaksi bawaan aplikasi. Tidak ada animasi dekoratif atau peniruan produk lain. |
| C-1 sampai C-5 | PASS. Panel memakai data arsip aktual, satu aksi manual dan pengaturan waktu yang diuji. |

Bagian di luar perubahan ini seperti aset, ilustrasi, navigasi baru dan tema tambahan tidak berlaku.
