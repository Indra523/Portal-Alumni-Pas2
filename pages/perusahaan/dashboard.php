<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/session.php';
require_once __DIR__ . '/../../lib/functions.php';
require_once __DIR__ . '/../../lib/auth.php';

// Require company role
requireRole('perusahaan');

$db = db();
$userId = getUserId();

// Get company data
$company = $db->selectOne("SELECT * FROM perusahaan WHERE user_id = ?", [$userId]);
if (!$company) {
    setFlash('error', 'Silakan lengkapi profil perusahaan Anda terlebih dahulu.');
    redirect(base_url('pages/perusahaan/profil.php'));
}

$companyId = $company['id'];

// Get stats
$totalLowongan = $db->count("SELECT COUNT(*) FROM lowongan WHERE perusahaan_id = ?", [$companyId]);
$lowonganAktif = $db->count("SELECT COUNT(*) FROM lowongan WHERE perusahaan_id = ? AND status = 'active'", [$companyId]);
$totalPelamar = $db->count("SELECT COUNT(*) FROM lamaran l JOIN lowongan lk ON l.lowongan_id = lk.id WHERE lk.perusahaan_id = ?", [$companyId]);
$totalViews = $db->selectOne("SELECT COALESCE(SUM(views), 0) as total FROM lowongan WHERE perusahaan_id = ?", [$companyId])['total'];
$notifications = $db->select(
    "SELECT judul, pesan, created_at FROM notifikasi WHERE user_id = ? ORDER BY created_at DESC, id DESC LIMIT 5",
    [$userId]
);

// Recent applications (last 10)
$recentApplications = $db->select("
    SELECT l.*, a.nama_lengkap, lk.judul as job_title, lk.id as lowongan_id
    FROM lamaran l
    JOIN alumni a ON l.alumni_id = a.id
    JOIN lowongan lk ON l.lowongan_id = lk.id
    WHERE lk.perusahaan_id = ?
    ORDER BY l.created_at DESC
    LIMIT 10
", [$companyId]);

$pageTitle = 'Dashboard Perusahaan';
$pageSubtitle = 'Selamat datang, ' . $company['nama_perusahaan'];
$isDashboard = true;

require_once __DIR__ . '/../../templates/header.php';
require_once __DIR__ . '/../../templates/sidebar.php';
?>

<!-- Welcome Card -->
<div class="bg-gradient-to-r from-blue-600 to-indigo-700 rounded-xl shadow-lg p-6 mb-6 text-white">
    <div class="flex items-center justify-between">
        <div>
            <h2 class="text-2xl font-bold mb-1">Selamat Datang, <?= e($company['nama_perusahaan']) ?>!</h2>
            <p class="text-blue-100"><?= e($company['bidang_usaha']) ?></p>
        </div>
        <div class="hidden md:block">
            <svg class="w-16 h-16 text-blue-200 opacity-50" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"></path>
            </svg>
        </div>
    </div>
</div>

<!-- Stats Row -->
<div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
    <!-- Total Lowongan Diposting -->
    <div class="bg-white rounded-xl shadow-sm p-5 border border-gray-100 hover:shadow-md transition-shadow">
        <div class="flex items-center justify-between">
            <div>
                <p class="text-sm text-gray-500 font-medium">Total Lowongan</p>
                <p class="text-3xl font-bold text-gray-800 mt-1"><?= $totalLowongan ?></p>
            </div>
            <div class="w-12 h-12 bg-blue-100 rounded-lg flex items-center justify-center">
                <svg class="w-6 h-6 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 13.255A23.931 23.931 0 0112 15c-3.183 0-6.22-.62-9-1.745M16 6V4a2 2 0 00-2-2h-4a2 2 0 00-2 2v2m4 6h.01M5 20h14a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"></path>
                </svg>
            </div>
        </div>
        <p class="text-xs text-gray-400 mt-3">Semua lowongan yang diposting</p>
    </div>

    <!-- Lowongan Aktif -->
    <div class="bg-white rounded-xl shadow-sm p-5 border border-gray-100 hover:shadow-md transition-shadow">
        <div class="flex items-center justify-between">
            <div>
                <p class="text-sm text-gray-500 font-medium">Lowongan Aktif</p>
                <p class="text-3xl font-bold text-green-600 mt-1"><?= $lowonganAktif ?></p>
            </div>
            <div class="w-12 h-12 bg-green-100 rounded-lg flex items-center justify-center">
                <svg class="w-6 h-6 text-green-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                </svg>
            </div>
        </div>
        <p class="text-xs text-gray-400 mt-3">Lowongan yang masih terbuka</p>
    </div>

    <!-- Total Pelamar -->
    <div class="bg-white rounded-xl shadow-sm p-5 border border-gray-100 hover:shadow-md transition-shadow">
        <div class="flex items-center justify-between">
            <div>
                <p class="text-sm text-gray-500 font-medium">Total Pelamar</p>
                <p class="text-3xl font-bold text-purple-600 mt-1"><?= $totalPelamar ?></p>
            </div>
            <div class="w-12 h-12 bg-purple-100 rounded-lg flex items-center justify-center">
                <svg class="w-6 h-6 text-purple-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"></path>
                </svg>
            </div>
        </div>
        <p class="text-xs text-gray-400 mt-3">Jumlah total pelamar</p>
    </div>

    <!-- Dilihat -->
    <div class="bg-white rounded-xl shadow-sm p-5 border border-gray-100 hover:shadow-md transition-shadow">
        <div class="flex items-center justify-between">
            <div>
                <p class="text-sm text-gray-500 font-medium">Total Dilihat</p>
                <p class="text-3xl font-bold text-orange-600 mt-1"><?= number_format($totalViews) ?></p>
            </div>
            <div class="w-12 h-12 bg-orange-100 rounded-lg flex items-center justify-center">
                <svg class="w-6 h-6 text-orange-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path>
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"></path>
                </svg>
            </div>
        </div>
        <p class="text-xs text-gray-400 mt-3">Total views semua lowongan</p>
    </div>
</div>

<!-- Quick Actions & Recent Applications -->
<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
    <!-- Quick Actions -->
    <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-5">
        <h3 class="font-semibold text-gray-800 mb-4 flex items-center gap-2">
            <svg class="w-5 h-5 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"></path>
            </svg>
            Aksi Cepat
        </h3>
        <div class="space-y-3">
            <a href="<?= base_url('pages/perusahaan/lowongan_tambah.php') ?>" class="flex items-center gap-3 p-3 rounded-lg bg-blue-50 hover:bg-blue-100 transition-colors group">
                <div class="w-10 h-10 bg-blue-600 rounded-lg flex items-center justify-center">
                    <svg class="w-5 h-5 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6"></path>
                    </svg>
                </div>
                <div>
                    <p class="font-medium text-gray-800 group-hover:text-blue-700">Posting Lowongan Baru</p>
                    <p class="text-xs text-gray-500">Tambahkan posisi baru</p>
                </div>
            </a>
            <a href="<?= base_url('pages/perusahaan/lamaran.php') ?>" class="flex items-center gap-3 p-3 rounded-lg bg-purple-50 hover:bg-purple-100 transition-colors group">
                <div class="w-10 h-10 bg-purple-600 rounded-lg flex items-center justify-center">
                    <svg class="w-5 h-5 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"></path>
                    </svg>
                </div>
                <div>
                    <p class="font-medium text-gray-800 group-hover:text-purple-700">Kelola Lamaran</p>
                    <p class="text-xs text-gray-500">Lihat & proses pelamar</p>
                </div>
            </a>
            <a href="<?= base_url('pages/perusahaan/profil.php') ?>" class="flex items-center gap-3 p-3 rounded-lg bg-green-50 hover:bg-green-100 transition-colors group">
                <div class="w-10 h-10 bg-green-600 rounded-lg flex items-center justify-center">
                    <svg class="w-5 h-5 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"></path>
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path>
                    </svg>
                </div>
                <div>
                    <p class="font-medium text-gray-800 group-hover:text-green-700">Edit Profil</p>
                    <p class="text-xs text-gray-500">Perbarui informasi perusahaan</p>
                </div>
            </a>
        </div>
    </div>

    <!-- Recent Applications -->
    <div class="lg:col-span-2 bg-white rounded-xl shadow-sm border border-gray-100 p-5">
        <div class="flex items-center justify-between mb-4">
            <h3 class="font-semibold text-gray-800 flex items-center gap-2">
                <svg class="w-5 h-5 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                </svg>
                Lamaran Terbaru
            </h3>
            <a href="<?= base_url('pages/perusahaan/lamaran.php') ?>" class="text-sm text-blue-600 hover:text-blue-700 font-medium">Lihat Semua</a>
        </div>

        <?php if (empty($recentApplications)): ?>
            <div class="text-center py-8">
                <svg class="w-16 h-16 mx-auto text-gray-300 mb-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
                </svg>
                <p class="text-gray-500">Belum ada lamaran masuk</p>
                <a href="<?= base_url('pages/perusahaan/lowongan_tambah.php') ?>" class="inline-block mt-3 text-sm text-blue-600 hover:text-blue-700">Posting lowongan pertama Anda</a>
            </div>
        <?php else: ?>
            <div class="overflow-x-auto">
                <table class="w-full">
                    <thead>
                        <tr class="text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                            <th class="pb-3 pr-4">Nama Alumni</th>
                            <th class="pb-3 pr-4">Posisi</th>
                            <th class="pb-3 pr-4">Tanggal Lamar</th>
                            <th class="pb-3">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        <?php foreach ($recentApplications as $app): ?>
                            <tr class="hover:bg-gray-50">
                                <td class="py-3 pr-4">
                                    <a href="<?= base_url('pages/perusahaan/lamaran.php?id=' . $app['lowongan_id']) ?>" class="font-medium text-gray-800 hover:text-blue-600">
                                        <?= e($app['nama_lengkap']) ?>
                                    </a>
                                </td>
                                <td class="py-3 pr-4 text-sm text-gray-600"><?= e($app['job_title']) ?></td>
                                <td class="py-3 pr-4 text-sm text-gray-500"><?= format_date($app['created_at']) ?></td>
                                <td class="py-3">
                                    <?= statusBadge($app['status']) ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>

<div class="mt-6">
    <?php require __DIR__ . '/../../templates/notification_feed.php'; ?>
</div>

<?php require_once __DIR__ . '/../../templates/footer_sidebar.php'; ?>
<?php require_once __DIR__ . '/../../templates/footer.php'; ?>
