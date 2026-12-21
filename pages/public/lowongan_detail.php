<?php
/**
 * =====================================================
 * JOB DETAIL PAGE - Lowongan Detail
 * Portal Alumni SMK Pasundan 2 Bandung
 * =====================================================
 */

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../lib/comments.php';
require_once __DIR__ . '/../../lib/jobs.php';
$db = db();

// Get job ID
$jobId = isset($_GET['id']) ? (int) $_GET['id'] : 0;

if ($jobId <= 0) {
    redirect('/lowongan');
}

// Get job details
$job = $db->selectOne("
    SELECT l.*, (l.status = 'active' AND (l.deadline IS NULL OR l.deadline >= CURDATE())) AS is_open,
           p.nama_perusahaan, p.logo as company_logo, p.deskripsi as company_desc, p.website as company_website, p.alamat as company_address
    FROM lowongan l
    LEFT JOIN perusahaan p ON l.perusahaan_id = p.id
    WHERE l.id = ? AND l.status IN ('active', 'closed')
", [$jobId]);

if (!$job) {
    setFlash('error', 'Lowongan tidak ditemukan atau sudah ditutup.');
    redirect('/lowongan');
}

// Increment view count
$db->update("UPDATE lowongan SET views = views + 1 WHERE id = ?", [$jobId]);

// Get related jobs (same type, exclude current)
$relatedJobs = $db->select("
    SELECT l.*, p.nama_perusahaan, p.logo as company_logo
    FROM lowongan l
    LEFT JOIN perusahaan p ON l.perusahaan_id = p.id
    WHERE l.id != ? AND l.status = 'active' AND (l.deadline IS NULL OR l.deadline >= CURDATE()) AND l.tipe_kerja = ?
    ORDER BY l.created_at DESC
    LIMIT 3
", [$jobId, $job['tipe_kerja']]);

// Set page title
$pageTitle = e($job['judul']);

// Check if user can apply (logged in alumni)
$isOpen = (bool) $job['is_open'];
$canApply = isLoggedIn() && getUserRole() === 'alumni';
$isLoggedInUser = isLoggedIn();
$commentTargetType = 'lowongan';
$commentTargetId = (int) $jobId;
$commentReturnUrl = '/lowongan/detail?id=' . (int) $jobId . '#komentar';
$commentState = handleCommentRequest($commentTargetType, $commentTargetId, $commentReturnUrl, $job['judul']);
$commentsData = fetchComments($commentTargetType, $commentTargetId, isAdmin());
$companyMarkUrl = jobCompanyMarkUrl($job['company_logo'] ?? null, $job['perusahaan_id'] ?? null);
$jobPosterUrl = jobPosterUrl($job['gambar'] ?? null);
?>
<?php require_once __DIR__ . '/../../templates/header.php'; ?>

<!-- Breadcrumb -->
<section class="bg-gray-50 border-b border-gray-200">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-3">
        <nav class="flex items-center gap-2 text-sm">
            <a href="<?= base_url('/') ?>" class="text-gray-500 hover:text-gray-700">Beranda</a>
            <svg class="w-4 h-4 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/>
            </svg>
            <a href="<?= base_url('/lowongan') ?>" class="text-gray-500 hover:text-gray-700">Lowongan</a>
            <svg class="w-4 h-4 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/>
            </svg>
            <span class="text-gray-900 font-medium truncate max-w-[200px]"><?= e($job['judul']) ?></span>
        </nav>
    </div>
</section>

<!-- Job Detail Content -->
<section class="py-8 bg-gray-50">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="grid lg:grid-cols-3 gap-8">
            <!-- Main Content -->
            <div class="lg:col-span-2 space-y-6">
                <!-- Job Header Card -->
                <div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden">
                    <?php if ($jobPosterUrl): ?>
                        <div class="border-b border-gray-100 bg-slate-50 p-3 sm:p-4">
                            <img src="<?= e($jobPosterUrl) ?>" alt="Poster <?= e($job['judul']) ?>" class="w-full max-h-[420px] object-contain rounded-xl mx-auto">
                        </div>
                    <?php endif; ?>
                    <div class="p-6 lg:p-8">
                        <div class="flex items-start gap-5">
                            <!-- Company Logo -->
                            <div class="w-20 h-20 bg-gradient-to-br from-gray-100 to-gray-200 rounded-2xl flex items-center justify-center flex-shrink-0 overflow-hidden <?= $companyMarkUrl ? 'bg-white border border-gray-200 p-2' : '' ?>">
                                <?php if ($companyMarkUrl): ?>
                                    <img src="<?= e($companyMarkUrl) ?>" alt="" class="w-full h-full object-contain">
                                <?php else: ?>
                                    <svg class="w-10 h-10 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/>
                                    </svg>
                                <?php endif; ?>
                            </div>

                            <div class="flex-1 min-w-0">
                                <h1 class="text-2xl font-bold text-gray-900 mb-2"><?= e($job['judul']) ?></h1>
                                <p class="text-lg text-gray-600 mb-3">
                                    <?= e($job['nama_perusahaan'] ?? 'BKK SMK Pasundan 2 Bandung') ?>
                                </p>

                                <div class="flex flex-wrap gap-2">
                                    <?php
                                    $tipeBadge = match($job['tipe_kerja']) {
                                        'fulltime' => '<span class="px-3 py-1 bg-green-100 text-green-700 text-xs font-semibold rounded-full">Full-time</span>',
                                        'parttime' => '<span class="px-3 py-1 bg-blue-100 text-blue-700 text-xs font-semibold rounded-full">Part-time</span>',
                                        'magang' => '<span class="px-3 py-1 bg-yellow-100 text-yellow-700 text-xs font-semibold rounded-full">Magang</span>',
                                        'kontrak' => '<span class="px-3 py-1 bg-purple-100 text-purple-700 text-xs font-semibold rounded-full">Kontrak</span>',
                                        default => '<span class="px-3 py-1 bg-gray-100 text-gray-700 text-xs font-semibold rounded-full">' . e(ucfirst($job['tipe_kerja'] ?? '')) . '</span>',
                                    };
                                    echo $tipeBadge;
                                    ?>

                                    <?php if ($isOpen): ?>
                                        <span class="px-3 py-1 bg-green-100 text-green-700 text-xs font-semibold rounded-full flex items-center gap-1">
                                            <span class="w-1.5 h-1.5 bg-green-500 rounded-full"></span>
                                            Buka
                                        </span>
                                    <?php else: ?>
                                        <span class="px-3 py-1 bg-red-100 text-red-700 text-xs font-semibold rounded-full">Ditutup</span>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Quick Info Bar -->
                    <div class="px-6 lg:px-8 py-4 bg-gray-50 border-t border-gray-100 grid grid-cols-2 lg:grid-cols-4 gap-4">
                        <div class="flex items-center gap-3">
                            <div class="w-10 h-10 bg-primary/10 rounded-lg flex items-center justify-center">
                                <svg class="w-5 h-5 text-primary" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/>
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/>
                                </svg>
                            </div>
                            <div>
                                <div class="text-xs text-gray-500">Lokasi</div>
                                <div class="text-sm font-semibold text-gray-900"><?= e($job['lokasi'] ?? 'Bandung') ?></div>
                            </div>
                        </div>

                        <div class="flex items-center gap-3">
                            <div class="w-10 h-10 bg-secondary/10 rounded-lg flex items-center justify-center">
                                <svg class="w-5 h-5 text-secondary" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                </svg>
                            </div>
                            <div>
                                <div class="text-xs text-gray-500">Gaji</div>
                                <div class="text-sm font-semibold text-gray-900"><?= format_salary_range($job['gaji_min'], $job['gaji_max']) ?></div>
                            </div>
                        </div>

                        <div class="flex items-center gap-3">
                            <div class="w-10 h-10 bg-accent/10 rounded-lg flex items-center justify-center">
                                <svg class="w-5 h-5 text-accent" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                                </svg>
                            </div>
                            <div>
                                <div class="text-xs text-gray-500">Deadline</div>
                                <div class="text-sm font-semibold text-gray-900"><?= $job['deadline'] ? format_date($job['deadline']) : 'Tanpa tenggat' ?></div>
                            </div>
                        </div>

                        <div class="flex items-center gap-3">
                            <div class="w-10 h-10 bg-purple-100 rounded-lg flex items-center justify-center">
                                <svg class="w-5 h-5 text-purple-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                                </svg>
                            </div>
                            <div>
                                <div class="text-xs text-gray-500">Dilihat</div>
                                <div class="text-sm font-semibold text-gray-900"><?= number_format($job['views'] ?? 0) ?> kali</div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Job Description -->
                <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-6 lg:p-8">
                    <h2 class="text-xl font-bold text-gray-900 mb-6 flex items-center gap-3">
                        <span class="w-8 h-8 bg-primary/10 rounded-lg flex items-center justify-center">
                            <svg class="w-4 h-4 text-primary" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                            </svg>
                        </span>
                        Deskripsi Pekerjaan
                    </h2>
                    <div class="prose prose-gray max-w-none text-gray-600">
                        <?= nl2br(e($job['deskripsi'] ?? 'Deskripsi tidak tersedia.')) ?>
                    </div>
                </div>

                <!-- Requirements -->
                <?php if (!empty($job['requirements'])): ?>
                <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-6 lg:p-8">
                    <h2 class="text-xl font-bold text-gray-900 mb-6 flex items-center gap-3">
                        <span class="w-8 h-8 bg-secondary/10 rounded-lg flex items-center justify-center">
                            <svg class="w-4 h-4 text-secondary" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"/>
                            </svg>
                        </span>
                        Persyaratan
                    </h2>
                    <div class="prose prose-gray max-w-none text-gray-600">
                        <?= nl2br(e($job['requirements'])) ?>
                    </div>
                </div>
                <?php endif; ?>

                <!-- Benefits -->
                <?php if (!empty($job['benefit'])): ?>
                <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-6 lg:p-8">
                    <h2 class="text-xl font-bold text-gray-900 mb-6 flex items-center gap-3">
                        <span class="w-8 h-8 bg-accent/10 rounded-lg flex items-center justify-center">
                            <svg class="w-4 h-4 text-accent" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v13m0-13V6a2 2 0 112 2h-2zm0 0V5.5A2.5 2.5 0 109.5 8H12zm-7 4h14M5 12a2 2 0 110-4h14a2 2 0 110 4M5 12v7a2 2 0 002 2h10a2 2 0 002-2v-7"/>
                            </svg>
                        </span>
                        Benefit & Fasilitas
                    </h2>
                    <div class="prose prose-gray max-w-none text-gray-600">
                        <?= nl2br(e($job['benefit'])) ?>
                    </div>
                    <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-6">
                    <?php require __DIR__ . '/../../templates/comments_section.php'; ?>
                </div>
            </div>
                <?php endif; ?>
                <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-6">
                    <?php require __DIR__ . '/../../templates/comments_section.php'; ?>
                </div>
            </div>

            <!-- Sidebar -->
            <div class="lg:col-span-1">
                <div class="sticky top-24 space-y-6">
                    <!-- Apply Card -->
                    <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-6">
                        <?php if (!$isOpen): ?>
                            <p class="text-center text-sm font-semibold text-gray-600">Pendaftaran lowongan ini sudah ditutup.</p>
                        <?php elseif ($canApply): ?>
                            <a href="<?= base_url('/lowongan/lamar?id=' . $jobId) ?>"
                               class="block w-full py-3 px-6 bg-primary hover:bg-primary/90 text-white font-bold text-center rounded-xl transition-colors">
                                Lamar Sekarang
                            </a>
                            <p class="text-xs text-gray-500 text-center mt-3">
                                Anda harus login sebagai alumni untuk melamar
                            </p>
                        <?php elseif ($isLoggedInUser): ?>
                            <div class="text-center py-4">
                                <svg class="w-12 h-12 text-gray-300 mx-auto mb-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/>
                                </svg>
                                <p class="text-sm text-gray-600 mb-3">Hanya alumni yang dapat melamar lowongan ini</p>
                                <a href="<?= base_url('/logout') ?>" class="text-sm text-primary hover:underline">Logout dan login sebagai alumni</a>
                            </div>
                        <?php else: ?>
                            <a href="<?= base_url('/login?lowongan=' . $jobId) ?>"
                               class="block w-full py-3 px-6 bg-primary hover:bg-primary/90 text-white font-bold text-center rounded-xl transition-colors">
                                Login untuk Melamar
                            </a>
                            <p class="text-sm text-gray-500 text-center mt-3">
                                Belum punya akun?
                                <a href="<?= base_url('/register') ?>" class="text-primary hover:underline font-medium">Daftar sekarang</a>
                            </p>
                        <?php endif; ?>
                    </div>

                    <!-- Company Info Card -->
                    <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-6">
                        <h3 class="font-bold text-gray-900 mb-4">Informasi Perusahaan</h3>

                        <div class="flex items-center gap-3 mb-4 pb-4 border-b border-gray-100">
                            <div class="w-12 h-12 rounded-xl flex items-center justify-center overflow-hidden <?= $companyMarkUrl ? 'bg-white border border-gray-200 p-1.5' : 'bg-gray-100' ?>">
                                <?php if ($companyMarkUrl): ?>
                                    <img src="<?= e($companyMarkUrl) ?>" alt="" class="w-full h-full object-contain">
                                <?php else: ?>
                                    <svg class="w-6 h-6 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/>
                                    </svg>
                                <?php endif; ?>
                            </div>
                            <div>
                                <div class="font-semibold text-gray-900"><?= e($job['nama_perusahaan'] ?? 'BKK SMK Pasundan 2 Bandung') ?></div>
                                <div class="text-xs text-gray-500">Perusahaan</div>
                            </div>
                        </div>

                        <?php if (!empty($job['company_address'])): ?>
                        <div class="flex items-start gap-3 mb-3">
                            <svg class="w-5 h-5 text-gray-400 flex-shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/>
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/>
                            </svg>
                            <span class="text-sm text-gray-600"><?= e($job['company_address']) ?></span>
                        </div>
                        <?php endif; ?>

                        <?php if (!empty($job['company_website'])): ?>
                        <div class="flex items-center gap-3">
                            <svg class="w-5 h-5 text-gray-400 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 12a9 9 0 01-9 9m9-9a9 9 0 00-9-9m9 9H3m9 9a9 9 0 01-9-9m9 9c1.657 0 3-4.03 3-9s-1.343-9-3-9m0 18c-1.657 0-3-4.03-3-9s1.343-9 3-9m-9 9a9 9 0 019-9"/>
                            </svg>
                            <a href="<?= e($job['company_website']) ?>" target="_blank" class="text-sm text-primary hover:underline">Kunjungi Website</a>
                        </div>
                        <?php endif; ?>
                    </div>

                    <!-- Share Card -->
                    <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-6">
                        <h3 class="font-bold text-gray-900 mb-4">Bagikan Lowongan</h3>
                        <div class="flex gap-3">
                            <button onclick="shareToWhatsApp()" class="flex-1 flex items-center justify-center gap-2 py-2 px-3 bg-green-100 text-green-700 rounded-lg hover:bg-green-200 transition-colors">
                                <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 24 24">
                                    <path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 00-3.48-8.413z"/>
                                </svg>
                            </button>
                            <button onclick="shareToFacebook()" class="flex-1 flex items-center justify-center gap-2 py-2 px-3 bg-blue-100 text-blue-700 rounded-lg hover:bg-blue-200 transition-colors">
                                <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 24 24">
                                    <path d="M24 12.073c0-6.627-5.373-12-12-12s-12 5.373-12 12c0 5.99 4.388 10.954 10.125 11.854v-8.385H7.078v-3.47h3.047V9.43c0-3.007 1.792-4.669 4.533-4.669 1.312 0 2.686.235 2.686.235v2.953H15.83c-1.491 0-1.956.925-1.956 1.874v2.25h3.328l-.532 3.47h-2.796v8.385C19.612 23.027 24 18.062 24 12.073z"/>
                                </svg>
                            </button>
                            <button onclick="copyLink()" class="flex-1 flex items-center justify-center gap-2 py-2 px-3 bg-gray-100 text-gray-700 rounded-lg hover:bg-gray-200 transition-colors">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 16H6a2 2 0 01-2-2V6a2 2 0 012-2h8a2 2 0 012 2v2m-6 12h8a2 2 0 002-2v-8a2 2 0 00-2-2h-8a2 2 0 00-2 2v8a2 2 0 002 2z"/>
                                </svg>
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Related Jobs -->
        <?php if (!empty($relatedJobs)): ?>
        <div class="mt-12">
            <h2 class="text-xl font-bold text-gray-900 mb-6">Lowongan Serupa</h2>
            <div class="grid md:grid-cols-3 gap-6">
                <?php foreach ($relatedJobs as $related): ?>
                    <?php $relatedMarkUrl = jobCompanyMarkUrl($related['company_logo'] ?? null, $related['perusahaan_id'] ?? null); ?>
                    <a href="<?= base_url('/lowongan/detail?id=' . $related['id']) ?>" class="group bg-white rounded-2xl border border-gray-200 hover:border-primary/30 hover:shadow-lg transition-all duration-300 p-5">
                        <div class="flex items-start gap-3 mb-3">
                            <div class="w-10 h-10 rounded-lg flex items-center justify-center overflow-hidden <?= $relatedMarkUrl ? 'bg-white border border-gray-200 p-1' : 'bg-gray-100' ?>">
                                <?php if ($relatedMarkUrl): ?>
                                    <img src="<?= e($relatedMarkUrl) ?>" alt="" class="w-full h-full object-contain">
                                <?php else: ?>
                                    <svg class="w-5 h-5 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16"/>
                                    </svg>
                                <?php endif; ?>
                            </div>
                            <div class="flex-1 min-w-0">
                                <h3 class="font-semibold text-gray-900 line-clamp-1 group-hover:text-primary transition-colors">
                                    <?= e($related['judul']) ?>
                                </h3>
                                <p class="text-sm text-gray-500"><?= e($related['nama_perusahaan'] ?? 'BKK SMK Pasundan 2 Bandung') ?></p>
                            </div>
                        </div>
                        <div class="flex items-center justify-between text-sm">
                            <span class="text-secondary font-medium">
                                <?= format_salary_range($related['gaji_min'], $related['gaji_max']) ?>
                            </span>
                            <span class="text-gray-400"><?= $related['deadline'] ? format_date($related['deadline'], 'd M') : 'Tanpa tenggat' ?></span>
                        </div>
                    </a>
                <?php endforeach; ?>
            </div>
        </div>
        <?php endif; ?>
    </div>
</section>

<script>
function shareToWhatsApp() {
    const text = encodeURIComponent('<?= e($job['judul']) ?> - <?= e($job['nama_perusahaan'] ?? 'BKK SMK Pasundan 2 Bandung') ?>\n\nLihat lowongan: ' + window.location.href);
    window.open('https://wa.me/?text=' + text, '_blank');
}

function shareToFacebook() {
    const url = encodeURIComponent(window.location.href);
    window.open('https://www.facebook.com/sharer/sharer.php?u=' + url, '_blank');
}

function copyLink() {
    navigator.clipboard.writeText(window.location.href).then(() => {
        alert('Link berhasil disalin!');
    });
}
</script>

<?php require_once __DIR__ . '/../../templates/footer.php'; ?>
