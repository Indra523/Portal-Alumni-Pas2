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
$pageSubtitle = 'Kelola cerita inspiratif, sorotan slider publik, dan profil pilihan beranda.';
$spotlightRoute = '/admin/kiprah-alumni';
$spotlightDb = db();
$spotlightReady = spotlightTableAvailable();
$spotlightStatuses = ['draft' => 'Draf', 'published' => 'Terbit', 'archived' => 'Arsip'];
$spotlightFields = [
    'name' => ['Nama alumni', 120, true, 'text'],
    'program' => ['Jurusan SMK Pasundan 2', 120, true, 'text'],
    'graduation_year' => ['Tahun lulus', 4, false, 'number'],
    'field' => ['Bidang kiprah', 120, false, 'text'],
    'headline' => ['Judul kisah', 180, true, 'text'],
    'summary' => ['Ringkasan kartu & kutipan', 350, true, 'textarea'],
    'story' => ['Perjalanan alumni', 12000, true, 'textarea'],
    'achievements' => ['Prestasi atau proyek', 6000, false, 'textarea'],
    'portfolio_url' => ['Tautan portofolio', 500, false, 'url'],
];
$spotlightId = isset($_GET['id']) && is_string($_GET['id'])
    ? filter_var($_GET['id'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 2147483647]])
    : false;
$spotlightCreating = ($_GET['tambah'] ?? null) === '1';
$spotlightForm = $spotlightCreating || $spotlightId !== false;
$spotlightProfile = ['status' => 'published', 'featured' => 1, 'is_demo' => 0, 'photo' => null];
if ($spotlightCreating) {
    $spotlightProfile = ['status' => 'draft', 'featured' => 0, 'is_demo' => 0, 'photo' => null];
}
$spotlightErrors = [];

$rawSearch = $_GET['q'] ?? '';
$search = is_string($rawSearch) && mb_check_encoding($rawSearch, 'UTF-8')
    ? mb_substr(trim($rawSearch), 0, 120, 'UTF-8') : '';
$filter = is_string($_GET['status'] ?? null) && isset($spotlightStatuses[$_GET['status']]) ? $_GET['status'] : '';
$jurusanFilter = is_string($_GET['jurusan'] ?? null) && isset(SPOTLIGHT_PROGRAM_FILTERS[$_GET['jurusan']]) ? $_GET['jurusan'] : '';
$featuredOnlyFilter = ($_GET['featured'] ?? null) === '1';

$adminListUrl = static function (array $extra = []) use ($spotlightRoute, $search, $filter, $jurusanFilter, $featuredOnlyFilter): string {
    $q = [];
    if ($search !== '') $q['q'] = $search;
    if ($filter !== '') $q['status'] = $filter;
    if ($jurusanFilter !== '') $q['jurusan'] = $jurusanFilter;
    if ($featuredOnlyFilter) $q['featured'] = '1';
    $q = array_merge($q, $extra);
    $q = array_filter($q, static fn($v): bool => $v !== null && $v !== '');
    return base_url($spotlightRoute . ($q ? '?' . http_build_query($q) : ''));
};

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    if (!is_string($_POST['csrf_token'] ?? null) || isCSRFTokenExpired()) {
        http_response_code(403);
        header('Content-Type: text/plain; charset=utf-8');
        echo 'Sesi formulir tidak valid. Muat ulang halaman sebelum menyimpan.';
        exit;
    }
    csrfVerify();
}

// Aksi cepat di halaman daftar (toggle featured, ubah status, hapus)
$quickAction = is_string($_POST['quick_action'] ?? null) ? $_POST['quick_action'] : '';
if ($spotlightReady && ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && !$spotlightForm && $quickAction !== '') {
    $targetId = filter_var($_POST['target_id'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    if ($targetId) {
        $existing = $spotlightDb->selectOne('SELECT id, name, photo, featured, status FROM alumni_spotlights WHERE id = ?', [$targetId]);
        if ($existing) {
            if ($quickAction === 'toggle_featured') {
                $nextFeatured = empty($existing['featured']) ? 1 : 0;
                $spotlightDb->update('UPDATE alumni_spotlights SET featured = ? WHERE id = ?', [$nextFeatured, $targetId]);
                setFlash('success', $nextFeatured ? 'Profil ditambahkan ke Sorotan Utama & Beranda.' : 'Profil dilepas dari Sorotan Utama & Beranda.');
            } elseif (in_array($quickAction, ['published', 'draft', 'archived'], true)) {
                $spotlightDb->update('UPDATE alumni_spotlights SET status = ? WHERE id = ?', [$quickAction, $targetId]);
                setFlash('success', 'Status publikasi diperbarui menjadi ' . $spotlightStatuses[$quickAction] . '.');
            } elseif ($quickAction === 'delete') {
                $spotlightDb->delete('DELETE FROM alumni_spotlights WHERE id = ?', [$targetId]);
                spotlightAdminRemoveUpload(spotlightUploadPath(), $existing['photo'] ?? null);
                setFlash('success', 'Profil kiprah "' . $existing['name'] . '" berhasil dihapus.');
            }
        }
    }
    header('Location: ' . $adminListUrl(), true, 303);
    exit;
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

if ($spotlightReady && ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && $spotlightForm) {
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

$stats = $spotlightReady ? spotlightAdminStats() : ['total' => 0, 'published' => 0, 'featured' => 0, 'draft' => 0, 'archived' => 0];
$spotlights = [];
$pageCount = 1;
$currentListPage = 1;
$totalFiltered = 0;

if ($spotlightReady && !$spotlightForm) {
    $params = [];
    $where = ' WHERE 1 = 1';
    if ($search !== '') {
        $term = '%' . strtr($search, ['=' => '==', '%' => '=%', '_' => '=_']) . '%';
        $where .= " AND (name LIKE ? ESCAPE '=' OR headline LIKE ? ESCAPE '=' OR field LIKE ? ESCAPE '=' OR program LIKE ? ESCAPE '=')";
        array_push($params, $term, $term, $term, $term);
    }
    if ($filter !== '') {
        $where .= ' AND status = ?';
        $params[] = $filter;
    }
    if ($jurusanFilter !== '') {
        $likes = [];
        foreach (SPOTLIGHT_PROGRAM_FILTERS[$jurusanFilter]['patterns'] as $pattern) {
            $likes[] = 'program LIKE ?';
            $params[] = '%' . $pattern . '%';
        }
        $where .= ' AND (' . implode(' OR ', $likes) . ')';
    }
    if ($featuredOnlyFilter) {
        $where .= ' AND featured = 1';
    }

    $totalFiltered = (int) $spotlightDb->count('SELECT COUNT(*) FROM alumni_spotlights' . $where, $params);
    $pageCount = max(1, (int) ceil($totalFiltered / 12));
    $currentListPage = min($pageCount, max(1, is_string($_GET['page'] ?? null) ? (int) $_GET['page'] : 1));
    $offset = ($currentListPage - 1) * 12;
    $spotlights = $spotlightDb->select(
        'SELECT id, name, headline, program, graduation_year, field, photo, status, featured, is_demo, slug
         FROM alumni_spotlights' . $where . ' ORDER BY featured DESC, updated_at DESC, id DESC LIMIT 12 OFFSET ' . $offset,
        $params
    );
}

$isDashboard = true;
require_once __DIR__ . '/../../templates/header.php';
require_once __DIR__ . '/../../templates/sidebar.php';
?>

<div class="admin-alumni">
    <?php if (!$spotlightReady): ?>
        <section class="alumni-admin-list">
            <div class="alumni-admin-intro">
                <p class="alumni-admin-muted" role="status">
                    Penyimpanan Kiprah Alumni belum siap. Terapkan migrasi database modul ini sebelum mengelola profil.
                </p>
            </div>
        </section>
    <?php elseif ($spotlightForm): ?>
        <a class="alumni-admin-link alumni-admin-back" href="<?= e(base_url($spotlightRoute)) ?>"><span aria-hidden="true">&larr;</span> Kembali ke Daftar Kiprah</a>

        <section class="alumni-admin-list alumni-admin-create alumni-admin-fullform" aria-labelledby="kiprah-form-title">
            <div class="alumni-admin-intro">
                <div>
                    <h2 id="kiprah-form-title"><?= $spotlightCreating ? 'Tambah Profil Kiprah Alumni' : 'Edit Profil Kiprah Alumni' ?></h2>
                    <p><?= $spotlightCreating ? 'Tulis kisah inspiratif, prestasi, dan unggah potret alumni SMK Pasundan 2 Bandung.' : 'Perbarui kisah perjalanan, prestasi, foto, dan pengaturan sorotan publik.' ?></p>
                </div>
                <?php if (!$spotlightCreating && ($spotlightProfile['status'] ?? '') === 'published' && empty($spotlightErrors)): ?>
                    <div class="alumni-admin-actions">
                        <a class="alumni-admin-button" href="<?= e(spotlightDetailUrl((string) $spotlightProfile['slug'])) ?>" target="_blank" rel="noopener noreferrer">Lihat Profil Publik &#8599;</a>
                    </div>
                <?php endif; ?>
            </div>

            <form method="post" enctype="multipart/form-data"
                  action="<?= e(base_url($spotlightRoute . ($spotlightCreating ? '?tambah=1' : '?id=' . $spotlightId))) ?>"
                  class="alumni-admin-create-form">
                <?= csrfField() ?>
                <?php if ($spotlightErrors): ?>
                    <div class="alumni-admin-create-error" role="alert" tabindex="-1">
                        <strong>Periksa kembali isian profil:</strong>
                        <ul style="margin:.4rem 0 0 1.2rem;list-style:disc;">
                            <?php foreach ($spotlightErrors as $message): ?><li><?= e($message) ?></li><?php endforeach; ?>
                        </ul>
                    </div>
                <?php endif; ?>

                <datalist id="kiprah-program-list">
                    <?php foreach (SPOTLIGHT_OFFICIAL_PROGRAMS as $prog): ?>
                        <option value="<?= e($prog) ?>"></option>
                    <?php endforeach; ?>
                </datalist>

                <!-- 1. Identitas Alumni -->
                <fieldset>
                    <legend>1. Identitas Alumni <span class="alumni-legend-tag is-required">Wajib</span></legend>
                    <div class="alumni-admin-create-fields is-wide-grid">
                        <div class="alumni-admin-create-field alumni-span-2">
                            <label for="name">Nama alumni <span class="alumni-req-mark" aria-hidden="true">*</span></label>
                            <input id="name" type="text" name="name" maxlength="120" required
                                   placeholder="Contoh: Dimas Pratama"
                                   value="<?= e((string) ($spotlightProfile['name'] ?? '')) ?>">
                        </div>

                        <div class="alumni-admin-create-field">
                            <label for="program">Jurusan SMK Pasundan 2 <span class="alumni-req-mark" aria-hidden="true">*</span></label>
                            <input id="program" type="text" name="program" maxlength="120" required list="kiprah-program-list"
                                   placeholder="Pilih atau ketik jurusan"
                                   value="<?= e((string) ($spotlightProfile['program'] ?? '')) ?>">
                        </div>

                        <div class="alumni-admin-create-field">
                            <label for="graduation_year">Tahun lulus</label>
                            <input id="graduation_year" type="number" name="graduation_year" min="1900" max="<?= (int) date('Y') ?>"
                                   placeholder="Contoh: 2022"
                                   value="<?= e((string) ($spotlightProfile['graduation_year'] ?? '')) ?>">
                        </div>

                        <div class="alumni-admin-create-field alumni-span-2">
                            <label for="field">Bidang kiprah / profesi</label>
                            <input id="field" type="text" name="field" maxlength="120"
                                   placeholder="Contoh: Manufaktur &amp; CNC Presisi, Wirausaha, Jaringan"
                                   value="<?= e((string) ($spotlightProfile['field'] ?? '')) ?>">
                        </div>
                    </div>
                </fieldset>

                <!-- 2. Foto & Portofolio -->
                <?php $savedPhotoUrl = !empty($spotlightProfile['slug']) ? spotlightPhotoUrl($spotlightProfile['photo'] ?? null, (string) $spotlightProfile['slug']) : null; ?>
                <fieldset>
                    <legend>2. Foto Profil &amp; Tautan Portofolio <span class="alumni-legend-tag is-optional">Opsional</span></legend>
                    <div class="alumni-admin-create-fields is-wide-grid">
                        <div class="alumni-admin-create-field alumni-span-full">
                            <label for="add-photo">Foto potret alumni</label>
                            <div class="alumni-photo-upload">
                                <div class="alumni-photo-preview" id="add-photo-preview" aria-hidden="true">
                                    <?php if ($savedPhotoUrl): ?>
                                        <img src="<?= e($savedPhotoUrl) ?>" alt="">
                                    <?php else: ?>
                                        <span>Foto</span>
                                    <?php endif; ?>
                                </div>
                                <div class="alumni-photo-input-col">
                                    <input id="add-photo" type="file" name="photo" accept="image/jpeg,image/png,image/webp" aria-describedby="photo-hint">
                                    <p id="photo-hint" class="alumni-admin-create-hint">Format JPG, PNG, atau WEBP maksimal 2 MB. Pratinjau langsung muncul sebelum disimpan.</p>
                                    <?php if ($savedPhotoUrl): ?>
                                        <label style="display:inline-flex;align-items:center;gap:.45rem;margin-top:.35rem;font-size:.82rem;color:#b91c1c;font-weight:600;cursor:pointer;">
                                            <input type="checkbox" name="remove_photo" value="1" <?= !empty($removePhoto) ? 'checked' : '' ?>>
                                            Hapus foto yang tersimpan
                                        </label>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>

                        <div class="alumni-admin-create-field alumni-span-full">
                            <label for="portfolio_url">Tautan portofolio / profil profesional</label>
                            <input id="portfolio_url" type="url" name="portfolio_url" maxlength="500"
                                   placeholder="https://linkedin.com/in/... atau https://portofolio.contoh.id"
                                   value="<?= e((string) ($spotlightProfile['portfolio_url'] ?? '')) ?>">
                        </div>
                    </div>
                </fieldset>

                <!-- 3. Cerita & Prestasi -->
                <fieldset>
                    <legend>3. Kisah Perjalanan &amp; Prestasi <span class="alumni-legend-tag is-required">Konten Utama</span></legend>
                    <div class="alumni-admin-create-fields is-wide-grid">
                        <div class="alumni-admin-create-field alumni-span-full">
                            <label for="headline">Judul kisah <span class="alumni-req-mark" aria-hidden="true">*</span></label>
                            <input id="headline" type="text" name="headline" maxlength="180" required
                                   placeholder="Contoh: Menjaga Presisi Komponen Mesin Industri dengan Kalibrasi Terjadwal"
                                   value="<?= e((string) ($spotlightProfile['headline'] ?? '')) ?>">
                        </div>

                        <div class="alumni-admin-create-field alumni-span-full">
                            <label for="summary">Ringkasan untuk kartu &amp; kutipan sorotan <span class="alumni-req-mark" aria-hidden="true">*</span></label>
                            <textarea id="summary" name="summary" rows="3" maxlength="350" required
                                      placeholder="Tulis 1–2 kalimat menarik yang tampil di slider sorotan dan kartu daftar..."><?= e((string) ($spotlightProfile['summary'] ?? '')) ?></textarea>
                            <p class="alumni-admin-create-hint" id="summary-counter">Maksimal 350 karakter.</p>
                        </div>

                        <div class="alumni-admin-create-field alumni-span-2">
                            <label for="story">Perjalanan alumni setelah lulus <span class="alumni-req-mark" aria-hidden="true">*</span></label>
                            <textarea id="story" name="story" rows="8" maxlength="12000" required
                                      placeholder="Ceritakan pengalaman belajar di SMK Pasundan 2 hingga kiprah di dunia kerja atau usaha..."><?= e((string) ($spotlightProfile['story'] ?? '')) ?></textarea>
                            <p class="alumni-admin-create-hint">Pisahkan paragraf dengan satu baris kosong.</p>
                        </div>

                        <div class="alumni-admin-create-field">
                            <label for="achievements">Prestasi atau proyek nyata</label>
                            <textarea id="achievements" name="achievements" rows="8" maxlength="6000" aria-describedby="achievements-hint"
                                      placeholder="Prestasi 1&#10;Prestasi 2&#10;Prestasi 3"><?= e((string) ($spotlightProfile['achievements'] ?? '')) ?></textarea>
                            <p id="achievements-hint" class="alumni-admin-create-hint">Tulis satu prestasi atau proyek pada setiap baris.</p>
                        </div>
                    </div>
                </fieldset>

                <!-- 4. Pengaturan Publikasi & Sorotan -->
                <fieldset>
                    <legend>4. Pengaturan Publikasi &amp; Sorotan <span class="alumni-legend-tag is-optional">Visibilitas</span></legend>
                    <div class="alumni-admin-create-fields is-wide-grid">
                        <div class="alumni-admin-create-field">
                            <label for="status">Status publikasi</label>
                            <select id="status" name="status">
                                <?php foreach ($spotlightStatuses as $value => $label): ?>
                                    <option value="<?= e($value) ?>" <?= ($spotlightProfile['status'] ?? 'draft') === $value ? 'selected' : '' ?>><?= e($label) ?></option>
                                <?php endforeach; ?>
                            </select>
                            <p class="alumni-admin-create-hint">Hanya profil berstatus Terbit yang tampil di portal publik.</p>
                        </div>

                        <div class="alumni-admin-create-field alumni-span-2">
                            <div class="alumni-publish-switch-card" style="margin-bottom:.65rem;">
                                <div class="alumni-publish-switch-copy">
                                    <label for="kiprah-featured-switch" class="alumni-publish-switch-title">Jadikan Sorotan Utama &amp; Beranda</label>
                                    <p class="alumni-admin-create-hint">Muncul pada slider highlight `/kiprah-alumni` dan bagian Kiprah Alumni di Beranda.</p>
                                </div>
                                <label class="alumni-switch-control" for="kiprah-featured-switch">
                                    <input id="kiprah-featured-switch" class="alumni-switch-input" type="checkbox" switch role="switch"
                                           name="featured" value="1" <?= !empty($spotlightProfile['featured']) ? 'checked' : '' ?>>
                                    <span class="alumni-switch-state" data-state="<?= !empty($spotlightProfile['featured']) ? 'active' : 'closed' ?>">
                                        <?= !empty($spotlightProfile['featured']) ? 'Sorotan' : 'Biasa' ?>
                                    </span>
                                </label>
                            </div>

                            <label style="display:inline-flex;align-items:center;gap:.5rem;font-size:.875rem;font-weight:600;color:#475569;cursor:pointer;">
                                <input type="checkbox" name="is_demo" value="1" <?= !empty($spotlightProfile['is_demo']) ? 'checked' : '' ?>>
                                Tandai sebagai profil demo fiktif
                            </label>
                        </div>
                    </div>
                </fieldset>

                <div class="alumni-admin-create-actions">
                    <a href="<?= e(base_url($spotlightRoute)) ?>" class="alumni-admin-link">Batal</a>
                    <button type="submit" class="alumni-admin-button is-primary">
                        <?= $spotlightCreating ? 'Simpan Profil Kiprah' : 'Simpan Perubahan' ?>
                    </button>
                </div>
            </form>
        </section>
    <?php else: ?>
        <!-- KPI Strip -->
        <section style="display:grid;grid-template-columns:repeat(auto-fit,minmax(170px,1fr));gap:.85rem;" aria-label="Ringkasan Kiprah Alumni">
            <div class="alumni-admin-list" style="padding:1rem 1.2rem;">
                <span class="alumni-admin-muted" style="font-size:.78rem;font-weight:700;">Total Kisah</span>
                <strong style="display:block;font-size:1.6rem;font-weight:800;margin-top:.15rem;"><?= number_format($stats['total'], 0, ',', '.') ?></strong>
            </div>
            <div class="alumni-admin-list" style="padding:1rem 1.2rem;">
                <span class="alumni-admin-muted" style="font-size:.78rem;font-weight:700;">Sudah Terbit</span>
                <strong style="display:block;font-size:1.6rem;font-weight:800;color:#047857;margin-top:.15rem;"><?= number_format($stats['published'], 0, ',', '.') ?></strong>
            </div>
            <div class="alumni-admin-list" style="padding:1rem 1.2rem;">
                <span class="alumni-admin-muted" style="font-size:.78rem;font-weight:700;">Sorotan Slider &amp; Beranda</span>
                <strong style="display:block;font-size:1.6rem;font-weight:800;color:#1747be;margin-top:.15rem;"><?= number_format($stats['featured'], 0, ',', '.') ?></strong>
            </div>
            <div class="alumni-admin-list" style="padding:1rem 1.2rem;">
                <span class="alumni-admin-muted" style="font-size:.78rem;font-weight:700;">Masih Draf / Arsip</span>
                <strong style="display:block;font-size:1.6rem;font-weight:800;color:#b45309;margin-top:.15rem;"><?= number_format($stats['draft'] + $stats['archived'], 0, ',', '.') ?></strong>
            </div>
        </section>

        <section class="alumni-admin-list" aria-labelledby="kiprah-list-title">
            <div class="alumni-admin-intro">
                <div>
                    <h2 id="kiprah-list-title">Daftar Kiprah Alumni</h2>
                    <p><?= number_format($totalFiltered, 0, ',', '.') ?> profil ditemukan<?= $featuredOnlyFilter || $filter !== '' || $jurusanFilter !== '' || $search !== '' ? ' sesuai filter' : '' ?></p>
                </div>
                <div class="alumni-admin-actions">
                    <a class="alumni-admin-button" href="<?= e(base_url('/kiprah-alumni')) ?>" target="_blank" rel="noopener noreferrer">Pratinjau Halaman Publik &#8599;</a>
                    <a class="alumni-admin-button is-primary" href="<?= e(base_url($spotlightRoute . '?tambah=1')) ?>">+ Tambah Kiprah Alumni</a>
                </div>
            </div>

            <div class="alumni-admin-toolbar">
                <nav class="alumni-admin-tabs" aria-label="Filter cepat kiprah">
                    <a href="<?= e(base_url($spotlightRoute)) ?>"<?= !$featuredOnlyFilter && $filter === '' ? ' aria-current="page"' : '' ?>>Semua <span><?= $stats['total'] ?></span></a>
                    <a href="<?= e(base_url($spotlightRoute . '?status=published')) ?>"<?= !$featuredOnlyFilter && $filter === 'published' ? ' aria-current="page"' : '' ?>>Terbit <span><?= $stats['published'] ?></span></a>
                    <a href="<?= e(base_url($spotlightRoute . '?featured=1')) ?>"<?= $featuredOnlyFilter ? ' aria-current="page"' : '' ?>>&#9733; Pilihan Beranda <span><?= $stats['featured'] ?></span></a>
                    <a href="<?= e(base_url($spotlightRoute . '?status=draft')) ?>"<?= !$featuredOnlyFilter && $filter === 'draft' ? ' aria-current="page"' : '' ?>>Draf <span><?= $stats['draft'] ?></span></a>
                    <a href="<?= e(base_url($spotlightRoute . '?status=archived')) ?>"<?= !$featuredOnlyFilter && $filter === 'archived' ? ' aria-current="page"' : '' ?>>Arsip <span><?= $stats['archived'] ?></span></a>
                </nav>

                <form method="get" action="<?= e(base_url($spotlightRoute)) ?>" class="alumni-admin-search" style="display:grid;grid-template-columns:repeat(auto-fit,minmax(175px,1fr));gap:.65rem;align-items:center;">
                    <label class="sr-only" for="kiprah-search">Cari nama, judul, atau bidang</label>
                    <input id="kiprah-search" type="search" name="q" maxlength="120" value="<?= e($search) ?>" placeholder="Cari nama alumni, judul kisah, atau bidang...">
                    <select name="status" aria-label="Filter status">
                        <option value="">Semua status</option>
                        <?php foreach ($spotlightStatuses as $val => $lbl): ?>
                            <option value="<?= e($val) ?>" <?= $filter === $val ? 'selected' : '' ?>><?= e($lbl) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <select name="jurusan" aria-label="Filter jurusan">
                        <option value="">Semua jurusan</option>
                        <?php foreach (SPOTLIGHT_PROGRAM_FILTERS as $jKey => $jMeta): ?>
                            <option value="<?= e($jKey) ?>" <?= $jurusanFilter === $jKey ? 'selected' : '' ?>><?= e($jMeta['short']) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <?php if ($featuredOnlyFilter): ?><input type="hidden" name="featured" value="1"><?php endif; ?>
                    <button type="submit" class="alumni-admin-button is-primary">Terapkan</button>
                </form>
            </div>

            <?php if (!$spotlights): ?>
                <div style="padding:2rem;text-align:center;">
                    <p class="alumni-admin-muted">Belum ada profil kiprah alumni yang cocok dengan filter saat ini.</p>
                </div>
            <?php else: ?>
                <div class="alumni-admin-table-wrap">
                    <table class="alumni-admin-table">
                        <thead>
                            <tr>
                                <th scope="col">Alumni &amp; Jurusan</th>
                                <th scope="col">Judul Kisah &amp; Bidang</th>
                                <th scope="col">Status</th>
                                <th scope="col">Aksi Cepat</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($spotlights as $record): ?>
                                <?php
                                $recId = (int) $record['id'];
                                $recPhoto = spotlightPhotoUrl($record['photo'] ?? null, (string) $record['slug']);
                                $isPub = ($record['status'] ?? '') === 'published';
                                $isFeat = !empty($record['featured']);
                                $badgeState = match ($record['status'] ?? '') {
                                    'published' => 'active',
                                    'archived' => 'rejected',
                                    default => 'pending',
                                };
                                ?>
                                <tr>
                                    <th scope="row" class="alumni-admin-identity">
                                        <div style="display:flex;align-items:center;gap:.75rem;">
                                            <span class="alumni-admin-avatar" aria-hidden="true">
                                                <?php if ($recPhoto): ?>
                                                    <img src="<?= e($recPhoto) ?>" alt="" width="40" height="40" loading="lazy">
                                                <?php else: ?>
                                                    <?= e(getInitials((string) $record['name'])) ?>
                                                <?php endif; ?>
                                            </span>
                                            <div class="alumni-admin-id-text">
                                                <a class="alumni-admin-name-link" href="<?= e(base_url($spotlightRoute . '?id=' . $recId)) ?>"><?= e((string) $record['name']) ?></a>
                                                <span class="alumni-admin-submeta">
                                                    <?= e((string) $record['program']) ?>
                                                    <?= !empty($record['graduation_year']) ? ' · Lulus ' . (int) $record['graduation_year'] : '' ?>
                                                </span>
                                            </div>
                                        </div>
                                    </th>
                                    <td>
                                        <div style="font-weight:700;color:#13274c;line-height:1.35;"><?= e((string) $record['headline']) ?></div>
                                        <?php if (!empty($record['field'])): ?>
                                            <span class="alumni-admin-submeta"><?= e((string) $record['field']) ?></span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <div style="display:flex;flex-wrap:wrap;gap:.35rem;align-items:center;">
                                            <span class="alumni-admin-badge" data-status="<?= e($badgeState) ?>"><?= e($spotlightStatuses[$record['status']] ?? $record['status']) ?></span>
                                            <?php if ($isFeat): ?>
                                                <span class="alumni-type-pill tone-blue">&#9733; Pilihan</span>
                                            <?php endif; ?>
                                            <?php if (!empty($record['is_demo'])): ?>
                                                <span class="alumni-type-pill tone-amber">Demo</span>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                    <td class="alumni-admin-row-action">
                                        <div class="alumni-admin-row-actions">
                                            <form method="post" action="<?= e($adminListUrl(['page' => $currentListPage > 1 ? $currentListPage : ''])) ?>" style="display:inline;">
                                                <?= csrfField() ?>
                                                <input type="hidden" name="target_id" value="<?= $recId ?>">
                                                <button type="submit" name="quick_action" value="toggle_featured"
                                                        class="alumni-admin-button alumni-row-edit-btn<?= $isFeat ? ' is-primary' : '' ?>">
                                                    <?= $isFeat ? '&#9733; Pilihan Aktif' : '+ Jadikan Pilihan' ?>
                                                </button>
                                            </form>
                                            <?php if ($isPub): ?>
                                                <a class="alumni-admin-button alumni-row-edit-btn" href="<?= e(spotlightDetailUrl((string) $record['slug'])) ?>" target="_blank" rel="noopener noreferrer">Lihat &#8599;</a>
                                            <?php endif; ?>
                                            <a class="alumni-admin-button alumni-row-edit-btn" href="<?= e(base_url($spotlightRoute . '?id=' . $recId)) ?>">Edit</a>
                                            <form method="post" action="<?= e($adminListUrl(['page' => $currentListPage > 1 ? $currentListPage : ''])) ?>" onsubmit="return confirm('Hapus profil kiprah alumni ini?')" style="display:inline;">
                                                <?= csrfField() ?>
                                                <input type="hidden" name="target_id" value="<?= $recId ?>">
                                                <button type="submit" name="quick_action" value="delete" class="alumni-admin-button alumni-row-edit-btn is-danger">Hapus</button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <?php if ($pageCount > 1): ?>
                    <div class="alumni-admin-pages">
                        <p>Halaman <?= $currentListPage ?> dari <?= $pageCount ?> (<?= number_format($totalFiltered, 0, ',', '.') ?> profil)</p>
                        <nav class="alumni-admin-actions" aria-label="Halaman daftar kiprah alumni">
                            <?php if ($currentListPage > 1): ?><a class="alumni-admin-link" href="<?= e($adminListUrl(['page' => $currentListPage - 1])) ?>">Sebelumnya</a><?php endif; ?>
                            <?php if ($currentListPage < $pageCount): ?><a class="alumni-admin-link" href="<?= e($adminListUrl(['page' => $currentListPage + 1])) ?>">Berikutnya</a><?php endif; ?>
                        </nav>
                    </div>
                <?php endif; ?>
            <?php endif; ?>
        </section>
    <?php endif; ?>
</div>

<?php if ($spotlightForm): ?>
<script>
(() => {
    const sw = document.getElementById('kiprah-featured-switch');
    const st = document.querySelector('.alumni-switch-state');
    if (sw && st) {
        sw.addEventListener('change', () => {
            st.dataset.state = sw.checked ? 'active' : 'closed';
            st.textContent = sw.checked ? 'Sorotan' : 'Biasa';
        });
    }
    const summary = document.getElementById('summary');
    const counter = document.getElementById('summary-counter');
    if (summary && counter) {
        const update = () => { counter.textContent = `${summary.value.length} / 350 karakter`; };
        summary.addEventListener('input', update);
        update();
    }
})();
</script>
<?php endif; ?>

<?php require_once __DIR__ . '/../../templates/footer_sidebar.php'; ?>
</main>
</body>
</html>
