# G2E | QA ketahanan OAuth | 23 Desember 2026

Siklus Manual Development Mode diuji dengan newsroom stop lalu newsroom start. Setelah pemulihan, G0 Callback, G1 Redis dan G1 Scheduler kembali ON.

Regresi social lulus 39 tes dan 1347 asersi. Status akun serta notifikasi memiliki cakupan regresi untuk expired, reconnect, renew, automatic dan pemulihan.

Refresh token aktual belum dieksekusi. Guard menolak Threads karena issued_at belum berumur 24 jam. Instagram dan Facebook Pages belum masuk jendela refresh 14 hari. Tidak ada bypass guard, perubahan tanggal, atau pemaksaan API. Ini adalah batas keamanan yang dipertahankan.

Koneksi dan callback langsung sebelumnya lulus 6/6. G2 tetap terbuka sampai refresh aktual berada pada jendela yang sah dan bukti App Review eksternal tersedia. G3 tetap tertahan.
