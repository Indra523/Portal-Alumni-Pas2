-- =====================================================
-- PORTAL ALUMNI & TRACER STUDY
-- SMK PASUNDAN 2 BANDUNG
-- Database Schema - MySQL
-- =====================================================

CREATE DATABASE IF NOT EXISTS alumni_portal
    DEFAULT CHARACTER SET utf8mb4
    DEFAULT COLLATE utf8mb4_unicode_ci;

USE alumni_portal;

-- -----------------------------------------------------
-- 1. USERS TABLE
-- -----------------------------------------------------
CREATE TABLE users (
    id INT PRIMARY KEY AUTO_INCREMENT,
    email VARCHAR(255) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    role ENUM('admin','alumni','perusahaan') NOT NULL,
    status ENUM('active','pending','rejected','inactive') NOT NULL DEFAULT 'pending',
    last_login TIMESTAMP NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_email (email),
    INDEX idx_role_status (role, status)
) ENGINE=InnoDB;

-- -----------------------------------------------------
-- 2. ALUMNI TABLE
-- -----------------------------------------------------
CREATE TABLE alumni (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NOT NULL UNIQUE,
    nisn VARCHAR(20) NULL,
    nik VARCHAR(16) NULL,
    nama_lengkap VARCHAR(255) NOT NULL,
    jenis_kelamin ENUM('L','P') NULL,
    tempat_lahir VARCHAR(100) NULL,
    tanggal_lahir DATE NULL,
    tahun_lulus YEAR NOT NULL,
    jurusan VARCHAR(100) NOT NULL,
    no_hp VARCHAR(20) NULL,
    alamat TEXT NULL,
    foto_profil VARCHAR(255) NULL,
    status_utama ENUM('bekerja','kuliah','wirausaha','mencari_kerja','lainnya') NULL,
    -- Fields kerja
    nama_perusahaan VARCHAR(255) NULL,
    posisi VARCHAR(100) NULL,
    gaji_range VARCHAR(50) NULL,
    alamat_perusahaan TEXT NULL,
    -- Fields kuliah
    nama_pt VARCHAR(255) NULL,
    jurusan_pt VARCHAR(100) NULL,
    jenjang VARCHAR(50) NULL,
    -- Fields wirausaha
    nama_usaha VARCHAR(255) NULL,
    bidang_usaha VARCHAR(100) NULL,
    omset VARCHAR(50) NULL,
    -- Evaluasi
    relevansi_kompetensi TINYINT NULL COMMENT '1-5 scale',
    testimoni TEXT NULL,
    is_public TINYINT(1) NOT NULL DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_tahun_lulus (tahun_lulus),
    INDEX idx_jurusan (jurusan),
    INDEX idx_status_utama (status_utama)
) ENGINE=InnoDB;

-- -----------------------------------------------------
-- 3. PERUSAHAAN TABLE
-- -----------------------------------------------------
CREATE TABLE perusahaan (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NOT NULL UNIQUE,
    nama_perusahaan VARCHAR(255) NOT NULL,
    bidang_usaha VARCHAR(100) NULL,
    alamat TEXT NULL,
    website VARCHAR(255) NULL,
    deskripsi TEXT NULL,
    logo VARCHAR(255) NULL,
    contact_person VARCHAR(100) NULL,
    no_telp VARCHAR(20) NULL,
    email VARCHAR(255) NULL,
    status ENUM('pending','approved','rejected') NOT NULL DEFAULT 'pending',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_status (status)
) ENGINE=InnoDB;

-- -----------------------------------------------------
-- 4. LOWONGAN TABLE
-- -----------------------------------------------------
CREATE TABLE lowongan (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NOT NULL,
    perusahaan_id INT NULL,
    judul VARCHAR(255) NOT NULL,
    deskripsi TEXT NULL,
    posisi VARCHAR(100) NULL,
    lokasi VARCHAR(100) NULL,
    tipe_kerja ENUM('fulltime','parttime','magang','kontrak') NOT NULL DEFAULT 'fulltime',
    gaji_min DECIMAL(15,0) NULL,
    gaji_max DECIMAL(15,0) NULL,
    requirements TEXT NULL,
    benefit TEXT NULL,
    deadline DATE NULL,
    status ENUM('active','closed','pending') NOT NULL DEFAULT 'pending',
    views INT NOT NULL DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (perusahaan_id) REFERENCES perusahaan(id) ON DELETE SET NULL,
    INDEX idx_status (status),
    INDEX idx_deadline (deadline),
    INDEX idx_tipe (tipe_kerja)
) ENGINE=InnoDB;

-- -----------------------------------------------------
-- 5. LAMARAN TABLE
-- -----------------------------------------------------
CREATE TABLE lamaran (
    id INT PRIMARY KEY AUTO_INCREMENT,
    lowongan_id INT NOT NULL,
    alumni_id INT NOT NULL,
    surat_lamaran TEXT NULL,
    cv_path VARCHAR(255) NULL,
    status ENUM('dikirim','dilihat','diproses','diterima','ditolak') NOT NULL DEFAULT 'dikirim',
    catatan TEXT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (lowongan_id) REFERENCES lowongan(id) ON DELETE CASCADE,
    FOREIGN KEY (alumni_id) REFERENCES alumni(id) ON DELETE CASCADE,
    UNIQUE KEY unique_lamaran (lowongan_id, alumni_id),
    INDEX idx_status (status)
) ENGINE=InnoDB;

-- -----------------------------------------------------
-- 6. TRACER STUDY FORMS TABLE
-- -----------------------------------------------------
CREATE TABLE tracer_study_forms (
    id INT PRIMARY KEY AUTO_INCREMENT,
    tahun_ajaran VARCHAR(20) NOT NULL,
    judul VARCHAR(255) NULL,
    status ENUM('draft','active','closed') NOT NULL DEFAULT 'draft',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_tahun (tahun_ajaran),
    INDEX idx_status (status)
) ENGINE=InnoDB;

-- -----------------------------------------------------
-- 7. TRACER STUDY RESPONSES TABLE
-- -----------------------------------------------------
CREATE TABLE tracer_study_responses (
    id INT PRIMARY KEY AUTO_INCREMENT,
    alumni_id INT NOT NULL,
    form_id INT NOT NULL,
    response_data JSON NOT NULL,
    submitted_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (alumni_id) REFERENCES alumni(id) ON DELETE CASCADE,
    FOREIGN KEY (form_id) REFERENCES tracer_study_forms(id) ON DELETE CASCADE,
    UNIQUE KEY unique_submission (alumni_id, form_id),
    INDEX idx_form_id (form_id)
) ENGINE=InnoDB;

-- -----------------------------------------------------
-- 8. PENGAJUAN DOKUMEN TABLE
-- -----------------------------------------------------
CREATE TABLE pengajuan_dokumen (
    id INT PRIMARY KEY AUTO_INCREMENT,
    alumni_id INT NOT NULL,
    jenis_dokumen ENUM('legalisir_ijazah','legalisir_transkrip','surat_keterangan_lulus','duplikat') NOT NULL,
    keperluan TEXT NULL,
    jumlah_salinan INT NOT NULL DEFAULT 1,
    file_pendukung VARCHAR(255) NULL,
    status ENUM('menunggu','disetujui','ditolak','selesai') NOT NULL DEFAULT 'menunggu',
    catatan_admin TEXT NULL,
    jadwal_pengambilan DATE NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (alumni_id) REFERENCES alumni(id) ON DELETE CASCADE,
    INDEX idx_status (status),
    INDEX idx_jenis (jenis_dokumen)
) ENGINE=InnoDB;

-- -----------------------------------------------------
-- 9. BERITA TABLE
-- -----------------------------------------------------
CREATE TABLE berita (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NOT NULL,
    judul VARCHAR(255) NOT NULL,
    slug VARCHAR(255) NOT NULL UNIQUE,
    konten TEXT NULL,
    excerpt TEXT NULL,
    kategori VARCHAR(24) NOT NULL DEFAULT 'berita',
    gambar VARCHAR(255) NULL,
    status ENUM('draft','published') NOT NULL DEFAULT 'draft',
    is_demo TINYINT UNSIGNED NOT NULL DEFAULT 0,
    is_featured TINYINT UNSIGNED DEFAULT NULL,
    views INT NOT NULL DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_status (status),
    INDEX idx_slug (slug),
    UNIQUE KEY uq_berita_featured (is_featured)
) ENGINE=InnoDB;

-- -----------------------------------------------------
-- 10. NOTIFIKASI TABLE
-- -----------------------------------------------------
CREATE TABLE notifikasi (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NOT NULL,
    judul VARCHAR(255) NOT NULL,
    pesan TEXT NOT NULL,
    tipe ENUM('info','success','warning','danger') NOT NULL DEFAULT 'info',
    is_read TINYINT(1) NOT NULL DEFAULT 0,
    link VARCHAR(255) NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_user_read (user_id, is_read)
) ENGINE=InnoDB;

-- -----------------------------------------------------
-- 11. LOG AKTIVITAS (AUDIT TRAIL)
-- -----------------------------------------------------
CREATE TABLE log_aktivitas (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NULL,
    aktivitas VARCHAR(255) NOT NULL,
    detail TEXT NULL,
    ip_address VARCHAR(45) NULL,
    user_agent TEXT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_user (user_id),
    INDEX idx_created (created_at)
) ENGINE=InnoDB;

-- -----------------------------------------------------

-- A single record holds independently saved draft and published versions.
CREATE TABLE IF NOT EXISTS portal_about_settings (
    id TINYINT UNSIGNED NOT NULL PRIMARY KEY,
    draft_content JSON NULL,
    published_content JSON NULL,
    revision INT UNSIGNED NOT NULL DEFAULT 0,
    CHECK (id = 1)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO portal_about_settings (id) VALUES (1);
