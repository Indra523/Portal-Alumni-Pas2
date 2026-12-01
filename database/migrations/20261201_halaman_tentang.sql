-- A single record holds independently saved draft and published versions.
CREATE TABLE IF NOT EXISTS portal_about_settings (
    id TINYINT UNSIGNED NOT NULL PRIMARY KEY,
    draft_content JSON NULL,
    published_content JSON NULL,
    revision INT UNSIGNED NOT NULL DEFAULT 0,
    CHECK (id = 1)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO portal_about_settings (id) VALUES (1);
