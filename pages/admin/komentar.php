<?php
/**
 * =====================================================
 * KELOLA KOMENTAR & FILTER KATA - ADMINISTRATOR
 * Portal Alumni SMK Pasundan 2 Bandung
 * =====================================================
 */

require_once __DIR__ . '/../../lib/comments.php';
requireRole('admin');

$db = db();
$adminId = (int) getUserId();
$csrfToken = generateCSRFToken();
$activeTab = (($_GET['tab'] ?? '') === 'filter') ? 'filter' : 'komentar';
$filterCategories = commentFilterCategories();
$filterTableReady = commentFilterTableAvailable();

// Filter params untuk tab Komentar
$targetFilter = (string) filter_input(INPUT_GET, 'target');
$targetFilter = in_array($targetFilter, ['berita', 'lowongan'], true) ? $targetFilter : '';
$statusFilter = (string) filter_input(INPUT_GET, 'status');
$statusFilter = in_array($statusFilter, ['published', 'hidden'], true) ? $statusFilter : '';
$search = trim((string) filter_input(INPUT_GET, 'search'));

// Filter params untuk tab Filter Kata
$wordSearch = trim((string) filter_input(INPUT_GET, 'q_kata'));
$catFilter = (string) filter_input(INPUT_GET, 'kategori');
$catFilter = array_key_exists($catFilter, $filterCategories) ? $catFilter : '';
$activeFilter = (string) filter_input(INPUT_GET, 'aktif');
$activeFilter = in_array($activeFilter, ['1', '0'], true) ? $activeFilter : '';

$commentQuery = array_filter([
    'target' => $targetFilter,
    'status' => $statusFilter,
    'search' => $search,
], static fn(string $v): bool => $v !== '');
$currentCommentUrl = '/admin/komentar' . ($commentQuery ? '?' . http_build_query($commentQuery) : '');

$wordQuery = array_filter([
    'tab' => 'filter',
    'q_kata' => $wordSearch,
    'kategori' => $catFilter,
    'aktif' => $activeFilter,
], static fn(string $v): bool => $v !== '');
$currentFilterUrl = '/admin/komentar?' . http_build_query($wordQuery);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrfVerify();
    $action = (string) ($_POST['action'] ?? '');

    // Aksi moderasi komentar
    if (in_array($action, ['hide', 'show', 'delete'], true)) {
        $id = (int) ($_POST['id'] ?? 0);
        if ($id > 0) {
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
                logActivity($adminId, 'Kelola komentar', "{$action} ID: {$id}");
                setFlash('success', $msg);
            } else {
                setFlash('warning', 'Komentar tidak ditemukan atau tidak berubah.');
            }
        }
        redirect($currentCommentUrl);
    }

    // Aksi kelola daftar filter kata
    if ($filterTableReady && in_array($action, ['add_filter_words', 'toggle_filter_word', 'delete_filter_word', 'seed_defaults'], true)) {
        if ($action === 'add_filter_words') {
            $rawWords = (string) ($_POST['kata_input'] ?? '');
            $kategori = (string) ($_POST['kategori'] ?? 'umum');
            $res = commentAddFilterEntries($rawWords, $kategori, $adminId);
            if ($res['added'] > 0) {
                logActivity($adminId, 'Kelola komentar', "Tambah {$res['added']} filter kata ({$kategori})");
                $note = "{$res['added']} kata/frasa berhasil ditambahkan ke filter.";
                if ($res['skipped'] > 0) $note .= " ({$res['skipped']} sudah ada.)";
                if ($res['invalid'] > 0) $note .= " ({$res['invalid']} terlalu pendek/panjang.)";
                setFlash('success', $note);
            } elseif ($res['skipped'] > 0) {
                setFlash('warning', 'Semua kata/frasa yang dimasukkan sudah ada di daftar filter.');
            } else {
                setFlash('error', 'Masukkan kata atau frasa yang valid (minimal 2 karakter, maksimal 80 karakter).');
            }
        } elseif ($action === 'toggle_filter_word') {
            $fid = (int) ($_POST['filter_id'] ?? 0);
            if ($fid > 0) {
                $row = $db->selectOne('SELECT id, kata, is_active FROM komentar_filter_kata WHERE id = ?', [$fid]);
                if ($row) {
                    $next = ((int) $row['is_active'] === 1) ? 0 : 1;
                    $db->update('UPDATE komentar_filter_kata SET is_active = ?, updated_at = NOW() WHERE id = ?', [$next, $fid]);
                    logActivity($adminId, 'Kelola komentar', ($next ? 'Aktifkan' : 'Nonaktifkan') . " filter kata: {$row['kata']}");
                    setFlash('success', 'Filter "' . $row['kata'] . '" sekarang ' . ($next ? 'aktif.' : 'nonaktif.'));
                }
            }
        } elseif ($action === 'delete_filter_word') {
            $fid = (int) ($_POST['filter_id'] ?? 0);
            if ($fid > 0) {
                $row = $db->selectOne('SELECT kata FROM komentar_filter_kata WHERE id = ?', [$fid]);
                if ($row && $db->delete('DELETE FROM komentar_filter_kata WHERE id = ?', [$fid])) {
                    logActivity($adminId, 'Kelola komentar', "Hapus filter kata: {$row['kata']}");
                    setFlash('success', 'Filter "' . $row['kata'] . '" berhasil dihapus.');
                }
            }
        } elseif ($action === 'seed_defaults') {
            $added = commentSeedDefaultFilters($adminId);
            logActivity($adminId, 'Kelola komentar', "Pulihkan kata filter bawaan (+{$added})");
            setFlash('success', $added > 0 ? "{$added} kata/frasa bawaan berhasil dipulihkan." : 'Seluruh daftar kata/frasa bawaan sudah lengkap di database.');
        }
        redirect($currentFilterUrl);
    }
}

$stats = $db->selectOne("
    SELECT COUNT(*) AS total_all,
           SUM(CASE WHEN status = 'published' THEN 1 ELSE 0 END) AS total_published,
           SUM(CASE WHEN status = 'hidden' THEN 1 ELSE 0 END) AS total_hidden
    FROM komentar
");

$filterStats = $filterTableReady ? $db->selectOne("
    SELECT COUNT(*) AS total_words,
           SUM(CASE WHEN is_active = 1 THEN 1 ELSE 0 END) AS active_words,
           SUM(CASE WHEN is_active = 0 THEN 1 ELSE 0 END) AS inactive_words
    FROM komentar_filter_kata
") : ['total_words' => 0, 'active_words' => 0, 'inactive_words' => 0];

if ($activeTab === 'komentar') {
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
} else {
    $fWhere = [];
    $fParams = [];
    if ($wordSearch !== '') {
        $fWhere[] = 'kata LIKE ?';
        $fParams[] = "%{$wordSearch}%";
    }
    if ($catFilter !== '') {
        $fWhere[] = 'kategori = ?';
        $fParams[] = $catFilter;
    }
    if ($activeFilter !== '') {
        $fWhere[] = 'is_active = ?';
        $fParams[] = (int) $activeFilter;
    }
    $fWhereSql = $fWhere ? ('WHERE ' . implode(' AND ', $fWhere)) : '';
    $filterRows = $filterTableReady
        ? $db->select("SELECT * FROM komentar_filter_kata {$fWhereSql} ORDER BY is_active DESC, kategori ASC, kata ASC", $fParams)
        : [];
}

$pageTitle = 'Kelola Komentar & Filter';
$pageSubtitle = 'Moderasi komentar pengguna serta atur daftar kata/frasa yang diblokir otomatis';
require_once __DIR__ . '/../../templates/header.php';
require_once __DIR__ . '/../../templates/sidebar.php';
?>

<div class="space-y-6">
    <!-- Tab Navigation -->
    <div class="flex flex-wrap items-center gap-2 border-b border-slate-200 pb-3">
        <a href="<?= e(base_url('/admin/komentar')) ?>"
           class="px-4 py-2 rounded-xl text-sm font-bold transition <?= $activeTab === 'komentar' ? 'bg-primary-600 text-white shadow-sm' : 'bg-white text-slate-600 border border-slate-200 hover:bg-slate-50' ?>">
            Moderasi Komentar (<?= (int) ($stats['total_all'] ?? 0) ?>)
        </a>
        <a href="<?= e(base_url('/admin/komentar?tab=filter')) ?>"
           class="px-4 py-2 rounded-xl text-sm font-bold transition <?= $activeTab === 'filter' ? 'bg-primary-600 text-white shadow-sm' : 'bg-white text-slate-600 border border-slate-200 hover:bg-slate-50' ?>">
            Kelola Filter Kata (<?= (int) ($filterStats['active_words'] ?? 0) ?> aktif)
        </a>
    </div>

    <?php if ($activeTab === 'komentar'): ?>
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
                <?php if ($commentQuery): ?>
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
                                    <form method="post" action="<?= e(base_url($currentCommentUrl)) ?>">
                                        <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                                        <input type="hidden" name="id" value="<?= (int) $c['id'] ?>">
                                        <input type="hidden" name="action" value="<?= $isHidden ? 'show' : 'hide' ?>">
                                        <button type="submit" class="px-3 py-1.5 rounded-lg text-xs font-bold border <?= $isHidden ? 'border-emerald-300 bg-emerald-50 text-emerald-700 hover:bg-emerald-100' : 'border-amber-300 bg-amber-50 text-amber-700 hover:bg-amber-100' ?>">
                                            <?= $isHidden ? 'Tampilkan' : 'Sembunyikan' ?>
                                        </button>
                                    </form>
                                    <form method="post" action="<?= e(base_url($currentCommentUrl)) ?>" onsubmit="return confirm('Hapus permanen komentar ini?')">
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

    <?php else: ?>
        <?php if (!$filterTableReady): ?>
            <div class="bg-amber-50 border border-amber-200 rounded-2xl p-5 text-sm text-amber-900">
                Tabel <code>komentar_filter_kata</code> belum tersedia di database. Jalankan migrasi <code>database/migrations/20261221_komentar_filter_kata.sql</code> terlebih dahulu.
            </div>
        <?php else: ?>
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div class="bg-white rounded-2xl border border-slate-200 p-5">
                    <p class="text-xs font-bold uppercase tracking-wider text-slate-500">Total Kata / Frasa</p>
                    <p class="text-2xl font-extrabold text-slate-900 mt-1"><?= (int) ($filterStats['total_words'] ?? 0) ?></p>
                </div>
                <div class="bg-white rounded-2xl border border-slate-200 p-5">
                    <p class="text-xs font-bold uppercase tracking-wider text-emerald-600">Status Aktif</p>
                    <p class="text-2xl font-extrabold text-emerald-700 mt-1"><?= (int) ($filterStats['active_words'] ?? 0) ?></p>
                </div>
                <div class="bg-white rounded-2xl border border-slate-200 p-5">
                    <p class="text-xs font-bold uppercase tracking-wider text-slate-500">Nonaktif</p>
                    <p class="text-2xl font-extrabold text-slate-700 mt-1"><?= (int) ($filterStats['inactive_words'] ?? 0) ?></p>
                </div>
            </div>

            <!-- Form Tambah Kata / Frasa -->
            <div class="bg-white rounded-2xl border border-slate-200 p-5">
                <div class="flex flex-wrap items-start justify-between gap-3 mb-4">
                    <div>
                        <h2 class="text-base font-extrabold text-slate-900">Tambah Kata / Frasa ke Filter Komentar</h2>
                        <p class="text-xs text-slate-500 mt-0.5">Sistem otomatis mendeteksi variasi angka/simbol (contoh <code>4nj1ng</code>), huruf berulang, serta spasi tersamarkan pada kata yang aktif.</p>
                    </div>
                    <form method="post" action="<?= e(base_url($currentFilterUrl)) ?>">
                        <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                        <input type="hidden" name="action" value="seed_defaults">
                        <button type="submit" class="px-3 py-1.5 rounded-xl border border-slate-300 bg-slate-50 hover:bg-slate-100 text-xs font-bold text-slate-700">
                            Pulihkan Kata Bawaan
                        </button>
                    </form>
                </div>
                <form method="post" action="<?= e(base_url($currentFilterUrl)) ?>" class="grid grid-cols-1 md:grid-cols-12 gap-3 items-end">
                    <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                    <input type="hidden" name="action" value="add_filter_words">
                    <div class="md:col-span-7">
                        <label class="block text-xs font-bold text-slate-700 mb-1" for="kata_input">Kata atau Frasa Baru</label>
                        <input id="kata_input" type="text" name="kata_input" required
                               placeholder="Contoh: penipu, investasi bodong, jasa joki (pisahkan dengan koma untuk banyak kata)"
                               class="w-full px-3.5 py-2.5 text-sm border border-slate-300 rounded-xl">
                    </div>
                    <div class="md:col-span-3">
                        <label class="block text-xs font-bold text-slate-700 mb-1" for="kategori_add">Kategori</label>
                        <select id="kategori_add" name="kategori" class="w-full px-3 py-2.5 text-sm border border-slate-300 rounded-xl bg-white">
                            <?php foreach ($filterCategories as $ckey => $clabel): ?>
                                <option value="<?= e($ckey) ?>"><?= e($clabel) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="md:col-span-2">
                        <button type="submit" class="w-full px-4 py-2.5 bg-primary-600 hover:bg-primary-700 text-white text-sm font-bold rounded-xl">
                            + Tambah
                        </button>
                    </div>
                </form>
            </div>

            <!-- Filter Pencarian Daftar Kata -->
            <div class="bg-white rounded-2xl border border-slate-200 p-4">
                <form method="get" action="<?= e(base_url('/admin/komentar')) ?>" class="flex flex-wrap gap-3 items-end">
                    <input type="hidden" name="tab" value="filter">
                    <div class="flex-1 min-w-[200px]">
                        <label class="block text-xs font-bold text-slate-700 mb-1" for="q_kata">Cari kata / frasa</label>
                        <input id="q_kata" type="text" name="q_kata" value="<?= e($wordSearch) ?>" placeholder="Cari kata terlarang..."
                               class="w-full px-3 py-2 text-sm border border-slate-300 rounded-xl">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1" for="kategori">Kategori</label>
                        <select id="kategori" name="kategori" class="px-3 py-2 text-sm border border-slate-300 rounded-xl bg-white">
                            <option value="">Semua Kategori</option>
                            <?php foreach ($filterCategories as $ckey => $clabel): ?>
                                <option value="<?= e($ckey) ?>" <?= $catFilter === $ckey ? 'selected' : '' ?>><?= e($clabel) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1" for="aktif">Status</label>
                        <select id="aktif" name="aktif" class="px-3 py-2 text-sm border border-slate-300 rounded-xl bg-white">
                            <option value="">Semua</option>
                            <option value="1" <?= $activeFilter === '1' ? 'selected' : '' ?>>Aktif</option>
                            <option value="0" <?= $activeFilter === '0' ? 'selected' : '' ?>>Nonaktif</option>
                        </select>
                    </div>
                    <button type="submit" class="px-4 py-2 bg-primary-600 hover:bg-primary-700 text-white text-sm font-bold rounded-xl">Cari</button>
                    <?php if ($wordSearch !== '' || $catFilter !== '' || $activeFilter !== ''): ?>
                        <a href="<?= e(base_url('/admin/komentar?tab=filter')) ?>" class="px-3 py-2 text-sm font-semibold text-slate-600 hover:underline">Reset</a>
                    <?php endif; ?>
                </form>
            </div>

            <!-- Tabel Daftar Kata Terlarang -->
            <div class="bg-white rounded-2xl border border-slate-200 overflow-hidden">
                <?php if (empty($filterRows)): ?>
                    <div class="p-8 text-center text-sm text-slate-500">Belum ada entri filter kata yang cocok. Klik <strong>Pulihkan Kata Bawaan</strong> atau tambahkan kata baru.</div>
                <?php else: ?>
                    <div class="overflow-x-auto">
                        <table class="w-full text-sm text-left">
                            <thead class="bg-slate-50 text-xs uppercase text-slate-600 border-b border-slate-200">
                                <tr>
                                    <th class="px-5 py-3">Kata / Frasa</th>
                                    <th class="px-4 py-3">Jenis</th>
                                    <th class="px-4 py-3">Kategori</th>
                                    <th class="px-4 py-3">Status</th>
                                    <th class="px-5 py-3 text-right">Aksi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-200">
                                <?php foreach ($filterRows as $fr): ?>
                                    <?php $isWordActive = ((int) $fr['is_active']) === 1; ?>
                                    <tr class="<?= $isWordActive ? '' : 'bg-slate-50/70 text-slate-400' ?>">
                                        <td class="px-5 py-3 font-bold <?= $isWordActive ? 'text-slate-900' : 'text-slate-500 line-through' ?>">
                                            <?= e($fr['kata']) ?>
                                        </td>
                                        <td class="px-4 py-3">
                                            <span class="px-2 py-0.5 rounded-full text-xs font-bold <?= $fr['jenis'] === 'frasa' ? 'bg-indigo-100 text-indigo-800' : 'bg-slate-100 text-slate-700' ?>">
                                                <?= $fr['jenis'] === 'frasa' ? 'Frasa' : 'Kata' ?>
                                            </span>
                                        </td>
                                        <td class="px-4 py-3 text-xs font-semibold text-slate-600">
                                            <?= e($filterCategories[$fr['kategori']] ?? ucfirst($fr['kategori'])) ?>
                                        </td>
                                        <td class="px-4 py-3">
                                            <span class="px-2 py-0.5 rounded-full text-xs font-bold <?= $isWordActive ? 'bg-emerald-100 text-emerald-800' : 'bg-slate-200 text-slate-600' ?>">
                                                <?= $isWordActive ? 'Aktif' : 'Nonaktif' ?>
                                            </span>
                                        </td>
                                        <td class="px-5 py-3 text-right space-x-2 whitespace-nowrap">
                                            <form method="post" action="<?= e(base_url($currentFilterUrl)) ?>" class="inline">
                                                <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                                                <input type="hidden" name="action" value="toggle_filter_word">
                                                <input type="hidden" name="filter_id" value="<?= (int) $fr['id'] ?>">
                                                <button type="submit" class="px-3 py-1 rounded-lg text-xs font-bold border <?= $isWordActive ? 'border-amber-300 bg-amber-50 text-amber-700 hover:bg-amber-100' : 'border-emerald-300 bg-emerald-50 text-emerald-700 hover:bg-emerald-100' ?>">
                                                    <?= $isWordActive ? 'Nonaktifkan' : 'Aktifkan' ?>
                                                </button>
                                            </form>
                                            <form method="post" action="<?= e(base_url($currentFilterUrl)) ?>" class="inline" onsubmit="return confirm('Hapus kata ini dari daftar filter?')">
                                                <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                                                <input type="hidden" name="action" value="delete_filter_word">
                                                <input type="hidden" name="filter_id" value="<?= (int) $fr['id'] ?>">
                                                <button type="submit" class="px-3 py-1 rounded-lg text-xs font-bold border border-red-200 bg-red-50 text-red-700 hover:bg-red-100">
                                                    Hapus
                                                </button>
                                            </form>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/../../templates/footer_sidebar.php'; ?>
