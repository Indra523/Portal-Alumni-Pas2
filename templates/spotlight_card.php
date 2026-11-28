<?php $portrait = spotlightPhotoUrl($spotlight['photo'], $spotlight['slug']); ?>
<li class="min-w-0">
    <a href="<?= e(spotlightDetailUrl($spotlight['slug'])) ?>" aria-labelledby="kiprah-card-<?= (int) $spotlight['id'] ?>"
       class="group flex h-full flex-col overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm transition-colors hover:border-primary-500 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-primary-700">
        <?php if ($portrait): ?>
            <img src="<?= e($portrait) ?>" alt="" width="1020" height="680" loading="lazy" decoding="async"
                 class="aspect-[3/2] w-full bg-slate-100 object-cover object-[center_38%]">
        <?php endif; ?>
        <div class="flex flex-1 flex-col p-5 sm:p-6">
            <p class="text-sm font-semibold text-slate-600">
                <?= e($spotlight['program']) ?>
                <?php if ($spotlight['graduation_year']): ?> · <?= (int) $spotlight['graduation_year'] ?><?php endif; ?>
            </p>
            <h3 id="kiprah-card-<?= (int) $spotlight['id'] ?>" class="mt-1 break-words text-xl font-extrabold tracking-tight text-slate-900 group-hover:text-primary-700">
                <?= e($spotlight['name']) ?>
            </h3>
            <p class="mt-3 font-bold leading-snug text-slate-800"><?= e($spotlight['headline']) ?></p>
            <p class="mb-5 mt-2 line-clamp-3 text-sm leading-relaxed text-slate-600"><?= e($spotlight['summary']) ?></p>
            <div class="mt-auto flex flex-wrap items-center justify-between gap-3">
                <?php if ($spotlight['is_demo']): ?>
                    <span class="rounded-md bg-amber-50 px-2 py-1 text-xs font-semibold text-amber-900">Profil demo</span>
                <?php endif; ?>
                <span class="ml-auto text-sm font-bold text-primary-700">Baca profil <span aria-hidden="true">→</span></span>
            </div>
        </div>
    </a>
</li>
