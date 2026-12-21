<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/session.php';
require_once __DIR__ . '/../../lib/functions.php';
require_once __DIR__ . '/../../lib/auth.php';
require_once __DIR__ . '/../../lib/admin_perusahaan.php';
require_once __DIR__ . '/../../lib/jobs.php';

requireRole('perusahaan');

$db = db();
$userId = getUserId();

// Get company data
$company = $db->selectOne("SELECT * FROM perusahaan WHERE user_id = ?", [$userId]);

$errors = [];

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrfVerify();

    $nama_perusahaan = trim($_POST['nama_perusahaan'] ?? '');
    $bidang_usaha = trim($_POST['bidang_usaha'] ?? '');
    $alamat = trim($_POST['alamat'] ?? '');
    $website = trim($_POST['website'] ?? '');
    $deskripsi = trim($_POST['deskripsi'] ?? '');
    $contact_person = trim($_POST['contact_person'] ?? '');
    $no_telp = trim($_POST['no_telp'] ?? '');
    $email = trim($_POST['email'] ?? '');

    // Validation
    if (empty($nama_perusahaan)) {
        $errors[] = 'Nama perusahaan wajib diisi.';
    }
    if (empty($bidang_usaha)) {
        $errors[] = 'Bidang usaha wajib diisi.';
    }
    if (!empty($website) && !filter_var($website, FILTER_VALIDATE_URL)) {
        $errors[] = 'URL website tidak valid.';
    }
    if (!empty($email) && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Email tidak valid.';
    }

    if (empty($errors)) {
        $upload = adminCompanyProcessLogoUpload($_FILES);
        if ($upload['error']) {
            $errors[] = $upload['error'];
        }
    }

    if (empty($errors)) {
        $oldLogo = (string) ($company['logo'] ?? '');
        $removeLogo = ($_POST['remove_logo'] ?? '') === '1';
        $newLogo = $upload['filename'] ?: ($removeLogo ? null : ($oldLogo !== '' ? $oldLogo : null));

        if ($company) {
            $db->update("
                UPDATE perusahaan SET
                    nama_perusahaan = ?,
                    bidang_usaha = ?,
                    alamat = ?,
                    website = ?,
                    deskripsi = ?,
                    logo = ?,
                    contact_person = ?,
                    no_telp = ?,
                    email = ?,
                    updated_at = NOW()
                WHERE id = ?
            ", [$nama_perusahaan, $bidang_usaha, $alamat, $website, $deskripsi, $newLogo, $contact_person, $no_telp, $email, $company['id']]);

            if (($upload['filename'] && $oldLogo !== '' && $oldLogo !== $upload['filename']) || ($removeLogo && $oldLogo !== '' && !$upload['filename'])) {
                jobDeleteCompanyLogo($oldLogo);
            }
        } else {
            $db->insert("
                INSERT INTO perusahaan (user_id, nama_perusahaan, bidang_usaha, alamat, website, deskripsi, logo, contact_person, no_telp, email, status, created_at)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'pending', NOW())
            ", [$userId, $nama_perusahaan, $bidang_usaha, $alamat, $website, $deskripsi, $newLogo, $contact_person, $no_telp, $email]);
        }

        setFlash('success', 'Profil perusahaan berhasil diperbarui.');
        header('Location: ' . base_url('/perusahaan/profil'));
        exit;
    }
}

// Refresh company data after potential update
$company = $db->selectOne("SELECT * FROM perusahaan WHERE user_id = ?", [$userId]);
$currentLogoUrl = adminCompanyLogo($company['logo'] ?? null);
$csrfToken = generateCSRFToken();

$pageTitle = 'Profil Perusahaan';
$pageSubtitle = 'Lengkapi dan perbarui informasi resmi perusahaan Anda.';
$isDashboard = true;

require_once __DIR__ . '/../../templates/header.php';
require_once __DIR__ . '/../../templates/sidebar.php';
?>

<?php if (!empty($errors)): ?>
    <div class="bg-red-50 border border-red-200 text-red-700 px-4 py-3 rounded-lg mb-6 text-sm font-semibold">
        <ul class="list-disc list-inside space-y-1">
            <?php foreach ($errors as $error): ?>
                <li><?= e($error) ?></li>
            <?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>

<div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
    <!-- Form Section -->
    <div class="lg:col-span-2 bg-white p-6 rounded-xl shadow-sm border border-gray-100">
        <h3 class="text-lg font-bold text-gray-800 mb-6 flex items-center gap-2">
            <svg class="w-5 h-5 text-indigo-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/>
            </svg>
            Informasi Perusahaan
        </h3>

        <form method="POST" enctype="multipart/form-data" class="space-y-5">
            <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">

            <div class="p-4 rounded-xl border border-gray-200 bg-gray-50/70">
                <label for="company-logo-input" class="block text-sm font-semibold text-gray-700 mb-2">Logo Perusahaan (Opsional)</label>
                <div class="flex flex-col sm:flex-row sm:items-center gap-4">
                    <div id="company-logo-preview" class="w-16 h-16 rounded-xl border border-gray-200 bg-white flex items-center justify-center overflow-hidden flex-shrink-0">
                        <?php if ($currentLogoUrl): ?>
                            <img src="<?= e($currentLogoUrl) ?>" alt="Logo <?= e($company['nama_perusahaan'] ?? 'Perusahaan') ?>" class="w-full h-full object-contain p-1.5">
                        <?php else: ?>
                            <span class="text-sm font-bold text-gray-400"><?= e(strtoupper(substr((string) ($company['nama_perusahaan'] ?? 'PT'), 0, 2))) ?></span>
                        <?php endif; ?>
                    </div>
                    <div class="flex-1 min-w-0 space-y-1.5">
                        <input id="company-logo-input" type="file" name="logo" accept="image/jpeg,image/png,image/webp"
                               class="block w-full text-sm text-gray-600 file:mr-3 file:py-2 file:px-3.5 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-blue-50 file:text-blue-700 hover:file:bg-blue-100">
                        <p class="text-xs text-gray-500">Format JPG, PNG, atau WEBP maksimal 2 MB. Logo otomatis tampil di setiap lowongan perusahaan Anda.</p>
                        <?php if ($currentLogoUrl): ?>
                            <label class="inline-flex items-center gap-2 text-xs text-rose-600 font-medium pt-0.5 cursor-pointer">
                                <input type="checkbox" name="remove_logo" value="1" class="rounded border-gray-300 text-rose-600 focus:ring-rose-500">
                                Hapus logo saat ini
                            </label>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                <div class="md:col-span-2">
                    <label class="block text-sm font-semibold text-gray-700 mb-1">Nama Perusahaan <span class="text-danger">*</span></label>
                    <input type="text" name="nama_perusahaan" value="<?= e($company['nama_perusahaan'] ?? '') ?>" required placeholder="Contoh: PT Teknologi Bangsa" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 text-sm">
                </div>

                <div>
                    <label class="block text-sm font-semibold text-gray-700 mb-1">Bidang Usaha <span class="text-danger">*</span></label>
                    <input type="text" name="bidang_usaha" value="<?= e($company['bidang_usaha'] ?? '') ?>" required placeholder="Contoh: Teknologi Informasi, Manufaktur" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 text-sm">
                </div>

                <div>
                    <label class="block text-sm font-semibold text-gray-700 mb-1">Website Perusahaan</label>
                    <input type="url" name="website" value="<?= e($company['website'] ?? '') ?>" placeholder="https://example.com" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 text-sm">
                </div>

                <div class="md:col-span-2">
                    <label class="block text-sm font-semibold text-gray-700 mb-1">Alamat Kantor Pusat</label>
                    <textarea name="alamat" rows="2" placeholder="Masukkan alamat lengkap perusahaan..." class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 text-sm"><?= e($company['alamat'] ?? '') ?></textarea>
                </div>

                <div class="md:col-span-2">
                    <label class="block text-sm font-semibold text-gray-700 mb-1">Deskripsi Perusahaan</label>
                    <textarea name="deskripsi" rows="4" placeholder="Jelaskan secara ringkas visi, misi, atau profil operasional perusahaan Anda..." class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 text-sm"><?= e($company['deskripsi'] ?? '') ?></textarea>
                </div>
            </div>

            <div class="border-t border-gray-100 pt-6">
                <h3 class="text-lg font-bold text-gray-800 mb-4 flex items-center gap-2">
                    <svg class="w-5 h-5 text-indigo-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 5a2 2 0 012-2h3.28a1 1 0 01.94.725l.548 2.2a1 1 0 01-.321.988l-1.305.98a10.582 10.582 0 004.872 4.872l.98-1.305a1 1 0 01.988-.321l2.2.548a1 1 0 01.725.94V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z"/>
                    </svg>
                    Informasi Kontak
                </h3>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                    <div>
                        <label class="block text-sm font-semibold text-gray-700 mb-1">Contact Person (HRD / PIC)</label>
                        <input type="text" name="contact_person" value="<?= e($company['contact_person'] ?? '') ?>" placeholder="Nama penanggung jawab" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 text-sm">
                    </div>

                    <div>
                        <label class="block text-sm font-semibold text-gray-700 mb-1">No. Telepon Kantor/PIC</label>
                        <input type="tel" name="no_telp" value="<?= e($company['no_telp'] ?? '') ?>" placeholder="Contoh: 021XXXXXXXX atau 08XXXXXXXXXX" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 text-sm">
                    </div>

                    <div class="md:col-span-2">
                        <label class="block text-sm font-semibold text-gray-700 mb-1">Email Resmi Perusahaan</label>
                        <input type="email" name="email" value="<?= e($company['email'] ?? '') ?>" placeholder="hrd@perusahaan.com" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 text-sm">
                    </div>
                </div>
            </div>

            <div class="border-t border-gray-100 pt-6 flex justify-end">
                <button type="submit" class="px-6 py-2.5 bg-blue-600 hover:bg-blue-700 text-white rounded-lg text-sm font-semibold transition flex items-center gap-1.5 shadow-sm">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7H5a2 2 0 00-2 2v9a2 2 0 002 2h14a2 2 0 002-2V9a2 2 0 00-2-2h-3m-1 4l-3 3m0 0l-3-3m3 3V4"/>
                    </svg>
                    Simpan Perubahan
                </button>
            </div>
        </form>
    </div>

    <!-- Info Column -->
    <div class="lg:col-span-1 space-y-6">
        <!-- Preview Card -->
        <div class="bg-white p-6 rounded-xl shadow-sm border border-gray-100 text-center">
            <div id="company-card-logo" class="w-24 h-24 rounded-2xl flex items-center justify-center mx-auto mb-4 shadow-md overflow-hidden <?= $currentLogoUrl ? 'bg-white border border-gray-200 p-2' : 'bg-gradient-to-br from-indigo-500 to-purple-600' ?>">
                <?php if ($currentLogoUrl): ?>
                    <img src="<?= e($currentLogoUrl) ?>" alt="" class="w-full h-full object-contain">
                <?php else: ?>
                    <span class="text-3xl font-extrabold text-white">
                        <?= strtoupper(substr(e($company['nama_perusahaan'] ?? 'P'), 0, 2)) ?>
                    </span>
                <?php endif; ?>
            </div>
            <h4 class="font-bold text-gray-900 truncate"><?= e($company['nama_perusahaan'] ?? 'Perusahaan Baru') ?></h4>
            <p class="text-xs text-gray-500 mt-1"><?= e($company['bidang_usaha'] ?? 'Sektor Bisnis') ?></p>
            <div class="mt-4 flex justify-center">
                <?php if (($company['status'] ?? 'pending') === 'approved'): ?>
                    <span class="inline-flex px-2.5 py-0.5 rounded-full text-xs font-semibold bg-green-100 text-green-800">Terverifikasi</span>
                <?php elseif (($company['status'] ?? 'pending') === 'rejected'): ?>
                    <span class="inline-flex px-2.5 py-0.5 rounded-full text-xs font-semibold bg-red-100 text-red-800">Ditolak</span>
                <?php else: ?>
                    <span class="inline-flex px-2.5 py-0.5 rounded-full text-xs font-semibold bg-amber-100 text-amber-800">Menunggu Verifikasi</span>
                <?php endif; ?>
            </div>
        </div>

        <!-- Details Card -->
        <?php if ($company): ?>
            <div class="bg-white p-6 rounded-xl shadow-sm border border-gray-100 space-y-4">
                <h4 class="font-bold text-gray-800 text-sm border-b border-gray-100 pb-2">Kontak Terdaftar</h4>
                <?php if (!empty($company['website'])): ?>
                    <div class="flex items-start gap-2.5 text-sm">
                        <svg class="w-4.5 h-4.5 text-gray-400 mt-0.5 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 12a9 9 0 01-9 9m9-9a9 9 0 00-9-9m9 9H3m9 9a9 9 0 01-9-9m9 9c1.657 0 3-4.03 3-9s-1.343-9-3-9m0 18c-1.657 0-3-4.03-3-9s1.343-9 3-9m-9 9a9 9 0 019-9"/>
                        </svg>
                        <a href="<?= e($company['website']) ?>" target="_blank" class="text-blue-600 hover:underline break-all"><?= e($company['website']) ?></a>
                    </div>
                <?php endif; ?>
                <?php if (!empty($company['email'])): ?>
                    <div class="flex items-start gap-2.5 text-sm">
                        <svg class="w-4.5 h-4.5 text-gray-400 mt-0.5 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/>
                        </svg>
                        <span class="text-gray-700 break-all"><?= e($company['email']) ?></span>
                    </div>
                <?php endif; ?>
                <?php if (!empty($company['no_telp'])): ?>
                    <div class="flex items-start gap-2.5 text-sm">
                        <svg class="w-4.5 h-4.5 text-gray-400 mt-0.5 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 5a2 2 0 012-2h3.28a1 1 0 01.94.725l.548 2.2a1 1 0 01-.321.988l-1.305.98a10.582 10.582 0 004.872 4.872l.98-1.305a1 1 0 01.988-.321l2.2.548a1 1 0 01.725.94V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z"/>
                        </svg>
                        <span class="text-gray-700"><?= e($company['no_telp']) ?></span>
                    </div>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </div>
</div>

<script>
(() => {
    const input = document.getElementById('company-logo-input');
    const preview = document.getElementById('company-logo-preview');
    const cardLogo = document.getElementById('company-card-logo');
    if (!input || !preview) return;
    input.addEventListener('change', () => {
        const file = input.files && input.files[0];
        if (!file || !/^image\/(jpeg|png|webp)$/.test(file.type)) return;
        const reader = new FileReader();
        reader.onload = (ev) => {
            const src = String(ev.target?.result || '');
            preview.innerHTML = '';
            const img = document.createElement('img');
            img.src = src;
            img.alt = '';
            img.className = 'w-full h-full object-contain p-1.5';
            preview.appendChild(img);
            if (cardLogo) {
                cardLogo.className = 'w-24 h-24 rounded-2xl flex items-center justify-center mx-auto mb-4 shadow-md overflow-hidden bg-white border border-gray-200 p-2';
                cardLogo.innerHTML = '';
                const cardImg = document.createElement('img');
                cardImg.src = src;
                cardImg.alt = '';
                cardImg.className = 'w-full h-full object-contain';
                cardLogo.appendChild(cardImg);
            }
        };
        reader.readAsDataURL(file);
    });
})();
</script>
<?php
require_once __DIR__ . '/../../templates/footer_sidebar.php';
require_once __DIR__ . '/../../templates/footer.php';
?>
