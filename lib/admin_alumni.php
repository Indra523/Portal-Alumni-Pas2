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

const ADMIN_ALUMNI_PROFILE_FIELDS = [
    'nama_lengkap', 'tahun_lulus', 'jurusan',
    'nisn', 'nik', 'jenis_kelamin', 'tempat_lahir', 'tanggal_lahir', 'no_hp', 'alamat',
    'status_utama', 'nama_perusahaan', 'posisi', 'nama_pt', 'jurusan_pt', 'nama_usaha', 'bidang_usaha',
    'email',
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

function adminAlumniReadPostValues(array $post): array {
    $values = [];
    foreach (ADMIN_ALUMNI_PROFILE_FIELDS as $field) {
        $values[$field] = is_string($post[$field] ?? null) ? trim($post[$field]) : '';
    }
    return $values;
}

function adminAlumniValidateInput(array $values, array $jurusanOptions, int $currentYear, ?string $password, bool $passwordRequired): array {
    $errors = [];
    if ($values['nama_lengkap'] === '' || mb_strlen($values['nama_lengkap']) > 255) {
        $errors['nama_lengkap'] = 'Isi nama lengkap dengan maksimal 255 karakter.';
    }
    if (!preg_match('/\A[0-9]{4}\z/', $values['tahun_lulus']) || (int) $values['tahun_lulus'] < 1901 || (int) $values['tahun_lulus'] > $currentYear) {
        $errors['tahun_lulus'] = 'Masukkan tahun lulus antara 1901 hingga ' . $currentYear . '.';
    }
    if (!in_array($values['jurusan'], $jurusanOptions, true) || mb_strlen($values['jurusan']) > 100) {
        $errors['jurusan'] = 'Pilih jurusan yang tersedia.';
    }
    if (strlen($values['email']) > 254 || !filter_var($values['email'], FILTER_VALIDATE_EMAIL)) {
        $errors['email'] = 'Masukkan alamat email yang valid.';
    }
    if ($passwordRequired || (is_string($password) && $password !== '')) {
        if (!is_string($password) || mb_strlen($password) < 8 || strlen($password) > 72 || str_contains($password, "\0")) {
            $errors['password'] = 'Gunakan kata sandi minimal 8 karakter dan maksimal 72 byte.';
        }
    }
    if ($values['nisn'] !== '' && !preg_match('/\A[0-9]{5,20}\z/', $values['nisn'])) {
        $errors['nisn'] = 'NISN harus berupa angka 5–20 digit.';
    }
    if ($values['nik'] !== '' && !preg_match('/\A[0-9]{16}\z/', $values['nik'])) {
        $errors['nik'] = 'NIK harus terdiri dari 16 digit angka.';
    }
    if ($values['jenis_kelamin'] !== '' && !in_array($values['jenis_kelamin'], ['L', 'P'], true)) {
        $errors['jenis_kelamin'] = 'Pilih jenis kelamin yang valid.';
    }
    if (mb_strlen($values['tempat_lahir']) > 100) {
        $errors['tempat_lahir'] = 'Tempat lahir maksimal 100 karakter.';
    }
    if ($values['tanggal_lahir'] !== '') {
        $dt = DateTimeImmutable::createFromFormat('Y-m-d', $values['tanggal_lahir']);
        if (!$dt || $dt->format('Y-m-d') !== $values['tanggal_lahir'] || (int) $dt->format('Y') > $currentYear) {
            $errors['tanggal_lahir'] = 'Tanggal lahir tidak valid.';
        }
    }
    if ($values['no_hp'] !== '' && !preg_match('/\A[0-9+\-\s()]{7,20}\z/', $values['no_hp'])) {
        $errors['no_hp'] = 'Nomor HP/WhatsApp minimal 7 digit dan maksimal 20 karakter.';
    }
    if (mb_strlen($values['alamat']) > 2000) {
        $errors['alamat'] = 'Alamat maksimal 2000 karakter.';
    }
    if ($values['status_utama'] !== '' && !array_key_exists($values['status_utama'], ADMIN_ALUMNI_CAREER_STATES)) {
        $errors['status_utama'] = 'Pilih status karier yang tersedia.';
    }
    foreach (['nama_perusahaan' => 255, 'posisi' => 100, 'nama_pt' => 255, 'jurusan_pt' => 100, 'nama_usaha' => 255, 'bidang_usaha' => 100] as $cf => $maxLen) {
        if (mb_strlen($values[$cf]) > $maxLen) {
            $errors[$cf] = "Maksimal $maxLen karakter.";
        }
    }
    return $errors;
}

function adminAlumniProcessAvatarUpload(array $files): array {
    $hasPhoto = isset($files['foto_profil']) && (int) ($files['foto_profil']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE;
    if (!$hasPhoto) {
        return ['error' => null, 'path' => null, 'uploader' => null, 'filename' => null];
    }
    $ext = strtolower(pathinfo((string) ($files['foto_profil']['name'] ?? ''), PATHINFO_EXTENSION));
    if (!in_array($ext, ['jpg', 'jpeg', 'png', 'webp'], true)) {
        return ['error' => 'Format foto harus JPG, PNG, atau WEBP.', 'path' => null, 'uploader' => null, 'filename' => null];
    }
    $uploader = new FileUploader('avatar');
    if ($uploader->upload($files['foto_profil'])) {
        $filename = $uploader->getFilename();
        return ['error' => null, 'path' => 'uploads/avatars/' . $filename, 'uploader' => $uploader, 'filename' => $filename];
    }
    return ['error' => $uploader->getError() ?: 'Gagal mengunggah foto profil.', 'path' => null, 'uploader' => null, 'filename' => null];
}
