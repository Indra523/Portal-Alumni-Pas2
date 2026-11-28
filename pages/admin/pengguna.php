<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/session.php';
require_once __DIR__ . '/../../lib/functions.php';
require_once __DIR__ . '/../../lib/auth.php';

requireRole('admin');

$db = db();
$csrfToken = generateCSRFToken();
$pageTitle = 'Kelola Pengguna';
$pageSubtitle = 'Kelola semua akun pengguna sistem';

// Handle POST actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrfVerify();

    $action = $_POST['action'] ?? '';

    // Approve user
    if ($action === 'approve') {
        $id = (int) ($_POST['id'] ?? 0);
        $user = $db->selectOne("SELECT email, role FROM users WHERE id = ?", [$id]);

        if ($user) {
            $db->update("UPDATE users SET status = 'active' WHERE id = ?", [$id]);
            createNotification($id, 'Akun Disetujui', 'Akun Anda telah disetujui oleh administrator. Sekarang Anda dapat login.', 'success');
            logActivity(getUserId(), 'Menyetujui pengguna', "User ID: {$id}, Email: {$user['email']}");
            setFlash('success', 'Pengguna berhasil disetujui.');
        }
    }

    // Reject user
    if ($action === 'reject') {
        $id = (int) ($_POST['id'] ?? 0);
        $user = $db->selectOne("SELECT email, role FROM users WHERE id = ?", [$id]);

        if ($user) {
            $db->update("UPDATE users SET status = 'rejected' WHERE id = ?", [$id]);
            createNotification($id, 'Akun Ditolak', 'Mohon maaf, pendaftaran Anda ditolak. Hubungi administrator untuk informasi lebih lanjut.', 'danger');
            logActivity(getUserId(), 'Menolak pengguna', "User ID: {$id}, Email: {$user['email']}");
            setFlash('success', 'Pengguna berhasil ditolak.');
        }
    }

    // Activate/deactivate user
    if ($action === 'toggle_status') {
        $id = (int) ($_POST['id'] ?? 0);
        $record = $db->selectOne('SELECT status FROM users WHERE id = ?', [$id]);
        $currentStatus = $record['status'] ?? null;
        if (!$record || $id === getUserId()) redirect('/admin/pengguna');

        $newStatus = $currentStatus === 'active' ? 'inactive' : 'active';
        $db->update("UPDATE users SET status = ? WHERE id = ?", [$newStatus, $id]);
        logActivity(getUserId(), 'Mengubah status pengguna', "User ID: {$id}, Status: {$newStatus}");

        $statusText = $newStatus === 'active' ? 'diaktifkan' : 'dinonaktifkan';
        setFlash('success', "Pengguna berhasil {$statusText}.");
    }

    // Delete user
    if ($action === 'delete') {
        $id = (int) ($_POST['id'] ?? 0);

        // Prevent self-deletion
        if ($id === getUserId()) {
            setFlash('error', 'Anda tidak dapat menghapus akun sendiri.');
            redirect(base_url('/admin/pengguna'));
        }

        $user = $db->selectOne("SELECT email, role FROM users WHERE id = ?", [$id]);
        if ($user) {
            // Delete related data based on role
            if ($user['role'] === 'alumni') {
                $db->delete("DELETE FROM alumni WHERE user_id = ?", [$id]);
            } elseif ($user['role'] === 'perusahaan') {
                $db->delete("DELETE FROM perusahaan WHERE user_id = ?", [$id]);
            }

            $db->delete("DELETE FROM notifikasi WHERE user_id = ?", [$id]);
            $db->delete("DELETE FROM users WHERE id = ?", [$id]);

            logActivity(getUserId(), 'Menhgapus pengguna', "User ID: {$id}, Email: {$user['email']}");
            setFlash('success', 'Pengguna berhasil dihapus.');
        }
    }

    // Admin verifies identity before setting a replacement password.
    if ($action === 'reset_password') {
        $id = (int) ($_POST['id'] ?? 0);
        $password = $_POST['replacement_password'] ?? '';
        if (!is_string($password) || strlen($password) < 12 || strlen($password) > 72) {
            setFlash('error', 'Gunakan kata sandi pengganti antara 12 dan 72 byte.');
        } elseif ($id && updatePassword($id, $password)) {
            logActivity(getUserId(), 'Mereset kata sandi', "User ID: {$id}");
            setFlash('success', 'Kata sandi diperbarui. Sampaikan secara privat kepada pemilik akun yang sudah diverifikasi.');
        } else {
            setFlash('error', 'Kata sandi gagal diperbarui.');
        }
    }

    // Add new user (admin only)
    if ($action === 'create') {
        $email = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';
        $role = $_POST['role'] ?? 'alumni';
        $nama = trim($_POST['nama'] ?? '');

        // Validate
        if (empty($email) || empty($password) || empty($nama)) {
            setFlash('error', 'Semua field harus diisi.');
            redirect(base_url('/admin/pengguna'));
        }

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            setFlash('error', 'Format email tidak valid.');
            redirect(base_url('/admin/pengguna'));
        }

        if (strlen($password) < 6) {
            setFlash('error', 'Password minimal 6 karakter.');
            redirect(base_url('/admin/pengguna'));
        }

        // Check if email exists
        $existing = $db->selectOne("SELECT id FROM users WHERE email = ?", [$email]);
        if ($existing) {
            setFlash('error', 'Email sudah terdaftar.');
            redirect(base_url('/admin/pengguna'));
        }

        // Create user
        $hashedPassword = password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]);
        $userId = $db->insert("INSERT INTO users (email, password, role, status, created_at) VALUES (?, ?, ?, 'active', NOW())",
            [$email, $hashedPassword, $role]);

        // Create profile
        if ($role === 'alumni') {
            $db->insert("INSERT INTO alumni (user_id, nama_lengkap, created_at) VALUES (?, ?, NOW())", [$userId, $nama]);
        } elseif ($role === 'perusahaan') {
            $db->insert("INSERT INTO perusahaan (user_id, nama_perusahaan, email, created_at) VALUES (?, ?, ?, NOW())", [$userId, $nama, $email]);
        }

        logActivity(getUserId(), 'Membuat pengguna baru', "Email: {$email}, Role: {$role}");
        setFlash('success', 'Pengguna berhasil dibuat.');
        redirect(base_url('/admin/pengguna'));
    }

    redirect(base_url('/admin/pengguna'));
}

// Get filters
$roleFilter = $_GET['role'] ?? 'all';
$statusFilter = $_GET['status'] ?? 'all';
$search = trim($_GET['search'] ?? '');
$page = max(1, (int) ($_GET['page'] ?? 1));
$perPage = 20;

// Build query
$where = "WHERE 1=1";
$params = [];

if ($roleFilter !== 'all') {
    $where .= " AND u.role = ?";
    $params[] = $roleFilter;
}

if ($statusFilter !== 'all') {
    $where .= " AND u.status = ?";
    $params[] = $statusFilter;
}

if ($search) {
    $where .= " AND (u.email LIKE ? OR a.nama_lengkap LIKE ? OR p.nama_perusahaan LIKE ?)";
    $params[] = "%{$search}%";
    $params[] = "%{$search}%";
    $params[] = "%{$search}%";
}

// Count total
$countSql = "
    SELECT COUNT(*) FROM users u
    LEFT JOIN alumni a ON a.user_id = u.id
    LEFT JOIN perusahaan p ON p.user_id = u.id
    {$where}
";
$total = $db->count($countSql, $params);
$totalPages = ceil($total / $perPage);
$offset = ($page - 1) * $perPage;

// Get users
$users = $db->select("
    SELECT u.*,
        a.nama_lengkap as alumni_nama,
        p.nama_perusahaan,
        CASE
            WHEN u.role = 'alumni' THEN a.nama_lengkap
            WHEN u.role = 'perusahaan' THEN p.nama_perusahaan
            ELSE u.email
        END as display_name
    FROM users u
    LEFT JOIN alumni a ON a.user_id = u.id
    LEFT JOIN perusahaan p ON p.user_id = u.id
    {$where}
    ORDER BY u.created_at DESC
    LIMIT {$perPage} OFFSET {$offset}
", $params);

// Counts
$countAll = $db->count("SELECT COUNT(*) FROM users", []);
$countAdmins = $db->count("SELECT COUNT(*) FROM users WHERE role = 'admin'", []);
$countPending = $db->count("SELECT COUNT(*) FROM users WHERE status = 'pending'", []);

// Page actions
$pageActions = '<button onclick="openCreateModal()" class="inline-flex items-center gap-2 px-4 py-2 bg-primary hover:bg-primary/90 text-white rounded-lg transition-colors text-sm font-medium">
    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
    </svg>
    Tambah Pengguna
</button>';
?>
<?php
$isDashboard = true;
require_once __DIR__ . '/../../templates/header.php';
require_once __DIR__ . '/../../templates/sidebar.php';
?>

                <!-- Stats -->
                <div class="grid grid-cols-2 md:grid-cols-4 gap-4 mb-6">
                    <div class="bg-white rounded-xl p-4 shadow-sm border border-gray-100">
                        <div class="text-2xl font-bold text-gray-900"><?= number_format($countAll) ?></div>
                        <div class="text-sm text-gray-500">Total Pengguna</div>
                    </div>
                    <div class="bg-white rounded-xl p-4 shadow-sm border border-gray-100">
                        <div class="text-2xl font-bold text-blue-600"><?= number_format($countAdmins) ?></div>
                        <div class="text-sm text-gray-500">Administrator</div>
                    </div>
                    <div class="bg-white rounded-xl p-4 shadow-sm border border-gray-100">
                        <div class="text-2xl font-bold text-yellow-600"><?= number_format($countPending) ?></div>
                        <div class="text-sm text-gray-500">Menunggu Persetujuan</div>
                    </div>
                    <div class="bg-white rounded-xl p-4 shadow-sm border border-gray-100">
                        <div class="text-2xl font-bold text-green-600"><?= number_format($countAll - $countPending) ?></div>
                        <div class="text-sm text-gray-500">Aktif</div>
                    </div>
                </div>

                <!-- Filters -->
                <div class="bg-white rounded-xl shadow-sm border border-gray-100 mb-6">
                    <div class="p-4">
                        <form method="GET" class="flex flex-wrap items-center gap-4">
                            <!-- Role Filter -->
                            <div class="flex items-center gap-2">
                                <label class="text-sm text-gray-600">Role:</label>
                                <select name="role" onchange="this.form.submit()"
                                        class="px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary focus:border-primary text-sm">
                                    <option value="all" <?= $roleFilter === 'all' ? 'selected' : '' ?>>Semua</option>
                                    <option value="admin" <?= $roleFilter === 'admin' ? 'selected' : '' ?>>Admin</option>
                                    <option value="alumni" <?= $roleFilter === 'alumni' ? 'selected' : '' ?>>Alumni</option>
                                    <option value="perusahaan" <?= $roleFilter === 'perusahaan' ? 'selected' : '' ?>>Perusahaan</option>
                                </select>
                            </div>

                            <!-- Status Filter -->
                            <div class="flex items-center gap-2">
                                <label class="text-sm text-gray-600">Status:</label>
                                <select name="status" onchange="this.form.submit()"
                                        class="px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary focus:border-primary text-sm">
                                    <option value="all" <?= $statusFilter === 'all' ? 'selected' : '' ?>>Semua</option>
                                    <option value="active" <?= $statusFilter === 'active' ? 'selected' : '' ?>>Aktif</option>
                                    <option value="pending" <?= $statusFilter === 'pending' ? 'selected' : '' ?>>Menunggu</option>
                                    <option value="inactive" <?= $statusFilter === 'inactive' ? 'selected' : '' ?>>Nonaktif</option>
                                    <option value="rejected" <?= $statusFilter === 'rejected' ? 'selected' : '' ?>>Ditolak</option>
                                </select>
                            </div>

                            <!-- Search -->
                            <div class="flex-1 flex gap-2">
                                <div class="relative flex-1 max-w-xs">
                                    <input type="text" name="search" value="<?= e($search) ?>"
                                           placeholder="Cari email, nama..."
                                           class="w-full pl-10 pr-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary focus:border-primary text-sm">
                                    <svg class="absolute left-3 top-1/2 -translate-y-1/2 w-5 h-5 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                                    </svg>
                                </div>
                                <button type="submit" class="px-4 py-2 bg-gray-100 hover:bg-gray-200 text-gray-700 rounded-lg transition-colors">
                                    <i class="fas fa-search"></i>
                                </button>
                            </div>
                        </form>
                    </div>
                </div>

                <!-- Users Table -->
                <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
                    <div class="overflow-x-auto">
                        <table class="w-full">
                            <thead class="bg-gray-50">
                                <tr>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Pengguna</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Role</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Status</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Terakhir Login</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Bergabung</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Aksi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100">
                                <?php if (empty($users)): ?>
                                    <tr>
                                        <td colspan="6" class="px-6 py-12 text-center text-gray-500">
                                            <svg class="w-12 h-12 text-gray-300 mx-auto mb-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"/>
                                            </svg>
                                            <p>Tidak ada pengguna ditemukan</p>
                                        </td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($users as $user): ?>
                                        <tr class="hover:bg-gray-50">
                                            <td class="px-6 py-4">
                                                <div class="flex items-center gap-3">
                                                    <div class="w-10 h-10 rounded-full bg-primary/10 flex items-center justify-center flex-shrink-0">
                                                        <span class="text-primary font-bold text-sm"><?= e(getInitials($user['display_name'] ?? 'U')) ?></span>
                                                    </div>
                                                    <div>
                                                        <p class="font-medium text-gray-900"><?= e($user['display_name'] ?? '-') ?></p>
                                                        <p class="text-sm text-gray-500"><?= e($user['email']) ?></p>
                                                    </div>
                                                </div>
                                            </td>
                                            <td class="px-6 py-4">
                                                <?= roleBadge($user['role']) ?>
                                            </td>
                                            <td class="px-6 py-4">
                                                <?= statusBadge($user['status']) ?>
                                            </td>
                                            <td class="px-6 py-4 text-sm text-gray-500">
                                                <?= $user['last_login'] ? time_ago($user['last_login']) : 'Belum pernah' ?>
                                            </td>
                                            <td class="px-6 py-4 text-sm text-gray-500">
                                                <?= format_date($user['created_at']) ?>
                                            </td>
                                            <td class="px-6 py-4">
                                                <div class="flex items-center gap-1">
                                                    <?php if ($user['status'] === 'pending'): ?>
                                                        <form method="POST" class="inline">
                                                            <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                                                            <input type="hidden" name="action" value="approve">
                                                            <input type="hidden" name="id" value="<?= $user['id'] ?>">
                                                            <button type="submit" class="p-2 text-green-600 hover:bg-green-100 rounded-lg transition-colors" title="Setujui">
                                                                <i class="fas fa-check"></i>
                                                            </button>
                                                        </form>
                                                        <form method="POST" class="inline">
                                                            <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                                                            <input type="hidden" name="action" value="reject">
                                                            <input type="hidden" name="id" value="<?= $user['id'] ?>">
                                                            <button type="submit" class="p-2 text-red-600 hover:bg-red-100 rounded-lg transition-colors" title="Tolak">
                                                                <i class="fas fa-times"></i>
                                                            </button>
                                                        </form>
                                                    <?php else: ?>
                                                        <form method="POST" class="inline">
                                                            <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                                                            <input type="hidden" name="action" value="toggle_status">
                                                            <input type="hidden" name="id" value="<?= $user['id'] ?>">
                                                            <input type="hidden" name="current_status" value="<?= $user['status'] ?>">
                                                            <button type="submit"
                                                                    class="p-2 <?= $user['status'] === 'active' ? 'text-yellow-600 hover:bg-yellow-100' : 'text-green-600 hover:bg-green-100' ?> rounded-lg transition-colors"
                                                                    title="<?= $user['status'] === 'active' ? 'Nonaktifkan' : 'Aktifkan' ?>">
                                                                <i class="fas <?= $user['status'] === 'active' ? 'fa-ban' : 'fa-check' ?>"></i>
                                                            </button>
                                                        </form>
                                                    <?php endif; ?>

                                                    <details class="text-left">
                                                        <summary class="cursor-pointer text-sm text-blue-700">Atur ulang sandi</summary>
                                                        <form method="POST" class="mt-2 space-y-2">
                                                            <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                                                            <input type="hidden" name="action" value="reset_password">
                                                            <input type="hidden" name="id" value="<?= $user['id'] ?>">
                                                            <label class="block text-xs">Kata sandi pengganti
                                                                <input type="password" name="replacement_password" minlength="12" maxlength="72" required autocomplete="new-password" class="block rounded border px-2 py-1">
                                                            </label>
                                                            <button type="submit" class="text-sm font-semibold text-blue-700">Simpan sandi</button>
                                                        </form>
                                                    </details>

                                                    <?php if ($user['id'] !== getUserId()): ?>
                                                        <form method="POST" class="inline"
                                                              onsubmit="return confirm('Hapus akun pengguna ini?')">
                                                            <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                                                            <input type="hidden" name="action" value="delete">
                                                            <input type="hidden" name="id" value="<?= $user['id'] ?>">
                                                            <button type="submit"
                                                                    class="p-2 text-red-600 hover:bg-red-100 rounded-lg transition-colors"
                                                                    title="Hapus">
                                                                <i class="fas fa-trash"></i>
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
                        <div class="px-6 py-4 border-t border-gray-100 flex items-center justify-between">
                            <div class="text-sm text-gray-500">
                                Menampilkan <?= $offset + 1 ?> - <?= min($offset + $perPage, $total) ?> dari <?= $total ?>
                            </div>
                            <div class="flex items-center gap-2">
                                <?php if ($page > 1): ?>
                                    <a href="?page=<?= $page - 1 ?>&role=<?= e($roleFilter) ?>&status=<?= e($statusFilter) ?>&search=<?= e($search) ?>"
                                       class="px-3 py-2 border border-gray-300 rounded-lg hover:bg-gray-50 transition-colors">
                                        <i class="fas fa-chevron-left"></i>
                                    </a>
                                <?php endif; ?>

                                <?php for ($i = max(1, $page - 2); $i <= min($totalPages, $page + 2); $i++): ?>
                                    <a href="?page=<?= $i ?>&role=<?= e($roleFilter) ?>&status=<?= e($statusFilter) ?>&search=<?= e($search) ?>"
                                       class="px-3 py-2 border rounded-lg transition-colors <?= $i === $page ? 'bg-primary text-white border-primary' : 'border-gray-300 hover:bg-gray-50' ?>">
                                        <?= $i ?>
                                    </a>
                                <?php endfor; ?>

                                <?php if ($page < $totalPages): ?>
                                    <a href="?page=<?= $page + 1 ?>&role=<?= e($roleFilter) ?>&status=<?= e($statusFilter) ?>&search=<?= e($search) ?>"
                                       class="px-3 py-2 border border-gray-300 rounded-lg hover:bg-gray-50 transition-colors">
                                        <i class="fas fa-chevron-right"></i>
                                    </a>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>
<?php
require_once __DIR__ . '/../../templates/footer_sidebar.php';
?>

    <!-- Create User Modal -->
    <div id="createModal" class="fixed inset-0 bg-black/50 hidden z-50 flex items-center justify-center overflow-y-auto">
        <div class="bg-white rounded-xl shadow-xl max-w-md w-full mx-4 my-8">
            <div class="p-6 border-b border-gray-100 flex items-center justify-between">
                <h3 class="text-lg font-semibold text-gray-900">Tambah Pengguna Baru</h3>
                <button onclick="closeCreateModal()" class="text-gray-400 hover:text-gray-600">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            <form method="POST">
                <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                <input type="hidden" name="action" value="create">

                <div class="p-6 space-y-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Nama / Nama Perusahaan *</label>
                        <input type="text" name="nama" required
                               placeholder="Nama lengkap atau nama perusahaan"
                               class="w-full px-4 py-2.5 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary focus:border-primary">
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Email *</label>
                        <input type="email" name="email" required
                               placeholder="email@contoh.com"
                               class="w-full px-4 py-2.5 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary focus:border-primary">
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Password *</label>
                        <input type="text" name="password" required minlength="6"
                               placeholder="Minimal 6 karakter"
                               class="w-full px-4 py-2.5 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary focus:border-primary">
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Role *</label>
                        <select name="role" required
                                class="w-full px-4 py-2.5 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary focus:border-primary">
                            <option value="alumni">Alumni</option>
                            <option value="perusahaan">Perusahaan</option>
                            <option value="admin">Administrator</option>
                        </select>
                    </div>
                </div>

                <div class="p-6 border-t border-gray-100 flex justify-end gap-3">
                    <button type="button" onclick="closeCreateModal()"
                            class="px-4 py-2 border border-gray-300 text-gray-700 rounded-lg hover:bg-gray-50 transition-colors">
                        Batal
                    </button>
                    <button type="submit"
                            class="px-4 py-2 bg-primary text-white rounded-lg hover:bg-primary/90 transition-colors">
                        Simpan
                    </button>
                </div>
            </form>
        </div>
    </div>

    <script>
        function openCreateModal() {
            document.getElementById('createModal').classList.remove('hidden');
            document.body.style.overflow = 'hidden';
        }

        function closeCreateModal() {
            document.getElementById('createModal').classList.add('hidden');
            document.body.style.overflow = 'auto';
        }

        // Close modal on backdrop click
        document.getElementById('createModal').addEventListener('click', function(e) {
            if (e.target === this) {
                closeCreateModal();
            }
        });

        // Close modal on Escape key
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') {
                closeCreateModal();
            }
        });
    </script>

<?php
require_once __DIR__ . '/../../templates/footer.php';
?>
