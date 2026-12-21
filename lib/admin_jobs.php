<?php

const ADMIN_JOB_TYPES = [
    'fulltime' => 'Full-time',
    'parttime' => 'Part-time',
    'magang' => 'Magang',
    'kontrak' => 'Kontrak',
];

const ADMIN_JOB_STATUSES = [
    'active' => 'Buka',
    'closed' => 'Ditutup',
    'pending' => 'Menunggu',
];

const ADMIN_APP_STATUSES = [
    'dikirim' => 'Dikirim',
    'dilihat' => 'Dilihat',
    'diproses' => 'Diproses',
    'diterima' => 'Diterima',
    'ditolak' => 'Ditolak',
];

function adminJobFilters(array $query): array {
    $filters = [];
    if (is_string($query['status'] ?? null) && in_array($query['status'], ['buka', 'tutup'], true)) {
        $filters['status'] = $query['status'];
    }
    if (is_string($query['tipe'] ?? null) && isset(ADMIN_JOB_TYPES[$query['tipe']])) {
        $filters['tipe'] = $query['tipe'];
    }
    if (is_string($query['perusahaan'] ?? null) && ctype_digit($query['perusahaan']) && (int) $query['perusahaan'] > 0) {
        $filters['perusahaan'] = $query['perusahaan'];
    } elseif (($query['perusahaan'] ?? null) === 'bkk') {
        $filters['perusahaan'] = 'bkk';
    }
    if (is_string($query['q'] ?? null) && trim($query['q']) !== '') {
        $filters['q'] = mb_substr(trim($query['q']), 0, 120);
    }
    return $filters;
}

function adminJobUrl(string $path, array $query = []): string {
    $clean = array_filter($query, static fn($v): bool => $v !== null && $v !== '' && $v !== 'all');
    return base_url($path . ($clean ? '?' . http_build_query($clean) : ''));
}

function adminJobReadPostValues(array $post): array {
    $fields = ['perusahaan_id', 'judul', 'posisi', 'lokasi', 'tipe_kerja', 'gaji_min', 'gaji_max', 'deadline', 'deskripsi', 'requirements', 'benefit'];
    $values = [];
    foreach ($fields as $field) {
        $values[$field] = is_string($post[$field] ?? null) ? trim($post[$field]) : '';
    }
    return $values;
}

function adminJobValidate(array $values, bool $requireDeadline = false): array {
    $errors = [];
    if ($values['judul'] === '' || mb_strlen($values['judul']) > 255) {
        $errors['judul'] = 'Judul lowongan wajib diisi (maksimal 255 karakter).';
    }
    if ($values['posisi'] === '' || mb_strlen($values['posisi']) > 100) {
        $errors['posisi'] = 'Posisi / jabatan wajib diisi (maksimal 100 karakter).';
    }
    if ($values['lokasi'] === '' || mb_strlen($values['lokasi']) > 100) {
        $errors['lokasi'] = 'Lokasi kerja wajib diisi (maksimal 100 karakter).';
    }
    if (!isset(ADMIN_JOB_TYPES[$values['tipe_kerja']])) {
        $errors['tipe_kerja'] = 'Pilih tipe kerja yang tersedia.';
    }
    if ($values['deadline'] !== '') {
        $dt = DateTimeImmutable::createFromFormat('Y-m-d', $values['deadline']);
        if (!$dt || $dt->format('Y-m-d') !== $values['deadline']) {
            $errors['deadline'] = 'Format tanggal deadline tidak valid.';
        }
    } elseif ($requireDeadline) {
        $errors['deadline'] = 'Batas akhir lamaran wajib diisi.';
    }
    if ($values['gaji_min'] !== '' && (!ctype_digit($values['gaji_min']) || (int) $values['gaji_min'] < 0)) {
        $errors['gaji_min'] = 'Gaji minimum harus berupa angka bulat positif.';
    }
    if ($values['gaji_max'] !== '' && (!ctype_digit($values['gaji_max']) || (int) $values['gaji_max'] < 0)) {
        $errors['gaji_max'] = 'Gaji maksimum harus berupa angka bulat positif.';
    }
    if ($values['gaji_min'] !== '' && $values['gaji_max'] !== '' && (int) $values['gaji_max'] < (int) $values['gaji_min']) {
        $errors['gaji_max'] = 'Gaji maksimum tidak boleh lebih kecil dari gaji minimum.';
    }
    if ($values['deskripsi'] === '') {
        $errors['deskripsi'] = 'Deskripsi pekerjaan wajib diisi.';
    }
    return $errors;
}

function adminAppFilters(array $query, bool $isBkk): array {
    $filters = [];
    if (is_string($query['status'] ?? null) && isset(ADMIN_APP_STATUSES[$query['status']])) {
        $filters['status'] = $query['status'];
    }
    $jobId = filter_var($query['lowongan'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    if ($jobId) {
        $filters['lowongan'] = (string) $jobId;
    }
    if ($isBkk) {
        if (is_string($query['perusahaan'] ?? null) && ctype_digit($query['perusahaan']) && (int) $query['perusahaan'] > 0) {
            $filters['perusahaan'] = $query['perusahaan'];
        } elseif (($query['perusahaan'] ?? null) === 'bkk') {
            $filters['perusahaan'] = 'bkk';
        }
    }
    if (is_string($query['q'] ?? null) && trim($query['q']) !== '') {
        $filters['q'] = mb_substr(trim($query['q']), 0, 120);
    }
    return $filters;
}

function adminAppStatusTone(string $status): string {
    return match ($status) {
        'dikirim' => 'slate',
        'dilihat' => 'amber',
        'diproses' => 'blue',
        'diterima' => 'emerald',
        'ditolak' => 'rose',
        default => 'slate',
    };
}
