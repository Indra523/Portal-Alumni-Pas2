-- Tambahkan kolom gambar/poster opsional pada tabel lowongan.
-- Idempoten: aman dijalankan ulang.

SET @add_lowongan_gambar = IF(
    EXISTS(SELECT 1 FROM INFORMATION_SCHEMA.COLUMNS
        WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'lowongan' AND COLUMN_NAME = 'gambar'),
    'DO 0',
    'ALTER TABLE lowongan ADD COLUMN gambar VARCHAR(255) NULL AFTER deskripsi'
);
PREPARE add_lowongan_gambar_stmt FROM @add_lowongan_gambar;
EXECUTE add_lowongan_gambar_stmt;
DEALLOCATE PREPARE add_lowongan_gambar_stmt;
