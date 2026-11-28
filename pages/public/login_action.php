<?php
/**
 * =====================================================
 * LOGIN HANDLER
 * Portal Alumni SMK Pasundan 2 Bandung
 * =====================================================
 */

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/session.php';
require_once __DIR__ . '/../../config/csrf.php';
require_once __DIR__ . '/../../lib/functions.php';
require_once __DIR__ . '/../../lib/validation.php';
require_once __DIR__ . '/../../lib/auth.php';

csrfVerify();

// Only accept POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . base_url('/login'));
    exit;
}

$email = sanitize_input($_POST['email'] ?? '');
$password = $_POST['password'] ?? '';

$validator = new Validator();
$validator->validate([
    'email' => $email,
    'password' => $password,
], [
    'email' => 'required|email',
    'password' => 'required|min:6',
]);

if ($validator->fails()) {
    $errors = $validator->allErrors();
    setFlash('error', implode(' ', $errors));
    header('Location: ' . base_url('/login'));
    exit;
}

$result = authenticateUser($email, $password);

if ($result['success']) {
    setFlash('success', 'Login berhasil! Selamat datang, ' . e($result['user']['nama'] ?? 'User') . '.');

    // Redirect based on role
    $redirect = match($result['user']['role']) {
        'admin' => '/admin/dashboard',
        'alumni' => '/alumni/dashboard',
        'perusahaan' => '/perusahaan/dashboard',
        default => '/',
    };

    header('Location: ' . base_url($redirect));
    exit;
} else {
    setFlash('error', $result['message']);
    header('Location: ' . base_url('/login'));
    exit;
}
