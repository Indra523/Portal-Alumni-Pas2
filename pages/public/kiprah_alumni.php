<?php

require_once __DIR__ . '/../../lib/spotlights.php';

$total = spotlightTableAvailable() ? db()->count("SELECT COUNT(*) FROM alumni_spotlights WHERE status = 'published'") : 0;
$perPage = 12;
$lastPage = max(1, (int) ceil($total / $perPage));
$requestedPage = filter_var($_GET['page'] ?? 1, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$page = min($lastPage, $requestedPage ?: 1);
$offset = ($page - 1) * $perPage;
$spotlights = $total > 0 ? spotlightPublishedList($perPage, $offset) : [];

require_once __DIR__ . '/../../templates/header.php';
?>
<section class="hero-mesh py-12 text-white sm:py-16" aria-labelledby="kiprah-title">
    <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
        <h1 id="kiprah-title" class="text-3xl font-extrabold tracking-tight sm:text-5xl">Kiprah Alumni</h1>
        <p class="mt-4 max-w-xl text-base leading-relaxed text-slate-200">Kenali perjalanan setelah lulus, karya yang dibuat, dan pengalaman yang dibagikan para alumni.</p>
    </div>
</section>
<section class="mx-auto max-w-7xl px-4 py-10 sm:px-6 sm:py-14 lg:px-8" aria-labelledby="daftar-kiprah">
    <h2 id="daftar-kiprah" class="mb-5 text-xl font-extrabold text-slate-900">Profil dan kisah alumni</h2>
    <?php if ($spotlights): ?>
        <ul class="grid items-stretch gap-5 sm:grid-cols-2 lg:grid-cols-3">
            <?php foreach ($spotlights as $spotlight): ?>
                <?php require __DIR__ . '/../../templates/spotlight_card.php'; ?>
            <?php endforeach; ?>
        </ul>
        <?php if ($lastPage > 1): ?>
            <nav class="mt-7 flex flex-wrap items-center gap-4 text-sm" aria-label="Halaman Kiprah Alumni">
                <?php if ($page > 1): ?>
                    <a href="<?= e(base_url('/kiprah-alumni?page=' . ($page - 1))) ?>" class="font-bold text-primary-700 underline">Sebelumnya</a>
                <?php endif; ?>
                <span>Halaman <?= $page ?> dari <?= $lastPage ?></span>
                <?php if ($page < $lastPage): ?>
                    <a href="<?= e(base_url('/kiprah-alumni?page=' . ($page + 1))) ?>" class="font-bold text-primary-700 underline">Berikutnya</a>
                <?php endif; ?>
            </nav>
        <?php endif; ?>
    <?php else: ?>
        <p class="rounded-xl border border-slate-200 bg-white p-5 text-slate-600">Belum ada profil kiprah yang diterbitkan.</p>
    <?php endif; ?>
</section>
<?php require_once __DIR__ . '/../../templates/footer.php'; ?>
