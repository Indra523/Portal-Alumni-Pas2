-- Apply to the existing portal database after making a backup.
SET @add_category = IF(
    EXISTS(SELECT 1 FROM INFORMATION_SCHEMA.COLUMNS
        WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'berita' AND COLUMN_NAME = 'kategori'),
    'SELECT 1',
    'ALTER TABLE berita ADD kategori VARCHAR(24) NOT NULL DEFAULT ''berita'''
);
PREPARE stmt FROM @add_category;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

ALTER TABLE alumni ALTER COLUMN is_public SET DEFAULT 0;

-- All previously issued email reset links have been retired.
SET @revoke_tokens = IF(
    EXISTS(SELECT 1 FROM INFORMATION_SCHEMA.TABLES
        WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'password_reset_tokens'),
    'DELETE FROM password_reset_tokens WHERE used_at IS NULL',
    'SELECT 1'
);
PREPARE stmt FROM @revoke_tokens;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
