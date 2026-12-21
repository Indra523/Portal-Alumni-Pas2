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
    if (is_string($query['karier'] ?? null) && isset(ADMIN_ALUMNI_CAREER_STATES[$query['karier']])) {
        $filters['karier'] = $query['karier'];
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

function adminAlumniCareerSummary(array $person): array {
    $status = (string) ($person['status_utama'] ?? '');
    $label = ADMIN_ALUMNI_CAREER_STATES[$status] ?? 'Belum diisi';
    $detail = match ($status) {
        'bekerja' => implode(' · ', array_filter([
            trim((string) ($person['nama_perusahaan'] ?? '')),
            trim((string) ($person['posisi'] ?? '')),
        ])),
        'kuliah' => implode(' · ', array_filter([
            trim((string) ($person['nama_pt'] ?? '')),
            trim((string) ($person['jurusan_pt'] ?? '')),
        ])),
        'wirausaha' => implode(' · ', array_filter([
            trim((string) ($person['nama_usaha'] ?? '')),
            trim((string) ($person['bidang_usaha'] ?? '')),
        ])),
        default => '',
    };
    $tone = match ($status) {
        'bekerja' => 'emerald',
        'kuliah' => 'blue',
        'wirausaha' => 'amber',
        'mencari_kerja' => 'slate',
        'lainnya' => 'violet',
        default => 'empty',
    };
    return ['label' => $label, 'detail' => $detail, 'tone' => $tone];
}
