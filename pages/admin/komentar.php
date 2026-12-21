<?php
/**
 * =====================================================
 * KELOLA & MODERASI KOMENTAR - ADMINISTRATOR
 * Portal Alumni SMK Pasundan 2 Bandung
 * =====================================================
 */

require_once __DIR__ . '/../../lib/comments.php';
requireRole('admin');

$db = db();
$csrfToken = generateCSRFToken();
$targetFilter = (string) filter_input(INPUT_GET, 'target');
$targetFilter = in_array($targetFilter, ['berita', 'lowongan'], true) ? $targetFilter : '';
$statusFilter = (string) filter_input(INPUT_GET, 'status');
$statusFilter = in_array($statusFilter, ['published', 'hidden'], true) ? $statusFilter : '';
$search = trim((string) filter_input(INPUT_GET, 'search'));

$query = array_filter([
    'target' => $targetFilter,
    'status' => $statusFilter,
    'search' => $search,
], static fn(string $v): bool => $v !== '');

$currentAdminUrl = '/admin/komentar' . ($query ? '?' . http_build_query($query) : '');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrfVerify();
    $action = (string) ($_POST['action'] ?? '');
    $id = (int) ($_POST['id'] ?? 0);

    if ($id > 0 && in_array($action, ['hide', 'show', 'delete'], true)) {
        $affected = match ($action) {
            'hide' => $db->update("UPDATE komentar SET status = 'hidden', alasan_filter = 'Disembunyikan moderator', updated_at = NOW() WHERE id = ?", [$id]),
            'show' => $db->update("UPDATE komentar SET status = 'published', alasan_filter = NULL, updated_at = NOW() WHERE id = ?", [$id]),
            'delete' => $db->delete('DELETE FROM komentar WHERE id = ?', [$id]),
        };

        if ($affected) {
            $msg = match ($action) {
                'hide' => 'Komentar disembunyikan dari publik.',
                'show' => 'Komentar ditampilkan kembali.',
                'delete' => 'Komentar berhasil dihapus.',
            };
            logActivity(getUserId(), 'Kelola komentar', "{$action} ID: {$id}");
            setFlash('success', $msg);
        } else {
            setFlash('warning', 'Komentar tidak ditemukan atau tidak berubah.');
        }
    }
    redirect($currentAdminUrl);
}

$stats = $db->selectOne("
    SELECT COUNT(*) AS total_all,
           SUM(CASE WHEN status = 'published' THEN 1 ELSE 0 END) AS total_published,
           SUM(CASE WHEN status = 'hidden' THEN 1 ELSE 0 END) AS total_hidden
    FROM komentar
");

$where = [];
$params = [];
if ($targetFilter !== '') {
    $where[] = 'k.target_type = ?';
    $params[] = $targetFilter;
}
if ($statusFilter !== '') {
    $where[] = 'k.status = ?';
    $params[] = $statusFilter;
}
if ($search !== '') {
    $where[] = '(k.isi LIKE ? OR a.nama_lengkap LIKE ? OR p.nama_perusahaan LIKE ? OR u.email LIKE ?)';
    array_push($params, "%{$search}%", "%{$search}%", "%{$search}%", "%{$search}%");
}
$whereSql = $where ? ('WHERE ' . implode(' AND ', $where)) : '';

$comments = $db->select(
    "SELECT k.*, u.role, u.email,
            CASE
                WHEN u.role = 'alumni' THEN COALESCE(NULLIF(a.nama_lengkap, ''), u.email)
                WHEN u.role = 'perusahaan' THEN COALESCE(NULLIF(p.nama_perusahaan, ''), u.email)
                ELSE 'Admin BKK'
            END AS author_name,
            b.judul AS berita_judul, b.slug AS berita_slug,
            l.judul AS lowongan_judul
     FROM komentar k
     JOIN users u ON u.id = k.user_id
     LEFT JOIN alumni a ON a.user_id = u.id
     LEFT JOIN perusahaan p ON p.user_id = u.id
     LEFT JOIN berita b ON k.target_type = 'berita' AND k.target_id = b.id
     LEFT JOIN lowongan l ON k.target_type = 'lowongan' AND k.target_id = l.id
     {$whereSql}
     ORDER BY k.created_at DESC, k.id DESC
     LIMIT 100",
    $params
);

$pageTitle = 'Kelola Komentar';
$pageSubtitle = 'Moderasi komentar pengguna pada unggahan Berita dan Lowongan Kerja';
require_once __DIR__ . '/../../templates/header.php';
require_once __DIR__ . '/../../templates/sidebar.php';
?>

<div class="space-y-6">
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
        <div class="bg-white rounded-2xl border border-slate-200 p-5">
            <p class="text-xs font-bold uppercase tracking-wider text-slate-500">Total Komentar</p>
            <p class="text-2xl font-extrabold text-slate-900 mt-1"><?= (int) ($stats['total_all'] ?? 0) ?></p>
        </div>
        <div class="bg-white rounded-2xl border border-slate-200 p-5">
            <p class="text-xs font-bold uppercase tracking-wider text-emerald-600">Tampil Publik</p>
            <p class="text-2xl font-extrabold text-emerald-700 mt-1"><?= (int) ($stats['total_published'] ?? 0) ?></p>
        </div>
        <div class="bg-white rounded-2xl border border-slate-200 p-5">
            <p class="text-xs font-bold uppercase tracking-wider text-amber-600">Disembunyikan</p>
            <p class="text-2xl font-extrabold text-amber-700 mt-1"><?= (int) ($stats['total_hidden'] ?? 0) ?></p>
        </div>
    </div>

    <div class="bg-white rounded-2xl border border-slate-200 p-4">
        <form method="get" action="<?= e(base_url('/admin/komentar')) ?>" class="flex flex-wrap gap-3 items-end">
            <div class="flex-1 min-w-[200px]">
                <label class="block text-xs font-bold text-slate-700 mb-1" for="search">Cari komentar / pengirim</label>
                <input id="search" type="text" name="search" value="<?= e($search) ?>" placeholder="Isi komentar, nama, atau email..."
                       class="w-full px-3 py-2 text-sm border border-slate-300 rounded-xl">
            </div>
            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1" for="target">Unggahan</label>
                <select id="target" name="target" class="px-3 py-2 text-sm border border-slate-300 rounded-xl bg-white">
                    <option value="">Semua</option>
                    <option value="berita" <?= $targetFilter === 'berita' ? 'selected' : '' ?>>Berita &amp; Agenda</option>
                    <option value="lowongan" <?= $targetFilter === 'lowongan' ? 'selected' : '' ?>>Lowongan Kerja</option>
                </select>
            </div>
            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1" for="status">Status</label>
                <select id="status" name="status" class="px-3 py-2 text-sm border border-slate-300 rounded-xl bg-white">
                    <option value="">Semua</option>
                    <option value="published" <?= $statusFilter === 'published' ? 'selected' : '' ?>>Tampil Publik</option>
                    <option value="hidden" <?= $statusFilter === 'hidden' ? 'selected' : '' ?>>Disembunyikan</option>
                </select>
            </div>
            <button type="submit" class="px-4 py-2 bg-primary-600 hover:bg-primary-700 text-white text-sm font-bold rounded-xl">Filter</button>
            <?php if ($query): ?>
                <a href="<?= e(base_url('/admin/komentar')) ?>" class="px-3 py-2 text-sm font-semibold text-slate-600 hover:underline">Reset</a>
            <?php endif; ?>
        </form>
    </div>

    <div class="bg-white rounded-2xl border border-slate-200 overflow-hidden">
        <?php if (empty($comments)): ?>
            <div class="p-8 text-center text-sm text-slate-500">Belum ada komentar yang sesuai dengan filter.</div>
        <?php else: ?>
            <div class="divide-y divide-slate-200">
                <?php foreach ($comments as $c): ?>
                    <?php
                    $isHidden = $c['status'] === 'hidden';
                    $targetTitle = $c['target_type'] === 'berita'
                        ? ($c['berita_judul'] ?? 'Berita #' . $c['target_id'])
                        : ($c['lowongan_judul'] ?? 'Lowongan #' . $c['target_id']);
                    $targetHref = $c['target_type'] === 'berita' && !empty($c['berita_slug'])
                        ? '/berita/detail?slug=' . rawurlencode($c['berita_slug']) . '#komentar-' . (int) $c['id']
                        : '/lowongan/detail?id=' . (int) $c['target_id'] . '#komentar-' . (int) $c['id'];
                    ?>
                    <div class="p-5 <?= $isHidden ? 'bg-amber-50/50' : '' ?>">
                        <div class="flex flex-wrap items-start justify-between gap-3">
                            <div class="space-y-1 min-w-0 flex-1">
                                <div class="flex flex-wrap items-center gap-2 text-xs">
                                    <span class="font-extrabold text-slate-900 text-sm"><?= e($c['author_name']) ?></span>
                                    <?= roleBadge($c['role']) ?>
                                    <span class="px-2 py-0.5 rounded-full font-bold <?= $c['target_type'] === 'berita' ? 'bg-sky-100 text-sky-800' : 'bg-indigo-100 text-indigo-800' ?>">
                                        <?= $c['target_type'] === 'berita' ? 'Berita' : 'Lowongan' ?>
                                    </span>
                                    <span class="px-2 py-0.5 rounded-full font-bold <?= $isHidden ? 'bg-amber-100 text-amber-800' : 'bg-emerald-100 text-emerald-800' ?>">
                                        <?= $isHidden ? 'Disembunyikan' : 'Tampil' ?>
                                    </span>
                                    <span class="text-slate-500"><?= e(format_datetime($c['created_at'])) ?></span>
                                </div>
                                <p class="text-xs text-slate-600">
                                    Pada: <a href="<?= e(base_url($targetHref)) ?>" class="font-semibold text-primary-700 hover:underline"><?= e($targetTitle) ?></a>
                                </p>
                                <p class="text-sm text-slate-800 pt-1 whitespace-pre-line break-words"><?= e($c['isi']) ?></p>
                            </div>
                            <div class="flex items-center gap-2 shrink-0">
                                <form method="post" action="<?= e(base_url($currentAdminUrl)) ?>">
                                    <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                                    <input type="hidden" name="id" value="<?= (int) $c['id'] ?>">
                                    <input type="hidden" name="action" value="<?= $isHidden ? 'show' : 'hide' ?>">
                                    <button type="submit" class="px-3 py-1.5 rounded-lg text-xs font-bold border <?= $isHidden ? 'border-emerald-300 bg-emerald-50 text-emerald-700 hover:bg-emerald-100' : 'border-amber-300 bg-amber-50 text-amber-700 hover:bg-amber-100' ?>">
                                        <?= $isHidden ? 'Tampilkan' : 'Sembunyikan' ?>
                                    </button>
                                </form>
                                <form method="post" action="<?= e(base_url($currentAdminUrl)) ?>" onsubmit="return confirm('Hapus permanen komentar ini?')">
                                    <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                                    <input type="hidden" name="id" value="<?= (int) $c['id'] ?>">
                                    <input type="hidden" name="action" value="delete">
                                    <button type="submit" class="px-3 py-1.5 rounded-lg text-xs font-bold border border-red-200 bg-red-50 text-red-700 hover:bg-red-100">
                                        Hapus
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php require_once __DIR__ . '/../../templates/footer_sidebar.php'; ?>
