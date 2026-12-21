<?php
/**
 * =====================================================
 * FRONT CONTROLLER - Portal Alumni SMK Pasundan 2
 * =====================================================
 */

// Load configuration and helpers
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/config/session.php';
require_once __DIR__ . '/config/csrf.php';
require_once __DIR__ . '/lib/functions.php';
require_once __DIR__ . '/lib/validation.php';
require_once __DIR__ . '/lib/pagination.php';
require_once __DIR__ . '/lib/upload.php';
require_once __DIR__ . '/lib/auth.php';

// Set timezone
date_default_timezone_set($config['timezone'] ?? 'Asia/Jakarta');

// Get request URI
$requestUri = $_SERVER['REQUEST_URI'] ?? '/';
$requestUri = parse_url($requestUri, PHP_URL_PATH);
$requestUri = rtrim($requestUri, '/') ?: '/';

// Remove base path if any
$basePath = str_replace(['/index.php', '/public'], '', $_SERVER['SCRIPT_NAME'] ?? '');
if ($basePath && ($requestUri === $basePath || str_starts_with($requestUri, $basePath . '/'))) {
    $requestUri = substr($requestUri, strlen($basePath));
}
$requestUri = rtrim($requestUri, '/') ?: '/';

// Route mapping
$routes = [
    // Public routes
    '/' => ['file' => __DIR__ . '/pages/public/index.php', 'title' => 'Beranda'],
    '/login' => ['file' => __DIR__ . '/pages/public/login.php', 'title' => 'Login'],
    '/logout' => ['file' => __DIR__ . '/pages/public/logout.php', 'title' => 'Logout'],
    '/forgot-password' => ['file' => __DIR__ . '/pages/public/forgot_password.php', 'title' => 'Lupa Password'],
    '/reset-password' => ['file' => __DIR__ . '/pages/public/reset_password.php', 'title' => 'Reset Password'],
    '/register' => ['file' => __DIR__ . '/pages/public/register.php', 'title' => 'Pendaftaran Alumni'],
    '/daftar-mitra' => ['file' => __DIR__ . '/pages/public/register.php', 'title' => 'Pendaftaran Mitra BKK'],
    '/lowongan' => ['file' => __DIR__ . '/pages/public/lowongan.php', 'title' => 'Lowongan Kerja'],
    '/lowongan/lamar' => ['file' => __DIR__ . '/pages/public/lamar.php', 'title' => 'Lamar Lowongan', 'role' => 'alumni'],
    '/lamaran-action' => ['file' => __DIR__ . '/pages/public/lamaran_action.php', 'title' => 'Kirim Lamaran', 'role' => 'alumni'],
    '/lampiran' => ['file' => __DIR__ . '/pages/private/attachment.php', 'title' => 'Lampiran'],
    '/lowongan/detail' => ['file' => __DIR__ . '/pages/public/lowongan_detail.php', 'title' => 'Detail Lowongan'],
    '/alumni' => ['file' => __DIR__ . '/pages/public/alumni_directory.php', 'title' => 'Direktori Alumni'],
    '/kiprah-alumni' => ['file' => __DIR__ . '/pages/public/kiprah_alumni.php', 'title' => 'Kiprah Alumni'],
    '/kiprah-alumni/detail' => ['file' => __DIR__ . '/pages/public/kiprah_alumni_detail.php', 'title' => 'Detail Kiprah Alumni'],
    '/kiprah-alumni/foto' => ['file' => __DIR__ . '/pages/public/kiprah_alumni_foto.php', 'title' => 'Foto Kiprah Alumni'],
    '/berita' => ['file' => __DIR__ . '/pages/public/berita.php', 'title' => 'Berita'],
    '/berita/detail' => ['file' => __DIR__ . '/pages/public/berita_detail.php', 'title' => 'Detail Berita'],
    '/layanan-alumni' => ['file' => __DIR__ . '/pages/public/layanan_alumni.php', 'title' => 'Layanan Alumni'],
    '/tracer-dudi' => ['file' => __DIR__ . '/pages/public/tracer_dudi.php', 'title' => 'Evaluasi Kepuasan DUDI — Tracer Study'],
    '/tentang' => ['file' => __DIR__ . '/pages/public/tentang.php', 'title' => 'Tentang'],
    '/tentang/foto' => ['file' => __DIR__ . '/pages/public/tentang_foto.php', 'title' => 'Foto sekolah'],

    // Alumni routes
    '/alumni/dashboard' => ['file' => __DIR__ . '/pages/alumni/dashboard.php', 'title' => 'Dashboard Alumni', 'role' => 'alumni'],
    '/alumni/profil' => ['file' => __DIR__ . '/pages/alumni/profil.php', 'title' => 'Profil Saya', 'role' => 'alumni'],
    '/alumni/tracer-study' => ['file' => __DIR__ . '/pages/alumni/tracer_study.php', 'title' => 'Tracer Study', 'role' => 'alumni'],
    '/alumni/tracer-study/hasil' => ['file' => __DIR__ . '/pages/alumni/tracer_study_hasil.php', 'title' => 'Hasil Tracer Study', 'role' => 'alumni'],
    '/alumni/lamaran' => ['file' => __DIR__ . '/pages/alumni/lamaran_saya.php', 'title' => 'Lamaran Saya', 'role' => 'alumni'],
    '/alumni/dokumen' => ['file' => __DIR__ . '/pages/alumni/pengajuan_dokumen.php', 'title' => 'Pengajuan Dokumen', 'role' => 'alumni'],
    '/alumni/cv-builder' => ['file' => __DIR__ . '/pages/alumni/cv_builder.php', 'title' => 'Digital CV Builder', 'role' => 'alumni'],
    '/alumni/lowongan' => ['file' => __DIR__ . '/pages/public/lowongan.php', 'title' => 'Lowongan Kerja'],

    // Perusahaan routes
    '/perusahaan/dashboard' => ['file' => __DIR__ . '/pages/perusahaan/dashboard.php', 'title' => 'Dashboard Perusahaan', 'role' => 'perusahaan'],
    '/perusahaan/profil' => ['file' => __DIR__ . '/pages/perusahaan/profil.php', 'title' => 'Profil Perusahaan', 'role' => 'perusahaan'],
    '/perusahaan/lowongan' => ['file' => __DIR__ . '/pages/perusahaan/lowongan.php', 'title' => 'Kelola Lowongan', 'role' => 'perusahaan'],
    '/perusahaan/lowongan/tambah' => ['file' => __DIR__ . '/pages/perusahaan/lowongan_tambah.php', 'title' => 'Posting Lowongan', 'role' => 'perusahaan'],
    '/perusahaan/lowongan/edit' => ['file' => __DIR__ . '/pages/perusahaan/lowongan_edit.php', 'title' => 'Edit Lowongan', 'role' => 'perusahaan'],
    '/perusahaan/lamaran' => ['file' => __DIR__ . '/pages/perusahaan/lamaran.php', 'title' => 'Pelamar', 'role' => 'perusahaan'],
    '/perusahaan/lamaran/detail' => ['file' => __DIR__ . '/pages/perusahaan/lamaran_detail.php', 'title' => 'Tindak Lanjut Lamaran', 'role' => 'perusahaan'],

    // Admin routes
    '/admin/dashboard' => ['file' => __DIR__ . '/pages/admin/dashboard.php', 'title' => 'Dashboard Admin', 'role' => 'admin'],
    '/admin/alumni' => ['file' => __DIR__ . '/pages/admin/alumni.php', 'title' => 'Kelola Alumni', 'role' => 'admin'],
    '/admin/alumni/tambah' => ['file' => __DIR__ . '/pages/admin/alumni_tambah.php', 'title' => 'Tambah Alumni', 'role' => 'admin'],
    '/admin/alumni/edit' => ['file' => __DIR__ . '/pages/admin/alumni_edit.php', 'title' => 'Edit Alumni', 'role' => 'admin'],
    '/admin/alumni/detail' => ['file' => __DIR__ . '/pages/admin/alumni_detail.php', 'title' => 'Detail Alumni', 'role' => 'admin'],
    '/admin/perusahaan' => ['file' => __DIR__ . '/pages/admin/perusahaan.php', 'title' => 'Kelola Perusahaan', 'role' => 'admin'],
    '/admin/perusahaan/tambah' => ['file' => __DIR__ . '/pages/admin/perusahaan_tambah.php', 'title' => 'Tambah Perusahaan', 'role' => 'admin'],
    '/admin/perusahaan/edit' => ['file' => __DIR__ . '/pages/admin/perusahaan_edit.php', 'title' => 'Edit Perusahaan', 'role' => 'admin'],
    '/admin/perusahaan/detail' => ['file' => __DIR__ . '/pages/admin/perusahaan_detail.php', 'title' => 'Detail Perusahaan', 'role' => 'admin'],
    '/admin/tracer-study' => ['file' => __DIR__ . '/pages/admin/tracer_study.php', 'title' => 'Tracer Study', 'role' => 'admin'],
    '/admin/tracer-study/detail' => ['file' => __DIR__ . '/pages/admin/tracer_study_detail.php', 'title' => 'Detail Respons Tracer Study', 'role' => 'admin'],
    '/admin/lamaran' => ['file' => __DIR__ . '/pages/perusahaan/lamaran.php', 'title' => 'Lamaran Masuk', 'role' => 'admin'],
    '/admin/lamaran/detail' => ['file' => __DIR__ . '/pages/perusahaan/lamaran_detail.php', 'title' => 'Tindak Lanjut Lamaran', 'role' => 'admin'],
    '/admin/lowongan' => ['file' => __DIR__ . '/pages/admin/lowongan.php', 'title' => 'Kelola Lowongan', 'role' => 'admin'],
    '/admin/lowongan/tambah' => ['file' => __DIR__ . '/pages/admin/lowongan_tambah.php', 'title' => 'Tambah Lowongan', 'role' => 'admin'],
    '/admin/lowongan/edit' => ['file' => __DIR__ . '/pages/admin/lowongan_edit.php', 'title' => 'Edit Lowongan', 'role' => 'admin'],
    '/admin/dokumen' => ['file' => __DIR__ . '/pages/admin/pengajuan_dokumen.php', 'title' => 'Pengajuan Dokumen', 'role' => 'admin'],
    '/admin/dokumen/detail' => ['file' => __DIR__ . '/pages/admin/pengajuan_dokumen_detail.php', 'title' => 'Proses Pengajuan Dokumen', 'role' => 'admin'],
    '/admin/jurusan-beranda' => ['file' => __DIR__ . '/pages/admin/jurusan_beranda.php', 'title' => 'Jurusan Beranda', 'role' => 'admin'],
    '/admin/kiprah-alumni' => ['file' => __DIR__ . '/pages/admin/kiprah_alumni.php', 'title' => 'Kelola Kiprah Alumni', 'role' => 'admin'],
    '/admin/berita' => ['file' => __DIR__ . '/pages/admin/berita.php', 'title' => 'Kelola Berita', 'role' => 'admin'],
    '/admin/tentang' => ['file' => __DIR__ . '/pages/admin/tentang.php', 'title' => 'Kelola Halaman Tentang', 'role' => 'admin'],
    '/admin/berita/tambah' => ['file' => __DIR__ . '/pages/admin/berita_tambah.php', 'title' => 'Tambah Berita', 'role' => 'admin'],
    '/admin/berita/edit' => ['file' => __DIR__ . '/pages/admin/berita_edit.php', 'title' => 'Edit Berita', 'role' => 'admin'],
    '/admin/komentar' => ['file' => __DIR__ . '/pages/admin/komentar.php', 'title' => 'Kelola Komentar', 'role' => 'admin'],
    '/admin/laporan' => ['file' => __DIR__ . '/pages/admin/laporan.php', 'title' => 'Laporan', 'role' => 'admin'],
    '/admin/pengguna' => ['file' => __DIR__ . '/pages/admin/pengguna.php', 'title' => 'Kelola Pengguna', 'role' => 'admin'],
    '/admin/notifikasi' => ['file' => __DIR__ . '/pages/admin/notifikasi.php', 'title' => 'Notifikasi', 'role' => 'admin'],
];

// 404 handler
$notFound = true;

if (isset($routes[$requestUri])) {
    $route = $routes[$requestUri];

    // Check role-based access
    if (isset($route['role'])) {
        if (!isLoggedIn()) {
            setFlash('warning', 'Silakan login terlebih dahulu.');
            header('Location: ' . base_url('/login'));
            exit;
        }
        if (getUserRole() !== $route['role']) {
            setFlash('error', 'Anda tidak memiliki akses ke halaman tersebut.');
            header('Location: ' . base_url('/'));
            exit;
        }
    }

    if (file_exists($route['file'])) {
        $notFound = false;
        $pageTitle = $route['title'];
        $pageSubtitle = '';
        $isDashboardLayout = isset($route['role']) &&
            preg_match('#^/(admin|alumni|perusahaan)/#', $requestUri) === 1;

        if (isLoggedIn()) {
            $pageSubtitle = 'Selamat datang, ' . (getUserName() ?? 'User');
        }

        require_once $route['file'];
    }
}

// 404 page
if ($notFound) {
    http_response_code(404);
    $pageTitle = 'Halaman Tidak Ditemukan';
    require_once __DIR__ . '/pages/public/404.php';
}
