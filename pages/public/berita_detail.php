<?php

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../lib/news.php';
require_once __DIR__ . '/../../lib/news_content.php';
require_once __DIR__ . '/../../lib/comments.php';

$db = db();
$slug = trim((string) filter_input(INPUT_GET, 'slug'));
$preview = filter_input(INPUT_GET, 'preview') === '1' && getUserRole() === 'admin';
$publication = $preview ? '' : " AND status = 'published'";
$news = $db->selectOne("SELECT * FROM berita WHERE slug = ?$publication", [$slug]);
if (!$news) {
    redirect('/berita');
}

if ($preview) {
    header('Cache-Control: private, no-store');
    header('X-Robots-Tag: noindex, nofollow');
} else {
    $db->update('UPDATE berita SET views = views + 1 WHERE id = ?', [$news['id']]);
}

$pageTitle = $news['judul'];
$category = $news['kategori'] ?? '';
$cover = newsCoverUrl($news['gambar']);
$excerpt = newsText((string) $news['excerpt']);
$articleText = (string) $news['konten'];
$minutes = max(1, (int) ceil(preg_match_all('/\S+/u', newsText($articleText)) / 200));
$related = $category !== '' && !$preview ? $db->select(
    "SELECT id, slug, judul, is_demo FROM berita
     WHERE status = 'published' AND kategori = ? AND id <> ?
     ORDER BY created_at DESC, id DESC LIMIT 3",
    [$category, $news['id']]
) : [];
$shareUrl = newsArticleUrl($news['slug']);
$commentTargetType = 'berita';
$commentTargetId = (int) $news['id'];
$commentReturnUrl = '/berita/detail?slug=' . rawurlencode($news['slug']) . '#komentar';
$commentState = $preview ? ['error' => null, 'old_isi' => '', 'old_parent_id' => 0] : handleCommentRequest($commentTargetType, $commentTargetId, $commentReturnUrl, $news['judul']);
$commentsData = $preview ? ['items' => [], 'visible_count' => 0, 'total_count' => 0] : fetchComments($commentTargetType, $commentTargetId, isAdmin());

require_once __DIR__ . '/../../templates/header.php';
?>
<div class="news-editorial">
    <div class="news-wrap news-article-wrap">
        <nav class="news-article-nav" aria-label="Navigasi artikel">
            <a href="<?= e(base_url('/berita')) ?>">← Semua berita</a>
            <?php if ($preview): ?>
                <a href="<?= e(base_url('/admin/berita/edit?id=' . (int) $news['id'])) ?>">Kembali ke editor</a>
            <?php endif; ?>
        </nav>

        <article class="news-article">
            <header>
                <p class="news-meta">
                    <span><?= e(newsCategories()[$category] ?? 'Berita') ?></span>
                    <time datetime="<?= e(substr($news['created_at'], 0, 10)) ?>"><?= e(format_date($news['created_at'], 'j F Y')) ?></time>
                    <span><?= $minutes ?> menit baca</span>
                    <?php if ($news['is_demo']): ?><span class="news-demo">Contoh berita</span><?php endif; ?>
                    <?php if ($preview): ?><span class="news-demo">Pratinjau admin</span><?php endif; ?>
                </p>
                <h1><?= e($news['judul']) ?></h1>
                <?php if ($excerpt !== ''): ?><p class="news-article-lead"><?= e($excerpt) ?></p><?php endif; ?>
            </header>

            <?php if ($cover): ?>
                <img class="news-article-cover" src="<?= e($cover) ?>" alt=""
                     width="900" height="575" fetchpriority="high">
            <?php endif; ?>

            <div class="news-prose">
                <?= newsBodyHtml($articleText) ?>
            </div>

            <?php if (!$preview): ?>
                <nav class="news-share" aria-label="Bagikan berita">
                    <span>Bagikan</span>
                    <a href="https://wa.me/?text=<?= rawurlencode($news['judul'] . ' ' . $shareUrl) ?>">WhatsApp</a>
                    <a href="https://www.facebook.com/sharer/sharer.php?u=<?= rawurlencode($shareUrl) ?>">Facebook</a>
                    <a href="https://twitter.com/intent/tweet?text=<?= rawurlencode($news['judul']) ?>&amp;url=<?= rawurlencode($shareUrl) ?>">X</a>
                </nav>
            <?php endif; ?>
        </article>

        <?php if (!$preview): ?>
            <?php require __DIR__ . '/../../templates/comments_section.php'; ?>
        <?php endif; ?>

        <?php if ($related): ?>
            <section class="news-related" aria-labelledby="news-related-title">
                <h2 id="news-related-title">Baca juga</h2>
                <ul role="list">
                    <?php foreach ($related as $item): ?>
                        <li>
                            <a href="<?= e(newsArticleUrl($item['slug'])) ?>">
                                <?= e($item['judul']) ?>
                                <?php if ($item['is_demo']): ?><span class="news-demo">Contoh berita</span><?php endif; ?>
                            </a>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </section>
        <?php endif; ?>
    </div>
</div>
<?php require_once __DIR__ . '/../../templates/footer.php'; ?>
