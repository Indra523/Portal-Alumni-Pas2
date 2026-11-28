<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/session.php';
require_once __DIR__ . '/../../lib/functions.php';
require_once __DIR__ . '/../../lib/auth.php';

requireRole('admin');

$db = db();
$config = require __DIR__ . '/../../config/config.php';

$errors = [];
$successMessage = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrfVerify();

    $email = trim($_POST['email'] ?? '');
    $password = trim($_POST['password'] ?? '');
    $nama_lengkap = trim($_POST['nama_lengkap'] ?? '');
    $tahun_lulus = trim($_POST['tahun_lulus'] ?? '');
    $jurusan = trim($_POST['jurusan'] ?? '');

    // Validation
    if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Email tidak valid.';
    } else {
        // Check if email already exists
        $existing = $db->selectOne("SELECT id FROM users WHERE email = ?", [$email]);
        if ($existing) {
            $errors[] = 'Email sudah terdaftar.';
        }
    }

    if (empty($password) || strlen($password) < 6) {
        $errors[] = 'Password minimal 6 karakter.';
    }

    if (empty($nama_lengkap)) {
        $errors[] = 'Nama lengkap wajib diisi.';
    }

    if (empty($tahun_lulus)) {
        $errors[] = 'Tahun lulus wajib diisi.';
    }

    if (empty($jurusan)) {
        $errors[] = 'Jurusan wajib diisi.';
    }

    if (empty($errors)) {
        // Hash password
        $hashedPassword = password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]);

        // Insert into users
        $userId = $db->insert(
            "INSERT INTO users (email, password, role, status, created_at) VALUES (?, ?, 'alumni', 'active', NOW())",
            [$email, $hashedPassword]
        );

        if ($userId) {
            // Insert into alumni
            $db->insert(
                "INSERT INTO alumni (user_id, nama_lengkap, tahun_lulus, jurusan, is_public, created_at) VALUES (?, ?, ?, ?, 0, NOW())",
                [$userId, $nama_lengkap, $tahun_lulus, $jurusan]
            );

            logActivity(getUserId(), 'Tambah Alumni Manual', "Alumni: {$nama_lengkap} (User ID: {$userId})");
            setFlash('success', 'Data alumni baru berhasil ditambahkan.');
            redirect(base_url('pages/admin/alumni.php'));
        } else {
            $errors[] = 'Gagal menyimpan akun alumni.';
        }
    }
}

$csrfToken = generateCSRFToken();

$pageTitle = 'Tambah Alumni Baru';
$pageSubtitle = 'Daftarkan data alumni secara manual ke database.';
$isDashboard = true;

require_once __DIR__ . '/../../templates/header.php';
require_once __DIR__ . '/../../templates/sidebar.php';
?>

<!-- Header back button -->
<div class="flex items-center justify-between mb-6">
    <h2 class="text-2xl font-bold text-gray-800">Tambah Alumni Baru</h2>
    <a href="<?= base_url('pages/admin/alumni.php') ?>" class="px-4 py-2 border border-gray-300 rounded-lg text-sm font-semibold hover:bg-gray-50 transition flex items-center gap-2">
        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/>
        </svg>
        Kembali
    </a>
</div>

<!-- Form Card -->
<div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6 max-w-2xl">
    <?php if (!empty($errors)): ?>
        <div class="mb-4 p-4 rounded-lg bg-red-50 border border-red-200 text-red-700 text-sm font-semibold">
            <ul class="list-disc list-inside space-y-1">
                <?php foreach ($errors as $err): ?>
                    <li><?= e($err) ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <form method="POST" class="space-y-6">
        <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">

        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            <!-- Email -->
            <div>
                <label class="block text-sm font-semibold text-gray-700 mb-1">Email Akun <span class="text-danger">*</span></label>
                <input type="email" name="email" value="<?= e($_POST['email'] ?? '') ?>" required placeholder="alumni@email.com" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 text-sm">
            </div>

            <!-- Password -->
            <div>
                <label class="block text-sm font-semibold text-gray-700 mb-1">Password <span class="text-danger">*</span></label>
                <input type="password" name="password" required placeholder="Minimal 6 karakter" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 text-sm">
            </div>

            <!-- Nama Lengkap -->
            <div class="md:col-span-2">
                <label class="block text-sm font-semibold text-gray-700 mb-1">Nama Lengkap Alumni <span class="text-danger">*</span></label>
                <input type="text" name="nama_lengkap" value="<?= e($_POST['nama_lengkap'] ?? '') ?>" required placeholder="Nama lengkap sesuai ijazah" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 text-sm">
            </div>

            <!-- Tahun Lulus -->
            <div>
                <label class="block text-sm font-semibold text-gray-700 mb-1">Tahun Lulus <span class="text-danger">*</span></label>
                <select name="tahun_lulus" required class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 text-sm bg-white">
                    <option value="">-- Pilih Tahun --</option>
                    <?php for ($y = date('Y'); $y >= 2010; $y--): ?>
                        <option value="<?= $y ?>" <?= (isset($_POST['tahun_lulus']) && $_POST['tahun_lulus'] == $y) ? 'selected' : '' ?>><?= $y ?></option>
                    <?php endfor; ?>
                </select>
            </div>

            <!-- Jurusan -->
            <div>
                <label class="block text-sm font-semibold text-gray-700 mb-1">Jurusan <span class="text-danger">*</span></label>
                <select name="jurusan" required class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 text-sm bg-white">
                    <option value="">-- Pilih Jurusan --</option>
                    <?php foreach ($config['jurusans'] ?? [] as $jur): ?>
                        <option value="<?= e($jur) ?>" <?= (isset($_POST['jurusan']) && $_POST['jurusan'] === $jur) ? 'selected' : '' ?>><?= e($jur) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>

        <div class="border-t border-gray-150 pt-6 flex justify-end gap-3">
            <a href="<?= base_url('pages/admin/alumni.php') ?>" class="px-5 py-2.5 border border-gray-300 rounded-lg text-sm font-semibold hover:bg-gray-50 transition">
                Batal
            </a>
            <button type="submit" class="px-5 py-2.5 bg-indigo-600 hover:bg-indigo-700 text-white rounded-lg text-sm font-semibold transition flex items-center gap-1.5 shadow-sm">
                <svg class="w-4.5 h-4.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v3m0 0v3m0-3h3m-3 0H9m12 0a9 9 0 11-18 0 9 9 0 0118 0z"/>
                </svg>
                Tambah Alumni
            </button>
        </div>
    </form>
</div>

<?php
require_once __DIR__ . '/../../templates/footer_sidebar.php';
require_once __DIR__ . '/../../templates/footer.php';
?>
