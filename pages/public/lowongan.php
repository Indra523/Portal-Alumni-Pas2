<?php
/**
 * =====================================================
 * JOB LISTINGS PAGE - Lowongan
 * Portal Alumni SMK Pasundan 2 Bandung
 * Modernized & Enhanced UI
 * =====================================================
 */

require_once __DIR__ . '/../../config/database.php';
$db = db();

// Set page title
$pageTitle = 'Lowongan Kerja & Magang';

// Pagination settings
$perPage = 9;
$page = isset($_GET['page']) ? max(1, (int) $_GET['page']) : 1;
$offset = ($page - 1) * $perPage;

// Get filters
$search = isset($_GET['q']) ? trim($_GET['q']) : '';
$tipeKerja = isset($_GET['tipe']) ? trim($_GET['tipe']) : '';
$sortBy = isset($_GET['sort']) ? trim($_GET['sort']) : 'newest';

// Build query
$openRule = "(l.status = 'active' AND (l.deadline IS NULL OR l.deadline >= CURDATE()))";
$statusFilter = $_GET['status'] ?? 'open';
if (!in_array($statusFilter, ['open', 'closed', 'all'], true)) $statusFilter = 'open';
$where = "WHERE l.status IN ('active', 'closed')";
if ($statusFilter === 'open') $where .= " AND {$openRule}";
if ($statusFilter === 'closed') $where .= " AND NOT {$openRule}";
$params = [];

if ($search) {
    $where .= " AND (l.judul LIKE ? OR p.nama_perusahaan LIKE ? OR l.lokasi LIKE ? OR l.posisi LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

if ($tipeKerja && in_array($tipeKerja, ['fulltime', 'parttime', 'magang', 'kontrak'])) {
    $where .= " AND l.tipe_kerja = ?";
    $params[] = $tipeKerja;
}

// Order by
$orderClause = match($sortBy) {
    'deadline' => "ORDER BY (l.deadline IS NULL), l.deadline ASC, l.created_at DESC",
    'salary' => "ORDER BY l.gaji_max DESC, l.created_at DESC",
    default => "ORDER BY l.created_at DESC"
};

// Count total
$countSql = "SELECT COUNT(*) FROM lowongan l LEFT JOIN perusahaan p ON l.perusahaan_id = p.id $where";
$totalJobs = $db->count($countSql, $params);
$totalPages = ceil($totalJobs / $perPage);

// Get jobs
$sql = "
    SELECT l.*, {$openRule} AS is_open, p.nama_perusahaan, p.logo as company_logo, p.bidang_usaha
    FROM lowongan l
    LEFT JOIN perusahaan p ON l.perusahaan_id = p.id
    $where
    $orderClause
    LIMIT ? OFFSET ?
";
$queryParams = array_merge($params, [$perPage, $offset]);
$jobs = $db->select($sql, $queryParams);

// Global Stats for header
$totalActiveCount = $db->count("SELECT COUNT(*) FROM lowongan WHERE status = 'active' AND (deadline IS NULL OR deadline >= CURDATE())");
$partnerCompanyCount = $db->count("SELECT COUNT(DISTINCT perusahaan_id) FROM lowongan WHERE status = 'active' AND perusahaan_id IS NOT NULL");
$magangCount = $db->count("SELECT COUNT(*) FROM lowongan WHERE status = 'active' AND tipe_kerja = 'magang' AND (deadline IS NULL OR deadline >= CURDATE())");
?>
<?php require_once __DIR__ . '/../../templates/header.php'; ?>

<!-- Hero Header Section -->
<section class="relative bg-gradient-to-br from-slate-900 via-primary-950 to-slate-900 py-16 lg:py-20 overflow-hidden text-white">
    <!-- Ambient glow circles -->
    <div class="absolute -top-24 -left-24 w-96 h-96 bg-primary-500/20 rounded-full blur-3xl pointer-events-none"></div>
    <div class="absolute -bottom-24 -right-24 w-96 h-96 bg-emerald-500/15 rounded-full blur-3xl pointer-events-none"></div>

    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 relative z-10">
        <div class="max-w-3xl">
            <div class="inline-flex items-center gap-2 px-3.5 py-1.5 rounded-full bg-white/10 backdrop-blur-md border border-white/15 text-primary-200 text-xs font-semibold uppercase tracking-wider mb-4">
                <span class="w-2 h-2 rounded-full bg-emerald-400 animate-ping"></span>
                Pusat Karir & Penyaluran Kerja
            </div>
            <h1 class="text-3xl sm:text-4xl lg:text-5xl font-black text-white tracking-tight leading-tight mb-4">
                Temukan Karir Impian dari <span class="text-transparent bg-clip-text bg-gradient-to-r from-blue-300 via-emerald-300 to-teal-200">Mitra Industri</span> Kami
            </h1>
            <p class="text-base sm:text-lg text-slate-300 leading-relaxed mb-8">
                Jelajahi lowongan pekerjaan eksklusif, magang industri, dan kesempatan berkarir yang dirancang khusus untuk lulusan SMK Pasundan 2 Bandung.
            </p>

            <!-- Quick Live Badges -->
            <div class="flex flex-wrap gap-4 pt-2">
                <div class="flex min-w-0 items-center gap-3 px-4 py-2.5 rounded-2xl bg-white/10 backdrop-blur-md border border-white/10">
                    <div class="w-9 h-9 rounded-xl bg-primary-500/30 flex items-center justify-center text-primary-300 font-bold">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 13.255A23.931 23.931 0 0112 15c-3.183 0-6.22-.62-9-1.745M16 6V4a2 2 0 00-2-2h-4a2 2 0 00-2 2v2m4 6h.01M5 20h14a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/>
                        </svg>
                    </div>
                    <div>
                        <div class="text-xl font-bold text-white"><?= number_format($totalActiveCount) ?></div>
                        <div class="text-xs text-slate-400">Lowongan Aktif</div>
                    </div>
                </div>

                <div class="flex min-w-0 items-center gap-3 px-4 py-2.5 rounded-2xl bg-white/10 backdrop-blur-md border border-white/10">
                    <div class="w-9 h-9 rounded-xl bg-emerald-500/30 flex items-center justify-center text-emerald-300 font-bold">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/>
                        </svg>
                    </div>
                    <div>
                        <div class="text-xl font-bold text-white"><?= number_format($partnerCompanyCount) ?></div>
                        <div class="text-xs text-slate-400">Mitra Perusahaan</div>
                    </div>
                </div>

                <div class="flex min-w-0 items-center gap-3 px-4 py-2.5 rounded-2xl bg-white/10 backdrop-blur-md border border-white/10">
                    <div class="w-9 h-9 rounded-xl bg-amber-500/30 flex items-center justify-center text-amber-300 font-bold">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"/>
                        </svg>
                    </div>
                    <div>
                        <div class="text-xl font-bold text-white"><?= number_format($magangCount) ?></div>
                        <div class="text-xs text-slate-400">Peluang Magang</div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Filter & Search Bar -->
<section class="py-6 bg-white/80 backdrop-blur-md border-b border-slate-200 sticky top-16 z-30 shadow-xs">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <form method="GET" action="" class="flex flex-col lg:flex-row gap-3 items-stretch lg:items-center">
            <!-- Search Keyword -->
            <div class="flex-1 relative">
                <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-slate-400">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                    </svg>
                </div>
                <input type="text" name="q" aria-label="Cari lowongan" value="<?= e($search) ?>" placeholder="Cari posisi, keahlian, nama PT, atau kota..."
                       class="w-full pl-11 pr-4 py-2.5 text-sm bg-slate-50 hover:bg-white border border-slate-200 rounded-xl focus:ring-2 focus:ring-primary-500/20 focus:border-primary-600 focus:bg-white transition-all">
            </div>

            <!-- Job Type Select -->
            <div class="w-full lg:w-48">
                <select aria-label="Tipe kerja" name="tipe" class="w-full px-3.5 py-2.5 text-sm bg-slate-50 hover:bg-white border border-slate-200 rounded-xl focus:ring-2 focus:ring-primary-500/20 focus:border-primary-600 focus:bg-white transition-all text-slate-700">
                    <option value="">Semua Tipe Kerja</option>
                    <option value="fulltime" <?= $tipeKerja === 'fulltime' ? 'selected' : '' ?>>Full-time</option>
                    <option value="parttime" <?= $tipeKerja === 'parttime' ? 'selected' : '' ?>>Part-time</option>
                    <option value="magang" <?= $tipeKerja === 'magang' ? 'selected' : '' ?>>Magang (Internship)</option>
                    <option value="kontrak" <?= $tipeKerja === 'kontrak' ? 'selected' : '' ?>>Kontrak</option>
                </select>
            </div>

            <div class="w-full lg:w-40">
                <select aria-label="Status lowongan" name="status" class="w-full px-3.5 py-2.5 text-sm bg-slate-50 border border-slate-200 rounded-xl text-slate-700">
                    <option value="open" <?= $statusFilter === 'open' ? 'selected' : '' ?>>Terbuka</option>
                    <option value="closed" <?= $statusFilter === 'closed' ? 'selected' : '' ?>>Ditutup</option>
                    <option value="all" <?= $statusFilter === 'all' ? 'selected' : '' ?>>Semua status</option>
                </select>
            </div>

            <!-- Sort By Select -->
            <div class="w-full lg:w-48">
                <select aria-label="Urutan lowongan" name="sort" class="w-full px-3.5 py-2.5 text-sm bg-slate-50 hover:bg-white border border-slate-200 rounded-xl focus:ring-2 focus:ring-primary-500/20 focus:border-primary-600 focus:bg-white transition-all text-slate-700">
                    <option value="newest" <?= $sortBy === 'newest' ? 'selected' : '' ?>>Paling Terbaru</option>
                    <option value="deadline" <?= $sortBy === 'deadline' ? 'selected' : '' ?>>Deadline Terdekat</option>
                    <option value="salary" <?= $sortBy === 'salary' ? 'selected' : '' ?>>Gaji Tertinggi</option>
                </select>
            </div>

            <!-- Action Buttons -->
            <div class="flex items-center gap-2">
                <button type="submit" class="flex-1 lg:flex-none px-5 py-2.5 bg-primary-600 hover:bg-primary-700 text-white font-semibold text-sm rounded-xl transition-all shadow-sm hover:shadow flex items-center justify-center gap-2">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 4a1 1 0 011-1h16a1 1 0 011 1v2.586a1 1 0 01-.293.707l-6.414 6.414a1 1 0 00-.293.707V17l-4 4v-6.586a1 1 0 00-.293-.707L3.293 7.293A1 1 0 013 6.586V4z"/>
                    </svg>
                    Filter
                </button>

                <?php if ($search || $tipeKerja || $sortBy !== 'newest' || $statusFilter !== 'open'): ?>
                    <a href="<?= base_url('/lowongan') ?>" title="Reset Filter" class="px-3.5 py-2.5 border border-slate-200 bg-white text-slate-600 hover:text-red-600 hover:border-red-200 hover:bg-red-50 text-sm font-semibold rounded-xl transition-all flex items-center justify-center">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                        </svg>
                    </a>
                <?php endif; ?>
            </div>
        </form>
    </div>
</section>

<!-- Job Listings Grid Section -->
<section class="py-12 bg-slate-50 min-h-screen">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        
        <!-- Results Bar -->
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-8">
            <div>
                <h2 class="text-xl font-bold text-slate-900">Daftar Lowongan Kerja</h2>
                <p class="text-sm text-slate-500 mt-0.5">
                    Menampilkan <span class="font-semibold text-slate-800"><?= count($jobs) ?></span> dari total <span class="font-semibold text-slate-800"><?= number_format($totalJobs) ?></span> peluang aktif
                </p>
            </div>

            <!-- Active Filter tags if any -->
            <?php if ($search || $tipeKerja): ?>
                <div class="flex flex-wrap items-center gap-2">
                    <span class="text-xs text-slate-400">Filter aktif:</span>
                    <?php if ($search): ?>
                        <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-medium bg-primary-50 text-primary-700 border border-primary-100">
                            "<?= e($search) ?>"
                        </span>
                    <?php endif; ?>
                    <?php if ($tipeKerja): ?>
                        <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-medium bg-slate-100 text-slate-700 border border-slate-200 uppercase">
                            <?= e($tipeKerja) ?>
                        </span>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        </div>

        <?php if (empty($jobs)): ?>
            <!-- Empty State -->
            <div class="text-center py-20 bg-white rounded-3xl border border-slate-200/80 shadow-xs max-w-xl mx-auto px-6">
                <div class="w-20 h-20 rounded-3xl bg-slate-100 text-slate-400 flex items-center justify-center mx-auto mb-5">
                    <svg class="w-10 h-10" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M21 13.255A23.931 23.931 0 0112 15c-3.183 0-6.22-.62-9-1.745M16 6V4a2 2 0 00-2-2h-4a2 2 0 00-2 2v2m4 6h.01M5 20h14a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/>
                    </svg>
                </div>
                <h3 class="text-xl font-bold text-slate-900 mb-2">Belum Ada Lowongan yang Sesuai</h3>
                <p class="text-slate-500 text-sm mb-6 leading-relaxed">
                    Tidak ditemukan lowongan dengan filter yang Anda gunakan. Coba gunakan kata kunci lain atau reset filter untuk melihat semua lowongan aktif.
                </p>
                <a href="<?= base_url('/lowongan') ?>" class="inline-flex items-center gap-2 px-6 py-3 bg-primary-600 hover:bg-primary-700 text-white font-semibold text-sm rounded-xl transition-all shadow-sm hover:shadow">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/>
                    </svg>
                    Reset Semua Filter
                </a>
            </div>
        <?php else: ?>
            <!-- Cards Grid -->
            <div class="grid md:grid-cols-2 lg:grid-cols-3 gap-6">
                <?php foreach ($jobs as $job): ?>
                    <?php
                    $tipeBadge = match($job['tipe_kerja']) {
                        'fulltime' => '<span class="inline-flex items-center px-2.5 py-1 bg-emerald-50 text-emerald-700 border border-emerald-200 text-xs font-semibold rounded-lg">Full-time</span>',
                        'parttime' => '<span class="inline-flex items-center px-2.5 py-1 bg-blue-50 text-blue-700 border border-blue-200 text-xs font-semibold rounded-lg">Part-time</span>',
                        'magang' => '<span class="inline-flex items-center px-2.5 py-1 bg-amber-50 text-amber-700 border border-amber-200 text-xs font-semibold rounded-lg">Magang</span>',
                        'kontrak' => '<span class="inline-flex items-center px-2.5 py-1 bg-purple-50 text-purple-700 border border-purple-200 text-xs font-semibold rounded-lg">Kontrak</span>',
                        default => '<span class="inline-flex items-center px-2.5 py-1 bg-slate-100 text-slate-700 border border-slate-200 text-xs font-semibold rounded-lg">' . e(ucfirst($job['tipe_kerja'] ?? '')) . '</span>',
                    };

                    $isUrgent = false;
                    $daysLeft = null;
                    if ($job['is_open'] && !empty($job['deadline'])) {
                        $daysLeft = ceil((strtotime($job['deadline']) - time()) / 86400);
                        if ($daysLeft >= 0 && $daysLeft <= 3) {
                            $isUrgent = true;
                        }
                    }
                    ?>
                    <div class="group bg-white rounded-3xl border border-slate-200/90 hover:border-primary-300 hover:shadow-xl hover:-translate-y-1.5 transition-all duration-300 flex flex-col overflow-hidden">
                        <div class="p-6 flex-1 flex flex-col">
                            <!-- Top Row: Logo, Badges & Urgent -->
                            <div class="flex items-start justify-between gap-4 mb-4">
                                <!-- Company Logo / Initials -->
                                <div class="w-14 h-14 rounded-2xl bg-slate-100 border border-slate-200/80 flex items-center justify-center flex-shrink-0 overflow-hidden group-hover:border-primary-200 transition-colors shadow-2xs">
                                    <?php if (!empty($job['company_logo'])): ?>
                                        <img src="<?= base_url('/uploads/companies/' . e($job['company_logo'])) ?>" alt="<?= e($job['nama_perusahaan'] ?? '') ?>" class="w-10 h-10 object-contain">
                                    <?php else: ?>
                                        <div class="w-full h-full bg-gradient-to-br from-primary-500 to-primary-700 flex items-center justify-center text-white font-bold text-lg uppercase">
                                            <?= mb_substr($job['nama_perusahaan'] ?? 'P', 0, 1) ?>
                                        </div>
                                    <?php endif; ?>
                                </div>

                                <div class="flex flex-col items-end gap-1.5">
                                    <?= $tipeBadge ?>
                                    <?php if (!$job['is_open']): ?>
                                        <span class="px-2 py-1 rounded-lg bg-slate-100 text-slate-700 text-xs font-semibold">Ditutup</span>
                                    <?php elseif ($isUrgent): ?>
                                        <span class="inline-flex items-center gap-1 px-2.5 py-0.5 bg-rose-50 text-rose-700 border border-rose-200 text-xs font-semibold rounded-full animate-pulse">
                                            <svg class="w-3 h-3" fill="currentColor" viewBox="0 0 20 20">
                                                <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm1-12a1 1 0 10-2 0v4a1 1 0 00.293.707l2.828 2.829a1 1 0 101.415-1.415L11 9.586V6z" clip-rule="evenodd"/>
                                            </svg>
                                            Segera Ditutup
                                        </span>
                                    <?php endif; ?>
                                </div>
                            </div>

                            <!-- Title and Company -->
                            <div class="mb-4">
                                <h3 class="font-bold text-lg text-slate-900 group-hover:text-primary-600 transition-colors line-clamp-2 mb-1">
                                    <a href="<?= base_url('/lowongan/detail?id=' . $job['id']) ?>">
                                        <?= e($job['judul']) ?>
                                    </a>
                                </h3>
                                <div class="flex items-center gap-2 text-sm text-slate-600 font-medium">
                                    <span><?= e($job['nama_perusahaan'] ?? 'Mitra Industri SMK') ?></span>
                                    <?php if (!empty($job['bidang_usaha'])): ?>
                                        <span class="w-1.5 h-1.5 rounded-full bg-slate-300"></span>
                                        <span class="text-xs text-slate-400"><?= e($job['bidang_usaha']) ?></span>
                                    <?php endif; ?>
                                </div>
                            </div>

                            <!-- Meta details (Location, Deadline) -->
                            <div class="space-y-2 mb-5 text-xs text-slate-500">
                                <div class="flex items-center gap-2">
                                    <svg class="w-4 h-4 text-slate-400 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/>
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/>
                                    </svg>
                                    <span class="truncate"><?= e($job['lokasi'] ?? 'Bandung, Jawa Barat') ?></span>
                                </div>
                                <div class="flex items-center gap-2">
                                    <svg class="w-4 h-4 text-slate-400 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                                    </svg>
                                    <span>
                                        <?php if (!$job['is_open']): ?>
                                            Pendaftaran ditutup
                                        <?php elseif ($daysLeft === null): ?>
                                            Batas lamaran: Terbuka
                                        <?php elseif ($daysLeft <= 0): ?>
                                            <span class="text-rose-600 font-semibold">Hari terakhir hari ini</span>
                                        <?php elseif ($daysLeft == 1): ?>
                                            <span class="text-amber-600 font-semibold">Deadline besok!</span>
                                        <?php else: ?>
                                            Batas lamaran: <span class="font-semibold text-slate-700"><?= $daysLeft ?> hari lagi</span> (<?= format_date($job['deadline']) ?>)
                                        <?php endif; ?>
                                    </span>
                                </div>
                            </div>

                            <!-- Salary Pill -->
                            <div class="mt-auto pt-3 border-t border-slate-100 flex items-center justify-between">
                                <div>
                                    <span class="text-[11px] text-slate-400 uppercase font-semibold tracking-wider block">Estimasi Gaji</span>
                                    <span class="text-sm font-bold text-emerald-700">
                                        <?= format_salary_range($job['gaji_min'], $job['gaji_max']) ?>
                                    </span>
                                </div>
                                <span class="text-xs text-slate-400">
                                    <?= time_ago($job['created_at']) ?>
                                </span>
                            </div>
                        </div>

                        <!-- Card Action Footer -->
                        <div class="px-6 py-3.5 bg-slate-50 border-t border-slate-100 flex items-center justify-between group-hover:bg-primary-50/50 transition-colors">
                            <span class="text-xs font-semibold text-slate-600 group-hover:text-primary-700 transition-colors">
                                Lihat Rincian & Kualifikasi
                            </span>
                            <a href="<?= base_url('/lowongan/detail?id=' . $job['id']) ?>" aria-label="Lihat detail <?= e($job['judul']) ?>"
                               class="inline-flex items-center justify-center w-8 h-8 rounded-xl bg-white border border-slate-200 text-slate-700 group-hover:bg-primary-600 group-hover:border-primary-600 group-hover:text-white transition-all shadow-2xs">
                                <svg class="w-4 h-4 transform group-hover:translate-x-0.5 transition-transform" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/>
                                </svg>
                            </a>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>

            <!-- Modern Pagination -->
            <?php if ($totalPages > 1): ?>
                <div class="mt-12 flex justify-center">
                    <nav class="inline-flex items-center gap-1.5 p-1.5 rounded-2xl bg-white border border-slate-200 shadow-xs">
                        <?php
                        $queryParams = $_GET;
                        unset($queryParams['page']);

                        // Previous button
                        if ($page > 1):
                        ?>
                            <a href="?<?= http_build_query(array_merge($queryParams, ['page' => $page - 1])) ?>"
                               class="w-10 h-10 rounded-xl flex items-center justify-center text-slate-500 hover:bg-slate-100 hover:text-slate-800 transition-colors">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/>
                                </svg>
                            </a>
                        <?php endif; ?>

                        <?php
                        $start = max(1, $page - 2);
                        $end = min($totalPages, $page + 2);

                        if ($start > 1):
                        ?>
                            <a href="?<?= http_build_query(array_merge($queryParams, ['page' => 1])) ?>"
                               class="w-10 h-10 rounded-xl flex items-center justify-center text-sm font-semibold text-slate-600 hover:bg-slate-100 transition-colors">
                                1
                            </a>
                            <?php if ($start > 2): ?>
                                <span class="w-8 text-center text-slate-400">...</span>
                            <?php endif; ?>
                        <?php endif; ?>

                        <?php for ($i = $start; $i <= $end; $i++): ?>
                            <a href="?<?= http_build_query(array_merge($queryParams, ['page' => $i])) ?>"
                               class="w-10 h-10 rounded-xl flex items-center justify-center text-sm font-bold transition-all <?= $i === $page ? 'bg-primary-600 text-white shadow-xs' : 'text-slate-600 hover:bg-slate-100' ?>">
                                <?= $i ?>
                            </a>
                        <?php endfor; ?>

                        <?php if ($end < $totalPages): ?>
                            <?php if ($end < $totalPages - 1): ?>
                                <span class="w-8 text-center text-slate-400">...</span>
                            <?php endif; ?>
                            <a href="?<?= http_build_query(array_merge($queryParams, ['page' => $totalPages])) ?>"
                               class="w-10 h-10 rounded-xl flex items-center justify-center text-sm font-semibold text-slate-600 hover:bg-slate-100 transition-colors">
                                <?= $totalPages ?>
                            </a>
                        <?php endif; ?>

                        <?php if ($page < $totalPages): ?>
                            <a href="?<?= http_build_query(array_merge($queryParams, ['page' => $page + 1])) ?>"
                               class="w-10 h-10 rounded-xl flex items-center justify-center text-slate-500 hover:bg-slate-100 hover:text-slate-800 transition-colors">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/>
                                </svg>
                            </a>
                        <?php endif; ?>
                    </nav>
                </div>
            <?php endif; ?>
        <?php endif; ?>

        <!-- Partnership CTA Card -->
        <div class="mt-16 bg-gradient-to-br from-primary-900 to-slate-900 rounded-3xl p-8 sm:p-10 text-white relative overflow-hidden shadow-lg border border-primary-800/50">
            <div class="absolute right-0 top-0 translate-x-12 -translate-y-12 w-64 h-64 bg-primary-500/10 rounded-full blur-3xl pointer-events-none"></div>
            <div class="relative z-10 flex flex-col md:flex-row items-center justify-between gap-6">
                <div class="max-w-xl">
                    <div class="inline-flex items-center gap-1.5 px-3 py-1 rounded-lg bg-white/10 text-primary-200 text-xs font-semibold mb-3">
                        <svg class="w-4 h-4 text-emerald-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                        </svg>
                        Untuk Perusahaan & Mitra Dunia Usaha
                    </div>
                    <h3 class="text-2xl font-bold text-white mb-2">Ingin Membuka Lowongan untuk Alumni Kami?</h3>
                    <p class="text-slate-300 text-sm leading-relaxed">
                        Daftarkan perusahaan Anda dan pasang lowongan kerja untuk menjangkau ribuan lulusan terampil SMK Pasundan 2 Bandung secara gratis dan terverifikasi.
                    </p>
                </div>
                <div class="flex-shrink-0">
                    <a href="<?= base_url('/register?role=perusahaan') ?>" class="inline-flex items-center gap-2 px-6 py-3.5 bg-emerald-600 hover:bg-emerald-500 text-white font-bold text-sm rounded-xl transition-all shadow-md hover:shadow-emerald-500/20">
                        <span>Pasang Lowongan Gratis</span>
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3"/>
                        </svg>
                    </a>
                </div>
            </div>
        </div>

    </div>
</section>

<?php require_once __DIR__ . '/../../templates/footer.php'; ?>
