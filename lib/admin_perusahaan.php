<?php

const ADMIN_COMPANY_STATES = [
    'pending' => 'Menunggu',
    'active' => 'Aktif',
    'rejected' => 'Ditolak',
    'inactive' => 'Nonaktif',
];

const ADMIN_COMPANY_PROFILE_FIELDS = [
    'nama_perusahaan',
    'bidang_usaha',
    'website',
    'contact_person',
    'no_telp',
    'company_email',
    'alamat',
    'deskripsi',
    'email',
];

function adminCompanyFilters(array $query): array {
    $filters = [];
    $rawStatus = $query['status'] ?? null;
    if (is_string($rawStatus)) {
        if ($rawStatus === 'approved') {
            $rawStatus = 'active';
        }
        if (isset(ADMIN_COMPANY_STATES[$rawStatus])) {
            $filters['status'] = $rawStatus;
        }
    }
    $rawSearch = $query['q'] ?? ($query['search'] ?? null);
    if (is_string($rawSearch) && trim($rawSearch) !== '') {
        $filters['q'] = mb_substr(trim($rawSearch), 0, 120);
    }
    if (is_string($query['bidang'] ?? null) && trim($query['bidang']) !== '') {
        $filters['bidang'] = mb_substr(trim($query['bidang']), 0, 100);
    }
    return $filters;
}

function adminCompanyUrl(string $path, array $query = []): string {
    $clean = array_filter($query, static fn($v): bool => $v !== null && $v !== '');
    return base_url($path . ($clean ? '?' . http_build_query($clean) : ''));
}

function adminCompanyLogo(?string $filename): ?string {
    $logo = trim((string) ($filename ?? ''));
    if (
        $logo !== '' &&
        preg_match('/\A[a-zA-Z0-9][a-zA-Z0-9._-]*\.(?:jpe?g|png|webp|gif)\z/i', $logo) &&
        is_file(__DIR__ . '/../uploads/companies/' . $logo)
    ) {
        return base_url('/uploads/companies/' . rawurlencode($logo));
    }
    return null;
}

function adminCompanyReadPostValues(array $post): array {
    $values = [];
    foreach (ADMIN_COMPANY_PROFILE_FIELDS as $field) {
        $values[$field] = is_string($post[$field] ?? null) ? trim($post[$field]) : '';
    }
    return $values;
}

function adminCompanyValidateInput(array $values, ?string $password, bool $passwordRequired): array {
    $errors = [];
    if ($values['nama_perusahaan'] === '' || mb_strlen($values['nama_perusahaan']) > 255) {
        $errors['nama_perusahaan'] = 'Nama perusahaan wajib diisi (maksimal 255 karakter).';
    }
    if ($values['bidang_usaha'] === '' || mb_strlen($values['bidang_usaha']) > 100) {
        $errors['bidang_usaha'] = 'Bidang usaha wajib diisi (maksimal 100 karakter).';
    }
    if ($values['website'] !== '') {
        if (mb_strlen($values['website']) > 255 || !filter_var($values['website'], FILTER_VALIDATE_URL) || !preg_match('~\Ahttps?://~i', $values['website'])) {
            $errors['website'] = 'Masukkan URL website yang valid (diawali https:// atau http://).';
        }
    }
    if (mb_strlen($values['contact_person']) > 100) {
        $errors['contact_person'] = 'Nama penanggung jawab maksimal 100 karakter.';
    }
    if ($values['no_telp'] !== '' && !preg_match('/\A[0-9+\-\s()]{6,20}\z/', $values['no_telp'])) {
        $errors['no_telp'] = 'Nomor telepon minimal 6 karakter dan maksimal 20 karakter.';
    }
    if ($values['company_email'] !== '' && (strlen($values['company_email']) > 254 || !filter_var($values['company_email'], FILTER_VALIDATE_EMAIL))) {
        $errors['company_email'] = 'Masukkan alamat email resmi perusahaan yang valid.';
    }
    if (mb_strlen($values['alamat']) > 2000) {
        $errors['alamat'] = 'Alamat maksimal 2000 karakter.';
    }
    if (mb_strlen($values['deskripsi']) > 5000) {
        $errors['deskripsi'] = 'Deskripsi maksimal 5000 karakter.';
    }
    if (strlen($values['email']) > 254 || !filter_var($values['email'], FILTER_VALIDATE_EMAIL)) {
        $errors['email'] = 'Masukkan alamat email login yang valid.';
    }
    if ($passwordRequired || (is_string($password) && $password !== '')) {
        if (!is_string($password) || mb_strlen($password) < 8 || strlen($password) > 72 || str_contains($password, "\0")) {
            $errors['password'] = 'Gunakan kata sandi minimal 8 karakter dan maksimal 72 byte.';
        }
    }
    return $errors;
}

function adminCompanyProcessLogoUpload(array $files): array {
    $hasLogo = isset($files['logo']) && (int) ($files['logo']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE;
    if (!$hasLogo) {
        return ['error' => null, 'filename' => null, 'uploader' => null];
    }
    $ext = strtolower(pathinfo((string) ($files['logo']['name'] ?? ''), PATHINFO_EXTENSION));
    if (!in_array($ext, ['jpg', 'jpeg', 'png', 'webp'], true)) {
        return ['error' => 'Format logo harus JPG, PNG, atau WEBP.', 'filename' => null, 'uploader' => null];
    }
    $uploadDir = __DIR__ . '/../uploads/companies/';
    $uploader = new FileUploader('avatar', $uploadDir);
    if ($uploader->upload($files['logo'])) {
        return ['error' => null, 'filename' => $uploader->getFilename(), 'uploader' => $uploader];
    }
    return ['error' => $uploader->getError() ?: 'Gagal mengunggah logo perusahaan.', 'filename' => null, 'uploader' => null];
}

function adminCompanyStatusToRecordStatus(string $userStatus): string {
    return match ($userStatus) {
        'active' => 'approved',
        'pending' => 'pending',
        default => 'rejected',
    };
}
