-- Additive and safe to run again for existing installations.
SET @news_demo_sql = IF(
    EXISTS(SELECT 1 FROM INFORMATION_SCHEMA.COLUMNS
        WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'berita' AND COLUMN_NAME = 'is_demo'),
    'DO 0',
    'ALTER TABLE berita ADD is_demo TINYINT UNSIGNED NOT NULL DEFAULT 0'
);
PREPARE news_demo_stmt FROM @news_demo_sql;
EXECUTE news_demo_stmt;
DEALLOCATE PREPARE news_demo_stmt;

SET @news_feature_sql = IF(
    EXISTS(SELECT 1 FROM INFORMATION_SCHEMA.COLUMNS
        WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'berita' AND COLUMN_NAME = 'is_featured'),
    'DO 0',
    'ALTER TABLE berita ADD is_featured TINYINT UNSIGNED NULL DEFAULT NULL'
);
PREPARE news_feature_stmt FROM @news_feature_sql;
EXECUTE news_feature_stmt;
DEALLOCATE PREPARE news_feature_stmt;

SET @news_feature_index_sql = IF(
    EXISTS(SELECT 1 FROM INFORMATION_SCHEMA.STATISTICS
        WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'berita' AND INDEX_NAME = 'uq_berita_featured'),
    'DO 0',
    'ALTER TABLE berita ADD UNIQUE KEY uq_berita_featured (is_featured)'
);
PREPARE news_feature_index_stmt FROM @news_feature_index_sql;
EXECUTE news_feature_index_stmt;
DEALLOCATE PREPARE news_feature_index_stmt;
