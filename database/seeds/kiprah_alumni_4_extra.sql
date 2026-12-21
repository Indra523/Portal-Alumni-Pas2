-- 4 tambahan profil & kisah demo Kiprah Alumni SMK Pasundan 2 Bandung.
-- Seluruh profil dan prestasi di bawah ini bersifat fiktif untuk demonstrasi portal.
-- Idempoten: mempertahankan data existing yang memiliki slug sama.

INSERT INTO alumni_spotlights (
    slug, name, program, graduation_year, field, headline, summary,
    story, achievements, photo, portfolio_url, is_demo, featured, status
) VALUES
(
    'kisah-demo-dimas',
    'Dimas Pratama',
    'Teknik Pemesinan (TM)',
    2021,
    'Manufaktur & CNC Presisi',
    'Menjaga Presisi Komponen Mesin Industri dengan Kalibrasi Terjadwal',
    'Dimas membawa kebiasaan membaca gambar teknik dan pengukuran mikrometer dari bengkel SMK ke lini produksi CNC presisi di Bandung.',
    CONCAT_WS(CONCAT(CHAR(10), CHAR(10)),
        'Sejak mengikuti praktik pemesinan bubut dan frais di sekolah, Dimas terbiasa mengecek toleransi ukuran komponen hingga satuan milimeter paling kecil. Kebiasaan mencatat parameter putaran spindel dan keausan pahat membuatnya cepat beradaptasi saat masuk ke bengkel manufaktur mitra industri.',
        'Ketika perusahaan tempatnya bekerja mulai menerapkan mesin CNC 3-axis untuk komponen otomotif ringan, Dimas ikut menyusun daftar periksa kalibrasi harian sebelum shift dimulai. Hasilnya, tingkat komponen cacat ukur dapat ditekan secara konsisten dan proses pergantian shift menjadi jauh lebih lancar.'
    ),
    CONCAT_WS(CHAR(10),
        'Menyusun SOP pemeriksaan alat ukur mikrometer dan jangka sorong sebelum operasi mesin.',
        'Menurunkan tingkat komponen reject pada lini pemesinan komponen bracket industri.',
        'Menjadi pendamping teknis bagi siswa PKL jurusan Teknik Pemesinan.'
    ),
    'demo-dimas.webp',
    NULL,
    1,
    1,
    'published'
),
(
    'kisah-demo-bagas',
    'Bagas Nugraha',
    'Teknik Kendaraan Ringan Otomotif (TKRO)',
    2020,
    'Diagnostik & Servis Otomotif',
    'Menggabungkan Ketelitian Mekanik dengan Pemindaian Sistem Elektronik Kendaraan',
    'Bagas mengembangkan keahlian diagnosis kelistrikan dan mesin kendaraan modern hingga dipercaya memimpin tim perawatan berkala.',
    CONCAT_WS(CONCAT(CHAR(10), CHAR(10)),
        'Berangkat dari ketertarikannya membongkar sistem kelistrikan mobil praktik di jurusan TKRO, Bagas mempelajari cara membaca kode kerusakan ECU menggunakan scanner diagnostik serta membandingkannya dengan kondisi fisik sensor di ruang mesin.',
        'Di bengkel resmi tempatnya berkarier, ia tidak hanya mengerjakan servis berkala, tetapi juga membuat catatan ringkas gejala kerusakan yang sering muncul pada kendaraan niaga ringan agar proses estimasi waktu pengerjaan ke pelanggan lebih akurat.'
    ),
    CONCAT_WS(CHAR(10),
        'Meraih sertifikasi uji kompetensi teknisi perawatan berkala kendaraan ringan.',
        'Menangani rata-rata 6 unit servis dan inspeksi diagnostik harian dengan tingkat kepuasan tinggi.',
        'Berbagi pengalaman perawatan kendaraan injeksi pada kegiatan bimbingan karier BKK.'
    ),
    'demo-bagas.webp',
    NULL,
    1,
    0,
    'published'
),
(
    'kisah-demo-rendi',
    'Rendi Maulana',
    'Teknik Sepeda Motor (TSM)',
    2022,
    'Bengkel Injeksi & Kelistrikan',
    'Merintis Layanan Servis Sepeda Motor Injeksi Berbasis Janji Temu',
    'Rendi memanfaatkan pengalaman praktik bengkel TSM dan pengelolaan stok suku cadang untuk membangun layanan perawatan motor harian.',
    CONCAT_WS(CONCAT(CHAR(10), CHAR(10)),
        'Setelah menimba pengalaman bekerja di bengkel resmi selama dua tahun pasca-kelulusan, Rendi memberanikan diri membuka layanan servis sepeda motor mandiri di kawasan Bandung Barat dengan sistem booking jadwal melalui pesan singkat agar pelanggan tidak perlu mengantre lama.',
        'Berbekal pemahaman sistem bahan bakar injeksi (PGM-FI) dan perawatan CVT yang ia kuasai sejak bangku SMK, ia menstandarkan transparansi pengecekan komponen aus kepada pemilik kendaraan sebelum melakukan penggantian suku cadang.'
    ),
    CONCAT_WS(CHAR(10),
        'Membangun layanan servis berkala berbasis penjadwalan online untuk komuter harian.',
        'Menyusun kartu riwayat perawatan pelanggan guna memantau masa ganti oli, busi, dan V-belt.',
        'Membuka kesempatan magang akhir pekan bagi siswa kelas XI jurusan TSM.'
    ),
    'demo-rendi.webp',
    NULL,
    1,
    0,
    'published'
),
(
    'kisah-demo-sinta',
    'Sinta Kartika',
    'Teknik Jaringan Komputer dan Telekomunikasi (TJKT)',
    2023,
    'Infrastruktur Fiber Optik',
    'Memastikan Koneksi Fiber Optik Pelanggan Stabil dengan Audit Redaman Berkala',
    'Sinta menekuni penyambungan kabel fiber optik dan pemetaan jalur distribusi jaringan sehingga gangguan layanan pelanggan dapat ditangani cepat.',
    CONCAT_WS(CONCAT(CHAR(10), CHAR(10)),
        'Sinta mulai menyukai dunia telekomunikasi ketika praktik terminasi kabel jaringan dan pengujian konektivitas di laboratorium TJKT SMK Pasundan 2 Bandung. Ketelitian dalam menyusun urutan warna kabel dan kerapian pelabelan port menjadi modal utamanya saat terjun ke lapangan.',
        'Sebagai teknisi junior infrastruktur akses, Sinta rutin melakukan pengukuran redaman optik menggunakan optical power meter dan mendokumentasikan titik sambung ODP agar tim pemeliharaan mudah melacak gangguan ketika terjadi putus jalur.'
    ),
    CONCAT_WS(CHAR(10),
        'Menyelesaikan lebih dari 120 titik instalasi dan aktivasi jaringan fiber optik pelanggan.',
        'Membuat peta dokumentasi label port distribusi agar proses troubleshooting lebih cepat.',
        'Aktif memberikan pembekalan persiapan Uji Kompetensi Keahlian bagi siswa TJKT.'
    ),
    'demo-sinta.webp',
    NULL,
    1,
    1,
    'published'
)
ON DUPLICATE KEY UPDATE slug = alumni_spotlights.slug;
