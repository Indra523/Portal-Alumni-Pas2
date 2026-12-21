<?php

require_once __DIR__ . '/../../lib/spotlights.php';

$spotlight = spotlightBySlug($_GET['slug'] ?? null);
if (!$spotlight) {
    http_response_code(404);
    $pageTitle = 'Profil kiprah tidak ditemukan';
    require __DIR__ . '/404.php';
    return;
}

$name = trim((string) $spotlight['name']);
$headline = trim((string) $spotlight['headline']);
$articleHeading = $name !== '' ? $name : ($headline !== '' ? $headline : 'Kiprah Alumni');
$pageTitle = ($headline !== '' ? $headline : $articleHeading) . ' | Kiprah Alumni';

$field = trim((string) $spotlight['field']);
$summary = trim((string) $spotlight['summary']);
$metadata = array_filter([
    trim((string) $spotlight['program']),
    !empty($spotlight['graduation_year']) ? 'Lulus ' . (int) $spotlight['graduation_year'] : '',
], static fn(string $value): bool => $value !== '');
$portrait = spotlightPhotoUrl($spotlight['photo'] ?? null, (string) $spotlight['slug']);
$portfolio = spotlightPortfolioUrl($spotlight['portfolio_url'] ?? null);

$story = trim((string) $spotlight['story']);
$paragraphs = $story === '' ? [] : (preg_split('/(?:\R[ \t]*){2,}/u', $story) ?: [$story]);
$achievements = spotlightAchievementsList($spotlight['achievements'] ?? '');
$readingMinutes = spotlightReadingMinutes($spotlight);
$relatedSpotlights = spotlightRelatedPublished((int) $spotlight['id'], 3);
$shareUrl = spotlightDetailUrl((string) $spotlight['slug']);
$waShareUrl = 'https://wa.me/?text=' . rawurlencode("Kisah Alumni SMK Pasundan 2 Bandung: {$articleHeading} — {$headline}\n{$shareUrl}");

require_once __DIR__ . '/../../templates/header.php';
?>
<div class="kiprah-detail-page overflow-x-clip bg-slate-50/70">
    <section class="border-b border-slate-200 bg-gradient-to-b from-blue-50/75 to-white">
        <div class="mx-auto max-w-7xl px-4 pb-10 pt-6 sm:px-6 lg:px-8">
            <nav aria-label="Jejak navigasi" class="mb-6">
                <ol class="flex flex-wrap items-center gap-x-2 gap-y-1 text-sm text-slate-600" role="list">
                    <li><a href="<?= e(base_url('/')) ?>" class="font-semibold text-slate-600 hover:text-primary-700 hover:underline">Beranda</a></li>
                    <li aria-hidden="true">/</li>
                    <li><a href="<?= e(base_url('/kiprah-alumni')) ?>" class="font-semibold text-primary-700 hover:underline">Kiprah Alumni</a></li>
                    <li aria-hidden="true">/</li>
                    <li aria-current="page" class="font-semibold text-slate-900"><?= e($articleHeading) ?></li>
                </ol>
            </nav>

            <header class="grid items-center gap-8<?= $portrait ? ' lg:grid-cols-[minmax(0,1.25fr)_minmax(0,.95fr)]' : '' ?>">
                <div class="min-w-0">
                    <div class="mb-3 flex flex-wrap items-center gap-2">
                        <?php if ($field !== ''): ?>
                            <span class="rounded-full bg-blue-100 px-3 py-1 text-xs font-extrabold text-blue-900"><?= e($field) ?></span>
                        <?php endif; ?>
                        <?php if ($metadata): ?>
                            <span class="rounded-full bg-slate-100 px-3 py-1 text-xs font-bold text-slate-700"><?= e(implode(' · ', $metadata)) ?></span>
                        <?php endif; ?>
                        <?php if (!empty($spotlight['is_demo'])): ?>
                            <span class="rounded-full bg-amber-100 px-3 py-1 text-xs font-bold text-amber-900">Profil demo</span>
                        <?php endif; ?>
                    </div>

                    <h1 class="break-words text-3xl font-extrabold tracking-tight text-slate-900 sm:text-5xl sm:leading-[1.08]">
                        <?= e($articleHeading) ?>
                    </h1>
                    <p class="mt-2 text-sm font-semibold text-slate-500">
                        Lulusan SMK Pasundan 2 Bandung &middot; Estimasi baca <?= $readingMinutes ?> menit
                    </p>

                    <?php if ($headline !== '' && $headline !== $articleHeading): ?>
                        <h2 class="mt-4 break-words text-xl font-extrabold leading-snug text-slate-900 sm:text-2xl">
                            <?= e($headline) ?>
                        </h2>
                    <?php endif; ?>

                    <?php if ($summary !== ''): ?>
                        <blockquote class="mt-4 rounded-2xl border border-blue-100 border-l-4 border-l-primary-700 bg-white p-4 text-base leading-relaxed text-slate-700 shadow-sm">
                            &ldquo;<?= e($summary) ?>&rdquo;
                        </blockquote>
                    <?php endif; ?>

                    <div class="mt-5 flex flex-wrap items-center gap-2.5">
                        <?php if ($portfolio): ?>
                            <a href="<?= e($portfolio) ?>" target="_blank" rel="noopener noreferrer"
                               class="inline-flex min-h-10 items-center gap-2 rounded-xl bg-primary-700 px-4 py-2 text-sm font-bold text-white shadow-sm hover:bg-primary-800">
                                Buka Portofolio <span aria-hidden="true">&#8599;</span>
                            </a>
                        <?php endif; ?>
                        <a href="<?= e($waShareUrl) ?>" target="_blank" rel="noopener noreferrer"
                           class="inline-flex min-h-10 items-center gap-2 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-2 text-sm font-bold text-emerald-800 hover:bg-emerald-100">
                            Bagikan ke WhatsApp
                        </a>
                        <span class="kiprah-copy-wrap max-w-full">
                            <button type="button" class="kiprah-copy-button inline-flex min-h-10 items-center gap-2 rounded-xl border border-slate-200 bg-white px-4 py-2 text-sm font-bold text-slate-700 hover:bg-slate-100"
                                    data-copy-url="<?= e($shareUrl) ?>">
                                Salin Tautan Kisah
                            </button>
                            <span class="kiprah-copy-tip" role="status"></span>
                        </span>
                    </div>
                </div>

                <?php if ($portrait): ?>
                    <figure class="min-w-0 overflow-hidden rounded-3xl border-4 border-white bg-slate-100 shadow-lg">
                        <img src="<?= e($portrait) ?>" alt="<?= e(($spotlight['is_demo'] ? 'Ilustrasi potret ' : 'Foto ') . $articleHeading) ?>"
                             width="960" height="640" class="aspect-[3/2] w-full object-cover object-[center_22%]" decoding="async" fetchpriority="high">
                    </figure>
                <?php endif; ?>
            </header>
        </div>
    </section>

    <div class="mx-auto max-w-7xl px-4 py-10 sm:px-6 lg:px-8">
        <?php if ($paragraphs || $achievements): ?>
            <div class="grid gap-8<?= $paragraphs && $achievements ? ' lg:grid-cols-[minmax(0,1.45fr)_minmax(0,1fr)]' : '' ?>">
                <?php if ($paragraphs): ?>
                    <section class="min-w-0 rounded-2xl border border-slate-200 bg-white p-6 shadow-sm sm:p-8" aria-labelledby="perjalanan">
                        <h2 id="perjalanan" class="text-2xl font-extrabold tracking-tight text-slate-900">Perjalanan Setelah Lulus</h2>
                        <div class="mt-4 space-y-5 text-base leading-[1.78] text-slate-700 sm:text-[1.0625rem]">
                            <?php foreach ($paragraphs as $paragraph): ?>
                                <p class="whitespace-pre-line break-words"><?= e($paragraph) ?></p>
                            <?php endforeach; ?>
                        </div>
                    </section>
                <?php endif; ?>

                <?php if ($achievements): ?>
                    <aside class="min-w-0 self-start rounded-2xl border border-slate-200 bg-white p-6 shadow-sm" aria-labelledby="prestasi">
                        <h2 id="prestasi" class="text-lg font-extrabold text-slate-900">Prestasi &amp; Karya Nyata</h2>
                        <ol class="mt-4 space-y-3" role="list">
                            <?php foreach ($achievements as $index => $achievement): ?>
                                <li class="flex items-start gap-3 rounded-xl border border-slate-100 bg-slate-50/80 p-3.5">
                                    <span class="grid h-7 w-7 shrink-0 place-items-center rounded-lg bg-blue-100 text-xs font-extrabold tabular-nums text-primary-700" aria-hidden="true">
                                        <?= str_pad((string) ($index + 1), 2, '0', STR_PAD_LEFT) ?>
                                    </span>
                                    <span class="min-w-0 break-words text-sm font-medium leading-relaxed text-slate-700"><?= e($achievement) ?></span>
                                </li>
                            <?php endforeach; ?>
                        </ol>
                    </aside>
                <?php endif; ?>
            </div>
        <?php endif; ?>

        <?php if ($relatedSpotlights): ?>
            <section class="mt-10 border-t border-slate-200 pt-8" aria-labelledby="kisah-lainnya">
                <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
                    <h2 id="kisah-lainnya" class="text-xl font-extrabold text-slate-900">Kisah Alumni Lainnya</h2>
                    <a href="<?= e(base_url('/kiprah-alumni')) ?>" class="text-sm font-bold text-primary-700 hover:underline">Lihat semua kisah &rarr;</a>
                </div>
                <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                    <?php foreach ($relatedSpotlights as $rel): ?>
                        <?php $relPhoto = spotlightPhotoUrl($rel['photo'] ?? null, (string) $rel['slug']); ?>
                        <a href="<?= e(spotlightDetailUrl($rel['slug'])) ?>"
                           class="group flex items-center gap-3.5 rounded-2xl border border-slate-200 bg-white p-3.5 shadow-sm transition hover:border-primary-500 hover:shadow-md">
                            <?php if ($relPhoto): ?>
                                <img src="<?= e($relPhoto) ?>" alt="" width="152" height="152" loading="lazy" decoding="async"
                                     class="h-16 w-16 shrink-0 rounded-xl bg-slate-100 object-cover object-[center_22%]">
                            <?php endif; ?>
                            <div class="min-w-0">
                                <strong class="block truncate text-sm font-extrabold text-slate-900 group-hover:text-primary-700">
                                    <?= e($rel['name']) ?>
                                    <?= !empty($rel['graduation_year']) ? '(' . (int) $rel['graduation_year'] . ')' : '' ?>
                                </strong>
                                <span class="mt-0.5 block truncate text-xs font-semibold text-slate-500"><?= e($rel['program']) ?></span>
                                <span class="mt-1 block line-clamp-1 text-xs font-medium text-primary-700"><?= e($rel['headline']) ?></span>
                            </div>
                        </a>
                    <?php endforeach; ?>
                </div>
            </section>
        <?php endif; ?>
    </div>
</div>
<?php require_once __DIR__ . '/../../templates/footer.php'; ?>
