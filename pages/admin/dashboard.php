<?php
/**
 * =====================================================
 * DASHBOARD ADMINISTRATOR
 * Portal Alumni SMK Pasundan 2 Bandung
 * Modern Tailwind CSS & Responsive Layout
 * =====================================================
 */

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../config/session.php';
require_once __DIR__ . '/../../config/csrf.php';
require_once __DIR__ . '/../../lib/functions.php';
require_once __DIR__ . '/../../lib/auth.php';

// Check admin access
if (!isLoggedIn() || !isAdmin()) {
    setFlash('warning', 'Akses hanya untuk administrator sekolah.');
    redirect('/login');
}

$db = db();
$adminName = getUserName() ?? 'Administrator';

// Statistics
$totalAlumni = $db->count("SELECT COUNT(*) FROM alumni a JOIN users u ON a.user_id = u.id WHERE u.status = 'active'");
$totalPendingAlumni = $db->count("SELECT COUNT(*) FROM alumni a JOIN users u ON a.user_id = u.id WHERE u.status = 'pending'");
$totalPerusahaanPending = $db->count("SELECT COUNT(*) FROM perusahaan WHERE status = 'pending'");
$totalLowonganAktif = $db->count("SELECT COUNT(*) FROM lowongan WHERE status = 'active' AND (deadline IS NULL OR deadline >= CURDATE())");
$totalTracerStudy = $db->count("SELECT COUNT(*) FROM tracer_study_responses");
$totalPendingDokumen = $db->count("SELECT COUNT(*) FROM pengajuan_dokumen WHERE status = 'menunggu'");

// Recent pending alumni (waiting for approval)
$recentPending = $db->select("
    SELECT a.*, u.email, u.created_at as tgl_daftar
    FROM alumni a
    JOIN users u ON a.user_id = u.id
    WHERE u.status = 'pending'
    ORDER BY u.created_at DESC
    LIMIT 6
");

// Recent pending companies
$recentPerusahaanPending = $db->select("
    SELECT p.*, u.email as user_email
    FROM perusahaan p
    JOIN users u ON p.user_id = u.id
    WHERE p.status = 'pending'
    ORDER BY p.created_at DESC
    LIMIT 4
");

// Recent activity log
$recentActivity = $db->select("
    SELECT l.*,
           CASE
               WHEN u.role = 'alumni' THEN a.nama_lengkap
               WHEN u.role = 'perusahaan' THEN p.nama_perusahaan
               ELSE u.email
           END as user_nama,
           u.role as user_role
    FROM log_aktivitas l
    LEFT JOIN users u ON l.user_id = u.id
    LEFT JOIN alumni a ON a.user_id = u.id
    LEFT JOIN perusahaan p ON p.user_id = u.id
    ORDER BY l.created_at DESC
    LIMIT 8
");

$pageTitle = 'Dashboard Administrator';
$pageSubtitle = 'Ikhtisar statistik, verifikasi data alumni, dan aktivitas portal';
?>
<!DOCTYPE html>
<html lang="id" class="h-full bg-slate-50">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle) ?> - Portal Alumni SMK Pasundan 2 Bandung</title>

    <!-- Tailwind CSS CDN -->
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        primary: {
                            50: '#eff6ff', 100: '#dbeafe', 200: '#bfdbfe', 300: '#93c5fd',
                            400: '#60a5fa', 500: '#3b82f6', 600: '#2563eb', 700: '#1d4ed8',
                            800: '#1e40af', 900: '#1e3a8a', 950: '#172554',
                        }
                    },
                    fontFamily: {
                        sans: ['Plus Jakarta Sans', 'Inter', 'sans-serif'],
                    }
                }
            }
        }
    </script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= base_url('/assets/css/style.css') ?>">
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
</head>
<body class="font-sans antialiased text-slate-800 bg-slate-50/60">

<?php require_once __DIR__ . '/../../templates/sidebar.php'; ?>

<!-- Content Area Inside Sidebar Container -->
<div class="space-y-8">

    <!-- Top Stats Section -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-6 gap-4">
        
        <!-- Total Alumni -->
        <div class="bg-white rounded-2xl p-5 border border-slate-200/90 shadow-xs hover:shadow-md transition-all">
            <div class="flex items-center justify-between mb-3">
                <span class="text-xs font-bold uppercase tracking-wider text-slate-400">Total Alumni</span>
                <div class="w-9 h-9 rounded-xl bg-primary-50 text-primary-600 flex items-center justify-center">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197m13.5-9a2.5 2.5 0 11-5 0 2.5 2.5 0 015 0z"/>
                    </svg>
                </div>
            </div>
            <h4 class="text-2xl font-black text-slate-900"><?= number_format($totalAlumni) ?></h4>
            <p class="text-[11px] text-emerald-600 font-semibold mt-1">Alumni Aktif Terdata</p>
        </div>

        <!-- Pending Alumni -->
        <div class="bg-white rounded-2xl p-5 border border-slate-200/90 shadow-xs hover:shadow-md transition-all">
            <div class="flex items-center justify-between mb-3">
                <span class="text-xs font-bold uppercase tracking-wider text-slate-400">Alumni Baru</span>
                <div class="w-9 h-9 rounded-xl <?= $totalPendingAlumni > 0 ? 'bg-amber-50 text-amber-600' : 'bg-slate-100 text-slate-400' ?> flex items-center justify-center">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18 9v3m0 0v3m0-3h3m-3 0h-3m-2-5a4 4 0 11-8 0 4 4 0 018 0zM3 20a6 6 0 0112 0v1H3v-1z"/>
                    </svg>
                </div>
            </div>
            <h4 class="text-2xl font-black <?= $totalPendingAlumni > 0 ? 'text-amber-600' : 'text-slate-900' ?>">
                <?= number_format($totalPendingAlumni) ?>
            </h4>
            <p class="text-[11px] text-slate-500 mt-1">Menunggu Approval</p>
        </div>

        <!-- Perusahaan Pending -->
        <div class="bg-white rounded-2xl p-5 border border-slate-200/90 shadow-xs hover:shadow-md transition-all">
            <div class="flex items-center justify-between mb-3">
                <span class="text-xs font-bold uppercase tracking-wider text-slate-400">Mitra PT Baru</span>
                <div class="w-9 h-9 rounded-xl <?= $totalPerusahaanPending > 0 ? 'bg-purple-50 text-purple-600' : 'bg-slate-100 text-slate-400' ?> flex items-center justify-center">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/>
                    </svg>
                </div>
            </div>
            <h4 class="text-2xl font-black <?= $totalPerusahaanPending > 0 ? 'text-purple-600' : 'text-slate-900' ?>">
                <?= number_format($totalPerusahaanPending) ?>
            </h4>
            <p class="text-[11px] text-slate-500 mt-1">Menunggu Verifikasi</p>
        </div>

        <!-- Lowongan Aktif -->
        <div class="bg-white rounded-2xl p-5 border border-slate-200/90 shadow-xs hover:shadow-md transition-all">
            <div class="flex items-center justify-between mb-3">
                <span class="text-xs font-bold uppercase tracking-wider text-slate-400">Lowongan</span>
                <div class="w-9 h-9 rounded-xl bg-blue-50 text-blue-600 flex items-center justify-center">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 13.255A23.931 23.931 0 0112 15c-3.183 0-6.22-.62-9-1.745M16 6V4a2 2 0 00-2-2h-4a2 2 0 00-2 2v2m4 6h.01M5 20h14a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/>
                    </svg>
                </div>
            </div>
            <h4 class="text-2xl font-black text-slate-900"><?= number_format($totalLowonganAktif) ?></h4>
            <p class="text-[11px] text-blue-600 font-semibold mt-1">Peluang Kerja Aktif</p>
        </div>

        <!-- Tracer Study Responses -->
        <div class="bg-white rounded-2xl p-5 border border-slate-200/90 shadow-xs hover:shadow-md transition-all">
            <div class="flex items-center justify-between mb-3">
                <span class="text-xs font-bold uppercase tracking-wider text-slate-400">Tracer Study</span>
                <div class="w-9 h-9 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"/>
                    </svg>
                </div>
            </div>
            <h4 class="text-2xl font-black text-slate-900"><?= number_format($totalTracerStudy) ?></h4>
            <p class="text-[11px] text-emerald-600 font-semibold mt-1">Respon Masuk</p>
        </div>

        <!-- Pengajuan Dokumen -->
        <div class="bg-white rounded-2xl p-5 border border-slate-200/90 shadow-xs hover:shadow-md transition-all">
            <div class="flex items-center justify-between mb-3">
                <span class="text-xs font-bold uppercase tracking-wider text-slate-400">Legalisir</span>
                <div class="w-9 h-9 rounded-xl <?= $totalPendingDokumen > 0 ? 'bg-rose-50 text-rose-600' : 'bg-slate-100 text-slate-400' ?> flex items-center justify-center">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                    </svg>
                </div>
            </div>
            <h4 class="text-2xl font-black <?= $totalPendingDokumen > 0 ? 'text-rose-600' : 'text-slate-900' ?>">
                <?= number_format($totalPendingDokumen) ?>
            </h4>
            <p class="text-[11px] text-slate-500 mt-1">Perlu Diproses</p>
        </div>

    </div>

    <!-- Main Section: 2 Columns -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
        
        <!-- Left: Approval Lists (2 Columns Wide) -->
        <div class="lg:col-span-2 space-y-8">
            
            <!-- Pending Alumni Registrations Card -->
            <div class="bg-white rounded-3xl border border-slate-200/90 shadow-xs overflow-hidden">
                <div class="p-6 sm:p-7 border-b border-slate-100 flex items-center justify-between">
                    <div>
                        <div class="flex items-center gap-2">
                            <h3 class="text-lg font-bold text-slate-900">Pendaftaran Alumni Menunggu Verifikasi</h3>
                            <?php if ($totalPendingAlumni > 0): ?>
                                <span class="px-2 py-0.5 rounded-full text-xs font-bold bg-amber-100 text-amber-800">
                                    <?= $totalPendingAlumni ?> Baru
                                </span>
                            <?php endif; ?>
                        </div>
                        <p class="text-xs text-slate-500 mt-0.5">Periksa NISN dan identitas lulusan sebelum menyetujui akun</p>
                    </div>
                    <a href="<?= base_url('/admin/alumni') ?>" class="text-xs font-bold text-primary-600 hover:text-primary-700 transition-colors">
                        Kelola Semua Alumni &rarr;
                    </a>
                </div>

                <?php if (empty($recentPending)): ?>
                    <div class="p-12 text-center text-slate-400">
                        <div class="w-14 h-14 rounded-2xl bg-emerald-50 text-emerald-600 flex items-center justify-center mx-auto mb-3">
                            <svg class="w-7 h-7" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                            </svg>
                        </div>
                        <h4 class="font-bold text-slate-800 text-sm">Semua Pendaftaran Telah Diproses</h4>
                        <p class="text-xs text-slate-500 mt-1">Tidak ada alumni yang sedang menunggu persetujuan akun saat ini.</p>
                    </div>
                <?php else: ?>
                    <div class="overflow-x-auto">
                        <table class="w-full text-left border-collapse">
                            <thead>
                                <tr class="border-b border-slate-100 bg-slate-50/70 text-[11px] font-bold uppercase tracking-wider text-slate-500">
                                    <th class="py-3 px-6">Nama Alumni</th>
                                    <th class="py-3 px-6">Jurusan & Tahun</th>
                                    <th class="py-3 px-6">Email / Kontak</th>
                                    <th class="py-3 px-6 text-right">Aksi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100 text-xs">
                                <?php foreach ($recentPending as $alumni): ?>
                                    <tr class="hover:bg-slate-50/60 transition-colors">
                                        <td class="py-4 px-6 font-bold text-slate-900">
                                            <div class="flex items-center gap-3">
                                                <div class="w-9 h-9 rounded-xl bg-primary-100 text-primary-700 flex items-center justify-center font-bold text-xs uppercase flex-shrink-0">
                                                    <?= e(getInitials($alumni['nama_lengkap'] ?? 'A')) ?>
                                                </div>
                                                <div>
                                                    <div class="text-slate-900"><?= e($alumni['nama_lengkap']) ?></div>
                                                    <div class="text-[11px] text-slate-400 font-normal">NISN: <?= e($alumni['nisn'] ?? '-') ?></div>
                                                </div>
                                            </div>
                                        </td>
                                        <td class="py-4 px-6">
                                            <div class="font-semibold text-slate-700"><?= e($alumni['jurusan'] ?? '-') ?></div>
                                            <div class="text-slate-400">Lulus: <?= e($alumni['tahun_lulus'] ?? '-') ?></div>
                                        </td>
                                        <td class="py-4 px-6 text-slate-600">
                                            <div><?= e($alumni['email'] ?? '-') ?></div>
                                            <div class="text-slate-400"><?= e($alumni['no_hp'] ?? '-') ?></div>
                                        </td>
                                        <td class="py-4 px-6 text-right">
                                            <a href="<?= base_url('/admin/alumni/detail?id=' . $alumni['id']) ?>" 
                                               class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-primary-50 text-primary-700 hover:bg-primary-600 hover:text-white font-bold text-xs transition-all shadow-2xs">
                                                <span>Tinjau</span>
                                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/>
                                                </svg>
                                            </a>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Pending Companies Card -->
            <?php if (!empty($recentPerusahaanPending)): ?>
                <div class="bg-white rounded-3xl border border-slate-200/90 shadow-xs overflow-hidden">
                    <div class="p-6 sm:p-7 border-b border-slate-100 flex items-center justify-between">
                        <div>
                            <div class="flex items-center gap-2">
                                <h3 class="text-lg font-bold text-slate-900">Pendaftaran Perusahaan Menunggu Verifikasi</h3>
                                <span class="px-2 py-0.5 rounded-full text-xs font-bold bg-purple-100 text-purple-800">
                                    <?= count($recentPerusahaanPending) ?> Perusahaan
                                </span>
                            </div>
                            <p class="text-xs text-slate-500 mt-0.5">Verifikasi legalitas mitra sebelum mereka dapat memposting lowongan kerja</p>
                        </div>
                        <a href="<?= base_url('/admin/perusahaan') ?>" class="text-xs font-bold text-primary-600 hover:text-primary-700 transition-colors">
                            Kelola Semua &rarr;
                        </a>
                    </div>
                    <div class="divide-y divide-slate-100 text-xs">
                        <?php foreach ($recentPerusahaanPending as $pt): ?>
                            <div class="p-5 flex items-center justify-between hover:bg-slate-50/60 transition-colors">
                                <div class="flex items-center gap-3.5">
                                    <div class="w-10 h-10 rounded-xl bg-purple-50 text-purple-700 flex items-center justify-center font-bold text-sm uppercase">
                                        <?= mb_substr($pt['nama_perusahaan'] ?? 'P', 0, 1) ?>
                                    </div>
                                    <div>
                                        <h4 class="font-bold text-slate-900 text-sm"><?= e($pt['nama_perusahaan']) ?></h4>
                                        <div class="flex items-center gap-2 text-slate-500 mt-0.5">
                                            <span><?= e($pt['bidang_usaha'] ?? 'Mitra Industri') ?></span>
                                            <span class="w-1 h-1 rounded-full bg-slate-300"></span>
                                            <span>CP: <?= e($pt['contact_person'] ?? '-') ?></span>
                                            <span class="w-1 h-1 rounded-full bg-slate-300"></span>
                                            <span><?= e($pt['email'] ?? $pt['user_email'] ?? '-') ?></span>
                                        </div>
                                    </div>
                                </div>
                                <a href="<?= base_url('/admin/perusahaan') ?>" class="px-3.5 py-1.5 rounded-xl bg-purple-50 hover:bg-purple-600 text-purple-700 hover:text-white font-bold transition-colors">
                                    Verifikasi PT
                                </a>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endif; ?>

            <!-- Activity Log Card -->
            <div class="bg-white rounded-3xl border border-slate-200/90 shadow-xs p-6 sm:p-7">
                <div class="flex items-center justify-between mb-5">
                    <div>
                        <h3 class="text-lg font-bold text-slate-900">Log Aktivitas Portal (Audit Trail)</h3>
                        <p class="text-xs text-slate-500 mt-0.5">Riwayat login, pembaruan data, dan interaksi sistem terbaru</p>
                    </div>
                </div>

                <?php if (empty($recentActivity)): ?>
                    <p class="text-xs text-slate-400 text-center py-6">Belum ada riwayat aktivitas yang tercatat.</p>
                <?php else: ?>
                    <div class="space-y-3">
                        <?php foreach ($recentActivity as $log): ?>
                            <div class="flex items-start gap-3.5 p-3 rounded-2xl bg-slate-50/70 border border-slate-100 hover:bg-white hover:shadow-2xs transition-all">
                                <div class="w-8 h-8 rounded-xl bg-white border border-slate-200 flex items-center justify-center text-slate-600 flex-shrink-0 mt-0.5 shadow-2xs">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                    </svg>
                                </div>
                                <div class="flex-1 min-w-0">
                                    <div class="flex items-center justify-between gap-2">
                                        <p class="text-xs font-bold text-slate-900">
                                            <?= e($log['user_nama'] ?? 'Pengguna') ?>
                                            <span class="text-[10px] font-semibold text-slate-400 uppercase ml-1">(<?= e($log['user_role'] ?? 'system') ?>)</span>
                                        </p>
                                        <span class="text-[11px] text-slate-400 flex-shrink-0"><?= time_ago($log['created_at']) ?></span>
                                    </div>
                                    <p class="text-xs text-slate-700 font-medium mt-0.5"><?= e($log['aktivitas']) ?></p>
                                    <?php if (!empty($log['detail'])): ?>
                                        <p class="text-[11px] text-slate-500 mt-0.5 line-clamp-1"><?= e($log['detail']) ?></p>
                                    <?php endif; ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>

        </div>

        <!-- Right: Admin Shortcuts & Quick Actions (1 Column Wide) -->
        <div class="space-y-8">
            
            <!-- Admin Navigation Grid -->
            <div class="bg-white rounded-3xl p-6 border border-slate-200/90 shadow-xs">
                <h3 class="text-base font-bold text-slate-900 mb-4 flex items-center gap-2">
                    <svg class="w-5 h-5 text-primary-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zM14 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zM14 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z"/>
                    </svg>
                    <span>Pintasan Pengelolaan</span>
                </h3>

                <div class="grid grid-cols-1 gap-2.5">
                    <a href="<?= base_url('/admin/alumni') ?>" class="flex items-center justify-between p-3.5 rounded-2xl bg-slate-50 hover:bg-primary-50 border border-slate-100 hover:border-primary-200 text-slate-700 hover:text-primary-700 transition-all group">
                        <div class="flex items-center gap-3">
                            <div class="w-9 h-9 rounded-xl bg-white border border-slate-200 flex items-center justify-center text-primary-600 shadow-2xs group-hover:scale-110 transition-transform">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197m13.5-9a2.5 2.5 0 11-5 0 2.5 2.5 0 015 0z"/>
                                </svg>
                            </div>
                            <div class="text-xs font-bold text-slate-900 group-hover:text-primary-700">Data Master Alumni</div>
                        </div>
                        <span class="text-xs font-bold text-slate-400 group-hover:text-primary-600">&rarr;</span>
                    </a>

                    <a href="<?= base_url('/admin/tracer-study') ?>" class="flex items-center justify-between p-3.5 rounded-2xl bg-slate-50 hover:bg-emerald-50 border border-slate-100 hover:border-emerald-200 text-slate-700 hover:text-emerald-700 transition-all group">
                        <div class="flex items-center gap-3">
                            <div class="w-9 h-9 rounded-xl bg-white border border-slate-200 flex items-center justify-center text-emerald-600 shadow-2xs group-hover:scale-110 transition-transform">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"/>
                                </svg>
                            </div>
                            <div class="text-xs font-bold text-slate-900 group-hover:text-emerald-700">Form & Hasil Tracer Study</div>
                        </div>
                        <span class="text-xs font-bold text-slate-400 group-hover:text-emerald-600">&rarr;</span>
                    </a>

                    <a href="<?= base_url('/admin/lowongan') ?>" class="flex items-center justify-between p-3.5 rounded-2xl bg-slate-50 hover:bg-blue-50 border border-slate-100 hover:border-blue-200 text-slate-700 hover:text-blue-700 transition-all group">
                        <div class="flex items-center gap-3">
                            <div class="w-9 h-9 rounded-xl bg-white border border-slate-200 flex items-center justify-center text-blue-600 shadow-2xs group-hover:scale-110 transition-transform">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 13.255A23.931 23.931 0 0112 15c-3.183 0-6.22-.62-9-1.745M16 6V4a2 2 0 00-2-2h-4a2 2 0 00-2 2v2m4 6h.01M5 20h14a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/>
                                </svg>
                            </div>
                            <div class="text-xs font-bold text-slate-900 group-hover:text-blue-700">Moderasi Lowongan Kerja</div>
                        </div>
                        <span class="text-xs font-bold text-slate-400 group-hover:text-blue-600">&rarr;</span>
                    </a>

                    <a href="<?= base_url('/admin/dokumen') ?>" class="flex items-center justify-between p-3.5 rounded-2xl bg-slate-50 hover:bg-rose-50 border border-slate-100 hover:border-rose-200 text-slate-700 hover:text-rose-700 transition-all group">
                        <div class="flex items-center gap-3">
                            <div class="w-9 h-9 rounded-xl bg-white border border-slate-200 flex items-center justify-center text-rose-600 shadow-2xs group-hover:scale-110 transition-transform">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                                </svg>
                            </div>
                            <div class="text-xs font-bold text-slate-900 group-hover:text-rose-700">Legalisir Ijazah Masuk</div>
                        </div>
                        <span class="text-xs font-bold text-slate-400 group-hover:text-rose-600">&rarr;</span>
                    </a>

                    <a href="<?= base_url('/admin/berita') ?>" class="flex items-center justify-between p-3.5 rounded-2xl bg-slate-50 hover:bg-amber-50 border border-slate-100 hover:border-amber-200 text-slate-700 hover:text-amber-700 transition-all group">
                        <div class="flex items-center gap-3">
                            <div class="w-9 h-9 rounded-xl bg-white border border-slate-200 flex items-center justify-center text-amber-600 shadow-2xs group-hover:scale-110 transition-transform">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 20H5a2 2 0 01-2-2V6a2 2 0 012-2h10a2 2 0 012 2v1m2 13a2 2 0 01-2-2V7m2 13a2 2 0 002-2V9a2 2 0 00-2-2h-2m-4-3H9M7 16h6M7 8h6v4H7V8z"/>
                                </svg>
                            </div>
                            <div class="text-xs font-bold text-slate-900 group-hover:text-amber-700">Publikasi Berita & Agenda</div>
                        </div>
                        <span class="text-xs font-bold text-slate-400 group-hover:text-amber-600">&rarr;</span>
                    </a>

                    <a href="<?= base_url('/admin/laporan') ?>" class="flex items-center justify-between p-3.5 rounded-2xl bg-slate-50 hover:bg-indigo-50 border border-slate-100 hover:border-indigo-200 text-slate-700 hover:text-indigo-700 transition-all group">
                        <div class="flex items-center gap-3">
                            <div class="w-9 h-9 rounded-xl bg-white border border-slate-200 flex items-center justify-center text-indigo-600 shadow-2xs group-hover:scale-110 transition-transform">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                                </svg>
                            </div>
                            <div class="text-xs font-bold text-slate-900 group-hover:text-indigo-700">Laporan & Export Excel</div>
                        </div>
                        <span class="text-xs font-bold text-slate-400 group-hover:text-indigo-600">&rarr;</span>
                    </a>
                </div>
            </div>

            <!-- School Accreditation & System Info Card -->
            <div class="bg-gradient-to-br from-primary-950 to-slate-900 rounded-3xl p-6 text-white border border-primary-800 shadow-lg">
                <div class="flex items-center gap-3 mb-3">
                    <div class="w-10 h-10 rounded-xl bg-white/10 flex items-center justify-center text-primary-300 font-bold">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 14l9-5-9-5-9 5 9 5z"/>
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 14l6.16-3.422a12.083 12.083 0 01.665 6.479A11.952 11.952 0 0012 20.055a11.952 11.952 0 00-6.824-2.998 12.078 12.078 0 01.665-6.479L12 14z"/>
                        </svg>
                    </div>
                    <div>
                        <h4 class="font-bold text-sm text-white">SMK Pasundan 2 Bandung</h4>
                        <span class="text-[10px] font-semibold uppercase text-emerald-400 tracking-wider">Status Akreditasi A</span>
                    </div>
                </div>
                <p class="text-xs text-slate-300 leading-relaxed mb-4">
                    Data alumni dan tracer study disinkronkan untuk kebutuhan akreditasi sekolah, BKK (Bursa Kerja Khusus), dan pelaporan Kemendikbudristek.
                </p>
                <div class="pt-3 border-t border-white/10 flex items-center justify-between text-[11px] text-slate-400">
                    <span>Server: Nginx / PHP <?= PHP_VERSION ?></span>
                    <span class="text-emerald-400 font-medium">&bull; Sistem Normal</span>
                </div>
            </div>

        </div>

    </div>

</div>

<?php require_once __DIR__ . '/../../templates/footer_sidebar.php'; ?>

</body>
</html>
