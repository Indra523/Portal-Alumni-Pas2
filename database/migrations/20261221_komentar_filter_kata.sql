CREATE TABLE IF NOT EXISTS `komentar_filter_kata` (
  `id` int NOT NULL AUTO_INCREMENT,
  `kata` varchar(80) COLLATE utf8mb4_unicode_ci NOT NULL,
  `jenis` enum('kata','frasa') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'kata',
  `kategori` varchar(40) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'umum',
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `created_by` int DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_filter_kata` (`kata`,`jenis`),
  KEY `idx_active_jenis` (`is_active`,`jenis`),
  CONSTRAINT `komentar_filter_kata_ibfk_1` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
