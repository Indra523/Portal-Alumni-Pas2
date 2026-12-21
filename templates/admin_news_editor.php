<div class="mx-auto max-w-6xl">
    <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
        <a class="inline-flex min-h-11 items-center rounded-lg px-2 text-sm font-bold text-primary-700 hover:underline"
           href="<?= e(base_url('/admin/berita')) ?>">← Daftar berita</a>
        <?php if ($article): ?>
            <a class="inline-flex min-h-11 items-center rounded-xl border border-slate-200 bg-white px-4 text-sm font-bold text-primary-700 hover:bg-blue-50"
               href="<?= e(newsArticleUrl($article['slug']) . '&preview=1') ?>" target="_blank" rel="noopener">Pratinjau tersimpan ↗</a>
        <?php endif; ?>
    </div>

    <?php if ($errors): ?>
        <div class="mb-5 rounded-xl border border-rose-200 bg-rose-50 p-4 text-sm text-rose-900" role="alert">
            <p class="font-bold">Periksa kembali isian berita</p>
            <ul class="mt-1 list-disc pl-5">
                <?php foreach ($errors as $error): ?><li><?= e($error) ?></li><?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <form method="post" enctype="multipart/form-data" class="grid items-start gap-5 xl:grid-cols-[minmax(0,1fr)_minmax(15rem,21rem)]">
        <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
        <section class="min-w-0 space-y-5 rounded-2xl border border-slate-200 bg-white p-4 sm:p-6" aria-label="Naskah berita">
            <div>
                <label class="mb-2 block text-sm font-bold text-slate-900" for="news-title">Judul</label>
                <input type="text" id="news-title" name="judul" maxlength="255" required value="<?= e($values['judul']) ?>"
                       class="min-h-11 w-full rounded-xl border border-slate-300 px-3 text-base focus:border-primary-600 focus:ring-2 focus:ring-blue-200">
            </div>

            <div>
                <label class="mb-2 block text-sm font-bold text-slate-900" for="news-excerpt">Ringkasan</label>
                <textarea id="news-excerpt" name="excerpt" rows="3" aria-describedby="news-excerpt-help"
                          class="w-full rounded-xl border border-slate-300 px-3 py-2 text-base focus:border-primary-600 focus:ring-2 focus:ring-blue-200"><?= e($values['excerpt']) ?></textarea>
                <p id="news-excerpt-help" class="mt-1 text-sm text-slate-600">Opsional. Tulis satu atau dua kalimat yang memberi alasan untuk membaca.</p>
            </div>

            <div>
                <label class="mb-2 block text-sm font-bold text-slate-900" for="news-body">Isi berita</label>
                <div class="rounded-xl border border-slate-300 focus-within:border-primary-600">
                    <div data-news-toolbar hidden class="border-b border-slate-200 bg-slate-50 px-2 py-1">
                        <button type="button" data-news-format="strong" class="min-h-11 rounded-lg px-3 text-sm font-bold hover:bg-blue-50">Tebal</button>
                        <button type="button" data-news-format="em" class="min-h-11 rounded-lg px-3 text-sm font-semibold italic hover:bg-blue-50">Miring</button>
                        <button type="button" data-news-format="h2" class="min-h-11 rounded-lg px-3 text-sm font-bold hover:bg-blue-50">Subjudul</button>
                    </div>
                    <textarea id="news-body" name="konten" rows="15" required aria-describedby="news-body-help"
                              class="block min-h-64 w-full resize-y rounded-xl px-3 py-3 text-base leading-relaxed focus:ring-2 focus:ring-blue-200"><?= e($values['konten']) ?></textarea>
                </div>
                <p id="news-body-help" class="mt-2 text-sm text-slate-600">Tulis seperti biasa dan sisakan satu baris kosong antarparagraf. Pilih teks untuk menambahkan format.</p>
            </div>
        </section>

        <aside class="space-y-4" aria-label="Pengaturan berita">
            <section class="space-y-3 rounded-2xl border border-slate-200 bg-white p-4 sm:p-5" aria-labelledby="news-cover-heading">
                <h2 id="news-cover-heading" class="text-base font-extrabold text-slate-900">Foto sampul</h2>
                <img id="news-cover-preview" <?= $coverUrl ? 'src="' . e($coverUrl) . '"' : 'hidden' ?>
                     alt="Pratinjau foto sampul" class="w-full rounded-xl border border-slate-100 object-cover aspect-[3/2]">
                <?php if (!$coverUrl): ?><p data-cover-empty class="text-sm text-slate-600">Sampul bersifat opsional.</p><?php endif; ?>
                <label class="block text-sm font-bold text-slate-900" for="news-cover">Pilih foto</label>
                <input type="file" id="news-cover" name="gambar" accept=".jpg,.jpeg,.png,.webp,.gif"
                       aria-describedby="news-cover-help"
                       class="w-full rounded-xl border border-slate-300 p-2 text-sm file:mr-2 file:rounded-md file:border-0 file:bg-blue-50 file:px-2 file:py-1 file:font-bold file:text-primary-700">
                <p id="news-cover-help" class="text-sm text-slate-600">JPG, PNG, WebP, atau GIF, maks. <?= e(str_replace('.', ',', (string) $uploadLimit)) ?> MB.</p>
                <?php if (!empty($article['gambar'])): ?>
                    <label class="flex min-h-11 items-center gap-2 text-sm font-semibold text-slate-700">
                        <input type="checkbox" name="remove_cover" value="1" <?= $values['remove_cover'] ? ' checked' : '' ?>>
                        Lepas foto sampul
                    </label>
                <?php endif; ?>
            </section>

            <section class="space-y-3 rounded-2xl border border-slate-200 bg-white p-4 sm:p-5" aria-labelledby="news-publication-heading">
                <h2 id="news-publication-heading" class="text-base font-extrabold text-slate-900">Penerbitan</h2>
                <?php if ($hasCategory): ?>
                    <div>
                        <label class="mb-1 block text-sm font-bold" for="news-category">Kategori</label>
                        <select id="news-category" name="kategori" class="min-h-11 w-full rounded-xl border border-slate-300 px-3 text-sm">
                            <?php foreach ($categories as $key => $label): ?>
                                <option value="<?= e($key) ?>"<?= $key === $values['kategori'] ? ' selected' : '' ?>><?= e($label) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                <?php endif; ?>

                <div>
                    <label class="mb-1 block text-sm font-bold" for="news-status">Status</label>
                    <select id="news-status" name="status" class="min-h-11 w-full rounded-xl border border-slate-300 px-3 text-sm">
                        <option value="draft"<?= $values['status'] === 'draft' ? ' selected' : '' ?>>Draf</option>
                        <option value="published"<?= $values['status'] === 'published' ? ' selected' : '' ?>>Terbit</option>
                    </select>
                </div>

                <div>
                    <label class="flex min-h-11 items-center gap-2 text-sm font-bold">
                        <input type="checkbox" name="is_featured" value="1" aria-describedby="news-feature-help" <?= $values['is_featured'] ? ' checked' : '' ?>>
                        Jadikan Highlight (Slide Utama)
                    </label>
                    <p id="news-feature-help" class="text-sm text-slate-600">Khusus berita terbit. Ditampilkan pada slider highlight utama di halaman /berita.</p>
                </div>

                <label class="flex min-h-11 items-center gap-2 text-sm font-bold">
                    <input type="checkbox" name="is_demo" value="1" <?= $values['is_demo'] ? ' checked' : '' ?>>
                    Tandai sebagai contoh berita
                </label>

                <button type="submit" class="min-h-11 w-full rounded-xl bg-primary-700 px-4 text-sm font-extrabold text-white hover:bg-primary-800">
                    <?= $isEdit ? 'Simpan perubahan' : 'Simpan berita' ?>
                </button>
            </section>
        </aside>
    </form>
</div>
<script defer src="<?= e(base_url('/assets/js/news-editor.js?v=1')) ?>"></script>
