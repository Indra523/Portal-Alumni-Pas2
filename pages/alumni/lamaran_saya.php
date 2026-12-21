<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/session.php';
require_once __DIR__ . '/../../lib/functions.php';
require_once __DIR__ . '/../../lib/auth.php';

requireRole('alumni');

$db = db();
$userId = getUserId();

// Get alumni data
$alumni = getUserProfile($userId, 'alumni');

// Get applications with pagination
$perPage = 10;
$page = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
$offset = ($page - 1) * $perPage;

$totalData = $db->count(
    "SELECT COUNT(*) FROM lamaran WHERE alumni_id = ?",
    [$alumni['id'] ?? 0]
);
$totalPages = ceil($totalData / $perPage);

$lamaran = $db->select(
    "SELECT l.*, low.judul as lowongan_judul, p.nama_perusahaan, p.id as perusahaan_id
     FROM lamaran l
     JOIN lowongan low ON l.lowongan_id = low.id
     LEFT JOIN perusahaan p ON low.perusahaan_id = p.id
     WHERE l.alumni_id = ?
     ORDER BY l.created_at DESC
     LIMIT ? OFFSET ?",
    [$alumni['id'] ?? 0, $perPage, $offset]
);

$countTotal = $totalData;
$countDikirim = $db->count("SELECT COUNT(*) FROM lamaran WHERE alumni_id = ? AND status = 'dikirim'", [$alumni['id'] ?? 0]);
$countDiterima = $db->count("SELECT COUNT(*) FROM lamaran WHERE alumni_id = ? AND status = 'diterima'", [$alumni['id'] ?? 0]);
$countDitolak = $db->count("SELECT COUNT(*) FROM lamaran WHERE alumni_id = ? AND status = 'ditolak'", [$alumni['id'] ?? 0]);

$pageTitle = 'Lamaran Saya';
$pageSubtitle = 'Pantau status dan riwayat lamaran pekerjaan Anda.';
$isDashboard = true;

require_once __DIR__ . '/../../templates/header.php';
require_once __DIR__ . '/../../templates/sidebar.php';
?>

<!-- Header actions -->
<div class="flex items-center justify-between mb-6">
    <h2 class="text-2xl font-bold text-gray-800">Lamaran Saya</h2>
    <a href="<?= base_url('/lowongan') ?>" class="px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white rounded-lg text-sm font-medium transition">
        Cari Lowongan
    </a>
</div>

<!-- Stats -->
<div class="grid grid-cols-2 md:grid-cols-4 gap-4 mb-8">
    <div class="bg-white rounded-xl p-4 shadow-sm border border-gray-100">
        <div class="text-2xl font-bold text-gray-900"><?= number_format($countTotal) ?></div>
        <div class="text-sm text-gray-500">Total Lamaran</div>
    </div>
    <div class="bg-white rounded-xl p-4 shadow-sm border border-gray-100">
        <div class="text-2xl font-bold text-blue-600"><?= number_format($countDikirim) ?></div>
        <div class="text-sm text-gray-500">Dikirim</div>
    </div>
    <div class="bg-white rounded-xl p-4 shadow-sm border border-gray-100">
        <div class="text-2xl font-bold text-green-600"><?= number_format($countDiterima) ?></div>
        <div class="text-sm text-gray-500">Diterima</div>
    </div>
    <div class="bg-white rounded-xl p-4 shadow-sm border border-gray-100">
        <div class="text-2xl font-bold text-red-600"><?= number_format($countDitolak) ?></div>
        <div class="text-sm text-gray-500">Ditolak</div>
    </div>
</div>

<!-- Table Card -->
<div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
    <?php if (empty($lamaran)): ?>
        <div class="text-center py-12 px-4">
            <svg class="mx-auto h-12 w-12 text-gray-400 mb-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 13V6a2 2 0 00-2-2H6a2 2 0 00-2 2v7m16 0a2 2 0 01-2 2H6a2 2 0 01-2-2m16 0V9a2 2 0 00-2-2H6a2 2 0 00-2 2v2"/>
            </svg>
            <h4 class="font-bold text-gray-700 mb-1">Belum ada lamaran</h4>
            <p class="text-gray-500 mb-4">Silakan lamar lowongan pekerjaan yang sesuai dengan keahlian Anda.</p>
            <a href="<?= base_url('/lowongan') ?>" class="inline-flex px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white rounded-lg text-sm font-medium transition">
                Cari Lowongan
            </a>
        </div>
    <?php else: ?>
        <div class="overflow-x-auto">
            <table class="w-full">
                <thead class="bg-gray-50 border-b border-gray-100">
                    <tr>
                        <th class="px-6 py-3 text-left text-xs font-semibold text-gray-500 uppercase">Lowongan</th>
                        <th class="px-6 py-3 text-left text-xs font-semibold text-gray-500 uppercase">Perusahaan</th>
                        <th class="px-6 py-3 text-left text-xs font-semibold text-gray-500 uppercase">Tanggal Lamar</th>
                        <th class="px-6 py-3 text-left text-xs font-semibold text-gray-500 uppercase">Status</th>
                        <th class="px-6 py-3 text-center text-xs font-semibold text-gray-500 uppercase">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    <?php foreach ($lamaran as $row): ?>
                        <tr class="hover:bg-gray-50">
                            <td class="px-6 py-4">
                                <a href="<?= base_url('/lowongan/detail?id=' . $row['lowongan_id']) ?>" class="font-semibold text-blue-600 hover:underline">
                                    <?= e($row['lowongan_judul']) ?>
                                </a>
                            </td>
                            <td class="px-6 py-4 text-gray-600"><?= e($row['nama_perusahaan'] ?? 'BKK SMK Pasundan 2 Bandung') ?></td>
                            <td class="px-6 py-4 text-gray-600"><?= format_date($row['created_at']) ?></td>
                            <td class="px-6 py-4"><?= statusBadge($row['status']) ?></td>
                            <td class="px-6 py-4 text-center">
                                <button type="button" onclick="document.getElementById('lamaran-<?= (int) $row['id'] ?>').showModal()" class="p-2 text-blue-600 hover:bg-blue-50 rounded-lg transition" title="Detail Lamaran">
                                    <svg class="w-5 h-5 mx-auto" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                                    </svg>
                                </button>

                                <!-- Detail Modal -->
                                <dialog id="lamaran-<?= (int) $row['id'] ?>" aria-labelledby="lamaran-title-<?= $row['id'] ?>"
                                        class="m-auto w-11/12 max-w-md rounded-xl bg-white text-left shadow-xl backdrop:bg-black/50">
                                        <div class="px-6 py-4 border-b border-gray-100 flex items-center justify-between">
                                            <h3 id="lamaran-title-<?= $row['id'] ?>" class="font-bold text-gray-900 text-lg">Detail Lamaran</h3>
                                            <button type="button" aria-label="Tutup detail lamaran" onclick="this.closest('dialog').close()" class="text-gray-400 hover:text-gray-600">
                                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                                                </svg>
                                            </button>
                                        </div>
                                        <div class="p-6 space-y-4">
                                            <?php if (!empty($row['cv_path'])): ?>
                                                <a class="text-blue-700 hover:underline" href="<?= e(base_url('/lampiran?jenis=cv&id=' . $row['id'])) ?>">Unduh CV saya</a>
                                            <?php endif; ?>
                                            <div>
                                                <label class="text-xs text-gray-400 uppercase font-semibold">Lowongan</label>
                                                <p class="font-semibold text-gray-800"><?= e($row['lowongan_judul']) ?></p>
                                            </div>
                                            <div>
                                                <label class="text-xs text-gray-400 uppercase font-semibold">Perusahaan</label>
                                                <p class="text-gray-800"><?= e($row['nama_perusahaan'] ?? 'BKK SMK Pasundan 2 Bandung') ?></p>
                                            </div>
                                            <div>
                                                <label class="text-xs text-gray-400 uppercase font-semibold">Tanggal Lamar</label>
                                                <p class="text-gray-800"><?= format_datetime($row['created_at']) ?></p>
                                            </div>
                                            <div>
                                                <label class="text-xs text-gray-400 uppercase font-semibold block mb-1">Status</label>
                                                <div><?= statusBadge($row['status']) ?></div>
                                            </div>
                                            <?php if (!empty($row['catatan'])): ?>
                                                <div>
                                                    <label class="text-xs text-gray-400 uppercase font-semibold">Catatan Perusahaan</label>
                                                    <p class="text-gray-700 bg-gray-50 p-3 rounded-lg border border-gray-100 text-sm mt-1"><?= e($row['catatan']) ?></p>
                                                </div>
                                            <?php endif; ?>

                                            <!-- Visual ATS Stepper -->
                                            <div class="border-t border-gray-100 pt-4">
                                                <label class="text-xs text-gray-400 uppercase font-semibold block mb-3">Langkah Status Aplikasi (Visual ATS)</label>
                                                
                                                <div class="relative flex flex-col gap-5 pl-5 border-l-2 border-gray-200 ml-2">
                                                    <!-- Step 1: Dikirim -->
                                                    <div class="relative">
                                                        <div class="absolute -left-[27px] top-0.5 w-3 h-3 rounded-full border-2 border-white bg-blue-500 shadow-sm flex items-center justify-center"></div>
                                                        <p class="text-xs font-bold text-gray-800">Lamaran Dikirim</p>
                                                        <p class="text-[10px] text-gray-500">Berkas lamaran sukses diserahkan ke sistem.</p>
                                                    </div>

                                                    <!-- Step 2: Dilihat -->
                                                    <?php
                                                    $isDilihat = in_array($row['status'], ['dilihat', 'diproses', 'diterima', 'ditolak']);
                                                    $dotColor = $isDilihat ? 'bg-amber-500' : 'bg-gray-200';
                                                    $textColor = $isDilihat ? 'text-gray-800 font-bold' : 'text-gray-400';
                                                    $subColor = $isDilihat ? 'text-gray-500' : 'text-gray-300';
                                                    ?>
                                                    <div class="relative">
                                                        <div class="absolute -left-[27px] top-0.5 w-3 h-3 rounded-full border-2 border-white <?= $dotColor ?> shadow-sm flex items-center justify-center"></div>
                                                        <p class="text-xs <?= $textColor ?>">Dibaca Perusahaan</p>
                                                        <p class="text-[10px] <?= $subColor ?>">Perusahaan telah membuka dan meninjau berkas CV Anda.</p>
                                                    </div>

                                                    <!-- Step 3: Diproses -->
                                                    <?php
                                                    $isDiproses = in_array($row['status'], ['diproses', 'diterima', 'ditolak']);
                                                    $dotColor = $isDiproses ? 'bg-indigo-600' : 'bg-gray-200';
                                                    $textColor = $isDiproses ? 'text-gray-800 font-bold' : 'text-gray-400';
                                                    $subColor = $isDiproses ? 'text-gray-500' : 'text-gray-300';
                                                    ?>
                                                    <div class="relative">
                                                        <div class="absolute -left-[27px] top-0.5 w-3 h-3 rounded-full border-2 border-white <?= $dotColor ?> shadow-sm flex items-center justify-center"></div>
                                                        <p class="text-xs <?= $textColor ?>">Dalam Seleksi / Diproses</p>
                                                        <p class="text-[10px] <?= $subColor ?>">Berkas Anda masuk dalam kandidat seleksi tahap lanjutan.</p>
                                                    </div>

                                                    <!-- Step 4: Keputusan -->
                                                    <?php
                                                    $isFinal = in_array($row['status'], ['diterima', 'ditolak']);
                                                    if ($isFinal) {
                                                        $dotColor = ($row['status'] === 'diterima') ? 'bg-green-500' : 'bg-red-500';
                                                        $textColor = ($row['status'] === 'diterima') ? 'text-green-700 font-bold' : 'text-red-700 font-bold';
                                                        $statusLabel = ($row['status'] === 'diterima') ? 'Lamaran Diterima 🎉' : 'Lamaran Belum Lolos';
                                                        $subColor = 'text-gray-600';
                                                        $subLabel = ($row['status'] === 'diterima') ? 'Selamat! Anda diterima. Silakan cek pesan kontak/email untuk prosedur onboarding.' : 'Maaf, lamaran Anda belum memenuhi kriteria saat ini. Tetap semangat!';
                                                    } else {
                                                        $dotColor = 'bg-gray-200';
                                                        $textColor = 'text-gray-400';
                                                        $statusLabel = 'Keputusan Akhir';
                                                        $subColor = 'text-gray-300';
                                                        $subLabel = 'Hasil evaluasi seleksi berupa penerimaan atau penolakan.';
                                                    }
                                                    ?>
                                                    <div class="relative">
                                                        <div class="absolute -left-[27px] top-0.5 w-3 h-3 rounded-full border-2 border-white <?= $dotColor ?> shadow-sm flex items-center justify-center"></div>
                                                        <p class="text-xs <?= $textColor ?>"><?= $statusLabel ?></p>
                                                        <p class="text-[10px] <?= $subColor ?>"><?= $subLabel ?></p>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="px-6 py-4 border-t border-gray-100 flex justify-end gap-3">
                                            <a href="<?= base_url('/lowongan/detail?id=' . $row['lowongan_id']) ?>" class="px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white rounded-lg text-sm font-semibold transition">
                                                Lihat Lowongan
                                            </a>
                                            <button type="button" onclick="this.closest('dialog').close()" class="px-4 py-2 border border-gray-300 rounded-lg text-sm font-semibold hover:bg-gray-50 transition">
                                                Tutup
                                            </button>
                                        </div>
                                </dialog>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <!-- Pagination -->
        <?php if ($totalPages > 1): ?>
            <div class="px-6 py-4 border-t border-gray-100">
                <nav class="flex justify-center gap-2">
                    <?php if ($page > 1): ?>
                        <a href="?page=<?= $page - 1 ?>" class="px-3 py-2 border border-gray-300 rounded-lg hover:bg-gray-50 transition">Prev</a>
                    <?php endif; ?>

                    <?php for ($i = max(1, $page - 2); $i <= min($totalPages, $page + 2); $i++): ?>
                        <a href="?page=<?= $i ?>" class="px-3 py-2 border rounded-lg transition <?= $i === $page ? 'bg-blue-600 text-white border-blue-600' : 'border-gray-300 hover:bg-gray-50' ?>"><?= $i ?></a>
                    <?php endfor; ?>

                    <?php if ($page < $totalPages): ?>
                        <a href="?page=<?= $page + 1 ?>" class="px-3 py-2 border border-gray-300 rounded-lg hover:bg-gray-50 transition">Next</a>
                    <?php endif; ?>
                </nav>
            </div>
        <?php endif; ?>
    <?php endif; ?>
</div>

<?php
require_once __DIR__ . '/../../templates/footer_sidebar.php';
require_once __DIR__ . '/../../templates/footer.php';
?>
