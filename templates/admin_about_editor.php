<?php
$renderAboutField = static function (string $key) use ($fields, $about, $inputClass): void {
    [$label, $max, $required, $type] = $fields[$key];
    $id = 'about-' . $key;
    ?>
    <div class="min-w-0">
        <label for="<?= e($id) ?>" class="block text-sm font-bold text-slate-900"><?= e($label) ?></label>
        <?php if ($type === 'textarea'): ?>
            <textarea id="<?= e($id) ?>" name="<?= e($key) ?>" rows="<?= in_array($key, ['intro', 'address'], true) ? 3 : 5 ?>"
                      maxlength="<?= $max ?>"<?= $required ? ' required' : '' ?> class="<?= e($inputClass) ?>"><?= e($about[$key]) ?></textarea>
        <?php else: ?>
            <input id="<?= e($id) ?>" type="<?= e($type) ?>" name="<?= e($key) ?>" value="<?= e($about[$key]) ?>"
                   maxlength="<?= $max ?>"<?= $required ? ' required' : '' ?> class="<?= e($inputClass) ?>">
        <?php endif; ?>
    </div>
    <?php
};
?>
<div class="mx-auto max-w-6xl about-admin">
    <?php if (!$state): ?>
        <p class="rounded-xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-900" role="alert">Penyimpanan halaman Tentang belum tersedia.</p>
    <?php else: ?>
        <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
            <p class="text-sm font-semibold text-slate-700">
                <?= $hasDraft ? 'Ada perubahan draf yang belum diterbitkan.' : 'Draf sesuai dengan halaman publik.' ?>
            </p>
            <a class="inline-flex min-h-11 items-center rounded-xl border border-slate-200 bg-white px-4 text-sm font-bold text-primary-700 hover:bg-blue-50"
               href="<?= e(base_url('/tentang?preview=1')) ?>" target="_blank" rel="noopener">Pratinjau draf ↗</a>
        </div>

        <?php if ($errors): ?>
            <div class="mb-5 rounded-xl border border-rose-200 bg-rose-50 p-4 text-sm text-rose-900"
                 role="alert" tabindex="-1" autofocus>
                <p class="font-bold">Periksa kembali perubahan</p>
                <ul class="mt-1 list-disc pl-5">
                    <?php foreach ($errors as $error): ?><li><?= e($error) ?></li><?php endforeach; ?>
                </ul>
                <?php if ($conflict): ?><a class="mt-2 inline-flex min-h-11 items-center font-bold underline" href="<?= e(base_url('/admin/tentang')) ?>">Muat ulang draf terbaru</a><?php endif; ?>
            </div>
        <?php endif; ?>

        <form method="post" enctype="multipart/form-data" class="grid items-start gap-5 xl:grid-cols-[minmax(0,1fr)_minmax(18rem,22rem)]">
            <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
            <input type="hidden" name="revision" value="<?= $formRevision ?>">

            <fieldset class="min-w-0 space-y-4 rounded-2xl border border-slate-200 bg-white p-4 sm:p-6">
                <legend class="px-2 text-base font-extrabold text-slate-900">Isi halaman</legend>
                <?php foreach (['heading', 'intro', 'school_profile', 'purpose'] as $key): ?>
                    <?php $renderAboutField($key); ?>
                <?php endforeach; ?>
            </fieldset>

            <div class="min-w-0 space-y-4">
                <fieldset class="min-w-0 space-y-3 rounded-2xl border border-slate-200 bg-white p-4 sm:p-5">
                    <legend class="px-2 text-base font-extrabold text-slate-900">Foto sekolah</legend>
                    <img src="<?= e(portalAboutPhotoUrl($about, true)) ?>" alt="<?= e($about['photo_alt']) ?>"
                         width="480" height="288" class="aspect-[5/3] w-full rounded-xl object-cover">
                    <div>
                        <label for="about-photo" class="block text-sm font-bold text-slate-900">Unggah foto baru</label>
                        <input type="file" id="about-photo" name="photo" accept=".jpg,.jpeg,.png,.webp" aria-describedby="about-photo-help"
                               class="mt-1.5 w-full rounded-xl border border-slate-300 p-2 text-sm file:mr-2 file:rounded-md file:border-0 file:bg-blue-50 file:px-2 file:py-1 file:font-bold file:text-primary-700">
                        <p id="about-photo-help" class="mt-1 text-sm text-slate-600">JPG, PNG, atau WebP, maks. <?= e(str_replace('.', ',', (string) round($uploadLimit / 1048576, 1))) ?> MB.</p>
                    </div>
                    <?php if ($about['photo'] !== ''): ?>
                        <label class="flex min-h-11 items-center gap-2 text-sm font-semibold text-slate-700">
                            <input type="checkbox" name="reset_photo" value="1"<?= $resetPhoto ? ' checked' : '' ?>>
                            Gunakan foto bawaan
                        </label>
                    <?php endif; ?>
                    <?php $renderAboutField('photo_alt'); ?>
                </fieldset>

                <fieldset class="min-w-0 space-y-3 rounded-2xl border border-slate-200 bg-white p-4 sm:p-5">
                    <legend class="px-2 text-base font-extrabold text-slate-900">Kontak publik</legend>
                    <p class="text-sm text-slate-600">Kontak yang diterbitkan tampil di halaman Tentang dan footer.</p>
                    <?php foreach (['address', 'phone', 'email', 'website'] as $key): ?>
                        <?php $renderAboutField($key); ?>
                    <?php endforeach; ?>
                </fieldset>
            </div>

            <div class="flex flex-wrap items-center justify-end gap-3 rounded-2xl border border-slate-200 bg-white p-4 xl:col-span-2">
                <p class="mr-auto max-w-sm text-sm text-slate-600">Pratinjau menampilkan isi yang terakhir disimpan sebagai draf.</p>
                <button type="submit" name="action" value="draft" class="min-h-11 rounded-xl border border-slate-300 px-4 text-sm font-bold text-primary-700 hover:bg-blue-50">Simpan draf</button>
                <button type="submit" name="action" value="publish" class="min-h-11 rounded-xl bg-primary-700 px-4 text-sm font-extrabold text-white hover:bg-primary-800">Terbitkan</button>
            </div>
        </form>
    <?php endif; ?>
</div>
