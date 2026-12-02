<?php

const ADMIN_ALUMNI_ACCOUNT_STATES = [
    'pending' => 'Menunggu',
    'active' => 'Aktif',
    'rejected' => 'Ditolak',
    'inactive' => 'Nonaktif',
];

const ADMIN_ALUMNI_CAREER_STATES = [
    'bekerja' => 'Bekerja',
    'kuliah' => 'Melanjutkan studi',
    'wirausaha' => 'Berwirausaha',
    'mencari_kerja' => 'Mencari kerja',
    'lainnya' => 'Lainnya',
];

function adminAlumniFilters(array $query): array {
    $filters = [];
    if (is_string($query['status'] ?? null) && isset(ADMIN_ALUMNI_ACCOUNT_STATES[$query['status']])) {
        $filters['status'] = $query['status'];
    }
    foreach (['q' => 120, 'jurusan' => 100, 'tahun' => 4] as $field => $max) {
        if (is_string($query[$field] ?? null) && trim($query[$field]) !== '') {
            $filters[$field] = mb_substr(trim($query[$field]), 0, $max);
        }
    }
    if (isset($filters['tahun']) && !preg_match('/\A[0-9]{4}\z/', $filters['tahun'])) {
        unset($filters['tahun']);
    }
    return $filters;
}

function adminAlumniUrl(string $path, array $query = []): string {
    return base_url($path . ($query ? '?' . http_build_query($query) : ''));
}

function adminAlumniAvatar(?string $path): ?string {
    if ($path && preg_match('~\Auploads/avatars/[a-zA-Z0-9_.-]+\.(?:jpe?g|png|webp)\z~i', $path)) {
        return base_url('/' . $path);
    }
    return null;
}
