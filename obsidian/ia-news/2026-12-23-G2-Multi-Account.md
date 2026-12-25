# Pengelolaan multi-account
23 Desember 2026. Pengguna dengan izin social.connect dapat mengelola alias dan grup media bersama serta memilih satu akun utama per platform. Data disimpan di app_settings, dengan kunci transaksi per platform. Pemutusan koneksi menghapus pilihan utama. Pengaturan tidak memberi izin terbit. Riwayat dan ekspor memakai ID akun serta sumber kejadian sosial. Tidak ada perubahan kredensial atau migrasi.
Tes awal 404 sebelum rute dibuat. Setelah implementasi, build dan 57 tes dengan 1474 asersi lulus termasuk isolasi akun dan platform, akses Viewer, CSV, pemutusan, Redis, worker dan scheduler tes. Cache rute diperbarui dan PATCH terdaftar.
Antislop DURING, pemeriksaan perubahan halaman yang ada
- PASS tampilan. Hierarki tipografi dan warna Ruang Redaksi dipertahankan. Nama asli tetap terlihat. Formulir terbuka sesuai permintaan.
- PASS interaksi. Selector platform awal diperbaiki. Edge menggabungkan pencarian alias dan filter platform, kondisi dan grup. Hapus filter mengembalikan daftar. Atur akun membuka formulir, Batal menutup, Simpan memperbarui label, Lepas dan Jadikan akun utama mengubah penanda. Riwayat membuka hasil khusus akun.
- PASS aksesibilitas otomatis. Lebar 320, 375, 768, 1024, 1366 tanpa overflow, kontrol di bawah 44 piksel, kesalahan browser atau temuan axe. Bukti test-results/account-settings-*.png.
Edge memakai respons sintetis. Persistensi diuji terpisah lewat Laravel dan PostgreSQL pengujian. Belum ada uji dua akun Meta aktual. G2 terbuka.
