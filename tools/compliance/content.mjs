export const operator = 'Arya Wiratama'
export const contact = 'meccacoding@gmail.com'
export const ready = true
export const pages = {
    '/': { title: 'Panduan pengguna', hint: 'Panduan koneksi akun dan pengelolaan data AI Newsroom.' },
    '/privacy': {
        title: 'Kebijakan privasi', nav: 'Privasi', next: '/data-deletion',
        hint: 'Data yang diakses dan alasan kami menyimpannya.',
        intro: 'Saat Anda menghubungkan akun, AI Newsroom menggunakan data dari platform untuk mengenali akun yang dipilih dan memeriksa status aksesnya.',
        sections: [
            ['Data yang kami terima',
                'Instagram dan Threads memberikan pengenal akun dan nama pengguna. Untuk Halaman Facebook, kami juga menerima nama Halaman, pengenal pengguna yang memberi akses, daftar izin dan tugas yang dapat dilakukan pada Halaman.',
                'Kami mencatat status koneksi, waktu verifikasi, masa berlaku akses jika tersedia, riwayat perubahan dan status baca notifikasi. Saat masuk ke ruang kerja, kami menggunakan nama, email, peran dan sesi pengguna.'],
            ['Cara data digunakan',
                'Admin menggunakan informasi ini untuk memilih akun, memverifikasi izin, memantau koneksi dan menangani akses yang perlu diperbarui. Daftar pilihan sementara berlaku hingga lima menit.',
                'Token akses disimpan terenkripsi untuk melakukan pemeriksaan dan pembaruan yang didukung platform. Token tidak ditampilkan pada halaman akun atau diberikan kepada agen AI. Menghubungkan akun tidak mengaktifkan publikasi otomatis.'],
            ['Akses dan layanan lain',
                'Anggota redaksi dengan izin yang sesuai dapat melihat informasi akun. AI Newsroom bertukar data dengan layanan Meta ketika Anda memberi izin, memeriksa akun atau memperbarui akses.',
                'Halaman informasi publik ini tidak memasang pelacak atau membaca sesi dashboard. Penyedia hosting dapat memproses alamat IP dan informasi permintaan untuk mengirim halaman dan menjaga keamanan.'],
            ['Penyimpanan dan penghapusan',
                'Memutus akun menghapus token lokal akun tersebut. Otorisasi bersama dapat tetap digunakan oleh Halaman lain yang masih terhubung. Identitas akun, riwayat dan salinan cadangan dapat tetap ada setelah pemutusan.',
                'Data akun sosial, log aktivitas, dan cadangan lokal disimpan sampai ada permintaan penghapusan yang telah diverifikasi. Penghapusan belum berjalan otomatis. Hubungi Arya Wiratama melalui alamat pada halaman Penghapusan data untuk meminta penanganan data dan cadangan Anda.'],
            ['Pilihan Anda',
                'Anda dapat mencabut izin melalui pengaturan platform, meminta informasi atau koreksi data, dan meminta penghapusan. Ikuti panduan penghapusan di bawah untuk mengajukan permintaan.'],
        ],
    },
    '/terms': {
        title: 'Syarat penggunaan', nav: 'Syarat', next: '/privacy',
        hint: 'Tanggung jawab pengelola dan pengguna akun.',
        intro: 'AI Newsroom digunakan oleh anggota redaksi yang diberi akses untuk mengelola akun sosial organisasi.',
        sections: [
            ['Wewenang pengguna', 'Hubungkan hanya akun milik Anda atau akun yang secara sah dipercayakan kepada Anda. Pastikan Anda berwenang memberi akses untuk setiap profil dan Halaman yang dipilih.'],
            ['Keamanan akun', 'Gunakan akun ruang kerja Anda sendiri. Jaga kerahasiaan sandi dan kode verifikasi. Laporkan akses yang tidak dikenali dan cabut izin jika kewenangan Anda telah berakhir.'],
            ['Konten dan persetujuan', 'Patuhi ketentuan platform, hak cipta dan privasi pihak lain. Pengguna bertanggung jawab atas materi yang dimasukkan ke ruang kerja. Setiap rencana penerbitan memerlukan pemeriksaan dan persetujuan manusia.'],
            ['Ketersediaan layanan', 'Perubahan izin, penghentian layanan atau kedaluwarsa akses dapat mengganggu koneksi. Pengelola dapat membatasi akses untuk menjaga keamanan. Anda dapat berhenti menggunakan layanan dan meminta penghapusan data.'],
        ],
    },
    '/data-deletion': {
        title: 'Penghapusan data', nav: 'Hapus data', next: '/contact',
        hint: 'Cara memutus koneksi dan meminta penghapusan.',
        intro: 'Anda bisa meminta penghapusan data meskipun sudah tidak dapat masuk ke AI Newsroom.',
        sections: [
            ['Putuskan koneksi', 'Jika Anda Admin, buka Akun Sosial, pilih akun yang sesuai, lalu pilih Putuskan dan konfirmasikan. Jika tidak memiliki akses Admin, Anda dapat langsung mengajukan permintaan.',
             'Untuk mencabut izin di sisi platform, buka pengaturan aplikasi terhubung pada layanan Meta yang bersangkutan dan hapus akses AI Newsroom. Periksa dampaknya pada akun lain yang berbagi izin.'],
            ['Ajukan permintaan', 'Hubungi pengelola dengan subjek “Penghapusan data AI Newsroom”. Sebutkan platform, nama pengguna atau nama Halaman dan data yang ingin dihapus. Gunakan alamat email yang dapat menerima balasan.',
                'Jangan sertakan sandi, token, kode verifikasi, tautan callback atau salinan dokumen identitas dalam pesan awal.'],
            ['Verifikasi dan tindak lanjut', 'Pengelola akan memeriksa kewenangan pemohon dan cakupan akun yang dimaksud agar data akun lain tetap terlindungi. Permintaan mencakup data yang dikelola AI Newsroom. Penghapusan akun atau unggahan di platform dilakukan melalui platform tersebut.',
                'Setelah memverifikasi kewenangan Anda, Arya Wiratama akan menangani penghapusan data yang diminta secara manual, termasuk meninjau salinan cadangan lokal yang terkait. Anda akan menerima balasan mengenai hasilnya dan data yang masih tersimpan beserta alasannya.'],
        ],
    },
    '/contact': {
        title: 'Kontak pengelola', nav: 'Kontak', next: '/data-deletion',
        hint: 'Bantuan akses akun dan permintaan privasi.',
        intro: 'Hubungi pengelola AI Newsroom jika Anda mengenali masalah akses, membutuhkan koreksi data atau ingin mengajukan pertanyaan privasi.',
        sections: [
            ['Pengelola layanan', operator, contact ? 'Gunakan alamat email di bawah untuk menghubungi pengelola.' : 'Alamat kontak publik belum dikonfirmasi. Untuk pengujian internal, hubungi Admin redaksi melalui jalur yang biasa Anda gunakan.'],
            ['Isi pesan', 'Sertakan platform, nama akun atau Halaman, dan ringkasan masalah. Jika terdapat kesalahan, sebutkan waktu kejadian dan pesan yang muncul setelah menyamarkan informasi pribadi.'],
            ['Keamanan laporan', 'Pengelola tidak memerlukan kata sandi, kode masuk, token atau cookie Anda. Jika menduga ada akses tanpa izin, segera periksa koneksi pada pengaturan keamanan platform.'],
        ],
    },
}
