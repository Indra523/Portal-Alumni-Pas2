<?php

requireRole('admin');
require_once __DIR__ . '/../../lib/admin_jobs.php';
require_once __DIR__ . '/../../lib/admin_perusahaan.php';
require_once __DIR__ . '/../../lib/jobs.php';

$db = db();
$indexPath = '/admin/lowongan';
$filters = adminJobFilters($_GET);
$statusFilter = $filters['status'] ?? 'all';
$search = $filters['q'] ?? '';
$tipeFilter = $filters['tipe'] ?? '';
$perusahaanFilter = $filters['perusahaan'] ?? '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrfVerify();
    $action = $_POST['action'] ?? '';
    $id = filter_var($_POST['id'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    $redirectTarget = adminJobUrl($indexPath, $filters);

    if ($id) {
        if ($action === 'activate') {
            $db->update("UPDATE lowongan SET status = 'active', updated_at = NOW() WHERE id = ?", [$id]);
            logActivity(getUserId(), 'activate_lowongan', "Activated lowongan ID: $id");
            setFlash('success', 'Lowongan berhasil dibuka kembali.');
        } elseif ($action === 'close') {
            $db->update("UPDATE lowongan SET status = 'closed', updated_at = NOW() WHERE id = ?", [$id]);
            logActivity(getUserId(), 'close_lowongan', "Closed lowongan ID: $id");
            setFlash('success', 'Lowongan berhasil ditutup.');
        } elseif ($action === 'delete') {
            $jobRow = $db->selectOne("SELECT gambar FROM lowongan WHERE id = ?", [$id]);
            $removed = $db->delete(
                "DELETE lo FROM lowongan lo LEFT JOIN lamaran l ON l.lowongan_id = lo.id
                 WHERE lo.id = ? AND l.id IS NULL",
                [$id]
            );
            if (!$removed) {
                setFlash('warning', 'Lowongan memiliki riwayat lamaran sehingga tidak bisa dihapus. Gunakan Tutup untuk menghentikan pendaftaran.');
            } else {
                jobDeletePoster($jobRow['gambar'] ?? null);
                logActivity(getUserId(), 'delete_lowongan', "Deleted lowongan ID: $id");
                setFlash('success', 'Lowongan berhasil dihapus.');
            }
        }
    }
    header('Location: ' . $redirectTarget, true, 303);
    exit;
}

$from = " FROM lowongan l LEFT JOIN perusahaan p ON l.perusahaan_id = p.id ";
$where = "WHERE 1=1";
$params = [];

if ($tipeFilter !== '') {
    $where .= ' AND l.tipe_kerja = ?';
    $params[] = $tipeFilter;
}
if ($perusahaanFilter === 'bkk') {
    $where .= ' AND l.perusahaan_id IS NULL';
} elseif ($perusahaanFilter !== '') {
    $where .= ' AND l.perusahaan_id = ?';
    $params[] = (int) $perusahaanFilter;
}
if ($search !== '') {
    $binding = '%' . strtr($search, ['=' => '==', '%' => '=%', '_' => '=_']) . '%';
    $where .= " AND (l.judul LIKE ? ESCAPE '=' OR l.posisi LIKE ? ESCAPE '=' OR l.lokasi LIKE ? ESCAPE '=' OR COALESCE(p.nama_perusahaan, 'BKK SMK Pasundan 2 Bandung') LIKE ? ESCAPE '=')";
    array_push($params, $binding, $binding, $binding, $binding);
}

$filteredFrom = $from . $where;
$statusClause = match ($statusFilter) {
    'buka' => " AND l.status = 'active'",
    'tutup' => " AND l.status = 'closed'",
    default => '',
};
$selection = $filteredFrom . $statusClause;

if (($_GET['export'] ?? '') === 'csv') {
    $records = $db->select(
        "SELECT l.id, l.judul, l.posisi, COALESCE(p.nama_perusahaan, 'BKK SMK Pasundan 2 Bandung') AS penerbit,
                l.lokasi, l.tipe_kerja, l.gaji_min, l.gaji_max, l.deadline, l.views,
                (SELECT COUNT(*) FROM lamaran lm WHERE lm.lowongan_id = l.id) AS total_lamaran,
                l.status, l.created_at" .
        $selection . " ORDER BY l.created_at DESC, l.id DESC",
        $params
    );
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="lowongan_bkk_smk_pasundan2_' . date('Y-m-d') . '.csv"');
    header('Cache-Control: no-store');
    $output = fopen('php://output', 'wb');
    fwrite($output, "\xEF\xBB\xBF");
    fputcsv($output, [
        'ID', 'Judul Lowongan', 'Posisi', 'Penerbit / Mitra', 'Lokasi', 'Tipe Kerja',
        'Gaji Minimum', 'Gaji Maksimum', 'Deadline', 'Views', 'Total Pelamar', 'Status', 'Tanggal Dibuat',
    ], ',', '"', '');
    foreach ($records as $row) {
        $row['tipe_kerja'] = ADMIN_JOB_TYPES[$row['tipe_kerja']] ?? $row['tipe_kerja'];
        $row['status'] = ADMIN_JOB_STATUSES[$row['status']] ?? $row['status'];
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

$counts = $db->selectOne(
    "SELECT COUNT(*) AS all_count,
            COUNT(CASE WHEN l.status = 'active' THEN 1 END) AS open_count,
            COUNT(CASE WHEN l.status = 'closed' THEN 1 END) AS closed_count" . $filteredFrom,
    $params
);
$countAll = (int) ($counts['all_count'] ?? 0);
$countBuka = (int) ($counts['open_count'] ?? 0);
$countTutup = (int) ($counts['closed_count'] ?? 0);
$totalData = match ($statusFilter) {
    'buka' => $countBuka,
    'tutup' => $countTutup,
    default => $countAll,
};

$listUrl = adminJobUrl($indexPath, $filters);
$pagination = paginate($totalData, 15, $listUrl);
$returnFilters = $filters + ($pagination->current_page > 1 ? ['page' => $pagination->current_page] : []);

$lowongan = $db->select(
    "SELECT l.*, p.nama_perusahaan, p.logo AS company_logo,
            (SELECT COUNT(*) FROM lamaran lm WHERE lm.lowongan_id = l.id) AS applicant_count" .
    $selection .
    " ORDER BY l.created_at DESC, l.id DESC LIMIT {$pagination->per_page} OFFSET {$pagination->offset}",
    $params
);
$companyOptions = $db->select("SELECT id, nama_perusahaan FROM perusahaan ORDER BY nama_perusahaan ASC");

$pageTitle = 'Lowongan Kerja';
$pageSubtitle = 'Kelola publikasi lowongan BKK, mitra industri, dan pantau jumlah pelamar.';
?>
<?php require __DIR__ . '/../../templates/header.php'; ?>
<?php require __DIR__ . '/../../templates/sidebar.php'; ?>

<div class="admin-alumni">
    <section class="alumni-admin-list" aria-labelledby="job-list-title">
        <div class="alumni-admin-intro">
            <div>
                <h2 id="job-list-title">Daftar Lowongan Kerja</h2>
                <p><?= number_format($totalData, 0, ',', '.') ?> lowongan<?= $filters ? ' sesuai filter' : ' tercatat' ?></p>
            </div>
            <div class="alumni-admin-actions">
                <a class="alumni-admin-button" href="<?= e(adminJobUrl($indexPath, $filters + ['export' => 'csv'])) ?>">Unduh CSV <span aria-hidden="true">↓</span></a>
                <a class="alumni-admin-button is-primary" href="<?= e(adminJobUrl('/admin/lowongan/tambah', $returnFilters)) ?>"><span aria-hidden="true">+</span> Tambah Lowongan</a>
            </div>
        </div>

        <div class="alumni-admin-toolbar">
            <nav class="alumni-admin-tabs" aria-label="Status lowongan">
                <?php
                $jobTabs = [
                    'all' => ['Semua', $countAll],
                    'buka' => ['Buka', $countBuka],
                    'tutup' => ['Ditutup', $countTutup],
                ];
                foreach ($jobTabs as $tKey => [$tLabel, $tCount]):
                    $tabFilters = ($tKey === 'all' ? [] : ['status' => $tKey]) + array_diff_key($filters, ['status' => true]);
                ?>
                    <a href="<?= e(adminJobUrl($indexPath, $tabFilters)) ?>"<?= $statusFilter === $tKey ? ' aria-current="page"' : '' ?>>
                        <?= e($tLabel) ?> <span><?= number_format($tCount, 0, ',', '.') ?></span>
                    </a>
                <?php endforeach; ?>
            </nav>

            <form action="<?= e(base_url($indexPath)) ?>" method="get" class="alumni-admin-filter is-job-filter" role="search" aria-label="Cari dan saring lowongan">
                <?php if ($statusFilter !== 'all'): ?><input type="hidden" name="status" value="<?= e($statusFilter) ?>"><?php endif; ?>
                <div>
                    <label for="job-search">Cari lowongan</label>
                    <input type="search" id="job-search" name="q" maxlength="120" value="<?= e($search) ?>" placeholder="Judul, posisi, lokasi, atau perusahaan">
                </div>
                <div>
                    <label for="job-company-filter">Penerbit / Mitra</label>
                    <select id="job-company-filter" name="perusahaan">
                        <option value="">Semua penerbit</option>
                        <option value="bkk"<?= $perusahaanFilter === 'bkk' ? ' selected' : '' ?>>BKK SMK Pasundan 2 Bandung</option>
                        <?php foreach ($companyOptions as $co): ?>
                            <option value="<?= (int) $co['id'] ?>"<?= $perusahaanFilter === (string) $co['id'] ? ' selected' : '' ?>><?= e((string) $co['nama_perusahaan']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label for="job-type-filter">Tipe kerja</label>
                    <select id="job-type-filter" name="tipe">
                        <option value="">Semua tipe</option>
                        <?php foreach (ADMIN_JOB_TYPES as $tVal => $tLbl): ?>
                            <option value="<?= e($tVal) ?>"<?= $tipeFilter === $tVal ? ' selected' : '' ?>><?= e($tLbl) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="alumni-admin-actions">
                    <button type="submit" class="alumni-admin-button is-primary">Terapkan</button>
                    <?php if ($filters): ?><a class="alumni-admin-link" href="<?= e(base_url($indexPath)) ?>">Reset</a><?php endif; ?>
                </div>
            </form>
        </div>

        <?php if (!$lowongan): ?>
            <div class="alumni-admin-empty">
                <h3>Tidak ada lowongan yang sesuai</h3>
                <?php if ($filters): ?><a class="alumni-admin-link" href="<?= e(base_url($indexPath)) ?>">Lihat Semua Lowongan</a><?php endif; ?>
            </div>
        <?php else: ?>
            <div class="alumni-admin-table-wrap" role="region" aria-labelledby="job-list-title" tabindex="0">
                <table class="alumni-admin-table is-job-table" role="table">
                    <thead role="rowgroup"><tr role="row">
                        <th scope="col" role="columnheader">Lowongan &amp; Posisi</th>
                        <th scope="col" role="columnheader">Penerbit / Mitra</th>
                        <th scope="col" role="columnheader">Tipe &amp; Gaji</th>
                        <th scope="col" role="columnheader">Pelamar &amp; Views</th>
                        <th scope="col" role="columnheader">Status &amp; Batas</th>
                        <th scope="col" role="columnheader">Aksi</th>
                    </tr></thead>
                    <tbody role="rowgroup">
                        <?php foreach ($lowongan as $job): ?>
                            <?php
                            $jobId = (int) $job['id'];
                            $isOpen = ($job['status'] ?? '') === 'active';
                            $companyName = trim((string) ($job['nama_perusahaan'] ?? '')) ?: 'BKK SMK Pasundan 2 Bandung';
                            $logoUrl = jobCompanyMarkUrl($job['company_logo'] ?? null, $job['perusahaan_id'] ?? null);
                            $salaryMin = !empty($job['gaji_min']) ? (string) $job['gaji_min'] : null;
                            $salaryMax = !empty($job['gaji_max']) ? (string) $job['gaji_max'] : null;
                            $salaryText = ($salaryMin || $salaryMax) ? format_salary_range($salaryMin, $salaryMax) : 'Gaji negotiable';
                            $typeKey = (string) ($job['tipe_kerja'] ?? '');
                            $typeLabel = ADMIN_JOB_TYPES[$typeKey] ?? ucfirst($typeKey ?: '-');
                            $typeTone = match ($typeKey) {
                                'fulltime' => 'emerald',
                                'parttime' => 'blue',
                                'magang' => 'amber',
                                'kontrak' => 'violet',
                                default => 'slate',
                            };
                            $editUrl = adminJobUrl('/admin/lowongan/edit', ['id' => $jobId] + $returnFilters);
                            $publicUrl = base_url('/lowongan/detail?id=' . $jobId);
                            $applicantsUrl = base_url('/admin/lamaran?lowongan=' . $jobId);
                            $deadlineText = !empty($job['deadline']) ? 's.d. ' . format_date((string) $job['deadline'], 'j M Y') : 'Tanpa batas tanggal';
                            ?>
                            <tr role="row">
                                <th scope="row" role="rowheader" class="alumni-admin-identity">
                                    <div class="alumni-admin-id-text">
                                        <a class="alumni-admin-name-link" href="<?= e($publicUrl) ?>" target="_blank" rel="noopener noreferrer"><?= e((string) $job['judul']) ?></a>
                                        <span class="alumni-admin-submeta">
                                            <?= e((string) ($job['posisi'] ?: 'Posisi umum')) ?> · <?= e((string) ($job['lokasi'] ?: '-')) ?>
                                        </span>
                                    </div>
                                </th>
                                <td role="cell" class="alumni-admin-program">
                                    <div style="display:flex;align-items:center;gap:.55rem;">
                                        <span class="alumni-admin-avatar" aria-hidden="true">
                                            <?php if ($logoUrl): ?><img src="<?= e($logoUrl) ?>" alt="" width="34" height="34" loading="lazy">
                                            <?php else: ?><?= e(getInitials($companyName)) ?><?php endif; ?>
                                        </span>
                                        <span><?= e($companyName) ?></span>
                                    </div>
                                </td>
                                <td role="cell" class="alumni-admin-career">
                                    <span class="alumni-type-pill tone-<?= e($typeTone) ?>"><?= e($typeLabel) ?></span>
                                    <span class="alumni-admin-submeta"><?= e($salaryText) ?></span>
                                </td>
                                <td role="cell" class="alumni-admin-jobs">
                                    <a class="alumni-admin-name-link" href="<?= e($applicantsUrl) ?>">
                                        <?= number_format((int) $job['applicant_count'], 0, ',', '.') ?> pelamar
                                    </a>
                                    <span class="alumni-admin-submeta"><?= number_format((int) ($job['views'] ?? 0), 0, ',', '.') ?> dilihat</span>
                                </td>
                                <td role="cell" class="alumni-admin-status">
                                    <div class="alumni-admin-status-stack">
                                        <span class="alumni-admin-badge" data-status="<?= $isOpen ? 'active' : 'rejected' ?>"><?= $isOpen ? 'Buka' : 'Ditutup' ?></span>
                                        <span class="alumni-admin-vis"><?= e($deadlineText) ?></span>
                                    </div>
                                </td>
                                <td role="cell" class="alumni-admin-row-action">
                                    <div class="alumni-admin-row-actions">
                                        <a class="alumni-admin-button alumni-row-edit-btn" href="<?= e($editUrl) ?>">Edit</a>
                                        <form method="post" action="<?= e(adminJobUrl($indexPath, $returnFilters)) ?>" style="display:inline;">
                                            <?= csrfField() ?>
                                            <input type="hidden" name="id" value="<?= $jobId ?>">
                                            <button type="submit" name="action" value="<?= $isOpen ? 'close' : 'activate' ?>" class="alumni-admin-button alumni-row-edit-btn">
                                                <?= $isOpen ? 'Tutup' : 'Buka' ?>
                                            </button>
                                        </form>
                                        <?php if ((int) $job['applicant_count'] === 0): ?>
                                            <form method="post" action="<?= e(adminJobUrl($indexPath, $returnFilters)) ?>" onsubmit="return confirm('Hapus lowongan ini?')" style="display:inline;">
                                                <?= csrfField() ?>
                                                <input type="hidden" name="id" value="<?= $jobId ?>">
                                                <button type="submit" name="action" value="delete" class="alumni-admin-button alumni-row-edit-btn is-danger">Hapus</button>
                                            </form>
                                        <?php endif; ?>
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
                    <nav class="alumni-admin-actions" aria-label="Halaman daftar lowongan">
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
