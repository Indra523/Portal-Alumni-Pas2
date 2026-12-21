<?php

requireRole('admin');
require_once __DIR__ . '/../../lib/admin_alumni.php';
require_once __DIR__ . '/../../lib/upload.php';

$db = db();
$filters = adminAlumniFilters($_GET);
$returnPage = filter_var($_GET['page'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 2]]);
if ($returnPage) {
    $filters['page'] = $returnPage;
}
$returnUrl = adminAlumniUrl('/admin/alumni', $filters);
$id = filter_var($_GET['id'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$alumni = $id ? $db->selectOne(
    "SELECT a.*, u.email, u.status AS user_status
     FROM alumni a JOIN users u ON u.id = a.user_id WHERE a.id = ? AND u.role = 'alumni'",
    [$id]
) : null;

if (!$alumni) {
    setFlash('warning', 'Data alumni tidak ditemukan.');
    redirect($returnUrl);
}

$userId = (int) $alumni['user_id'];
$detailUrl = adminAlumniUrl('/admin/alumni/detail', ['id' => $id] + $filters);
$actionUrl = adminAlumniUrl('/admin/alumni/edit', ['id' => $id] + $filters);
$jurusanOptions = $config['jurusans'] ?? [];
$currentYear = (int) date('Y');

$values = [];
foreach (ADMIN_ALUMNI_PROFILE_FIELDS as $field) {
    $values[$field] = (string) ($alumni[$field] ?? '');
}
$isPublic = !empty($alumni['is_public']);
$accountStatus = (string) ($alumni['user_status'] ?? 'active');
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = $_POST['csrf_token'] ?? null;
    if (!is_string($token) || isCSRFTokenExpired() || !validateCSRFToken($token)) {
        http_response_code(403);
        exit('Sesi formulir tidak valid. Muat ulang halaman dan coba lagi.');
    }

    $values = adminAlumniReadPostValues($_POST);
    $isPublic = ($_POST['is_public'] ?? '') === '1';
    $requestedStatus = is_string($_POST['user_status'] ?? null) ? trim($_POST['user_status']) : $accountStatus;
    if (isset(ADMIN_ALUMNI_ACCOUNT_STATES[$requestedStatus])) {
        $accountStatus = $requestedStatus;
    }
    $password = $_POST['password'] ?? null;

    $effectiveJurusanOpts = (!empty($values['jurusan']) && $values['jurusan'] === ($alumni['jurusan'] ?? '') && !in_array($values['jurusan'], $jurusanOptions, true))
        ? array_merge([$values['jurusan']], $jurusanOptions)
        : $jurusanOptions;
    $errors = adminAlumniValidateInput($values, $effectiveJurusanOpts, $currentYear, is_string($password) ? $password : null, false);

    $upload = ['error' => null, 'path' => null, 'uploader' => null, 'filename' => null];
    if (!$errors) {
        $upload = adminAlumniProcessAvatarUpload($_FILES);
        if ($upload['error']) {
            $errors['foto_profil'] = $upload['error'];
        }
    }

    if (!$errors) {
        $photoRel = $upload['path'] ?: ($alumni['foto_profil'] ?? null);
        $db->beginTransaction();
        try {
            $db->update(
                'UPDATE alumni SET
                    nama_lengkap = ?, nisn = ?, nik = ?, jenis_kelamin = ?, tempat_lahir = ?, tanggal_lahir = ?,
                    tahun_lulus = ?, jurusan = ?, no_hp = ?, alamat = ?, foto_profil = ?,
                    status_utama = ?, nama_perusahaan = ?, posisi = ?, nama_pt = ?, jurusan_pt = ?,
                    nama_usaha = ?, bidang_usaha = ?, is_public = ?
                 WHERE id = ?',
                [
                    $values['nama_lengkap'],
                    $values['nisn'] ?: null,
                    $values['nik'] ?: null,
                    $values['jenis_kelamin'] ?: null,
                    $values['tempat_lahir'] ?: null,
                    $values['tanggal_lahir'] ?: null,
                    $values['tahun_lulus'],
                    $values['jurusan'],
                    $values['no_hp'] ?: null,
                    $values['alamat'] ?: null,
                    $photoRel,
                    $values['status_utama'] ?: null,
                    $values['status_utama'] === 'bekerja' ? ($values['nama_perusahaan'] ?: null) : null,
                    $values['status_utama'] === 'bekerja' ? ($values['posisi'] ?: null) : null,
                    $values['status_utama'] === 'kuliah' ? ($values['nama_pt'] ?: null) : null,
                    $values['status_utama'] === 'kuliah' ? ($values['jurusan_pt'] ?: null) : null,
                    $values['status_utama'] === 'wirausaha' ? ($values['nama_usaha'] ?: null) : null,
                    $values['status_utama'] === 'wirausaha' ? ($values['bidang_usaha'] ?: null) : null,
                    $isPublic ? 1 : 0,
                    $id,
                ]
            );
            if (is_string($password) && $password !== '') {
                $hash = password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]);
                $db->update("UPDATE users SET email = ?, password = ?, status = ? WHERE id = ? AND role = 'alumni'", [$values['email'], $hash, $accountStatus, $userId]);
            } else {
                $db->update("UPDATE users SET email = ?, status = ? WHERE id = ? AND role = 'alumni'", [$values['email'], $accountStatus, $userId]);
            }
            logActivity(getUserId(), 'Update Alumni Profile', "Alumni ID: $id");
            $db->commit();
            setFlash('success', 'Perubahan data alumni berhasil disimpan.');
            header('Location: ' . $detailUrl, true, 303);
            exit;
        } catch (PDOException $error) {
            $db->rollback();
            if ($upload['uploader'] && $upload['filename']) {
                $upload['uploader']->delete($upload['filename']);
            }
            if ((int) ($error->errorInfo[1] ?? 0) === 1062) {
                $errors['email'] = 'Alamat email sudah digunakan oleh akun lain.';
            } else {
                error_log('Alumni update failed: ' . $error->getCode());
                $errors['general'] = 'Perubahan belum tersimpan. Coba lagi.';
            }
        }
    }
}

$formMode = 'edit';
$currentPhotoUrl = adminAlumniAvatar($alumni['foto_profil'] ?? null);
$pageTitle = 'Edit Alumni';
$pageSubtitle = 'Perbarui profil lengkap, kontak, dan akses akun alumni.';
?>
<?php require __DIR__ . '/../../templates/header.php'; ?>
<?php require __DIR__ . '/../../templates/sidebar.php'; ?>

<div class="admin-alumni">
    <a class="alumni-admin-link alumni-admin-back" href="<?= e($returnUrl) ?>"><span aria-hidden="true">←</span> Kembali ke Daftar Alumni</a>
    <?php require __DIR__ . '/../../templates/admin_alumni_form.php'; ?>
</div>

<?php require __DIR__ . '/../../templates/footer_sidebar.php'; ?>
</main>
</body>
</html>
