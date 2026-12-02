<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/session.php';
require_once __DIR__ . '/../../lib/functions.php';
require_once __DIR__ . '/../../lib/auth.php';

requireRole('admin');

$db = db();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrfVerify();

    $action = $_POST['action'] ?? '';
    $id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    if ($id !== false && in_array($action, ['approve', 'reject'], true)) {
        $approved = $action === 'approve';
        $updated = $db->update(
            "UPDATE perusahaan p JOIN users u ON u.id = p.user_id
             SET p.status = ?, u.status = ? WHERE p.id = ? AND u.role = 'perusahaan' AND u.status = 'pending'",
            [$approved ? 'approved' : 'rejected', $approved ? 'active' : 'rejected', $id]
        );

        if ($updated) {
            logActivity(getUserId(), $action . '_perusahaan', "Verifikasi perusahaan ID: $id");
            setFlash('success', $approved ? 'Perusahaan berhasil disetujui.' : 'Perusahaan berhasil ditolak.');
        } else {
            setFlash('warning', 'Pendaftaran perusahaan sudah diproses atau tidak ditemukan.');
        }
        header('Location: ' . base_url('/admin/perusahaan'), true, 303);
        exit;
    }
}

$statusFilter = $_GET['status'] ?? 'all';

// Pagination
$page = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
$perPage = 10;
$offset = ($page - 1) * $perPage;

// Search
$search = $_GET['search'] ?? '';

$where = "WHERE p.nama_perusahaan LIKE ?";
$params = ['%' . $search . '%'];
if ($statusFilter !== 'all') {
    $where .= " AND u.status = ?";
    $params[] = $statusFilter === 'approved' ? 'active' : $statusFilter;
}

// Count total
$totalData = $db->count("SELECT COUNT(*) FROM perusahaan p JOIN users u ON p.user_id = u.id $where", $params);
$totalPages = ceil($totalData / $perPage);

// Fetch data
$sql = "SELECT p.*, u.email, u.status as user_status FROM perusahaan p JOIN users u ON p.user_id = u.id $where ORDER BY p.created_at DESC LIMIT $perPage OFFSET $offset";
$perusahaan = $db->select($sql, $params);

// Count by status
$countAll = $db->count("SELECT COUNT(*) FROM perusahaan");
$countPending = $db->count("SELECT COUNT(*) FROM perusahaan p JOIN users u ON p.user_id = u.id WHERE u.status = 'pending'");
$countApproved = $db->count("SELECT COUNT(*) FROM perusahaan p JOIN users u ON p.user_id = u.id WHERE u.status = 'active'");
$countRejected = $db->count("SELECT COUNT(*) FROM perusahaan p JOIN users u ON p.user_id = u.id WHERE u.status = 'rejected'");

$csrfToken = generateCSRFToken();

$pageTitle = 'Manajemen Perusahaan';
$pageSubtitle = 'Kelola data perusahaan yang terdaftar di portal';
$isDashboard = true;

require_once __DIR__ . '/../../templates/header.php';
require_once __DIR__ . '/../../templates/sidebar.php';
?>

<div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4 mb-6">
    <div>
        <h1 class="text-2xl font-bold text-gray-800"><?= e($pageTitle) ?></h1>
        <p class="text-gray-500"><?= e($pageSubtitle) ?></p>
    </div>
    <div>
        <a href="<?= base_url('/admin/perusahaan/tambah') ?>"
           class="px-4 py-2.5 bg-green-600 hover:bg-green-700 text-white rounded-lg text-sm font-semibold transition flex items-center gap-1.5 shadow-sm">
            <i class="fas fa-plus"></i> Tambah Perusahaan
        </a>
    </div>
</div>

    <!-- Filter Tabs -->
    <div class="bg-white rounded-xl shadow-sm p-1 mb-6 inline-flex overflow-x-auto">
        <a href="?status=all&search=<?= e($search) ?>" class="px-4 py-2 rounded-lg text-sm font-medium whitespace-nowrap <?= $statusFilter === 'all' ? 'bg-blue-600 text-white' : 'text-gray-600 hover:bg-gray-100' ?>">
            Semua <span class="ml-1 bg-gray-200 px-2 py-0.5 rounded-full text-xs"><?= $countAll ?></span>
        </a>
        <a href="?status=pending&search=<?= e($search) ?>" class="px-4 py-2 rounded-lg text-sm font-medium whitespace-nowrap <?= $statusFilter === 'pending' ? 'bg-yellow-500 text-white' : 'text-gray-600 hover:bg-gray-100' ?>">
            Pending <span class="ml-1 bg-yellow-200 text-yellow-800 px-2 py-0.5 rounded-full text-xs"><?= $countPending ?></span>
        </a>
        <a href="?status=approved&search=<?= e($search) ?>" class="px-4 py-2 rounded-lg text-sm font-medium whitespace-nowrap <?= $statusFilter === 'approved' ? 'bg-green-600 text-white' : 'text-gray-600 hover:bg-gray-100' ?>">
            Approved <span class="ml-1 bg-green-200 text-green-800 px-2 py-0.5 rounded-full text-xs"><?= $countApproved ?></span>
        </a>
        <a href="?status=rejected&search=<?= e($search) ?>" class="px-4 py-2 rounded-lg text-sm font-medium whitespace-nowrap <?= $statusFilter === 'rejected' ? 'bg-red-600 text-white' : 'text-gray-600 hover:bg-gray-100' ?>">
            Rejected <span class="ml-1 bg-red-200 text-red-800 px-2 py-0.5 rounded-full text-xs"><?= $countRejected ?></span>
        </a>
    </div>

    <!-- Search -->
    <div class="bg-white rounded-xl shadow-sm p-4 mb-6">
        <form method="GET" class="flex flex-col md:flex-row gap-4">
            <input type="hidden" name="status" value="<?= e($statusFilter) ?>">
            <div class="flex-1">
                <input type="text" name="search" value="<?= e($search) ?>" placeholder="Cari nama perusahaan..."
                    class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
            </div>
            <button type="submit" class="px-6 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition">
                Cari
            </button>
            <?php if ($search || $statusFilter !== 'all'): ?>
            <a href="perusahaan.php" class="px-6 py-2 bg-gray-200 text-gray-700 rounded-lg hover:bg-gray-300 transition">
                Reset
            </a>
            <?php endif; ?>
        </form>
    </div>

    <!-- Table -->
    <div class="bg-white rounded-xl shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Nama Perusahaan</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Bidang Usaha</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Contact Person</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Email</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Status</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Tanggal</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200">
                    <?php if (empty($perusahaan)): ?>
                    <tr>
                        <td colspan="7" class="px-6 py-8 text-center text-gray-500">
                            <svg class="mx-auto h-12 w-12 text-gray-400 mb-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"></path>
                            </svg>
                            Tidak ada data perusahaan
                        </td>
                    </tr>
                    <?php else: ?>
                    <?php foreach ($perusahaan as $p): ?>
                    <tr class="hover:bg-gray-50">
                        <td class="px-6 py-4">
                            <div class="font-medium text-gray-900"><?= e($p['nama_perusahaan']) ?></div>
                        </td>
                        <td class="px-6 py-4 text-gray-600"><?= e($p['bidang_usaha'] ?? '-') ?></td>
                        <td class="px-6 py-4 text-gray-600"><?= e($p['contact_person'] ?? '-') ?></td>
                        <td class="px-6 py-4 text-gray-600"><?= e($p['email']) ?></td>
                        <td class="px-6 py-4">
                            <?= statusBadge($p['user_status']) ?>
                        </td>
                        <td class="px-6 py-4 text-gray-600"><?= format_date($p['created_at']) ?></td>
                        <td class="px-6 py-4">
                            <div class="flex items-center gap-2">
                                <button type="button" onclick="viewPerusahaan(<?= $p['id'] ?>)" class="p-2 text-blue-600 hover:bg-blue-50 rounded-lg transition" title="Lihat">
                                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path>
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"></path>
                                    </svg>
                                </button>
                                <?php if ($p['user_status'] === 'pending'): ?>
                                <form method="POST" class="inline">
                                    <input type="hidden" name="csrf_token" value="<?= $csrfToken ?>">
                                    <input type="hidden" name="action" value="approve">
                                    <input type="hidden" name="id" value="<?= $p['id'] ?>">
                                    <button type="submit" class="p-2 text-green-600 hover:bg-green-50 rounded-lg transition" title="Setujui">
                                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path>
                                        </svg>
                                    </button>
                                </form>
                                <form method="POST" class="inline">
                                    <input type="hidden" name="csrf_token" value="<?= $csrfToken ?>">
                                    <input type="hidden" name="action" value="reject">
                                    <input type="hidden" name="id" value="<?= $p['id'] ?>">
                                    <button type="submit" class="p-2 text-red-600 hover:bg-red-50 rounded-lg transition" title="Tolak">
                                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                                        </svg>
                                    </button>
                                </form>
                                <?php endif; ?>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <!-- Pagination -->
        <?php if ($totalPages > 1): ?>
        <div class="px-6 py-4 border-t border-gray-200">
            <?= paginate($page, $totalPages, 'perusahaan.php?' . ($search ? 'search=' . urlencode($search) . '&' : '') . 'page=') ?>
        </div>
        <?php endif; ?>
    </div>

<!-- View Modal -->
<div id="viewModal" class="fixed inset-0 bg-black bg-opacity-50 hidden z-50 flex items-center justify-center p-4">
    <div class="bg-white rounded-xl shadow-xl max-w-lg w-full max-h-[90vh] overflow-y-auto">
        <div class="p-6">
            <div class="flex items-center justify-between mb-4">
                <h3 class="text-lg font-bold text-gray-900">Detail Perusahaan</h3>
                <button onclick="closeModal()" class="p-2 hover:bg-gray-100 rounded-lg transition">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                    </svg>
                </button>
            </div>
            <div id="modalContent">
                <!-- Content loaded via AJAX -->
            </div>
        </div>
    </div>
</div>

<script>
function viewPerusahaan(id) {
    document.getElementById('viewModal').classList.remove('hidden');
    document.getElementById('modalContent').innerHTML = '<div class="text-center py-8"><div class="animate-spin h-8 w-8 border-4 border-blue-500 border-t-transparent rounded-full mx-auto"></div></div>';

    fetch('get_perusahaan.php?id=' + id)
        .then(r => r.json())
        .then(data => {
            document.getElementById('modalContent').innerHTML = `
                <div class="space-y-4">
                    <div>
                        <label class="text-sm text-gray-500">Nama Perusahaan</label>
                        <p class="font-medium">${data.nama_perusahaan || '-'}</p>
                    </div>
                    <div>
                        <label class="text-sm text-gray-500">Bidang Usaha</label>
                        <p>${data.bidang_usaha || '-'}</p>
                    </div>
                    <div>
                        <label class="text-sm text-gray-500">Alamat</label>
                        <p>${data.alamat || '-'}</p>
                    </div>
                    <div>
                        <label class="text-sm text-gray-500">Website</label>
                        <p>${data.website ? '<a href="'+data.website+'" target="_blank" class="text-blue-600 hover:underline">'+data.website+'</a>' : '-'}</p>
                    </div>
                    <div>
                        <label class="text-sm text-gray-500">Contact Person</label>
                        <p>${data.contact_person || '-'}</p>
                    </div>
                    <div>
                        <label class="text-sm text-gray-500">No. Telepon</label>
                        <p>${data.no_telp || '-'}</p>
                    </div>
                    <div>
                        <label class="text-sm text-gray-500">Email</label>
                        <p>${data.email || '-'}</p>
                    </div>
                    <div>
                        <label class="text-sm text-gray-500">Deskripsi</label>
                        <p class="text-gray-600">${data.deskripsi || '-'}</p>
                    </div>
                </div>
            `;
        })
        .catch(() => {
            document.getElementById('modalContent').innerHTML = '<p class="text-red-500 text-center">Gagal memuat data</p>';
        });
}

function closeModal() {
    document.getElementById('viewModal').classList.add('hidden');
}

document.getElementById('viewModal').addEventListener('click', function(e) {
    if (e.target === this) closeModal();
});
</script>

<?php require_once __DIR__ . '/../../templates/footer_sidebar.php'; ?>
<?php require_once __DIR__ . '/../../templates/footer.php'; ?>
