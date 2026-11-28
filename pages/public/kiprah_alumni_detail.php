<?php

require_once __DIR__ . '/../../lib/spotlights.php';

$spotlight = spotlightBySlug($_GET['slug'] ?? null);
if (!$spotlight) {
    http_response_code(404);
    $pageTitle = 'Profil kiprah tidak ditemukan';
    require __DIR__ . '/404.php';
    return;
}

$name = trim($spotlight['name']);
$headline = trim($spotlight['headline']);
$articleHeading = $name !== '' ? $name : ($headline !== '' ? $headline : 'Kiprah Alumni');
$pageTitle = ($headline !== '' ? $headline : $articleHeading) . ' | Kiprah Alumni';

$field = trim($spotlight['field']);
$summary = trim($spotlight['summary']);
$metadata = array_filter([
    trim($spotlight['program']),
    $spotlight['graduation_year'] ? 'Lulus ' . $spotlight['graduation_year'] : '',
], static fn(string $value): bool => $value !== '');
$portrait = spotlightPhotoUrl($spotlight['photo'], $spotlight['slug']);
$portfolio = spotlightPortfolioUrl($spotlight['portfolio_url']);

$story = trim($spotlight['story']);
$paragraphs = $story === '' ? [] : (preg_split('/(?:\R[ \t]*){2,}/u', $story) ?: [$story]);
$achievements = array_values(array_filter(
    array_map('trim', preg_split('/\R/u', $spotlight['achievements']) ?: []),
    static fn(string $line): bool => $line !== ''
));

require_once __DIR__ . '/../../templates/header.php';
?>
<div class="bg-white">
    <article class="mx-auto max-w-[90rem] px-4 pb-16 pt-6 sm:px-6 sm:pt-8 lg:px-10 xl:px-12">
        <nav aria-label="Jejak navigasi" class="mb-7 sm:mb-9">
            <ol class="flex flex-wrap items-center gap-x-2 gap-y-1 text-sm text-slate-600" role="list">
                <li><a href="<?= e(base_url('/kiprah-alumni')) ?>" class="font-semibold text-primary-700 underline-offset-4 hover:underline focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-primary-700">Kiprah Alumni</a></li>
                <li aria-hidden="true">/</li>
                <li aria-current="page">Cerita Alumni</li>
            </ol>
        </nav>

        <header class="grid items-center gap-6<?= $portrait ? ' lg:grid-cols-[minmax(0,1fr)_minmax(0,1fr)] lg:gap-10 xl:gap-16' : '' ?>">
            <div class="min-w-0 max-w-[66ch]">
                <?php if ($field !== '' || $spotlight['is_demo']): ?>
                    <div class="mb-3 flex flex-wrap items-center gap-x-4 gap-y-2">
                        <?php if ($field !== ''): ?>
                            <p class="break-words text-xs font-bold uppercase tracking-wide text-primary-700 sm:text-sm"><?= e($field) ?></p>
                        <?php endif; ?>
                        <?php if ($spotlight['is_demo']): ?>
                            <p class="rounded-md bg-amber-50 px-2.5 py-1 text-xs font-semibold text-amber-900">Profil demo · tokoh dan prestasi fiktif</p>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>

                <h1 class="break-words font-serif text-[clamp(2.65rem,5.6vw,4.5rem)] font-bold leading-[1.03] tracking-tight text-slate-900">
                    <?= e($articleHeading) ?>
                </h1>
                <?php if ($metadata): ?>
                    <p class="mt-3 break-words text-sm font-medium text-slate-600 sm:text-base"><?= e(implode(' · ', $metadata)) ?></p>
                <?php endif; ?>

                <?php if (($headline !== '' && $headline !== $articleHeading) || $summary !== '' || $portfolio): ?>
                    <div class="mt-5 space-y-3 sm:mt-6">
                        <div class="h-0.5 w-12 bg-primary-600" aria-hidden="true"></div>
                        <?php if ($headline !== '' && $headline !== $articleHeading): ?>
                            <h2 class="break-words font-serif text-[clamp(1.55rem,2.9vw,2.1rem)] font-bold leading-tight text-slate-900">
                                <?= e($headline) ?>
                            </h2>
                        <?php endif; ?>
                        <?php if ($summary !== ''): ?>
                            <p class="break-words text-base leading-relaxed text-slate-700 sm:text-lg"><?= e($summary) ?></p>
                        <?php endif; ?>
                        <?php if ($portfolio): ?>
                            <a href="<?= e($portfolio) ?>" rel="noopener noreferrer" class="inline-flex items-center gap-2 rounded-sm font-bold text-primary-700 underline underline-offset-4 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-primary-700">
                                Buka portofolio <span aria-hidden="true">→</span>
                            </a>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
            </div>

            <?php if ($portrait): ?>
                <figure class="min-w-0">
                    <img src="<?= e($portrait) ?>" alt="<?= e(($spotlight['is_demo'] ? 'Ilustrasi potret ' : 'Foto ') . $articleHeading) ?>"
                         width="1020" height="680" class="aspect-[3/2] w-full rounded-xl bg-slate-50 object-contain" decoding="async" fetchpriority="high">
                </figure>
            <?php endif; ?>
        </header>

        <?php if ($paragraphs || $achievements): ?>
            <div class="mt-9 grid gap-8 border-t border-slate-200 pt-7 sm:mt-12 sm:pt-9<?= $paragraphs && $achievements ? ' lg:grid-cols-[minmax(0,2fr)_minmax(0,1fr)] lg:gap-12 xl:gap-16' : '' ?>">
                <?php if ($paragraphs): ?>
                    <section class="min-w-0" aria-labelledby="perjalanan">
                        <h2 id="perjalanan" class="font-serif text-3xl font-bold tracking-tight text-slate-900 sm:text-4xl">Perjalanan setelah lulus</h2>
                        <div class="mt-4 max-w-[66ch] space-y-5 text-[1.0625rem] leading-[1.72] text-slate-700 sm:text-lg">
                            <?php foreach ($paragraphs as $paragraph): ?>
                                <p class="whitespace-pre-line break-words"><?= e($paragraph) ?></p>
                            <?php endforeach; ?>
                        </div>
                    </section>
                <?php endif; ?>

                <?php if ($achievements): ?>
                    <section class="min-w-0 max-w-[66ch]" aria-labelledby="prestasi">
                        <h2 id="prestasi" class="font-serif text-2xl font-bold tracking-tight text-slate-900 sm:text-3xl">Prestasi dan karya</h2>
                        <ol class="mt-3 divide-y divide-slate-200" role="list">
                            <?php foreach ($achievements as $index => $achievement): ?>
                                <li class="grid grid-cols-[2.25rem_minmax(0,1fr)] gap-2 py-3 leading-relaxed text-slate-700">
                                    <span class="font-bold tabular-nums text-primary-700" aria-hidden="true"><?= str_pad((string) ($index + 1), 2, '0', STR_PAD_LEFT) ?></span>
                                    <span class="min-w-0 break-words"><?= e($achievement) ?></span>
                                </li>
                            <?php endforeach; ?>
                        </ol>
                    </section>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </article>
</div>
<?php require_once __DIR__ . '/../../templates/footer.php'; ?>
