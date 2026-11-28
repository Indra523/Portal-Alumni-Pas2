<?php
/**
 * =====================================================
 * DASHBOARD ALUMNI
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

// Auth validation
if (!isLoggedIn()) {
    setFlash('warning', 'Silakan login terlebih dahulu.');
    redirect('/login');
}

$userId = getUserId();
$userName = getUserName();
$userRole = getUserRole();
$db = db();

// Get alumni data
$alumni = getAlumniByUserId($userId);
$alumniId = $alumni['id'] ?? 0;

// Calculate profile completion
$checkFields = ['nama_lengkap', 'nisn', 'nik', 'tempat_lahir', 'tanggal_lahir', 'no_hp', 'alamat', 'foto_profil', 'status_utama'];
$filledCount = 0;
foreach ($checkFields as $field) {
    if (!empty($alumni[$field])) {
        $filledCount++;
    }
}
$completionPercent = round(($filledCount / count($checkFields)) * 100);

// Get Tracer Study status
$tracerResponse = $db->selectOne(
    "SELECT * FROM tracer_study_responses WHERE alumni_id = ?",
    [$alumniId]
);
$hasFilledTracer = !empty($tracerResponse);

$activeTracerForm = $db->selectOne(
    "SELECT * FROM tracer_study_forms WHERE status = 'active' ORDER BY id DESC LIMIT 1"
);

// Count applications
$totalLamaran = $db->count(
    "SELECT COUNT(*) FROM lamaran WHERE alumni_id = ?",
    [$alumniId]
);

$lamaranDiterima = $db->count(
    "SELECT COUNT(*) FROM lamaran WHERE alumni_id = ? AND status = 'diterima'",
    [$alumniId]
);

// Count document requests
$totalDokumen = $db->count(
    "SELECT COUNT(*) FROM pengajuan_dokumen WHERE alumni_id = ?",
    [$alumniId]
);

// Latest jobs (4 items)
$lowonganTerbaru = $db->select(
    "SELECT l.*, p.nama_perusahaan, p.logo as company_logo
     FROM lowongan l
     LEFT JOIN perusahaan p ON l.perusahaan_id = p.id
     WHERE l.status = 'active' AND (l.deadline IS NULL OR l.deadline >= CURDATE())
     ORDER BY l.created_at DESC
     LIMIT 4"
);

// Recent notifications
$notifications = $db->select(
    "SELECT * FROM notifikasi WHERE user_id = ? ORDER BY created_at DESC LIMIT 5",
    [$userId]
);

// Recent documents
$recentDokumen = $db->select(
    "SELECT * FROM pengajuan_dokumen WHERE alumni_id = ? ORDER BY created_at DESC LIMIT 3",
    [$alumniId]
);

$pageTitle = 'Dashboard Alumni';
$pageSubtitle = 'Selamat datang di ruang personal alumni SMK Pasundan 2 Bandung';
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

    <!-- Hero Greeting & Profile Status Banner -->
    <div class="relative bg-gradient-to-br from-primary-900 via-primary-800 to-slate-900 rounded-3xl p-6 sm:p-8 text-white overflow-hidden shadow-xl shadow-primary-950/10 border border-primary-700/50">
        <div class="absolute -top-12 -right-12 w-64 h-64 bg-primary-500/20 rounded-full blur-3xl pointer-events-none"></div>
        <div class="absolute -bottom-10 -left-10 w-48 h-48 bg-emerald-500/15 rounded-full blur-2xl pointer-events-none"></div>

        <div class="relative z-10 flex flex-col md:flex-row items-start md:items-center justify-between gap-6">
            <!-- User Info -->
            <div class="flex items-center gap-5">
                <div class="w-16 h-16 sm:w-20 sm:h-20 rounded-2xl bg-white/10 backdrop-blur-md border border-white/20 flex items-center justify-center text-white text-2xl sm:text-3xl font-black shadow-inner flex-shrink-0 overflow-hidden">
                    <?php if (!empty($alumni['foto_profil'])): ?>
                        <img src="<?= base_url('/' . e($alumni['foto_profil'])) ?>" alt="<?= e($userName) ?>" class="w-full h-full object-cover">
                    <?php else: ?>
                        <?= e(getInitials($userName ?? 'Alumni')) ?>
                    <?php endif; ?>
                </div>

                <div>
                    <div class="flex flex-wrap items-center gap-2 mb-1.5">
                        <span class="px-2.5 py-0.5 rounded-full text-xs font-semibold bg-emerald-500/20 text-emerald-300 border border-emerald-400/30">
                            Alumni Terverifikasi
                        </span>
                        <?php if (!empty($alumni['jurusan'])): ?>
                            <span class="px-2.5 py-0.5 rounded-full text-xs font-semibold bg-white/10 text-white border border-white/15">
                                <?= e($alumni['jurusan']) ?>
                            </span>
                        <?php endif; ?>
                        <?php if (!empty($alumni['tahun_lulus'])): ?>
                            <span class="text-xs text-slate-300">
                                Angkatan <?= e($alumni['tahun_lulus']) ?>
                            </span>
                        <?php endif; ?>
                    </div>
                    <h2 class="text-2xl sm:text-3xl font-black tracking-tight text-white">
                        Halo, <?= e($userName ?? 'Alumni') ?>!
                    </h2>
                    <p class="text-slate-300 text-xs sm:text-sm mt-1 max-w-xl leading-relaxed">
                        Pantau status pengisian tracer study, lamaran karir mitra industri, dan pengurusan legalisir dokumen sekolah Anda di sini.
                    </p>
                </div>
            </div>

            <!-- Profile Completeness Widget -->
            <div class="w-full md:w-64 p-4 rounded-2xl bg-white/10 backdrop-blur-md border border-white/15 flex-shrink-0">
                <div class="flex items-center justify-between text-xs font-bold mb-2">
                    <span class="text-slate-200">Kelengkapan Profil</span>
                    <span class="text-emerald-300"><?= $completionPercent ?>%</span>
                </div>
                <div class="w-full bg-white/20 rounded-full h-2 overflow-hidden mb-3">
                    <div class="bg-gradient-to-r from-emerald-400 to-teal-300 h-2 rounded-full transition-all duration-500" style="width: <?= $completionPercent ?>%"></div>
                </div>
                <?php if ($completionPercent < 100): ?>
                    <a href="<?= base_url('/alumni/profil') ?>" class="block text-center text-xs font-bold text-white bg-white/15 hover:bg-white/25 py-2 px-3 rounded-xl transition-all border border-white/20">
                        Lengkapi Data Profil &rarr;
                    </a>
                <?php else: ?>
                    <div class="text-center text-[11px] text-emerald-200 font-semibold flex items-center justify-center gap-1">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                        </svg>
                        Profil Anda Telah Lengkap
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Tracer Study Alert Banner -->
    <?php if (!$hasFilledTracer): ?>
        <div class="bg-gradient-to-r from-amber-500/10 via-amber-50 to-amber-100/50 border border-amber-200 rounded-3xl p-6 flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4 shadow-xs">
            <div class="flex items-start gap-4">
                <div class="w-12 h-12 rounded-2xl bg-amber-500 text-white flex items-center justify-center flex-shrink-0 shadow-md shadow-amber-500/20">
                    <svg class="w-6 h-6 animate-bounce" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                    </svg>
                </div>
                <div>
                    <h3 class="font-bold text-slate-900 text-base">Tracer Study <?= e($activeTracerForm['tahun_ajaran'] ?? date('Y')) ?> Belum Diisi</h3>
                    <p class="text-xs sm:text-sm text-slate-600 mt-0.5">
                        Kontribusi data karir dan studi lanjut Anda sangat berharga untuk evaluasi kurikulum serta akreditasi SMK Pasundan 2 Bandung.
                    </p>
                </div>
            </div>
            <a href="<?= base_url('/alumni/tracer-study') ?>" class="flex-shrink-0 inline-flex items-center gap-2 px-5 py-2.5 bg-amber-600 hover:bg-amber-700 text-white text-xs font-bold rounded-xl transition-all shadow-md shadow-amber-600/20">
                <span>Isi Tracer Study Sekarang</span>
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3"/>
                </svg>
            </a>
        </div>
    <?php else: ?>
        <div class="bg-emerald-50 border border-emerald-200/80 rounded-3xl p-5 flex items-center justify-between gap-4 shadow-xs">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-xl bg-emerald-600 text-white flex items-center justify-center flex-shrink-0 shadow-sm">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                    </svg>
                </div>
                <div>
                    <h4 class="font-bold text-slate-900 text-sm">Tracer Study Berhasil Diisi</h4>
                    <p class="text-xs text-slate-500">Terima kasih telah berpartisipasi dalam peningkatan mutu pendidikan SMK Pasundan 2.</p>
                </div>
            </div>
            <a href="<?= base_url('/alumni/tracer-study/hasil') ?>" class="text-xs font-bold text-emerald-700 hover:text-emerald-800 underline">
                Lihat Respon Saya &rarr;
            </a>
        </div>
    <?php endif; ?>

    <!-- 4 Key Metrics Overview -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5">
        <!-- Metric 1: Tracer Status -->
        <div class="bg-white rounded-3xl p-6 border border-slate-200/90 shadow-xs hover:shadow-md transition-all flex items-center justify-between">
            <div>
                <p class="text-xs font-bold uppercase tracking-wider text-slate-400">Tracer Study</p>
                <h4 class="text-lg font-black text-slate-900 mt-1">
                    <?= $hasFilledTracer ? '<span class="text-emerald-600">Sudah Diisi</span>' : '<span class="text-amber-600">Belum Diisi</span>' ?>
                </h4>
                <p class="text-[11px] text-slate-500 mt-0.5"><?= e($activeTracerForm['tahun_ajaran'] ?? date('Y')) ?></p>
            </div>
            <div class="w-13 h-13 rounded-2xl <?= $hasFilledTracer ? 'bg-emerald-50 text-emerald-600' : 'bg-amber-50 text-amber-600' ?> flex items-center justify-center flex-shrink-0">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"/>
                </svg>
            </div>
        </div>

        <!-- Metric 2: Applications Submitted -->
        <div class="bg-white rounded-3xl p-6 border border-slate-200/90 shadow-xs hover:shadow-md transition-all flex items-center justify-between">
            <div>
                <p class="text-xs font-bold uppercase tracking-wider text-slate-400">Lamaran Dikirim</p>
                <h4 class="text-2xl font-black text-slate-900 mt-1"><?= number_format($totalLamaran) ?></h4>
                <p class="text-[11px] text-slate-500 mt-0.5"><span class="text-emerald-600 font-semibold"><?= $lamaranDiterima ?></span> diterima</p>
            </div>
            <div class="w-13 h-13 rounded-2xl bg-blue-50 text-primary-600 flex items-center justify-center flex-shrink-0">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                </svg>
            </div>
        </div>

        <!-- Metric 3: Documents Requested -->
        <div class="bg-white rounded-3xl p-6 border border-slate-200/90 shadow-xs hover:shadow-md transition-all flex items-center justify-between">
            <div>
                <p class="text-xs font-bold uppercase tracking-wider text-slate-400">Legalisir Dokumen</p>
                <h4 class="text-2xl font-black text-slate-900 mt-1"><?= number_format($totalDokumen) ?></h4>
                <p class="text-[11px] text-slate-500 mt-0.5">Pengajuan berkas</p>
            </div>
            <div class="w-13 h-13 rounded-2xl bg-purple-50 text-purple-600 flex items-center justify-center flex-shrink-0">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"/>
                </svg>
            </div>
        </div>

        <!-- Metric 4: Open Opportunities -->
        <div class="bg-white rounded-3xl p-6 border border-slate-200/90 shadow-xs hover:shadow-md transition-all flex items-center justify-between">
            <div>
                <p class="text-xs font-bold uppercase tracking-wider text-slate-400">Peluang Karir</p>
                <h4 class="text-2xl font-black text-slate-900 mt-1"><?= count($lowonganTerbaru) ?></h4>
                <p class="text-[11px] text-slate-500 mt-0.5">Lowongan aktif baru</p>
            </div>
            <div class="w-13 h-13 rounded-2xl bg-emerald-50 text-emerald-600 flex items-center justify-center flex-shrink-0">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 13.255A23.931 23.931 0 0112 15c-3.183 0-6.22-.62-9-1.745M16 6V4a2 2 0 00-2-2h-4a2 2 0 00-2 2v2m4 6h.01M5 20h14a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/>
                </svg>
            </div>
        </div>
    </div>

    <!-- Main Content 2 Columns -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
        
        <!-- Left: Recommended Jobs & Documents (2 Columns wide) -->
        <div class="lg:col-span-2 space-y-8">
            
            <!-- Job Recommendations Card -->
            <div class="bg-white rounded-3xl p-6 sm:p-7 border border-slate-200/90 shadow-xs">
                <div class="flex items-center justify-between mb-6">
                    <div>
                        <h3 class="text-lg font-bold text-slate-900">Peluang Karir & Lowongan Kerja Terbaru</h3>
                        <p class="text-xs text-slate-500 mt-0.5">Rekomendasi dari perusahaan rekanan untuk lulusan SMK Pasundan 2</p>
                    </div>
                    <a href="<?= base_url('/lowongan') ?>" class="text-xs font-bold text-primary-600 hover:text-primary-700 flex items-center gap-1 transition-colors">
                        <span>Semua Lowongan</span>
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/>
                        </svg>
                    </a>
                </div>

                <?php if (empty($lowonganTerbaru)): ?>
                    <div class="text-center py-10 text-slate-400">
                        <svg class="w-12 h-12 mx-auto mb-2 text-slate-300" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M21 13.255A23.931 23.931 0 0112 15c-3.183 0-6.22-.62-9-1.745M16 6V4a2 2 0 00-2-2h-4a2 2 0 00-2 2v2m4 6h.01M5 20h14a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/>
                        </svg>
                        <p class="text-sm font-semibold">Belum ada lowongan baru saat ini</p>
                    </div>
                <?php else: ?>
                    <div class="space-y-4">
                        <?php foreach ($lowonganTerbaru as $job): ?>
                            <div class="p-4 rounded-2xl border border-slate-100 bg-slate-50/50 hover:bg-white hover:border-primary-200 hover:shadow-md transition-all flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                                <div class="flex items-center gap-4">
                                    <div class="w-12 h-12 rounded-xl bg-white border border-slate-200 flex items-center justify-center flex-shrink-0 overflow-hidden shadow-2xs">
                                        <?php if (!empty($job['company_logo'])): ?>
                                            <img src="<?= base_url('/uploads/companies/' . e($job['company_logo'])) ?>" alt="" class="w-8 h-8 object-contain">
                                        <?php else: ?>
                                            <span class="font-bold text-primary-700 uppercase"><?= mb_substr($job['nama_perusahaan'] ?? 'P', 0, 1) ?></span>
                                        <?php endif; ?>
                                    </div>
                                    <div>
                                        <h4 class="font-bold text-slate-900 text-sm hover:text-primary-600 transition-colors">
                                            <a href="<?= base_url('/lowongan/detail?id=' . $job['id']) ?>"><?= e($job['judul']) ?></a>
                                        </h4>
                                        <div class="flex items-center gap-3 text-xs text-slate-500 mt-1">
                                            <span><?= e($job['nama_perusahaan'] ?? 'Mitra SMK') ?></span>
                                            <span class="w-1 h-1 rounded-full bg-slate-300"></span>
                                            <span><?= e($job['lokasi'] ?? 'Bandung') ?></span>
                                            <span class="w-1 h-1 rounded-full bg-slate-300"></span>
                                            <span class="font-semibold text-emerald-600"><?= format_salary_range($job['gaji_min'], $job['gaji_max']) ?></span>
                                        </div>
                                    </div>
                                </div>
                                <div class="flex items-center gap-2 self-end sm:self-center">
                                    <a href="<?= base_url('/lowongan/detail?id=' . $job['id']) ?>" class="px-3.5 py-1.5 rounded-xl text-xs font-bold bg-primary-600 hover:bg-primary-700 text-white transition-colors shadow-2xs">
                                        Lihat Detail
                                    </a>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Recent Document Legalization Card -->
            <div class="bg-white rounded-3xl p-6 sm:p-7 border border-slate-200/90 shadow-xs">
                <div class="flex items-center justify-between mb-5">
                    <div>
                        <h3 class="text-lg font-bold text-slate-900">Pengajuan Dokumen & Legalisir</h3>
                        <p class="text-xs text-slate-500 mt-0.5">Status verifikasi ijazah atau transkrip nilai Anda</p>
                    </div>
                    <a href="<?= base_url('/alumni/dokumen') ?>" class="text-xs font-bold text-primary-600 hover:text-primary-700 flex items-center gap-1 transition-colors">
                        <span>Ajukan Berkas</span>
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
                        </svg>
                    </a>
                </div>

                <?php if (empty($recentDokumen)): ?>
                    <div class="p-6 rounded-2xl bg-slate-50 border border-dashed border-slate-200 text-center">
                        <p class="text-xs text-slate-500">Anda belum pernah mengajukan legalisir dokumen.</p>
                        <a href="<?= base_url('/alumni/dokumen') ?>" class="inline-block mt-2 text-xs font-bold text-primary-600 hover:underline">
                            + Ajukan Permohonan Legalisir Ijazah
                        </a>
                    </div>
                <?php else: ?>
                    <div class="divide-y divide-slate-100">
                        <?php foreach ($recentDokumen as $doc): ?>
                            <div class="py-3.5 flex items-center justify-between">
                                <div>
                                    <h5 class="text-sm font-semibold text-slate-800 uppercase tracking-wide">
                                        <?= str_replace('_', ' ', e($doc['jenis_dokumen'])) ?>
                                    </h5>
                                    <p class="text-xs text-slate-400 mt-0.5">Diajukan: <?= format_date($doc['created_at']) ?> &bull; <?= (int)$doc['jumlah_salinan'] ?> salinan</p>
                                </div>
                                <div>
                                    <?= statusBadge($doc['status']) ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>

        </div>

        <!-- Right Column: Quick Actions & Notifications (1 Column wide) -->
        <div class="space-y-8">
            
            <!-- Quick Actions Card -->
            <div class="bg-white rounded-3xl p-6 border border-slate-200/90 shadow-xs">
                <h3 class="text-base font-bold text-slate-900 mb-4 flex items-center gap-2">
                    <svg class="w-5 h-5 text-amber-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"/>
                    </svg>
                    <span>Menu Cepat</span>
                </h3>

                <div class="space-y-2.5">
                    <a href="<?= base_url('/alumni/tracer-study') ?>" class="flex items-center gap-3 p-3.5 rounded-2xl bg-slate-50 hover:bg-primary-50 border border-slate-100 hover:border-primary-200 text-slate-700 hover:text-primary-700 transition-all group">
                        <div class="w-10 h-10 rounded-xl bg-white border border-slate-200 flex items-center justify-center text-primary-600 group-hover:scale-110 transition-transform shadow-2xs">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"/>
                            </svg>
                        </div>
                        <div class="text-xs">
                            <div class="font-bold text-slate-900 group-hover:text-primary-700">Kuesioner Tracer Study</div>
                            <div class="text-slate-400">Update data karir & alumni</div>
                        </div>
                    </a>

                    <a href="<?= base_url('/lowongan') ?>" class="flex items-center gap-3 p-3.5 rounded-2xl bg-slate-50 hover:bg-emerald-50 border border-slate-100 hover:border-emerald-200 text-slate-700 hover:text-emerald-700 transition-all group">
                        <div class="w-10 h-10 rounded-xl bg-white border border-slate-200 flex items-center justify-center text-emerald-600 group-hover:scale-110 transition-transform shadow-2xs">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 13.255A23.931 23.931 0 0112 15c-3.183 0-6.22-.62-9-1.745M16 6V4a2 2 0 00-2-2h-4a2 2 0 00-2 2v2m4 6h.01M5 20h14a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/>
                            </svg>
                        </div>
                        <div class="text-xs">
                            <div class="font-bold text-slate-900 group-hover:text-emerald-700">Bursa Lowongan Kerja</div>
                            <div class="text-slate-400">Lamar pekerjaan impian</div>
                        </div>
                    </a>

                    <a href="<?= base_url('/alumni/dokumen') ?>" class="flex items-center gap-3 p-3.5 rounded-2xl bg-slate-50 hover:bg-purple-50 border border-slate-100 hover:border-purple-200 text-slate-700 hover:text-purple-700 transition-all group">
                        <div class="w-10 h-10 rounded-xl bg-white border border-slate-200 flex items-center justify-center text-purple-600 group-hover:scale-110 transition-transform shadow-2xs">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                            </svg>
                        </div>
                        <div class="text-xs">
                            <div class="font-bold text-slate-900 group-hover:text-purple-700">Legalisir Dokumen</div>
                            <div class="text-slate-400">Ijazah & surat keterangan</div>
                        </div>
                    </a>

                    <a href="<?= base_url('/alumni/profil') ?>" class="flex items-center gap-3 p-3.5 rounded-2xl bg-slate-50 hover:bg-slate-100 border border-slate-100 hover:border-slate-300 text-slate-700 transition-all group">
                        <div class="w-10 h-10 rounded-xl bg-white border border-slate-200 flex items-center justify-center text-slate-600 group-hover:scale-110 transition-transform shadow-2xs">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/>
                            </svg>
                        </div>
                        <div class="text-xs">
                            <div class="font-bold text-slate-900">Perbarui Profil</div>
                            <div class="text-slate-400">Kontak, CV & foto profil</div>
                        </div>
                    </a>
                </div>
            </div>

            <!-- Notifications Feed -->
            <div class="bg-white rounded-3xl p-6 border border-slate-200/90 shadow-xs">
                <div class="flex items-center justify-between mb-4">
                    <h3 class="text-base font-bold text-slate-900 flex items-center gap-2">
                        <svg class="w-5 h-5 text-primary-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/>
                        </svg>
                        <span>Notifikasi Terkini</span>
                    </h3>
                </div>

                <?php if (empty($notifications)): ?>
                    <div class="py-8 text-center text-slate-400">
                        <p class="text-xs">Belum ada notifikasi baru untuk Anda.</p>
                    </div>
                <?php else: ?>
                    <div class="divide-y divide-slate-100">
                        <?php foreach ($notifications as $notif): ?>
                            <div class="py-3 flex items-start gap-3">
                                <div class="w-2 h-2 rounded-full bg-primary-600 mt-1.5 flex-shrink-0"></div>
                                <div class="flex-1 min-w-0">
                                    <h5 class="text-xs font-bold text-slate-800 line-clamp-1"><?= e($notif['judul']) ?></h5>
                                    <p class="text-[11px] text-slate-500 line-clamp-2 mt-0.5"><?= e($notif['pesan']) ?></p>
                                    <span class="text-[10px] text-slate-400 mt-1 block"><?= time_ago($notif['created_at']) ?></span>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>

            <!-- BKK Help / Contact Box -->
            <div class="bg-gradient-to-br from-slate-900 to-slate-800 rounded-3xl p-6 text-white border border-slate-700">
                <div class="flex items-center gap-3 mb-3">
                    <div class="w-9 h-9 rounded-xl bg-primary-500/30 flex items-center justify-center text-primary-300">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18.364 5.636l-3.536 3.536m0 5.656l3.536 3.536M9.172 9.172L5.636 5.636m3.536 9.192l-3.536 3.536M21 12a9 9 0 11-18 0 9 9 0 0118 0zm-5 0a4 4 0 11-8 0 4 4 0 018 0z"/>
                        </svg>
                    </div>
                    <div>
                        <h4 class="font-bold text-sm text-white">Butuh Bantuan BKK?</h4>
                        <p class="text-[11px] text-slate-400">Layanan Karir & Alumni</p>
                    </div>
                </div>
                <p class="text-xs text-slate-300 leading-relaxed mb-4">
                    Hubungi tim BKK SMK Pasundan 2 Bandung jika ada pertanyaan seputar tracer study atau info lowongan.
                </p>
                <div class="text-xs text-slate-300 space-y-1">
                    <div>Email: <a href="mailto:alumni@smkpasundan2.sch.id" class="text-primary-300 font-medium hover:underline">alumni@smkpasundan2.sch.id</a></div>
                    <div>WhatsApp: <span class="text-white font-medium">+62 812-3456-7890</span></div>
                </div>
            </div>

        </div>

    </div>

</div>

<?php require_once __DIR__ . '/../../templates/footer_sidebar.php'; ?>

</body>
</html>
