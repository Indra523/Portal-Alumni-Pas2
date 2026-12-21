<?php

requireRole('admin');
require_once __DIR__ . '/../../lib/admin_perusahaan.php';
require_once __DIR__ . '/../../lib/upload.php';

$db = db();
$filters = adminCompanyFilters($_GET);
$returnPage = filter_var($_GET['page'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 2]]);
if ($returnPage) {
    $filters['page'] = $returnPage;
}
$returnUrl = adminCompanyUrl('/admin/perusahaan', $filters);
$id = filter_var($_GET['id'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$company = $id ? $db->selectOne(
    "SELECT p.*, u.email AS login_email, u.status AS user_status
     FROM perusahaan p JOIN users u ON u.id = p.user_id WHERE p.id = ? AND u.role = 'perusahaan'",
    [$id]
) : null;

if (!$company) {
    setFlash('warning', 'Data mitra perusahaan tidak ditemukan.');
    redirect($returnUrl);
}

$userId = (int) $company['user_id'];
$detailUrl = adminCompanyUrl('/admin/perusahaan/detail', ['id' => $id] + $filters);
$actionUrl = adminCompanyUrl('/admin/perusahaan/edit', ['id' => $id] + $filters);

$values = [
    'nama_perusahaan' => (string) ($company['nama_perusahaan'] ?? ''),
    'bidang_usaha' => (string) ($company['bidang_usaha'] ?? ''),
    'website' => (string) ($company['website'] ?? ''),
    'contact_person' => (string) ($company['contact_person'] ?? ''),
    'no_telp' => (string) ($company['no_telp'] ?? ''),
    'company_email' => (string) ($company['email'] ?? ''),
    'alamat' => (string) ($company['alamat'] ?? ''),
    'deskripsi' => (string) ($company['deskripsi'] ?? ''),
    'email' => (string) ($company['login_email'] ?? ''),
];
$accountStatus = (string) ($company['user_status'] ?? 'active');
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = $_POST['csrf_token'] ?? null;
    if (!is_string($token) || isCSRFTokenExpired() || !validateCSRFToken($token)) {
        http_response_code(403);
        exit('Sesi formulir tidak valid. Muat ulang halaman dan coba lagi.');
    }

    $values = adminCompanyReadPostValues($_POST);
    $requestedStatus = is_string($_POST['user_status'] ?? null) ? trim($_POST['user_status']) : $accountStatus;
    if (isset(ADMIN_COMPANY_STATES[$requestedStatus])) {
        $accountStatus = $requestedStatus;
    }
    $password = $_POST['password'] ?? null;
    $errors = adminCompanyValidateInput($values, is_string($password) ? $password : null, false);

    $upload = ['error' => null, 'filename' => null, 'uploader' => null];
    if (!$errors) {
        $upload = adminCompanyProcessLogoUpload($_FILES);
        if ($upload['error']) {
            $errors['logo'] = $upload['error'];
        }
    }

    if (!$errors) {
        $logoFilename = $upload['filename'] ?: ($company['logo'] ?? null);
        $recordStatus = adminCompanyStatusToRecordStatus($accountStatus);
        $db->beginTransaction();
        try {
            $db->update(
                'UPDATE perusahaan SET
                    nama_perusahaan = ?, bidang_usaha = ?, alamat = ?, website = ?, deskripsi = ?,
                    logo = ?, contact_person = ?, no_telp = ?, email = ?, status = ?
                 WHERE id = ?',
                [
                    $values['nama_perusahaan'],
                    $values['bidang_usaha'],
                    $values['alamat'] ?: null,
                    $values['website'] ?: null,
                    $values['deskripsi'] ?: null,
                    $logoFilename,
                    $values['contact_person'] ?: null,
                    $values['no_telp'] ?: null,
                    $values['company_email'] ?: $values['email'],
                    $recordStatus,
                    $id,
                ]
            );
            if (is_string($password) && $password !== '') {
                $hash = password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]);
                $db->update("UPDATE users SET email = ?, password = ?, status = ? WHERE id = ? AND role = 'perusahaan'", [$values['email'], $hash, $accountStatus, $userId]);
            } else {
                $db->update("UPDATE users SET email = ?, status = ? WHERE id = ? AND role = 'perusahaan'", [$values['email'], $accountStatus, $userId]);
            }
            logActivity(getUserId(), 'Update Perusahaan Profile', "Perusahaan ID: $id");
            $db->commit();
            setFlash('success', 'Perubahan data mitra perusahaan tersimpan.');
            header('Location: ' . $detailUrl, true, 303);
            exit;
        } catch (PDOException $error) {
            $db->rollback();
            if ($upload['uploader'] && $upload['filename']) {
                $upload['uploader']->delete($upload['filename']);
            }
            if ((int) ($error->errorInfo[1] ?? 0) === 1062) {
                $errors['email'] = 'Alamat email login sudah digunakan akun lain.';
            } else {
                error_log('Company update failed: ' . $error->getCode());
                $errors['general'] = 'Perubahan belum tersimpan. Coba lagi.';
            }
        }
    }
}

$formMode = 'edit';
$currentLogoUrl = adminCompanyLogo($company['logo'] ?? null);
$pageTitle = 'Edit Mitra Perusahaan';
$pageSubtitle = 'Perbarui profil, kontak PIC, dan akses akun mitra BKK.';
?>
<?php require __DIR__ . '/../../templates/header.php'; ?>
<?php require __DIR__ . '/../../templates/sidebar.php'; ?>

<div class="admin-alumni">
    <a class="alumni-admin-link alumni-admin-back" href="<?= e($returnUrl) ?>"><span aria-hidden="true">←</span> Kembali ke Daftar Mitra</a>
    <?php require __DIR__ . '/../../templates/admin_perusahaan_form.php'; ?>
</div>

<?php require __DIR__ . '/../../templates/footer_sidebar.php'; ?>
</main>
</body>
</html>
