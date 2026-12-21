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
$isPortalHome = true;
$totalAlumni = $db->count("
    SELECT COUNT(*) FROM alumni a
    JOIN users u ON u.id = a.user_id
    WHERE u.status = 'active' AND u.role = 'alumni'
");
$lowonganAktif = $db->count("SELECT COUNT(*) FROM lowongan WHERE status = 'active' AND (deadline IS NULL OR deadline >= CURDATE())");
$tracerResponses = $db->count("SELECT COUNT(*) FROM tracer_study_responses");
$recentJobs = $db->select("
    SELECT l.id, l.perusahaan_id, l.judul, l.gambar AS job_gambar, l.lokasi, l.tipe_kerja, l.gaji_min, l.gaji_max, l.deadline,
           p.nama_perusahaan, p.logo AS company_logo
    FROM lowongan l
    LEFT JOIN perusahaan p ON l.perusahaan_id = p.id
    WHERE l.status = 'active' AND (l.deadline IS NULL OR l.deadline >= CURDATE())
    ORDER BY l.created_at DESC, l.id DESC
    LIMIT 12
");

$featuredSpotlights = spotlightPublishedList(3, featuredOnly: true);
$hasCategories = newsHasCategory();
$latestAgenda = $hasCategories ? $db->selectOne("
    SELECT judul, slug, excerpt, konten FROM berita
    WHERE status = 'published' AND is_demo = 0 AND kategori = 'acara'
    ORDER BY created_at DESC, id DESC
    LIMIT 1
") : null;
$otherNewsFilter = $hasCategories ? "AND (kategori IS NULL OR kategori <> 'acara')" : '';
$newsCategoryColumn = $hasCategories ? 'kategori' : 'NULL AS kategori';
$recentNews = $db->select("
    SELECT id, judul, slug, excerpt, konten, gambar, created_at, $newsCategoryColumn
    FROM berita
    WHERE status = 'published' AND is_demo = 0 $otherNewsFilter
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

<?php require __DIR__ . '/../../templates/homepage_hero.php'; ?>

<?php if ($featuredSpotlights): ?>
<section class="portal-home-kiprah border-b border-slate-200 bg-white" aria-labelledby="kiprah-beranda">
    <div class="portal-home-container">
        <div class="mb-6">
            <h2 id="kiprah-beranda" class="portal-home-heading">Kiprah Alumni</h2>
            <p class="mt-2 text-sm leading-relaxed text-slate-600">Cerita tentang prestasi, karya, dan perjalanan alumni setelah lulus.</p>
        </div>
        <ul class="grid items-stretch gap-5 sm:grid-cols-2 lg:grid-cols-3">
            <?php foreach ($featuredSpotlights as $spotlight): ?>
                <?php require __DIR__ . '/../../templates/spotlight_card.php'; ?>
            <?php endforeach; ?>
        </ul>
        <div class="mt-8 flex justify-center sm:mt-10">
            <a href="<?= e(base_url('/kiprah-alumni')) ?>"
               class="portal-home-button portal-home-button-outline text-primary-700">
                <span>Lihat Semua Kiprah Alumni</span>
                <svg aria-hidden="true" class="h-4 w-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3"/>
                </svg>
            </a>
        </div>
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

<?php require __DIR__ . '/../../templates/homepage_jobs.php'; ?>

<?php require __DIR__ . '/../../templates/homepage_updates.php'; ?>

<?php require_once __DIR__ . '/../../templates/footer.php'; ?>
