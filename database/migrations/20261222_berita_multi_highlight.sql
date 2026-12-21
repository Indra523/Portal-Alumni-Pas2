-- Izinkan lebih dari satu berita memiliki is_featured = 1 untuk slider highlight gaya MSN.
-- Idempoten: aman dijalankan ulang.

SET @drop_uq_featured = IF(
    EXISTS(SELECT 1 FROM INFORMATION_SCHEMA.STATISTICS
        WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'berita' AND INDEX_NAME = 'uq_berita_featured'),
    'ALTER TABLE berita DROP INDEX uq_berita_featured',
    'DO 0'
);
PREPARE drop_uq_stmt FROM @drop_uq_featured;
EXECUTE drop_uq_stmt;
DEALLOCATE PREPARE drop_uq_stmt;

SET @add_idx_featured = IF(
    EXISTS(SELECT 1 FROM INFORMATION_SCHEMA.STATISTICS
        WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'berita' AND INDEX_NAME = 'idx_berita_featured'),
    'DO 0',
    'ALTER TABLE berita ADD INDEX idx_berita_featured (is_featured, created_at)'
);
PREPARE add_idx_stmt FROM @add_idx_featured;
EXECUTE add_idx_stmt;
DEALLOCATE PREPARE add_idx_stmt;
