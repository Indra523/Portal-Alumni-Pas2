<?php
require_once __DIR__ . '/../../lib/auth.php';
require_once __DIR__ . '/../../lib/upload.php';
requireRole('alumni');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    header('Allow: POST');
    exit;
}

csrfVerify();
$jobId = filter_input(INPUT_POST, 'lowongan_id', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
if (!$jobId) {
    setFlash('error', 'Lowongan tidak valid.');
    redirect('/lowongan');
}

$formPath = '/lowongan/lamar?id=' . $jobId;
$letter = $_POST['surat_lamaran'] ?? '';
if (!is_string($letter) || trim($letter) === '' || strlen($letter) > 16000
    || preg_match_all('/./us', $letter) > 4000 || preg_match('//u', $letter) !== 1) {
    setFlash('error', 'Isi surat motivasi dengan paling banyak 4.000 karakter.');
    redirect($formPath);
}

$alumni = getAlumniByUserId(getUserId());
if (!$alumni) {
    setFlash('error', 'Profil alumni tidak ditemukan.');
    redirect('/alumni/profil');
}

$upload = null;
if (isset($_FILES['cv']) && $_FILES['cv']['error'] !== UPLOAD_ERR_NO_FILE) {
    $upload = new FileUploader('cv');
    if (!$upload->upload($_FILES['cv'])) {
        setFlash('error', $upload->getError() ?? 'CV gagal diunggah.');
        redirect($formPath);
    }
}

$db = db();
try {
    $created = $db->update(
        "INSERT INTO lamaran (lowongan_id, alumni_id, surat_lamaran, cv_path, status)
         SELECT id, ?, ?, ?, 'dikirim' FROM lowongan
         WHERE id = ? AND status = 'active' AND (deadline IS NULL OR deadline >= CURDATE())",
        [$alumni['id'], trim($letter), $upload?->getFilename(), $jobId]
    );
} catch (PDOException $error) {
    $created = 0;
    $duplicate = ($error->errorInfo[1] ?? null) === 1062;
    if (!$duplicate) {
        error_log('Penyimpanan lamaran gagal.');
    }
    setFlash($duplicate ? 'warning' : 'error', $duplicate
        ? 'Anda sudah melamar posisi ini.'
        : 'Lamaran gagal disimpan. Coba lagi.');
    if ($upload) {
        $upload->delete($upload->getFilename());
    }
    redirect($duplicate ? '/alumni/lamaran' : $formPath);
}

if (!$created) {
    if ($upload) {
        $upload->delete($upload->getFilename());
    }
    setFlash('error', 'Pendaftaran lowongan ini sudah ditutup.');
    redirect('/lowongan/detail?id=' . $jobId);
}

setFlash('success', 'Lamaran berhasil dikirim.');
redirect('/alumni/lamaran');
