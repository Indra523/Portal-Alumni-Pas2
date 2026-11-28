<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/session.php';
require_once __DIR__ . '/../../lib/functions.php';
require_once __DIR__ . '/../../lib/auth.php';

requireRole('perusahaan');

$db = db();
$userId = getUserId();

// Get company data
$company = $db->selectOne("SELECT * FROM perusahaan WHERE user_id = ?", [$userId]);
if (!$company) {
    setFlash('error', 'Silakan lengkapi profil perusahaan Anda terlebih dahulu.');
    redirect(base_url('pages/perusahaan/profil.php'));
}

// Get job ID from query string
$lowonganId = filter_var($_GET['id'] ?? '', FILTER_VALIDATE_INT);

if (!$lowonganId) {
    setFlash('error', 'ID lowongan tidak valid.');
    redirect(base_url('pages/perusahaan/lowongan.php'));
}

// Fetch job detail & verify ownership
$lowongan = $db->selectOne("SELECT * FROM lowongan WHERE id = ? AND perusahaan_id = ?", [$lowonganId, $company['id']]);

if (!$lowongan) {
    setFlash('error', 'Lowongan tidak ditemukan atau Anda tidak memiliki akses.');
    redirect(base_url('pages/perusahaan/lowongan.php'));
}

$tipeKerjaOptions = [
    'fulltime' => 'Full-time',
    'parttime' => 'Part-time',
    'magang' => 'Magang',
    'kontrak' => 'Kontrak'
];

$errors = [];
$old = $lowongan;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrfVerify();

    $old = [
        'judul' => trim($_POST['judul'] ?? ''),
        'deskripsi' => trim($_POST['deskripsi'] ?? ''),
        'posisi' => trim($_POST['posisi'] ?? ''),
        'lokasi' => trim($_POST['lokasi'] ?? ''),
        'tipe_kerja' => trim($_POST['tipe_kerja'] ?? ''),
        'gaji_min' => trim($_POST['gaji_min'] ?? ''),
        'gaji_max' => trim($_POST['gaji_max'] ?? ''),
        'requirements' => trim($_POST['requirements'] ?? ''),
        'benefit' => trim($_POST['benefit'] ?? ''),
        'deadline' => trim($_POST['deadline'] ?? '')
    ];

    // Validate required fields
    $required = ['judul', 'deskripsi', 'posisi', 'lokasi', 'tipe_kerja', 'deadline'];
    foreach ($required as $field) {
        if (empty($old[$field])) {
            $errors[$field] = 'Field ini wajib diisi.';
        }
    }

    if (!empty($old['tipe_kerja']) && !array_key_exists($old['tipe_kerja'], $tipeKerjaOptions)) {
        $errors['tipe_kerja'] = 'Tipe kerja tidak valid.';
    }

    if (!empty($old['gaji_min']) && (!is_numeric($old['gaji_min']) || $old['gaji_min'] < 0)) {
        $errors['gaji_min'] = 'Gaji minimum harus bernilai positif.';
    }
    if (!empty($old['gaji_max']) && (!is_numeric($old['gaji_max']) || $old['gaji_max'] < 0)) {
        $errors['gaji_max'] = 'Gaji maksimum harus bernilai positif.';
    }
    if (!empty($old['gaji_min']) && !empty($old['gaji_max']) && $old['gaji_max'] < $old['gaji_min']) {
        $errors['gaji_max'] = 'Gaji maksimum tidak boleh lebih kecil dari gaji minimum.';
    }

    if (empty($errors)) {
        $sql = "UPDATE lowongan SET
                judul = ?,
                deskripsi = ?,
                posisi = ?,
                lokasi = ?,
                tipe_kerja = ?,
                gaji_min = ?,
                gaji_max = ?,
                requirements = ?,
                benefit = ?,
                deadline = ?,
                updated_at = NOW()
                WHERE id = ? AND perusahaan_id = ?";

        $result = $db->update($sql, [
            $old['judul'],
            $old['deskripsi'],
            $old['posisi'],
            $old['lokasi'],
            $old['tipe_kerja'],
            !empty($old['gaji_min']) ? (int)$old['gaji_min'] : null,
            !empty($old['gaji_max']) ? (int)$old['gaji_max'] : null,
            $old['requirements'],
            $old['benefit'],
            $old['deadline'],
            $lowonganId,
            $company['id']
        ]);

        setFlash('success', 'Lowongan berhasil diperbarui!');
        redirect(base_url('pages/perusahaan/lowongan.php'));
    }
}

$csrfToken = generateCSRFToken();

$pageTitle = 'Edit Lowongan';
$pageSubtitle = 'Perbarui detail lowongan pekerjaan yang telah diposting.';
$isDashboard = true;

require_once __DIR__ . '/../../templates/header.php';
require_once __DIR__ . '/../../templates/sidebar.php';
?>

<!-- Header back button -->
<div class="flex items-center justify-between mb-6">
    <h2 class="text-2xl font-bold text-gray-800">Edit Lowongan</h2>
    <a href="<?= base_url('pages/perusahaan/lowongan.php') ?>" class="px-4 py-2 border border-gray-300 rounded-lg text-sm font-semibold hover:bg-gray-50 transition flex items-center gap-2">
        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/>
        </svg>
        Kembali
    </a>
</div>

<!-- Form Card -->
<div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6 max-w-3xl">
    <?php if (isset($errors['general'])): ?>
        <div class="mb-4 p-4 rounded-lg bg-red-50 border border-red-200 text-red-700 text-sm"><?= e($errors['general']) ?></div>
    <?php endif; ?>

    <form method="POST" class="space-y-6">
        <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">

        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            <div class="md:col-span-2">
                <label class="block text-sm font-semibold text-gray-700 mb-1">Judul Lowongan <span class="text-danger">*</span></label>
                <input type="text" name="judul" value="<?= e($old['judul'] ?? '') ?>" required placeholder="Contoh: Staff Marketing & Promotion" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 text-sm">
                <?php if (isset($errors['judul'])): ?>
                    <p class="text-red-500 text-xs mt-1 font-semibold"><?= e($errors['judul']) ?></p>
                <?php endif; ?>
            </div>

            <div>
                <label class="block text-sm font-semibold text-gray-700 mb-1">Posisi / Jabatan <span class="text-danger">*</span></label>
                <input type="text" name="posisi" value="<?= e($old['posisi'] ?? '') ?>" required placeholder="Contoh: Marketing Staff" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 text-sm">
                <?php if (isset($errors['posisi'])): ?>
                    <p class="text-red-500 text-xs mt-1 font-semibold"><?= e($errors['posisi']) ?></p>
                <?php endif; ?>
            </div>

            <div>
                <label class="block text-sm font-semibold text-gray-700 mb-1">Lokasi Kerja <span class="text-danger">*</span></label>
                <input type="text" name="lokasi" value="<?= e($old['lokasi'] ?? '') ?>" required placeholder="Contoh: Bandung, Indonesia" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 text-sm">
                <?php if (isset($errors['lokasi'])): ?>
                    <p class="text-red-500 text-xs mt-1 font-semibold"><?= e($errors['lokasi']) ?></p>
                <?php endif; ?>
            </div>

            <div>
                <label class="block text-sm font-semibold text-gray-700 mb-1">Tipe Kerja <span class="text-danger">*</span></label>
                <select name="tipe_kerja" required class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 text-sm bg-white">
                    <option value="">-- Pilih Tipe Kerja --</option>
                    <?php foreach ($tipeKerjaOptions as $val => $lbl): ?>
                        <option value="<?= e($val) ?>" <?= ($old['tipe_kerja'] ?? '') === $val ? 'selected' : '' ?>><?= e($lbl) ?></option>
                    <?php endforeach; ?>
                </select>
                <?php if (isset($errors['tipe_kerja'])): ?>
                    <p class="text-red-500 text-xs mt-1 font-semibold"><?= e($errors['tipe_kerja']) ?></p>
                <?php endif; ?>
            </div>

            <div>
                <label class="block text-sm font-semibold text-gray-700 mb-1">Batas Akhir Lamar (Deadline) <span class="text-danger">*</span></label>
                <input type="date" name="deadline" value="<?= e($old['deadline'] ?? '') ?>" required class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 text-sm">
                <?php if (isset($errors['deadline'])): ?>
                    <p class="text-red-500 text-xs mt-1 font-semibold"><?= e($errors['deadline']) ?></p>
                <?php endif; ?>
            </div>

            <div>
                <label class="block text-sm font-semibold text-gray-700 mb-1">Gaji Minimum (Rp - Opsional)</label>
                <input type="number" name="gaji_min" value="<?= e($old['gaji_min'] ?? '') ?>" placeholder="Contoh: 4000000" min="0" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 text-sm">
                <?php if (isset($errors['gaji_min'])): ?>
                    <p class="text-red-500 text-xs mt-1 font-semibold"><?= e($errors['gaji_min']) ?></p>
                <?php endif; ?>
            </div>

            <div>
                <label class="block text-sm font-semibold text-gray-700 mb-1">Gaji Maksimum (Rp - Opsional)</label>
                <input type="number" name="gaji_max" value="<?= e($old['gaji_max'] ?? '') ?>" placeholder="Contoh: 8000000" min="0" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 text-sm">
                <?php if (isset($errors['gaji_max'])): ?>
                    <p class="text-red-500 text-xs mt-1 font-semibold"><?= e($errors['gaji_max']) ?></p>
                <?php endif; ?>
            </div>
        </div>

        <div>
            <label class="block text-sm font-semibold text-gray-700 mb-1">Deskripsi Pekerjaan <span class="text-danger">*</span></label>
            <textarea name="deskripsi" rows="5" required placeholder="Jelaskan secara rinci tugas dan tanggung jawab untuk posisi ini..." class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 text-sm"><?= e($old['deskripsi'] ?? '') ?></textarea>
            <?php if (isset($errors['deskripsi'])): ?>
                <p class="text-red-500 text-xs mt-1 font-semibold"><?= e($errors['deskripsi']) ?></p>
            <?php endif; ?>
        </div>

        <div>
            <label class="block text-sm font-semibold text-gray-700 mb-1">Persyaratan Pelamar (Requirements)</label>
            <textarea name="requirements" rows="4" placeholder="- Pendidikan minimal SMK/SMA&#10;- Memiliki pengalaman minimal 1 tahun&#10;- Mampu bekerja dalam tim" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 text-sm"><?= e($old['requirements'] ?? '') ?></textarea>
            <p class="text-xs text-gray-400 mt-1">Gunakan baris baru (enter) untuk memisahkan setiap item persyaratan.</p>
        </div>

        <div>
            <label class="block text-sm font-semibold text-gray-700 mb-1">Benefit & Keuntungan</label>
            <textarea name="benefit" rows="3" placeholder="- Tunjangan kesehatan&#10;- Makan siang disediakan&#10;- Bonus performa tahunan" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 text-sm"><?= e($old['benefit'] ?? '') ?></textarea>
        </div>

        <div class="border-t border-gray-150 pt-6 flex justify-end gap-3">
            <a href="<?= base_url('pages/perusahaan/lowongan.php') ?>" class="px-5 py-2.5 border border-gray-300 rounded-lg text-sm font-semibold hover:bg-gray-50 transition">
                Batal
            </a>
            <button type="submit" class="px-5 py-2.5 bg-blue-600 hover:bg-blue-700 text-white rounded-lg text-sm font-semibold transition flex items-center gap-1">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7H5a2 2 0 00-2 2v9a2 2 0 002 2h14a2 2 0 002-2V9a2 2 0 00-2-2h-3m-1 4l-3 3m0 0l-3-3m3 3V4"/>
                </svg>
                Simpan Perubahan
            </button>
        </div>
    </form>
</div>

<?php
require_once __DIR__ . '/../../templates/footer_sidebar.php';
require_once __DIR__ . '/../../templates/footer.php';
?>
