<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/session.php';
require_once __DIR__ . '/../../lib/functions.php';
require_once __DIR__ . '/../../lib/auth.php';

require_once __DIR__ . '/../../lib/upload.php';
requireRole('alumni');

$db = db();
$userId = getUserId();

// Get alumni data
$alumni = getUserProfile($userId, 'alumni');

// Get existing requests
$pengajuan = $db->select(
    "SELECT * FROM pengajuan_dokumen WHERE alumni_id = ? ORDER BY created_at DESC",
    [$alumni['id'] ?? 0]
);

$documentTypes = [
    'legalisir_ijazah' => 'Legalisir Ijazah',
    'legalisir_transkrip' => 'Legalisir Transkrip',
    'surat_keterangan_lulus' => 'Surat Keterangan Lulus',
    'duplikat' => 'Duplikat Dokumen'
];

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrfVerify();

    $errors = [];

    $jenis_dokumen = trim($_POST['jenis_dokumen'] ?? '');
    $keperluan = trim($_POST['keperluan'] ?? '');
    $jumlah_salinan = (int)($_POST['jumlah_salinan'] ?? 1);

    if (empty($jenis_dokumen) || !array_key_exists($jenis_dokumen, $documentTypes)) {
        $errors[] = 'Jenis dokumen harus dipilih dan valid.';
    }
    if (empty($keperluan)) $errors[] = 'Keperluan harus diisi.';
    if ($jumlah_salinan < 1) $errors[] = 'Jumlah salinan minimal 1.';

    $file_pendukung = null;
    if (!$alumni) $errors[] = 'Lengkapi profil alumni terlebih dahulu.';
    $upload = null;
    if (!$errors && isset($_FILES['file_pendukung']) && $_FILES['file_pendukung']['error'] !== UPLOAD_ERR_NO_FILE) {
        $upload = new FileUploader('doc');
        if ($upload->upload($_FILES['file_pendukung'])) {
            $file_pendukung = $upload->getFilename();
        } else {
            $errors[] = $upload->getError() ?? 'Gagal menyimpan berkas.';
        }
    }

    if (empty($errors)) {
        $sql = "INSERT INTO pengajuan_dokumen (alumni_id, jenis_dokumen, keperluan, jumlah_salinan, file_pendukung, status, created_at)
                VALUES (?, ?, ?, ?, ?, 'menunggu', NOW())";

        try {
            $result = $db->insert($sql, [$alumni['id'], $jenis_dokumen, $keperluan, $jumlah_salinan, $file_pendukung]);
        } catch (PDOException $error) {
            if ($upload && $file_pendukung) $upload->delete($file_pendukung);
            $result = false;
        }

        if ($result) {
            // Notify admins
            $adminUsers = $db->select("SELECT id FROM users WHERE role = 'admin'");
            foreach ($adminUsers as $admin) {
                createNotification(
                    $admin['id'],
                    'Pengajuan Dokumen Baru',
                    "Alumni {$alumni['nama_lengkap']} mengajukan {$documentTypes[$jenis_dokumen]}.",
                    'info',
                    base_url('/admin/dokumen')
                );
            }

            setFlash('success', 'Pengajuan dokumen berhasil dikirim.');
        } else {
            setFlash('error', 'Gagal menyimpan pengajuan.');
        }

        header('Location: ' . base_url('/alumni/dokumen'));
        exit;
    }
}

$csrfToken = generateCSRFToken();

$pageTitle = 'Pengajuan Dokumen';
$pageSubtitle = 'Ajukan legalisir ijazah, transkrip, atau surat keterangan lainnya.';
$isDashboard = true;

require_once __DIR__ . '/../../templates/header.php';
require_once __DIR__ . '/../../templates/sidebar.php';
?>

<!-- Layout Grid -->
<div class="grid grid-cols-1 lg:grid-cols-12 gap-8">
    <!-- Form Side -->
    <div class="lg:col-span-5 bg-white p-6 rounded-xl shadow-sm border border-gray-100 h-fit">
        <h3 id="ajukan-dokumen" tabindex="-1" class="scroll-mt-24 text-lg font-bold text-gray-800 mb-4 flex items-center gap-2">
            <svg class="w-5 h-5 text-indigo-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v3m0 0v3m0-3h3m-3 0H9m12 0a9 9 0 11-18 0 9 9 0 0118 0z"/>
            </svg>
            Ajukan Baru
        </h3>

        <?php if (!empty($errors)): ?>
            <div class="mb-4 p-4 rounded-lg bg-red-50 border border-red-200 text-red-700 text-sm">
                <ul class="list-disc pl-4 space-y-1">
                    <?php foreach ($errors as $err): ?>
                        <li><?= e($err) ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <form method="POST" enctype="multipart/form-data" class="space-y-4">
            <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">

            <div>
                <label class="block text-sm font-semibold text-gray-700 mb-1">Jenis Dokumen <span class="text-danger">*</span></label>
                <select name="jenis_dokumen" required class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 text-sm bg-white">
                    <option value="">-- Pilih Dokumen --</option>
                    <?php foreach ($documentTypes as $key => $label): ?>
                        <option value="<?= e($key) ?>" <?= (isset($_POST['jenis_dokumen']) && $_POST['jenis_dokumen'] === $key) ? 'selected' : '' ?>><?= e($label) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div>
                <label class="block text-sm font-semibold text-gray-700 mb-1">Keperluan <span class="text-danger">*</span></label>
                <textarea name="keperluan" rows="3" required placeholder="Jelaskan keperluan pengajuan dokumen..." class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 text-sm"><?= e($_POST['keperluan'] ?? '') ?></textarea>
            </div>

            <div>
                <label class="block text-sm font-semibold text-gray-700 mb-1">Jumlah Salinan</label>
                <input type="number" name="jumlah_salinan" value="<?= e($_POST['jumlah_salinan'] ?? 1) ?>" min="1" max="10" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 text-sm">
            </div>

            <div>
                <label for="file-pendukung" class="block text-sm font-semibold text-gray-700 mb-1">Lampiran opsional (PDF, JPG, atau PNG, maks. <?= e(str_replace('.', ',', (string) ($config['upload_max_size'] / 1048576))) ?> MB)</label>
                <input type="file" id="file-pendukung" name="file_pendukung" accept=".pdf,.jpg,.jpeg,.png" class="w-full text-sm text-gray-500 file:mr-4 file:py-2 file:px-4 file:rounded-lg file:border-0 file:text-sm file:font-semibold file:bg-indigo-50 file:text-indigo-700 hover:file:bg-indigo-100">
            </div>

            <button type="submit" class="w-full px-4 py-2.5 bg-blue-600 hover:bg-blue-700 text-white rounded-lg text-sm font-semibold transition flex items-center justify-center gap-2">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 19l9 2-9-18-9 18 9-2zm0 0v-8"/>
                </svg>
                Kirim Pengajuan
            </button>
        </form>
    </div>

    <!-- History Side -->
    <div class="lg:col-span-7 bg-white p-6 rounded-xl shadow-sm border border-gray-100">
        <h3 id="riwayat-pengajuan" tabindex="-1" class="scroll-mt-24 text-lg font-bold text-gray-800 mb-4 flex items-center gap-2">
            <svg class="w-5 h-5 text-indigo-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
            </svg>
            Riwayat Pengajuan
        </h3>

        <?php if (empty($pengajuan)): ?>
            <div class="text-center py-12">
                <svg class="mx-auto h-12 w-12 text-gray-300 mb-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 13V6a2 2 0 00-2-2H6a2 2 0 00-2 2v7m16 0a2 2 0 01-2 2H6a2 2 0 01-2-2m16 0V9a2 2 0 00-2-2H6a2 2 0 00-2 2v2"/>
                </svg>
                <p class="text-gray-500">Belum ada riwayat pengajuan dokumen.</p>
            </div>
        <?php else: ?>
            <div class="divide-y divide-gray-100">
                <?php foreach ($pengajuan as $req): ?>
                    <div class="py-4 first:pt-0 last:pb-0">
                        <div class="flex items-center justify-between gap-4 mb-2">
                            <h4 class="font-bold text-gray-900"><?= e($documentTypes[$req['jenis_dokumen']] ?? $req['jenis_dokumen']) ?></h4>
                            <?= statusBadge($req['status']) ?>
                        </div>
                        <p class="text-sm text-gray-600 mb-3"><?= e($req['keperluan']) ?></p>

                        <div class="flex flex-wrap items-center gap-x-4 gap-y-2 text-xs text-gray-400">
                            <span class="flex items-center gap-1">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7v12m0 0l-4-4m4 4l4-4"/>
                                </svg>
                                <?= e($req['jumlah_salinan']) ?> salinan
                            </span>
                            <span>•</span>
                            <span class="flex items-center gap-1">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                                </svg>
                                <?= format_date($req['created_at']) ?>
                            </span>

                            <?php if (!empty($req['file_pendukung'])): ?>
                                <span>•</span>
                                <a href="<?= base_url('/lampiran?jenis=dokumen&id=' . $req['id']) ?>" target="_blank" class="text-blue-600 hover:underline inline-flex items-center gap-1">
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.828 10.172a4 4 0 00-5.656 0l-4 4a4 4 0 105.656 5.656l1.102-1.101m-.758-4.899a4 4 0 005.656 0l4-4a4 4 0 00-5.656-5.656l-1.1 1.1"/>
                                    </svg>
                                    File Pendukung
                                </a>
                            <?php endif; ?>
                        </div>

                        <!-- Schedule Info -->
                        <?php if ($req['status'] === 'disetujui' && $req['jadwal_pengambilan']): ?>
                            <div class="mt-3 p-3 bg-green-50 text-green-800 text-xs rounded-lg border border-green-100">
                                <p class="font-semibold mb-1">Jadwal Pengambilan Dokumen:</p>
                                <p class="text-sm font-bold text-green-900"><?= format_date($req['jadwal_pengambilan']) ?></p>
                            </div>
                        <?php endif; ?>

                        <!-- Admin notes -->
                        <?php if (!empty($req['catatan_admin'])): ?>
                            <div class="mt-3 p-3 bg-gray-50 text-gray-700 text-xs rounded-lg border border-gray-100">
                                <p class="font-semibold mb-1 text-gray-500">Catatan Admin:</p>
                                <p class="text-sm font-medium text-gray-800"><?= e($req['catatan_admin']) ?></p>
                            </div>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php
require_once __DIR__ . '/../../templates/footer_sidebar.php';
require_once __DIR__ . '/../../templates/footer.php';
?>
