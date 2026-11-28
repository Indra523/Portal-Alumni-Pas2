-- Profil dan prestasi di bawah ini sepenuhnya fiktif.
-- Menjalankan seed lagi mempertahankan perubahan admin pada slug yang sudah ada.
START TRANSACTION;

INSERT INTO alumni_spotlights (
    slug, name, program, graduation_year, field, headline, summary,
    story, achievements, photo, portfolio_url, is_demo, featured, status
) VALUES
(
    'kisah-demo-ayu',
    'Ayu Rengganis',
    'Multimedia',
    2021,
    'Desain visual',
    'Membangun portofolio dari desain sehari-hari',
    'Ayu mengembangkan kemampuan desain dengan membuat identitas visual untuk produk dan kegiatan di sekitarnya. Ia melatih kepekaan terhadap kebutuhan pengguna lewat proses revisi.',
    CONCAT_WS(CONCAT(CHAR(10), CHAR(10)),
        'Ayu mulai mengumpulkan karya sejak di sekolah. Ia memilih tiga tugas yang menurutnya paling mewakili kemampuannya, lalu menulis ulang masing-masing sebagai studi kasus singkat. Ia menjelaskan tujuan desain, keputusan yang diambil, dan perubahan setelah mendapat masukan.',
        'Dalam contoh proyek kemasan, ia memperbaiki hierarki informasi setelah beberapa orang kesulitan menemukan komposisi dan ukuran produk. Pengalaman itu membuatnya terbiasa menjelaskan alasan setiap perubahan, sebuah kebiasaan yang ia bawa saat menyusun portofolio.'
    ),
    CONCAT_WS(CHAR(10),
        'Menyusun seri studi kasus desain kemasan dan poster promosi.',
        'Membuat templat presentasi untuk membantu rekan menyusun portofolio.',
        'Mendokumentasikan hasil uji baca dan perubahan desain.'
    ),
    'demo-ayu.webp',
    NULL,
    1,
    1,
    'published'
),
(
    'kisah-demo-raka',
    'Raka Wiratama',
    'Teknik Komputer dan Jaringan',
    2020,
    'Jaringan komputer',
    'Merawat jaringan dengan dokumentasi yang rapi',
    'Raka mengubah latihan jaringan di sekolah menjadi proyek yang dapat diuji ulang. Ia menulis panduan konfigurasi agar tim dapat mencari sumber gangguan secara sistematis.',
    CONCAT_WS(CONCAT(CHAR(10), CHAR(10)),
        'Raka tertarik pada jaringan komputer setelah belajar bagaimana pengaturan kecil bisa menentukan apakah perangkat saling terhubung. Ia membuat laboratorium mini, menggambar topologi, lalu mencatat cara mengembalikan jaringan ke kondisi awal setelah setiap latihan.',
        'Di salah satu simulasi, koneksi putus setelah perubahan konfigurasi. Dengan catatan yang ia susun, tim dapat mengulangi pengujian dan menemukan bagian yang bermasalah. Ia kemudian menyederhanakan panduan supaya mudah diikuti oleh anggota baru.'
    ),
    CONCAT_WS(CHAR(10),
        'Membuat laboratorium jaringan mini untuk latihan konfigurasi.',
        'Menyusun diagram topologi, daftar pemeriksaan, dan panduan pemulihan.',
        'Membagikan metode pencatatan gangguan dalam sesi belajar bersama.'
    ),
    'demo-raka.webp',
    NULL,
    1,
    1,
    'published'
),
(
    'kisah-demo-nisa',
    'Nisa Arawinda',
    'Perhotelan dan Jasa Pariwisata',
    2022,
    'Wirausaha kuliner',
    'Membangun usaha kuliner dari keterampilan pelayanan',
    'Nisa menerapkan keterampilan pelayanan dan kebersihan dari sekolah saat merintis usaha makanan rumahan dengan sistem prapesan.',
    CONCAT_WS(CONCAT(CHAR(10), CHAR(10)),
        'Nisa mengawali usahanya dengan satu menu dan jumlah pesanan terbatas. Ia mencatat kebutuhan bahan, waktu produksi, serta komentar pelanggan untuk menentukan penyesuaian pada pesanan berikutnya.',
        'Pelajaran pelayanan tamu membantunya menyusun cara menerima pesanan dan merespons keluhan. Ia kemudian membuat lembar kerja yang memisahkan jadwal belanja, persiapan, dan pengiriman agar semua pesanan dapat diperiksa sebelum diserahkan.'
    ),
    CONCAT_WS(CHAR(10),
        'Membuat lembar biaya produksi dan daftar pemeriksaan pesanan.',
        'Mengembangkan prosedur kebersihan dan pengemasan.',
        'Memperbaiki alur prapesan dari masukan pelanggan.'
    ),
    'demo-nisa.webp',
    NULL,
    1,
    1,
    'published'
)
ON DUPLICATE KEY UPDATE slug = alumni_spotlights.slug;

COMMIT;
