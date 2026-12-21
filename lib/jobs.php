<?php

require_once __DIR__ . '/upload.php';

/**
 * URL logo penerbit lowongan:
 * - Logo perusahaan mitra jika file tersedia di uploads/companies/
 * - Fallback otomatis ke logo SMK Pasundan 2 Bandung jika lowongan diterbitkan oleh BKK sekolah (perusahaan_id kosong)
 */
function jobCompanyMarkUrl(?string $companyLogo, $perusahaanId = null): ?string {
    $logo = trim((string) ($companyLogo ?? ''));
    if (
        $logo !== '' &&
        preg_match('/\A[a-zA-Z0-9][a-zA-Z0-9._-]*\.(?:png|jpe?g|webp|gif)\z/i', $logo) &&
        is_file(__DIR__ . '/../uploads/companies/' . $logo)
    ) {
        return base_url('/uploads/companies/' . rawurlencode($logo));
    }

    if ($perusahaanId === null || $perusahaanId === '' || (int) $perusahaanId <= 0) {
        return base_url('/assets/img/logo-smk-pasundan-2.png');
    }

    return null;
}

/**
 * URL gambar/poster khusus lowongan dari uploads/lowongan/
 */
function jobPosterUrl(?string $filename): ?string {
    $poster = trim((string) ($filename ?? ''));
    if (
        $poster !== '' &&
        preg_match('/\A[a-zA-Z0-9][a-zA-Z0-9._-]*\.(?:png|jpe?g|webp|gif)\z/i', $poster) &&
        is_file(__DIR__ . '/../uploads/lowongan/' . $poster)
    ) {
        return base_url('/uploads/lowongan/' . rawurlencode($poster));
    }
    return null;
}

/**
 * Proses unggahan gambar/poster lowongan (JPG, PNG, WEBP, maks 2 MB)
 */
function jobProcessPosterUpload(array $files, string $field = 'gambar'): array {
    $hasFile = isset($files[$field]) && (int) ($files[$field]['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE;
    if (!$hasFile) {
        return ['error' => null, 'filename' => null, 'uploader' => null];
    }

    $ext = strtolower(pathinfo((string) ($files[$field]['name'] ?? ''), PATHINFO_EXTENSION));
    if (!in_array($ext, ['jpg', 'jpeg', 'png', 'webp'], true)) {
        return ['error' => 'Format gambar lowongan harus JPG, PNG, atau WEBP.', 'filename' => null, 'uploader' => null];
    }

    $uploadDir = __DIR__ . '/../uploads/lowongan/';
    $uploader = new FileUploader('avatar', $uploadDir);
    if ($uploader->upload($files[$field])) {
        return ['error' => null, 'filename' => $uploader->getFilename(), 'uploader' => $uploader];
    }

    return [
        'error' => $uploader->getError() ?: 'Gagal mengunggah gambar lowongan.',
        'filename' => null,
        'uploader' => null,
    ];
}

/**
 * Hapus berkas gambar/poster lowongan lama dengan validasi nama aman
 */
function jobDeletePoster(?string $filename): void {
    $poster = trim((string) ($filename ?? ''));
    if ($poster === '' || !preg_match('/\A[a-zA-Z0-9][a-zA-Z0-9._-]*\.(?:png|jpe?g|webp|gif)\z/i', $poster)) {
        return;
    }
    $path = __DIR__ . '/../uploads/lowongan/' . $poster;
    if (is_file($path)) {
        @unlink($path);
    }
}

/**
 * Hapus berkas logo perusahaan lama dengan validasi nama aman
 */
function jobDeleteCompanyLogo(?string $filename): void {
    $logo = trim((string) ($filename ?? ''));
    if ($logo === '' || !preg_match('/\A[a-zA-Z0-9][a-zA-Z0-9._-]*\.(?:png|jpe?g|webp|gif)\z/i', $logo)) {
        return;
    }
    $path = __DIR__ . '/../uploads/companies/' . $logo;
    if (is_file($path)) {
        @unlink($path);
    }
}
