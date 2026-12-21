-- Berita demo bertema SMK Pasundan 2 Bandung & pendidikan vokasi dengan gambar lokal di uploads/berita/
-- Idempoten: memakai INSERT IGNORE berdasarkan slug unik.

INSERT IGNORE INTO berita (user_id, judul, slug, excerpt, konten, kategori, gambar, status, is_demo, is_featured, views, created_at, updated_at)
SELECT u.id,
       'Job & Edu Fair 2026 SMK Pasundan 2 Bandung Diikuti 629 Siswa Kelas XII dan Alumni',
       'demo-job-edu-fair-2026-smk-pasundan-2',
       'BKK SMK Pasundan 2 Bandung mempertemukan ratusan siswa tingkat akhir serta alumni dengan puluhan perusahaan mitra dan perguruan tinggi.',
       "<p>SMK Pasundan 2 Bandung kembali menggelar kegiatan <strong>Job &amp; Edu Fair 2026</strong> di lingkungan kampus sekolah, Jalan Pelita Karya I No. 2, Maleber, Kecamatan Andir, Kota Bandung.</p>\n\n<p>Kegiatan yang difasilitasi Bursa Kerja Khusus (BKK) sekolah ini dihadiri lebih dari 629 siswa kelas XII serta para alumni lintas angkatan yang antusias mengikuti sesi konsultasi karier, informasi beasiswa kuliah, hingga rekrutmen langsung bersama perusahaan mitra.</p>\n\n<h2>Menjembatani Dunia Sekolah dan Industri</h2>\n<p>Melalui pertemuan langsung antara pelamar lulusan SMK dan tim HRD perusahaan, peserta memperoleh gambaran nyata mengenai standar kompetensi kerja, etos industri, dan peluang penempatan sesuai lima kompetensi keahlian di SMK Pasundan 2 Bandung.</p>",
       'acara',
       'demo-pasundan2-jobfair-2026.jpg',
       'published',
       1,
       1,
       142,
       '2026-12-20 09:00:00',
       '2026-12-20 09:00:00'
FROM users u WHERE u.role = 'admin' ORDER BY u.id ASC LIMIT 1;

INSERT IGNORE INTO berita (user_id, judul, slug, excerpt, konten, kategori, gambar, status, is_demo, is_featured, views, created_at, updated_at)
SELECT u.id,
       'Sinergi BKK SMK Pasundan 2 Bandung Perluas Penyerapan Lulusan Lima Jurusan Vokasi',
       'demo-sinergi-bkk-lima-jurusan-pasundan-2',
       'Kolaborasi kurikulum dan penelusuran Tracer Study memperkuat kesiapan kerja lulusan TM, TAV, TKRO, TJKT, dan TSM.',
       "<p>SMK Pasundan 2 Bandung terus memperkuat peran Bursa Kerja Khusus (BKK) dan instrumen Tracer Study Vokasi sebagai jembatan bagi lulusan dari lima kompetensi keahlian: Teknik Pemesinan (TM), Teknik Audio Video (TAV), Teknik Kendaraan Ringan Otomotif (TKRO), Teknik Jaringan Komputer dan Telekomunikasi (TJKT), serta Teknik Sepeda Motor (TSM).</p>\n\n<h2>Data Tracer Study untuk Pembaruan Praktik</h2>\n<p>Masukan dari alumni yang sudah bekerja maupun dunia usaha dan industri (DUDI) menjadi bahan evaluasi rutin sekolah dalam menyelaraskan peralatan bengkel, pembekalan K3, serta program sertifikasi kompetensi siswa sebelum kelulusan.</p>",
       'berita',
       'demo-pasundan2-kampus.jpg',
       'published',
       1,
       1,
       118,
       '2026-12-19 10:30:00',
       '2026-12-19 10:30:00'
FROM users u WHERE u.role = 'admin' ORDER BY u.id ASC LIMIT 1;

INSERT IGNORE INTO berita (user_id, judul, slug, excerpt, konten, kategori, gambar, status, is_demo, is_featured, views, created_at, updated_at)
SELECT u.id,
       'Bekal Sertifikasi Kompetensi LSP dan Praktik Lab Bikin Lulusan SMK Lebih Dilirik Industri',
       'demo-sertifikasi-lsp-praktik-lab-smk',
       'Memiliki sertifikat uji kompetensi yang terukur memberi bukti konkret keterampilan teknis saat mengikuti seleksi kerja BKK.',
       "<p>Dalam seleksi tenaga kerja tingkat menengah, perusahaan kini tidak hanya melihat nilai ijazah, tetapi juga bukti penguasaan keterampilan praktik melalui sertifikat kompetensi LSP atau sertifikasi industri.</p>\n\n<p>Siswa yang terbiasa mendokumentasikan hasil praktik bengkel maupun konfigurasi jaringan komputer di laboratorium sekolah memiliki nilai tambah lebih kuat saat menghadapi wawancara teknis bersama mitra DUDI.</p>",
       'karir',
       'demo-lab-komputer-jabar.jpg',
       'published',
       1,
       1,
       96,
       '2026-12-18 08:15:00',
       '2026-12-18 08:15:00'
FROM users u WHERE u.role = 'admin' ORDER BY u.id ASC LIMIT 1;

INSERT IGNORE INTO berita (user_id, judul, slug, excerpt, konten, kategori, gambar, status, is_demo, is_featured, views, created_at, updated_at)
SELECT u.id,
       'Simulasi Uji Kompetensi Keahlian Berbasis Proyek Diterapkan untuk Kesiapan PKL dan Lulusan',
       'demo-simulasi-ukk-berbasis-proyek-smk',
       'Latihan studi kasus nyata di laboratorium membantu siswa terbiasa bekerja sesuai tenggat waktu dan standar operasional industri.',
       "<p>Pendekatan simulasi berbasis proyek diterapkan di laboratorium komputer dan bengkel kejuruan agar siswa terlatih menyelesaikan persoalan teknis secara mandiri maupun dalam tim.</p>\n\n<p>Selain ketepatan teknis, siswa juga dilatih menyusun laporan pengerjaan serta mempresentasikan hasil uji coba layaknya lingkungan kerja profesional.</p>",
       'pengumuman',
       'demo-praktik-siswa-tkj.jpg',
       'published',
       1,
       NULL,
       84,
       '2026-12-17 14:00:00',
       '2026-12-17 14:00:00'
FROM users u WHERE u.role = 'admin' ORDER BY u.id ASC LIMIT 1;
