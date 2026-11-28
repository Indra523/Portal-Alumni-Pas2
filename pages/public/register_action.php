<?php
/**
 * =====================================================
 * REGISTER HANDLER
 * Portal Alumni SMK Pasundan 2 Bandung
 * =====================================================
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../config/csrf.php';
require_once __DIR__ . '/../lib/functions.php';
require_once __DIR__ . '/../lib/validation.php';
require_once __DIR__ . '/../lib/auth.php';

csrfVerify();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . base_url('/register'));
    exit;
}

$role = sanitize_input($_POST['role'] ?? '');
$email = sanitize_input($_POST['email'] ?? '');
$password = $_POST['password'] ?? '';
$password_confirm = $_POST['password_confirm'] ?? '';

$validator = new Validator();
$rules = [
    'email' => 'required|email',
    'password' => 'required|min:6',
    'password_confirm' => 'required|same:password',
];

if ($role === 'alumni') {
    $rules['nama_lengkap'] = 'required|min:3|max:255';
    $rules['tahun_lulus'] = 'required|numeric';
    $rules['jurusan'] = 'required';
} elseif ($role === 'perusahaan') {
    $rules['nama_perusahaan'] = 'required|min:3|max:255';
    $rules['contact_person'] = 'required|min:3|max:100';
    $rules['bidang_usaha'] = 'required';
} else {
    setFlash('error', 'Role tidak valid.');
    header('Location: ' . base_url('/register'));
    exit;
}

$validator->validate($_POST, $rules);

if ($validator->fails()) {
    $errors = $validator->allErrors();
    setFlash('error', implode(' ', $errors));
    header('Location: ' . base_url('/register'));
    exit;
}

$data = [];

if ($role === 'alumni') {
    $data = [
        'nama_lengkap' => sanitize_input($_POST['nama_lengkap'] ?? ''),
        'tahun_lulus' => (int) sanitize_input($_POST['tahun_lulus'] ?? date('Y')),
        'jurusan' => sanitize_input($_POST['jurusan'] ?? ''),
    ];
} elseif ($role === 'perusahaan') {
    $data = [
        'nama_perusahaan' => sanitize_input($_POST['nama_perusahaan'] ?? ''),
        'contact_person' => sanitize_input($_POST['contact_person'] ?? ''),
        'bidang_usaha' => sanitize_input($_POST['bidang_usaha'] ?? ''),
    ];
}

$result = registerUser($email, $password, $role, $data);

if ($result['success']) {
    setFlash('success', 'Registrasi berhasil! ' . $result['message']);
    header('Location: ' . base_url('/login'));
    exit;
} else {
    setFlash('error', $result['message']);
    header('Location: ' . base_url('/register'));
    exit;
}
