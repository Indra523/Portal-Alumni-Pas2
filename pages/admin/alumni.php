<?php

requireRole('admin');
require_once __DIR__ . '/../../lib/admin_alumni.php';

$db = db();
$indexPath = '/admin/alumni';
$filters = adminAlumniFilters($_GET);
$status = $filters['status'] ?? 'all';
$search = $filters['q'] ?? '';
$jurusan = $filters['jurusan'] ?? '';
$tahun = $filters['tahun'] ?? '';
$karier = $filters['karier'] ?? '';
$from = " FROM alumni a JOIN users u ON u.id = a.user_id ";
$where = "WHERE u.role = 'alumni'";
$params = [];
if ($jurusan !== '') {
    $where .= ' AND a.jurusan = ?';
    $params[] = $jurusan;
}
if ($tahun !== '') {
    $where .= ' AND a.tahun_lulus = ?';
    $params[] = $tahun;
}
if ($karier !== '') {
    $where .= ' AND a.status_utama = ?';
    $params[] = $karier;
}
if ($search !== '') {
    $binding = '%' . strtr($search, ['=' => '==', '%' => '=%', '_' => '=_']) . '%';
    $where .= " AND (a.nama_lengkap LIKE ? ESCAPE '=' OR a.nisn LIKE ? ESCAPE '=' OR u.email LIKE ? ESCAPE '=' OR a.nama_perusahaan LIKE ? ESCAPE '=' OR a.nama_pt LIKE ? ESCAPE '=' OR a.nama_usaha LIKE ? ESCAPE '=')";
    array_push($params, $binding, $binding, $binding, $binding, $binding, $binding);
}

$filteredFrom = $from . $where;
$selection = $filteredFrom . ($status !== 'all' ? ' AND u.status = ?' : '');
$selectedParams = $status !== 'all' ? array_merge($params, [$status]) : $params;

if (($_GET['export'] ?? '') === 'csv') {
    $records = $db->select(
        'SELECT a.id, a.nisn, a.nik, a.nama_lengkap, a.jenis_kelamin, a.tahun_lulus, a.jurusan,
                a.no_hp, a.alamat, a.status_utama, a.nama_perusahaan, a.posisi, a.nama_pt, a.nama_usaha,
                u.email, u.status, u.created_at' . $selection . ' ORDER BY a.tahun_lulus DESC, a.nama_lengkap, a.id',
        $selectedParams
    );
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="data_alumni_smk_pasundan2_' . date('Y-m-d') . '.csv"');
    header('Cache-Control: no-store');
    $output = fopen('php://output', 'wb');
    fwrite($output, "\xEF\xBB\xBF");
    fputcsv($output, [
        'ID', 'NISN', 'NIK', 'Nama Lengkap', 'L/P', 'Tahun Lulus', 'Jurusan', 'No HP', 'Alamat', 'Status Karier',
        'Perusahaan', 'Posisi', 'Kampus PT', 'Usaha', 'Email', 'Status Akun', 'Tanggal Registrasi',
    ], ',', '"', '');
    foreach ($records as $record) {
        $values = array_map(static function ($value) {
            if (is_string($value) && preg_match('/\A(?:[\t\r\n]|[\p{Z}\p{C}]*[=+@\-])/u', $value)) {
                return "'" . $value;
            }
            return $value ?? '-';
        }, array_values($record));
        fputcsv($output, $values, ',', '"', '');
    }
    fclose($output);
    exit;
}

$totalByStatus = array_fill_keys(array_keys(ADMIN_ALUMNI_ACCOUNT_STATES), 0);
foreach ($db->select('SELECT u.status, COUNT(*) AS total' . $filteredFrom . ' GROUP BY u.status', $params) as $aggregate) {
    $totalByStatus[$aggregate['status']] = (int) $aggregate['total'];
}
$total = $status === 'all' ? array_sum($totalByStatus) : $totalByStatus[$status];
$listUrl = adminAlumniUrl($indexPath, $filters);
$pagination = paginate($total, 15, $listUrl);
$returnFilters = $filters + ($pagination->current_page > 1 ? ['page' => $pagination->current_page] : []);
$alumniList = $db->select(
    'SELECT a.id, a.nama_lengkap, a.nisn, a.no_hp, a.foto_profil, a.jurusan, a.tahun_lulus,
            a.status_utama, a.nama_perusahaan, a.posisi, a.nama_pt, a.jurusan_pt,
            a.nama_usaha, a.bidang_usaha, a.is_public, u.email, u.status AS user_status' .
    $selection . " ORDER BY u.created_at DESC, a.id DESC LIMIT {$pagination->per_page} OFFSET {$pagination->offset}",
    $selectedParams
);
$programs = $db->select("SELECT DISTINCT jurusan FROM alumni WHERE jurusan IS NOT NULL AND jurusan <> '' ORDER BY jurusan");
$years = $db->select("SELECT DISTINCT tahun_lulus FROM alumni WHERE tahun_lulus IS NOT NULL ORDER BY tahun_lulus DESC");

$pageTitle = 'Kelola Alumni';
$pageSubtitle = 'Verifikasi pendaftaran, lengkapi biodata, dan kelola akun lulusan.';
?>
<?php require __DIR__ . '/../../templates/header.php'; ?>
<?php require __DIR__ . '/../../templates/sidebar.php'; ?>

<div class="admin-alumni">
    <section class="alumni-admin-list" aria-labelledby="alumni-list-title">
        <div class="alumni-admin-intro">
            <div>
                <h2 id="alumni-list-title">Daftar Alumni</h2>
                <p><?= number_format($total, 0, ',', '.') ?> alumni<?= $filters ? ' sesuai filter' : ' terdaftar' ?></p>
            </div>
            <div class="alumni-admin-actions">
                <a class="alumni-admin-button" href="<?= e(adminAlumniUrl($indexPath, $filters + ['export' => 'csv'])) ?>">Unduh CSV <span aria-hidden="true">↓</span></a>
                <a class="alumni-admin-button is-primary" href="<?= e(adminAlumniUrl('/admin/alumni/tambah', $returnFilters)) ?>"><span aria-hidden="true">+</span> Tambah Alumni</a>
            </div>
        </div>

        <div class="alumni-admin-toolbar">
            <nav class="alumni-admin-tabs" aria-label="Status akun alumni">
                <?php foreach (['all' => 'Semua'] + ADMIN_ALUMNI_ACCOUNT_STATES as $value => $label): ?>
                    <?php $tabFilters = ($value === 'all' ? [] : ['status' => $value]) + array_diff_key($filters, ['status' => true]); ?>
                    <a href="<?= e(adminAlumniUrl($indexPath, $tabFilters)) ?>"<?= $status === $value ? ' aria-current="page"' : '' ?>>
                        <?= e($label) ?> <span><?= number_format($value === 'all' ? array_sum($totalByStatus) : $totalByStatus[$value], 0, ',', '.') ?></span>
                    </a>
                <?php endforeach; ?>
            </nav>

            <form action="<?= e(base_url($indexPath)) ?>" method="get" class="alumni-admin-filter" role="search" aria-label="Cari dan saring alumni">
                <?php if ($status !== 'all'): ?><input type="hidden" name="status" value="<?= e($status) ?>"><?php endif; ?>
                <div>
                    <label for="alumni-search">Cari alumni</label>
                    <input type="search" id="alumni-search" name="q" maxlength="120" value="<?= e($search) ?>" placeholder="Nama, NISN, email, atau perusahaan">
                </div>
                <div>
                    <label for="alumni-program">Jurusan</label>
                    <select id="alumni-program" name="jurusan">
                        <option value="">Semua jurusan</option>
                        <?php foreach ($programs as $program): ?>
                            <option value="<?= e($program['jurusan']) ?>"<?= $jurusan === $program['jurusan'] ? ' selected' : '' ?>><?= e($program['jurusan']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label for="alumni-year">Tahun lulus</label>
                    <select id="alumni-year" name="tahun">
                        <option value="">Semua tahun</option>
                        <?php foreach ($years as $year): ?>
                            <option value="<?= (int) $year['tahun_lulus'] ?>"<?= $tahun === (string) $year['tahun_lulus'] ? ' selected' : '' ?>><?= (int) $year['tahun_lulus'] ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label for="alumni-career">Status karier</label>
                    <select id="alumni-career" name="karier">
                        <option value="">Semua karier</option>
                        <?php foreach (ADMIN_ALUMNI_CAREER_STATES as $cKey => $cLabel): ?>
                            <option value="<?= e($cKey) ?>"<?= $karier === $cKey ? ' selected' : '' ?>><?= e($cLabel) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="alumni-admin-actions">
                    <button type="submit" class="alumni-admin-button is-primary">Terapkan</button>
                    <?php if ($filters): ?><a class="alumni-admin-link" href="<?= e(base_url($indexPath)) ?>">Reset</a><?php endif; ?>
                </div>
            </form>
        </div>

        <?php if (!$alumniList): ?>
            <div class="alumni-admin-empty">
                <h3><?= $status === 'pending' && $search === '' && $jurusan === '' && $tahun === '' && $karier === '' ? 'Tidak ada pendaftaran yang menunggu' : 'Tidak ada alumni yang ditemukan' ?></h3>
                <?php if ($filters): ?><a class="alumni-admin-link" href="<?= e(base_url($indexPath)) ?>">Lihat Semua Alumni</a><?php endif; ?>
            </div>
        <?php else: ?>
            <div class="alumni-admin-table-wrap" role="region" aria-labelledby="alumni-list-title" tabindex="0">
                <table class="alumni-admin-table" role="table">
                    <thead role="rowgroup"><tr role="row">
                        <th scope="col" role="columnheader">Alumni</th>
                        <th scope="col" role="columnheader">Jurusan &amp; Angkatan</th>
                        <th scope="col" role="columnheader">Karier &amp; Instansi</th>
                        <th scope="col" role="columnheader">Status &amp; Visibilitas</th>
                        <th scope="col" role="columnheader">Aksi</th>
                    </tr></thead>
                    <tbody role="rowgroup">
                        <?php foreach ($alumniList as $person): ?>
                            <?php
                            $accountStatus = (string) $person['user_status'];
                            $pending = $accountStatus === 'pending';
                            $avatar = adminAlumniAvatar($person['foto_profil'] ?? null);
                            $profileUrl = adminAlumniUrl('/admin/alumni/detail', ['id' => (int) $person['id']] + $returnFilters);
                            $editUrl = adminAlumniUrl('/admin/alumni/edit', ['id' => (int) $person['id']] + $returnFilters);
                            $careerInfo = adminAlumniCareerSummary($person);
                            $metaParts = array_filter([
                                trim((string) ($person['email'] ?? '')),
                                !empty($person['nisn']) ? 'NISN ' . trim((string) $person['nisn']) : '',
                            ]);
                            ?>
                            <tr role="row">
                                <th scope="row" role="rowheader" class="alumni-admin-identity">
                                    <div>
                                        <span class="alumni-admin-avatar" aria-hidden="true">
                                            <?php if ($avatar): ?><img src="<?= e($avatar) ?>" alt="" width="36" height="36" loading="lazy">
                                            <?php else: ?><?= e(getInitials((string) $person['nama_lengkap'])) ?><?php endif; ?>
                                        </span>
                                        <div class="alumni-admin-id-text">
                                            <a class="alumni-admin-name-link" href="<?= e($profileUrl) ?>"><?= e((string) $person['nama_lengkap']) ?></a>
                                            <?php if ($metaParts): ?>
                                                <span class="alumni-admin-submeta"><?= e(implode(' · ', $metaParts)) ?></span>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </th>
                                <td role="cell" class="alumni-admin-program">
                                    <span><?= e((string) ($person['jurusan'] ?: '-')) ?></span>
                                    <span class="alumni-admin-muted">
                                        Lulus <?= e((string) ($person['tahun_lulus'] ?: '-')) ?>
                                        <?= !empty($person['no_hp']) ? ' · ' . e((string) $person['no_hp']) : '' ?>
                                    </span>
                                </td>
                                <td role="cell" class="alumni-admin-career">
                                    <span class="alumni-career-pill tone-<?= e($careerInfo['tone']) ?>"><?= e($careerInfo['label']) ?></span>
                                    <?php if ($careerInfo['detail'] !== ''): ?>
                                        <span class="alumni-admin-submeta"><?= e($careerInfo['detail']) ?></span>
                                    <?php endif; ?>
                                </td>
                                <td role="cell" class="alumni-admin-status">
                                    <div class="alumni-admin-status-stack">
                                        <span class="alumni-admin-badge" data-status="<?= e($accountStatus) ?>"><?= e(ADMIN_ALUMNI_ACCOUNT_STATES[$accountStatus] ?? 'Nonaktif') ?></span>
                                        <span class="alumni-admin-vis"><?= !empty($person['is_public']) ? 'Publik' : 'Privat' ?></span>
                                    </div>
                                </td>
                                <td role="cell" class="alumni-admin-row-action">
                                    <div class="alumni-admin-row-actions">
                                        <a class="alumni-admin-link<?= $pending ? ' is-review' : '' ?>" href="<?= e($profileUrl) ?>">
                                            <?= $pending ? 'Tinjau' : 'Lihat' ?><span class="sr-only"> <?= e((string) $person['nama_lengkap']) ?></span>
                                        </a>
                                        <a class="alumni-admin-button alumni-row-edit-btn" href="<?= e($editUrl) ?>">
                                            Edit<span class="sr-only"> <?= e((string) $person['nama_lengkap']) ?></span>
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <div class="alumni-admin-pages">
                <p><?= e($pagination->info()) ?></p>
                <?php if ($pagination->total_pages > 1): ?>
                    <nav class="alumni-admin-actions" aria-label="Halaman daftar alumni">
                        <?php if ($pagination->current_page > 1): ?><a class="alumni-admin-link" rel="prev" href="<?= e($pagination->url($pagination->current_page - 1)) ?>">Sebelumnya</a><?php endif; ?>
                        <?php if ($pagination->current_page < $pagination->total_pages): ?><a class="alumni-admin-link" rel="next" href="<?= e($pagination->url($pagination->current_page + 1)) ?>">Berikutnya</a><?php endif; ?>
                    </nav>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </section>
</div>

<?php require __DIR__ . '/../../templates/footer_sidebar.php'; ?>
</main>
</body>
</html>
