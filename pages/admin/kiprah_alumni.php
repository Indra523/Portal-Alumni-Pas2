<?php
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../config/session.php';
require_once __DIR__ . '/../../config/csrf.php';
require_once __DIR__ . '/../../lib/functions.php';
require_once __DIR__ . '/../../lib/spotlights.php';

requireRole('admin');

function spotlightAdminUpload(array $file, string $directory): string {
    $tmp = $file['tmp_name'] ?? null;
    $size = $file['size'] ?? null;
    if (($file['error'] ?? null) !== UPLOAD_ERR_OK || !is_string($tmp)
        || !is_int($size) || $size < 1 || $size > 2 * 1024 * 1024 || !is_uploaded_file($tmp)) {
        throw new InvalidArgumentException('Foto harus diunggah dengan ukuran maksimal 2 MB.');
    }

    $extensions = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($tmp);
    $image = @getimagesize($tmp);
    if (!isset($extensions[$mime]) || !$image || $image['mime'] !== $mime
        || $image[0] * $image[1] > 16000000) {
        throw new InvalidArgumentException('Gunakan foto JPEG, PNG, atau WebP dengan maksimal 16 megapiksel.');
    }

    if (is_link($directory) || (!is_dir($directory) && !@mkdir($directory, 0755, true) && !is_dir($directory))
        || !is_writable($directory)) {
        throw new RuntimeException('Folder unggahan foto kiprah belum siap.');
    }

    $filename = bin2hex(random_bytes(16)) . '.' . $extensions[$mime];
    if (!move_uploaded_file($tmp, $directory . '/' . $filename)) {
        throw new RuntimeException('Foto tidak dapat disimpan.');
    }
    return $filename;
}

function spotlightAdminRemoveUpload(string $directory, ?string $filename): void {
    if ($filename && !is_link($directory) && preg_match('/^[a-f0-9]{32}\.(jpg|png|webp)$/D', $filename)) {
        $path = $directory . '/' . $filename;
        if (is_file($path) && !is_link($path) && !@unlink($path)) {
            error_log('Kiprah Alumni: foto lama tidak dapat dibersihkan.');
        }
    }
}

$pageTitle = 'Kiprah Alumni';
$pageSubtitle = 'Kelola cerita, prestasi, dan profil pilihan untuk beranda.';
$spotlightRoute = '/admin/kiprah-alumni';
$spotlightDb = db();
$spotlightReady = spotlightTableAvailable();
$spotlightStatuses = ['draft' => 'Draf', 'published' => 'Terbit', 'archived' => 'Arsip'];
$spotlightFields = [
    'name' => ['Nama alumni', 120, true, 'text'],
    'program' => ['Jurusan', 120, true, 'text'],
    'graduation_year' => ['Tahun lulus', 4, false, 'number'],
    'field' => ['Bidang kiprah', 120, false, 'text'],
    'headline' => ['Judul kisah', 180, true, 'text'],
    'summary' => ['Ringkasan untuk kartu', 350, true, 'textarea'],
    'story' => ['Perjalanan alumni', 12000, true, 'textarea'],
    'achievements' => ['Prestasi atau proyek', 6000, false, 'textarea'],
    'portfolio_url' => ['Tautan portofolio', 500, false, 'url'],
];
$spotlightId = isset($_GET['id']) && is_string($_GET['id'])
    ? filter_var($_GET['id'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 2147483647]])
    : false;
$spotlightCreating = ($_GET['tambah'] ?? null) === '1';
$spotlightForm = $spotlightCreating || $spotlightId !== false;
$spotlightProfile = ['status' => 'draft', 'featured' => 0, 'is_demo' => 0, 'photo' => null];
$spotlightErrors = [];

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    if (!is_string($_POST['csrf_token'] ?? null) || isCSRFTokenExpired()) {
        http_response_code(403);
        header('Content-Type: text/plain; charset=utf-8');
        echo 'Sesi formulir tidak valid. Muat ulang halaman sebelum menyimpan.';
        exit;
    }
    csrfVerify();
}

if (!$spotlightReady) {
    http_response_code(503);
} elseif (array_key_exists('id', $_GET)) {
    if (!$spotlightId || $spotlightCreating) {
        setFlash('error', 'Profil alumni tidak ditemukan.');
        redirect(base_url($spotlightRoute));
    }
    $spotlightProfile = $spotlightDb->selectOne('SELECT * FROM alumni_spotlights WHERE id = ?', [$spotlightId]);
    if (!$spotlightProfile) {
        setFlash('error', 'Profil alumni tidak ditemukan.');
        redirect(base_url($spotlightRoute));
    }
}

if ($spotlightReady && ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    if (!$spotlightForm) {
        http_response_code(405);
        header('Allow: GET');
        exit;
    }

    $spotlightData = [];
    foreach ($spotlightFields as $key => [$label, $max, $required, $type]) {
        $rawValue = $_POST[$key] ?? '';
        $value = is_string($rawValue) ? trim($rawValue) : '';
        if (!is_string($rawValue) || !mb_check_encoding($value, 'UTF-8') || mb_strlen($value, 'UTF-8') > $max) {
            $spotlightErrors[] = $label . ' harus berisi teks valid dengan maksimal ' . $max . ' karakter.';
        } elseif ($required && $value === '') {
            $spotlightErrors[] = $label . ' wajib diisi.';
        }
        $spotlightData[$key] = $value;
    }
    $spotlightProfile = array_replace($spotlightProfile, $spotlightData);

    $year = $spotlightData['graduation_year'];
    if ($year !== '' && (!ctype_digit($year) || (int) $year < 1900 || (int) $year > (int) date('Y'))) {
        $spotlightErrors[] = 'Tahun lulus harus antara 1900 dan tahun ini.';
    }
    $portfolio = $spotlightData['portfolio_url'];
    if ($portfolio !== '' && spotlightPortfolioUrl($portfolio) === null) {
        $spotlightErrors[] = 'Tautan portofolio harus berupa alamat http atau https yang valid.';
    }

    $status = $_POST['status'] ?? null;
    if (!is_string($status) || !isset($spotlightStatuses[$status])) {
        $spotlightErrors[] = 'Pilih status publikasi yang tersedia.';
    } else {
        $spotlightProfile['status'] = $status;
    }
    $spotlightProfile['featured'] = (int) (($_POST['featured'] ?? null) === '1');
    $spotlightProfile['is_demo'] = (int) (($_POST['is_demo'] ?? null) === '1');
    $removePhoto = ($_POST['remove_photo'] ?? null) === '1';
    $upload = $_FILES['photo'] ?? null;
    $uploadPhoto = $upload !== null && (!is_array($upload) || ($upload['error'] ?? null) !== UPLOAD_ERR_NO_FILE);

    if (!$spotlightErrors) {
        $newPhoto = null;
        $oldPhoto = null;
        $photoDirectory = spotlightUploadPath();
        $connection = $spotlightDb->getConnection();
        try {
            if ($uploadPhoto) {
                if (!is_array($upload)) {
                    throw new InvalidArgumentException('Pilih foto dalam format yang didukung.');
                }
                $newPhoto = spotlightAdminUpload($upload, $photoDirectory);
            }

            $fields = [
                $spotlightData['name'], $spotlightData['program'], $year === '' ? null : (int) $year,
                $spotlightData['field'], $spotlightData['headline'], $spotlightData['summary'],
                $spotlightData['story'], $spotlightData['achievements'], $portfolio === '' ? null : $portfolio,
                $spotlightProfile['is_demo'], $spotlightProfile['featured'], $status,
            ];

            if ($spotlightCreating) {
                $slugPrefix = rtrim(substr(slugify($spotlightData['name']), 0, 140), '-');
                $slug = ($slugPrefix ?: 'alumni') . '-' . bin2hex(random_bytes(5));
                $spotlightId = $spotlightDb->insert(
                    'INSERT INTO alumni_spotlights (
                        name, program, graduation_year, field, headline, summary, story, achievements,
                        portfolio_url, is_demo, featured, status, slug, photo
                    ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
                    [...$fields, $slug, $newPhoto]
                );
            } else {
                $connection->beginTransaction();
                $current = $spotlightDb->selectOne('SELECT photo FROM alumni_spotlights WHERE id = ? FOR UPDATE', [$spotlightId]);
                if (!$current) {
                    throw new RuntimeException('Profil alumni sudah tidak tersedia.');
                }
                $photo = $newPhoto ?? ($removePhoto ? null : $current['photo']);
                $spotlightDb->update(
                    'UPDATE alumni_spotlights SET
                        name = ?, program = ?, graduation_year = ?, field = ?, headline = ?, summary = ?,
                        story = ?, achievements = ?, portfolio_url = ?, is_demo = ?, featured = ?, status = ?, photo = ?
                     WHERE id = ?',
                    [...$fields, $photo, $spotlightId]
                );
                $connection->commit();
                if ($photo !== $current['photo']) {
                    $oldPhoto = $current['photo'];
                }
            }
        } catch (Throwable $error) {
            if ($connection->inTransaction()) {
                $connection->rollBack();
            }
            spotlightAdminRemoveUpload($photoDirectory, $newPhoto);
            if ($error instanceof InvalidArgumentException) {
                $spotlightErrors[] = $error->getMessage();
            } else {
                error_log('Kiprah Alumni: gagal menyimpan profil (' . get_class($error) . ').');
                $spotlightErrors[] = 'Profil belum tersimpan. Periksa konfigurasi penyimpanan atau coba kembali.';
            }
        }

        if (!$spotlightErrors) {
            spotlightAdminRemoveUpload($photoDirectory, $oldPhoto);
            setFlash('success', 'Profil kiprah alumni telah disimpan.');
            redirect(base_url($spotlightRoute . '?id=' . $spotlightId));
        }
    }
    if ($spotlightErrors) {
        http_response_code(422);
    }
}

if ($spotlightReady && !$spotlightForm) {
    $rawSearch = $_GET['q'] ?? '';
    $search = is_string($rawSearch) && mb_check_encoding($rawSearch, 'UTF-8')
        ? mb_substr(trim($rawSearch), 0, 120, 'UTF-8') : '';
    $filter = $_GET['status'] ?? '';
    $filter = is_string($filter) && isset($spotlightStatuses[$filter]) ? $filter : '';
    $params = [];
    $where = ' WHERE 1 = 1';
    if ($search !== '') {
        $where .= ' AND (name LIKE ? OR headline LIKE ?)';
        $params = ['%' . $search . '%', '%' . $search . '%'];
    }
    if ($filter !== '') {
        $where .= ' AND status = ?';
        $params[] = $filter;
    }
    $pageCount = max(1, (int) ceil($spotlightDb->count('SELECT COUNT(*) FROM alumni_spotlights' . $where, $params) / 12));
    $currentListPage = min($pageCount, max(1, is_string($_GET['page'] ?? null) ? (int) $_GET['page'] : 1));
    $offset = ($currentListPage - 1) * 12;
    $spotlights = $spotlightDb->select(
        'SELECT id, name, headline, program, status, featured, is_demo, slug
         FROM alumni_spotlights' . $where . ' ORDER BY updated_at DESC, id DESC LIMIT 12 OFFSET ' . $offset,
        $params
    );
}

$isDashboard = true;
require_once __DIR__ . '/../../templates/header.php';
require_once __DIR__ . '/../../templates/sidebar.php';
$fieldClass = 'w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm text-slate-900 focus:border-primary-500 focus:ring-2 focus:ring-primary-500';
$buttonClass = 'inline-flex items-center rounded-lg bg-primary-700 px-4 py-2.5 text-sm font-bold text-white hover:bg-primary-800 focus-visible:ring-2 focus-visible:ring-primary-500 focus-visible:ring-offset-2';
?>

<div class="mx-auto max-w-5xl">
    <?php if ($spotlightFlash = getFlash()): ?>
        <div class="mb-5 rounded-xl border bg-white p-4 text-sm alert-<?= e($spotlightFlash['type']) ?>" role="status">
            <?= e($spotlightFlash['message']) ?>
        </div>
    <?php endif; ?>

    <?php if (!$spotlightReady): ?>
        <p class="rounded-xl border border-amber-200 bg-amber-50 p-5 text-sm text-amber-900" role="status">
            Penyimpanan Kiprah Alumni belum siap. Terapkan migrasi database modul ini sebelum mengelola profil.
        </p>
    <?php elseif ($spotlightForm): ?>
        <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
            <a class="text-sm font-bold text-primary-700 hover:underline" href="<?= e(base_url($spotlightRoute)) ?>">Kembali ke daftar kiprah</a>
            <?php if (!$spotlightCreating && $spotlightProfile['status'] === 'published' && empty($spotlightErrors)): ?>
                <a class="text-sm font-bold text-primary-700 hover:underline" href="<?= e(base_url('/kiprah-alumni/detail?slug=' . rawurlencode($spotlightProfile['slug']))) ?>">Lihat profil publik</a>
            <?php endif; ?>
        </div>
        <?php if ($spotlightErrors): ?>
            <div class="mb-5 rounded-xl border border-rose-200 bg-rose-50 p-4 text-sm text-rose-800" role="alert">
                <p class="font-bold">Periksa kembali isian profil.</p>
                <ul class="mt-2 list-disc space-y-1 pl-5">
                    <?php foreach ($spotlightErrors as $message): ?><li><?= e($message) ?></li><?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>
        <form method="post" enctype="multipart/form-data" action="<?= e(base_url($spotlightRoute . ($spotlightCreating ? '?tambah=1' : '?id=' . $spotlightId))) ?>" class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-7">
            <?= csrfField() ?>
            <h2 class="text-lg font-extrabold text-slate-900"><?= $spotlightCreating ? 'Tambah profil kiprah' : 'Edit profil kiprah' ?></h2>
            <div class="mt-5 grid gap-5 sm:grid-cols-2">
                <?php foreach ($spotlightFields as $key => [$label, $max, $required, $type]): ?>
                    <?php $value = (string) ($spotlightProfile[$key] ?? ''); ?>
                    <div class="<?= $type === 'textarea' || $key === 'headline' ? 'sm:col-span-2' : '' ?>">
                        <label for="<?= e($key) ?>" class="mb-1.5 block text-sm font-bold text-slate-800"><?= e($label) ?></label>
                        <?php if ($type === 'textarea'): ?>
                            <textarea id="<?= e($key) ?>" name="<?= e($key) ?>" rows="<?= $key === 'story' ? 7 : 3 ?>"
                                maxlength="<?= $max ?>"<?= $required ? ' required' : '' ?><?= $key === 'achievements' ? ' aria-describedby="achievements-hint"' : '' ?>
                                class="<?= e($fieldClass) ?>"><?= e($value) ?></textarea>
                        <?php else: ?>
                            <input type="<?= e($type) ?>" id="<?= e($key) ?>" name="<?= e($key) ?>" value="<?= e($value) ?>"
                                <?= $type === 'number' ? 'min="1900" max="' . date('Y') . '"' : 'maxlength="' . $max . '"' ?><?= $required ? ' required' : '' ?>
                                class="<?= e($fieldClass) ?>">
                        <?php endif; ?>
                        <?php if ($key === 'achievements'): ?><p id="achievements-hint" class="mt-1 text-xs text-slate-600">Tulis satu prestasi atau proyek pada setiap baris.</p><?php endif; ?>
                    </div>
                <?php endforeach; ?>
                <div>
                    <label for="photo" class="mb-1.5 block text-sm font-bold text-slate-800">Foto alumni</label>
                    <?php if ($photoUrl = spotlightPhotoUrl($spotlightProfile['photo'], $spotlightProfile['slug'] ?? '')): ?>
                        <img src="<?= e($photoUrl) ?>" alt="Foto profil yang tersimpan" class="mb-3 h-24 w-24 rounded-xl border border-slate-200 object-cover">
                        <label class="mb-3 flex items-center gap-2 text-sm text-slate-700">
                            <input type="checkbox" name="remove_photo" value="1" class="rounded border-slate-300" <?= !empty($removePhoto) ? 'checked' : '' ?>> Hapus foto yang tersimpan
                        </label>
                    <?php endif; ?>
                    <input type="file" id="photo" name="photo" accept="image/jpeg,image/png,image/webp" aria-describedby="photo-hint" class="<?= e($fieldClass) ?>">
                    <p id="photo-hint" class="mt-1 text-xs text-slate-600">JPEG, PNG, atau WebP, maksimal 2 MB. Unggah foto hanya dengan izin alumni.</p>
                </div>
                <fieldset class="space-y-3 sm:col-span-2">
                    <legend class="mb-2 text-sm font-bold text-slate-800">Publikasi</legend>
                    <label for="status" class="block text-sm text-slate-700">Status</label>
                    <select id="status" name="status" class="<?= e($fieldClass) ?> sm:max-w-xs">
                        <?php foreach ($spotlightStatuses as $value => $label): ?>
                            <option value="<?= e($value) ?>" <?= $spotlightProfile['status'] === $value ? 'selected' : '' ?>><?= e($label) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <p class="text-xs text-slate-600">Hanya profil berstatus Terbit yang tampil di portal.</p>
                    <label class="flex items-center gap-2 text-sm text-slate-700">
                        <input type="checkbox" name="featured" value="1" class="rounded border-slate-300" <?= $spotlightProfile['featured'] ? 'checked' : '' ?>> Tampilkan di beranda ketika terbit
                    </label>
                    <label class="flex items-center gap-2 text-sm text-slate-700">
                        <input type="checkbox" name="is_demo" value="1" class="rounded border-slate-300" <?= $spotlightProfile['is_demo'] ? 'checked' : '' ?>> Tandai sebagai profil demo fiktif
                    </label>
                </fieldset>
            </div>
            <button type="submit" class="<?= e($buttonClass) ?> mt-6">Simpan profil</button>
        </form>
    <?php else: ?>
        <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
            <h2 class="text-lg font-extrabold text-slate-900">Daftar kiprah alumni</h2>
            <a class="<?= e($buttonClass) ?>" href="<?= e(base_url($spotlightRoute . '?tambah=1')) ?>">Tambah profil</a>
        </div>
        <form method="get" action="<?= e(base_url($spotlightRoute)) ?>" class="mb-5 grid gap-3 rounded-xl border border-slate-200 bg-white p-4 sm:grid-cols-[1fr_12rem_auto] sm:items-end">
            <div>
                <label for="search" class="mb-1 block text-sm font-bold text-slate-800">Cari nama atau judul</label>
                <input type="search" id="search" name="q" maxlength="120" value="<?= e($search) ?>" class="<?= e($fieldClass) ?>">
            </div>
            <div>
                <label for="filter-status" class="mb-1 block text-sm font-bold text-slate-800">Status</label>
                <select id="filter-status" name="status" class="<?= e($fieldClass) ?>">
                    <option value="">Semua status</option>
                    <?php foreach ($spotlightStatuses as $value => $label): ?>
                        <option value="<?= e($value) ?>" <?= $filter === $value ? 'selected' : '' ?>><?= e($label) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <button type="submit" class="<?= e($buttonClass) ?> justify-center">Cari</button>
        </form>
        <?php if (!$spotlights): ?>
            <p class="rounded-xl border border-dashed border-slate-300 bg-white p-6 text-sm text-slate-600">Belum ada profil yang cocok.</p>
        <?php else: ?>
            <ul class="divide-y divide-slate-200 rounded-xl border border-slate-200 bg-white">
                <?php foreach ($spotlights as $record): ?>
                    <li class="flex flex-col gap-3 p-4 sm:flex-row sm:items-center sm:justify-between">
                        <div class="min-w-0">
                            <h3 class="break-words font-extrabold text-slate-900"><?= e($record['name']) ?></h3>
                            <p class="mt-1 break-words text-sm text-slate-600"><?= e($record['headline']) ?></p>
                            <p class="mt-2 flex flex-wrap gap-2 text-xs font-semibold text-slate-700">
                                <span class="rounded-full bg-slate-100 px-2 py-1"><?= e($spotlightStatuses[$record['status']]) ?></span>
                                <?php if ($record['featured']): ?><span class="rounded-full bg-blue-50 px-2 py-1 text-blue-900">Pilihan beranda</span><?php endif; ?>
                                <?php if ($record['is_demo']): ?><span class="rounded-full bg-amber-50 px-2 py-1 text-amber-900">Demo</span><?php endif; ?>
                            </p>
                        </div>
                        <a href="<?= e(base_url($spotlightRoute . '?id=' . $record['id'])) ?>" class="shrink-0 text-sm font-bold text-primary-700 hover:underline" aria-label="Edit profil <?= e($record['name']) ?>">Edit profil</a>
                    </li>
                <?php endforeach; ?>
            </ul>
            <?php if ($pageCount > 1): ?>
                <nav aria-label="Halaman kiprah alumni" class="mt-5 flex flex-wrap items-center gap-4 text-sm">
                    <?php $query = ['q' => $search, 'status' => $filter]; ?>
                    <?php if ($currentListPage > 1): ?>
                        <a href="<?= e(base_url($spotlightRoute . '?' . http_build_query($query + ['page' => $currentListPage - 1]))) ?>" class="font-bold text-primary-700 hover:underline">Sebelumnya</a>
                    <?php endif; ?>
                    <span class="text-slate-600">Halaman <?= $currentListPage ?> dari <?= $pageCount ?></span>
                    <?php if ($currentListPage < $pageCount): ?>
                        <a href="<?= e(base_url($spotlightRoute . '?' . http_build_query($query + ['page' => $currentListPage + 1]))) ?>" class="font-bold text-primary-700 hover:underline">Berikutnya</a>
                    <?php endif; ?>
                </nav>
            <?php endif; ?>
        <?php endif; ?>
    <?php endif; ?>
</div>

<?php
require_once __DIR__ . '/../../templates/footer_sidebar.php';
require_once __DIR__ . '/../../templates/footer.php';
