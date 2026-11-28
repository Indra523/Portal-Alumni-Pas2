<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/session.php';
require_once __DIR__ . '/../../lib/functions.php';
require_once __DIR__ . '/../../lib/auth.php';

requireRole(['admin', 'perusahaan']);
$isBkk = isAdmin();
$listPath = $isBkk ? '/admin/lamaran' : '/perusahaan/lamaran';

$db = db();
$userId = getUserId();

$company = $isBkk ? null : getPerusahaanByUserId($userId);
if (!$isBkk && !$company) {
    setFlash('error', 'Lengkapi profil perusahaan terlebih dahulu.');
    redirect('/perusahaan/profil');
}

// Handle status update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'update_status') {
    csrfVerify();

    $lamaranId = filter_var($_POST['lamaran_id'] ?? '', FILTER_VALIDATE_INT);
    $newStatus = trim($_POST['status'] ?? '');

    $validStatuses = ['dikirim', 'dilihat', 'diproses', 'diterima', 'ditolak'];

    if ($lamaranId && in_array($newStatus, $validStatuses)) {
        $sql = 'UPDATE lamaran l JOIN lowongan lo ON l.lowongan_id = lo.id
                SET l.status = ?, l.updated_at = NOW() WHERE l.id = ?';
        $params = [$newStatus, $lamaranId];
        if (!$isBkk) {
            $sql .= ' AND lo.perusahaan_id = ?';
            $params[] = $company['id'];
        }
        if ($db->update($sql, $params)) {
            setFlash('success', 'Status lamaran berhasil diperbarui!');
        } else {
            setFlash('error', 'Lamaran tidak ditemukan atau Anda tidak memiliki akses.');
        }
    } else {
        setFlash('error', 'Status tidak valid.');
    }

    redirect($listPath);
}

// Get filter
$filterLowongan = filter_var($_GET['lowongan'] ?? '', FILTER_VALIDATE_INT);

// Build query
$query = "
    SELECT l.*,
           lo.judul AS lowongan_judul, lo.posisi,
           u.id AS user_id, a.nama_lengkap, u.email,
           a.foto_profil AS alumni_foto, a.no_hp as no_telepon,
           p.nama_perusahaan
    FROM lamaran l
    JOIN lowongan lo ON l.lowongan_id = lo.id
    JOIN alumni a ON l.alumni_id = a.id
    JOIN users u ON a.user_id = u.id
    LEFT JOIN perusahaan p ON lo.perusahaan_id = p.id
    WHERE 1 = 1
";
$params = [];
if (!$isBkk) {
    $query .= ' AND lo.perusahaan_id = ?';
    $params[] = $company['id'];
}

if ($filterLowongan) {
    $query .= " AND l.lowongan_id = ?";
    $params[] = $filterLowongan;
}

$query .= " ORDER BY l.created_at DESC";

$lamarans = $db->select($query, $params);

// Get all jobs for filter dropdown
$jobFilter = $isBkk ? '' : 'WHERE perusahaan_id = ?';
$lowongans = $db->select("SELECT id, judul, posisi, status FROM lowongan {$jobFilter} ORDER BY created_at DESC",
    $isBkk ? [] : [$company['id']]);

// Statistics
$stats = [
    'total' => count($lamarans),
    'dikirim' => 0,
    'dilihat' => 0,
    'diproses' => 0,
    'diterima' => 0,
    'ditolak' => 0
];

foreach ($lamarans as $lamaran) {
    if (isset($stats[$lamaran['status']])) {
        $stats[$lamaran['status']]++;
    }
}

$csrfToken = generateCSRFToken();

$pageTitle = 'Lamaran Masuk';
$pageSubtitle = $isBkk ? 'Tinjau dan perbarui status lamaran alumni.' : 'Kelola lamaran untuk lowongan perusahaan Anda.';
$isDashboard = true;

require_once __DIR__ . '/../../templates/header.php';
require_once __DIR__ . '/../../templates/sidebar.php';
?>

<!-- Statistics Cards -->
<div class="grid grid-cols-2 md:grid-cols-6 gap-4 mb-8">
    <div class="bg-white rounded-xl p-4 shadow-sm border border-gray-100">
        <div class="text-2xl font-bold text-gray-900"><?= number_format($stats['total']) ?></div>
        <div class="text-xs text-gray-500">Total Lamaran</div>
    </div>
    <div class="bg-white rounded-xl p-4 shadow-sm border border-gray-100">
        <div class="text-2xl font-bold text-gray-600"><?= number_format($stats['dikirim']) ?></div>
        <div class="text-xs text-gray-500">Dikirim</div>
    </div>
    <div class="bg-white rounded-xl p-4 shadow-sm border border-gray-100">
        <div class="text-2xl font-bold text-yellow-600"><?= number_format($stats['dilihat']) ?></div>
        <div class="text-xs text-gray-500">Dilihat</div>
    </div>
    <div class="bg-white rounded-xl p-4 shadow-sm border border-gray-100">
        <div class="text-2xl font-bold text-blue-600"><?= number_format($stats['diproses']) ?></div>
        <div class="text-xs text-gray-500">Diproses</div>
    </div>
    <div class="bg-white rounded-xl p-4 shadow-sm border border-gray-100">
        <div class="text-2xl font-bold text-green-600"><?= number_format($stats['diterima']) ?></div>
        <div class="text-xs text-gray-500">Diterima</div>
    </div>
    <div class="bg-white rounded-xl p-4 shadow-sm border border-gray-100">
        <div class="text-2xl font-bold text-red-600"><?= number_format($stats['ditolak']) ?></div>
        <div class="text-xs text-gray-500">Ditolak</div>
    </div>
</div>

<!-- Filters -->
<div class="bg-white p-6 rounded-xl shadow-sm border border-gray-100 mb-6 flex flex-col md:flex-row md:items-center justify-between gap-4">
    <form method="GET" class="flex items-center gap-3">
        <select name="lowongan" onchange="this.form.submit()" class="px-4 py-2 border border-gray-300 rounded-lg text-sm bg-white focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 min-w-[240px]">
            <option value="">Semua Lowongan</option>
            <?php foreach ($lowongans as $job): ?>
                <option value="<?= $job['id'] ?>" <?= $filterLowongan == $job['id'] ? 'selected' : '' ?>>
                    <?= e($job['judul']) ?> - <?= e($job['posisi'] ?? 'Posisi umum') ?>
                </option>
            <?php endforeach; ?>
        </select>
        <?php if ($filterLowongan): ?>
            <a href="<?= base_url($listPath) ?>" class="p-2 border border-gray-300 rounded-lg text-gray-500 hover:bg-gray-50 transition" title="Clear Filter">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                </svg>
            </a>
        <?php endif; ?>
    </form>
    <div class="text-sm text-gray-500">
        Menampilkan <?= count($lamarans) ?> lamaran masuk.
    </div>
</div>

<!-- Applications Table Card -->
<div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
    <?php if (empty($lamarans)): ?>
        <div class="text-center py-12 px-4">
            <svg class="mx-auto h-12 w-12 text-gray-400 mb-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 13V6a2 2 0 00-2-2H6a2 2 0 00-2 2v7m16 0a2 2 0 01-2 2H6a2 2 0 01-2-2m16 0V9a2 2 0 00-2-2H6a2 2 0 00-2 2v2"/>
            </svg>
            <h4 class="font-bold text-gray-700 mb-1">Belum ada lamaran</h4>
            <p class="text-gray-500">
                <?= $filterLowongan ? 'Tidak ada lamaran untuk lowongan yang dipilih.' : 'Lamaran pekerjaan dari pelamar akan muncul di sini.' ?>
            </p>
        </div>
    <?php else: ?>
        <div class="overflow-x-auto">
            <table class="w-full">
                <thead class="bg-gray-50 border-b border-gray-100">
                    <tr>
                        <th class="px-6 py-3 text-left text-xs font-semibold text-gray-500 uppercase">Kandidat</th>
                        <th class="px-6 py-3 text-left text-xs font-semibold text-gray-500 uppercase">Lowongan</th>
                        <th class="px-6 py-3 text-left text-xs font-semibold text-gray-500 uppercase">Tanggal Lamar</th>
                        <th class="px-6 py-3 text-left text-xs font-semibold text-gray-500 uppercase">CV</th>
                        <th class="px-6 py-3 text-left text-xs font-semibold text-gray-500 uppercase">Status</th>
                        <th class="px-6 py-3 text-center text-xs font-semibold text-gray-500 uppercase">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    <?php foreach ($lamarans as $lamaran): ?>
                        <tr class="hover:bg-gray-50">
                            <!-- Candidate -->
                            <td class="px-6 py-4">
                                <div class="flex items-center gap-3">
                                    <span aria-hidden="true" class="flex h-10 w-10 items-center justify-center rounded-full bg-blue-100 font-bold text-blue-800"><?= e(getInitials($lamaran['nama_lengkap'])) ?></span>
                                    <div>
                                        <p class="font-bold text-gray-900"><?= e($lamaran['nama_lengkap']) ?></p>
                                        <p class="text-xs text-gray-500"><?= e($lamaran['email']) ?> • <?= e($lamaran['no_telepon'] ?? '-') ?></p>
                                    </div>
                                </div>
                            </td>

                            <!-- Job title -->
                            <td class="px-6 py-4">
                                <p class="font-semibold text-gray-800"><?= e($lamaran['lowongan_judul']) ?></p>
                                <p class="text-xs text-gray-500"><?= e($lamaran['posisi'] ?? 'Posisi umum') ?></p>
                            </td>

                            <!-- Date applied -->
                            <td class="px-6 py-4">
                                <p class="text-sm text-gray-700"><?= format_date($lamaran['created_at']) ?></p>
                                <p class="text-xs text-gray-400"><?= time_ago($lamaran['created_at']) ?></p>
                            </td>

                            <!-- CV -->
                            <td class="px-6 py-4">
                                <?php if (!empty($lamaran['cv_path'])): ?>
                                    <a href="<?= base_url('/lampiran?jenis=cv&id=' . $lamaran['id']) ?>" target="_blank" class="inline-flex items-center gap-1 text-sm font-semibold text-blue-600 hover:underline">
                                        <svg class="w-4 h-4 text-red-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z"/>
                                        </svg>
                                        Lihat CV
                                    </a>
                                <?php else: ?>
                                    <span class="text-xs text-gray-400">Tidak ada</span>
                                <?php endif; ?>
                            </td>

                            <!-- Status -->
                            <td class="px-6 py-4">
                                <?= statusBadge($lamaran['status']) ?>
                            </td>

                            <td class="px-6 py-4">
                                <form method="POST" class="flex items-center gap-2">
                                    <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                                    <input type="hidden" name="action" value="update_status">
                                    <input type="hidden" name="lamaran_id" value="<?= $lamaran['id'] ?>">
                                    <select name="status" aria-label="Status lamaran" class="rounded-lg border border-gray-300 p-2 text-sm">
                                        <?php foreach (['dikirim', 'dilihat', 'diproses', 'diterima', 'ditolak'] as $status): ?>
                                            <option value="<?= $status ?>" <?= $status === $lamaran['status'] ? 'selected' : '' ?>><?= statusLabel($status) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                    <button type="submit" class="rounded-lg bg-blue-700 px-3 py-2 text-sm font-medium text-white">Simpan status</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<?php
require_once __DIR__ . '/../../templates/footer_sidebar.php';
require_once __DIR__ . '/../../templates/footer.php';
?>
