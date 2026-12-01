<?php
/**
 * CONFIGURATION - Portal Alumni SMK Pasundan 2 Bandung
 */

$portalWebRoot = $_SERVER['DOCUMENT_ROOT'] ?? '';
$portalWebRoot = ($portalWebRoot !== '' ? realpath($portalWebRoot) : false) ?: dirname(__DIR__);
$portalPrivateRoot = getenv('PORTAL_PRIVATE_DIR') ?: dirname($portalWebRoot) . '/alumni-portal-private';

return [
    // App Info
    'app_name' => 'Portal Alumni SMK Pasundan 2 Bandung',
    'app_short' => 'Alumni Portal',
    'app_version' => '1.0.0',
    'app_url' => getenv('APP_URL') ?: 'http://127.0.0.1',
    'app_description' => 'Sistem Informasi Alumni dan Tracer Study SMK Pasundan 2 Bandung',

    // Database Configuration
    'db_host' => getenv('DB_HOST') ?: 'localhost',
    'db_name' => getenv('DB_NAME') ?: 'alumni_portal',
    'db_user' => getenv('DB_USER') ?: 'alumni_user',
    'db_pass' => getenv('DB_PASS') ?: '',
    'db_charset' => 'utf8mb4',

    // Session Configuration
    'session_name' => 'ALUMNI_SESSION',
    'session_lifetime' => 28800,
    'session_secure' => isset($_SERVER['HTTPS']) ? true : false,
    'session_httponly' => true,

    // Security
    'csrf_token_name' => 'csrf_token',
    'csrf_expire' => 7200,
    'password_min_length' => 6,
    'bcrypt_cost' => 12,

    // Upload Configuration
    'upload_max_size' => 2 * 1024 * 1024,
    'upload_cv_dir' => $portalPrivateRoot . '/cv/',
    'upload_image_dir' => __DIR__ . '/../uploads/berita/',
    'upload_doc_dir' => $portalPrivateRoot . '/documents/',
    'upload_avatar_dir' => __DIR__ . '/../uploads/avatars/',
    'upload_allowed_types' => [
        'cv' => ['application/pdf', 'application/msword', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document'],
        'doc' => ['application/pdf', 'image/jpeg', 'image/png'],
        'avatar' => ['image/jpeg', 'image/png', 'image/gif', 'image/webp'],
        'image' => ['image/jpeg', 'image/png', 'image/gif', 'image/webp'],
    ],
    'upload_extensions' => [
        'cv' => ['pdf', 'doc', 'docx'],
        'doc' => ['pdf', 'jpg', 'jpeg', 'png'],
        'avatar' => ['jpg', 'jpeg', 'png', 'gif', 'webp'],
        'image' => ['jpg', 'jpeg', 'png', 'gif', 'webp'],
    ],

    // Pagination
    'per_page' => 20,
    'per_page_admin' => 50,

    // Jurusan Options
    'jurusans' => [
        'Teknik Komputer dan Jaringan (TKJ)',
        'Multimedia (MM)',
        'Akuntansi dan Keuangan Lembaga (AKL)',
        'Otomatisasi dan Tata Kelola Perkantoran (OTKP)',
        'Bisnis Daring dan Pemasaran (BDP)',
        'Perhotelan dan Jasa Pariwisata (Pariwisata)',
    ],

    // Gaji Range Options
    'gaji_ranges' => [
        '< Rp 2.000.000',
        'Rp 2.000.000 - Rp 4.000.000',
        'Rp 4.000.000 - Rp 6.000.000',
        'Rp 6.000.000 - Rp 10.000.000',
        'Rp 10.000.000 - Rp 15.000.000',
        '> Rp 15.000.000',
    ],

    // Jenjang Options
    'jenjang_options' => ['D1', 'D2', 'D3', 'D4', 'S1', 'S2', 'S3'],

    // Reliabilitas Kompetensi Scale
    'kompetensi_labels' => [
        1 => 'Sangat Tidak Relevan',
        2 => 'Tidak Relevan',
        3 => 'Cukup Relevan',
        4 => 'Relevan',
        5 => 'Sangat Relevan',
    ],

    // Tahun ajaran range
    'tahun_ajaran_start' => 2015,
    'tahun_ajaran_end' => date('Y') + 1,

    // Admin Contact
    'admin_email' => 'admin@smkpasundan2.sch.id',
    'school_address' => 'Jl. Pelita Karya I No.2, Maleber, Kec. Andir, Kota Bandung, Jawa Barat 40184',
    'school_phone' => '(022) 1234567',

    // Date/Time
    'timezone' => 'Asia/Jakarta',
    'date_format' => 'd F Y',
    'datetime_format' => 'd F Y, H:i',
    'time_format' => 'H:i',

    // Pagination Style
    'pagination_style' => 'numbered',

    // Maintenance Mode
    'maintenance_mode' => false,
    'maintenance_message' => 'Sistem sedang dalam perawatan.',

    // Development Mode
    'debug_mode' => false,
];
