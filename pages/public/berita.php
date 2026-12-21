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

$unfiltered = $category === '' && $search === '';
$heroSlides = [];
$sideArticles = [];
$excludeIds = [];

if ($unfiltered) {
    // Opsi 1: Slider selalu diisi hingga 4 slide (prioritas is_featured = 1, sisa slot diisi terbit terbaru)
    $heroSlides = $db->select(
        "SELECT * FROM berita WHERE status = 'published'
         ORDER BY is_featured DESC, created_at DESC, id DESC LIMIT 4"
    );
    $heroIds = array_map(static fn (array $r): int => (int) $r['id'], $heroSlides);

    // Panel kanan "Sorotan & Terbaru" diisi 4 berita terbaru berikutnya (atau fallback agar tetap penuh jika artikel masih sedikit)
    if ($heroIds) {
        $ph = implode(',', array_fill(0, count($heroIds), '?'));
        $sideArticles = $db->select(
            "SELECT * FROM berita WHERE status = 'published' AND id NOT IN ($ph)
             ORDER BY created_at DESC, id DESC LIMIT 4",
            $heroIds
        );
    }
    if (count($sideArticles) < 4) {
        $sideHave = array_map(static fn (array $r): int => (int) $r['id'], $sideArticles);
        $skip = array_merge($heroIds ? [$heroIds[0]] : [], $sideHave);
        $phSkip = $skip ? implode(',', array_fill(0, count($skip), '?')) : '';
        $extraSql = $skip ? " AND id NOT IN ($phSkip)" : '';
        $needed = 4 - count($sideArticles);
        $more = $db->select(
            "SELECT * FROM berita WHERE status = 'published' $extraSql
             ORDER BY created_at DESC, id DESC LIMIT ?",
            [...$skip, $needed]
        );
        $sideArticles = array_merge($sideArticles, $more);
    }

    $excludeIds = $heroIds;
}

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
if ($excludeIds) {
    $phEx = implode(',', array_fill(0, count($excludeIds), '?'));
    $where .= " AND id NOT IN ($phEx)";
    array_push($params, ...$excludeIds);
}

$perPage = 9;
$total = (int) $db->count("SELECT COUNT(*) FROM berita $where", $params);
$totalPages = max(1, (int) ceil($total / $perPage));
$page = min($totalPages, max(1, (int) filter_input(INPUT_GET, 'page')));
$items = $db->select(
    "SELECT * FROM berita $where ORDER BY created_at DESC, id DESC LIMIT ? OFFSET ?",
    [...$params, $perPage, ($page - 1) * $perPage]
);

$newsIndexUrl = static function (string $cat, string $q, int $p = 1): string {
    $query = [];
    if ($cat !== '') $query['kategori'] = $cat;
    if ($q !== '') $query['q'] = $q;
    if ($p > 1) $query['page'] = $p;
    return base_url('/berita' . ($query ? '?' . http_build_query($query) : ''));
};

require_once __DIR__ . '/../../templates/header.php';
?>
<div class="news-editorial">
    <header class="news-masthead">
        <div class="news-wrap">
            <div class="news-mast-top">
                <div>
                    <h1>Berita &amp; Agenda</h1>
                    <p>Kabar sekolah, peluang karier BKK, dan kisah alumni SMK Pasundan 2 Bandung.</p>
                </div>
                <search>
                    <form class="news-search" method="get" action="<?= e(base_url('/berita')) ?>">
                        <?php if ($category !== ''): ?><input type="hidden" name="kategori" value="<?= e($category) ?>"><?php endif; ?>
                        <label class="sr-only" for="news-query">Cari judul atau ringkasan berita</label>
                        <input type="search" id="news-query" name="q" value="<?= e($search) ?>" placeholder="Cari judul atau ringkasan berita...">
                        <button type="submit">Cari</button>
                    </form>
                </search>
            </div>

            <?php if (count($categoryLinks) > 1 || $category !== ''): ?>
                <nav class="news-filters" aria-label="Kategori berita">
                    <a href="<?= e($newsIndexUrl('', $search)) ?>"<?= $category === '' ? ' aria-current="page"' : '' ?>>Semua Berita</a>
                    <?php foreach ($categoryLinks as $key => $label): ?>
                        <a href="<?= e($newsIndexUrl($key, $search)) ?>"<?= $category === $key ? ' aria-current="page"' : '' ?>><?= e($label) ?></a>
                    <?php endforeach; ?>
                </nav>
            <?php endif; ?>
        </div>
    </header>

    <div class="news-wrap news-index">
        <?php if ($unfiltered && $page === 1 && $heroSlides): ?>
            <?php $slideCount = count($heroSlides); ?>
            <section class="news-msn-hero" aria-label="Berita Utama dan Terbaru">
                <!-- Kolom Kiri: Slider Highlight ala MSN -->
                <section class="news-msn-carousel" data-news-carousel aria-roledescription="carousel" aria-label="Sorotan Berita Utama">
                    <div class="news-msn-topbar">
                        <span class="news-msn-badge">&#9733; Sorotan Utama</span>
                        <span class="news-msn-counter" data-carousel-counter>Slide 1 / <?= $slideCount ?></span>
                    </div>

                    <button type="button" class="news-msn-arrow prev" data-direction="previous" aria-label="Slide berita sebelumnya">&#8249;</button>
                    <button type="button" class="news-msn-arrow next" data-direction="next" aria-label="Slide berita berikutnya">&#8250;</button>

                    <div class="news-msn-track" tabindex="0" role="group" aria-label="Daftar sorotan berita">
                        <?php foreach ($heroSlides as $idx => $slide): ?>
                            <?php
                            $slideCover = newsCoverUrl($slide['gambar']);
                            $catLabel = $categories[$slide['kategori'] ?? ''] ?? 'Berita';
                            $slideNum = $idx + 1;
                            ?>
                            <article class="news-msn-slide<?= $slideCover ? '' : ' is-no-cover' ?>"
                                     role="group" aria-roledescription="slide"
                                     aria-label="<?= $slideNum ?> dari <?= $slideCount ?>"
                                     data-marker-name="Slide <?= $slideNum ?>: <?= e(truncate((string) $slide['judul'], 45)) ?>">
                                <?php if ($slideCover): ?>
                                    <img class="news-msn-cover" src="<?= e($slideCover) ?>" alt=""
                                         width="960" height="540"
                                         <?= $idx === 0 ? 'fetchpriority="high"' : 'fetchpriority="low" loading="lazy"' ?>>
                                <?php endif; ?>
                                <div class="news-msn-scrim" aria-hidden="true"></div>
                                <div class="news-msn-slide-copy">
                                    <p class="news-msn-meta">
                                        <span><?= e($catLabel) ?></span>
                                        <span aria-hidden="true">&bull;</span>
                                        <time datetime="<?= e(substr($slide['created_at'], 0, 10)) ?>"><?= e(format_date($slide['created_at'], 'j F Y')) ?></time>
                                        <?php if (!empty($slide['is_demo'])): ?><span class="news-demo-badge">Berita Demo</span><?php endif; ?>
                                    </p>
                                    <h3>
                                        <a href="<?= e(newsArticleUrl($slide['slug'])) ?>" class="news-msn-slide-link">
                                            <?= e($slide['judul']) ?>
                                        </a>
                                    </h3>
                                    <p class="news-msn-summary"><?= e(newsSummary($slide, 170)) ?></p>
                                    <span class="news-msn-cta" aria-hidden="true">Baca selengkapnya &rarr;</span>
                                </div>
                            </article>
                        <?php endforeach; ?>
                    </div>

                    <p class="sr-only" role="status" aria-live="polite" data-carousel-status></p>
                    <nav class="news-msn-dots" aria-label="Pilih slide sorotan"></nav>
                </section>

                <!-- Kolom Kanan: Berita Terbaru & Pilihan -->
                <aside class="news-msn-side" aria-labelledby="news-side-heading">
                    <div class="news-msn-side-head">
                        <h2 id="news-side-heading">Sorotan &amp; Terbaru</h2>
                        <span><?= count($sideArticles) ?> Pilihan</span>
                    </div>
                    <div class="news-msn-side-list">
                        <?php foreach ($sideArticles as $sideItem): ?>
                            <?php $sideCover = newsCoverUrl($sideItem['gambar']); ?>
                            <a class="news-msn-side-item<?= $sideCover ? '' : ' no-thumb' ?>" href="<?= e(newsArticleUrl($sideItem['slug'])) ?>">
                                <div class="min-w-0">
                                    <span class="news-msn-side-cat"><?= e($categories[$sideItem['kategori'] ?? ''] ?? 'Berita') ?></span>
                                    <h3><?= e($sideItem['judul']) ?></h3>
                                    <time class="news-msn-side-time" datetime="<?= e(substr($sideItem['created_at'], 0, 10)) ?>"><?= e(format_date($sideItem['created_at'], 'j F Y')) ?></time>
                                </div>
                                <?php if ($sideCover): ?>
                                    <img src="<?= e($sideCover) ?>" alt="" width="176" height="128" loading="lazy">
                                <?php endif; ?>
                            </a>
                        <?php endforeach; ?>
                    </div>
                </aside>
            </section>
        <?php endif; ?>

        <section class="news-latest" aria-labelledby="news-latest-title">
            <div class="news-results-heading">
                <h2 id="news-latest-title">
                    <?= e($search !== '' ? 'Hasil Pencarian: "' . $search . '"' : ($category !== '' ? ($categories[$category] ?? 'Berita') : 'Berita Terbaru Lainnya')) ?>
                </h2>
                <span class="news-total-count"><?= number_format($total, 0, ',', '.') ?> artikel tersedia</span>
            </div>

            <?php if ($items): ?>
                <div class="news-grid">
                    <?php foreach ($items as $article): ?>
                        <?php $cover = newsCoverUrl($article['gambar']); ?>
                        <article class="news-card">
                            <a class="news-card-link" href="<?= e(newsArticleUrl($article['slug'])) ?>">
                                <div class="news-card-media<?= $cover ? '' : ' is-fallback' ?>">
                                    <?php if ($cover): ?>
                                        <img src="<?= e($cover) ?>" alt="" width="640" height="360" loading="lazy">
                                    <?php else: ?>
                                        <span><?= e($categories[$article['kategori'] ?? ''] ?? 'Berita') ?></span>
                                    <?php endif; ?>
                                </div>
                                <div class="news-card-body">
                                    <p class="news-card-meta">
                                        <strong><?= e($categories[$article['kategori'] ?? ''] ?? 'Berita') ?></strong>
                                        <time datetime="<?= e(substr($article['created_at'], 0, 10)) ?>"><?= e(format_date($article['created_at'], 'j M Y')) ?></time>
                                    </p>
                                    <h3><?= e($article['judul']) ?></h3>
                                    <p class="news-card-summary"><?= e(newsSummary($article, 125)) ?></p>
                                </div>
                            </a>
                        </article>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <p class="news-empty">
                    <?= $search !== '' || $category !== ''
                        ? 'Tidak ada berita yang sesuai filter.'
                        : 'Seluruh berita terbit saat ini sudah tampil pada area sorotan di atas.' ?>
                    <?php if ($search !== '' || $category !== ''): ?>
                        <a href="<?= e(base_url('/berita')) ?>">Lihat semua berita</a>
                    <?php endif; ?>
                </p>
            <?php endif; ?>

            <?php if ($totalPages > 1): ?>
                <nav class="news-pages" aria-label="Halaman daftar berita">
                    <?php if ($page > 1): ?><a href="<?= e($newsIndexUrl($category, $search, $page - 1)) ?>">Sebelumnya</a><?php endif; ?>
                    <span>Halaman <?= $page ?> dari <?= $totalPages ?></span>
                    <?php if ($page < $totalPages): ?><a href="<?= e($newsIndexUrl($category, $search, $page + 1)) ?>">Berikutnya</a><?php endif; ?>
                </nav>
            <?php endif; ?>
        </section>
    </div>
</div>
<?php require_once __DIR__ . '/../../templates/footer.php'; ?>
