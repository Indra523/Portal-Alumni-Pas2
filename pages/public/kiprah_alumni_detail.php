<?php

require_once __DIR__ . '/../../lib/spotlights.php';

$spotlight = spotlightBySlug($_GET['slug'] ?? null);
if (!$spotlight) {
    http_response_code(404);
    $pageTitle = 'Profil kiprah tidak ditemukan';
    require __DIR__ . '/404.php';
    return;
}

$pageTitle = $spotlight['name'] . ' | Kiprah Alumni';
$portrait = spotlightPhotoUrl($spotlight['photo'], $spotlight['slug']);
$portfolio = spotlightPortfolioUrl($spotlight['portfolio_url']);
$achievements = array_filter(array_map('trim', preg_split('/\R/u', $spotlight['achievements']) ?: []), static fn(string $line): bool => $line !== '');

require_once __DIR__ . '/../../templates/header.php';
?>
<article class="mx-auto max-w-5xl px-4 py-9 sm:px-6 sm:py-14 lg:px-8">
    <a href="<?= e(base_url('/kiprah-alumni')) ?>" class="text-sm font-bold text-primary-700 underline underline-offset-4">← Semua Kiprah Alumni</a>
    <header class="mt-6 grid items-center gap-6 overflow-hidden rounded-2xl border border-slate-200 bg-white p-5 sm:p-7<?= $portrait ? ' md:grid-cols-2' : '' ?>">
        <div class="min-w-0">
            <?php if ($spotlight['is_demo']): ?>
                <p class="mb-3 inline-block rounded-md bg-amber-50 px-3 py-1.5 text-xs font-semibold text-amber-900">Profil demo · tokoh dan prestasi fiktif</p>
            <?php endif; ?>
            <p class="text-sm font-semibold text-primary-700"><?= e($spotlight['field']) ?></p>
            <h1 class="mt-2 break-words text-3xl font-extrabold tracking-tight text-slate-900 sm:text-4xl"><?= e($spotlight['name']) ?></h1>
            <p class="mt-2 text-sm font-medium text-slate-600">
                <?= e($spotlight['program']) ?>
                <?php if ($spotlight['graduation_year']): ?> · Lulus <?= (int) $spotlight['graduation_year'] ?><?php endif; ?>
            </p>
            <p class="mt-5 break-words text-xl font-bold text-slate-800"><?= e($spotlight['headline']) ?></p>
            <p class="mt-2 break-words text-base leading-relaxed text-slate-700"><?= e($spotlight['summary']) ?></p>
        </div>
        <?php if ($portrait): ?>
            <img src="<?= e($portrait) ?>" alt="<?= e(($spotlight['is_demo'] ? 'Ilustrasi potret ' : 'Foto ') . $spotlight['name']) ?>"
                 width="1020" height="680" class="aspect-[3/2] w-full rounded-xl object-cover object-[center_38%]" decoding="async">
        <?php endif; ?>
    </header>
    <div class="mt-7 grid gap-5<?= $achievements ? ' md:grid-cols-[minmax(0,3fr)_minmax(0,2fr)]' : '' ?>">
        <section class="min-w-0 rounded-2xl border border-slate-200 bg-white p-5 sm:p-7" aria-labelledby="perjalanan">
            <h2 id="perjalanan" class="text-xl font-extrabold text-slate-900">Perjalanan setelah lulus</h2>
            <p class="mt-3 whitespace-pre-line break-words leading-relaxed text-slate-700"><?= e($spotlight['story']) ?></p>
            <?php if ($portfolio): ?>
                <a href="<?= e($portfolio) ?>" rel="noopener noreferrer" class="mt-5 inline-flex rounded-xl bg-primary-700 px-4 py-2.5 text-sm font-bold text-white hover:bg-primary-800">
                    Buka portofolio
                </a>
            <?php endif; ?>
        </section>
        <?php if ($achievements): ?>
            <section class="min-w-0 self-start rounded-2xl border border-slate-200 bg-slate-50 p-5 sm:p-7" aria-labelledby="prestasi">
                <h2 id="prestasi" class="text-xl font-extrabold text-slate-900">Prestasi dan karya</h2>
                <ul class="mt-3 list-disc space-y-2 pl-5 leading-relaxed text-slate-700">
                    <?php foreach ($achievements as $achievement): ?>
                        <li class="break-words"><?= e($achievement) ?></li>
                    <?php endforeach; ?>
                </ul>
            </section>
        <?php endif; ?>
    </div>
</article>
<?php require_once __DIR__ . '/../../templates/footer.php'; ?>
