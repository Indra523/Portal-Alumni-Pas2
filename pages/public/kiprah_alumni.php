<?php

require_once __DIR__ . '/../../lib/spotlights.php';

$pageTitle = 'Kiprah Alumni';
$jurusan = trim((string) filter_input(INPUT_GET, 'jurusan'));
if (!isset(SPOTLIGHT_PROGRAM_FILTERS[$jurusan])) {
    $jurusan = '';
}
$search = trim((string) filter_input(INPUT_GET, 'q'));
if (mb_strlen($search, 'UTF-8') > 120) {
    $search = mb_substr($search, 0, 120, 'UTF-8');
}

$tableReady = spotlightTableAvailable();
$totalPublished = $tableReady ? spotlightFilteredCount('', '') : 0;
$total = $tableReady ? spotlightFilteredCount($jurusan, $search) : 0;
$perPage = 12;
$lastPage = max(1, (int) ceil($total / $perPage));
$requestedPage = filter_var($_GET['page'] ?? 1, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$page = min($lastPage, $requestedPage ?: 1);
$offset = ($page - 1) * $perPage;
$spotlights = $total > 0 ? spotlightFilteredList($jurusan, $search, $perPage, $offset) : [];

$unfiltered = $jurusan === '' && $search === '' && $page === 1;
$heroSlides = [];
$sideSpotlights = [];
$featuredTotal = 0;
if ($unfiltered && $tableReady) {
    $heroSlides = spotlightPublishedList(4, 0, false);
    $featuredTotal = (int) db()->count("SELECT COUNT(*) FROM alumni_spotlights WHERE status = 'published' AND featured = 1");
    $heroIds = array_map(static fn(array $r): int => (int) $r['id'], $heroSlides);
    if (count($heroSlides) > 1) {
        $sideSpotlights = array_slice($heroSlides, 1, 2);
    }
    if (count($sideSpotlights) < 2 && $totalPublished > count($heroIds)) {
        $more = spotlightFilteredList('', '', 2, 0);
        foreach ($more as $row) {
            if (count($sideSpotlights) >= 2) break;
            if (!in_array((int) $row['id'], array_map(static fn(array $s): int => (int) $s['id'], $sideSpotlights), true)) {
                $sideSpotlights[] = $row;
            }
        }
    }
}

$kiprahUrl = static function (string $jur, string $q, int $p = 1): string {
    $query = [];
    if ($jur !== '') $query['jurusan'] = $jur;
    if ($q !== '') $query['q'] = $q;
    if ($p > 1) $query['page'] = $p;
    return base_url('/kiprah-alumni' . ($query ? '?' . http_build_query($query) : ''));
};

require_once __DIR__ . '/../../templates/header.php';
?>
<div class="kiprah-editorial">
    <header class="kiprah-masthead">
        <div class="kiprah-wrap">
            <div class="kiprah-mast-top">
                <div>
                    <h1 id="kiprah-title">Kiprah Alumni</h1>
                    <p>Jejak karier, karya nyata, dan kisah inspiratif lulusan SMK Pasundan 2 Bandung lintas angkatan.</p>
                </div>
                <search>
                    <form class="kiprah-search" method="get" action="<?= e(base_url('/kiprah-alumni')) ?>">
                        <?php if ($jurusan !== ''): ?><input type="hidden" name="jurusan" value="<?= e($jurusan) ?>"><?php endif; ?>
                        <label class="sr-only" for="kiprah-query">Cari nama alumni, bidang, atau kisah</label>
                        <input type="search" id="kiprah-query" name="q" value="<?= e($search) ?>" placeholder="Cari nama alumni, bidang, atau kisah...">
                        <button type="submit">Cari</button>
                    </form>
                </search>
            </div>

            <nav class="kiprah-filters" aria-label="Filter berdasarkan jurusan">
                <a href="<?= e($kiprahUrl('', $search)) ?>"<?= $jurusan === '' ? ' aria-current="page"' : '' ?>>Semua Jurusan</a>
                <?php foreach (SPOTLIGHT_PROGRAM_FILTERS as $key => $meta): ?>
                    <a href="<?= e($kiprahUrl($key, $search)) ?>"<?= $jurusan === $key ? ' aria-current="page"' : '' ?>><?= e($meta['short']) ?></a>
                <?php endforeach; ?>
            </nav>
        </div>
    </header>

    <div class="kiprah-wrap kiprah-main">
        <?php if ($unfiltered && $heroSlides): ?>
            <?php $slideCount = count($heroSlides); ?>
            <section class="kiprah-bento" aria-label="Sorotan Kisah Alumni">
                <section class="kiprah-carousel" data-kiprah-carousel aria-roledescription="carousel" aria-label="Sorotan Alumni Utama">
                    <div class="kiprah-track" tabindex="0" role="group" aria-label="Daftar sorotan alumni">
                        <?php foreach ($heroSlides as $idx => $slide): ?>
                            <?php
                            $slidePhoto = spotlightPhotoUrl($slide['photo'] ?? null, (string) $slide['slug']);
                            $slideMeta = array_filter([
                                trim((string) ($slide['program'] ?? '')),
                                !empty($slide['graduation_year']) ? 'Lulus ' . (int) $slide['graduation_year'] : '',
                                trim((string) ($slide['field'] ?? '')),
                            ]);
                            ?>
                            <article class="kiprah-slide" role="group" aria-roledescription="slide"
                                     aria-label="<?= ($idx + 1) ?> dari <?= $slideCount ?>"
                                     data-marker-name="<?= e((string) $slide['name']) ?>">
                                <div class="kiprah-slide-media">
                                    <?php if ($slidePhoto): ?>
                                        <img src="<?= e($slidePhoto) ?>" alt="<?= e('Potret ' . $slide['name']) ?>"
                                             width="960" height="640"
                                             <?= $idx === 0 ? 'fetchpriority="high"' : 'fetchpriority="low" decoding="async"' ?>>
                                    <?php endif; ?>
                                </div>
                                <div class="kiprah-slide-body">
                                    <div>
                                        <div class="kiprah-slide-top">
                                            <span class="kiprah-star-badge">&#9733; <?= !empty($slide['featured']) ? 'Sorotan Alumni' : 'Kisah Pilihan' ?></span>
                                            <span class="kiprah-counter" data-carousel-counter>Slide 1 / <?= $slideCount ?></span>
                                        </div>
                                        <h2>
                                            <a href="<?= e(spotlightDetailUrl($slide['slug'])) ?>">
                                                <?= e($slide['name']) ?> &mdash; <?= e($slide['headline']) ?>
                                            </a>
                                        </h2>
                                        <?php if ($slideMeta): ?>
                                            <p class="kiprah-slide-meta"><?= e(implode(' · ', $slideMeta)) ?></p>
                                        <?php endif; ?>
                                        <p class="kiprah-slide-quote">&ldquo;<?= e($slide['summary']) ?>&rdquo;</p>
                                    </div>
                                    <a class="kiprah-slide-cta" href="<?= e(spotlightDetailUrl($slide['slug'])) ?>">
                                        Baca Kisah Lengkap <span aria-hidden="true">&rarr;</span>
                                    </a>
                                </div>
                            </article>
                        <?php endforeach; ?>
                    </div>
                    <p class="sr-only" role="status" aria-live="polite" data-carousel-status></p>
                    <div class="kiprah-carousel-controls">
                        <nav class="kiprah-dots" aria-label="Pilih sorotan alumni"></nav>
                        <div class="kiprah-arrows">
                            <button type="button" class="kiprah-arrow" data-direction="previous" aria-label="Sorotan sebelumnya">&lsaquo;</button>
                            <button type="button" class="kiprah-arrow" data-direction="next" aria-label="Sorotan berikutnya">&rsaquo;</button>
                        </div>
                    </div>
                </section>

                <aside class="kiprah-side" aria-label="Ringkasan dan sorotan lainnya">
                    <div class="kiprah-stats">
                        <div class="kiprah-stat-box">
                            <strong><?= number_format($totalPublished, 0, ',', '.') ?></strong>
                            <span>Kisah Terbit</span>
                        </div>
                        <div class="kiprah-stat-box">
                            <strong><?= count(SPOTLIGHT_OFFICIAL_PROGRAMS) ?></strong>
                            <span>Jurusan Vokasi</span>
                        </div>
                        <div class="kiprah-stat-box">
                            <strong><?= number_format($featuredTotal, 0, ',', '.') ?></strong>
                            <span>Sorotan Utama</span>
                        </div>
                    </div>
                    <?php if ($sideSpotlights): ?>
                        <div class="kiprah-side-panel">
                            <div class="kiprah-side-head">
                                <h2>Sorotan Lainnya</h2>
                                <span><?= count($sideSpotlights) ?> Profil</span>
                            </div>
                            <?php foreach ($sideSpotlights as $side): ?>
                                <?php $sidePhoto = spotlightPhotoUrl($side['photo'] ?? null, (string) $side['slug']); ?>
                                <a class="kiprah-side-item" href="<?= e(spotlightDetailUrl($side['slug'])) ?>">
                                    <?php if ($sidePhoto): ?>
                                        <img src="<?= e($sidePhoto) ?>" alt="" width="104" height="104" loading="lazy" decoding="async">
                                    <?php endif; ?>
                                    <div class="min-w-0">
                                        <strong><?= e($side['name']) ?></strong>
                                        <small>
                                            <?= e($side['program']) ?>
                                            <?= !empty($side['graduation_year']) ? ' · ' . (int) $side['graduation_year'] : '' ?>
                                            <?= !empty($side['field']) ? ' · ' . e($side['field']) : '' ?>
                                        </small>
                                    </div>
                                </a>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </aside>
            </section>
        <?php endif; ?>

        <section aria-labelledby="daftar-kiprah">
            <div class="kiprah-section-head">
                <h2 id="daftar-kiprah">
                    <?php if ($search !== ''): ?>
                        Hasil Pencarian: &ldquo;<?= e($search) ?>&rdquo;
                    <?php elseif ($jurusan !== ''): ?>
                        Kiprah Jurusan <?= e(SPOTLIGHT_PROGRAM_FILTERS[$jurusan]['short']) ?>
                    <?php else: ?>
                        Profil &amp; Kisah Alumni
                    <?php endif; ?>
                </h2>
                <span>Menampilkan <?= number_format($total, 0, ',', '.') ?> profil terbit</span>
            </div>

            <?php if ($spotlights): ?>
                <ul class="grid items-stretch gap-5 sm:grid-cols-2 lg:grid-cols-3">
                    <?php foreach ($spotlights as $spotlight): ?>
                        <?php require __DIR__ . '/../../templates/spotlight_card.php'; ?>
                    <?php endforeach; ?>
                </ul>
                <?php if ($lastPage > 1): ?>
                    <nav class="mt-8 flex flex-wrap items-center justify-center gap-4 text-sm" aria-label="Halaman Kiprah Alumni">
                        <?php if ($page > 1): ?>
                            <a href="<?= e($kiprahUrl($jurusan, $search, $page - 1)) ?>" class="rounded-lg border border-slate-200 bg-white px-4 py-2 font-bold text-primary-700 hover:bg-blue-50">Sebelumnya</a>
                        <?php endif; ?>
                        <span class="font-semibold text-slate-600">Halaman <?= $page ?> dari <?= $lastPage ?></span>
                        <?php if ($page < $lastPage): ?>
                            <a href="<?= e($kiprahUrl($jurusan, $search, $page + 1)) ?>" class="rounded-lg border border-slate-200 bg-white px-4 py-2 font-bold text-primary-700 hover:bg-blue-50">Berikutnya</a>
                        <?php endif; ?>
                    </nav>
                <?php endif; ?>
            <?php else: ?>
                <div class="rounded-2xl border border-slate-200 bg-white p-8 text-center">
                    <p class="text-base font-bold text-slate-800">Belum ada profil kiprah yang sesuai filter.</p>
                    <?php if ($jurusan !== '' || $search !== ''): ?>
                        <a href="<?= e(base_url('/kiprah-alumni')) ?>" class="mt-3 inline-flex rounded-xl bg-primary-700 px-4 py-2 text-sm font-bold text-white hover:bg-primary-800">Lihat Semua Kisah</a>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        </section>
    </div>
</div>
<?php require_once __DIR__ . '/../../templates/footer.php'; ?>
