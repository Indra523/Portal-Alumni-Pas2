<?php

require_once __DIR__ . '/../../lib/portal_about.php';

$preview = filter_input(INPUT_GET, 'preview') === '1';
if ($preview && getUserRole() !== 'admin') {
    http_response_code(404);
    return;
}

$content = portalAboutContent($config, $preview);
$filename = $content['photo'];
$mime = portalAboutPhotoMime($filename);
$file = $mime === null ? null : portalAboutPhotoDirectory($config) . '/' . $filename;
if (!$file || is_link($file) || !is_file($file) || !is_readable($file)) {
    http_response_code(404);
    return;
}

header('Content-Type: ' . $mime);
header('Content-Length: ' . filesize($file));
header('Cache-Control: private, no-store');
header('X-Content-Type-Options: nosniff');
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'HEAD') {
    readfile($file);
}
