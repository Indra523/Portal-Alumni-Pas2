<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/session.php';
require_once __DIR__ . '/../../lib/functions.php';
require_once __DIR__ . '/../../lib/auth.php';

require_once __DIR__ . '/../../config/csrf.php';
requireRole('admin');

$db = db();
$csrfToken = generateCSRFToken();
$pageTitle = 'Notifikasi';
$pageSubtitle = 'Kelola notifikasi sistem';

// Handle actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrfVerify();

    $action = $_POST['action'] ?? '';

    if ($action === 'mark_read') {
        $id = (int) ($_POST['id'] ?? 0);
        if ($id) {
            $db->update("UPDATE notifikasi SET is_read = 1 WHERE id = ?", [$id]);
            logActivity(getUserId(), 'Notifikasi dibaca', "ID: {$id}");
        }
    }

    if ($action === 'mark_all_read') {
        $db->update("UPDATE notifikasi SET is_read = 1 WHERE is_read = 0");
        logActivity(getUserId(), 'Semua notifikasi ditandai dibaca', '');
        setFlash('success', 'Semua notifikasi berhasil ditandai sudah dibaca.');
        redirect('/admin/notifikasi');
    }

    if ($action === 'delete') {
        $id = (int) ($_POST['id'] ?? 0);
        if ($id) {
            $db->delete("DELETE FROM notifikasi WHERE id = ?", [$id]);
            logActivity(getUserId(), 'Notifikasi dihapus', "ID: {$id}");
            setFlash('success', 'Notifikasi berhasil dihapus.');
        }
    }

    if ($action === 'delete_all') {
        $db->delete("DELETE FROM notifikasi");
        logActivity(getUserId(), 'Semua notifikasi dihapus', '');
        setFlash('success', 'Semua notifikasi berhasil dihapus.');
        redirect('/admin/notifikasi');
    }
}

// Get filter
$filter = $_GET['filter'] ?? 'all';
$search = trim($_GET['search'] ?? '');
$page = max(1, (int) ($_GET['page'] ?? 1));
$perPage = 20;

// Build query
$where = "WHERE 1=1";
$params = [];

if ($filter === 'unread') {
    $where .= " AND n.is_read = 0";
}

if ($search) {
    $where .= " AND (n.judul LIKE ? OR n.pesan LIKE ?)";
    $params[] = "%{$search}%";
    $params[] = "%{$search}%";
}

// Count total
$total = $db->count("SELECT COUNT(*) FROM notifikasi n {$where}", $params);
$totalPages = ceil($total / $perPage);
$offset = ($page - 1) * $perPage;

// Get notifications
$notifikasi = $db->select("
    SELECT n.*, u.email as user_email,
        CASE
            WHEN u.role = 'alumni' THEN a.nama_lengkap
            WHEN u.role = 'perusahaan' THEN p.nama_perusahaan
            ELSE 'Admin'
        END as user_nama
    FROM notifikasi n
    LEFT JOIN users u ON u.id = n.user_id
    LEFT JOIN alumni a ON a.user_id = u.id
    LEFT JOIN perusahaan p ON p.user_id = u.id
    {$where}
    ORDER BY n.created_at DESC
    LIMIT {$perPage} OFFSET {$offset}
", $params);

// Counts
$countAll = $db->count("SELECT COUNT(*) FROM notifikasi", []);
$countUnread = $db->count("SELECT COUNT(*) FROM notifikasi WHERE is_read = 0", []);

// Page actions
$pageActions = '<div class="flex items-center gap-2">
    <form method="POST" class="inline">
        <input type="hidden" name="csrf_token" value="' . e($csrfToken) . '">
        <input type="hidden" name="action" value="mark_all_read">
        <button type="submit" class="inline-flex items-center gap-2 px-3 py-2 bg-green-600 hover:bg-green-700 text-white rounded-lg transition-colors text-sm font-medium">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
            </svg>
            Tandai Semua Dibaca
        </button>
    </form>
    <button onclick="confirmDeleteAll()" class="inline-flex items-center gap-2 px-3 py-2 bg-red-600 hover:bg-red-700 text-white rounded-lg transition-colors text-sm font-medium">
        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
        </svg>
        Hapus Semua
    </button>
</div>';

// Tipe notifikasi colors
$tipeColors = [
    'success' => 'bg-green-100 text-green-800',
    'danger' => 'bg-red-100 text-red-800',
    'warning' => 'bg-yellow-100 text-yellow-800',
    'info' => 'bg-blue-100 text-blue-800',
    'default' => 'bg-gray-100 text-gray-800',
];
$isDashboard = true;
require_once __DIR__ . '/../../templates/header.php';
require_once __DIR__ . '/../../templates/sidebar.php';
?>

                <!-- Filters -->
                <div class="bg-white rounded-xl shadow-sm border border-gray-100 mb-6">
                    <div class="flex flex-wrap items-center gap-4 p-4">
                        <!-- Tabs -->
                        <div class="flex border-b border-gray-200 md:border-b-0 md:border-r border-gray-200 pr-4 space-x-0 md:space-x-2 space-y-0 md:space-y-2">
                            <a href="?filter=all"
                               class="px-4 py-2 rounded-lg text-sm font-medium transition-colors <?= $filter === 'all' ? 'bg-primary text-white' : 'text-gray-600 hover:bg-gray-100' ?>">
                                Semua
                                <span class="ml-1 px-2 py-0.5 rounded-full text-xs <?= $filter === 'all' ? 'bg-white/20' : 'bg-gray-100' ?>">
                                    <?= $countAll ?>
                                </span>
                            </a>
                            <a href="?filter=unread"
                               class="px-4 py-2 rounded-lg text-sm font-medium transition-colors <?= $filter === 'unread' ? 'bg-primary text-white' : 'text-gray-600 hover:bg-gray-100' ?>">
                                Belum Dibaca
                                <span class="ml-1 px-2 py-0.5 rounded-full text-xs <?= $filter === 'unread' ? 'bg-white/20' : 'bg-red-100 text-red-700' ?>">
                                    <?= $countUnread ?>
                                </span>
                            </a>
                        </div>

                        <!-- Search -->
                        <form method="GET" class="flex-1 flex gap-2">
                            <input type="hidden" name="filter" value="<?= e($filter) ?>">
                            <div class="relative flex-1 max-w-md">
                                <input type="text" name="search" value="<?= e($search) ?>"
                                       placeholder="Cari notifikasi..."
                                       class="w-full pl-10 pr-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary focus:border-primary">
                                <svg class="absolute left-3 top-1/2 -translate-y-1/2 w-5 h-5 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                                </svg>
                            </div>
                            <button type="submit" class="px-4 py-2 bg-gray-100 hover:bg-gray-200 text-gray-700 rounded-lg transition-colors">
                                <i class="fas fa-search"></i>
                            </button>
                        </form>
                    </div>
                </div>

                <!-- Notifications List -->
                <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
                    <?php if (empty($notifikasi)): ?>
                        <div class="p-12 text-center">
                            <svg class="w-16 h-16 text-gray-300 mx-auto mb-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/>
                            </svg>
                            <h3 class="text-lg font-semibold text-gray-900 mb-1">Tidak ada notifikasi</h3>
                            <p class="text-gray-500">Notifikasi akan muncul ketika ada aktivitas baru di sistem.</p>
                        </div>
                    <?php else: ?>
                        <div class="divide-y divide-gray-100">
                            <?php foreach ($notifikasi as $notif): ?>
                                <div class="p-4 hover:bg-gray-50 transition-colors <?= !$notif['is_read'] ? 'bg-blue-50/50' : '' ?>">
                                    <div class="flex items-start gap-4">
                                        <!-- Icon -->
                                        <div class="flex-shrink-0 mt-1">
                                            <?php
                                            $iconColor = match($notif['tipe'] ?? 'info') {
                                                'success' => 'bg-green-100 text-green-600',
                                                'danger' => 'bg-red-100 text-red-600',
                                                'warning' => 'bg-yellow-100 text-yellow-600',
                                                'info' => 'bg-blue-100 text-blue-600',
                                                default => 'bg-gray-100 text-gray-600',
                                            };
                                            $icon = match($notif['tipe'] ?? 'info') {
                                                'success' => 'fa-check-circle',
                                                'danger' => 'fa-exclamation-circle',
                                                'warning' => 'fa-exclamation-triangle',
                                                'info' => 'fa-info-circle',
                                                default => 'fa-bell',
                                            };
                                            ?>
                                            <div class="w-10 h-10 rounded-full <?= $iconColor ?> flex items-center justify-center">
                                                <i class="fas <?= $icon ?>"></i>
                                            </div>
                                        </div>

                                        <!-- Content -->
                                        <div class="flex-1 min-w-0">
                                            <div class="flex items-start justify-between gap-2">
                                                <div class="flex-1">
                                                    <p class="font-medium text-gray-900 <?= !$notif['is_read'] ? 'font-semibold' : '' ?>">
                                                        <?= e($notif['judul']) ?>
                                                        <?php if (!$notif['is_read']): ?>
                                                            <span class="inline-block w-2 h-2 bg-blue-500 rounded-full ml-2"></span>
                                                        <?php endif; ?>
                                                    </p>
                                                    <p class="text-sm text-gray-600 mt-1"><?= e($notif['pesan']) ?></p>

                                                    <!-- Meta -->
                                                    <div class="flex items-center gap-4 mt-2 text-xs text-gray-500">
                                                        <span>
                                                            <i class="fas fa-user mr-1"></i>
                                                            <?= e($notif['user_email'] ?? 'System') ?>
                                                        </span>
                                                        <span>
                                                            <i class="fas fa-clock mr-1"></i>
                                                            <?= time_ago($notif['created_at']) ?>
                                                        </span>
                                                        <?php if ($notif['link']): ?>
                                                            <a href="<?= e($notif['link']) ?>" class="text-primary hover:underline">
                                                                <i class="fas fa-external-link-alt mr-1"></i>
                                                                Lihat
                                                            </a>
                                                        <?php endif; ?>
                                                    </div>
                                                </div>

                                                <!-- Actions -->
                                                <div class="flex items-center gap-1 flex-shrink-0">
                                                    <?php if (!$notif['is_read']): ?>
                                                        <form method="POST" class="inline">
                                                            <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                                                            <input type="hidden" name="action" value="mark_read">
                                                            <input type="hidden" name="id" value="<?= $notif['id'] ?>">
                                                            <button type="submit"
                                                                    class="p-2 text-green-600 hover:bg-green-100 rounded-lg transition-colors"
                                                                    title="Tandai dibaca">
                                                                <i class="fas fa-check"></i>
                                                            </button>
                                                        </form>
                                                    <?php endif; ?>

                                                    <form method="POST" class="inline"
                                                          onsubmit="return confirm('Yakin ingin menghapus notifikasi ini?')">
                                                        <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                                                        <input type="hidden" name="action" value="delete">
                                                        <input type="hidden" name="id" value="<?= $notif['id'] ?>">
                                                        <button type="submit"
                                                                class="p-2 text-red-600 hover:bg-red-100 rounded-lg transition-colors"
                                                                title="Hapus">
                                                            <i class="fas fa-trash"></i>
                                                        </button>
                                                    </form>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>

                        <!-- Pagination -->
                        <?php if ($totalPages > 1): ?>
                            <div class="px-6 py-4 border-t border-gray-100 flex items-center justify-between">
                                <div class="text-sm text-gray-500">
                                    Menampilkan <?= $offset + 1 ?> - <?= min($offset + $perPage, $total) ?> dari <?= $total ?>
                                </div>
                                <div class="flex items-center gap-2">
                                    <?php if ($page > 1): ?>
                                        <a href="?page=<?= $page - 1 ?>&filter=<?= e($filter) ?>&search=<?= e($search) ?>"
                                           class="px-3 py-2 border border-gray-300 rounded-lg hover:bg-gray-50 transition-colors">
                                            <i class="fas fa-chevron-left"></i>
                                        </a>
                                    <?php endif; ?>

                                    <?php
                                    $start = max(1, $page - 2);
                                    $end = min($totalPages, $page + 2);

                                    if ($start > 1):
                                    ?>
                                        <a href="?page=1&filter=<?= e($filter) ?>&search=<?= e($search) ?>"
                                           class="px-3 py-2 border border-gray-300 rounded-lg hover:bg-gray-50 transition-colors">
                                            1
                                        </a>
                                        <?php if ($start > 2): ?>
                                            <span class="px-2 text-gray-400">...</span>
                                        <?php endif; ?>
                                    <?php endif; ?>

                                    <?php for ($i = $start; $i <= $end; $i++): ?>
                                        <a href="?page=<?= $i ?>&filter=<?= e($filter) ?>&search=<?= e($search) ?>"
                                           class="px-3 py-2 border rounded-lg transition-colors <?= $i === $page ? 'bg-primary text-white border-primary' : 'border-gray-300 hover:bg-gray-50' ?>">
                                            <?= $i ?>
                                        </a>
                                    <?php endfor; ?>

                                    <?php if ($end < $totalPages): ?>
                                        <?php if ($end < $totalPages - 1): ?>
                                            <span class="px-2 text-gray-400">...</span>
                                        <?php endif; ?>
                                        <a href="?page=<?= $totalPages ?>&filter=<?= e($filter) ?>&search=<?= e($search) ?>"
                                           class="px-3 py-2 border border-gray-300 rounded-lg hover:bg-gray-50 transition-colors">
                                            <?= $totalPages ?>
                                        </a>
                                    <?php endif; ?>

                                    <?php if ($page < $totalPages): ?>
                                        <a href="?page=<?= $page + 1 ?>&filter=<?= e($filter) ?>&search=<?= e($search) ?>"
                                           class="px-3 py-2 border border-gray-300 rounded-lg hover:bg-gray-50 transition-colors">
                                            <i class="fas fa-chevron-right"></i>
                                        </a>
                                    <?php endif; ?>
                                </div>
                            </div>
                        <?php endif; ?>
                    <?php endif; ?>
<?php
require_once __DIR__ . '/../../templates/footer_sidebar.php';
?>

    <!-- Delete All Confirmation Modal -->
    <div id="deleteAllModal" class="fixed inset-0 bg-black/50 hidden z-50 flex items-center justify-center">
        <div class="bg-white rounded-xl shadow-xl max-w-md w-full mx-4 p-6">
            <div class="text-center">
                <div class="w-16 h-16 bg-red-100 rounded-full flex items-center justify-center mx-auto mb-4">
                    <svg class="w-8 h-8 text-red-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                    </svg>
                </div>
                <h3 class="text-lg font-semibold text-gray-900 mb-2">Hapus Semua Notifikasi?</h3>
                <p class="text-gray-600 mb-6">Tindakan ini tidak dapat dibatalkan. Semua notifikasi akan dihapus permanen.</p>
                <div class="flex gap-3">
                    <button onclick="closeDeleteAllModal()"
                            class="flex-1 px-4 py-2 border border-gray-300 text-gray-700 rounded-lg hover:bg-gray-50 transition-colors">
                        Batal
                    </button>
                    <form method="POST" class="flex-1">
                        <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                        <input type="hidden" name="action" value="delete_all">
                        <button type="submit"
                                class="w-full px-4 py-2 bg-red-600 text-white rounded-lg hover:bg-red-700 transition-colors">
                            Ya, Hapus
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <script>
        function confirmDeleteAll() {
            document.getElementById('deleteAllModal').classList.remove('hidden');
        }

        function closeDeleteAllModal() {
            document.getElementById('deleteAllModal').classList.add('hidden');
        }

        // Close modal on backdrop click
        document.getElementById('deleteAllModal').addEventListener('click', function(e) {
            if (e.target === this) {
                closeDeleteAllModal();
            }
        });
    </script>

<?php
require_once __DIR__ . '/../../templates/footer.php';
?>
