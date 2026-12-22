# Pemeriksaan ulang konfigurasi Meta

Operator memperbarui lima variabel dan meminta pemeriksaan. Memori serta config/social.php dibaca.

META_APP_ID, META_APP_SECRET, META_CONFIG_ID, ID_aplikasi_Threads dan Threads_APP_SECRET terisi serta cocok dengan konfigurasi yang dimuat Laravel CLI. ID numerik dan tidak ada spasi tepi. Masing-masing nama memiliki satu entri. Cache konfigurasi tidak aktif. Instagram ready, Threads nonaktif.

THREADS_APP_SECRET juga ada dan diprioritaskan kode. Nilai yang dimuat cocok dengan Threads_APP_SECRET saat diperiksa. Kedua nama perlu dijaga konsisten atau disatukan pada pengeditan konfigurasi berikutnya.

META_APP_ID berbeda dari App ID yang sebelumnya dicatat. Jangan menganggap bukti registrasi URI dan izin aplikasi lama berlaku untuk aplikasi baru. Nama aplikasi baru, kepemilikan Configuration ID dan kecocokan secret di Meta belum diverifikasi. Tidak ada kredensial dikirim ke provider atau dicatat dalam memori.

Listener lulus 54 pemeriksaan lokal. Tidak ada perubahan .env atau kode aplikasi. Pengujian ini membuktikan pembacaan konfigurasi lokal, belum membuktikan penerimaan Meta atau keberhasilan OAuth.
