<?php
/**
 * =====================================================
 * ALUMNI DIRECTORY PAGE (Redesigned)
 * Portal Alumni SMK Pasundan 2 Bandung
 * =====================================================
 */

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../lib/functions.php';

$db = db();
$config = require __DIR__ . '/../../config/config.php';

// Set page title
$pageTitle = 'Direktori Alumni';

// Pagination settings
$perPage = 12;
$page = isset($_GET['page']) ? max(1, (int) $_GET['page']) : 1;
$offset = ($page - 1) * $perPage;

// Get filters
$search = isset($_GET['q']) ? trim($_GET['q']) : '';
$tahunLulus = isset($_GET['tahun']) ? (int) $_GET['tahun'] : 0;
$jurusan = isset($_GET['jurusan']) ? trim($_GET['jurusan']) : '';
$statusUtama = isset($_GET['status']) ? trim($_GET['status']) : '';
$viewMode = isset($_GET['view']) && in_array($_GET['view'], ['grid', 'table']) ? $_GET['view'] : 'grid';

// Build query with accurate schema columns
$where = "WHERE a.is_public = 1 AND u.status = 'active' AND u.role = 'alumni'";
$params = [];

if ($search !== '') {
    $where .= " AND (a.nama_lengkap LIKE ? OR a.posisi LIKE ? OR a.nama_perusahaan LIKE ? OR a.nama_pt LIKE ? OR a.nama_usaha LIKE ?)";
    $searchTerm = "%$search%";
    $params[] = $searchTerm;
    $params[] = $searchTerm;
    $params[] = $searchTerm;
    $params[] = $searchTerm;
    $params[] = $searchTerm;
}

if ($tahunLulus > 0) {
    $where .= " AND a.tahun_lulus = ?";
    $params[] = $tahunLulus;
}

if ($jurusan !== '') {
    $where .= " AND a.jurusan = ?";
    $params[] = $jurusan;
}

if ($statusUtama !== '') {
    $where .= " AND a.status_utama = ?";
    $params[] = $statusUtama;
}

// Count total
$countSql = "SELECT COUNT(*) FROM alumni a JOIN users u ON u.id = a.user_id $where";
$totalAlumni = $db->count($countSql, $params);
$totalPages = ceil($totalAlumni / $perPage);

// Fetch alumni records
$sql = "
    SELECT a.id, a.user_id, a.nama_lengkap, a.foto_profil, a.tahun_lulus, a.jurusan, 
           a.status_utama, a.nama_perusahaan, a.posisi, a.nama_pt, a.jurusan_pt, a.nama_usaha
    FROM alumni a JOIN users u ON u.id = a.user_id
    $where
    ORDER BY a.tahun_lulus DESC, a.nama_lengkap ASC
    LIMIT ? OFFSET ?
";
$fetchParams = array_merge($params, [$perPage, $offset]);
$alumniList = $db->select($sql, $fetchParams);

// Jurusan options from config or database
$jurusanOptions = $config['jurusans'] ?? [
    'Teknik Komputer dan Jaringan (TKJ)',
    'Multimedia (MM)',
    'Akuntansi dan Keuangan Lembaga (AKL)',
    'Otomatisasi dan Tata Kelola Perkantoran (OTKP)',
    'Bisnis Daring dan Pemasaran (BDP)',
    'Perhotelan dan Jasa Pariwisata (Pariwisata)',
];

// Helper to determine Jurusan badge class
function getJurusanStyle(string $j): array {
    if (str_contains($j, 'TKJ')) return ['class' => 'badge-tkj', 'short' => 'TKJ'];
    if (str_contains($j, 'MM') || str_contains($j, 'Multimedia')) return ['class' => 'badge-mm', 'short' => 'MM/DKV'];
    if (str_contains($j, 'AKL') || str_contains($j, 'Akuntansi')) return ['class' => 'badge-akl', 'short' => 'AKL'];
    if (str_contains($j, 'OTKP') || str_contains($j, 'Perkantoran')) return ['class' => 'badge-otkp', 'short' => 'OTKP'];
    if (str_contains($j, 'BDP') || str_contains($j, 'Pemasaran')) return ['class' => 'badge-bdp', 'short' => 'BDP'];
    if (str_contains($j, 'Pariwisata') || str_contains($j, 'Perhotelan')) return ['class' => 'badge-pariwisata', 'short' => 'Pariwisata'];
    return ['class' => 'bg-slate-100 text-slate-700 border-slate-200', 'short' => 'Alumni'];
}
?>
<?php require_once __DIR__ . '/../../templates/header.php'; ?>

<!-- Page Hero Header -->
<section class="bg-gradient-to-r from-slate-900 via-primary-950 to-slate-900 text-white py-12 lg:py-16 border-b border-slate-800 relative overflow-hidden">
    <div class="absolute inset-0 bg-[radial-gradient(#3b82f6_1px,transparent_1px)] [background-size:16px_16px] opacity-10"></div>
    <div class="relative max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex flex-col md:flex-row md:items-center justify-between gap-6">
            <div>
                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-extrabold bg-primary-500/20 text-primary-300 border border-primary-500/30 mb-3">
                    Database Resmi Alumni
                </span>
                <h1 class="text-3xl sm:text-4xl font-black tracking-tight text-white">Direktori Alumni</h1>
                <p class="text-sm text-slate-300 mt-2 max-w-xl">
                    Jejaring alumni SMK Pasundan 2 Bandung lintas angkatan dan kompetensi keahlian.
                </p>
            </div>
            <div class="flex items-center gap-3">
                <div class="bg-white/10 backdrop-blur-md rounded-2xl p-4 border border-white/15 text-center min-w-[120px]">
                    <div class="text-2xl sm:text-3xl font-black text-emerald-400"><?= number_format($totalAlumni) ?></div>
                    <div class="text-[11px] font-bold text-slate-300">Total Terdaftar</div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Filter & Search Bar -->
<section class="py-6 bg-white border-b border-slate-200/80 sticky top-20 z-30 shadow-soft">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <form method="GET" action="" class="flex flex-col lg:flex-row gap-3">
            <input type="hidden" name="view" value="<?= e($viewMode) ?>">

            <!-- Search Input -->
            <div class="flex-1 relative">
                <svg class="absolute left-4 top-1/2 -translate-y-1/2 w-4 h-4 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                </svg>
                <input type="text" name="q" value="<?= e($search) ?>" placeholder="Cari nama alumni, profesi, perusahaan, atau kampus..."
                       class="w-full pl-11 pr-4 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs sm:text-sm font-medium focus:ring-2 focus:ring-primary-500 focus:bg-white transition-all">
            </div>

            <!-- Filter Controls -->
            <div class="flex flex-wrap items-center gap-2">
                <!-- Jurusan Filter -->
                <select name="jurusan" class="px-3 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs font-semibold focus:ring-2 focus:ring-primary-500 focus:bg-white text-slate-700 max-w-[200px] truncate">
                    <option value="">Semua Jurusan</option>
                    <?php foreach ($jurusanOptions as $j): ?>
                        <option value="<?= e($j) ?>" <?= $jurusan === $j ? 'selected' : '' ?>><?= e($j) ?></option>
                    <?php endforeach; ?>
                </select>

                <!-- Tahun Lulus Filter -->
                <select name="tahun" class="px-3 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs font-semibold focus:ring-2 focus:ring-primary-500 focus:bg-white text-slate-700">
                    <option value="">Semua Angkatan</option>
                    <?php for ($y = date('Y'); $y >= 2012; $y--): ?>
                        <option value="<?= $y ?>" <?= $tahunLulus === $y ? 'selected' : '' ?>>Angkatan <?= $y ?></option>
                    <?php endfor; ?>
                </select>

                <!-- Status Filter -->
                <select name="status" class="px-3 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs font-semibold focus:ring-2 focus:ring-primary-500 focus:bg-white text-slate-700">
                    <option value="">Semua Status</option>
                    <option value="bekerja" <?= $statusUtama === 'bekerja' ? 'selected' : '' ?>>Bekerja</option>
                    <option value="kuliah" <?= $statusUtama === 'kuliah' ? 'selected' : '' ?>>Kuliah / Studi</option>
                    <option value="wirausaha" <?= $statusUtama === 'wirausaha' ? 'selected' : '' ?>>Wirausaha</option>
                    <option value="mencari_kerja" <?= $statusUtama === 'mencari_kerja' ? 'selected' : '' ?>>Mencari Kerja</option>
                </select>

                <!-- Filter Button -->
                <button type="submit" class="px-5 py-2.5 bg-primary-600 hover:bg-primary-700 text-white font-bold text-xs rounded-xl shadow-sm transition-all flex items-center gap-1.5">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M3 4a1 1 0 011-1h16a1 1 0 011 1v2.586a1 1 0 01-.293.707l-6.414 6.414a1 1 0 00-.293.707V17l-4 4v-6.586a1 1 0 00-.293-.707L3.293 7.293A1 1 0 013 6.586V4z"/></svg>
                    <span>Terapkan</span>
                </button>

                <?php if ($search !== '' || $tahunLulus || $jurusan !== '' || $statusUtama !== ''): ?>
                    <a href="<?= base_url('/alumni?view=' . $viewMode) ?>" class="px-3.5 py-2.5 text-slate-500 hover:text-slate-800 text-xs font-bold transition-colors">
                        Reset
                    </a>
                <?php endif; ?>

                <!-- View Mode Toggle (Grid vs Table) -->
                <?php
                $urlParams = $_GET;
                $urlGrid = '?' . http_build_query(array_merge($urlParams, ['view' => 'grid']));
                $urlTable = '?' . http_build_query(array_merge($urlParams, ['view' => 'table']));
                ?>
                <div class="flex items-center bg-slate-100 p-1 rounded-xl border border-slate-200 ml-auto">
                    <a href="<?= $urlGrid ?>" 
                       class="p-1.5 rounded-lg text-xs font-bold transition-all <?= $viewMode === 'grid' ? 'bg-white text-primary-700 shadow-sm' : 'text-slate-500 hover:text-slate-800' ?>"
                       title="Tampilan Grid Kartu">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zM14 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zM14 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z"/></svg>
                    </a>
                    <a href="<?= $urlTable ?>" 
                       class="p-1.5 rounded-lg text-xs font-bold transition-all <?= $viewMode === 'table' ? 'bg-white text-primary-700 shadow-sm' : 'text-slate-500 hover:text-slate-800' ?>"
                       title="Tampilan Tabel Ringkas">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 10h16M4 14h16M4 18h16"/></svg>
                    </a>
                </div>
            </div>
        </form>
    </div>
</section>

<!-- Content Section -->
<section class="py-10 bg-slate-50/60 min-h-screen">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">

        <!-- Result Stats -->
        <div class="flex items-center justify-between mb-6 text-xs text-slate-500 font-semibold">
            <div>
                Menemukan <span class="font-bold text-slate-800"><?= number_format($totalAlumni) ?></span> data alumni
                <?php if ($jurusan): ?> untuk jurusan <span class="font-bold text-primary-700">"<?= e($jurusan) ?>"</span><?php endif; ?>
                <?php if ($tahunLulus): ?> angkatan <span class="font-bold text-primary-700"><?= $tahunLulus ?></span><?php endif; ?>
            </div>
            <div>
                Halaman <?= $page ?> dari <?= max(1, $totalPages) ?>
            </div>
        </div>

        <?php if (empty($alumniList)): ?>
            <!-- Empty State -->
            <div class="text-center py-20 bg-white rounded-3xl border border-slate-200 p-8 shadow-sm">
                <div class="w-16 h-16 rounded-2xl bg-slate-100 text-slate-400 flex items-center justify-center mx-auto mb-4">
                    <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                </div>
                <h3 class="text-base font-extrabold text-slate-900">Data Alumni Tidak Ditemukan</h3>
                <p class="text-xs text-slate-500 mt-1 max-w-sm mx-auto">Coba gunakan kata kunci yang lebih umum atau sesuaikan filter jurusan dan tahun kelulusan.</p>
                <div class="mt-6">
                    <a href="<?= base_url('/alumni') ?>" class="px-5 py-2.5 rounded-full bg-primary-600 hover:bg-primary-700 text-white font-bold text-xs shadow-sm transition-colors">
                        Reset Semua Filter
                    </a>
                </div>
            </div>
        <?php else: ?>

            <?php if ($viewMode === 'table'): ?>
                <!-- ================= TABLE VIEW ================= -->
                <div class="bg-white rounded-3xl border border-slate-200/80 shadow-soft overflow-hidden">
                    <div class="overflow-x-auto">
                        <table class="w-full text-left text-xs text-slate-600">
                            <thead class="bg-slate-50/80 text-[11px] font-extrabold text-slate-500 uppercase tracking-wider border-b border-slate-200">
                                <tr>
                                    <th class="py-4 px-6">Alumni</th>
                                    <th class="py-4 px-6">Jurusan</th>
                                    <th class="py-4 px-6">Angkatan</th>
                                    <th class="py-4 px-6">Status Karir</th>
                                    <th class="py-4 px-6">Afiliasi / Tempat Kerja / Kuliah</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100 font-medium">
                                <?php foreach ($alumniList as $a): 
                                    $jInfo = getJurusanStyle($a['jurusan'] ?? '');
                                    $statusBadge = match($a['status_utama'] ?? '') {
                                        'bekerja' => '<span class="badge-status-bekerja px-2.5 py-0.5 rounded-full text-[10px] font-bold">Bekerja</span>',
                                        'kuliah' => '<span class="badge-status-kuliah px-2.5 py-0.5 rounded-full text-[10px] font-bold">Kuliah</span>',
                                        'wirausaha' => '<span class="badge-status-wirausaha px-2.5 py-0.5 rounded-full text-[10px] font-bold">Wirausaha</span>',
                                        default => '<span class="badge-status-mencari_kerja px-2.5 py-0.5 rounded-full text-[10px] font-bold">Mencari Kerja</span>',
                                    };
                                ?>
                                    <tr class="hover:bg-slate-50/60 transition-colors">
                                        <td class="py-3.5 px-6">
                                            <div class="flex items-center gap-3">
                                                <div class="w-9 h-9 rounded-xl bg-gradient-to-tr from-primary-600 to-primary-400 text-white font-bold text-xs flex items-center justify-center flex-shrink-0 shadow-sm">
                                                    <?= e(getInitials($a['nama_lengkap'])) ?>
                                                </div>
                                                <div>
                                                    <span class="font-extrabold text-slate-900 block"><?= e($a['nama_lengkap']) ?></span>
                                                </div>
                                            </div>
                                        </td>
                                        <td class="py-3.5 px-6">
                                            <span class="<?= $jInfo['class'] ?> text-[10px] font-bold px-2.5 py-0.5 rounded-full inline-block">
                                                <?= e($a['jurusan']) ?>
                                            </span>
                                        </td>
                                        <td class="py-3.5 px-6 font-extrabold text-slate-900">
                                            <?= e($a['tahun_lulus']) ?>
                                        </td>
                                        <td class="py-3.5 px-6">
                                            <?= $statusBadge ?>
                                        </td>
                                        <td class="py-3.5 px-6 text-slate-700">
                                            <?php if (!empty($a['nama_perusahaan'])): ?>
                                                <span class="font-semibold"><?= e($a['posisi'] ?? 'Staff') ?></span>
                                                <span class="text-slate-400"> di </span>
                                                <span class="font-bold text-slate-900"><?= e($a['nama_perusahaan']) ?></span>
                                            <?php elseif (!empty($a['nama_pt'])): ?>
                                                <span class="font-semibold">Mahasiswa</span>
                                                <span class="text-slate-400"> di </span>
                                                <span class="font-bold text-slate-900"><?= e($a['nama_pt']) ?></span>
                                            <?php elseif (!empty($a['nama_usaha'])): ?>
                                                <span class="font-semibold">Owner</span>
                                                <span class="text-slate-400"> - </span>
                                                <span class="font-bold text-slate-900"><?= e($a['nama_usaha']) ?></span>
                                            <?php else: ?>
                                                <span class="text-slate-400 italic">Belum diperbarui</span>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

            <?php else: ?>
                <!-- ================= GRID VIEW ================= -->
                <div class="grid sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-6">
                    <?php foreach ($alumniList as $a): 
                        $jInfo = getJurusanStyle($a['jurusan'] ?? '');
                        $statusBadge = match($a['status_utama'] ?? '') {
                            'bekerja' => '<span class="badge-status-bekerja px-2.5 py-0.5 rounded-full text-[10px] font-bold">Bekerja</span>',
                            'kuliah' => '<span class="badge-status-kuliah px-2.5 py-0.5 rounded-full text-[10px] font-bold">Kuliah</span>',
                            'wirausaha' => '<span class="badge-status-wirausaha px-2.5 py-0.5 rounded-full text-[10px] font-bold">Wirausaha</span>',
                            default => '<span class="badge-status-mencari_kerja px-2.5 py-0.5 rounded-full text-[10px] font-bold">Mencari Kerja</span>',
                        };
                    ?>
                        <div class="bg-white rounded-3xl border border-slate-200/80 hover:border-primary-400 hover:shadow-xl transition-all duration-300 p-6 flex flex-col justify-between group hover:-translate-y-1">
                            <div>
                                <!-- Top: Status & Angkatan Badge -->
                                <div class="flex items-center justify-between gap-2 mb-4">
                                    <span class="text-[10px] font-extrabold text-slate-500 bg-slate-100 px-2.5 py-0.5 rounded-full">
                                        Lulus <?= e($a['tahun_lulus']) ?>
                                    </span>
                                    <?= $statusBadge ?>
                                </div>

                                <!-- Avatar -->
                                <div class="flex justify-center mb-4">
                                    <?php if (!empty($a['foto_profil'])): ?>
                                        <img src="<?= base_url('/uploads/avatars/' . e($a['foto_profil'])) ?>" 
                                             alt="<?= e($a['nama_lengkap']) ?>"
                                             class="w-20 h-20 rounded-2xl object-cover ring-4 ring-slate-100 group-hover:ring-primary-200 transition-all shadow-sm">
                                    <?php else: ?>
                                        <div class="w-20 h-20 rounded-2xl bg-gradient-to-tr from-primary-600 via-primary-500 to-sky-400 text-white font-extrabold text-xl flex items-center justify-center ring-4 ring-slate-100 group-hover:ring-primary-200 transition-all shadow-sm">
                                            <?= e(getInitials($a['nama_lengkap'])) ?>
                                        </div>
                                    <?php endif; ?>
                                </div>

                                <!-- Alumni Name -->
                                <h3 class="font-black text-slate-900 text-base text-center group-hover:text-primary-600 transition-colors line-clamp-1">
                                    <?= e($a['nama_lengkap']) ?>
                                </h3>

                                <!-- Jurusan Badge -->
                                <div class="text-center mt-1.5">
                                    <span class="<?= $jInfo['class'] ?> text-[10px] font-bold px-2.5 py-0.5 rounded-full inline-block max-w-[200px] truncate">
                                        <?= e($a['jurusan']) ?>
                                    </span>
                                </div>

                                <!-- Career / Workplace Info -->
                                <div class="mt-4 pt-3 border-t border-slate-100 text-center text-xs">
                                    <?php if (!empty($a['nama_perusahaan'])): ?>
                                        <div class="font-semibold text-slate-800 truncate"><?= e($a['posisi'] ?? 'Staff') ?></div>
                                        <div class="text-[11px] text-slate-500 truncate font-medium"><?= e($a['nama_perusahaan']) ?></div>
                                    <?php elseif (!empty($a['nama_pt'])): ?>
                                        <div class="font-semibold text-slate-800 truncate">Mahasiswa</div>
                                        <div class="text-[11px] text-slate-500 truncate font-medium"><?= e($a['nama_pt']) ?></div>
                                    <?php elseif (!empty($a['nama_usaha'])): ?>
                                        <div class="font-semibold text-slate-800 truncate">Wirausaha</div>
                                        <div class="text-[11px] text-slate-500 truncate font-medium"><?= e($a['nama_usaha']) ?></div>
                                    <?php else: ?>
                                        <div class="text-slate-400 italic text-[11px]">Belum memperbarui profil karir</div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <!-- Pagination -->
            <?php if ($totalPages > 1): ?>
                <div class="mt-12 flex justify-center">
                    <nav class="inline-flex items-center gap-1.5 bg-white p-2 rounded-2xl border border-slate-200 shadow-soft">
                        <?php
                        $queryParams = $_GET;
                        // Prev Page
                        if ($page > 1):
                        ?>
                            <a href="?<?= http_build_query(array_merge($queryParams, ['page' => $page - 1])) ?>"
                               class="p-2 rounded-xl text-slate-600 hover:bg-slate-100 transition-colors">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M15 19l-7-7 7-7"/></svg>
                            </a>
                        <?php endif; ?>

                        <?php
                        $start = max(1, $page - 2);
                        $end = min($totalPages, $page + 2);
                        for ($i = $start; $i <= $end; $i++):
                        ?>
                            <a href="?<?= http_build_query(array_merge($queryParams, ['page' => $i])) ?>"
                               class="w-8 h-8 rounded-xl flex items-center justify-center text-xs font-bold transition-all <?= $i === $page ? 'bg-primary-600 text-white shadow-sm' : 'text-slate-600 hover:bg-slate-100' ?>">
                                <?= $i ?>
                            </a>
                        <?php endfor; ?>

                        <?php if ($page < $totalPages): ?>
                            <a href="?<?= http_build_query(array_merge($queryParams, ['page' => $page + 1])) ?>"
                               class="p-2 rounded-xl text-slate-600 hover:bg-slate-100 transition-colors">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M9 5l7 7-7 7"/></svg>
                            </a>
                        <?php endif; ?>
                    </nav>
                </div>
            <?php endif; ?>

        <?php endif; ?>
    </div>
</section>

<?php require_once __DIR__ . '/../../templates/footer.php'; ?>
