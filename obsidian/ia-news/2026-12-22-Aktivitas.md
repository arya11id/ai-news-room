# Konkurensi OAuth dan Aktivitas

## Rekomendasi sebelum uji malam

Inspeksi Social.tsx, AccountStatus dan RefreshSocialToken menunjukkan tombol hanya muncul saat memenuhi syarat. Usulan berikutnya adalah menampilkan waktu kelayakan manual, jendela otomatis dan tautan riwayat Threads. Hanya catatan berubah. Tidak ada uji aktual, perubahan token atau penjadwalan.

Menindaklanjuti [[2026-12-22-QA-Meta-Manual]]. ThreadsTest memakai Redis uji dan HTTP tiruan dengan dua urutan berselang dalam satu proses. Jam tes beku awalnya membuat lock kedaluwarsa sebelum timeout. Gunakan waktu penerbitan sintetis. Lock manual sekarang langsung menolak benturan, mencatat refresh_blocked dan mengembalikan 503 untuk simulasi kegagalan koneksi Predis saat penguncian yang semula 500. Timeout provider mempertahankan token uji.

Admin dapat membuka /activity, melihat tiga aktivitas terbaru pada dashboard dan mengunduh CSV sesuai filter. ActivityLog memetakan dua tabel lama tanpa migrasi. Pemeriksaan lokal memetakan 46 entri lama. Aktivitas sesi, permintaan ekspor dan perubahan jadwal dicatat sejak penambahan fitur. Cache rute diperbarui. Log tidak memiliki rute pengubahan dan belum memiliki proteksi antimanipulasi pada tingkat database.

Tes rute semula 404. Tes Edge memerlukan label eksplisit dan selector tautan yang tepat. Pemeriksaan ukuran diperbaiki agar kontrol tersembunyi diukur saat filter terbuka. Akhirnya 46 tes, 993 asersi, Redis, scheduler, build dan Edge lima lebar lulus. Laporan di docs/gates/G2E-Activity.md.

Tidak ada OAuth aktual atau penjadwalan baru. Selanjutnya uji aktual Threads setelah 21.08.10 WIB dan periksa riwayat. G2 tetap terbuka.
