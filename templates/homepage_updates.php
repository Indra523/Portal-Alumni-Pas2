<section class="home-career" aria-labelledby="status-karier">
    <div class="portal-home-container home-career-layout">
        <div>
            <h2 id="status-karier" class="portal-home-heading">Status Karier Alumni</h2>
            <?php if ($profileStatusCount > 0): ?>
                <p class="home-update-description">Berdasarkan profil dari akun alumni aktif yang mencantumkan status karier.</p>
                <p class="home-career-total">
                    <strong><?= number_format($profileStatusCount, 0, ',', '.') ?></strong>
                    <span>profil alumni</span>
                </p>
            <?php else: ?>
                <p class="home-update-description">Belum ada profil alumni aktif yang mencantumkan status karier.</p>
            <?php endif; ?>
        </div>

        <?php if ($profileStatusCount > 0): ?>
            <ul class="home-career-breakdown" role="list" aria-label="Rincian status karier">
                <?php foreach ($careerStatuses as $status): ?>
                    <?php $percentage = (int) round(100 * $status['count'] / $profileStatusCount); ?>
                    <li class="home-career-row">
                        <div class="home-career-row-heading">
                            <span><?= e($status['label']) ?></span>
                            <span class="home-career-count"><?= number_format($status['count'], 0, ',', '.') ?> alumni <strong>(<?= $percentage ?>%)</strong></span>
                        </div>
                        <div class="home-career-track" aria-hidden="true">
                            <span style="width: <?= $percentage ?>%; background-color: <?= e($status['color']) ?>"></span>
                        </div>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </div>
</section>

<section class="home-news" aria-labelledby="berita-sekolah">
    <div class="portal-home-container">
        <div class="home-news-heading">
            <div>
                <h2 id="berita-sekolah" class="portal-home-heading">Berita Sekolah</h2>
                <p class="home-update-description">Kabar dan pengumuman untuk alumni SMK Pasundan 2 Bandung.</p>
            </div>
            <a href="<?= e(base_url('/berita')) ?>" class="portal-home-button portal-home-button-outline">
                Lihat Semua Berita
                <svg aria-hidden="true" class="home-news-arrow" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 12h15m-6-6 6 6-6 6"/></svg>
            </a>
        </div>
        <?php if ($recentNews): ?>
            <?php $newsLabels = newsCategories(); ?>
            <ol class="home-news-list" role="list">
                <?php foreach ($recentNews as $news): ?>
                    <?php
                    $id = (int) $news['id'];
                    $label = $newsLabels[$news['kategori'] ?? ''] ?? 'Berita';
                    $publishedDate = substr((string) ($news['created_at'] ?? ''), 0, 10);
                    $summary = trim(strip_tags($news['excerpt'] ?? '')) ?: trim(strip_tags($news['konten'] ?? ''));
                    $image = (string) ($news['gambar'] ?? '');
                    $hasImage = preg_match('/\A[a-zA-Z0-9][a-zA-Z0-9._-]*\.(?:png|jpe?g|webp|gif)\z/i', $image)
                        && is_file(__DIR__ . '/../uploads/berita/' . $image);
                    ?>
                    <li>
                        <article>
                            <a class="home-news-row<?= $hasImage ? ' home-news-row-with-image' : '' ?>"
                               href="<?= e(base_url('/berita/detail?slug=' . rawurlencode($news['slug']))) ?>"
                               aria-labelledby="home-news-<?= $id ?>">
                                <div class="home-news-meta">
                                    <span><?= e($label) ?></span>
                                    <?php if ($publishedDate !== ''): ?>
                                        <time datetime="<?= e($publishedDate) ?>"><?= e(format_date($publishedDate)) ?></time>
                                    <?php endif; ?>
                                </div>
                                <div class="home-news-copy">
                                    <h3 id="home-news-<?= $id ?>"><?= e($news['judul']) ?></h3>
                                    <?php if ($summary !== ''): ?>
                                        <p><?= e(truncate($summary, 175)) ?></p>
                                    <?php endif; ?>
                                </div>
                                <?php if ($hasImage): ?>
                                    <img src="<?= e(base_url('/uploads/berita/' . rawurlencode($image))) ?>"
                                         alt="" width="160" height="100" loading="lazy" decoding="async">
                                <?php endif; ?>
                                <svg aria-hidden="true" class="home-news-arrow home-news-row-arrow" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 12h15m-6-6 6 6-6 6"/></svg>
                            </a>
                        </article>
                    </li>
                <?php endforeach; ?>
            </ol>
        <?php else: ?>
            <p class="home-news-empty">Belum ada berita yang dipublikasikan.</p>
        <?php endif; ?>
    </div>
</section>
