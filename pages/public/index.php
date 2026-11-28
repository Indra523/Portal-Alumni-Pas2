<?php
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../config/session.php';
require_once __DIR__ . '/../../config/csrf.php';
require_once __DIR__ . '/../../lib/functions.php';
require_once __DIR__ . '/../../lib/auth.php';
require_once __DIR__ . '/../../lib/news.php';
require_once __DIR__ . '/../../lib/spotlights.php';

$db = db();
$pageTitle = 'Beranda';
$totalAlumni = $db->count("
    SELECT COUNT(*) FROM alumni a
    JOIN users u ON u.id = a.user_id
    WHERE u.status = 'active' AND u.role = 'alumni'
");
$lowonganAktif = $db->count("SELECT COUNT(*) FROM lowongan WHERE status = 'active' AND (deadline IS NULL OR deadline >= CURDATE())");
$tracerResponses = $db->count("SELECT COUNT(*) FROM tracer_study_responses");
$recentJobs = $db->select("
    SELECT l.*, p.nama_perusahaan
    FROM lowongan l
    LEFT JOIN perusahaan p ON l.perusahaan_id = p.id
    WHERE l.status = 'active' AND (l.deadline IS NULL OR l.deadline >= CURDATE())
    ORDER BY l.created_at DESC, l.id DESC
    LIMIT 4
");

$featuredSpotlights = spotlightPublishedList(3, featuredOnly: true);
$hasCategories = newsHasCategory();
$latestAgenda = $hasCategories ? $db->selectOne("
    SELECT judul, slug, excerpt, konten FROM berita
    WHERE status = 'published' AND kategori = 'acara'
    ORDER BY created_at DESC, id DESC
    LIMIT 1
") : null;
$otherNewsFilter = $hasCategories ? "AND (kategori IS NULL OR kategori <> 'acara')" : '';
$recentNews = $db->select("
    SELECT judul, slug, konten, gambar, created_at
    FROM berita
    WHERE status = 'published' $otherNewsFilter
    ORDER BY created_at DESC, id DESC
    LIMIT 3
");

$careerStatuses = [
    'bekerja' => ['label' => 'Bekerja', 'color' => '#047857', 'count' => 0],
    'kuliah' => ['label' => 'Melanjutkan studi', 'color' => '#2563eb', 'count' => 0],
    'wirausaha' => ['label' => 'Berwirausaha', 'color' => '#b45309', 'count' => 0],
    'mencari_kerja' => ['label' => 'Mencari kerja', 'color' => '#475569', 'count' => 0],
    'lainnya' => ['label' => 'Lainnya', 'color' => '#7e22ce', 'count' => 0],
];
$profileStatuses = $db->select("
    SELECT a.status_utama, COUNT(*) AS total
    FROM alumni a
    JOIN users u ON u.id = a.user_id
    WHERE u.status = 'active' AND u.role = 'alumni' AND a.status_utama IS NOT NULL
    GROUP BY a.status_utama
");
foreach ($profileStatuses as $row) {
    if (isset($careerStatuses[$row['status_utama']])) {
        $careerStatuses[$row['status_utama']]['count'] = (int) $row['total'];
    }
}
$profileStatusCount = array_sum(array_column($careerStatuses, 'count'));
$portalSummary = [
    'Akun alumni aktif' => $totalAlumni,
    'Lowongan aktif' => $lowonganAktif,
    'Respons tracer study' => $tracerResponses,
];
require_once __DIR__ . '/../../templates/header.php';
?>

<section class="hero-mesh text-white py-14 sm:py-20 lg:py-24" aria-labelledby="portal-title">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 grid gap-9 lg:gap-16 lg:grid-cols-[minmax(0,3fr)_minmax(0,2fr)] lg:items-center">
        <div>
            <p class="text-sm font-semibold text-sky-200">SMK Pasundan 2 Bandung</p>
            <h1 id="portal-title" class="mt-3 text-4xl sm:text-5xl xl:text-6xl font-extrabold tracking-tight leading-tight">
                Tetap terhubung <span class="block text-sky-200">setelah lulus</span>
            </h1>
            <p class="mt-5 text-base sm:text-lg text-slate-200 leading-relaxed max-w-xl">
                Temukan rekan alumni, ikuti kabar sekolah, dan akses layanan yang membantu perjalananmu setelah lulus.
            </p>
            <div class="mt-7 flex flex-wrap gap-3">
                <?php if (isLoggedIn()): ?>
                    <?php $dashboardPath = match (getUserRole()) {
                        'admin' => '/admin/dashboard',
                        'perusahaan' => '/perusahaan/dashboard',
                        default => '/alumni/dashboard',
                    }; ?>
                    <a href="<?= e(base_url($dashboardPath)) ?>" class="inline-flex items-center px-5 py-3 rounded-xl bg-white text-slate-900 font-bold hover:bg-sky-100 focus-visible:ring-2 focus-visible:ring-sky-300">Buka Dashboard</a>
                <?php else: ?>
                    <a href="<?= e(base_url('/register')) ?>" class="inline-flex items-center px-5 py-3 rounded-xl bg-white text-slate-900 font-bold hover:bg-sky-100 focus-visible:ring-2 focus-visible:ring-sky-300">Daftar sebagai alumni</a>
                    <a href="<?= e(base_url('/login')) ?>" class="inline-flex items-center px-5 py-3 rounded-xl border border-white/40 text-white font-bold hover:bg-white/10 focus-visible:ring-2 focus-visible:ring-sky-300">Masuk</a>
                <?php endif; ?>
            </div>
        </div>
        <dl class="min-w-0 grid grid-cols-3 lg:grid-cols-1 divide-x lg:divide-x-0 lg:divide-y divide-white/15 rounded-2xl border border-white/15 bg-slate-950/30">
            <?php foreach ($portalSummary as $label => $total): ?>
                <div class="min-w-0 flex flex-col lg:flex-row lg:items-center lg:gap-5 p-3 sm:p-5">
                    <dt class="order-2 mt-1 lg:mt-0 text-xs sm:text-sm text-slate-200"><?= e($label) ?></dt>
                    <dd class="text-xl sm:text-2xl text-white font-extrabold tabular-nums break-words"><?= number_format($total, 0, ',', '.') ?></dd>
                </div>
            <?php endforeach; ?>
        </dl>
    </div>
</section>

<?php if ($featuredSpotlights): ?>
<section class="border-b border-slate-200 bg-white py-12 sm:py-16" aria-labelledby="kiprah-beranda">
    <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
        <div class="mb-6 flex flex-wrap items-end justify-between gap-3">
            <div>
                <h2 id="kiprah-beranda" class="text-2xl font-extrabold tracking-tight text-slate-900 sm:text-3xl">Kiprah Alumni</h2>
                <p class="mt-2 text-sm leading-relaxed text-slate-600">Cerita tentang prestasi, karya, dan perjalanan alumni setelah lulus.</p>
            </div>
            <a href="<?= e(base_url('/kiprah-alumni')) ?>" class="font-bold text-primary-700 underline underline-offset-4">Lihat semua kiprah</a>
        </div>
        <ul class="grid items-stretch gap-5 sm:grid-cols-2 lg:grid-cols-3">
            <?php foreach ($featuredSpotlights as $spotlight): ?>
                <?php require __DIR__ . '/../../templates/spotlight_card.php'; ?>
            <?php endforeach; ?>
        </ul>
    </div>
</section>
<?php endif; ?>

<?php if ($latestAgenda): ?>
<section class="border-b border-slate-200 bg-slate-50 py-10 sm:py-12" aria-labelledby="agenda-beranda">
    <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
        <div class="mb-5 flex flex-wrap items-baseline justify-between gap-3">
            <h2 id="agenda-beranda" class="text-2xl font-extrabold tracking-tight text-slate-900 sm:text-3xl">Agenda &amp; Kegiatan</h2>
            <a href="<?= e(base_url('/berita?kategori=acara')) ?>" class="text-sm font-bold text-primary-700 underline underline-offset-4">Lihat semua agenda</a>
        </div>
        <article class="rounded-2xl border border-slate-200 bg-white p-5 sm:p-6">
            <h3 class="text-xl font-extrabold text-slate-900">
                <a href="<?= e(base_url('/berita/detail?slug=' . rawurlencode($latestAgenda['slug']))) ?>" class="hover:text-primary-700 hover:underline">
                    <?= e($latestAgenda['judul']) ?>
                </a>
            </h3>
            <p class="mt-2 max-w-3xl text-sm leading-relaxed text-slate-700">
                <?= e(truncate(trim(strip_tags($latestAgenda['excerpt'] ?: $latestAgenda['konten'])), 180)) ?>
            </p>
        </article>
    </div>
</section>
<?php endif; ?>

<!-- Lowongan Kerja BKK Terbaru Section -->
<section class="py-16 bg-white">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4 mb-10">
            <div>
                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-extrabold bg-emerald-50 text-emerald-700 border border-emerald-200 mb-2">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 13.255A23.931 23.931 0 0112 15c-3.183 0-6.22-.62-9-1.745M16 6V4a2 2 0 00-2-2h-4a2 2 0 00-2 2v2m4 6h.01M5 20h14a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/></svg>
                    Bursa Kerja Khusus (BKK)
                </span>
                <h2 class="text-2xl sm:text-3xl font-extrabold text-slate-900 tracking-tight">Lowongan Terbaru</h2>
                <p class="text-xs sm:text-sm text-slate-500 mt-1">Peluang kerja dan magang dari Bursa Kerja Khusus SMK Pasundan 2.</p>
            </div>
            <a href="<?= base_url('/lowongan') ?>" class="inline-flex items-center gap-2 px-5 py-2.5 rounded-full bg-slate-100 hover:bg-slate-200 text-slate-800 font-extrabold text-xs transition-colors shadow-sm">
                <span>Lihat Semua Lowongan</span>
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3"/></svg>
            </a>
        </div>

        <?php if (empty($recentJobs)): ?>
            <div class="text-center py-16 bg-slate-50 rounded-3xl border border-dashed border-slate-200">
                <div class="w-16 h-16 rounded-2xl bg-slate-100 text-slate-400 flex items-center justify-center mx-auto mb-4">
                    <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M21 13.255A23.931 23.931 0 0112 15c-3.183 0-6.22-.62-9-1.745M16 6V4a2 2 0 00-2-2h-4a2 2 0 00-2 2v2m4 6h.01M5 20h14a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/></svg>
                </div>
                <h3 class="text-sm font-bold text-slate-800">Belum Ada Lowongan Aktif</h3>
                <p class="text-xs text-slate-500 mt-1 max-w-sm mx-auto">Pantau secara berkala atau hubungi tim BKK untuk info kemitraan kerja baru.</p>
            </div>
        <?php else: ?>
            <div class="grid md:grid-cols-2 lg:grid-cols-4 gap-6">
                <?php foreach ($recentJobs as $job): ?>
                    <?php
                    $tipeBadge = match($job['tipe_kerja'] ?? '') {
                        'fulltime' => '<span class="px-2.5 py-0.5 bg-emerald-50 text-emerald-700 border border-emerald-200 text-[10px] font-extrabold rounded-full">Full Time</span>',
                        'parttime' => '<span class="px-2.5 py-0.5 bg-sky-50 text-sky-700 border border-sky-200 text-[10px] font-extrabold rounded-full">Part Time</span>',
                        'magang' => '<span class="px-2.5 py-0.5 bg-amber-50 text-amber-700 border border-amber-200 text-[10px] font-extrabold rounded-full">Magang / PKL</span>',
                        default => '<span class="px-2.5 py-0.5 bg-slate-100 text-slate-700 border border-slate-200 text-[10px] font-extrabold rounded-full">Kontrak</span>',
                    };
                    $daysLeft = !empty($job['deadline']) ? ceil((strtotime($job['deadline']) - time()) / 86400) : null;
                    ?>
                    <div class="group bg-white rounded-3xl border border-slate-200/80 hover:border-primary-400 hover:shadow-xl transition-all duration-300 flex flex-col justify-between overflow-hidden p-6 hover:-translate-y-1">
                        <div>
                            <!-- Header Card: Company Avatar & Job Type -->
                            <div class="flex items-start justify-between gap-3 mb-4">
                                <div class="w-12 h-12 rounded-2xl bg-gradient-to-tr from-slate-100 to-slate-200 text-primary-700 font-extrabold flex items-center justify-center text-sm border border-slate-200/60 shadow-sm group-hover:scale-105 transition-transform">
                                    <?= e(substr($job['nama_perusahaan'] ?? 'P', 0, 2)) ?>
                                </div>
                                <?= $tipeBadge ?>
                            </div>

                            <!-- Job Title -->
                            <h3 class="font-extrabold text-slate-900 text-base group-hover:text-primary-600 transition-colors line-clamp-2 leading-snug">
                                <a href="<?= base_url('/lowongan/detail?id=' . $job['id']) ?>">
                                    <?= e($job['judul']) ?>
                                </a>
                            </h3>

                            <!-- Company Name -->
                            <p class="text-xs font-bold text-slate-500 mt-1 flex items-center gap-1.5">
                                <svg class="w-3.5 h-3.5 text-slate-400 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/></svg>
                                <span><?= e($job['nama_perusahaan'] ?? 'Mitra BKK Pasundan 2') ?></span>
                            </p>

                            <!-- Location & Deadline -->
                            <div class="mt-4 space-y-2 text-xs text-slate-500">
                                <div class="flex items-center gap-2">
                                    <svg class="w-3.5 h-3.5 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                                    <span><?= e($job['lokasi'] ?? 'Bandung & Sekitarnya') ?></span>
                                </div>
                                <div class="flex items-center gap-2">
                                    <svg class="w-3.5 h-3.5 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                                    <?php if ($daysLeft !== null && $daysLeft >= 0): ?>
                                        <span class="<?= $daysLeft <= 3 ? 'text-rose-600 font-extrabold' : 'text-slate-500' ?>">
                                            Batas: <?= format_date($job['deadline'], 'd M Y') ?> (<?= $daysLeft ?> hari lagi)
                                        </span>
                                    <?php else: ?>
                                        <span>Batas Waktu: Fleksibel</span>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>

                        <!-- Footer Card: Salary & Quick Apply -->
                        <div class="mt-6 pt-4 border-t border-slate-100 flex items-center justify-between">
                            <span class="text-xs font-black text-emerald-700">
                                <?= format_salary_range($job['gaji_min'] ?? null, $job['gaji_max'] ?? null) ?>
                            </span>
                            <a href="<?= base_url('/lowongan/detail?id=' . $job['id']) ?>" 
                               class="inline-flex items-center gap-1 text-xs font-bold text-primary-600 group-hover:text-primary-700 transition-colors">
                                <span>Detail</span>
                                <svg class="w-3.5 h-3.5 group-hover:translate-x-0.5 transition-transform" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M9 5l7 7-7 7"/></svg>
                            </a>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</section>

<section class="py-12 sm:py-16 bg-slate-50 border-y border-slate-200" aria-labelledby="status-karier">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <h2 id="status-karier" class="text-2xl sm:text-3xl font-extrabold text-slate-900 tracking-tight">Status Karier pada Profil Alumni</h2>
        <?php if ($profileStatusCount > 0): ?>
            <p class="mt-2 text-sm text-slate-600">
                Berdasarkan <?= number_format($profileStatusCount, 0, ',', '.') ?> profil dari akun alumni aktif yang mencantumkan status karier.
            </p>
            <div class="mt-6 grid gap-4 lg:grid-cols-2">
                <ul class="rounded-2xl bg-white border border-slate-200 p-5 sm:p-6 space-y-5">
                    <?php foreach ($careerStatuses as $status): ?>
                        <?php $percentage = round(100 * $status['count'] / $profileStatusCount); ?>
                        <li>
                            <div class="flex flex-wrap justify-between gap-x-4 gap-y-1 text-sm">
                                <span class="font-semibold text-slate-700"><?= e($status['label']) ?></span>
                                <span class="font-extrabold text-slate-900"><?= number_format($status['count'], 0, ',', '.') ?> alumni (<?= $percentage ?>%)</span>
                            </div>
                            <div class="mt-2 h-2 rounded-full bg-slate-100 overflow-hidden" aria-hidden="true">
                                <div class="h-full rounded-full" style="width: <?= $percentage ?>%; background-color: <?= e($status['color']) ?>"></div>
                            </div>
                        </li>
                    <?php endforeach; ?>
                </ul>
                <div class="hidden lg:flex items-center justify-center rounded-2xl bg-white border border-slate-200 p-5" aria-hidden="true">
                    <div class="relative w-52 h-52">
                        <canvas id="careerDistributionChart"></canvas>
                    </div>
                </div>
            </div>
        <?php else: ?>
            <p class="mt-4 text-sm text-slate-600">Belum ada profil alumni aktif yang mencantumkan status karier.</p>
        <?php endif; ?>
    </div>
</section>

<!-- Program Keahlian / 6 Jurusan SMK Pasundan 2 Bandung -->
<section class="py-16 bg-slate-50 border-t border-slate-200/80">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="text-center max-w-2xl mx-auto mb-12">
            <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-extrabold bg-primary-50 text-primary-700 border border-primary-200 mb-2">
                Konsentrasi Keahlian
            </span>
            <h2 class="text-2xl sm:text-3xl font-extrabold text-slate-900 tracking-tight">6 Jurusan Unggulan</h2>
            <p class="text-xs sm:text-sm text-slate-500 mt-1">Mencetak tenaga ahli terampil, adaptif teknologi, dan siap bersaing di pasar kerja modern.</p>
        </div>

        <div class="grid sm:grid-cols-2 lg:grid-cols-3 gap-6">
            <!-- 1. TKJ -->
            <div class="bg-white rounded-3xl p-6 border border-slate-200/80 hover:shadow-xl hover:border-sky-300 transition-all group">
                <div class="w-12 h-12 rounded-2xl bg-sky-50 text-sky-600 flex items-center justify-center font-bold text-lg mb-4 border border-sky-100 group-hover:scale-110 transition-transform">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9.75 17L9 20l-1 1h8l-1-1-.75-3M3 13h18M5 17h14a2 2 0 002-2V5a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/></svg>
                </div>
                <span class="badge-tkj text-[10px] font-extrabold px-2.5 py-0.5 rounded-full">TKJ</span>
                <h3 class="text-base font-extrabold text-slate-900 mt-2">Teknik Komputer & Jaringan</h3>
                <p class="text-xs text-slate-500 mt-1 leading-relaxed">Administrator jaringan, cloud computing, keamanan siber, dan teknisi infrastruktur TI.</p>
                <a href="<?= base_url('/alumni?jurusan=' . urlencode('Teknik Komputer dan Jaringan (TKJ)')) ?>" class="inline-flex items-center gap-1 text-xs font-bold text-sky-600 mt-4 hover:gap-1.5 transition-all">
                    <span>Lihat Alumni TKJ</span>
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                </a>
            </div>

            <!-- 2. MM -->
            <div class="bg-white rounded-3xl p-6 border border-slate-200/80 hover:shadow-xl hover:border-indigo-300 transition-all group">
                <div class="w-12 h-12 rounded-2xl bg-indigo-50 text-indigo-600 flex items-center justify-center font-bold text-lg mb-4 border border-indigo-100 group-hover:scale-110 transition-transform">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 10l4.553-2.276A1 1 0 0121 8.618v6.764a1 1 0 01-1.447.894L15 14M5 18h8a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v8a2 2 0 002 2z"/></svg>
                </div>
                <span class="badge-mm text-[10px] font-extrabold px-2.5 py-0.5 rounded-full">MM / DKV</span>
                <h3 class="text-base font-extrabold text-slate-900 mt-2">Multimedia / DKV</h3>
                <p class="text-xs text-slate-500 mt-1 leading-relaxed">Desain grafis, produksi video, animasi 2D/3D, UI/UX, dan creative content creator.</p>
                <a href="<?= base_url('/alumni?jurusan=' . urlencode('Multimedia (MM)')) ?>" class="inline-flex items-center gap-1 text-xs font-bold text-indigo-600 mt-4 hover:gap-1.5 transition-all">
                    <span>Lihat Alumni MM</span>
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                </a>
            </div>

            <!-- 3. AKL -->
            <div class="bg-white rounded-3xl p-6 border border-slate-200/80 hover:shadow-xl hover:border-emerald-300 transition-all group">
                <div class="w-12 h-12 rounded-2xl bg-emerald-50 text-emerald-600 flex items-center justify-center font-bold text-lg mb-4 border border-emerald-100 group-hover:scale-110 transition-transform">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 7h6m0 10v-3m-3 3h.01M9 17h.01M9 14h.01M12 14h.01M15 11h.01M12 11h.01M9 11h.01M7 21h10a2 2 0 002-2V5a2 2 0 00-2-2H7a2 2 0 00-2 2v14a2 2 0 002 2z"/></svg>
                </div>
                <span class="badge-akl text-[10px] font-extrabold px-2.5 py-0.5 rounded-full">AKL</span>
                <h3 class="text-base font-extrabold text-slate-900 mt-2">Akuntansi & Keuangan Lembaga</h3>
                <p class="text-xs text-slate-500 mt-1 leading-relaxed">Pengelolaan pembukuan, perpajakan, audit perbankan, dan sistem akuntansi digital.</p>
                <a href="<?= base_url('/alumni?jurusan=' . urlencode('Akuntansi dan Keuangan Lembaga (AKL)')) ?>" class="inline-flex items-center gap-1 text-xs font-bold text-emerald-600 mt-4 hover:gap-1.5 transition-all">
                    <span>Lihat Alumni AKL</span>
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                </a>
            </div>

            <!-- 4. OTKP -->
            <div class="bg-white rounded-3xl p-6 border border-slate-200/80 hover:shadow-xl hover:border-amber-300 transition-all group">
                <div class="w-12 h-12 rounded-2xl bg-amber-50 text-amber-600 flex items-center justify-center font-bold text-lg mb-4 border border-amber-100 group-hover:scale-110 transition-transform">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"/></svg>
                </div>
                <span class="badge-otkp text-[10px] font-extrabold px-2.5 py-0.5 rounded-full">OTKP</span>
                <h3 class="text-base font-extrabold text-slate-900 mt-2">Otomatisasi Tata Kelola Perkantoran</h3>
                <p class="text-xs text-slate-500 mt-1 leading-relaxed">Manajemen administrasi kantor, kesekretariatan modern, kearsipan digital & humas.</p>
                <a href="<?= base_url('/alumni?jurusan=' . urlencode('Otomatisasi dan Tata Kelola Perkantoran (OTKP)')) ?>" class="inline-flex items-center gap-1 text-xs font-bold text-amber-600 mt-4 hover:gap-1.5 transition-all">
                    <span>Lihat Alumni OTKP</span>
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                </a>
            </div>

            <!-- 5. BDP -->
            <div class="bg-white rounded-3xl p-6 border border-slate-200/80 hover:shadow-xl hover:border-rose-300 transition-all group">
                <div class="w-12 h-12 rounded-2xl bg-rose-50 text-rose-600 flex items-center justify-center font-bold text-lg mb-4 border border-rose-100 group-hover:scale-110 transition-transform">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"/></svg>
                </div>
                <span class="badge-bdp text-[10px] font-extrabold px-2.5 py-0.5 rounded-full">BDP</span>
                <h3 class="text-base font-extrabold text-slate-900 mt-2">Bisnis Daring & Pemasaran</h3>
                <p class="text-xs text-slate-500 mt-1 leading-relaxed">E-commerce management, digital marketing, copywriter, retail, dan online sales specialist.</p>
                <a href="<?= base_url('/alumni?jurusan=' . urlencode('Bisnis Daring dan Pemasaran (BDP)')) ?>" class="inline-flex items-center gap-1 text-xs font-bold text-rose-600 mt-4 hover:gap-1.5 transition-all">
                    <span>Lihat Alumni BDP</span>
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                </a>
            </div>

            <!-- 6. Pariwisata -->
            <div class="bg-white rounded-3xl p-6 border border-slate-200/80 hover:shadow-xl hover:border-teal-300 transition-all group">
                <div class="w-12 h-12 rounded-2xl bg-teal-50 text-teal-600 flex items-center justify-center font-bold text-lg mb-4 border border-teal-100 group-hover:scale-110 transition-transform">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3.055 11H5a2 2 0 012 2v1a2 2 0 002 2 2 2 0 012 2v2.945M8 3.935V5.5A2.5 2.5 0 0010.5 8h.5a2 2 0 012 2 2 2 0 104 0 2 2 0 012-2h1.064M15 20.488V18a2 2 0 012-2h3.064"/></svg>
                </div>
                <span class="badge-pariwisata text-[10px] font-extrabold px-2.5 py-0.5 rounded-full">Pariwisata</span>
                <h3 class="text-base font-extrabold text-slate-900 mt-2">Perhotelan & Pariwisata</h3>
                <p class="text-xs text-slate-500 mt-1 leading-relaxed">Hospitality, manajemen front office hotel, tour and travel guide, event organizer.</p>
                <a href="<?= base_url('/alumni?jurusan=' . urlencode('Perhotelan dan Jasa Pariwisata (Pariwisata)')) ?>" class="inline-flex items-center gap-1 text-xs font-bold text-teal-600 mt-4 hover:gap-1.5 transition-all">
                    <span>Lihat Alumni Pariwisata</span>
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                </a>
            </div>
        </div>
    </div>
</section>

<!-- Berita & Informasi Sekolah Section -->
<?php if (!empty($recentNews)): ?>
<section class="py-16 bg-white">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4 mb-10">
            <div>
                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-extrabold bg-indigo-50 text-indigo-700 border border-indigo-200 mb-2">
                    Kabar Terkini
                </span>
                <h2 class="text-2xl sm:text-3xl font-extrabold text-slate-900 tracking-tight">Berita Sekolah</h2>
                <p class="text-xs sm:text-sm text-slate-500 mt-1">Informasi dan pengumuman dari sekolah.</p>
            </div>
            <a href="<?= base_url('/berita') ?>" class="inline-flex items-center gap-1.5 text-xs font-bold text-primary-600 hover:text-primary-700 transition-colors">
                <span>Lihat Semua Berita</span>
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
            </a>
        </div>

        <div class="grid md:grid-cols-3 gap-8">
            <?php foreach ($recentNews as $news): ?>
                <article class="group bg-white rounded-3xl overflow-hidden border border-slate-200/80 hover:shadow-xl hover:border-primary-300 transition-all duration-300 flex flex-col justify-between">
                    <div>
                        <!-- Thumbnail -->
                        <div class="aspect-[16/10] bg-slate-100 relative overflow-hidden">
                            <?php if (!empty($news['gambar'])): ?>
                                <img src="<?= base_url('/uploads/berita/' . e($news['gambar'])) ?>" alt="<?= e($news['judul']) ?>" 
                                     class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500">
                            <?php else: ?>
                                <div class="w-full h-full bg-gradient-to-tr from-slate-800 to-primary-900 flex items-center justify-center text-white/30">
                                    <svg class="w-12 h-12" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M19 20H5a2 2 0 01-2-2V6a2 2 0 012-2h10a2 2 0 012 2v1m2 13a2 2 0 01-2-2V7m2 13a2 2 0 002-2V9a2 2 0 00-2-2h-2m-4-3H9M7 16h6M7 8h6v4H7V8z"/></svg>
                                </div>
                            <?php endif; ?>
                            <span class="absolute bottom-3 left-3 px-2.5 py-1 rounded-full bg-slate-900/80 backdrop-blur-md text-[10px] font-bold text-white">
                                <?= format_date($news['created_at'] ?? date('Y-m-d'), 'd M Y') ?>
                            </span>
                        </div>

                        <!-- Content -->
                        <div class="p-6">
                            <h3 class="font-extrabold text-slate-900 text-base group-hover:text-primary-600 transition-colors line-clamp-2 leading-snug">
                                <a href="<?= base_url('/berita/detail?slug=' . rawurlencode($news['slug'])) ?>">
                                    <?= e($news['judul']) ?>
                                </a>
                            </h3>
                            <p class="text-xs text-slate-500 mt-2 line-clamp-3 leading-relaxed">
                                <?= e(truncate(strip_tags($news['konten'] ?? ''), 130)) ?>
                            </p>
                        </div>
                    </div>

                    <div class="px-6 pb-6 pt-2 border-t border-slate-100 flex items-center justify-between text-xs">
                        <span class="text-slate-400 font-medium">Oleh Humas SMK</span>
                        <a href="<?= base_url('/berita/detail?slug=' . rawurlencode($news['slug'])) ?>" class="font-extrabold text-primary-600 hover:text-primary-700 flex items-center gap-1">
                            <span>Baca Lengkap</span>
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                        </a>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    </div>
</section>
<?php endif; ?>

<?php if (!isLoggedIn()): ?>
<!-- Call to Action Banner -->
<section class="py-16 bg-slate-900 relative overflow-hidden text-white">
    <div class="absolute inset-0 bg-gradient-to-r from-primary-950/80 via-primary-900/60 to-slate-950"></div>
    <div class="relative max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 text-center space-y-6">
        <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-extrabold bg-white/10 text-slate-200 border border-white/20">
            Komunitas Alumni SMK Pasundan 2
        </span>
        <h2 class="text-3xl sm:text-4xl font-extrabold tracking-tight">
            Sudahkah Anda Terhubung di Portal Alumni?
        </h2>
        <p class="text-slate-300 text-sm sm:text-base max-w-2xl mx-auto leading-relaxed">
            Perbarui profil, isi tracer study, dan gunakan layanan dokumen dari akun alumni.
        </p>
        <div class="flex flex-wrap items-center justify-center gap-4 pt-2">
            <a href="<?= base_url('/register') ?>" 
               class="px-8 py-3.5 rounded-full bg-gradient-to-r from-primary-500 to-primary-600 hover:from-primary-600 hover:to-primary-700 text-white font-extrabold text-xs sm:text-sm shadow-xl shadow-primary-500/25 transition-all hover:scale-105">
                Daftar Akun Alumni Baru
            </a>
            <a href="<?= base_url('/login') ?>" 
               class="px-8 py-3.5 rounded-full bg-white/10 hover:bg-white/15 text-white font-extrabold text-xs sm:text-sm border border-white/20 backdrop-blur-md transition-all">
                Masuk ke Portal
            </a>
        </div>
    </div>
</section>
<?php endif; ?>

<?php if ($profileStatusCount > 0): ?>
<script>
document.addEventListener('DOMContentLoaded', function () {
    const canvas = document.getElementById('careerDistributionChart');
    if (!canvas || typeof Chart === 'undefined') return;

    new Chart(canvas, {
        type: 'doughnut',
        data: {
            labels: <?= json_encode(array_column($careerStatuses, 'label'), JSON_HEX_TAG) ?>,
            datasets: [{
                data: <?= json_encode(array_column($careerStatuses, 'count')) ?>,
                backgroundColor: <?= json_encode(array_column($careerStatuses, 'color')) ?>,
                borderColor: '#fff',
                borderWidth: 3
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            cutout: '66%',
            animation: window.matchMedia('(prefers-reduced-motion: reduce)').matches ? false : undefined,
            plugins: { legend: { display: false }, tooltip: { enabled: false } }
        }
    });
});
</script>
<?php endif; ?>

<?php require_once __DIR__ . '/../../templates/footer.php'; ?>
