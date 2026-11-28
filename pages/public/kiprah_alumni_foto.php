<?php

require_once __DIR__ . '/../../lib/spotlights.php';

$canPreview = isLoggedIn() && getUserRole() === 'admin';
$spotlight = spotlightBySlug($_GET['slug'] ?? null, $canPreview);
$photo = $spotlight['photo'] ?? null;
$extension = spotlightPhotoExtension($photo);
if ($extension === null) {
    http_response_code(404);
    return;
}

$file = spotlightUploadPath() . '/' . $photo;
if (!is_file($file) || !is_readable($file)) {
    http_response_code(404);
    return;
}

$contentTypes = ['jpg' => 'image/jpeg', 'png' => 'image/png', 'webp' => 'image/webp'];
header('Content-Type: ' . $contentTypes[$extension]);
header('Content-Length: ' . filesize($file));
header('Cache-Control: private, no-store');
header('X-Content-Type-Options: nosniff');
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'HEAD') {
    readfile($file);
}
