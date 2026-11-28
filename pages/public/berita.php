<?php
/**
 * =====================================================
 * NEWS LISTING PAGE - Berita
 * Portal Alumni SMK Pasundan 2 Bandung
 * =====================================================
 */

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../lib/news.php';
$db = db();
$hasCategory = newsHasCategory();

// Set page title
$pageTitle = 'Berita';

// Pagination settings
$perPage = 9;
$page = isset($_GET['page']) ? max(1, (int) $_GET['page']) : 1;
$offset = ($page - 1) * $perPage;

// Get filter
$kategori = is_string($_GET['kategori'] ?? null) ? trim($_GET['kategori']) : '';

// Build query
$where = "WHERE b.status = 'published'";
$params = [];

if ($hasCategory && isset(newsCategories()[$kategori])) {
    $where .= " AND b.kategori = ?";
    $params[] = $kategori;
}

// Count total
$countSql = "SELECT COUNT(*) FROM berita b $where";
$totalNews = $db->count($countSql, $params);
$totalPages = ceil($totalNews / $perPage);

// Get news
$sql = "
    SELECT b.*
    FROM berita b
    $where
    ORDER BY b.created_at DESC
    LIMIT ? OFFSET ?
";
$params[] = $perPage;
$params[] = $offset;
$newsList = $db->select($sql, $params);

// Get categories
$categories = $hasCategory ? newsCategories() : [];
?>
<?php require_once __DIR__ . '/../../templates/header.php'; ?>

<!-- Page Header -->
<section class="bg-gradient-to-r from-secondary to-secondary/80 py-12">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <h1 class="text-3xl lg:text-4xl font-bold text-white mb-2">Berita</h1>
        <p class="text-white/80">Informasi dan kabar terbaru dari SMK Pasundan 2 Bandung</p>
    </div>
</section>

<!-- Category Filter -->
<section class="py-4 bg-white border-b border-gray-200">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex flex-wrap items-center gap-2">
            <span class="text-sm text-gray-500 font-medium mr-2">Kategori:</span>
            <a href="<?= base_url('/berita') ?>"
               class="px-4 py-1.5 rounded-full text-sm font-medium transition-colors <?= !$kategori ? 'bg-secondary text-white' : 'bg-gray-100 text-gray-600 hover:bg-gray-200' ?>">
                Semua
            </a>
            <?php foreach ($categories as $key => $label): ?>
                <a href="?kategori=<?= urlencode($key) ?>"
                   class="px-4 py-1.5 rounded-full text-sm font-medium transition-colors <?= $kategori === $key ? 'bg-secondary text-white' : 'bg-gray-100 text-gray-600 hover:bg-gray-200' ?>">
                    <?= e($label) ?>
                </a>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- News Grid -->
<section class="py-8 bg-gray-50 min-h-screen">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <!-- Results Info -->
        <div class="flex items-center justify-between mb-6">
            <p class="text-gray-600">
                Menampilkan <span class="font-semibold"><?= count($newsList) ?></span> dari <span class="font-semibold"><?= number_format($totalNews) ?></span> berita
            </p>
        </div>

        <?php if (empty($newsList)): ?>
            <!-- Empty State -->
            <div class="text-center py-16 bg-white rounded-2xl">
                <svg class="w-20 h-20 text-gray-300 mx-auto mb-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M19 20H5a2 2 0 01-2-2V6a2 2 0 012-2h10a2 2 0 012 2v1m2 13a2 2 0 01-2-2V7m2 13a2 2 0 002-2V9a2 2 0 00-2-2h-2m-4-3H9M7 16h6M7 8h6v4H7V8z"/>
                </svg>
                <h3 class="text-xl font-semibold text-gray-900 mb-2">Belum ada berita</h3>
                <p class="text-gray-500">Berita akan ditampilkan setelah dipublikasikan</p>
            </div>
        <?php else: ?>
            <div class="grid md:grid-cols-2 lg:grid-cols-3 gap-8">
                <?php foreach ($newsList as $index => $news): ?>
                    <a href="<?= base_url('/berita/' . e($news['slug'])) ?>"
                       class="group bg-white rounded-2xl overflow-hidden shadow-sm border border-gray-100 hover:shadow-xl transition-all duration-300 <?= $index === 0 && $page === 1 ? 'md:col-span-2 lg:col-span-2' : '' ?>">
                        <!-- Image -->
                        <div class="aspect-video relative overflow-hidden <?= $index === 0 && $page === 1 ? 'lg:aspect-[2.5/1]' : '' ?>">
                            <?php if (!empty($news['gambar'])): ?>
                                <img src="<?= base_url('/uploads/berita/' . e($news['gambar'])) ?>"
                                     alt="<?= e($news['judul']) ?>"
                                     class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500">
                            <?php else: ?>
                                <div class="absolute inset-0 bg-gradient-to-br from-primary/20 to-secondary/20"></div>
                                <div class="absolute inset-0 flex items-center justify-center">
                                    <svg class="w-16 h-16 text-gray-300" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M19 20H5a2 2 0 01-2-2V6a2 2 0 012-2h10a2 2 0 012 2v1m2 13a2 2 0 01-2-2V7m2 13a2 2 0 002-2V9a2 2 0 00-2-2h-2m-4-3H9M7 16h6M7 8h6v4H7V8z"/>
                                    </svg>
                                </div>
                            <?php endif; ?>

                            <!-- Category Badge -->
                            <?php if (!empty($news['kategori'])): ?>
                                <span class="absolute top-4 left-4 px-3 py-1 bg-white/90 backdrop-blur text-primary text-xs font-semibold rounded-full">
                                    <?= e(newsCategories()[$news['kategori']] ?? $news['kategori']) ?>
                                </span>
                            <?php endif; ?>
                        </div>

                        <!-- Content -->
                        <div class="p-6">
                            <!-- Meta -->
                            <div class="flex items-center gap-3 text-sm text-gray-500 mb-3">
                                <div class="flex items-center gap-1.5">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                                    </svg>
                                    <?= format_date($news['created_at'] ?? $news['created_at'], 'd M Y') ?>
                                </div>
                                <div class="flex items-center gap-1.5">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                                    </svg>
                                    <?= number_format($news['views'] ?? 0) ?>x
                                </div>
                            </div>

                            <!-- Title -->
                            <h3 class="font-bold text-gray-900 mb-3 group-hover:text-primary transition-colors <?= $index === 0 && $page === 1 ? 'text-2xl' : 'text-lg' ?> line-clamp-2">
                                <?= e($news['judul']) ?>
                            </h3>

                            <!-- Excerpt -->
                            <p class="text-gray-600 line-clamp-3 <?= $index === 0 && $page === 1 ? 'text-base' : 'text-sm' ?>">
                                <?= e(truncate(strip_tags($news['konten'] ?? ''), 150)) ?>
                            </p>

                            <!-- Author -->
                            <?php if (!empty($news['author_name'])): ?>
                                <div class="flex items-center gap-2 mt-4 pt-4 border-t border-gray-100">
                                    <div class="w-8 h-8 bg-primary/10 rounded-full flex items-center justify-center">
                                        <span class="text-primary text-xs font-bold"><?= e(getInitials($news['author_name'])) ?></span>
                                    </div>
                                    <span class="text-sm text-gray-600"><?= e($news['author_name']) ?></span>
                                </div>
                            <?php endif; ?>
                        </div>
                    </a>
                <?php endforeach; ?>
            </div>

            <!-- Pagination -->
            <?php if ($totalPages > 1): ?>
                <div class="mt-12 flex justify-center">
                    <nav class="flex items-center gap-2">
                        <?php
                        $queryParams = $_GET;
                        unset($queryParams['page']);

                        // Previous button
                        if ($page > 1):
                        ?>
                            <a href="?<?= http_build_query(array_merge($queryParams, ['page' => $page - 1])) ?>"
                               class="p-2 rounded-lg border border-gray-300 text-gray-600 hover:bg-gray-50 transition-colors">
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
                               class="px-4 py-2 rounded-lg border border-gray-300 text-sm font-medium text-gray-600 hover:bg-gray-50 transition-colors">
                                1
                            </a>
                            <?php if ($start > 2): ?>
                                <span class="px-2 text-gray-400">...</span>
                            <?php endif; ?>
                        <?php endif; ?>

                        <?php for ($i = $start; $i <= $end; $i++): ?>
                            <a href="?<?= http_build_query(array_merge($queryParams, ['page' => $i])) ?>"
                               class="px-4 py-2 rounded-lg border text-sm font-medium transition-colors <?= $i === $page ? 'bg-secondary text-white border-secondary' : 'border-gray-300 text-gray-600 hover:bg-gray-50' ?>">
                                <?= $i ?>
                            </a>
                        <?php endfor; ?>

                        <?php if ($end < $totalPages): ?>
                            <?php if ($end < $totalPages - 1): ?>
                                <span class="px-2 text-gray-400">...</span>
                            <?php endif; ?>
                            <a href="?<?= http_build_query(array_merge($queryParams, ['page' => $totalPages])) ?>"
                               class="px-4 py-2 rounded-lg border border-gray-300 text-sm font-medium text-gray-600 hover:bg-gray-50 transition-colors">
                                <?= $totalPages ?>
                            </a>
                        <?php endif; ?>

                        <?php if ($page < $totalPages): ?>
                            <a href="?<?= http_build_query(array_merge($queryParams, ['page' => $page + 1])) ?>"
                               class="p-2 rounded-lg border border-gray-300 text-gray-600 hover:bg-gray-50 transition-colors">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/>
                                </svg>
                            </a>
                        <?php endif; ?>
                    </nav>
                </div>
            <?php endif; ?>
        <?php endif; ?>
    </div>
</section>

<?php require_once __DIR__ . '/../../templates/footer.php'; ?>
