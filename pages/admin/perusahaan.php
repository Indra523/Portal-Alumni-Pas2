<?php

requireRole('admin');
require_once __DIR__ . '/../../lib/admin_perusahaan.php';

$db = db();
$indexPath = '/admin/perusahaan';
$filters = adminCompanyFilters($_GET);
$status = $filters['status'] ?? 'all';
$search = $filters['q'] ?? '';
$bidang = $filters['bidang'] ?? '';

$from = " FROM perusahaan p JOIN users u ON u.id = p.user_id ";
$where = "WHERE u.role = 'perusahaan'";
$params = [];
if ($bidang !== '') {
    $where .= ' AND p.bidang_usaha = ?';
    $params[] = $bidang;
}
if ($search !== '') {
    $binding = '%' . strtr($search, ['=' => '==', '%' => '=%', '_' => '=_']) . '%';
    $where .= " AND (p.nama_perusahaan LIKE ? ESCAPE '=' OR p.bidang_usaha LIKE ? ESCAPE '=' OR p.contact_person LIKE ? ESCAPE '=' OR u.email LIKE ? ESCAPE '=' OR p.email LIKE ? ESCAPE '=')";
    array_push($params, $binding, $binding, $binding, $binding, $binding);
}

$filteredFrom = $from . $where;
$selection = $filteredFrom . ($status !== 'all' ? ' AND u.status = ?' : '');
$selectedParams = $status !== 'all' ? array_merge($params, [$status]) : $params;

if (($_GET['export'] ?? '') === 'csv') {
    $records = $db->select(
        'SELECT p.id, p.nama_perusahaan, p.bidang_usaha, p.contact_person, p.no_telp, p.email AS company_email,
                u.email AS login_email, p.website, p.alamat, u.status, p.created_at' .
        $selection . ' ORDER BY p.created_at DESC, p.id DESC',
        $selectedParams
    );
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="mitra_perusahaan_smk_pasundan2_' . date('Y-m-d') . '.csv"');
    header('Cache-Control: no-store');
    $output = fopen('php://output', 'wb');
    fwrite($output, "\xEF\xBB\xBF");
    fputcsv($output, [
        'ID', 'Nama Perusahaan', 'Bidang Usaha', 'Contact Person', 'No Telepon', 'Email Resmi',
        'Email Login', 'Website', 'Alamat', 'Status Akun', 'Tanggal Terdaftar',
    ], ',', '"', '');
    foreach ($records as $row) {
        $row['status'] = ADMIN_COMPANY_STATES[$row['status']] ?? $row['status'];
        $cells = array_map(static function ($value) {
            if (is_string($value) && preg_match('/\A(?:[\t\r\n]|[\p{Z}\p{C}]*[=+@\-])/u', $value)) {
                return "'" . $value;
            }
            return $value ?? '-';
        }, array_values($row));
        fputcsv($output, $cells, ',', '"', '');
    }
    fclose($output);
    exit;
}

$totalByStatus = array_fill_keys(array_keys(ADMIN_COMPANY_STATES), 0);
foreach ($db->select('SELECT u.status, COUNT(*) AS total' . $filteredFrom . ' GROUP BY u.status', $params) as $agg) {
    if (isset($totalByStatus[$agg['status']])) {
        $totalByStatus[$agg['status']] = (int) $agg['total'];
    }
}
$total = $status === 'all' ? array_sum($totalByStatus) : $totalByStatus[$status];
$listUrl = adminCompanyUrl($indexPath, $filters);
$pagination = paginate($total, 15, $listUrl);
$returnFilters = $filters + ($pagination->current_page > 1 ? ['page' => $pagination->current_page] : []);

$companies = $db->select(
    "SELECT p.id, p.nama_perusahaan, p.bidang_usaha, p.logo, p.website, p.contact_person,
            p.no_telp, p.email AS company_email, p.created_at, u.email AS login_email, u.status AS user_status,
            (SELECT COUNT(*) FROM lowongan lo WHERE lo.perusahaan_id = p.id) AS total_jobs,
            (SELECT COUNT(*) FROM lowongan lo WHERE lo.perusahaan_id = p.id AND lo.status = 'active') AS active_jobs" .
    $selection .
    " ORDER BY p.created_at DESC, p.id DESC LIMIT {$pagination->per_page} OFFSET {$pagination->offset}",
    $selectedParams
);
$sectors = $db->select("SELECT DISTINCT bidang_usaha FROM perusahaan WHERE bidang_usaha IS NOT NULL AND bidang_usaha <> '' ORDER BY bidang_usaha");

$pageTitle = 'Mitra Perusahaan';
$pageSubtitle = 'Verifikasi mitra BKK, kelola profil industri, dan pantau lowongan aktif.';
?>
<?php require __DIR__ . '/../../templates/header.php'; ?>
<?php require __DIR__ . '/../../templates/sidebar.php'; ?>

<div class="admin-alumni">
    <section class="alumni-admin-list" aria-labelledby="partner-list-title">
        <div class="alumni-admin-intro">
            <div>
                <h2 id="partner-list-title">Daftar Mitra Perusahaan</h2>
                <p><?= number_format($total, 0, ',', '.') ?> perusahaan<?= $filters ? ' sesuai filter' : ' terdaftar' ?></p>
            </div>
            <div class="alumni-admin-actions">
                <a class="alumni-admin-button" href="<?= e(adminCompanyUrl($indexPath, $filters + ['export' => 'csv'])) ?>">Unduh CSV <span aria-hidden="true">↓</span></a>
                <a class="alumni-admin-button is-primary" href="<?= e(adminCompanyUrl('/admin/perusahaan/tambah', $returnFilters)) ?>"><span aria-hidden="true">+</span> Tambah Perusahaan</a>
            </div>
        </div>

        <div class="alumni-admin-toolbar">
            <nav class="alumni-admin-tabs" aria-label="Status akun perusahaan">
                <?php foreach (['all' => 'Semua'] + ADMIN_COMPANY_STATES as $value => $label): ?>
                    <?php $tabFilters = ($value === 'all' ? [] : ['status' => $value]) + array_diff_key($filters, ['status' => true]); ?>
                    <a href="<?= e(adminCompanyUrl($indexPath, $tabFilters)) ?>"<?= $status === $value ? ' aria-current="page"' : '' ?>>
                        <?= e($label) ?> <span><?= number_format($value === 'all' ? array_sum($totalByStatus) : $totalByStatus[$value], 0, ',', '.') ?></span>
                    </a>
                <?php endforeach; ?>
            </nav>

            <form action="<?= e(base_url($indexPath)) ?>" method="get" class="alumni-admin-filter is-partner-filter" role="search" aria-label="Cari dan saring mitra perusahaan">
                <?php if ($status !== 'all'): ?><input type="hidden" name="status" value="<?= e($status) ?>"><?php endif; ?>
                <div>
                    <label for="partner-search">Cari perusahaan</label>
                    <input type="search" id="partner-search" name="q" maxlength="120" value="<?= e($search) ?>" placeholder="Nama perusahaan, bidang usaha, PIC, atau email">
                </div>
                <div>
                    <label for="partner-sector-filter">Bidang usaha</label>
                    <select id="partner-sector-filter" name="bidang">
                        <option value="">Semua bidang usaha</option>
                        <?php foreach ($sectors as $sector): ?>
                            <option value="<?= e($sector['bidang_usaha']) ?>"<?= $bidang === $sector['bidang_usaha'] ? ' selected' : '' ?>><?= e($sector['bidang_usaha']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="alumni-admin-actions">
                    <button type="submit" class="alumni-admin-button is-primary">Terapkan</button>
                    <?php if ($filters): ?><a class="alumni-admin-link" href="<?= e(base_url($indexPath)) ?>">Reset</a><?php endif; ?>
                </div>
            </form>
        </div>

        <?php if (!$companies): ?>
            <div class="alumni-admin-empty">
                <h3><?= $status === 'pending' && $search === '' && $bidang === '' ? 'Tidak ada pendaftaran mitra yang menunggu' : 'Tidak ada mitra perusahaan yang ditemukan' ?></h3>
                <?php if ($filters): ?><a class="alumni-admin-link" href="<?= e(base_url($indexPath)) ?>">Lihat Semua Mitra</a><?php endif; ?>
            </div>
        <?php else: ?>
            <div class="alumni-admin-table-wrap" role="region" aria-labelledby="partner-list-title" tabindex="0">
                <table class="alumni-admin-table is-partner-table" role="table">
                    <thead role="rowgroup"><tr role="row">
                        <th scope="col" role="columnheader">Perusahaan</th>
                        <th scope="col" role="columnheader">Bidang Usaha</th>
                        <th scope="col" role="columnheader">PIC &amp; Kontak</th>
                        <th scope="col" role="columnheader">Lowongan</th>
                        <th scope="col" role="columnheader">Status</th>
                        <th scope="col" role="columnheader">Aksi</th>
                    </tr></thead>
                    <tbody role="rowgroup">
                        <?php foreach ($companies as $company): ?>
                            <?php
                            $accountStatus = (string) $company['user_status'];
                            $pending = $accountStatus === 'pending';
                            $logoUrl = adminCompanyLogo($company['logo'] ?? null);
                            $detailUrl = adminCompanyUrl('/admin/perusahaan/detail', ['id' => (int) $company['id']] + $returnFilters);
                            $editUrl = adminCompanyUrl('/admin/perusahaan/edit', ['id' => (int) $company['id']] + $returnFilters);
                            $displayEmail = trim((string) ($company['company_email'] ?: $company['login_email']));
                            $subParts = array_filter([
                                !empty($company['website']) ? preg_replace('~^https?://~i', '', (string) $company['website']) : '',
                                !empty($company['created_at']) ? 'Terdaftar ' . format_date((string) $company['created_at'], 'j M Y') : '',
                            ]);
                            ?>
                            <tr role="row">
                                <th scope="row" role="rowheader" class="alumni-admin-identity">
                                    <div>
                                        <span class="alumni-admin-avatar" aria-hidden="true">
                                            <?php if ($logoUrl): ?><img src="<?= e($logoUrl) ?>" alt="" width="36" height="36" loading="lazy">
                                            <?php else: ?><?= e(getInitials((string) $company['nama_perusahaan'])) ?><?php endif; ?>
                                        </span>
                                        <div class="alumni-admin-id-text">
                                            <a class="alumni-admin-name-link" href="<?= e($detailUrl) ?>"><?= e((string) $company['nama_perusahaan']) ?></a>
                                            <?php if ($subParts): ?>
                                                <span class="alumni-admin-submeta"><?= e(implode(' · ', $subParts)) ?></span>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </th>
                                <td role="cell" class="alumni-admin-program">
                                    <span><?= e((string) ($company['bidang_usaha'] ?: '-')) ?></span>
                                </td>
                                <td role="cell" class="alumni-admin-career">
                                    <span><?= e((string) ($company['contact_person'] ?: 'Belum diisi')) ?></span>
                                    <span class="alumni-admin-submeta">
                                        <?= e($displayEmail ?: '-') ?><?= !empty($company['no_telp']) ? ' · ' . e((string) $company['no_telp']) : '' ?>
                                    </span>
                                </td>
                                <td role="cell" class="alumni-admin-jobs">
                                    <span><?= number_format((int) $company['active_jobs'], 0, ',', '.') ?> lowongan aktif</span>
                                    <span class="alumni-admin-submeta">Dari <?= number_format((int) $company['total_jobs'], 0, ',', '.') ?> total</span>
                                </td>
                                <td role="cell" class="alumni-admin-status">
                                    <span class="alumni-admin-badge" data-status="<?= e($accountStatus) ?>"><?= e(ADMIN_COMPANY_STATES[$accountStatus] ?? 'Nonaktif') ?></span>
                                </td>
                                <td role="cell" class="alumni-admin-row-action">
                                    <div class="alumni-admin-row-actions">
                                        <a class="alumni-admin-link<?= $pending ? ' is-review' : '' ?>" href="<?= e($detailUrl) ?>">
                                            <?= $pending ? 'Tinjau' : 'Lihat' ?><span class="sr-only"> <?= e((string) $company['nama_perusahaan']) ?></span>
                                        </a>
                                        <a class="alumni-admin-button alumni-row-edit-btn" href="<?= e($editUrl) ?>">
                                            Edit<span class="sr-only"> <?= e((string) $company['nama_perusahaan']) ?></span>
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
                    <nav class="alumni-admin-actions" aria-label="Halaman daftar mitra perusahaan">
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
