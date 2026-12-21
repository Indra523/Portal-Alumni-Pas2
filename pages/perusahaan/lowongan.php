<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/session.php';
require_once __DIR__ . '/../../lib/functions.php';
require_once __DIR__ . '/../../lib/auth.php';
require_once __DIR__ . '/../../lib/jobs.php';

requireRole('perusahaan');

$db = db();
$userId = getUserId();

// Get company data
$company = $db->selectOne("SELECT * FROM perusahaan WHERE user_id = ?", [$userId]);
if (!$company) {
    setFlash('error', 'Silakan lengkapi profil perusahaan Anda terlebih dahulu.');
    redirect(base_url('/perusahaan/profil'));
}

$companyId = $company['id'];

// Handle POST actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrfVerify();

    // Toggle status (active/inactive)
    if (isset($_POST['toggle_status'])) {
        $jobId = (int)($_POST['job_id'] ?? 0);
        $newStatus = $_POST['new_status'] ?? 'inactive';

        if (in_array($newStatus, ['active', 'inactive'])) {
            $db->update("UPDATE lowongan SET status = ?, updated_at = NOW() WHERE id = ? AND perusahaan_id = ?",
                [$newStatus, $jobId, $companyId]);
            setFlash('success', 'Status lowongan berhasil diperbarui.');
        }
        redirect(base_url('/perusahaan/lowongan'));
    }

    // Delete job
    if (isset($_POST['delete_job'])) {
        $jobId = (int)($_POST['job_id'] ?? 0);
        $jobRow = $db->selectOne("SELECT gambar FROM lowongan WHERE id = ? AND perusahaan_id = ?", [$jobId, $companyId]);

        // Delete associated lamaran first to avoid constraint violation
        $db->delete("DELETE FROM lamaran WHERE lowongan_id = ?", [$jobId]);
        
        // Delete the job post
        $removed = $db->delete("DELETE FROM lowongan WHERE id = ? AND perusahaan_id = ?", [$jobId, $companyId]);
        if ($removed && $jobRow) {
            jobDeletePoster($jobRow['gambar'] ?? null);
        }

        setFlash('success', 'Lowongan berhasil dihapus.');
        redirect(base_url('/perusahaan/lowongan'));
    }
}

// Get all jobs for this company
$jobs = $db->select("
    SELECT l.*,
           (SELECT COUNT(*) FROM lamaran WHERE lowongan_id = l.id) as pelamar_count
    FROM lowongan l
    WHERE l.perusahaan_id = ?
    ORDER BY l.created_at DESC
", [$companyId]);

$csrfToken = generateCSRFToken();

$pageTitle = 'Kelola Lowongan';
$pageSubtitle = 'Tinjau, perbarui status, atau buat postingan lowongan kerja baru.';
$isDashboard = true;

require_once __DIR__ . '/../../templates/header.php';
require_once __DIR__ . '/../../templates/sidebar.php';
?>

<!-- Header actions -->
<div class="flex items-center justify-between mb-6">
    <h2 class="text-2xl font-bold text-gray-800">Kelola Lowongan</h2>
    <a href="<?= base_url('/perusahaan/lowongan/tambah') ?>" class="px-4 py-2.5 bg-blue-600 hover:bg-blue-700 text-white rounded-lg text-sm font-semibold transition flex items-center gap-2">
        <svg class="w-4.5 h-4.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
        </svg>
        Tambah Lowongan
    </a>
</div>

<!-- Jobs List Card -->
<div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
    <?php if (empty($jobs)): ?>
        <div class="text-center py-16 px-4">
            <svg class="mx-auto h-16 w-16 text-gray-300 mb-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M21 13.255A23.931 23.931 0 0112 15c-3.183 0-6.22-.62-9-1.745M16 6V4a2 2 0 00-2-2h-4a2 2 0 00-2 2v2m4 6h.01M5 20h14a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/>
            </svg>
            <h3 class="text-lg font-bold text-gray-700 mb-1">Belum ada lowongan</h3>
            <p class="text-gray-500 mb-6">Mulai buat postingan lowongan kerja pertama Anda untuk menarik minat alumni terbaik.</p>
            <a href="<?= base_url('/perusahaan/lowongan/tambah') ?>" class="px-5 py-2.5 bg-blue-600 hover:bg-blue-700 text-white rounded-lg text-sm font-semibold transition">
                Posting Lowongan Baru
            </a>
        </div>
    <?php else: ?>
        <div class="overflow-x-auto">
            <table class="w-full">
                <thead class="bg-gray-50 border-b border-gray-100">
                    <tr>
                        <th class="px-6 py-4 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider">Lowongan</th>
                        <th class="px-6 py-4 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider">Lokasi</th>
                        <th class="px-6 py-4 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider">Tipe</th>
                        <th class="px-6 py-4 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider">Deadline</th>
                        <th class="px-6 py-4 text-center text-xs font-semibold text-gray-500 uppercase tracking-wider">Views</th>
                        <th class="px-6 py-4 text-center text-xs font-semibold text-gray-500 uppercase tracking-wider">Pelamar</th>
                        <th class="px-6 py-4 text-center text-xs font-semibold text-gray-500 uppercase tracking-wider">Status</th>
                        <th class="px-6 py-4 text-right text-xs font-semibold text-gray-500 uppercase tracking-wider">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    <?php foreach ($jobs as $job): ?>
                        <?php
                        $isExpired = strtotime($job['deadline']) < time();
                        $tipeLabels = [
                            'fulltime' => 'Full-time',
                            'parttime' => 'Part-time',
                            'magang' => 'Magang',
                            'kontrak' => 'Kontrak'
                        ];
                        ?>
                        <tr class="hover:bg-gray-50 transition-colors">
                            <td class="px-6 py-4">
                                <div class="font-bold text-gray-900"><?= e($job['judul']) ?></div>
                                <div class="text-xs text-gray-500 mt-0.5"><?= e($job['posisi'] ?? '-') ?></div>
                            </td>
                            <td class="px-6 py-4 text-sm text-gray-600">
                                <?= e($job['lokasi'] ?? '-') ?>
                            </td>
                            <td class="px-6 py-4">
                                <span class="inline-flex px-2 py-0.5 rounded-full text-xs font-medium bg-blue-50 text-blue-700">
                                    <?= $tipeLabels[$job['tipe_kerja']] ?? ucfirst($job['tipe_kerja'] ?? '') ?>
                                </span>
                            </td>
                            <td class="px-6 py-4">
                                <span class="text-sm text-gray-700 <?= $isExpired ? 'text-red-600 font-semibold' : '' ?>">
                                    <?= format_date($job['deadline']) ?>
                                </span>
                                <?php if ($isExpired): ?>
                                    <span class="block text-[10px] text-red-500 font-bold uppercase mt-0.5">Expired</span>
                                <?php endif; ?>
                            </td>
                            <td class="px-6 py-4 text-center text-sm text-gray-700">
                                <?= number_format($job['views'] ?? 0) ?>
                            </td>
                            <td class="px-6 py-4 text-center">
                                <a href="<?= base_url('/perusahaan/lamaran?lowongan=' . $job['id']) ?>" class="inline-flex px-2.5 py-1 bg-indigo-50 text-indigo-700 hover:bg-indigo-100 text-xs font-bold rounded-full transition">
                                    <?= $job['pelamar_count'] ?> Pelamar
                                </a>
                            </td>
                            <td class="px-6 py-4 text-center">
                                <span class="inline-flex px-2.5 py-1 text-xs font-semibold rounded-full <?= $job['status'] === 'active' ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800' ?>">
                                    <?= $job['status'] === 'active' ? 'Aktif' : 'Ditutup' ?>
                                </span>
                            </td>
                            <td class="px-6 py-4 text-right">
                                <div class="flex items-center justify-end gap-2">
                                    <!-- Edit button -->
                                    <a href="<?= base_url('/perusahaan/lowongan/edit?id=' . $job['id']) ?>" class="p-2 text-gray-400 hover:text-blue-600 hover:bg-blue-50 rounded-lg transition" title="Edit">
                                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                                        </svg>
                                    </a>

                                    <!-- Status Toggle button -->
                                    <form method="POST" class="inline">
                                        <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                                        <input type="hidden" name="job_id" value="<?= $job['id'] ?>">
                                        <?php if ($job['status'] === 'active'): ?>
                                            <input type="hidden" name="new_status" value="inactive">
                                            <button type="submit" name="toggle_status" class="p-2 text-gray-400 hover:text-orange-600 hover:bg-orange-50 rounded-lg transition" title="Tutup Lowongan" onclick="return confirm('Yakin ingin menutup lowongan ini?')">
                                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18.364 18.364A9 9 0 005.636 5.636m12.728 12.728A9 9 0 015.636 5.636m12.728 12.728L5.636 5.636"/>
                                                </svg>
                                            </button>
                                        <?php else: ?>
                                            <input type="hidden" name="new_status" value="active">
                                            <button type="submit" name="toggle_status" class="p-2 text-gray-400 hover:text-green-600 hover:bg-green-50 rounded-lg transition" title="Buka Lowongan">
                                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14.752 11.168l-3.197-2.132A1 1 0 0010 9.87v4.263a1 1 0 001.555.832l3.197-2.132a1 1 0 000-1.664z"/>
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                                </svg>
                                            </button>
                                        <?php endif; ?>
                                    </form>

                                    <!-- Delete button -->
                                    <form method="POST" class="inline" onsubmit="return confirm('Yakin ingin menghapus lowongan ini? Semua lamaran juga akan ikut terhapus.')">
                                        <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                                        <input type="hidden" name="job_id" value="<?= $job['id'] ?>">
                                        <button type="submit" name="delete_job" class="p-2 text-gray-400 hover:text-red-600 hover:bg-red-50 rounded-lg transition" title="Hapus">
                                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                                            </svg>
                                        </button>
                                    </form>
                                </div>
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
