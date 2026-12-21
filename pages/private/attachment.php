<?php
requireLogin();

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$type = $_GET['jenis'] ?? '';
$isPreview = ($_GET['preview'] ?? '') === '1';
$role = getUserRole();
$db = db();
$record = null;
$folders = [];
$allowed = [];
$config = require __DIR__ . '/../../config/config.php';

if ($id && $type === 'cv') {
    $record = $db->selectOne(
        "SELECT l.cv_path AS file, a.user_id AS owner, p.user_id AS company
         FROM lamaran l JOIN alumni a ON l.alumni_id = a.id
         JOIN lowongan lo ON l.lowongan_id = lo.id
         LEFT JOIN perusahaan p ON lo.perusahaan_id = p.id WHERE l.id = ?",
        [$id]
    );
    $folders = [$config['upload_cv_dir'], __DIR__ . '/../../uploads/cv'];
    $allowed = ['pdf', 'doc', 'docx'];
} elseif ($id && $type === 'dokumen') {
    $record = $db->selectOne(
        'SELECT d.file_pendukung AS file, a.user_id AS owner FROM pengajuan_dokumen d
         JOIN alumni a ON d.alumni_id = a.id WHERE d.id = ?',
        [$id]
    );
    $folders = [$config['upload_doc_dir'], __DIR__ . '/../../uploads/dokumen', __DIR__ . '/../../uploads/documents'];
    $allowed = ['pdf', 'jpg', 'jpeg', 'png'];
}

$authorized = $record && ($role === 'admin'
    || ($role === 'alumni' && (int) $record['owner'] === getUserId())
    || ($role === 'perusahaan' && (int) ($record['company'] ?? 0) === getUserId()));

if ($authorized && !empty($record['file'])) {
    $filename = basename(str_replace('\\', '/', $record['file']));
    $extension = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
    if (preg_match('/^[A-Za-z0-9_-]+\.[A-Za-z0-9]+$/D', $filename) && in_array($extension, $allowed, true)) {
        foreach ($folders as $folder) {
            $directory = realpath($folder);
            $file = $directory ? realpath($directory . DIRECTORY_SEPARATOR . $filename) : false;
            if ($file && dirname($file) === $directory && is_file($file) && is_readable($file)) {
                $inlineMimeMap = [
                    'pdf' => 'application/pdf',
                    'jpg' => 'image/jpeg',
                    'jpeg' => 'image/jpeg',
                    'png' => 'image/png',
                ];
                header('Cache-Control: private, no-store');
                header('X-Content-Type-Options: nosniff');
                if ($isPreview && isset($inlineMimeMap[$extension])) {
                    header('Content-Type: ' . $inlineMimeMap[$extension]);
                    header('Content-Disposition: inline; filename="' . ($type === 'cv' ? 'CV' : 'Dokumen') . '.' . $extension . '"');
                } else {
                    header('Content-Type: application/octet-stream');
                    header('Content-Disposition: attachment; filename="' . ($type === 'cv' ? 'CV' : 'Dokumen') . '.' . $extension . '"');
                }
                header('Content-Length: ' . filesize($file));
                readfile($file);
                exit;
            }
        }
    }
}

http_response_code(404);
echo 'Lampiran tidak tersedia.';
