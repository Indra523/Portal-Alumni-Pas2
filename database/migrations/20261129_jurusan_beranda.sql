CREATE TABLE IF NOT EXISTS homepage_programs (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    name VARCHAR(120) NOT NULL,
    short_label VARCHAR(24) NOT NULL DEFAULT '',
    description VARCHAR(350) NOT NULL DEFAULT '',
    directory_filter VARCHAR(120) DEFAULT NULL,
    sort_order SMALLINT UNSIGNED NOT NULL DEFAULT 10,
    is_visible TINYINT UNSIGNED NOT NULL DEFAULT 1,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_homepage_programs_visibility (is_visible, sort_order, id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Daftar awal berdasarkan nomenklatur jurusan yang dipublikasikan sekolah.
-- https://smkpasundan2bdg.org/jurusan/
-- https://smkpasundan2bdg.org/4467-2/
-- ID tetap menjaga suntingan admin saat migrasi dijalankan ulang.
INSERT INTO homepage_programs (id, name, short_label, description, directory_filter, sort_order) VALUES
    (1, 'Teknik Pemesinan', 'TP', 'Pengukuran teknik, pembacaan gambar kerja, dan pengerjaan komponen dengan mesin perkakas.', NULL, 10),
    (2, 'Teknik Audio Video', 'TAV', 'Dasar elektronika, pengukuran rangkaian, serta pemeriksaan dan perawatan perangkat audio video.', NULL, 20),
    (3, 'Teknik Kendaraan Ringan Otomotif', 'TKRO', 'Pemeriksaan dan perawatan sistem mesin, kelistrikan, serta komponen kendaraan ringan.', NULL, 30),
    (4, 'Teknik Jaringan Komputer dan Telekomunikasi', 'TJKT', 'Perakitan komputer, konfigurasi jaringan, serta perawatan perangkat dan konektivitas.', 'Teknik Komputer dan Jaringan (TKJ)', 40),
    (5, 'Teknik Sepeda Motor', 'TSM', 'Pemeriksaan, perawatan berkala, dan perbaikan sistem mesin serta kelistrikan sepeda motor.', NULL, 50)
ON DUPLICATE KEY UPDATE id = homepage_programs.id;
