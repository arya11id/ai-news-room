# G5 · Pemeriksaan awal publikasi, 1 Januari 2027

Lingkup development. Pemeriksaan lokal tanpa mengirim permintaan ke platform. Tidak ada perubahan runtime, layanan, kredensial atau data. Auto-publish OFF. Persetujuan redaksi tidak memberi izin untuk mengirim ke akun tertentu.

| Radar | Revisi | Master | QA | Bukti persetujuan |
| --- | --- | --- | --- | --- |
| #865 | 32 | 5 | PASS | Hak gambar dikonfirmasi dan digest cocok |
| #345 | 27 | 5 | PASS | Hak gambar dikonfirmasi dan digest cocok |
| #362 | 13 | 5 | PASS | Event lama tidak membuktikan hak gambar dan kecocokan digest |
| #390 | 12 | 5 | PASS | Event lama tidak membuktikan hak gambar dan kecocokan digest |

Semua master #865 dan #345 berupa JPEG privat 1080×1920. Belum ada varian feed Instagram 1080×1350 yang ditata ulang sesuai 26_RENDERER_9x16.md. Untuk #362 dan #390, minta tinjauan ulang sebelum dipertimbangkan. Pemeriksaan gabungan gagal sehingga tidak dapat disimpulkan bahwa berkas berubah.

Status akun tersimpan dari verifikasi 29 Desember 2026 menunjukkan Instagram dan Threads connected_ready dengan kemampuan allowed. Facebook Pages connected_limited dan unverified. Status terkini di platform belum diuji.

Rute /media-trial/check hanya memeriksa unggahan privat dan izin lokal. Rilis tidak memiliki rute pengiriman dari revisi atau tabel dengan nama mengandung publish. Pemeriksaan menggunakan git rev-parse, git status, grep pada rute dan kode lokal, PHP CLI dengan SET TRANSACTION READ ONLY, AccountDirectory, ReviewStore::digest dan getimagesizefromstring. Tidak ada data pribadi dalam laporan.

Langkah berikutnya adalah memilih konten dan tujuan, memeriksa pratinjau varian lalu meminta persetujuan spesifik sebelum pengiriman nyata. Simulasi tidak boleh memanggil API posting. Tidak diperlukan rollback server.
