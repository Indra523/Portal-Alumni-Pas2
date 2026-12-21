-- Migrasi V2: Tracer Study Vokasi Standar Kemendikdasmen, Survei DUDI, & Pengembangan Pengajuan Dokumen
-- Aman dijalankan ulang (non-destruktif terhadap data lama)

ALTER TABLE `tracer_study_forms`
    ADD COLUMN `tahun_survei` SMALLINT UNSIGNED NULL AFTER `tahun_ajaran`,
    ADD COLUMN `target_tahun_lulus` SMALLINT UNSIGNED NULL AFTER `tahun_survei`,
    ADD COLUMN `ump_acuan` BIGINT UNSIGNED NOT NULL DEFAULT 2191232 AFTER `target_tahun_lulus`,
    ADD COLUMN `tanggal_mulai` DATE NULL AFTER `ump_acuan`,
    ADD COLUMN `tanggal_selesai` DATE NULL AFTER `tanggal_mulai`;

UPDATE `tracer_study_forms`
SET `tahun_survei` = COALESCE(`tahun_survei`, 2025)
WHERE `tahun_survei` IS NULL;

ALTER TABLE `tracer_study_responses`
    ADD COLUMN `schema_version` VARCHAR(16) NOT NULL DEFAULT '1.0' AFTER `form_id`,
    ADD COLUMN `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP AFTER `submitted_at`;

CREATE TABLE IF NOT EXISTS `tracer_study_dudi_evaluations` (
    `id` INT NOT NULL AUTO_INCREMENT,
    `response_id` INT NOT NULL,
    `form_id` INT NOT NULL,
    `alumni_id` INT NOT NULL,
    `token` CHAR(64) NOT NULL,
    `nama_perusahaan` VARCHAR(255) DEFAULT NULL,
    `nama_penilai` VARCHAR(150) DEFAULT NULL,
    `jabatan_penilai` VARCHAR(150) DEFAULT NULL,
    `email_penilai` VARCHAR(254) DEFAULT NULL,
    `etos_kerja` TINYINT UNSIGNED DEFAULT NULL,
    `kompetensi_teknis` TINYINT UNSIGNED DEFAULT NULL,
    `kerjasama_komunikasi` TINYINT UNSIGNED DEFAULT NULL,
    `adaptasi_teknologi` TINYINT UNSIGNED DEFAULT NULL,
    `kesesuaian_kualifikasi` TINYINT UNSIGNED DEFAULT NULL,
    `kepuasan_keseluruhan` TINYINT UNSIGNED DEFAULT NULL,
    `skor_rata` DECIMAL(3,2) DEFAULT NULL,
    `keunggulan_lulusan` TEXT DEFAULT NULL,
    `saran_kurikulum_dudi` TEXT DEFAULT NULL,
    `minat_rekrut_lagi` ENUM('ya','mungkin','tidak') DEFAULT NULL,
    `persetujuan_pdp` TINYINT(1) NOT NULL DEFAULT 0,
    `status` ENUM('pending','submitted') NOT NULL DEFAULT 'pending',
    `submitted_at` TIMESTAMP NULL DEFAULT NULL,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uniq_dudi_response` (`response_id`),
    UNIQUE KEY `uniq_dudi_token` (`token`),
    KEY `idx_dudi_form_status` (`form_id`, `status`),
    CONSTRAINT `fk_dudi_response` FOREIGN KEY (`response_id`) REFERENCES `tracer_study_responses` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_dudi_form` FOREIGN KEY (`form_id`) REFERENCES `tracer_study_forms` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_dudi_alumni` FOREIGN KEY (`alumni_id`) REFERENCES `alumni` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

ALTER TABLE `pengajuan_dokumen`
    MODIFY COLUMN `status` ENUM('menunggu','perlu_perbaikan','disetujui','ditolak','selesai') NOT NULL DEFAULT 'menunggu';

CREATE TABLE IF NOT EXISTS `pengajuan_dokumen_logs` (
    `id` INT NOT NULL AUTO_INCREMENT,
    `pengajuan_id` INT NOT NULL,
    `actor_user_id` INT DEFAULT NULL,
    `actor_name` VARCHAR(150) NOT NULL,
    `actor_role` VARCHAR(30) NOT NULL,
    `status_dari` VARCHAR(30) DEFAULT NULL,
    `status_ke` VARCHAR(30) NOT NULL,
    `catatan` TEXT DEFAULT NULL,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_doclog_pengajuan` (`pengajuan_id`),
    CONSTRAINT `fk_doclog_pengajuan` FOREIGN KEY (`pengajuan_id`) REFERENCES `pengajuan_dokumen` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
