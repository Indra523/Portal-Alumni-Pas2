<?php

if (!function_exists('getUserRole') || getUserRole() !== 'admin') {
    http_response_code(403);
    exit;
}

require_once __DIR__ . '/../../lib/homepage_programs.php';

$pageTitle = 'Jurusan Beranda';
$pageSubtitle = 'Atur nama, deskripsi, urutan, dan tampilan jurusan di beranda.';
$programRoute = '/admin/jurusan-beranda';
$programReady = homepageProgramsAvailable();
$programCreating = ($_GET['tambah'] ?? null) === '1';
$programId = isset($_GET['id']) && is_string($_GET['id'])
    ? filter_var($_GET['id'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 4294967295]])
    : false;
$programForm = $programCreating || $programId !== false;
$program = [
    'name' => '',
    'short_label' => '',
    'description' => '',
    'directory_filter' => null,
    'sort_order' => 10,
    'is_visible' => 1,
];
$programFields = [
    'name' => ['Nama jurusan', 120],
    'short_label' => ['Singkatan', 24],
    'description' => ['Deskripsi', 350],
];
$programErrors = [];
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

if ($method === 'POST') {
    $token = $_POST['csrf_token'] ?? null;
    if (!is_string($token) || isCSRFTokenExpired() || !validateCSRFToken($token)) {
        http_response_code(403);
        header('Content-Type: text/plain; charset=utf-8');
        echo 'Sesi formulir tidak valid. Muat ulang halaman sebelum menyimpan.';
        exit;
    }
}

if (!$programReady) {
    http_response_code(503);
} elseif (array_key_exists('id', $_GET)) {
    $existingProgram = $programId && !$programCreating
        ? db()->selectOne('SELECT * FROM homepage_programs WHERE id = ?', [$programId])
        : null;
    if (!$existingProgram) {
        setFlash('error', 'Jurusan beranda tidak ditemukan.');
        redirect(base_url($programRoute));
    }
    $program = $existingProgram;
}

if ($programReady && $programForm) {
    $directoryOptions = homepageProgramDirectoryOptions();
    $previousFilter = $program['directory_filter'];
    if ($previousFilter !== null && $previousFilter !== '' && !in_array($previousFilter, $directoryOptions, true)) {
        $directoryOptions[] = $previousFilter;
    }
}

if ($programReady && $method === 'POST') {
    if (!$programForm) {
        http_response_code(405);
        header('Allow: GET');
        exit;
    }

    foreach ($programFields as $field => [$label, $maxLength]) {
        $raw = $_POST[$field] ?? '';
        $value = is_string($raw) ? trim($raw) : '';
        if (!is_string($raw) || !mb_check_encoding($value, 'UTF-8') || mb_strlen($value, 'UTF-8') > $maxLength) {
            $programErrors[] = $label . ' harus berupa teks valid maksimal ' . $maxLength . ' karakter.';
        } elseif ($field === 'name' && $value === '') {
            $programErrors[] = 'Nama jurusan wajib diisi.';
        }
        $program[$field] = $value;
    }

    $filter = $_POST['directory_filter'] ?? '';
    if (!is_string($filter) || mb_strlen($filter, 'UTF-8') > 120 || ($filter !== '' && !in_array($filter, $directoryOptions, true))) {
        $programErrors[] = 'Pilih jurusan yang tersedia untuk tautan direktori.';
    } else {
        $program['directory_filter'] = $filter === '' ? null : $filter;
    }

    $orderInput = $_POST['sort_order'] ?? null;
    $order = is_string($orderInput)
        ? filter_var($orderInput, FILTER_VALIDATE_INT, ['options' => ['min_range' => 0, 'max_range' => 65535]])
        : false;
    if ($order === false) {
        $programErrors[] = 'Urutan harus berupa angka antara 0 dan 65535.';
    } else {
        $program['sort_order'] = $order;
    }

    $visibility = $_POST['is_visible'] ?? null;
    if (!in_array($visibility, ['0', '1'], true)) {
        $programErrors[] = 'Pilih status tampilan yang tersedia.';
    } else {
        $program['is_visible'] = (int) $visibility;
    }

    if (!$programErrors) {
        $values = [
            $program['name'], $program['short_label'], $program['description'],
            $program['directory_filter'], $program['sort_order'], $program['is_visible'],
        ];

        try {
            if ($programCreating) {
                db()->insert(
                    'INSERT INTO homepage_programs (name, short_label, description, directory_filter, sort_order, is_visible)
                     VALUES (?, ?, ?, ?, ?, ?)',
                    $values
                );
            } else {
                db()->update(
                    'UPDATE homepage_programs
                     SET name = ?, short_label = ?, description = ?, directory_filter = ?, sort_order = ?, is_visible = ?
                     WHERE id = ?',
                    [...$values, $programId]
                );
            }
            setFlash('success', 'Pengaturan jurusan beranda berhasil disimpan.');
            redirect(base_url($programRoute));
        } catch (PDOException $error) {
            error_log('Jurusan Beranda: gagal menyimpan pengaturan jurusan.');
            $programErrors[] = 'Pengaturan belum tersimpan. Coba kembali.';
            http_response_code(500);
        }
    } else {
        http_response_code(422);
    }
}

if ($programReady && !$programForm) {
    $programs = db()->select(
        'SELECT id, name, short_label, directory_filter, sort_order, is_visible
         FROM homepage_programs ORDER BY sort_order, id'
    );
}

$isDashboard = true;
require_once __DIR__ . '/../../templates/header.php';
require_once __DIR__ . '/../../templates/sidebar.php';
$fieldClass = 'w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm text-slate-900 focus:border-primary-500 focus:ring-2 focus:ring-primary-500';
$buttonClass = 'inline-flex items-center rounded-lg bg-primary-700 px-4 py-2.5 text-sm font-bold text-white hover:bg-primary-800 focus-visible:ring-2 focus-visible:ring-primary-500 focus-visible:ring-offset-2';
?>

<div class="mx-auto max-w-4xl">
    <?php if ($programFlash = getFlash()): ?>
        <div class="mb-5 rounded-xl border bg-white p-4 text-sm alert-<?= e($programFlash['type']) ?>" role="status">
            <?= e($programFlash['message']) ?>
        </div>
    <?php endif; ?>

    <?php if (!$programReady): ?>
        <p class="rounded-xl border border-amber-200 bg-amber-50 p-5 text-sm text-amber-900" role="status">
            Penyimpanan jurusan beranda belum siap. Terapkan migrasi database modul ini.
        </p>
    <?php elseif ($programForm): ?>
        <a class="mb-5 inline-block text-sm font-bold text-primary-700 hover:underline" href="<?= e(base_url($programRoute)) ?>">Kembali ke daftar jurusan</a>
        <?php if ($programErrors): ?>
            <div class="mb-5 rounded-xl border border-rose-200 bg-rose-50 p-4 text-sm text-rose-800" role="alert">
                <p class="font-bold">Periksa kembali isian jurusan.</p>
                <ul class="mt-2 list-disc space-y-1 pl-5">
                    <?php foreach ($programErrors as $message): ?><li><?= e($message) ?></li><?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <form method="post" action="<?= e(base_url($programRoute . ($programCreating ? '?tambah=1' : '?id=' . $programId))) ?>" class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-7">
            <?= csrfField() ?>
            <h2 class="text-lg font-extrabold text-slate-900"><?= $programCreating ? 'Tambah jurusan' : 'Edit jurusan' ?></h2>
            <div class="mt-5 grid gap-5 sm:grid-cols-2">
                <?php foreach ($programFields as $field => [$label, $maxLength]): ?>
                    <div class="<?= $field === 'description' ? 'sm:col-span-2' : '' ?>">
                        <label for="<?= e($field) ?>" class="mb-1.5 block text-sm font-bold text-slate-800"><?= e($label) ?></label>
                        <?php if ($field === 'description'): ?>
                            <textarea id="description" name="description" rows="3" maxlength="<?= $maxLength ?>" class="<?= e($fieldClass) ?>"><?= e($program['description']) ?></textarea>
                        <?php else: ?>
                            <input type="text" id="<?= e($field) ?>" name="<?= e($field) ?>" value="<?= e($program[$field]) ?>"
                                maxlength="<?= $maxLength ?>"<?= $field === 'name' ? ' required' : '' ?> class="<?= e($fieldClass) ?>">
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
                <div class="sm:col-span-2">
                    <label for="directory_filter" class="mb-1.5 block text-sm font-bold text-slate-800">Tautan direktori alumni</label>
                    <select id="directory_filter" name="directory_filter" aria-describedby="directory-hint" class="<?= e($fieldClass) ?>">
                        <option value="">Tanpa tautan direktori</option>
                        <?php foreach ($directoryOptions as $option): ?>
                            <option value="<?= e($option) ?>"<?= $program['directory_filter'] === $option ? ' selected' : '' ?>><?= e($option) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <p id="directory-hint" class="mt-1 text-xs text-slate-600">Pilih jurusan yang dipakai di data alumni agar kartu membuka hasil direktori yang sesuai.</p>
                </div>
                <div>
                    <label for="sort_order" class="mb-1.5 block text-sm font-bold text-slate-800">Urutan</label>
                    <input type="number" id="sort_order" name="sort_order" min="0" max="65535" required
                        value="<?= (int) $program['sort_order'] ?>" aria-describedby="order-hint" class="<?= e($fieldClass) ?>">
                    <p id="order-hint" class="mt-1 text-xs text-slate-600">Angka lebih kecil tampil lebih dulu.</p>
                </div>
                <div>
                    <label for="is_visible" class="mb-1.5 block text-sm font-bold text-slate-800">Tampilan di beranda</label>
                    <select id="is_visible" name="is_visible" class="<?= e($fieldClass) ?>">
                        <option value="1"<?= (int) $program['is_visible'] === 1 ? ' selected' : '' ?>>Tampilkan</option>
                        <option value="0"<?= (int) $program['is_visible'] === 0 ? ' selected' : '' ?>>Sembunyikan</option>
                    </select>
                </div>
            </div>
            <button type="submit" class="<?= e($buttonClass) ?> mt-6">Simpan jurusan</button>
        </form>
    <?php else: ?>
        <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
            <h2 class="text-lg font-extrabold text-slate-900">Daftar jurusan beranda</h2>
            <a class="<?= e($buttonClass) ?>" href="<?= e(base_url($programRoute . '?tambah=1')) ?>">Tambah jurusan</a>
        </div>
        <?php if (!$programs): ?>
            <p class="rounded-xl border border-dashed border-slate-300 bg-white p-6 text-sm text-slate-600">Belum ada jurusan beranda.</p>
        <?php else: ?>
            <ul class="divide-y divide-slate-200 rounded-xl border border-slate-200 bg-white">
                <?php foreach ($programs as $record): ?>
                    <li class="flex flex-col gap-3 p-4 sm:flex-row sm:items-center sm:justify-between">
                        <div class="min-w-0">
                            <h3 class="break-words font-extrabold text-slate-900"><?= e($record['name']) ?></h3>
                            <p class="mt-1 flex flex-wrap items-center gap-x-3 gap-y-1 text-xs text-slate-600">
                                <?php if ($record['short_label'] !== ''): ?><span><?= e($record['short_label']) ?></span><?php endif; ?>
                                <span>Urutan <?= (int) $record['sort_order'] ?></span>
                                <span class="rounded-full bg-slate-100 px-2 py-1 font-semibold"><?= $record['is_visible'] ? 'Tampil' : 'Disembunyikan' ?></span>
                            </p>
                            <?php if ($record['directory_filter'] !== null && $record['directory_filter'] !== ''): ?>
                                <p class="mt-1 break-words text-xs text-slate-600">Direktori alumni · <?= e($record['directory_filter']) ?></p>
                            <?php endif; ?>
                        </div>
                        <a href="<?= e(base_url($programRoute . '?id=' . $record['id'])) ?>" class="shrink-0 text-sm font-bold text-primary-700 hover:underline" aria-label="Edit jurusan <?= e($record['name']) ?>">Edit jurusan</a>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/../../templates/footer_sidebar.php'; ?>
<?php require_once __DIR__ . '/../../templates/footer.php'; ?>
