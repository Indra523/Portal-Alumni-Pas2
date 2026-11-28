<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/session.php';
require_once __DIR__ . '/../../lib/functions.php';
require_once __DIR__ . '/../../lib/auth.php';

requireRole('admin');

$db = db();
$csrfToken = generateCSRFToken();

$id = (int)($_GET['id'] ?? 0);
if (!$id) {
    setFlash('error', 'ID alumni tidak valid');
    redirect(base_url('pages/admin/alumni.php'));
}

// Get alumni data first
$alumni = $db->selectOne("SELECT a.*, u.email, u.status as user_status, u.created_at as register_date
    FROM alumni a
    LEFT JOIN users u ON a.user_id = u.id
    WHERE a.id = ?", [$id]);

if (!$alumni) {
    setFlash('error', 'Data alumni tidak ditemukan');
    redirect(base_url('pages/admin/alumni.php'));
}

// Handle POST actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrfVerify();

    $action = $_POST['action'] ?? '';

    if ($action === 'approve') {
        $db->update("UPDATE users SET status = 'active' WHERE id = ?", [$alumni['user_id']]);
        logActivity(getUserId(), 'Approve Alumni', "Alumni ID: {$id}");
        setFlash('success', 'Alumni berhasil disetujui');
        redirect(base_url('pages/admin/alumni_detail.php?id=' . $id));
    }

    if ($action === 'reject') {
        $db->update("UPDATE users SET status = 'rejected' WHERE id = ?", [$alumni['user_id']]);
        logActivity(getUserId(), 'Reject Alumni', "Alumni ID: {$id}");
        setFlash('success', 'Alumni berhasil ditolak');
        redirect(base_url('pages/admin/alumni_detail.php?id=' . $id));
    }

    if ($action === 'update') {
        $nama = $_POST['nama'] ?? '';
        $email = $_POST['email'] ?? '';
        $nisn = $_POST['nisn'] ?? '';
        $nik = $_POST['nik'] ?? '';
        $tahun_lulus = $_POST['tahun_lulus'] ?? '';
        $jurusan = $_POST['jurusan'] ?? '';
        $no_hp = $_POST['no_hp'] ?? '';
        $alamat = $_POST['alamat'] ?? '';

        $db->update("UPDATE alumni SET nama_lengkap = ?, nisn = ?, nik = ?, tahun_lulus = ?, jurusan = ?, no_hp = ?, alamat = ?, updated_at = NOW() WHERE id = ?",
            [$nama, $nisn, $nik, $tahun_lulus, $jurusan, $no_hp, $alamat, $id]);

        // Update user email if changed
        if ($alumni['user_id'] && $email) {
            $db->update("UPDATE users SET email = ? WHERE id = ?", [$email, $alumni['user_id']]);
        }

        logActivity(getUserId(), 'Update Alumni Profile', "Alumni ID: {$id}");
        setFlash('success', 'Data alumni berhasil diupdate');
        redirect(base_url('pages/admin/alumni_detail.php?id=' . $id));
    }
}

// Get tracer study response
$tracerStudy = $db->selectOne("SELECT * FROM tracer_study_responses WHERE alumni_id = ? ORDER BY submitted_at DESC LIMIT 1", [$id]);

// Get lamaran history
$lamaran = $db->select("SELECT l.*, p.nama_perusahaan, p.logo as perusahaan_logo
    FROM lamaran l
    LEFT JOIN lowongan lo ON l.lowongan_id = lo.id
    LEFT JOIN perusahaan p ON lo.perusahaan_id = p.id
    WHERE l.alumni_id = ?
    ORDER BY l.created_at DESC
    LIMIT 10", [$id]);

// Get activity log for this alumni
$activities = $db->select("SELECT * FROM log_aktivitas WHERE user_id = ? ORDER BY created_at DESC LIMIT 20", [$alumni['user_id'] ?? 0]);

$config = require __DIR__ . '/../../config/config.php';
// Available jurusans
$jurusans = $config['jurusans'] ?? ['Teknik Komputer dan Jaringan (TKJ)', 'Multimedia (MM)'];

$pageTitle = 'Detail Alumni - ' . e($alumni['nama_lengkap'] ?? 'Unknown');
$pageSubtitle = 'Detail profil dan riwayat aktivitas alumni.';
$isDashboard = true;

require_once __DIR__ . '/../../templates/header.php';
require_once __DIR__ . '/../../templates/sidebar.php';
?>

<!-- Content Header -->
<div class="flex items-center mb-6">
    <a href="<?= base_url('pages/admin/alumni.php') ?>" class="mr-4 text-gray-500 hover:text-gray-700">
        <i class="fas fa-arrow-left"></i>
    </a>
    <div>
        <h1 class="text-2xl font-bold text-gray-800">Detail Alumni</h1>
        <p class="text-sm text-gray-500 mt-1"><?= e($alumni['nama_lengkap'] ?? '') ?></p>
    </div>
</div>
                        </div>
                    </div>
                    <div>
                        <?= statusBadge($alumni['status']) ?>
                    </div>
                </div>
            </header>

            <!-- Content -->
            <main class="p-8">
                <!-- Flash Messages -->
                <?php if ($flash = getFlash()): ?>
                    <div class="mb-6 p-4 rounded-lg <?= $flash['type'] === 'success' ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800' ?>">
                        <?= e($flash['message']) ?>
                    </div>
                <?php endif; ?>

                <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
                    <!-- Profile Card -->
                    <div class="lg:col-span-1">
                        <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
                            <!-- Profile Header -->
                            <div class="bg-gradient-to-r from-indigo-600 to-purple-600 px-6 py-8 text-center">
                                <div class="h-24 w-24 mx-auto bg-white rounded-full flex items-center justify-center mb-4">
                                    <?php if (!empty($alumni['foto_profil'])): ?>
                                        <img src="<?= base_url('uploads/profiles/' . $alumni['foto_profil']) ?>"
                                             alt="<?= e($alumni['nama']) ?>" class="h-24 w-24 rounded-full object-cover">
                                    <?php else: ?>
                                        <span class="text-3xl font-bold text-indigo-600"><?= strtoupper(substr($alumni['nama'] ?? 'U', 0, 1)) ?></span>
                                    <?php endif; ?>
                                </div>
                                <h3 class="text-xl font-bold text-white"><?= e($alumni['nama']) ?></h3>
                                <p class="text-indigo-200 mt-1"><?= e($alumni['email'] ?? '') ?></p>
                            </div>

                            <!-- Profile Info -->
                            <div class="p-6">
                                <h4 class="text-sm font-semibold text-gray-500 uppercase tracking-wider mb-4">Informasi Pribadi</h4>
                                <div class="space-y-4">
                                    <div class="flex items-start">
                                        <div class="h-8 w-8 bg-gray-100 rounded-lg flex items-center justify-center mr-3 flex-shrink-0">
                                            <i class="fas fa-id-card text-gray-500"></i>
                                        </div>
                                        <div>
                                            <p class="text-xs text-gray-500">NISN</p>
                                            <p class="text-sm font-medium text-gray-800"><?= e($alumni['nisn'] ?? '-') ?></p>
                                        </div>
                                    </div>
                                    <div class="flex items-start">
                                        <div class="h-8 w-8 bg-gray-100 rounded-lg flex items-center justify-center mr-3 flex-shrink-0">
                                            <i class="fas fa-fingerprint text-gray-500"></i>
                                        </div>
                                        <div>
                                            <p class="text-xs text-gray-500">NIK</p>
                                            <p class="text-sm font-medium text-gray-800"><?= e($alumni['nik'] ?? '-') ?></p>
                                        </div>
                                    </div>
                                    <div class="flex items-start">
                                        <div class="h-8 w-8 bg-gray-100 rounded-lg flex items-center justify-center mr-3 flex-shrink-0">
                                            <i class="fas fa-calendar text-gray-500"></i>
                                        </div>
                                        <div>
                                            <p class="text-xs text-gray-500">Tahun Lulus</p>
                                            <p class="text-sm font-medium text-gray-800"><?= e($alumni['tahun_lulus'] ?? '-') ?></p>
                                        </div>
                                    </div>
                                    <div class="flex items-start">
                                        <div class="h-8 w-8 bg-gray-100 rounded-lg flex items-center justify-center mr-3 flex-shrink-0">
                                            <i class="fas fa-graduation-cap text-gray-500"></i>
                                        </div>
                                        <div>
                                            <p class="text-xs text-gray-500">Jurusan</p>
                                            <p class="text-sm font-medium text-gray-800"><?= e($alumni['jurusan'] ?? '-') ?></p>
                                        </div>
                                    </div>
                                    <div class="flex items-start">
                                        <div class="h-8 w-8 bg-gray-100 rounded-lg flex items-center justify-center mr-3 flex-shrink-0">
                                            <i class="fas fa-phone text-gray-500"></i>
                                        </div>
                                        <div>
                                            <p class="text-xs text-gray-500">No. HP</p>
                                            <p class="text-sm font-medium text-gray-800"><?= e($alumni['no_hp'] ?? '-') ?></p>
                                        </div>
                                    </div>
                                    <div class="flex items-start">
                                        <div class="h-8 w-8 bg-gray-100 rounded-lg flex items-center justify-center mr-3 flex-shrink-0">
                                            <i class="fas fa-map-marker-alt text-gray-500"></i>
                                        </div>
                                        <div>
                                            <p class="text-xs text-gray-500">Alamat</p>
                                            <p class="text-sm font-medium text-gray-800"><?= e($alumni['alamat'] ?? '-') ?></p>
                                        </div>
                                    </div>
                                </div>

                                <!-- Registration Date -->
                                <div class="mt-6 pt-6 border-t border-gray-100">
                                    <p class="text-xs text-gray-500">Tanggal Pendaftaran</p>
                                    <p class="text-sm font-medium text-gray-800"><?= format_date($alumni['register_date'] ?? $alumni['created_at']) ?></p>
                                </div>

                                <!-- Rejection Reason -->
                                <?php if ($alumni['status'] === 'rejected' && !empty($alumni['rejection_reason'])): ?>
                                    <div class="mt-4 p-4 bg-red-50 rounded-lg">
                                        <p class="text-xs text-red-500 font-medium mb-1">Alasan Penolakan:</p>
                                        <p class="text-sm text-red-700"><?= e($alumni['rejection_reason']) ?></p>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>

                        <!-- Action Buttons -->
                        <?php if ($alumni['status'] === 'pending'): ?>
                            <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6 mt-6">
                                <h4 class="text-sm font-semibold text-gray-500 uppercase tracking-wider mb-4">Aksi</h4>
                                <div class="space-y-3">
                                    <form method="POST">
                                        <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                                        <input type="hidden" name="action" value="approve">
                                        <button type="submit" class="w-full px-4 py-3 bg-green-600 text-white rounded-lg hover:bg-green-700 flex items-center justify-center">
                                            <i class="fas fa-check mr-2"></i>Setujui Pendaftaran
                                        </button>
                                    </form>
                                    <button onclick="openRejectModal()" class="w-full px-4 py-3 bg-red-600 text-white rounded-lg hover:bg-red-700 flex items-center justify-center">
                                        <i class="fas fa-times mr-2"></i>Tolak Pendaftaran
                                    </button>
                                </div>
                            </div>
                        <?php endif; ?>

                        <button onclick="openEditModal()" class="w-full mt-4 px-4 py-3 border border-gray-300 text-gray-700 rounded-lg hover:bg-gray-50 flex items-center justify-center">
                            <i class="fas fa-edit mr-2"></i>Edit Data
                        </button>
                    </div>

                    <!-- Right Column -->
                    <div class="lg:col-span-2 space-y-6">
                        <!-- Tracer Study Section -->
                        <div class="bg-white rounded-xl shadow-sm border border-gray-100">
                            <div class="p-6 border-b border-gray-100">
                                <h3 class="text-lg font-semibold text-gray-800 flex items-center">
                                    <i class="fas fa-chart-pie mr-2 text-indigo-600"></i>
                                    Tracer Study
                                </h3>
                            </div>
                            <div class="p-6">
                                <?php if ($tracerStudy): ?>
                                    <div class="grid grid-cols-2 gap-4">
                                        <div class="p-4 bg-indigo-50 rounded-lg">
                                            <p class="text-xs text-indigo-500 font-medium">Status Utama</p>
                                            <p class="text-lg font-bold text-indigo-800 mt-1">
                                                <?= ucfirst(str_replace('_', ' ', $tracerStudy['status_utama'] ?? 'belum_isi')) ?>
                                            </p>
                                        </div>
                                        <div class="p-4 bg-purple-50 rounded-lg">
                                            <p class="text-xs text-purple-500 font-medium">Tanggal Pengisian</p>
                                            <p class="text-lg font-bold text-purple-800 mt-1">
                                                <?= format_date($tracerStudy['created_at']) ?>
                                            </p>
                                        </div>
                                    </div>

                                    <?php if ($tracerStudy['status_utama'] === 'bekerja'): ?>
                                        <div class="mt-4 p-4 bg-gray-50 rounded-lg">
                                            <div class="grid grid-cols-2 gap-4">
                                                <div>
                                                    <p class="text-xs text-gray-500">Nama Perusahaan</p>
                                                    <p class="text-sm font-medium text-gray-800"><?= e($tracerStudy['nama_perusahaan'] ?? '-') ?></p>
                                                </div>
                                                <div>
                                                    <p class="text-xs text-gray-500">Posisi/Jabatan</p>
                                                    <p class="text-sm font-medium text-gray-800"><?= e($tracerStudy['posisi'] ?? '-') ?></p>
                                                </div>
                                                <div>
                                                    <p class="text-xs text-gray-500">Gaji</p>
                                                    <p class="text-sm font-medium text-gray-800"><?= $tracerStudy['gaji'] ? 'Rp ' . number_format($tracerStudy['gaji']) : '-' ?></p>
                                                </div>
                                                <div>
                                                    <p class="text-xs text-gray-500">Bidang Usaha</p>
                                                    <p class="text-sm font-medium text-gray-800"><?= e($tracerStudy['bidang_usaha'] ?? '-') ?></p>
                                                </div>
                                            </div>
                                        </div>
                                    <?php elseif ($tracerStudy['status_utama'] === 'kuliah'): ?>
                                        <div class="mt-4 p-4 bg-gray-50 rounded-lg">
                                            <div class="grid grid-cols-2 gap-4">
                                                <div>
                                                    <p class="text-xs text-gray-500">Nama Universitas</p>
                                                    <p class="text-sm font-medium text-gray-800"><?= e($tracerStudy['nama_universitas'] ?? '-') ?></p>
                                                </div>
                                                <div>
                                                    <p class="text-xs text-gray-500">Program Studi</p>
                                                    <p class="text-sm font-medium text-gray-800"><?= e($tracerStudy['program_studi'] ?? '-') ?></p>
                                                </div>
                                            </div>
                                        </div>
                                    <?php elseif ($tracerStudy['status_utama'] === 'wiraswasta'): ?>
                                        <div class="mt-4 p-4 bg-gray-50 rounded-lg">
                                            <div class="grid grid-cols-2 gap-4">
                                                <div>
                                                    <p class="text-xs text-gray-500">Nama Usaha</p>
                                                    <p class="text-sm font-medium text-gray-800"><?= e($tracerStudy['nama_usaha'] ?? '-') ?></p>
                                                </div>
                                                <div>
                                                    <p class="text-xs text-gray-500">Bidang Usaha</p>
                                                    <p class="text-sm font-medium text-gray-800"><?= e($tracerStudy['bidang_usaha'] ?? '-') ?></p>
                                                </div>
                                            </div>
                                        </div>
                                    <?php endif; ?>
                                <?php else: ?>
                                    <div class="text-center py-8">
                                        <i class="fas fa-chart-pie text-4xl text-gray-300 mb-3"></i>
                                        <p class="text-gray-500">Belum mengisi tracer study</p>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>

                        <!-- Lamaran History -->
                        <div class="bg-white rounded-xl shadow-sm border border-gray-100">
                            <div class="p-6 border-b border-gray-100">
                                <h3 class="text-lg font-semibold text-gray-800 flex items-center">
                                    <i class="fas fa-file-alt mr-2 text-indigo-600"></i>
                                    Riwayat Lamaran
                                </h3>
                            </div>
                            <div class="p-6">
                                <?php if (empty($lamaran)): ?>
                                    <div class="text-center py-8">
                                        <i class="fas fa-inbox text-4xl text-gray-300 mb-3"></i>
                                        <p class="text-gray-500">Belum ada lamaran</p>
                                    </div>
                                <?php else: ?>
                                    <div class="space-y-4">
                                        <?php foreach ($lamaran as $l): ?>
                                            <div class="flex items-center justify-between p-4 bg-gray-50 rounded-lg hover:bg-gray-100 transition-colors">
                                                <div class="flex items-center">
                                                    <div class="h-12 w-12 bg-white rounded-lg flex items-center justify-center mr-4 shadow-sm">
                                                        <?php if (!empty($l['perusahaan_logo'])): ?>
                                                            <img src="<?= base_url('uploads/logos/' . $l['perusahaan_logo']) ?>"
                                                                 alt="<?= e($l['nama_perusahaan']) ?>" class="h-10 w-10 object-contain">
                                                        <?php else: ?>
                                                            <i class="fas fa-building text-gray-400"></i>
                                                        <?php endif; ?>
                                                    </div>
                                                    <div>
                                                        <p class="font-medium text-gray-800"><?= e($l['nama_perusahaan'] ?? 'Perusahaan Dihapus') ?></p>
                                                        <p class="text-sm text-gray-500"><?= e($l['posisi'] ?? '-') ?></p>
                                                    </div>
                                                </div>
                                                <div class="text-right">
                                                    <?= statusBadge($l['status']) ?>
                                                    <p class="text-xs text-gray-500 mt-1"><?= format_date($l['created_at']) ?></p>
                                                </div>
                                            </div>
                                        <?php endforeach; ?>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>

                        <!-- Activity Log -->
                        <div class="bg-white rounded-xl shadow-sm border border-gray-100">
                            <div class="p-6 border-b border-gray-100">
                                <h3 class="text-lg font-semibold text-gray-800 flex items-center">
                                    <i class="fas fa-history mr-2 text-indigo-600"></i>
                                    Riwayat Aktivitas
                                </h3>
                            </div>
                            <div class="p-6">
                                <?php if (empty($activities)): ?>
                                    <div class="text-center py-8">
                                        <i class="fas fa-history text-4xl text-gray-300 mb-3"></i>
                                        <p class="text-gray-500">Belum ada aktivitas</p>
                                    </div>
                                <?php else: ?>
                                    <div class="space-y-3">
                                        <?php foreach ($activities as $act): ?>
                                            <div class="flex items-start space-x-3">
                                                <div class="h-8 w-8 bg-gray-100 rounded-full flex items-center justify-center flex-shrink-0">
                                                    <i class="fas fa-circle text-xs text-gray-400"></i>
                                                </div>
                                                <div>
                                                    <p class="text-sm text-gray-800"><?= e($act['description'] ?? 'Aktivitas') ?></p>
                                                    <p class="text-xs text-gray-500 mt-1"><?= time_ago($act['created_at']) ?></p>
                                                </div>
                                            </div>
                                        <?php endforeach; ?>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
<?php
require_once __DIR__ . '/../../templates/footer_sidebar.php';
?>

    <!-- Edit Modal -->
    <div id="editModal" class="fixed inset-0 bg-black bg-opacity-50 hidden z-50 flex items-center justify-center">
        <div class="bg-white rounded-xl shadow-xl max-w-2xl w-full mx-4 max-h-[90vh] overflow-y-auto">
            <div class="p-6 border-b border-gray-200 sticky top-0 bg-white">
                <h3 class="text-lg font-semibold text-gray-800">Edit Data Alumni</h3>
            </div>
            <form method="POST">
                <div class="p-6 space-y-4">
                    <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                    <input type="hidden" name="action" value="update">

                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Nama Lengkap</label>
                            <input type="text" name="nama" value="<?= e($alumni['nama_lengkap']) ?>"
                                   class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500" required>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Email</label>
                            <input type="email" name="email" value="<?= e($alumni['email'] ?? '') ?>"
                                   class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500" required>
                        </div>
                    </div>

                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">NISN</label>
                            <input type="text" name="nisn" value="<?= e($alumni['nisn'] ?? '') ?>"
                                   class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">NIK</label>
                            <input type="text" name="nik" value="<?= e($alumni['nik'] ?? '') ?>"
                                   class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500">
                        </div>
                    </div>

                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Tahun Lulus</label>
                            <input type="text" name="tahun_lulus" value="<?= e($alumni['tahun_lulus'] ?? '') ?>"
                                   class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Jurusan</label>
                            <select name="jurusan" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500">
                                <option value="">Pilih Jurusan</option>
                                <?php foreach ($jurusans as $jur): ?>
                                    <option value="<?= e($jur) ?>" <?= ($alumni['jurusan'] ?? '') === $jur ? 'selected' : '' ?>><?= e($jur) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>

                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">No. HP</label>
                            <input type="text" name="no_hp" value="<?= e($alumni['no_hp'] ?? '') ?>"
                                   class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500">
                        </div>
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Alamat</label>
                        <textarea name="alamat" rows="2"
                                  class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500"><?= e($alumni['alamat'] ?? '') ?></textarea>
                    </div>
                </div>
                <div class="p-6 border-t border-gray-200 flex justify-end space-x-3 sticky bottom-0 bg-white">
                    <button type="button" onclick="closeEditModal()"
                            class="px-4 py-2 border border-gray-300 rounded-lg hover:bg-gray-50">
                        Batal
                    </button>
                    <button type="submit" class="px-4 py-2 bg-indigo-600 text-white rounded-lg hover:bg-indigo-700">
                        Simpan Perubahan
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Reject Modal -->
    <div id="rejectModal" class="fixed inset-0 bg-black bg-opacity-50 hidden z-50 flex items-center justify-center">
        <div class="bg-white rounded-xl shadow-xl max-w-md w-full mx-4">
            <div class="p-6 border-b border-gray-200">
                <h3 class="text-lg font-semibold text-gray-800">Tolak Pendaftaran</h3>
            </div>
            <form method="POST">
                <div class="p-6">
                    <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                    <input type="hidden" name="action" value="reject">
                    <p class="text-gray-600 mb-4">Apakah Anda yakin ingin menolak pendaftaran alumni ini?</p>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Alasan Penolakan</label>
                    <textarea name="reason" rows="3"
                              class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-red-500 focus:border-red-500"
                              placeholder="Masukkan alasan penolakan..."></textarea>
                </div>
                <div class="p-6 border-t border-gray-200 flex justify-end space-x-3">
                    <button type="button" onclick="closeRejectModal()"
                            class="px-4 py-2 border border-gray-300 rounded-lg hover:bg-gray-50">
                        Batal
                    </button>
                    <button type="submit" class="px-4 py-2 bg-red-600 text-white rounded-lg hover:bg-red-700">
                        Tolak
                    </button>
                </div>
            </form>
        </div>
    </div>

    <script>
        function openEditModal() {
            document.getElementById('editModal').classList.remove('hidden');
        }

        function closeEditModal() {
            document.getElementById('editModal').classList.add('hidden');
        }

        function openRejectModal() {
            document.getElementById('rejectModal').classList.remove('hidden');
        }

        function closeRejectModal() {
            document.getElementById('rejectModal').classList.add('hidden');
        }

        document.querySelectorAll('[id$="Modal"]').forEach(modal => {
            modal.addEventListener('click', function(e) {
                if (e.target === this) {
                    this.classList.add('hidden');
                }
            });
        });
    </script>

<?php
require_once __DIR__ . '/../../templates/footer.php';
?>
