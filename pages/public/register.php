<?php

$isPartnerRegistration = false;
if (($_GET['role'] ?? null) === 'perusahaan') {
    setFlash('warning', 'Akun mitra perusahaan hanya dapat didaftarkan oleh Admin BKK.');
    header('Location: ' . base_url('/login'), true, 302);
    exit;
}

if (isLoggedIn()) {
    $dashboard = match (getUserRole()) {
        'admin' => '/admin/dashboard',
        'alumni' => '/alumni/dashboard',
        'perusahaan' => '/perusahaan/dashboard',
        default => '/',
    };
    header('Location: ' . base_url($dashboard));
    exit;
}

$registrationPath = $isPartnerRegistration ? '/daftar-mitra' : '/register';
$registrationTitle = $isPartnerRegistration ? 'Daftar Mitra BKK' : 'Daftar Alumni';
$registrationSubtitle = $isPartnerRegistration
    ? 'Ajukan akun perusahaan untuk memasang lowongan kerja dan magang melalui Bursa Kerja Khusus (BKK).'
    : 'Buat akun alumni SMK Pasundan 2 Bandung untuk melamar lowongan dan mengakses layanan sekolah.';
$currentYear = (int) date('Y');
$programOptions = $config['jurusans'] ?? [];

$profileFields = $isPartnerRegistration ? [
    'nama_perusahaan' => ['label' => 'Nama perusahaan', 'max' => 255, 'autocomplete' => 'organization', 'wide' => true],
    'bidang_usaha' => ['label' => 'Bidang usaha', 'options' => [
        'Teknologi Informasi & Software', 'Manufaktur & Rekayasa', 'Keuangan & Perbankan',
        'Perhotelan & Pariwisata', 'Retail & E-Commerce', 'Media, Desain & Komunikasi',
        'Pendidikan & Pelatihan', 'Kesehatan & Farmasi', 'Lainnya',
    ], 'wide' => true],
    'contact_person' => ['label' => 'Nama penanggung jawab (PIC)', 'max' => 100, 'autocomplete' => 'name'],
    'no_telp' => ['label' => 'Nomor telepon perusahaan', 'type' => 'tel', 'max' => 20, 'autocomplete' => 'tel'],
] : [
    'nama_lengkap' => ['label' => 'Nama lengkap', 'max' => 255, 'autocomplete' => 'name', 'hint' => 'Gunakan nama sesuai ijazah.', 'wide' => true],
    'nisn' => ['label' => 'NISN', 'max' => 10, 'pattern' => '[0-9]{10}', 'inputmode' => 'numeric', 'hint' => 'Masukkan 10 digit NISN.'],
    'tahun_lulus' => ['label' => 'Tahun lulus', 'options' => array_map('strval', range($currentYear, 2000))],
    'jurusan' => ['label' => 'Jurusan', 'options' => $programOptions, 'wide' => true],
    'no_hp' => ['label' => 'Nomor HP', 'type' => 'tel', 'max' => 20, 'autocomplete' => 'tel', 'optional' => true, 'wide' => true],
];
$accountFields = [
    'email' => ['label' => $isPartnerRegistration ? 'Email kerja' : 'Alamat email', 'type' => 'email', 'max' => 254, 'autocomplete' => 'username', 'wide' => true],
    'password' => ['label' => 'Kata sandi', 'type' => 'password', 'max' => 72, 'autocomplete' => 'new-password', 'hint' => 'Gunakan minimal 8 karakter.', 'wide' => true],
];

$values = [];
$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = $_POST['csrf_token'] ?? null;
    if (!is_string($token) || isCSRFTokenExpired() || !validateCSRFToken($token)) {
        $errors['general'] = 'Sesi formulir habis. Silakan isi dan kirim kembali.';
    } else {
        foreach ($profileFields + $accountFields as $name => $field) {
            $type = $field['type'] ?? 'text';
            $raw = $_POST[$name] ?? '';
            $value = is_string($raw) ? $raw : '';
            if ($type !== 'password') {
                $value = trim($value);
                $values[$name] = $value;
            } else {
                $password = $value;
            }

            if ($value === '') {
                if (empty($field['optional'])) {
                    $errors[$name] = $field['label'] . (isset($field['options']) ? ' harus dipilih.' : ' harus diisi.');
                }
                continue;
            }

            if ($name === 'nisn' && !preg_match('/\A[0-9]{10}\z/', $value)) {
                $errors[$name] = 'Masukkan 10 digit NISN.';
            } elseif (isset($field['options']) && !in_array($value, $field['options'], true)) {
                $errors[$name] = 'Pilih ' . strtolower($field['label']) . ' yang tersedia.';
            } elseif ($type === 'email' && (strlen($value) > $field['max'] || !filter_var($value, FILTER_VALIDATE_EMAIL))) {
                $errors[$name] = 'Masukkan alamat email yang valid, misalnya nama@contoh.id.';
            } elseif ($type === 'password' && (mb_strlen($value, 'UTF-8') < 8 || strlen($value) > $field['max'] || str_contains($value, "\0"))) {
                $errors[$name] = 'Gunakan kata sandi dengan minimal 8 karakter dan maksimal 72 byte.';
            } elseif ($type === 'tel' && (strlen($value) > $field['max'] || !preg_match('/\A\+?[0-9() .-]+\z/', $value) || strlen(preg_replace('/[^0-9]/', '', $value)) < 7)) {
                $errors[$name] = 'Masukkan nomor telepon yang valid, misalnya 022 6034059.';
            } elseif (isset($field['max']) && mb_strlen($value, 'UTF-8') > $field['max']) {
                $errors[$name] = $field['label'] . ' maksimal ' . $field['max'] . ' karakter.';
            }
        }

        if (!$errors) {
            $result = registerUser($values + [
                'role' => $isPartnerRegistration ? 'perusahaan' : 'alumni',
                'password' => $password,
            ]);

            if ($result['success']) {
                setFlash('success', $isPartnerRegistration
                    ? 'Pendaftaran mitra diterima, menunggu verifikasi. Masuk setelah akun disetujui untuk memasang lowongan.'
                    : 'Pendaftaran alumni diterima, menunggu verifikasi. Masuk setelah admin sekolah menyetujui akun Anda.');
                header('Location: ' . base_url('/login'), true, 303);
                exit;
            }

            $errors[$result['field'] ?? 'general'] = $result['message'];
        }
    }
}

header('Cache-Control: no-store');
require __DIR__ . '/../../templates/registration_form.php';
