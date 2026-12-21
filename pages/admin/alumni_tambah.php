<?php

requireRole('admin');
require_once __DIR__ . '/../../lib/admin_alumni.php';
require_once __DIR__ . '/../../lib/upload.php';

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

$values = array_fill_keys(ADMIN_ALUMNI_PROFILE_FIELDS, '');
$isPublic = false;
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = $_POST['csrf_token'] ?? null;
    if (!is_string($token) || isCSRFTokenExpired() || !validateCSRFToken($token)) {
        http_response_code(403);
        exit('Sesi formulir tidak valid. Muat ulang halaman dan coba lagi.');
    }

    $values = adminAlumniReadPostValues($_POST);
    $isPublic = ($_POST['is_public'] ?? '') === '1';
    $password = $_POST['password'] ?? null;
    $errors = adminAlumniValidateInput($values, $jurusanOptions, $currentYear, is_string($password) ? $password : null, true);

    $upload = ['error' => null, 'path' => null, 'uploader' => null, 'filename' => null];
    if (!$errors) {
        $upload = adminAlumniProcessAvatarUpload($_FILES);
        if ($upload['error']) {
            $errors['foto_profil'] = $upload['error'];
        }
    }

    if (!$errors) {
        $hash = password_hash((string) $password, PASSWORD_BCRYPT, ['cost' => 12]);
        $db->beginTransaction();
        try {
            $userId = $db->insert(
                "INSERT INTO users (email, password, role, status) VALUES (?, ?, 'alumni', 'active')",
                [$values['email'], $hash]
            );
            $alumniId = $db->insert(
                'INSERT INTO alumni (
                    user_id, nisn, nik, nama_lengkap, jenis_kelamin, tempat_lahir, tanggal_lahir,
                    tahun_lulus, jurusan, no_hp, alamat, foto_profil, status_utama,
                    nama_perusahaan, posisi, nama_pt, jurusan_pt, nama_usaha, bidang_usaha, is_public
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
                [
                    $userId,
                    $values['nisn'] ?: null,
                    $values['nik'] ?: null,
                    $values['nama_lengkap'],
                    $values['jenis_kelamin'] ?: null,
                    $values['tempat_lahir'] ?: null,
                    $values['tanggal_lahir'] ?: null,
                    $values['tahun_lulus'],
                    $values['jurusan'],
                    $values['no_hp'] ?: null,
                    $values['alamat'] ?: null,
                    $upload['path'],
                    $values['status_utama'] ?: null,
                    $values['status_utama'] === 'bekerja' ? ($values['nama_perusahaan'] ?: null) : null,
                    $values['status_utama'] === 'bekerja' ? ($values['posisi'] ?: null) : null,
                    $values['status_utama'] === 'kuliah' ? ($values['nama_pt'] ?: null) : null,
                    $values['status_utama'] === 'kuliah' ? ($values['jurusan_pt'] ?: null) : null,
                    $values['status_utama'] === 'wirausaha' ? ($values['nama_usaha'] ?: null) : null,
                    $values['status_utama'] === 'wirausaha' ? ($values['bidang_usaha'] ?: null) : null,
                    $isPublic ? 1 : 0,
                ]
            );
            logActivity(getUserId(), 'Tambah Alumni Manual', "Alumni ID: $alumniId (" . $values['nama_lengkap'] . ')');
            $db->commit();
            setFlash('success', 'Data dan akun alumni berhasil ditambahkan.');
            header('Location: ' . adminAlumniUrl('/admin/alumni/detail', ['id' => $alumniId] + $returnFilters), true, 303);
            exit;
        } catch (PDOException $error) {
            $db->rollback();
            if ($upload['uploader'] && $upload['filename']) {
                $upload['uploader']->delete($upload['filename']);
            }
            if ((int) ($error->errorInfo[1] ?? 0) === 1062) {
                $errors['email'] = 'Alamat email sudah terdaftar.';
            } else {
                error_log('Manual alumni creation failed: ' . $error->getCode());
                $errors['general'] = 'Data alumni belum tersimpan. Periksa kembali isian dan coba lagi.';
            }
        }
    }
}

$formMode = 'create';
$currentPhotoUrl = null;
$pageTitle = 'Tambah Alumni';
$pageSubtitle = 'Lengkapi data alumni baru dan buat akun loginnya.';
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
