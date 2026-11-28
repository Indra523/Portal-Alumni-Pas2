<?php
/**
 * =====================================================
 * KELOLA PENGAJUAN LEGALISIR DOKUMEN - ADMINISTRATOR
 * Portal Alumni SMK Pasundan 2 Bandung
 * Modern Tailwind CSS & Complete Document Processing CRUD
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

// Handle POST actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
        setFlash('error', 'Token keamanan tidak valid.');
        redirect('/admin/dokumen');
    }

    $action = $_POST['action'] ?? '';
    $id = (int)($_POST['id'] ?? 0);

    if ($id > 0) {
        $doc = $db->selectOne("
            SELECT d.*, a.user_id, a.nama_lengkap 
            FROM pengajuan_dokumen d 
            JOIN alumni a ON d.alumni_id = a.id 
            WHERE d.id = ?
        ", [$id]);

        if ($doc) {
            if ($action === 'approve') {
                $jadwal = !empty($_POST['jadwal_pengambilan']) ? $_POST['jadwal_pengambilan'] : null;
                $catatan = trim($_POST['catatan_admin'] ?? '');

                $db->update("
                    UPDATE pengajuan_dokumen 
                    SET status = 'disetujui', jadwal_pengambilan = ?, catatan_admin = ?, updated_at = NOW() 
                    WHERE id = ?
                ", [$jadwal, $catatan ?: null, $id]);

                // Notify Alumni
                createNotification(
                    $doc['user_id'],
                    "Pengajuan Legalisir Disetujui",
                    "Permohonan legalisir dokumen Anda telah disetujui. " . ($jadwal ? "Jadwal pengambilan: " . format_date($jadwal) : "Silakan ambil ke bagian TU sekolah."),
                    "success",
                    base_url('/alumni/dokumen')
                );

                logActivity($adminId, 'Approve Dokumen', "Menyetujui dokumen ID {$id} untuk {$doc['nama_lengkap']}");
                setFlash('success', 'Pengajuan dokumen berhasil disetujui.');
                redirect('/admin/dokumen');
            }

            if ($action === 'reject') {
                $catatan = trim($_POST['catatan_admin'] ?? 'Dokumen tidak memenuhi persyaratan verifikasi.');

                $db->update("
                    UPDATE pengajuan_dokumen 
                    SET status = 'ditolak', catatan_admin = ?, updated_at = NOW() 
                    WHERE id = ?
                ", [$catatan, $id]);

                createNotification(
                    $doc['user_id'],
                    "Pengajuan Legalisir Ditolak",
                    "Mohon maaf, permohonan legalisir dokumen Anda ditolak dengan alasan: " . $catatan,
                    "danger",
                    base_url('/alumni/dokumen')
                );

                logActivity($adminId, 'Reject Dokumen', "Menolak dokumen ID {$id} untuk {$doc['nama_lengkap']}");
                setFlash('success', 'Pengajuan dokumen telah ditolak.');
                redirect('/admin/dokumen');
            }

            if ($action === 'complete') {
                $db->update("
                    UPDATE pengajuan_dokumen 
                    SET status = 'selesai', updated_at = NOW() 
                    WHERE id = ?
                ", [$id]);

                createNotification(
                    $doc['user_id'],
                    "Legalisir Dokumen Selesai",
                    "Dokumen Anda telah diserahkan dan proses legalisir selesai. Terima kasih!",
                    "success",
                    base_url('/alumni/dokumen')
                );

                logActivity($adminId, 'Complete Dokumen', "Menandai selesai pengambilan dokumen ID {$id}");
                setFlash('success', 'Status dokumen berhasil diubah menjadi Selesai.');
                redirect('/admin/dokumen');
            }
        }
    }
}

// Filters
$statusFilter = $_GET['status'] ?? 'all';
$jenisFilter = $_GET['jenis'] ?? '';

$where = "WHERE 1=1";
$params = [];

if ($statusFilter !== 'all' && in_array($statusFilter, ['menunggu', 'disetujui', 'ditolak', 'selesai'])) {
    $where .= " AND d.status = ?";
    $params[] = $statusFilter;
}

if ($jenisFilter) {
    $where .= " AND d.jenis_dokumen = ?";
    $params[] = $jenisFilter;
}

// Counts
$countAll = $db->count("SELECT COUNT(*) FROM pengajuan_dokumen");
$countMenunggu = $db->count("SELECT COUNT(*) FROM pengajuan_dokumen WHERE status = 'menunggu'");
$countDisetujui = $db->count("SELECT COUNT(*) FROM pengajuan_dokumen WHERE status = 'disetujui'");
$countSelesai = $db->count("SELECT COUNT(*) FROM pengajuan_dokumen WHERE status = 'selesai'");

// Query data
$documents = $db->select("
    SELECT d.*, a.nama_lengkap, a.nisn, a.jurusan, a.tahun_lulus, u.email
    FROM pengajuan_dokumen d
    JOIN alumni a ON d.alumni_id = a.id
    JOIN users u ON a.user_id = u.id
    $where
    ORDER BY d.created_at DESC
", $params);

$csrfToken = generateCsrfToken();
$pageTitle = 'Pengajuan Legalisir Dokumen';
$pageSubtitle = 'Verifikasi dan proses permohonan legalisir ijazah serta transkrip nilai alumni';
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
<div class="space-y-8" x-data="{ modalOpen: false, modalAction: 'approve', activeDocId: 0, activeDocName: '' }">

    <!-- Top Status Filter Tabs -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div class="flex p-1.5 bg-slate-200/80 rounded-2xl max-w-lg shadow-inner text-xs font-bold gap-1">
            <a href="?status=all"
               class="flex-1 py-2 px-3 text-center rounded-xl transition-all <?= $statusFilter === 'all' ? 'bg-white text-primary-700 shadow-xs' : 'text-slate-600 hover:text-slate-900' ?>">
                Semua (<?= $countAll ?>)
            </a>
            <a href="?status=menunggu"
               class="flex-1 py-2 px-3 text-center rounded-xl transition-all flex items-center justify-center gap-1.5 <?= $statusFilter === 'menunggu' ? 'bg-white text-amber-700 shadow-xs' : 'text-slate-600 hover:text-slate-900' ?>">
                <span>Menunggu</span>
                <?php if ($countMenunggu > 0): ?>
                    <span class="px-1.5 py-0.2 bg-amber-100 text-amber-800 rounded-full text-[10px]"><?= $countMenunggu ?></span>
                <?php endif; ?>
            </a>
            <a href="?status=disetujui"
               class="flex-1 py-2 px-3 text-center rounded-xl transition-all <?= $statusFilter === 'disetujui' ? 'bg-white text-blue-700 shadow-xs' : 'text-slate-600 hover:text-slate-900' ?>">
                Disetujui (<?= $countDisetujui ?>)
            </a>
            <a href="?status=selesai"
               class="flex-1 py-2 px-3 text-center rounded-xl transition-all <?= $statusFilter === 'selesai' ? 'bg-white text-emerald-700 shadow-xs' : 'text-slate-600 hover:text-slate-900' ?>">
                Selesai (<?= $countSelesai ?>)
            </a>
        </div>
    </div>

    <!-- Documents List Table Card -->
    <div class="bg-white rounded-3xl border border-slate-200/90 shadow-xs overflow-hidden">
        <?php if (empty($documents)): ?>
            <div class="p-12 text-center text-slate-400">
                <svg class="w-12 h-12 mx-auto mb-2 text-slate-300" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                </svg>
                <p class="text-sm font-semibold">Tidak ada pengajuan dokumen pada status ini.</p>
            </div>
        <?php else: ?>
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="border-b border-slate-100 bg-slate-50/70 text-[11px] font-bold uppercase tracking-wider text-slate-500">
                            <th class="py-3.5 px-6">Pemohon Alumni</th>
                            <th class="py-3.5 px-6">Jenis Dokumen</th>
                            <th class="py-3.5 px-6">Jumlah & Keperluan</th>
                            <th class="py-3.5 px-6">Status & Jadwal</th>
                            <th class="py-3.5 px-6 text-right">Aksi Tindakan</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 text-xs">
                        <?php foreach ($documents as $doc): ?>
                            <?php
                            $statusPill = match($doc['status']) {
                                'menunggu' => '<span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold bg-amber-100 text-amber-800">Menunggu</span>',
                                'disetujui' => '<span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold bg-blue-100 text-blue-800">Disetujui</span>',
                                'ditolak' => '<span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold bg-rose-100 text-rose-800">Ditolak</span>',
                                'selesai' => '<span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-100 text-emerald-800">Selesai</span>',
                                default => '<span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold bg-slate-100 text-slate-700">' . e($doc['status']) . '</span>',
                            };
                            ?>
                            <tr class="hover:bg-slate-50/60 transition-colors">
                                <td class="py-4 px-6">
                                    <div class="font-bold text-slate-900 text-sm"><?= e($doc['nama_lengkap']) ?></div>
                                    <div class="text-[11px] text-slate-400">NISN: <?= e($doc['nisn'] ?? '-') ?> &bull; <?= e($doc['jurusan']) ?> (<?= e($doc['tahun_lulus']) ?>)</div>
                                </td>

                                <td class="py-4 px-6">
                                    <span class="font-bold text-slate-800 uppercase tracking-wide">
                                        <?= str_replace('_', ' ', e($doc['jenis_dokumen'])) ?>
                                    </span>
                                    <?php if (!empty($doc['file_pendukung'])): ?>
                                        <div class="mt-1">
                                            <a href="<?= base_url('/lampiran?jenis=dokumen&id=' . $doc['id']) ?>" target="_blank" class="text-[11px] font-semibold text-primary-600 hover:underline flex items-center gap-1">
                                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.172 7l-6.586 6.586a2 2 0 102.828 2.828l6.414-6.586a4 4 0 00-5.656-5.656l-6.415 6.585a6 6 0 108.486 8.486L20.5 13"/>
                                                </svg>
                                                Lihat Berkas Scan
                                            </a>
                                        </div>
                                    <?php endif; ?>
                                </td>

                                <td class="py-4 px-6">
                                    <div class="font-semibold text-slate-800"><?= (int)$doc['jumlah_salinan'] ?> Lembar Salinan</div>
                                    <div class="text-[11px] text-slate-500 max-w-[200px] truncate"><?= e($doc['keperluan'] ?? '-') ?></div>
                                </td>

                                <td class="py-4 px-6">
                                    <?= $statusPill ?>
                                    <?php if (!empty($doc['jadwal_pengambilan'])): ?>
                                        <div class="text-[10px] text-blue-700 font-semibold mt-1">
                                            Jadwal: <?= format_date($doc['jadwal_pengambilan'], 'd M Y') ?>
                                        </div>
                                    <?php endif; ?>
                                    <?php if (!empty($doc['catatan_admin'])): ?>
                                        <div class="text-[10px] text-slate-400 mt-0.5 line-clamp-1 italic">
                                            "<?= e($doc['catatan_admin']) ?>"
                                        </div>
                                    <?php endif; ?>
                                </td>

                                <td class="py-4 px-6 text-right">
                                    <div class="inline-flex items-center gap-1.5">
                                        <?php if ($doc['status'] === 'menunggu'): ?>
                                            <!-- Approve Button triggers modal -->
                                            <button type="button" 
                                                    @click="modalAction = 'approve'; activeDocId = <?= (int)$doc['id'] ?>; activeDocName = '<?= e($doc['nama_lengkap']) ?>'; modalOpen = true"
                                                    class="px-2.5 py-1.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-xs transition-colors shadow-2xs">
                                                Setujui
                                            </button>

                                            <!-- Reject Button triggers modal -->
                                            <button type="button" 
                                                    @click="modalAction = 'reject'; activeDocId = <?= (int)$doc['id'] ?>; activeDocName = '<?= e($doc['nama_lengkap']) ?>'; modalOpen = true"
                                                    class="px-2.5 py-1.5 rounded-xl bg-rose-50 hover:bg-rose-100 text-rose-700 font-bold text-xs transition-colors">
                                                Tolak
                                            </button>
                                        <?php elseif ($doc['status'] === 'disetujui'): ?>
                                            <form method="POST" action="" onsubmit="return confirm('Tandai berkas ini sudah diambil oleh alumni?')">
                                                <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                                                <input type="hidden" name="action" value="complete">
                                                <input type="hidden" name="id" value="<?= (int)$doc['id'] ?>">
                                                <button type="submit" class="px-2.5 py-1.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white font-bold text-xs transition-colors shadow-2xs">
                                                    Tandai Selesai
                                                </button>
                                            </form>
                                        <?php else: ?>
                                            <span class="text-slate-400 text-xs italic">Selesai</span>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>

    <!-- MODAL ACTIONS (Approve / Reject) -->
    <div x-show="modalOpen" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-xs">
        <div class="bg-white rounded-3xl p-6 sm:p-7 max-w-md w-full shadow-2xl border border-slate-200" @click.away="modalOpen = false">
            
            <h3 class="text-base font-extrabold text-slate-900 mb-1" x-text="modalAction === 'approve' ? 'Setujui Pengajuan Legalisir' : 'Tolak Pengajuan Legalisir'"></h3>
            <p class="text-xs text-slate-500 mb-4" x-text="'Pemohon: ' + activeDocName"></p>

            <form method="POST" action="">
                <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                <input type="hidden" name="action" :value="modalAction">
                <input type="hidden" name="id" :value="activeDocId">

                <!-- If Approve: Jadwal Pengambilan -->
                <div x-show="modalAction === 'approve'" class="space-y-3 mb-4">
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Tanggal Jadwal Pengambilan di Sekolah</label>
                        <input type="date" name="jadwal_pengambilan" value="<?= date('Y-m-d', strtotime('+2 days')) ?>"
                               class="w-full px-3 py-2 text-xs bg-slate-50 border border-slate-200 rounded-xl">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Catatan Tambahan untuk Alumni</label>
                        <textarea name="catatan_admin" rows="2" placeholder="Bawa ijazah asli / foto kopi saat pengambilan..."
                                  class="w-full px-3 py-2 text-xs bg-slate-50 border border-slate-200 rounded-xl"></textarea>
                    </div>
                </div>

                <!-- If Reject: Alasan -->
                <div x-show="modalAction === 'reject'" class="mb-4">
                    <label class="block text-xs font-bold text-slate-700 mb-1">Alasan Penolakan <span class="text-rose-500">*</span></label>
                    <textarea name="catatan_admin" rows="3" placeholder="Sebutkan berkas yang kurang atau tidak terbaca..." required
                              class="w-full px-3 py-2 text-xs bg-slate-50 border border-slate-200 rounded-xl"></textarea>
                </div>

                <div class="flex items-center justify-end gap-2 pt-3 border-t border-slate-100">
                    <button type="button" @click="modalOpen = false" class="px-4 py-2 text-xs font-semibold text-slate-600 hover:bg-slate-100 rounded-xl">
                        Batal
                    </button>
                    <button type="submit" 
                            :class="modalAction === 'approve' ? 'bg-emerald-600 hover:bg-emerald-700' : 'bg-rose-600 hover:bg-rose-700'"
                            class="px-5 py-2 text-xs font-bold text-white rounded-xl shadow-2xs transition-colors"
                            x-text="modalAction === 'approve' ? 'Konfirmasi Setujui' : 'Konfirmasi Tolak'">
                    </button>
                </div>
            </form>
        </div>
    </div>

</div>

<?php require_once __DIR__ . '/../../templates/footer_sidebar.php'; ?>

</body>
</html>
