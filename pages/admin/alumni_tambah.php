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
        $errors[] = 'Isi nama lengkap dengan maksimal 255 karakter.';
    }
    if (strlen($values['email']) > 254 || !filter_var($values['email'], FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Masukkan alamat email yang valid.';
    }
    if (!is_string($password) || mb_strlen($password) < 8 || strlen($password) > 72 || str_contains($password, "\0")) {
        $errors[] = 'Gunakan kata sandi minimal 8 karakter dan maksimal 72 byte.';
    }
    if (!preg_match('/\A[0-9]{4}\z/', $values['tahun_lulus']) || (int) $values['tahun_lulus'] < 1901 || (int) $values['tahun_lulus'] > $currentYear) {
        $errors[] = 'Masukkan tahun lulus yang valid.';
    }
    if (!in_array($values['jurusan'], $jurusanOptions, true) || mb_strlen($values['jurusan']) > 100) {
        $errors[] = 'Pilih jurusan yang tersedia.';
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
                $errors[] = 'Alamat email sudah terdaftar.';
            } else {
                error_log('Manual alumni creation failed: ' . $error->getCode());
                $errors[] = 'Data alumni belum tersimpan. Coba lagi.';
            }
        }
    }
}

$pageTitle = 'Tambah Alumni';
$pageSubtitle = 'Buat akun alumni dari data sekolah.';
?>
<?php require __DIR__ . '/../../templates/header.php'; ?>
<?php require __DIR__ . '/../../templates/sidebar.php'; ?>

<div class="admin-alumni">
    <a class="alumni-admin-link alumni-admin-back" href="<?= e($returnUrl) ?>"><span aria-hidden="true">←</span> Kembali ke Daftar Alumni</a>
    <section class="alumni-admin-list alumni-admin-profile-body" aria-labelledby="alumni-add-title">
        <h2 id="alumni-add-title" class="text-lg font-extrabold">Data Akun Alumni</h2>
        <?php if ($errors): ?>
            <ul class="alumni-admin-error" role="alert">
                <?php foreach ($errors as $error): ?><li><?= e($error) ?></li><?php endforeach; ?>
            </ul>
        <?php endif; ?>
        <form method="post" action="<?= e($actionUrl) ?>" class="alumni-admin-edit">
            <?= csrfField() ?>
            <div class="alumni-admin-fields">
                <div>
                    <label for="add-name">Nama lengkap</label>
                    <input id="add-name" name="nama_lengkap" autocomplete="name" required maxlength="255" value="<?= e($values['nama_lengkap']) ?>">
                </div>
                <div>
                    <label for="add-year">Tahun lulus</label>
                    <input id="add-year" name="tahun_lulus" inputmode="numeric" pattern="[0-9]{4}" maxlength="4" required value="<?= e($values['tahun_lulus']) ?>">
                </div>
                <div>
                    <label for="add-program">Jurusan</label>
                    <select id="add-program" name="jurusan" required>
                        <option value="">Pilih jurusan</option>
                        <?php foreach ($jurusanOptions as $program): ?>
                            <option value="<?= e($program) ?>"<?= $values['jurusan'] === $program ? ' selected' : '' ?>><?= e($program) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label for="add-email">Alamat email</label>
                    <input id="add-email" type="email" name="email" autocomplete="username" required maxlength="254" value="<?= e($values['email']) ?>">
                </div>
                <div>
                    <label for="add-password">Kata sandi awal</label>
                    <input id="add-password" type="password" name="password" autocomplete="new-password" minlength="8" maxlength="72" required aria-describedby="add-password-hint">
                    <p id="add-password-hint" class="alumni-admin-muted">Minimal 8 karakter.</p>
                </div>
            </div>
            <button class="alumni-admin-button is-primary" type="submit">Tambah Alumni</button>
        </form>
    </section>
</div>
<?php require __DIR__ . '/../../templates/footer_sidebar.php'; ?>
</main>
</body>
</html>
