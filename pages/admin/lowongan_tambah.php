<?php

requireRole('admin');
require_once __DIR__ . '/../../lib/admin_jobs.php';
require_once __DIR__ . '/../../lib/jobs.php';

$db = db();
$returnFilters = adminJobFilters($_GET);
$returnPage = filter_var($_GET['page'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 2]]);
if ($returnPage) {
    $returnFilters['page'] = $returnPage;
}
$returnUrl = adminJobUrl('/admin/lowongan', $returnFilters);
$actionUrl = adminJobUrl('/admin/lowongan/tambah', $returnFilters);
$companies = $db->select("SELECT id, nama_perusahaan FROM perusahaan ORDER BY nama_perusahaan ASC");

$values = array_fill_keys(['perusahaan_id', 'judul', 'posisi', 'lokasi', 'tipe_kerja', 'gaji_min', 'gaji_max', 'deadline', 'deskripsi', 'requirements', 'benefit'], '');
$jobStatus = 'active';
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrfVerify();
    $values = adminJobReadPostValues($_POST);
    $requestedStatus = is_string($_POST['status'] ?? null) ? trim($_POST['status']) : 'active';
    if (in_array($requestedStatus, ['active', 'closed'], true)) {
        $jobStatus = $requestedStatus;
    }
    $errors = adminJobValidate($values, false);

    $perusahaanId = ($values['perusahaan_id'] !== '' && ctype_digit($values['perusahaan_id'])) ? (int) $values['perusahaan_id'] : null;
    $postUserId = getUserId();
    if ($perusahaanId) {
        $comp = $db->selectOne("SELECT user_id FROM perusahaan WHERE id = ?", [$perusahaanId]);
        if (!$comp) {
            $errors['perusahaan_id'] = 'Mitra perusahaan tidak ditemukan.';
        } else {
            $postUserId = (int) $comp['user_id'];
        }
    }

    $upload = ['error' => null, 'filename' => null, 'uploader' => null];
    if (!$errors) {
        $upload = jobProcessPosterUpload($_FILES, 'gambar');
        if ($upload['error']) {
            $errors['gambar'] = $upload['error'];
        }
    }

    if (!$errors) {
        $insertedId = $db->insert(
            "INSERT INTO lowongan (user_id, perusahaan_id, judul, deskripsi, gambar, posisi, lokasi, tipe_kerja, gaji_min, gaji_max, requirements, benefit, deadline, status)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)",
            [
                $postUserId,
                $perusahaanId,
                $values['judul'],
                $values['deskripsi'],
                $upload['filename'],
                $values['posisi'],
                $values['lokasi'],
                $values['tipe_kerja'],
                $values['gaji_min'] !== '' ? (int) $values['gaji_min'] : null,
                $values['gaji_max'] !== '' ? (int) $values['gaji_max'] : null,
                $values['requirements'] ?: null,
                $values['benefit'] ?: null,
                $values['deadline'] ?: null,
                $jobStatus,
            ]
        );
        if ($insertedId) {
            logActivity(getUserId(), 'Tambah Lowongan Admin', "Lowongan ID: $insertedId (" . $values['judul'] . ')');
            setFlash('success', 'Lowongan baru berhasil dipublikasikan.');
            header('Location: ' . $returnUrl, true, 303);
            exit;
        }
        if ($upload['filename']) {
            jobDeletePoster($upload['filename']);
        }
        $errors['general'] = 'Gagal menyimpan data lowongan. Coba lagi.';
    }
}

$formMode = 'create';
$currentPosterUrl = null;
$pageTitle = 'Tambah Lowongan Kerja';
$pageSubtitle = 'Publikasikan lowongan baru atas nama sekolah atau mitra industri.';
?>
<?php require __DIR__ . '/../../templates/header.php'; ?>
<?php require __DIR__ . '/../../templates/sidebar.php'; ?>

<div class="admin-alumni">
    <a class="alumni-admin-link alumni-admin-back" href="<?= e($returnUrl) ?>"><span aria-hidden="true">←</span> Kembali ke Daftar Lowongan</a>
    <?php require __DIR__ . '/../../templates/admin_lowongan_form.php'; ?>
</div>

<?php require __DIR__ . '/../../templates/footer_sidebar.php'; ?>
</main>
</body>
</html>
