<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/session.php';
require_once __DIR__ . '/../../lib/functions.php';
require_once __DIR__ . '/../../lib/auth.php';

requireRole('admin');

$db = db();

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrfVerify();

    $email = trim($_POST['email'] ?? '');
    $password = trim($_POST['password'] ?? '');
    $nama_perusahaan = trim($_POST['nama_perusahaan'] ?? '');
    $bidang_usaha = trim($_POST['bidang_usaha'] ?? '');
    $alamat = trim($_POST['alamat'] ?? '');
    $website = trim($_POST['website'] ?? '');
    $deskripsi = trim($_POST['deskripsi'] ?? '');
    $contact_person = trim($_POST['contact_person'] ?? '');
    $no_telp = trim($_POST['no_telp'] ?? '');
    $company_email = trim($_POST['company_email'] ?? '');

    // Validation
    if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Email login tidak valid.';
    } else {
        $existing = $db->selectOne("SELECT id FROM users WHERE email = ?", [$email]);
        if ($existing) {
            $errors[] = 'Email login sudah terdaftar.';
        }
    }

    if (empty($password) || strlen($password) < 6) {
        $errors[] = 'Password minimal 6 karakter.';
    }

    if (empty($nama_perusahaan)) {
        $errors[] = 'Nama perusahaan wajib diisi.';
    }

    if (empty($bidang_usaha)) {
        $errors[] = 'Bidang usaha wajib diisi.';
    }

    if (!empty($website) && !filter_var($website, FILTER_VALIDATE_URL)) {
        $errors[] = 'URL website tidak valid.';
    }

    if (!empty($company_email) && !filter_var($company_email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Email resmi perusahaan tidak valid.';
    }

    if (empty($errors)) {
        $hashedPassword = password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]);

        // Insert users
        $userId = $db->insert(
            "INSERT INTO users (email, password, role, status, created_at) VALUES (?, ?, 'perusahaan', 'active', NOW())",
            [$email, $hashedPassword]
        );

        if ($userId) {
            // Insert perusahaan
            $db->insert(
                "INSERT INTO perusahaan (user_id, nama_perusahaan, bidang_usaha, alamat, website, deskripsi, contact_person, no_telp, email, status, created_at)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 'approved', NOW())",
                [$userId, $nama_perusahaan, $bidang_usaha, $alamat, $website, $deskripsi, $contact_person, $no_telp, $company_email ?: $email]
            );

            logActivity(getUserId(), 'Tambah Perusahaan Admin', "Perusahaan: {$nama_perusahaan} (User ID: {$userId})");
            setFlash('success', 'Perusahaan baru berhasil ditambahkan.');
            redirect(base_url('pages/admin/perusahaan.php'));
        } else {
            $errors[] = 'Gagal menyimpan akun perusahaan.';
        }
    }
}

$csrfToken = generateCSRFToken();

$pageTitle = 'Tambah Perusahaan Baru';
$pageSubtitle = 'Daftarkan mitra perusahaan baru secara manual ke database.';
$isDashboard = true;

require_once __DIR__ . '/../../templates/header.php';
require_once __DIR__ . '/../../templates/sidebar.php';
?>

<!-- Header back button -->
<div class="flex items-center justify-between mb-6">
    <h2 class="text-2xl font-bold text-gray-800">Tambah Perusahaan Baru</h2>
    <a href="<?= base_url('pages/admin/perusahaan.php') ?>" class="px-4 py-2 border border-gray-300 rounded-lg text-sm font-semibold hover:bg-gray-50 transition flex items-center gap-2">
        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/>
        </svg>
        Kembali
    </a>
</div>

<!-- Form Card -->
<div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6 max-w-3xl">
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

        <h3 class="text-md font-bold text-gray-800 border-b border-gray-150 pb-2 mb-4">Informasi Akun Login</h3>
        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            <!-- Email -->
            <div>
                <label class="block text-sm font-semibold text-gray-700 mb-1">Email Login <span class="text-danger">*</span></label>
                <input type="email" name="email" value="<?= e($_POST['email'] ?? '') ?>" required placeholder="company@email.com" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 text-sm">
            </div>

            <!-- Password -->
            <div>
                <label class="block text-sm font-semibold text-gray-700 mb-1">Password Login <span class="text-danger">*</span></label>
                <input type="password" name="password" required placeholder="Minimal 6 karakter" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 text-sm">
            </div>
        </div>

        <h3 class="text-md font-bold text-gray-800 border-b border-gray-150 pb-2 mt-8 mb-4">Informasi Profil Perusahaan</h3>
        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            <!-- Nama Perusahaan -->
            <div class="md:col-span-2">
                <label class="block text-sm font-semibold text-gray-700 mb-1">Nama Perusahaan <span class="text-danger">*</span></label>
                <input type="text" name="nama_perusahaan" value="<?= e($_POST['nama_perusahaan'] ?? '') ?>" required placeholder="PT Teknologi Nusantara" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 text-sm">
            </div>

            <!-- Bidang Usaha -->
            <div>
                <label class="block text-sm font-semibold text-gray-700 mb-1">Bidang Usaha / Sektor Bisnis <span class="text-danger">*</span></label>
                <input type="text" name="bidang_usaha" value="<?= e($_POST['bidang_usaha'] ?? '') ?>" required placeholder="Contoh: Teknologi Informasi, Manufaktur" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 text-sm">
            </div>

            <!-- Website -->
            <div>
                <label class="block text-sm font-semibold text-gray-700 mb-1">Website Perusahaan</label>
                <input type="url" name="website" value="<?= e($_POST['website'] ?? '') ?>" placeholder="https://example.com" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 text-sm">
            </div>

            <!-- Alamat -->
            <div class="md:col-span-2">
                <label class="block text-sm font-semibold text-gray-700 mb-1">Alamat Kantor Pusat</label>
                <textarea name="alamat" rows="2" placeholder="Alamat lengkap perusahaan..." class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 text-sm"><?= e($_POST['alamat'] ?? '') ?></textarea>
            </div>

            <!-- Deskripsi -->
            <div class="md:col-span-2">
                <label class="block text-sm font-semibold text-gray-700 mb-1">Deskripsi Profil Perusahaan</label>
                <textarea name="deskripsi" rows="3" placeholder="Profil ringkas..." class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 text-sm"><?= e($_POST['deskripsi'] ?? '') ?></textarea>
            </div>

            <!-- Contact Person -->
            <div>
                <label class="block text-sm font-semibold text-gray-700 mb-1">Contact Person (HRD / PIC)</label>
                <input type="text" name="contact_person" value="<?= e($_POST['contact_person'] ?? '') ?>" placeholder="Nama penanggung jawab" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 text-sm">
            </div>

            <!-- No. Telp -->
            <div>
                <label class="block text-sm font-semibold text-gray-700 mb-1">No. Telepon Kantor/PIC</label>
                <input type="tel" name="no_telp" value="<?= e($_POST['no_telp'] ?? '') ?>" placeholder="No. telp" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 text-sm">
            </div>

            <!-- Company Email -->
            <div class="md:col-span-2">
                <label class="block text-sm font-semibold text-gray-700 mb-1">Email Resmi Perusahaan (Opsional)</label>
                <input type="email" name="company_email" value="<?= e($_POST['company_email'] ?? '') ?>" placeholder="hrd@perusahaan.com" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 text-sm">
            </div>
        </div>

        <div class="border-t border-gray-150 pt-6 flex justify-end gap-3">
            <a href="<?= base_url('pages/admin/perusahaan.php') ?>" class="px-5 py-2.5 border border-gray-300 rounded-lg text-sm font-semibold hover:bg-gray-50 transition">
                Batal
            </a>
            <button type="submit" class="px-5 py-2.5 bg-indigo-600 hover:bg-indigo-700 text-white rounded-lg text-sm font-semibold transition flex items-center gap-1.5 shadow-sm">
                <svg class="w-4.5 h-4.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v3m0 0v3m0-3h3m-3 0H9m12 0a9 9 0 11-18 0 9 9 0 0118 0z"/>
                </svg>
                Tambah Perusahaan
            </button>
        </div>
    </form>
</div>

<?php
require_once __DIR__ . '/../../templates/footer_sidebar.php';
require_once __DIR__ . '/../../templates/footer.php';
?>
