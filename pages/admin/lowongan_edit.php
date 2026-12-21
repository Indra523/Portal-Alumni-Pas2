<?php

requireRole('admin');
require_once __DIR__ . '/../../lib/admin_jobs.php';
require_once __DIR__ . '/../../lib/jobs.php';

$db = db();
$filters = adminJobFilters($_GET);
$returnPage = filter_var($_GET['page'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 2]]);
if ($returnPage) {
    $filters['page'] = $returnPage;
}
$returnUrl = adminJobUrl('/admin/lowongan', $filters);
$id = filter_var($_GET['id'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$job = $id ? $db->selectOne("SELECT * FROM lowongan WHERE id = ?", [$id]) : null;

if (!$job) {
    setFlash('warning', 'Data lowongan tidak ditemukan.');
    redirect($returnUrl);
}

$actionUrl = adminJobUrl('/admin/lowongan/edit', ['id' => $id] + $filters);
$publicUrl = base_url('/lowongan/detail?id=' . $id);
$companies = $db->select("SELECT id, nama_perusahaan FROM perusahaan ORDER BY nama_perusahaan ASC");

$values = [
    'perusahaan_id' => $job['perusahaan_id'] !== null ? (string) $job['perusahaan_id'] : '',
    'judul' => (string) ($job['judul'] ?? ''),
    'posisi' => (string) ($job['posisi'] ?? ''),
    'lokasi' => (string) ($job['lokasi'] ?? ''),
    'tipe_kerja' => (string) ($job['tipe_kerja'] ?? ''),
    'gaji_min' => $job['gaji_min'] !== null ? (string) $job['gaji_min'] : '',
    'gaji_max' => $job['gaji_max'] !== null ? (string) $job['gaji_max'] : '',
    'deadline' => (string) ($job['deadline'] ?? ''),
    'deskripsi' => (string) ($job['deskripsi'] ?? ''),
    'requirements' => (string) ($job['requirements'] ?? ''),
    'benefit' => (string) ($job['benefit'] ?? ''),
];
$jobStatus = in_array($job['status'] ?? '', ['active', 'closed'], true) ? $job['status'] : 'active';
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrfVerify();
    $values = adminJobReadPostValues($_POST);
    $requestedStatus = is_string($_POST['status'] ?? null) ? trim($_POST['status']) : $jobStatus;
    if (in_array($requestedStatus, ['active', 'closed'], true)) {
        $jobStatus = $requestedStatus;
    }
    $errors = adminJobValidate($values, false);

    $perusahaanId = ($values['perusahaan_id'] !== '' && ctype_digit($values['perusahaan_id'])) ? (int) $values['perusahaan_id'] : null;
    $postUserId = (int) $job['user_id'];
    if ($perusahaanId) {
        $comp = $db->selectOne("SELECT user_id FROM perusahaan WHERE id = ?", [$perusahaanId]);
        if (!$comp) {
            $errors['perusahaan_id'] = 'Mitra perusahaan tidak ditemukan.';
        } else {
            $postUserId = (int) $comp['user_id'];
        }
    } elseif ($job['perusahaan_id'] !== null) {
        $postUserId = getUserId();
    }

    $upload = ['error' => null, 'filename' => null, 'uploader' => null];
    if (!$errors) {
        $upload = jobProcessPosterUpload($_FILES, 'gambar');
        if ($upload['error']) {
            $errors['gambar'] = $upload['error'];
        }
    }

    if (!$errors) {
        $oldPoster = (string) ($job['gambar'] ?? '');
        $removePoster = ($_POST['hapus_gambar'] ?? '') === '1';
        $posterFilename = $upload['filename'] ?: ($removePoster ? null : ($oldPoster !== '' ? $oldPoster : null));

        $db->update(
            "UPDATE lowongan SET
                user_id = ?, perusahaan_id = ?, judul = ?, deskripsi = ?, gambar = ?, posisi = ?, lokasi = ?,
                tipe_kerja = ?, gaji_min = ?, gaji_max = ?, requirements = ?, benefit = ?, deadline = ?, status = ?, updated_at = NOW()
             WHERE id = ?",
            [
                $postUserId,
                $perusahaanId,
                $values['judul'],
                $values['deskripsi'],
                $posterFilename,
                $values['posisi'],
                $values['lokasi'],
                $values['tipe_kerja'],
                $values['gaji_min'] !== '' ? (int) $values['gaji_min'] : null,
                $values['gaji_max'] !== '' ? (int) $values['gaji_max'] : null,
                $values['requirements'] ?: null,
                $values['benefit'] ?: null,
                $values['deadline'] ?: null,
                $jobStatus,
                $id,
            ]
        );
        if (($upload['filename'] && $oldPoster !== '' && $oldPoster !== $upload['filename']) || ($removePoster && $oldPoster !== '' && !$upload['filename'])) {
            jobDeletePoster($oldPoster);
        }
        logActivity(getUserId(), 'Edit Lowongan Admin', "Lowongan ID: $id (" . $values['judul'] . ')');
        setFlash('success', 'Perubahan lowongan kerja berhasil disimpan.');
        header('Location: ' . $returnUrl, true, 303);
        exit;
    }
}

$formMode = 'edit';
$currentPosterUrl = jobPosterUrl($job['gambar'] ?? null);
$pageTitle = 'Edit Lowongan Kerja';
$pageSubtitle = 'Perbarui detail pekerjaan, kualifikasi, jadwal, dan status publikasi.';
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
