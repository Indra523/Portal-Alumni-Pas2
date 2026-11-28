<?php
/**
 * =====================================================
 * KELOLA ALUMNI - ADMINISTRATOR
 * Portal Alumni SMK Pasundan 2 Bandung
 * Modern Tailwind CSS & Complete CRUD Management
 * =====================================================
 */

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../config/session.php';
require_once __DIR__ . '/../../config/csrf.php';
require_once __DIR__ . '/../../lib/functions.php';
require_once __DIR__ . '/../../lib/auth.php';

// Auth check
if (!isLoggedIn() || !isAdmin()) {
    setFlash('warning', 'Akses khusus untuk administrator.');
    redirect('/login');
}

$db = db();
$adminId = getUserId();

// Handle CSV Export
if (isset($_GET['export']) && $_GET['export'] === 'csv') {
    $exportData = $db->select("
        SELECT a.id, a.nisn, a.nik, a.nama_lengkap, a.jenis_kelamin, a.tahun_lulus, a.jurusan, 
               a.no_hp, a.status_utama, a.nama_perusahaan, a.posisi, a.nama_pt, a.nama_usaha, 
               u.email, u.status as user_status, u.created_at as tgl_registrasi
        FROM alumni a
        JOIN users u ON a.user_id = u.id
        ORDER BY a.tahun_lulus DESC, a.nama_lengkap ASC
    ");

    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="data_alumni_smk_pasundan2_' . date('Y-m-d') . '.csv"');
    $output = fopen('php://output', 'w');
    fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF)); // UTF-8 BOM
    fputcsv($output, ['ID', 'NISN', 'NIK', 'Nama Lengkap', 'L/P', 'Tahun Lulus', 'Jurusan', 'No HP', 'Status Karir', 'Perusahaan', 'Posisi', 'Kampus PT', 'Usaha', 'Email', 'Status Akun', 'Tgl Registrasi']);

    foreach ($exportData as $row) {
        fputcsv($output, [
            $row['id'],
            $row['nisn'] ?? '-',
            $row['nik'] ?? '-',
            $row['nama_lengkap'],
            $row['jenis_kelamin'] ?? '-',
            $row['tahun_lulus'],
            $row['jurusan'],
            $row['no_hp'] ?? '-',
            $row['status_utama'] ?? 'Belum Diisi',
            $row['nama_perusahaan'] ?? '-',
            $row['posisi'] ?? '-',
            $row['nama_pt'] ?? '-',
            $row['nama_usaha'] ?? '-',
            $row['email'],
            $row['user_status'],
            $row['tgl_registrasi']
        ]);
    }
    fclose($output);
    exit;
}

// Handle POST actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
        setFlash('error', 'Token keamanan tidak valid.');
        redirect('/admin/alumni');
    }

    $action = $_POST['action'] ?? '';
    $userId = (int)($_POST['user_id'] ?? 0);

    if ($userId > 0) {
        if ($action === 'approve') {
            $db->update("UPDATE users SET status = 'active', updated_at = NOW() WHERE id = ?", [$userId]);
            createNotification(
                $userId,
                "Akun Alumni Disetujui",
                "Selamat! Pendaftaran akun alumni Anda telah disetujui admin. Sekarang Anda dapat mengakses seluruh fitur portal alumni.",
                "success",
                base_url('/alumni/dashboard')
            );
            logActivity($adminId, 'Approve Alumni', "Menyetujui pendaftaran alumni User ID: {$userId}");
            setFlash('success', 'Akun alumni berhasil disetujui (Status: Aktif).');
            redirect('/admin/alumni');
        }

        if ($action === 'reject') {
            $db->update("UPDATE users SET status = 'rejected', updated_at = NOW() WHERE id = ?", [$userId]);
            createNotification(
                $userId,
                "Pendaftaran Akun Ditolak",
                "Mohon maaf, pendaftaran akun alumni Anda ditolak. Silakan hubungi admin sekolah untuk verifikasi lebih lanjut.",
                "danger"
            );
            logActivity($adminId, 'Reject Alumni', "Menolak pendaftaran alumni User ID: {$userId}");
            setFlash('success', 'Akun alumni berhasil ditolak.');
            redirect('/admin/alumni');
        }

        if ($action === 'delete') {
            // Delete user cascades to alumni record
            $db->query("DELETE FROM users WHERE id = ?", [$userId]);
            logActivity($adminId, 'Hapus Alumni', "Menghapus akun alumni User ID: {$userId}");
            setFlash('success', 'Data akun alumni berhasil dihapus secara permanen.');
            redirect('/admin/alumni');
        }
    }
}

// Query Filters
$statusFilter = $_GET['status'] ?? 'all';
$jurusanFilter = $_GET['jurusan'] ?? '';
$tahunFilter = $_GET['tahun'] ?? '';
$search = trim($_GET['q'] ?? '');

$page = max(1, (int)($_GET['page'] ?? 1));
$perPage = 15;
$offset = ($page - 1) * $perPage;

$where = "WHERE 1=1";
$params = [];

if ($statusFilter !== 'all' && in_array($statusFilter, ['active', 'pending', 'rejected'])) {
    $where .= " AND u.status = ?";
    $params[] = $statusFilter;
}

if ($jurusanFilter) {
    $where .= " AND a.jurusan = ?";
    $params[] = $jurusanFilter;
}

if ($tahunFilter) {
    $where .= " AND a.tahun_lulus = ?";
    $params[] = $tahunFilter;
}

if ($search) {
    $where .= " AND (a.nama_lengkap LIKE ? OR a.nisn LIKE ? OR u.email LIKE ? OR a.nama_perusahaan LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

// Count total
$countSql = "SELECT COUNT(*) FROM alumni a JOIN users u ON a.user_id = u.id $where";
$totalAlumni = $db->count($countSql, $params);
$totalPages = ceil($totalAlumni / $perPage);

// Get list
$sql = "
    SELECT a.*, u.email, u.status as user_status, u.created_at as tgl_daftar, u.last_login
    FROM alumni a
    JOIN users u ON a.user_id = u.id
    $where
    ORDER BY u.created_at DESC
    LIMIT ? OFFSET ?
";
$queryParams = array_merge($params, [$perPage, $offset]);
$alumniList = $db->select($sql, $queryParams);

// Tab Counts
$countAll = $db->count("SELECT COUNT(*) FROM alumni a JOIN users u ON a.user_id = u.id");
$countPending = $db->count("SELECT COUNT(*) FROM alumni a JOIN users u ON a.user_id = u.id WHERE u.status = 'pending'");
$countActive = $db->count("SELECT COUNT(*) FROM alumni a JOIN users u ON a.user_id = u.id WHERE u.status = 'active'");
$countRejected = $db->count("SELECT COUNT(*) FROM alumni a JOIN users u ON a.user_id = u.id WHERE u.status = 'rejected'");

$jurusanList = $db->select("SELECT DISTINCT jurusan FROM alumni WHERE jurusan IS NOT NULL AND jurusan != '' ORDER BY jurusan");
$tahunList = $db->select("SELECT DISTINCT tahun_lulus FROM alumni WHERE tahun_lulus IS NOT NULL ORDER BY tahun_lulus DESC");

$csrfToken = generateCsrfToken();
$pageTitle = 'Kelola Data Alumni';
$pageSubtitle = 'Verifikasi pendaftaran akun, pemantauan data lulusan, dan ekspor laporan';
?>
<!DOCTYPE html>
<html lang="id" class="h-full bg-slate-50">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle) ?> - Portal Alumni SMK Pasundan 2 Bandung</title>

    <!-- Tailwind CSS CDN -->
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        primary: {
                            50: '#eff6ff', 100: '#dbeafe', 200: '#bfdbfe', 300: '#93c5fd',
                            400: '#60a5fa', 500: '#3b82f6', 600: '#2563eb', 700: '#1d4ed8',
                            800: '#1e40af', 900: '#1e3a8a', 950: '#172554',
                        }
                    },
                    fontFamily: {
                        sans: ['Plus Jakarta Sans', 'Inter', 'sans-serif'],
                    }
                }
            }
        }
    </script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= base_url('/assets/css/style.css') ?>">
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
</head>
<body class="font-sans antialiased text-slate-800 bg-slate-50/60">

<?php require_once __DIR__ . '/../../templates/sidebar.php'; ?>

<!-- Content Area Inside Sidebar Container -->
<div class="space-y-8">

    <!-- Top Action & Export Header -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <h2 class="text-xl font-bold text-slate-900">Direktori Master Alumni</h2>
            <p class="text-xs text-slate-500 mt-0.5">Total <?= number_format($totalAlumni) ?> data alumni terdata di sistem</p>
        </div>
        <div class="flex items-center gap-2.5">
            <a href="?export=csv" class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-xs shadow-sm transition-all">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                </svg>
                <span>Export Data CSV</span>
            </a>
        </div>
    </div>

    <!-- Status Tabs -->
    <div class="flex p-1.5 bg-slate-200/80 rounded-2xl max-w-xl shadow-inner text-xs font-bold gap-1">
        <a href="?status=all<?= $search ? '&q='.urlencode($search) : '' ?>"
           class="flex-1 py-2 px-3 text-center rounded-xl transition-all <?= $statusFilter === 'all' ? 'bg-white text-primary-700 shadow-xs' : 'text-slate-600 hover:text-slate-900' ?>">
            Semua (<?= $countAll ?>)
        </a>
        <a href="?status=pending<?= $search ? '&q='.urlencode($search) : '' ?>"
           class="flex-1 py-2 px-3 text-center rounded-xl transition-all flex items-center justify-center gap-1.5 <?= $statusFilter === 'pending' ? 'bg-white text-amber-700 shadow-xs' : 'text-slate-600 hover:text-slate-900' ?>">
            <span>Pending</span>
            <?php if ($countPending > 0): ?>
                <span class="px-1.5 py-0.2 bg-amber-100 text-amber-800 rounded-full text-[10px]"><?= $countPending ?></span>
            <?php endif; ?>
        </a>
        <a href="?status=active<?= $search ? '&q='.urlencode($search) : '' ?>"
           class="flex-1 py-2 px-3 text-center rounded-xl transition-all <?= $statusFilter === 'active' ? 'bg-white text-emerald-700 shadow-xs' : 'text-slate-600 hover:text-slate-900' ?>">
            Aktif (<?= $countActive ?>)
        </a>
        <a href="?status=rejected<?= $search ? '&q='.urlencode($search) : '' ?>"
           class="flex-1 py-2 px-3 text-center rounded-xl transition-all <?= $statusFilter === 'rejected' ? 'bg-white text-rose-700 shadow-xs' : 'text-slate-600 hover:text-slate-900' ?>">
            Ditolak (<?= $countRejected ?>)
        </a>
    </div>

    <!-- Filters & Search Form -->
    <div class="bg-white rounded-3xl p-5 border border-slate-200/90 shadow-xs">
        <form method="GET" action="" class="flex flex-col lg:flex-row gap-3">
            <input type="hidden" name="status" value="<?= e($statusFilter) ?>">

            <!-- Search Keyword -->
            <div class="flex-1 relative">
                <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-slate-400">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                    </svg>
                </div>
                <input type="text" name="q" value="<?= e($search) ?>" placeholder="Cari nama, NISN, email, atau perusahaan..."
                       class="w-full pl-10 pr-4 py-2.5 text-xs bg-slate-50 border border-slate-200 rounded-xl focus:ring-1 focus:ring-primary-600 focus:bg-white transition-all">
            </div>

            <!-- Jurusan Dropdown -->
            <div class="w-full lg:w-56">
                <select name="jurusan" class="w-full px-3 py-2.5 text-xs bg-slate-50 border border-slate-200 rounded-xl text-slate-700">
                    <option value="">Semua Jurusan</option>
                    <?php foreach ($jurusanList as $j): ?>
                        <option value="<?= e($j['jurusan']) ?>" <?= $jurusanFilter === $j['jurusan'] ? 'selected' : '' ?>><?= e($j['jurusan']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <!-- Tahun Lulus Dropdown -->
            <div class="w-full lg:w-40">
                <select name="tahun" class="w-full px-3 py-2.5 text-xs bg-slate-50 border border-slate-200 rounded-xl text-slate-700">
                    <option value="">Semua Angkatan</option>
                    <?php foreach ($tahunList as $t): ?>
                        <option value="<?= e($t['tahun_lulus']) ?>" <?= $tahunFilter == $t['tahun_lulus'] ? 'selected' : '' ?>><?= e($t['tahun_lulus']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="flex items-center gap-2">
                <button type="submit" class="px-5 py-2.5 bg-primary-600 hover:bg-primary-700 text-white font-bold text-xs rounded-xl shadow-2xs transition-all">
                    Filter
                </button>
                <?php if ($search || $jurusanFilter || $tahunFilter || $statusFilter !== 'all'): ?>
                    <a href="<?= base_url('/admin/alumni') ?>" class="px-3 py-2.5 text-xs font-semibold text-slate-500 hover:text-rose-600 border border-slate-200 rounded-xl bg-slate-50">
                        Reset
                    </a>
                <?php endif; ?>
            </div>
        </form>
    </div>

    <!-- Alumni Data Table Card -->
    <div class="bg-white rounded-3xl border border-slate-200/90 shadow-xs overflow-hidden">
        <?php if (empty($alumniList)): ?>
            <div class="p-12 text-center text-slate-400">
                <p class="text-sm font-semibold">Tidak ada data alumni yang cocok dengan kriteria pencarian.</p>
            </div>
        <?php else: ?>
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="border-b border-slate-100 bg-slate-50/70 text-[11px] font-bold uppercase tracking-wider text-slate-500">
                            <th class="py-3.5 px-6">Alumni</th>
                            <th class="py-3.5 px-6">Jurusan & Angkatan</th>
                            <th class="py-3.5 px-6">Status Karir</th>
                            <th class="py-3.5 px-6">Status Akun</th>
                            <th class="py-3.5 px-6 text-right">Aksi Tindakan</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 text-xs">
                        <?php foreach ($alumniList as $alumni): ?>
                            <?php
                            $badgeJurusan = match(true) {
                                str_contains($alumni['jurusan'] ?? '', 'TKJ') => 'badge-tkj',
                                str_contains($alumni['jurusan'] ?? '', 'Multimedia') || str_contains($alumni['jurusan'] ?? '', 'MM') => 'badge-mm',
                                str_contains($alumni['jurusan'] ?? '', 'Akuntansi') || str_contains($alumni['jurusan'] ?? '', 'AKL') => 'badge-akl',
                                str_contains($alumni['jurusan'] ?? '', 'Perkantoran') || str_contains($alumni['jurusan'] ?? '', 'OTKP') => 'badge-otkp',
                                str_contains($alumni['jurusan'] ?? '', 'Pemasaran') || str_contains($alumni['jurusan'] ?? '', 'BDP') => 'badge-bdp',
                                default => 'badge-pariwisata',
                            };

                            $userStatusBadge = match($alumni['user_status']) {
                                'active' => '<span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-100 text-emerald-800">Aktif</span>',
                                'pending' => '<span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold bg-amber-100 text-amber-800">Menunggu</span>',
                                'rejected' => '<span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold bg-rose-100 text-rose-800">Ditolak</span>',
                                default => '<span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold bg-slate-100 text-slate-700">Nonaktif</span>',
                            };
                            ?>
                            <tr class="hover:bg-slate-50/60 transition-colors">
                                <td class="py-4 px-6">
                                    <div class="flex items-center gap-3">
                                        <div class="w-10 h-10 rounded-2xl bg-primary-50 text-primary-700 flex items-center justify-center font-bold text-xs uppercase flex-shrink-0 overflow-hidden shadow-2xs">
                                            <?php if (!empty($alumni['foto_profil'])): ?>
                                                <img src="<?= base_url('/' . e($alumni['foto_profil'])) ?>" class="w-full h-full object-cover">
                                            <?php else: ?>
                                                <?= e(getInitials($alumni['nama_lengkap'])) ?>
                                            <?php endif; ?>
                                        </div>
                                        <div>
                                            <div class="font-bold text-slate-900 text-sm"><?= e($alumni['nama_lengkap']) ?></div>
                                            <div class="text-[11px] text-slate-400">NISN: <?= e($alumni['nisn'] ?? '-') ?> &bull; <?= e($alumni['email']) ?></div>
                                        </div>
                                    </div>
                                </td>

                                <td class="py-4 px-6">
                                    <span class="<?= $badgeJurusan ?> text-[10px] font-bold px-2.5 py-0.5 rounded-full inline-block max-w-[200px] truncate">
                                        <?= e($alumni['jurusan'] ?? '-') ?>
                                    </span>
                                    <div class="text-[11px] text-slate-400 mt-1">Lulus: <?= e($alumni['tahun_lulus'] ?? '-') ?></div>
                                </td>

                                <td class="py-4 px-6">
                                    <?php if (!empty($alumni['status_utama'])): ?>
                                        <div class="font-bold text-slate-800 capitalize"><?= str_replace('_', ' ', e($alumni['status_utama'])) ?></div>
                                        <div class="text-[11px] text-slate-500 truncate max-w-[180px]">
                                            <?= e($alumni['nama_perusahaan'] ?? $alumni['nama_pt'] ?? $alumni['nama_usaha'] ?? '-') ?>
                                        </div>
                                    <?php else: ?>
                                        <span class="text-slate-400 italic">Belum mengisi</span>
                                    <?php endif; ?>
                                </td>

                                <td class="py-4 px-6">
                                    <?= $userStatusBadge ?>
                                    <div class="text-[10px] text-slate-400 mt-0.5">Daftar: <?= format_date($alumni['tgl_daftar'], 'd M Y') ?></div>
                                </td>

                                <td class="py-4 px-6 text-right">
                                    <div class="inline-flex items-center gap-1.5">
                                        <?php if ($alumni['user_status'] === 'pending'): ?>
                                            <!-- One-click Approve -->
                                            <form method="POST" action="" onsubmit="return confirm('Setujui akun alumni ini?')">
                                                <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                                                <input type="hidden" name="action" value="approve">
                                                <input type="hidden" name="user_id" value="<?= (int)$alumni['user_id'] ?>">
                                                <button type="submit" class="px-2.5 py-1.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-xs transition-colors shadow-2xs flex items-center gap-1" title="Setujui Akun">
                                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                                                    </svg>
                                                    <span>Setujui</span>
                                                </button>
                                            </form>

                                            <!-- One-click Reject -->
                                            <form method="POST" action="" onsubmit="return confirm('Tolak akun alumni ini?')">
                                                <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                                                <input type="hidden" name="action" value="reject">
                                                <input type="hidden" name="user_id" value="<?= (int)$alumni['user_id'] ?>">
                                                <button type="submit" class="px-2.5 py-1.5 rounded-xl bg-rose-50 hover:bg-rose-100 text-rose-700 font-bold text-xs transition-colors" title="Tolak Akun">
                                                    Tolak
                                                </button>
                                            </form>
                                        <?php else: ?>
                                            <!-- Delete Action -->
                                            <form method="POST" action="" onsubmit="return confirm('Yakin ingin menghapus alumni ini beserta akunnya secara permanen?')">
                                                <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                                                <input type="hidden" name="action" value="delete">
                                                <input type="hidden" name="user_id" value="<?= (int)$alumni['user_id'] ?>">
                                                <button type="submit" class="p-1.5 rounded-xl text-slate-400 hover:text-rose-600 hover:bg-rose-50 transition-colors" title="Hapus Permanen">
                                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                                                    </svg>
                                                </button>
                                            </form>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <!-- Pagination -->
            <?php if ($totalPages > 1): ?>
                <div class="p-4 border-t border-slate-100 flex items-center justify-between text-xs text-slate-500">
                    <div>
                        Menampilkan halaman <span class="font-bold text-slate-800"><?= $page ?></span> dari <span class="font-bold text-slate-800"><?= $totalPages ?></span>
                    </div>
                    <div class="flex items-center gap-1.5">
                        <?php
                        $qParams = $_GET;
                        unset($qParams['page']);
                        ?>
                        <?php if ($page > 1): ?>
                            <a href="?<?= http_build_query(array_merge($qParams, ['page' => $page - 1])) ?>" class="px-3 py-1.5 rounded-lg border border-slate-200 hover:bg-slate-50 font-semibold">&larr; Prev</a>
                        <?php endif; ?>
                        <?php if ($page < $totalPages): ?>
                            <a href="?<?= http_build_query(array_merge($qParams, ['page' => $page + 1])) ?>" class="px-3 py-1.5 rounded-lg border border-slate-200 hover:bg-slate-50 font-semibold">Next &rarr;</a>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endif; ?>
        <?php endif; ?>
    </div>

</div>

<?php require_once __DIR__ . '/../../templates/footer_sidebar.php'; ?>

</body>
</html>
