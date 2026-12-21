<?php

require_once __DIR__ . '/../../lib/news.php';
requireRole('admin');

$db = db();
$csrfToken = generateCSRFToken();
$hasCategory = newsHasCategory();
$categories = newsCategories();
$status = (string) filter_input(INPUT_GET, 'status');
$status = in_array($status, ['draft', 'published'], true) ? $status : '';
$search = trim((string) filter_input(INPUT_GET, 'search'));
$category = (string) filter_input(INPUT_GET, 'kategori');
$category = $hasCategory && isset($categories[$category]) ? $category : '';
$demoOnly = filter_input(INPUT_GET, 'demo') === '1';
$query = array_filter(['status' => $status, 'search' => $search, 'kategori' => $category, 'demo' => $demoOnly ? '1' : ''],
    static fn (string $value): bool => $value !== '');
$adminNewsUrl = static function (int $page = 1) use ($query): string {
    $filters = $page > 1 ? $query + ['page' => $page] : $query;
    return '/admin/berita' . ($filters ? '?' . http_build_query($filters) : '');
};

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrfVerify();
    $action = (string) filter_input(INPUT_POST, 'action');
    $id = (int) filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
    if ($id > 0 && $action === 'feature') {
        $target = $db->selectOne("SELECT id, status FROM berita WHERE id = ?", [$id]);
        if (!$target) {
            setFlash('warning', 'Berita tidak ditemukan.');
        } elseif ($target['status'] !== 'published') {
            setFlash('warning', 'Hanya berita berstatus Terbit yang bisa dijadikan highlight utama.');
        } else {
            $db->beginTransaction();
            try {
                $db->update('UPDATE berita SET is_featured = NULL WHERE is_featured = 1');
                $db->update("UPDATE berita SET is_featured = 1, updated_at = NOW() WHERE id = ? AND status = 'published'", [$id]);
                $db->commit();
                logActivity(getUserId(), 'Kelola berita', "feature ID: $id");
                setFlash('success', 'Berita berhasil ditetapkan sebagai highlight utama di /berita.');
            } catch (Throwable $e) {
                if ($db->getConnection()->inTransaction()) {
                    $db->rollback();
                }
                setFlash('error', 'Gagal menetapkan highlight berita.');
            }
        }
    } elseif ($id > 0 && $action === 'unfeature') {
        $affected = $db->update('UPDATE berita SET is_featured = NULL, updated_at = NOW() WHERE id = ? AND is_featured = 1', [$id]);
        if ($affected) {
            logActivity(getUserId(), 'Kelola berita', "unfeature ID: $id");
            setFlash('success', 'Highlight manual dilepas. Halaman /berita kini menampilkan berita terbit terbaru.');
        } else {
            setFlash('warning', 'Berita ini tidak sedang menjadi highlight manual.');
        }
    } elseif ($id > 0 && in_array($action, ['publish', 'unpublish', 'delete'], true)) {
        $affected = match ($action) {
            'publish' => $db->update("UPDATE berita SET status = 'published', updated_at = NOW() WHERE id = ? AND status = 'draft'", [$id]),
            'unpublish' => $db->update("UPDATE berita SET status = 'draft', is_featured = NULL, updated_at = NOW() WHERE id = ? AND status = 'published'", [$id]),
            'delete' => $db->delete('DELETE FROM berita WHERE id = ?', [$id]),
        };
        if ($affected) {
            $message = match ($action) {
                'publish' => 'Berita sudah terbit.',
                'unpublish' => 'Berita dikembalikan ke draf.',
                'delete' => 'Berita dihapus.',
            };
            logActivity(getUserId(), 'Kelola berita', "$action ID: $id");
            setFlash('success', $message);
        } else {
            setFlash('warning', 'Berita sudah dipindahkan atau tidak ditemukan.');
        }
    }
    redirect($adminNewsUrl());
}

$conditions = [];
$params = [];
if ($status !== '') {
    $conditions[] = 'status = ?';
    $params[] = $status;
}
if ($category !== '') {
    $conditions[] = 'kategori = ?';
    $params[] = $category;
}
if ($search !== '') {
    $conditions[] = '(judul LIKE ? OR excerpt LIKE ?)';
    array_push($params, "%$search%", "%$search%");
}
if ($demoOnly) $conditions[] = 'is_demo = 1';
$where = $conditions ? 'WHERE ' . implode(' AND ', $conditions) : '';
$total = $db->count("SELECT COUNT(*) FROM berita $where", $params);
$perPage = 15;
$totalPages = max(1, (int) ceil($total / $perPage));
$page = min($totalPages, max(1, (int) filter_input(INPUT_GET, 'page')));
$articles = $db->select("SELECT * FROM berita $where ORDER BY is_featured DESC, created_at DESC, id DESC LIMIT ? OFFSET ?",
    [...$params, $perPage, ($page - 1) * $perPage]);

$publishedForHighlight = $db->select(
    "SELECT id, judul, slug, kategori, gambar, is_featured, created_at
     FROM berita
     WHERE status = 'published'
     ORDER BY is_featured DESC, created_at DESC, id DESC"
);
$currentSpotlight = $publishedForHighlight[0] ?? null;
$isManualSpotlight = $currentSpotlight && !empty($currentSpotlight['is_featured']);

$pageTitle = 'Kelola Berita';
$pageSubtitle = 'Tulis, terbitkan, dan atur highlight berita utama di portal.';
require_once __DIR__ . '/../../templates/header.php';
require_once __DIR__ . '/../../templates/sidebar.php';
?>
<div class="mx-auto max-w-6xl">
    <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
        <a class="inline-flex min-h-11 items-center rounded-lg px-2 text-sm font-bold text-primary-700 hover:underline"
           href="<?= e(base_url('/berita')) ?>" target="_blank" rel="noopener">Lihat halaman berita ↗</a>
        <a class="inline-flex min-h-11 items-center rounded-xl bg-primary-700 px-4 text-sm font-extrabold text-white hover:bg-primary-800"
           href="<?= e(base_url('/admin/berita/tambah')) ?>">+ Tambah berita</a>
    </div>

    <!-- Pengaturan Highlight / Sorotan Berita Utama -->
    <section class="mb-5 rounded-2xl border border-blue-200 bg-gradient-to-br from-blue-50/70 via-white to-white p-4 sm:p-5 shadow-xs" aria-labelledby="highlight-manager-title">
        <div class="flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
            <div class="min-w-0 flex-1 space-y-1.5">
                <div class="flex flex-wrap items-center gap-2">
                    <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-bold <?= $isManualSpotlight ? 'bg-primary-700 text-white' : 'bg-slate-200 text-slate-700' ?>">
                        <?= $isManualSpotlight ? 'Highlight Dipilih Manual' : 'Highlight Otomatis (Berita Terbaru)' ?>
                    </span>
                    <h2 id="highlight-manager-title" class="text-sm font-extrabold uppercase tracking-wider text-slate-700">
                        Sorotan Berita Utama di /berita
                    </h2>
                </div>
                <?php if ($currentSpotlight): ?>
                    <p class="text-base font-extrabold text-slate-900">
                        <a href="<?= e(base_url('/admin/berita/edit?id=' . (int) $currentSpotlight['id'])) ?>" class="hover:text-primary-700 hover:underline">
                            <?= e($currentSpotlight['judul']) ?>
                        </a>
                    </p>
                    <p class="text-xs text-slate-600">
                        <?= e($categories[$currentSpotlight['kategori'] ?? ''] ?? 'Berita') ?> · Terbit <?= e(format_date($currentSpotlight['created_at'], 'j F Y')) ?>
                        <?= !$isManualSpotlight ? ' — Belum ada berita yang dipin, sehingga berita terbit terbaru tampil sebagai highlight.' : '' ?>
                    </p>
                <?php else: ?>
                    <p class="text-sm text-slate-600">Belum ada berita berstatus Terbit. Terbitkan minimal satu berita agar muncul di halaman /berita.</p>
                <?php endif; ?>
            </div>

            <?php if ($publishedForHighlight): ?>
                <div class="flex flex-wrap items-center gap-2 lg:justify-end">
                    <form method="post" class="flex flex-wrap items-center gap-2">
                        <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                        <input type="hidden" name="action" value="feature">
                        <label for="highlight-select" class="sr-only">Pilih berita untuk highlight utama</label>
                        <select id="highlight-select" name="id" class="min-h-11 max-w-xs sm:max-w-sm rounded-xl border border-slate-300 bg-white px-3 text-sm font-semibold text-slate-800">
                            <?php foreach ($publishedForHighlight as $pubItem): ?>
                                <option value="<?= (int) $pubItem['id'] ?>"<?= !empty($pubItem['is_featured']) ? ' selected' : '' ?>>
                                    <?= !empty($pubItem['is_featured']) ? '★ ' : '' ?><?= e(truncate((string) $pubItem['judul'], 55)) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <button type="submit" class="min-h-11 rounded-xl bg-primary-700 px-4 text-sm font-bold text-white hover:bg-primary-800">
                            Pasang Highlight
                        </button>
                    </form>
                    <?php if ($isManualSpotlight && $currentSpotlight): ?>
                        <form method="post">
                            <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                            <input type="hidden" name="action" value="unfeature">
                            <input type="hidden" name="id" value="<?= (int) $currentSpotlight['id'] ?>">
                            <button type="submit" class="min-h-11 rounded-xl border border-slate-300 bg-white px-3 text-sm font-semibold text-slate-700 hover:bg-slate-50">
                                Lepas Pin
                            </button>
                        </form>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        </div>
    </section>

    <form method="get" class="mb-5 flex flex-wrap items-end gap-3 rounded-2xl border border-slate-200 bg-white p-4 sm:p-5">
        <div class="min-w-0 flex-1 basis-48">
            <label for="manage-news-query" class="mb-1 block text-sm font-bold">Cari berita</label>
            <input type="search" id="manage-news-query" name="search" value="<?= e($search) ?>"
                   placeholder="Judul atau ringkasan" class="min-h-11 w-full rounded-xl border border-slate-300 px-3 text-base">
        </div>
        <div>
            <label for="manage-news-status" class="mb-1 block text-sm font-bold">Status</label>
            <select id="manage-news-status" name="status" class="min-h-11 rounded-xl border border-slate-300 px-3 text-sm">
                <option value="">Semua status</option>
                <option value="draft"<?= $status === 'draft' ? ' selected' : '' ?>>Draf</option>
                <option value="published"<?= $status === 'published' ? ' selected' : '' ?>>Terbit</option>
            </select>
        </div>
        <?php if ($hasCategory): ?>
            <div>
                <label for="manage-news-category" class="mb-1 block text-sm font-bold">Kategori</label>
                <select id="manage-news-category" name="kategori" class="min-h-11 rounded-xl border border-slate-300 px-3 text-sm">
                    <option value="">Semua kategori</option>
                    <?php foreach ($categories as $key => $label): ?>
                        <option value="<?= e($key) ?>"<?= $category === $key ? ' selected' : '' ?>><?= e($label) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
        <?php endif; ?>
        <label class="flex min-h-11 items-center gap-2 text-sm font-semibold">
            <input type="checkbox" name="demo" value="1" <?= $demoOnly ? ' checked' : '' ?>> Hanya contoh
        </label>
        <button type="submit" class="min-h-11 rounded-xl bg-blue-50 px-4 text-sm font-bold text-primary-700 hover:bg-blue-100">Cari</button>
        <?php if ($query): ?>
            <a href="<?= e(base_url('/admin/berita')) ?>" class="inline-flex min-h-11 items-center px-2 text-sm font-bold text-primary-700 hover:underline">Reset</a>
        <?php endif; ?>
    </form>

    <p class="mb-3 text-sm font-semibold text-slate-600"><?= number_format($total, 0, ',', '.') ?> berita</p>
    <?php if (!$articles): ?>
        <p class="rounded-xl border border-slate-200 bg-white p-5 text-sm text-slate-600">
            <?= $query ? 'Tidak ada berita yang cocok dengan filter.' : 'Belum ada berita. Gunakan Tambah berita untuk menulis artikel pertama.' ?>
        </p>
    <?php else: ?>
        <ul class="divide-y divide-slate-200 rounded-2xl border border-slate-200 bg-white" role="list">
            <?php foreach ($articles as $item): ?>
                <?php
                $cover = newsCoverUrl($item['gambar']);
                $published = $item['status'] === 'published';
                $editUrl = base_url('/admin/berita/edit?id=' . (int) $item['id']);
                ?>
                <li class="flex flex-wrap items-start justify-between gap-3 p-4 sm:p-5">
                    <div class="flex min-w-0 flex-1 basis-64 items-start gap-3">
                        <?php if ($cover): ?>
                            <img src="<?= e($cover) ?>" alt="" width="74" height="54" loading="lazy" decoding="async"
                                 class="h-14 w-[4.625rem] shrink-0 rounded-lg object-cover">
                        <?php endif; ?>
                        <div class="min-w-0 break-words">
                            <p class="flex flex-wrap items-center gap-x-2 gap-y-1 text-xs font-semibold text-slate-600">
                                <span class="<?= $published ? 'text-emerald-800' : 'text-slate-700' ?>"><?= $published ? 'Terbit' : 'Draf' ?></span>
                                <span><?= e($categories[$item['kategori'] ?? ''] ?? 'Berita') ?></span>
                                <time datetime="<?= e(substr($item['created_at'], 0, 10)) ?>"><?= e(format_date($item['created_at'], 'j F Y')) ?></time>
                                <?php if ($item['is_featured']): ?><span class="rounded bg-primary-700 px-2 py-0.5 text-white">Highlight Utama</span><?php endif; ?>
                                <?php if ($item['is_demo']): ?><span class="rounded bg-amber-50 px-1.5 text-amber-900">Contoh berita</span><?php endif; ?>
                            </p>
                            <h2 class="mt-1 text-base font-extrabold text-slate-900">
                                <a href="<?= e($editUrl) ?>" class="hover:text-primary-700 hover:underline"><?= e($item['judul']) ?></a>
                            </h2>
                        </div>
                    </div>
                    <div class="flex flex-wrap items-start gap-2 text-sm">
                        <?php if ($published): ?>
                            <form method="post">
                                <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                                <input type="hidden" name="id" value="<?= (int) $item['id'] ?>">
                                <?php if (!empty($item['is_featured'])): ?>
                                    <button type="submit" name="action" value="unfeature"
                                            class="inline-flex min-h-11 items-center rounded-lg border border-amber-300 bg-amber-50 px-3 font-bold text-amber-900 hover:bg-amber-100">
                                        Lepas Highlight
                                    </button>
                                <?php else: ?>
                                    <button type="submit" name="action" value="feature"
                                            class="inline-flex min-h-11 items-center rounded-lg border border-blue-200 bg-blue-50 px-3 font-bold text-primary-700 hover:bg-blue-100">
                                        Jadikan Highlight
                                    </button>
                                <?php endif; ?>
                            </form>
                        <?php endif; ?>
                        <a class="inline-flex min-h-11 items-center rounded-lg border border-slate-200 px-3 font-bold text-primary-700 hover:bg-blue-50"
                           href="<?= e($editUrl) ?>">Edit</a>
                        <a class="inline-flex min-h-11 items-center rounded-lg border border-slate-200 px-3 font-semibold text-slate-700 hover:bg-blue-50"
                           href="<?= e(newsArticleUrl($item['slug']) . ($published ? '' : '&preview=1')) ?>"
                           target="_blank" rel="noopener"><?= $published ? 'Lihat ↗' : 'Pratinjau ↗' ?></a>
                        <details class="min-w-[7rem]">
                            <summary class="min-h-11 cursor-pointer rounded-lg border border-slate-200 px-3 py-2.5 font-semibold">Tindakan</summary>
                            <form method="post" class="mt-1 flex flex-col items-start">
                                <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                                <input type="hidden" name="id" value="<?= (int) $item['id'] ?>">
                                <button type="submit" name="action" value="<?= $published ? 'unpublish' : 'publish' ?>"
                                        class="min-h-11 px-2 text-left text-sm font-bold text-primary-700 hover:underline">
                                    <?= $published ? 'Pindahkan ke draf' : 'Terbitkan' ?>
                                </button>
                                <button type="submit" name="action" value="delete"
                                        onclick="return confirm('Hapus berita ini secara permanen?')"
                                        class="min-h-11 px-2 text-sm font-bold text-rose-800 hover:underline">Hapus</button>
                            </form>
                        </details>
                    </div>
                </li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>

    <?php if ($totalPages > 1): ?>
        <nav class="mt-5 flex flex-wrap items-center justify-center gap-4 text-sm" aria-label="Halaman kelola berita">
            <?php if ($page > 1): ?><a class="font-bold text-primary-700" href="<?= e(base_url($adminNewsUrl($page - 1))) ?>">Sebelumnya</a><?php endif; ?>
            <span>Halaman <?= $page ?> dari <?= $totalPages ?></span>
            <?php if ($page < $totalPages): ?><a class="font-bold text-primary-700" href="<?= e(base_url($adminNewsUrl($page + 1))) ?>">Berikutnya</a><?php endif; ?>
        </nav>
    <?php endif; ?>
</div>
    </div>
</div>
</div>
<?php require_once __DIR__ . '/../../templates/footer.php'; ?>
