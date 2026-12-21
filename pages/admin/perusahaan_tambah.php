<?php

requireRole('admin');
require_once __DIR__ . '/../../lib/admin_perusahaan.php';
require_once __DIR__ . '/../../lib/upload.php';

$db = db();
$returnFilters = adminCompanyFilters($_GET);
$returnPage = filter_var($_GET['page'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 2]]);
if ($returnPage) {
    $returnFilters['page'] = $returnPage;
}
$returnUrl = adminCompanyUrl('/admin/perusahaan', $returnFilters);
$actionUrl = adminCompanyUrl('/admin/perusahaan/tambah', $returnFilters);

$values = array_fill_keys(ADMIN_COMPANY_PROFILE_FIELDS, '');
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = $_POST['csrf_token'] ?? null;
    if (!is_string($token) || isCSRFTokenExpired() || !validateCSRFToken($token)) {
        http_response_code(403);
        exit('Sesi formulir tidak valid. Muat ulang halaman dan coba lagi.');
    }

    $values = adminCompanyReadPostValues($_POST);
    $password = $_POST['password'] ?? null;
    $errors = adminCompanyValidateInput($values, is_string($password) ? $password : null, true);

    $upload = ['error' => null, 'filename' => null, 'uploader' => null];
    if (!$errors) {
        $upload = adminCompanyProcessLogoUpload($_FILES);
        if ($upload['error']) {
            $errors['logo'] = $upload['error'];
        }
    }

    if (!$errors) {
        $hash = password_hash((string) $password, PASSWORD_BCRYPT, ['cost' => 12]);
        $db->beginTransaction();
        try {
            $userId = $db->insert(
                "INSERT INTO users (email, password, role, status) VALUES (?, ?, 'perusahaan', 'active')",
                [$values['email'], $hash]
            );
            $companyId = $db->insert(
                "INSERT INTO perusahaan (
                    user_id, nama_perusahaan, bidang_usaha, alamat, website, deskripsi,
                    logo, contact_person, no_telp, email, status
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'approved')",
                [
                    $userId,
                    $values['nama_perusahaan'],
                    $values['bidang_usaha'],
                    $values['alamat'] ?: null,
                    $values['website'] ?: null,
                    $values['deskripsi'] ?: null,
                    $upload['filename'],
                    $values['contact_person'] ?: null,
                    $values['no_telp'] ?: null,
                    $values['company_email'] ?: $values['email'],
                ]
            );
            logActivity(getUserId(), 'Tambah Perusahaan Admin', "Perusahaan ID: $companyId (" . $values['nama_perusahaan'] . ')');
            $db->commit();
            setFlash('success', 'Mitra perusahaan baru berhasil ditambahkan.');
            header('Location: ' . adminCompanyUrl('/admin/perusahaan/detail', ['id' => $companyId] + $returnFilters), true, 303);
            exit;
        } catch (PDOException $error) {
            $db->rollback();
            if ($upload['uploader'] && $upload['filename']) {
                $upload['uploader']->delete($upload['filename']);
            }
            if ((int) ($error->errorInfo[1] ?? 0) === 1062) {
                $errors['email'] = 'Alamat email login sudah terdaftar.';
            } else {
                error_log('Manual company creation failed: ' . $error->getCode());
                $errors['general'] = 'Data mitra belum tersimpan. Periksa kembali isian dan coba lagi.';
            }
        }
    }
}

$formMode = 'create';
$currentLogoUrl = null;
$pageTitle = 'Tambah Mitra Perusahaan';
$pageSubtitle = 'Daftarkan perusahaan rekanan BKK beserta akun loginnya.';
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
