<?php

requireRole('admin');
require_once __DIR__ . '/../../lib/admin_alumni.php';

$db = db();
$returnFilters = adminAlumniFilters($_GET);
$returnPage = filter_var($_GET['page'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 2]]);
if ($returnPage) {
    $returnFilters['page'] = $returnPage;
}
$returnUrl = adminAlumniUrl('/admin/alumni', $returnFilters);
$actionUrl = adminAlumniUrl('/admin/alumni/tambah', $returnFilters);
$jurusanOptions = $config['jurusans'] ?? [];
$currentYear = (int) date('Y');
$values = array_fill_keys(['nama_lengkap', 'email', 'tahun_lulus', 'jurusan'], '');
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = $_POST['csrf_token'] ?? null;
    if (!is_string($token) || isCSRFTokenExpired() || !validateCSRFToken($token)) {
        http_response_code(403);
        exit('Sesi formulir tidak valid. Muat ulang halaman dan coba lagi.');
    }
    foreach ($values as $field => $value) {
        $values[$field] = is_string($_POST[$field] ?? null) ? trim($_POST[$field]) : '';
    }
    $password = $_POST['password'] ?? null;
    if ($values['nama_lengkap'] === '' || mb_strlen($values['nama_lengkap']) > 255) {
        $errors['nama_lengkap'] = 'Isi nama lengkap dengan maksimal 255 karakter.';
    }
    if (strlen($values['email']) > 254 || !filter_var($values['email'], FILTER_VALIDATE_EMAIL)) {
        $errors['email'] = 'Masukkan alamat email yang valid.';
    }
    if (!is_string($password) || mb_strlen($password) < 8 || strlen($password) > 72 || str_contains($password, "\0")) {
        $errors['password'] = 'Gunakan kata sandi minimal 8 karakter dan maksimal 72 byte.';
    }
    if (!preg_match('/\A[0-9]{4}\z/', $values['tahun_lulus']) || (int) $values['tahun_lulus'] < 1901 || (int) $values['tahun_lulus'] > $currentYear) {
        $errors['tahun_lulus'] = 'Masukkan tahun lulus yang valid.';
    }
    if (!in_array($values['jurusan'], $jurusanOptions, true) || mb_strlen($values['jurusan']) > 100) {
        $errors['jurusan'] = 'Pilih jurusan yang tersedia.';
    }

    if (!$errors) {
        $hash = password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]);
        $db->beginTransaction();
        try {
            $userId = $db->insert("INSERT INTO users (email, password, role, status) VALUES (?, ?, 'alumni', 'active')", [$values['email'], $hash]);
            $alumniId = $db->insert(
                'INSERT INTO alumni (user_id, nama_lengkap, tahun_lulus, jurusan, is_public) VALUES (?, ?, ?, ?, 0)',
                [$userId, $values['nama_lengkap'], $values['tahun_lulus'], $values['jurusan']]
            );
            logActivity(getUserId(), 'Tambah Alumni Manual', "Alumni ID: $alumniId");
            $db->commit();
            setFlash('success', 'Akun alumni berhasil ditambahkan.');
            header('Location: ' . adminAlumniUrl('/admin/alumni/detail', ['id' => $alumniId] + $returnFilters), true, 303);
            exit;
        } catch (PDOException $error) {
            $db->rollback();
            if ((int) ($error->errorInfo[1] ?? 0) === 1062) {
                $errors['email'] = 'Alamat email sudah terdaftar.';
            } else {
                error_log('Manual alumni creation failed: ' . $error->getCode());
                $errors['general'] = 'Data alumni belum tersimpan. Coba lagi.';
            }
        }
    }
}

$groups = [
    'Identitas Alumni' => [
        'nama_lengkap' => ['id' => 'add-name', 'label' => 'Nama lengkap', 'max' => 255, 'autocomplete' => 'name', 'hint' => 'Gunakan nama sesuai ijazah.'],
        'tahun_lulus' => ['id' => 'add-year', 'label' => 'Tahun lulus', 'max' => 4, 'inputmode' => 'numeric', 'pattern' => '[0-9]{4}', 'placeholder' => 'Contoh 2024'],
        'jurusan' => ['id' => 'add-program', 'label' => 'Jurusan', 'options' => $jurusanOptions],
    ],
    'Akses Akun' => [
        'email' => ['id' => 'add-email', 'label' => 'Alamat email', 'type' => 'email', 'max' => 254, 'autocomplete' => 'username'],
        'password' => ['id' => 'add-password', 'label' => 'Kata sandi awal', 'type' => 'password', 'max' => 72, 'autocomplete' => 'new-password', 'hint' => 'Minimal 8 karakter.'],
    ],
];
$pageTitle = 'Tambah Alumni';
$pageSubtitle = 'Buat akun alumni dari data sekolah.';
?>
<?php require __DIR__ . '/../../templates/header.php'; ?>
<?php require __DIR__ . '/../../templates/sidebar.php'; ?>

<div class="admin-alumni">
    <a class="alumni-admin-link alumni-admin-back" href="<?= e($returnUrl) ?>"><span aria-hidden="true">←</span> Kembali ke Daftar Alumni</a>
    <div class="alumni-admin-add">
        <section class="alumni-admin-list alumni-admin-create" aria-labelledby="alumni-add-title">
            <div class="alumni-admin-intro">
                <h2 id="alumni-add-title">Data Akun Alumni</h2>
            </div>
            <form method="post" action="<?= e($actionUrl) ?>" class="alumni-admin-create-form">
                <?= csrfField() ?>
                <?php if ($errors): ?>
                    <p class="alumni-admin-create-error" tabindex="-1" role="alert"><?= e($errors['general'] ?? 'Periksa kembali kolom yang ditandai.') ?></p>
                <?php endif; ?>
                <?php foreach ($groups as $legend => $fields): ?>
                    <fieldset>
                        <legend><?= e($legend) ?></legend>
                        <div class="alumni-admin-create-fields">
                            <?php foreach ($fields as $name => $field): ?>
                                <?php
                                $fieldId = $field['id'];
                                $type = $field['type'] ?? 'text';
                                $error = $errors[$name] ?? '';
                                $hint = $field['hint'] ?? '';
                                $descriptionIds = array_filter([$hint ? $fieldId . '-hint' : '', $error ? $fieldId . '-error' : '']);
                                ?>
                                <div class="alumni-admin-create-field alumni-admin-create-<?= e($name) ?>">
                                    <label for="<?= e($fieldId) ?>"><?= e($field['label']) ?></label>
                                    <?php if (isset($field['options'])): ?>
                                        <select id="<?= e($fieldId) ?>" name="<?= e($name) ?>" required
                                                <?php if ($error): ?>aria-invalid="true" aria-describedby="<?= e($fieldId) ?>-error"<?php endif; ?>>
                                            <option value="">Pilih jurusan</option>
                                            <?php foreach ($field['options'] as $program): ?>
                                                <option value="<?= e($program) ?>"<?= $values[$name] === $program ? ' selected' : '' ?>><?= e($program) ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    <?php else: ?>
                                        <div<?= $type === 'password' ? ' class="alumni-admin-create-secret"' : '' ?>>
                                            <input id="<?= e($fieldId) ?>" type="<?= e($type) ?>" name="<?= e($name) ?>" maxlength="<?= $field['max'] ?>" required
                                                   <?php if ($type === 'password'): ?>minlength="8"<?php else: ?>value="<?= e($values[$name]) ?>"<?php endif; ?>
                                                   <?php foreach (['autocomplete', 'inputmode', 'pattern', 'placeholder'] as $attribute): ?>
                                                       <?php if (isset($field[$attribute])): ?><?= $attribute ?>="<?= e($field[$attribute]) ?>"<?php endif; ?>
                                                   <?php endforeach; ?>
                                                   <?php if ($descriptionIds): ?>aria-describedby="<?= e(implode(' ', $descriptionIds)) ?>"<?php endif; ?>
                                                   <?php if ($error): ?>aria-invalid="true"<?php endif; ?>>
                                            <?php if ($type === 'password'): ?>
                                                <button type="button" class="alumni-admin-button alumni-admin-password-toggle" aria-controls="<?= e($fieldId) ?>"
                                                        aria-label="Tampilkan kata sandi awal" aria-pressed="false" hidden>Tampilkan</button>
                                            <?php endif; ?>
                                        </div>
                                    <?php endif; ?>
                                    <?php if ($hint): ?><p id="<?= e($fieldId) ?>-hint" class="alumni-admin-create-hint"><?= e($hint) ?></p><?php endif; ?>
                                    <?php if ($error): ?><p id="<?= e($fieldId) ?>-error" class="alumni-admin-error"><?= e($error) ?></p><?php endif; ?>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </fieldset>
                <?php endforeach; ?>
                <div class="alumni-admin-create-actions">
                    <a href="<?= e($returnUrl) ?>" class="alumni-admin-link">Batal</a>
                    <button class="alumni-admin-button is-primary" type="submit">Buat Akun Alumni</button>
                </div>
            </form>
        </section>
        <aside class="alumni-admin-create-guide" aria-labelledby="alumni-add-guide">
            <h2 id="alumni-add-guide">Setelah Akun Dibuat</h2>
            <dl>
                <div>
                    <dt>Akun langsung aktif</dt>
                    <dd>Alumni bisa masuk dengan email dan kata sandi awal yang Anda berikan.</dd>
                </div>
                <div>
                    <dt>Profil diawali sebagai privat</dt>
                    <dd>Data alumni belum tampil di direktori publik.</dd>
                </div>
                <div>
                    <dt>Tinjau data yang tersimpan</dt>
                    <dd>Portal akan membuka profil alumni setelah akun berhasil dibuat.</dd>
                </div>
            </dl>
        </aside>
    </div>
</div>
<?php require __DIR__ . '/../../templates/footer_sidebar.php'; ?>
</main>
</body>
</html>
