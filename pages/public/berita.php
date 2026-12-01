<?php

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../lib/news.php';

$db = db();
$pageTitle = 'Berita & Agenda';
$hasCategory = newsHasCategory();
$categories = newsCategories();
$availableCategories = $hasCategory ? array_column($db->select(
    "SELECT kategori FROM berita WHERE status = 'published' GROUP BY kategori"
), 'kategori') : [];
$categoryLinks = array_intersect_key($categories, array_fill_keys($availableCategories, true));
$category = (string) filter_input(INPUT_GET, 'kategori');
$category = isset($categories[$category]) && $hasCategory ? $category : '';
$search = trim((string) filter_input(INPUT_GET, 'q'));

$where = "WHERE status = 'published'";
$params = [];
if ($category !== '') {
    $where .= ' AND kategori = ?';
    $params[] = $category;
}
if ($search !== '') {
    $where .= ' AND (judul LIKE ? OR excerpt LIKE ?)';
    array_push($params, '%' . $search . '%', '%' . $search . '%');
}

$unfiltered = $category === '' && $search === '';
$spotlight = $unfiltered ? $db->selectOne(
    "SELECT * FROM berita WHERE status = 'published'
     ORDER BY is_featured DESC, created_at DESC, id DESC LIMIT 1"
) : null;
if ($spotlight) {
    $where .= ' AND id <> ?';
    $params[] = $spotlight['id'];
}

$perPage = 8;
$total = $db->count("SELECT COUNT(*) FROM berita $where", $params);
$totalPages = max(1, (int) ceil($total / $perPage));
$page = min($totalPages, max(1, (int) filter_input(INPUT_GET, 'page')));
$items = $db->select("SELECT * FROM berita $where ORDER BY created_at DESC, id DESC LIMIT ? OFFSET ?",
    [...$params, $perPage, ($page - 1) * $perPage]);
$newsIndexUrl = static function (string $category, string $search, int $page = 1): string {
    $query = [];
    if ($category !== '') $query['kategori'] = $category;
    if ($search !== '') $query['q'] = $search;
    if ($page > 1) $query['page'] = $page;
    return base_url('/berita' . ($query ? '?' . http_build_query($query) : ''));
};

require_once __DIR__ . '/../../templates/header.php';
?>
<div class="news-editorial">
    <header class="news-masthead">
        <div class="news-wrap">
            <h1>Berita &amp; Agenda</h1>
            <p>Kabar sekolah, agenda, dan cerita dari komunitas alumni SMK Pasundan 2 Bandung.</p>
        </div>
    </header>

    <div class="news-wrap news-index">
        <?php if ($spotlight && $page === 1): ?>
            <?php $cover = newsCoverUrl($spotlight['gambar']); ?>
            <section class="news-feature" aria-labelledby="news-feature-title">
                <h2 id="news-feature-title" class="news-kicker">Sorotan Berita</h2>
                <article>
                    <a class="news-feature-link<?= $cover ? ' news-feature-with-cover' : '' ?>"
                       href="<?= e(newsArticleUrl($spotlight['slug'])) ?>" aria-labelledby="news-headline">
                        <?php if ($cover): ?>
                            <img src="<?= e($cover) ?>" alt="" width="800" height="530" fetchpriority="high">
                        <?php endif; ?>
                        <div class="news-feature-copy">
                            <p class="news-meta">
                                <span><?= e($categories[$spotlight['kategori'] ?? ''] ?? 'Berita') ?></span>
                                <time datetime="<?= e(substr($spotlight['created_at'], 0, 10)) ?>"><?= e(format_date($spotlight['created_at'], 'j F Y')) ?></time>
                                <?php if ($spotlight['is_demo']): ?><span class="news-demo">Contoh berita</span><?php endif; ?>
                            </p>
                            <h3 id="news-headline"><?= e($spotlight['judul']) ?></h3>
                            <p><?= e(newsSummary($spotlight, 220)) ?></p>
                            <span class="news-read">Baca berita <span aria-hidden="true">→</span></span>
                        </div>
                    </a>
                </article>
            </section>
        <?php endif; ?>

        <section class="news-latest" aria-labelledby="news-latest-title">
            <div class="news-results-heading">
                <h2 id="news-latest-title"><?= e($search !== '' ? 'Hasil Pencarian' : ($categories[$category] ?? 'Berita Terbaru')) ?></h2>
                <search>
                    <form class="news-search" method="get" action="<?= e(base_url('/berita')) ?>">
                        <?php if ($category !== ''): ?><input type="hidden" name="kategori" value="<?= e($category) ?>"><?php endif; ?>
                        <label class="sr-only" for="news-query">Cari judul atau ringkasan berita</label>
                        <input type="search" id="news-query" name="q" value="<?= e($search) ?>" placeholder="Cari berita">
                        <button type="submit">Cari</button>
                    </form>
                </search>
            </div>

            <?php if (count($categoryLinks) > 1 || $category !== ''): ?>
                <nav class="news-filters" aria-label="Kategori berita">
                    <a href="<?= e($newsIndexUrl('', $search)) ?>"<?= $category === '' ? ' aria-current="page"' : '' ?>>Semua</a>
                    <?php foreach ($categoryLinks as $key => $label): ?>
                        <a href="<?= e($newsIndexUrl($key, $search)) ?>"<?= $category === $key ? ' aria-current="page"' : '' ?>><?= e($label) ?></a>
                    <?php endforeach; ?>
                </nav>
            <?php endif; ?>

            <?php if ($items): ?>
                <ul class="news-list" role="list">
                    <?php foreach ($items as $article): ?>
                        <?php $cover = newsCoverUrl($article['gambar']); ?>
                        <li>
                            <article>
                                <a class="news-row" href="<?= e(newsArticleUrl($article['slug'])) ?>"
                                   aria-labelledby="news-item-<?= (int) $article['id'] ?>">
                                    <div>
                                        <p class="news-meta">
                                            <span><?= e($categories[$article['kategori'] ?? ''] ?? 'Berita') ?></span>
                                            <time datetime="<?= e(substr($article['created_at'], 0, 10)) ?>"><?= e(format_date($article['created_at'], 'j F Y')) ?></time>
                                            <?php if ($article['is_demo']): ?><span class="news-demo">Contoh berita</span><?php endif; ?>
                                        </p>
                                        <h3 id="news-item-<?= (int) $article['id'] ?>"><?= e($article['judul']) ?></h3>
                                        <p class="news-row-summary"><?= e(newsSummary($article)) ?></p>
                                    </div>
                                    <?php if ($cover): ?>
                                        <img src="<?= e($cover) ?>" alt="" width="208" height="132" loading="lazy" decoding="async">
                                    <?php endif; ?>
                                    <span class="news-row-arrow" aria-hidden="true">→</span>
                                </a>
                            </article>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php else: ?>
                <p class="news-empty"><?= $unfiltered ? 'Belum ada berita lain.' : 'Tidak ada berita yang cocok.' ?>
                    <?php if (!$unfiltered): ?><a href="<?= e(base_url('/berita')) ?>">Lihat semua berita</a><?php endif; ?>
                </p>
            <?php endif; ?>

            <?php if ($totalPages > 1): ?>
                <nav class="news-pages" aria-label="Halaman berita">
                    <?php if ($page > 1): ?><a href="<?= e($newsIndexUrl($category, $search, $page - 1)) ?>" rel="prev">Sebelumnya</a><?php endif; ?>
                    <span>Halaman <?= $page ?> dari <?= $totalPages ?></span>
                    <?php if ($page < $totalPages): ?><a href="<?= e($newsIndexUrl($category, $search, $page + 1)) ?>" rel="next">Berikutnya</a><?php endif; ?>
                </nav>
            <?php endif; ?>
        </section>
    </div>
</div>
<?php require_once __DIR__ . '/../../templates/footer.php'; ?>
