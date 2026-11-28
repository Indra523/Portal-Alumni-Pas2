<?php
/**
 * =====================================================
 * NEWS DETAIL PAGE - Detail Berita
 * Portal Alumni SMK Pasundan 2 Bandung
 * =====================================================
 */

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../lib/news.php';
$db = db();

// Get slug from URL
$slug = isset($_GET['slug']) ? trim($_GET['slug']) : '';

// Get news by slug
$news = $db->selectOne("
    SELECT b.*, u.email as author_name
    FROM berita b
    LEFT JOIN users u ON u.id = b.user_id
    WHERE b.slug = ? AND b.status = 'published'
", [$slug]);

// Check if news exists
if (!$news) {
    header('Location: ' . base_url('/berita'));
    exit;
}

// Increment views
$db->update("UPDATE berita SET views = views + 1 WHERE id = ?", [$news['id']]);
$news['views'] = ($news['views'] ?? 0) + 1;

// Set page title
$pageTitle = $news['judul'];
$pageSubtitle = 'Dipublikasikan pada ' . format_date($news['created_at']);

// Get related news (same category, exclude current)
$relatedNews = [];
if (!empty($news['kategori'])) {
    $relatedNews = $db->select("
        SELECT id, judul, slug, gambar, created_at, excerpt
        FROM berita
        WHERE kategori = ? AND id != ? AND status = 'published'
        ORDER BY created_at DESC
        LIMIT 3
    ", [$news['kategori'], $news['id']]);
}

$config = require __DIR__ . '/../../config/config.php';
?>
<?php require_once __DIR__ . '/../../templates/header.php'; ?>

<!-- Breadcrumb -->
<nav class="bg-gray-100 py-3">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <ol class="flex items-center gap-2 text-sm">
            <li>
                <a href="<?= base_url('/') ?>" class="text-gray-500 hover:text-gray-700">Beranda</a>
            </li>
            <li class="text-gray-400">/</li>
            <li>
                <a href="<?= base_url('/berita') ?>" class="text-gray-500 hover:text-gray-700">Berita</a>
            </li>
            <li class="text-gray-400">/</li>
            <li class="text-gray-900 font-medium truncate max-w-[200px]"><?= e(truncate($news['judul'], 40)) ?></li>
        </ol>
    </div>
</nav>

<!-- Article -->
<article class="py-8 bg-white">
    <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8">
        <!-- Header -->
        <header class="mb-8">
            <!-- Category Badge -->
            <?php if (!empty($news['kategori'])): ?>
                <span class="inline-block px-3 py-1 bg-secondary/10 text-secondary text-sm font-semibold rounded-full mb-4">
                    <?= e(newsCategories()[$news['kategori']] ?? $news['kategori']) ?>
                </span>
            <?php endif; ?>

            <!-- Title -->
            <h1 class="text-3xl lg:text-4xl font-bold text-gray-900 mb-4 leading-tight">
                <?= e($news['judul']) ?>
            </h1>

            <!-- Meta Info -->
            <div class="flex flex-wrap items-center gap-4 text-sm text-gray-500">
                <!-- Author -->
                <div class="flex items-center gap-2">
                    <div class="w-10 h-10 rounded-full bg-primary/10 flex items-center justify-center">
                        <span class="text-primary font-bold"><?= e(getInitials($news['author_name'] ?? 'A')) ?></span>
                    </div>
                    <span class="font-medium text-gray-700"><?= e($news['author_name'] ?? 'Administrator') ?></span>
                </div>

                <!-- Date -->
                <div class="flex items-center gap-1.5">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                    </svg>
                    <?= format_date($news['created_at']) ?>
                </div>

                <!-- Time -->
                <div class="flex items-center gap-1.5">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                    <?= format_time($news['created_at']) ?>
                </div>

                <!-- Views -->
                <div class="flex items-center gap-1.5">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                    </svg>
                    <?= number_format($news['views']) ?>x dibaca
                </div>
            </div>
        </header>

        <!-- Featured Image -->
        <?php if (!empty($news['gambar'])): ?>
            <figure class="mb-8 rounded-2xl overflow-hidden">
                <img src="<?= base_url('/uploads/berita/' . e($news['gambar'])) ?>"
                     alt="<?= e($news['judul']) ?>"
                     class="w-full h-auto max-h-[500px] object-cover">
            </figure>
        <?php endif; ?>

        <!-- Article Content -->
        <div class="prose prose-lg max-w-none">
            <?= $news['konten'] ?>
        </div>

        <!-- Share & Actions -->
        <div class="mt-12 pt-8 border-t border-gray-200">
            <div class="flex flex-wrap items-center justify-between gap-4">
                <div class="flex items-center gap-3">
                    <span class="text-sm text-gray-500">Bagikan:</span>
                    <a href="https://wa.me/?text=<?= urlencode($news['judul'] . ' ' . base_url('/berita/detail?slug=' . $news['slug'])) ?>"
                       target="_blank"
                       class="w-10 h-10 rounded-full bg-green-500 text-white flex items-center justify-center hover:bg-green-600 transition-colors">
                        <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 24 24">
                            <path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 00-3.48-8.413z"/>
                        </svg>
                    </a>
                    <a href="https://www.facebook.com/sharer/sharer.php?u=<?= urlencode(base_url('/berita/detail?slug=' . $news['slug'])) ?>"
                       target="_blank"
                       class="w-10 h-10 rounded-full bg-blue-600 text-white flex items-center justify-center hover:bg-blue-700 transition-colors">
                        <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 24 24">
                            <path d="M24 12.073c0-6.627-5.373-12-12-12s-12 5.373-12 12c0 5.99 4.388 10.954 10.125 11.854v-8.385H7.078v-3.47h3.047V9.43c0-3.007 1.792-4.669 4.533-4.669 1.312 0 2.686.235 2.686.235v2.953H15.83c-1.491 0-1.956.925-1.956 1.874v2.25h3.328l-.532 3.47h-2.796v8.385C19.612 23.027 24 18.062 24 12.073z"/>
                        </svg>
                    </a>
                    <a href="https://twitter.com/intent/tweet?text=<?= urlencode($news['judul']) ?>&url=<?= urlencode(base_url('/berita/detail?slug=' . $news['slug'])) ?>"
                       target="_blank"
                       class="w-10 h-10 rounded-full bg-sky-500 text-white flex items-center justify-center hover:bg-sky-600 transition-colors">
                        <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 24 24">
                            <path d="M23.953 4.57a10 10 0 01-2.825.775 4.958 4.958 0 002.163-2.723c-.951.555-2.005.959-3.127 1.184a4.92 4.92 0 00-8.384 4.482C7.69 8.095 4.067 6.13 1.64 3.162a4.822 4.822 0 00-.666 2.475c0 1.71.87 3.213 2.188 4.096a4.904 4.904 0 01-2.228-.616v.06a4.923 4.923 0 003.946 4.827 4.996 4.996 0 01-2.212.085 4.936 4.936 0 004.604 3.417 9.867 9.867 0 01-6.102 2.105c-.39 0-.779-.023-1.17-.067a13.995 13.995 0 007.557 2.209c9.053 0 13.998-7.496 13.998-13.985 0-.21 0-.42-.015-.63A9.935 9.935 0 0024 4.59z"/>
                        </svg>
                    </a>
                </div>

                <a href="<?= base_url('/berita') ?>"
                   class="inline-flex items-center gap-2 px-4 py-2 bg-gray-100 hover:bg-gray-200 text-gray-700 rounded-lg transition-colors text-sm font-medium">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/>
                    </svg>
                    Kembali ke Berita
                </a>
            </div>
        </div>
    </div>
</article>

<!-- Related News -->
<?php if (!empty($relatedNews)): ?>
<section class="py-12 bg-gray-50">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <h2 class="text-2xl font-bold text-gray-900 mb-6">Berita Terkait</h2>
        <div class="grid md:grid-cols-3 gap-6">
            <?php foreach ($relatedNews as $related): ?>
                <a href="<?= base_url('/berita/detail?slug=' . e($related['slug'])) ?>"
                   class="group bg-white rounded-xl overflow-hidden shadow-sm hover:shadow-lg transition-all duration-300">
                    <?php if (!empty($related['gambar'])): ?>
                        <div class="aspect-video overflow-hidden">
                            <img src="<?= base_url('/uploads/berita/' . e($related['gambar'])) ?>"
                                 alt="<?= e($related['judul']) ?>"
                                 class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500">
                        </div>
                    <?php else: ?>
                        <div class="aspect-video bg-gradient-to-br from-primary/20 to-secondary/20 flex items-center justify-center">
                            <svg class="w-12 h-12 text-gray-300" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M19 20H5a2 2 0 01-2-2V6a2 2 0 012-2h10a2 2 0 012 2v1m2 13a2 2 0 01-2-2V7m2 13a2 2 0 002-2V9a2 2 0 00-2-2h-2m-4-3H9M7 16h6M7 8h6v4H7V8z"/>
                            </svg>
                        </div>
                    <?php endif; ?>
                    <div class="p-4">
                        <span class="text-xs text-gray-500"><?= format_date($related['created_at'], 'd M Y') ?></span>
                        <h3 class="font-semibold text-gray-900 mt-1 line-clamp-2 group-hover:text-primary transition-colors">
                            <?= e($related['judul']) ?>
                        </h3>
                    </div>
                </a>
            <?php endforeach; ?>
        </div>
    </div>
</section>
<?php endif; ?>

<!-- Additional CSS for Prose -->
<style>
.prose h1, .prose h2, .prose h3, .prose h4 {
    color: #1f2937;
    font-weight: 700;
    margin-top: 1.5em;
    margin-bottom: 0.5em;
}
.prose h1 { font-size: 1.875rem; }
.prose h2 { font-size: 1.5rem; }
.prose h3 { font-size: 1.25rem; }
.prose p {
    color: #4b5563;
    line-height: 1.75;
    margin-bottom: 1em;
}
.prose img {
    border-radius: 0.75rem;
    margin: 1.5em 0;
}
.prose a {
    color: #1E40AF;
    text-decoration: underline;
}
.prose a:hover {
    color: #1D4ED8;
}
.prose ul, .prose ol {
    margin: 1em 0;
    padding-left: 1.5em;
    color: #4b5563;
}
.prose li {
    margin-bottom: 0.5em;
}
.prose blockquote {
    border-left: 4px solid #1E40AF;
    padding-left: 1em;
    font-style: italic;
    color: #6b7280;
    margin: 1.5em 0;
}
.prose pre {
    background: #1f2937;
    color: #e5e7eb;
    padding: 1em;
    border-radius: 0.5rem;
    overflow-x: auto;
    margin: 1.5em 0;
}
.prose code {
    background: #f3f4f6;
    padding: 0.2em 0.4em;
    border-radius: 0.25rem;
    font-size: 0.875em;
}
.prose pre code {
    background: transparent;
    padding: 0;
}
.prose table {
    width: 100%;
    border-collapse: collapse;
    margin: 1.5em 0;
}
.prose th, .prose td {
    border: 1px solid #e5e7eb;
    padding: 0.75em;
    text-align: left;
}
.prose th {
    background: #f9fafb;
    font-weight: 600;
}
</style>

<?php require_once __DIR__ . '/../../templates/footer.php'; ?>
