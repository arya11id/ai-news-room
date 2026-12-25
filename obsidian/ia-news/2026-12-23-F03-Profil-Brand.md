# F03 Manajemen profil brand
23 Desember 2026. Admin lokal mengelola profil lewat /brands. Tabel brand_profiles dipakai tanpa migrasi. Logo di disk lokal privat, profil berversi untuk mendeteksi konflik edit, tautan satu brand per akun dipisahkan dari grup media. Nonaktif mempertahankan tautan. Riwayat mencatat profil dan perubahan tautan.
Dua tes awal gagal 404. Setelah implementasi, build, 58 tes dan 1528 asersi lulus. Edge lima lebar tanpa temuan axe atau galat browser. Tiga rute sudah dicache. Rincian di docs/gates/F03-Brand-Profile.md.
Data uji terisolasi, tidak ada perubahan akun operator. Belum menguji restore logo atau snapshot revisi hasil render. Tahap berikutnya verifikasi profil dengan aset pilihan operator. G2 tetap terbuka.
