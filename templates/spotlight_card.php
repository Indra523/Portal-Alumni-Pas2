<?php
$portrait = spotlightPhotoUrl($spotlight['photo'] ?? null, (string) $spotlight['slug']);
$fieldTag = trim((string) ($spotlight['field'] ?? ''));
$achCount = count(spotlightAchievementsList($spotlight['achievements'] ?? ''));
$isFeaturedCard = !empty($spotlight['featured']);
?>
<li class="min-w-0">
    <a href="<?= e(spotlightDetailUrl($spotlight['slug'])) ?>" aria-labelledby="kiprah-card-<?= (int) $spotlight['id'] ?>"
       class="group flex h-full flex-col overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm transition hover:-translate-y-0.5 hover:border-primary-500 hover:shadow-md focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-primary-700">
        <?php if ($portrait): ?>
            <div class="relative aspect-[3/2] w-full overflow-hidden bg-slate-100">
                <img src="<?= e($portrait) ?>" alt="" width="960" height="640" loading="lazy" decoding="async"
                     class="h-full w-full object-cover object-[center_24%] transition duration-300 group-hover:scale-[1.03]">
                <?php if ($fieldTag !== ''): ?>
                    <span class="absolute left-3 top-3 rounded-full bg-slate-900/80 px-2.5 py-1 text-[11px] font-bold text-white backdrop-blur-sm">
                        <?= e($fieldTag) ?>
                    </span>
                <?php endif; ?>
                <?php if ($isFeaturedCard): ?>
                    <span class="absolute right-3 top-3 rounded-full bg-amber-100 px-2.5 py-1 text-[11px] font-extrabold text-amber-900">
                        &#9733; Pilihan
                    </span>
                <?php endif; ?>
            </div>
        <?php endif; ?>
        <div class="flex flex-1 flex-col p-5 sm:p-6">
            <p class="text-xs font-bold text-primary-700">
                <?= e($spotlight['program']) ?>
                <?php if (!empty($spotlight['graduation_year'])): ?> &middot; Lulus <?= (int) $spotlight['graduation_year'] ?><?php endif; ?>
            </p>
            <h3 id="kiprah-card-<?= (int) $spotlight['id'] ?>" class="mt-1 break-words text-xl font-extrabold tracking-tight text-slate-900 group-hover:text-primary-700">
                <?= e($spotlight['name']) ?>
            </h3>
            <p class="mt-2.5 font-bold leading-snug text-slate-800"><?= e($spotlight['headline']) ?></p>
            <p class="mb-5 mt-2 line-clamp-3 text-sm leading-relaxed text-slate-600"><?= e($spotlight['summary']) ?></p>
            <div class="mt-auto flex flex-wrap items-center justify-between gap-2 border-t border-slate-100 pt-3.5 text-xs">
                <?php if ($achCount > 0): ?>
                    <span class="font-semibold text-slate-500"><?= $achCount ?> Prestasi Tercatat</span>
                <?php elseif (!empty($spotlight['is_demo'])): ?>
                    <span class="rounded-md bg-amber-50 px-2 py-0.5 font-semibold text-amber-900">Profil demo</span>
                <?php endif; ?>
                <span class="ml-auto text-sm font-bold text-primary-700">Baca kisah <span aria-hidden="true">&rarr;</span></span>
            </div>
        </div>
    </a>
</li>
