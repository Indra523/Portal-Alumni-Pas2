<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/session.php';
require_once __DIR__ . '/../../lib/functions.php';
require_once __DIR__ . '/../../lib/auth.php';

requireRole('admin');

$db = db();

// Handle POST actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $id = (int)($_POST['id'] ?? 0);

    csrfVerify();

    if ($action === 'activate' && $id > 0) {
        $db->update("UPDATE lowongan SET status = 'active', updated_at = NOW() WHERE id = ?", [$id]);
        logActivity(getUserId(), 'activate_lowongan', "Activated lowongan ID: $id");
        setFlash('success', 'Lowongan berhasil diaktifkan.');
        redirect('/admin/lowongan');
    }

    if ($action === 'close' && $id > 0) {
        $db->update("UPDATE lowongan SET status = 'closed', updated_at = NOW() WHERE id = ?", [$id]);
        logActivity(getUserId(), 'close_lowongan', "Closed lowongan ID: $id");
        setFlash('success', 'Lowongan berhasil ditutup.');
        redirect('/admin/lowongan');
    }

    if ($action === 'delete' && $id > 0) {
        $removed = $db->delete(
            "DELETE lo FROM lowongan lo LEFT JOIN lamaran l ON l.lowongan_id = lo.id
             WHERE lo.id = ? AND l.id IS NULL", [$id]
        );
        if (!$removed) {
            setFlash('warning', 'Lowongan memiliki riwayat lamaran atau sudah dihapus. Gunakan Tutup untuk menghentikan pendaftaran.');
            redirect('/admin/lowongan');
        }
        logActivity(getUserId(), 'delete_lowongan', "Deleted lowongan ID: $id");
        setFlash('success', 'Lowongan berhasil dihapus.');
        redirect('/admin/lowongan');
    }
}

// Pagination
$page = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
$perPage = 15;
$offset = ($page - 1) * $perPage;

// Filter
$statusFilter = $_GET['status'] ?? 'all';

$whereClause = "WHERE 1=1";
$params = [];
if ($statusFilter === 'buka') {
    $whereClause .= " AND l.status = 'active'";
} elseif ($statusFilter === 'tutup') {
    $whereClause .= " AND l.status = 'closed'";
}

$totalData = $db->count("SELECT COUNT(*) FROM lowongan l $whereClause", $params);
$totalPages = ceil($totalData / $perPage);

$sql = "SELECT l.*, p.nama_perusahaan
        FROM lowongan l
        LEFT JOIN perusahaan p ON l.perusahaan_id = p.id
        $whereClause
        ORDER BY l.created_at DESC
        LIMIT $perPage OFFSET $offset";
$lowongan = $db->select($sql, $params);

$countAll = $db->count("SELECT COUNT(*) FROM lowongan");
$countBuka = $db->count("SELECT COUNT(*) FROM lowongan WHERE status = 'active'");
$countTutup = $db->count("SELECT COUNT(*) FROM lowongan WHERE status = 'closed'");

$tipeOptions = [
    'fulltime' => 'Full-time',
    'parttime' => 'Part-time',
    'magang' => 'Magang',
    'kontrak' => 'Kontrak'
];

$pageTitle = 'Manajemen Lowongan';
$pageSubtitle = 'Kelola lowongan kerja yang tersedia';
$isDashboard = true;

require_once __DIR__ . '/../../templates/header.php';
require_once __DIR__ . '/../../templates/sidebar.php';
?>

<div class="p-6">
    <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4 mb-6">
        <div>
            <h1 class="text-2xl font-bold text-gray-800"><?= e($pageTitle) ?></h1>
            <p class="text-gray-500"><?= e($pageSubtitle) ?></p>
        </div>
        <div>
            <a href="<?= base_url('/admin/lowongan/tambah') ?>"
               class="px-4 py-2.5 bg-green-600 hover:bg-green-700 text-white rounded-lg text-sm font-semibold transition flex items-center gap-1.5 shadow-sm">
                <i class="fas fa-plus"></i> Tambah Lowongan
            </a>
        </div>
    </div>

    <?php if ($flash = getFlash()): ?>
    <div class="mb-4 p-4 rounded-lg <?= $flash['type'] === 'success' ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800' ?>">
        <?= e($flash['message']) ?>
    </div>
    <?php endif; ?>

    <div class="bg-white rounded-xl shadow-sm p-1 mb-6 inline-flex overflow-x-auto">
        <a href="?status=all" class="px-4 py-2 rounded-lg text-sm font-medium whitespace-nowrap <?= $statusFilter === 'all' ? 'bg-blue-600 text-white' : 'text-gray-600 hover:bg-gray-100' ?>">
            Semua <span class="ml-1 bg-gray-200 px-2 py-0.5 rounded-full text-xs"><?= $countAll ?></span>
        </a>
        <a href="?status=buka" class="px-4 py-2 rounded-lg text-sm font-medium whitespace-nowrap <?= $statusFilter === 'buka' ? 'bg-green-600 text-white' : 'text-gray-600 hover:bg-gray-100' ?>">
            Buka <span class="ml-1 bg-green-200 text-green-800 px-2 py-0.5 rounded-full text-xs"><?= $countBuka ?></span>
        </a>
        <a href="?status=tutup" class="px-4 py-2 rounded-lg text-sm font-medium whitespace-nowrap <?= $statusFilter === 'tutup' ? 'bg-red-600 text-white' : 'text-gray-600 hover:bg-gray-100' ?>">
            Ditutup <span class="ml-1 bg-red-200 text-red-800 px-2 py-0.5 rounded-full text-xs"><?= $countTutup ?></span>
        </a>
    </div>

    <div class="bg-white rounded-xl shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Judul</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Perusahaan</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Lokasi</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Tipe</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Deadline</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Views</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Status</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200">
                    <?php if (empty($lowongan)): ?>
                    <tr>
                        <td colspan="8" class="px-6 py-8 text-center text-gray-500">
                            <svg class="mx-auto h-12 w-12 text-gray-400 mb-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 13.255A23.931 23.931 0 0112 15c-3.183 0-6.22-.62-9-1.745M16 6V4a2 2 0 00-2-2h-4a2 2 0 00-2 2v2m4 6h.01M5 20h14a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"></path>
                            </svg>
                            Tidak ada data lowongan
                        </td>
                    </tr>
                    <?php else: ?>
                    <?php foreach ($lowongan as $l): ?>
                    <tr class="hover:bg-gray-50">
                        <td class="px-6 py-4 font-medium text-gray-900"><?= e($l['judul']) ?></td>
                        <td class="px-6 py-4 text-gray-600"><?= e($l['nama_perusahaan'] ?? 'SMK Pasundan 2') ?></td>
                        <td class="px-6 py-4 text-gray-600"><?= e($l['lokasi'] ?? '-') ?></td>
                        <td class="px-6 py-4">
                            <?php
                            $tipeConfig = [
                                'fulltime' => 'bg-green-100 text-green-800',
                                'parttime' => 'bg-blue-100 text-blue-800',
                                'magang' => 'bg-yellow-100 text-yellow-800',
                                'kontrak' => 'bg-purple-100 text-purple-800'
                            ];
                            $tipeClass = $tipeConfig[$l['tipe_kerja']] ?? 'bg-gray-100 text-gray-800';
                            ?>
                            <span class="px-2 py-1 text-xs font-medium rounded-full <?= $tipeClass ?>">
                                <?= $tipeOptions[$l['tipe_kerja']] ?? ucfirst($l['tipe_kerja'] ?? '-') ?>
                            </span>
                        </td>
                        <td class="px-6 py-4 text-gray-600"><?= format_date($l['deadline']) ?></td>
                        <td class="px-6 py-4 text-gray-600"><?= number_format($l['views'] ?? 0) ?></td>
                        <td class="px-6 py-4"><?= statusBadge($l['status']) ?></td>
                        <td class="px-6 py-4">
                            <div class="flex items-center gap-2">
                                <a href="<?= base_url('pages/public/lowongan_detail.php?id=' . $l['id']) ?>" class="p-2 text-blue-600 hover:bg-blue-50 rounded-lg" title="Lihat">
                                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path>
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"></path>
                                    </svg>
                                </a>
                                <?php if ($l['status'] === 'active'): ?>
                                <form method="POST" class="inline">
                                    <input type="hidden" name="csrf_token" value="<?= $csrfToken ?>">
                                    <input type="hidden" name="action" value="close">
                                    <input type="hidden" name="id" value="<?= $l['id'] ?>">
                                    <button type="submit" class="p-2 text-yellow-600 hover:bg-yellow-50 rounded-lg" title="Tutup">
                                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18.364 18.364A9 9 0 005.636 5.636m12.728 12.728A9 9 0 015.636 5.636m12.728 12.728L5.636 5.636"></path>
                                        </svg>
                                    </button>
                                </form>
                                <?php else: ?>
                                <form method="POST" class="inline">
                                    <input type="hidden" name="csrf_token" value="<?= $csrfToken ?>">
                                    <input type="hidden" name="action" value="activate">
                                    <input type="hidden" name="id" value="<?= $l['id'] ?>">
                                    <button type="submit" class="p-2 text-green-600 hover:bg-green-50 rounded-lg" title="Aktifkan">
                                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path>
                                        </svg>
                                    </button>
                                </form>
                                <?php endif; ?>
                                <form method="POST" class="inline" onsubmit="return confirm('Yakin hapus?')">
                                    <input type="hidden" name="csrf_token" value="<?= $csrfToken ?>">
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="id" value="<?= $l['id'] ?>">
                                    <button type="submit" class="p-2 text-red-600 hover:bg-red-50 rounded-lg" title="Hapus">
                                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path>
                                        </svg>
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <?php if ($totalPages > 1): ?>
        <div class="px-6 py-4 border-t border-gray-200">
            <?= paginate($page, $totalPages, 'lowongan.php?status=' . $statusFilter . '&page=') ?>
        </div>
        <?php endif; ?>
    </div>
</div>

<?php require_once __DIR__ . '/../../templates/footer_sidebar.php'; ?>
<?php require_once __DIR__ . '/../../templates/footer.php'; ?>
