<?php

requireRole(['admin', 'perusahaan']);
require_once __DIR__ . '/../../lib/admin_jobs.php';
require_once __DIR__ . '/../../lib/admin_alumni.php';

$isBkk = isAdmin();
$listPath = $isBkk ? '/admin/lamaran' : '/perusahaan/lamaran';

$db = db();
$userId = getUserId();

$company = $isBkk ? null : getPerusahaanByUserId($userId);
if (!$isBkk && !$company) {
    setFlash('error', 'Lengkapi profil perusahaan terlebih dahulu.');
    redirect('/perusahaan/profil');
}

$filters = adminAppFilters($_GET, $isBkk);
$statusFilter = $filters['status'] ?? '';
$filterLowongan = $filters['lowongan'] ?? '';
$filterPerusahaan = $filters['perusahaan'] ?? '';
$search = $filters['q'] ?? '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'update_status') {
    csrfVerify();
    $lamaranId = filter_var($_POST['lamaran_id'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    $newStatus = trim((string) ($_POST['status'] ?? ''));
    $catatan = mb_substr(trim((string) ($_POST['catatan'] ?? '')), 0, 500);
    $returnFilters = $filters;
    $pageVal = filter_var($_GET['page'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 2]]);
    if ($pageVal) {
        $returnFilters['page'] = $pageVal;
    }

    if ($lamaranId && isset(ADMIN_APP_STATUSES[$newStatus])) {
        $targetApp = $db->selectOne(
            'SELECT l.id, l.status AS old_status, lo.judul, lo.perusahaan_id, a.user_id AS alumni_user_id
             FROM lamaran l
             JOIN lowongan lo ON l.lowongan_id = lo.id
             JOIN alumni a ON l.alumni_id = a.id
             WHERE l.id = ?' . (!$isBkk ? ' AND lo.perusahaan_id = ?' : ''),
            $isBkk ? [$lamaranId] : [$lamaranId, $company['id']]
        );
        if ($targetApp) {
            $db->update(
                'UPDATE lamaran SET status = ?, catatan = ?, updated_at = NOW() WHERE id = ?',
                [$newStatus, $catatan !== '' ? $catatan : null, $lamaranId]
            );
            if ($targetApp['old_status'] !== $newStatus) {
                $notifType = match ($newStatus) {
                    'diterima' => 'success',
                    'ditolak' => 'danger',
                    default => 'info',
                };
                $msg = 'Status lamaran Anda pada "' . $targetApp['judul'] . '" diperbarui menjadi ' . ADMIN_APP_STATUSES[$newStatus] . '.';
                if ($catatan !== '') {
                    $msg .= ' Catatan: ' . $catatan;
                }
                createNotification((int) $targetApp['alumni_user_id'], 'Pembaruan Status Lamaran', $msg, $notifType, base_url('/alumni/lamaran'));
            }
            logActivity($userId, 'update_status_lamaran', "Lamaran ID: $lamaranId -> $newStatus");
            setFlash('success', 'Status lamaran berhasil diperbarui!');
        } else {
            setFlash('error', 'Lamaran tidak ditemukan atau Anda tidak memiliki akses.');
        }
    } else {
        setFlash('error', 'Status lamaran tidak valid.');
    }

    header('Location: ' . adminJobUrl($listPath, $returnFilters), true, 303);
    exit;
}

$from = "
    FROM lamaran l
    JOIN lowongan lo ON l.lowongan_id = lo.id
    JOIN alumni a ON l.alumni_id = a.id
    JOIN users u ON a.user_id = u.id
    LEFT JOIN perusahaan p ON lo.perusahaan_id = p.id
";
$baseWhere = 'WHERE 1 = 1';
$baseParams = [];

if (!$isBkk) {
    $baseWhere .= ' AND lo.perusahaan_id = ?';
    $baseParams[] = $company['id'];
}
if ($filterLowongan !== '') {
    $baseWhere .= ' AND l.lowongan_id = ?';
    $baseParams[] = (int) $filterLowongan;
}
if ($isBkk && $filterPerusahaan !== '') {
    if ($filterPerusahaan === 'bkk') {
        $baseWhere .= ' AND lo.perusahaan_id IS NULL';
    } else {
        $baseWhere .= ' AND lo.perusahaan_id = ?';
        $baseParams[] = (int) $filterPerusahaan;
    }
}
if ($search !== '') {
    $binding = '%' . strtr($search, ['=' => '==', '%' => '=%', '_' => '=_']) . '%';
    $baseWhere .= " AND (a.nama_lengkap LIKE ? ESCAPE '=' OR u.email LIKE ? ESCAPE '=' OR lo.judul LIKE ? ESCAPE '=' OR COALESCE(p.nama_perusahaan, '') LIKE ? ESCAPE '=')";
    array_push($baseParams, $binding, $binding, $binding, $binding);
}

$filteredFrom = $from . $baseWhere;
$stageStats = ['total' => 0] + array_fill_keys(array_keys(ADMIN_APP_STATUSES), 0);
foreach ($db->select("SELECT l.status, COUNT(*) AS total $filteredFrom GROUP BY l.status", $baseParams) as $sr) {
    if (isset($stageStats[$sr['status']])) {
        $stageStats[$sr['status']] = (int) $sr['total'];
    }
    $stageStats['total'] += (int) $sr['total'];
}

$selectionWhere = $statusFilter !== '' ? ' AND l.status = ?' : '';
$selectionParams = $statusFilter !== '' ? array_merge($baseParams, [$statusFilter]) : $baseParams;
$selectionFrom = $filteredFrom . $selectionWhere;

if (($_GET['export'] ?? '') === 'csv') {
    $rows = $db->select(
        "SELECT l.id, a.nama_lengkap, u.email, a.no_hp, a.jurusan, a.tahun_lulus,
                lo.judul, lo.posisi, COALESCE(p.nama_perusahaan, 'BKK SMK Pasundan 2 Bandung') AS mitra,
                l.status, l.catatan, l.created_at" .
        $selectionFrom . " ORDER BY l.created_at DESC, l.id DESC",
        $selectionParams
    );
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="lamaran_masuk_' . date('Y-m-d') . '.csv"');
    header('Cache-Control: no-store');
    $out = fopen('php://output', 'wb');
    fwrite($out, "\xEF\xBB\xBF");
    fputcsv($out, [
        'ID', 'Nama Pelamar', 'Email', 'No HP', 'Jurusan', 'Angkatan',
        'Lowongan', 'Posisi', 'Perusahaan / Penerbit', 'Status', 'Catatan', 'Tanggal Lamar',
    ], ',', '"', '');
    foreach ($rows as $row) {
        $row['status'] = ADMIN_APP_STATUSES[$row['status']] ?? $row['status'];
        $cells = array_map(static function ($value) {
            if (is_string($value) && preg_match('/\A(?:[\t\r\n]|[\p{Z}\p{C}]*[=+@\-])/u', $value)) {
                return "'" . $value;
            }
            return $value ?? '-';
        }, array_values($row));
        fputcsv($out, $cells, ',', '"', '');
    }
    fclose($out);
    exit;
}

$total = $statusFilter !== '' ? $stageStats[$statusFilter] : $stageStats['total'];
$listUrl = adminJobUrl($listPath, $filters);
$pagination = paginate($total, 15, $listUrl);

$lamarans = $db->select(
    "SELECT l.*, lo.judul AS lowongan_judul, lo.posisi,
            a.id AS alumni_id, a.nama_lengkap, a.jurusan, a.tahun_lulus, a.foto_profil, a.no_hp AS no_telepon,
            u.email, COALESCE(p.nama_perusahaan, 'BKK SMK Pasundan 2 Bandung') AS mitra_nama" .
    $selectionFrom .
    " ORDER BY l.created_at DESC, l.id DESC LIMIT {$pagination->per_page} OFFSET {$pagination->offset}",
    $selectionParams
);

$lowongans = $db->select(
    "SELECT id, judul, posisi FROM lowongan " . ($isBkk ? '' : 'WHERE perusahaan_id = ? ') . "ORDER BY created_at DESC",
    $isBkk ? [] : [$company['id']]
);
$companyOptions = $isBkk ? $db->select("SELECT id, nama_perusahaan FROM perusahaan ORDER BY nama_perusahaan ASC") : [];
$csrfToken = generateCSRFToken();

$pageTitle = 'Lamaran Masuk';
$pageSubtitle = $isBkk
    ? 'Tinjau berkas pelamar alumni, baca surat lamaran, dan perbarui tahapan seleksi BKK.'
    : 'Tinjau pelamar pada lowongan perusahaan Anda dan perbarui status seleksinya.';
?>
<?php require __DIR__ . '/../../templates/header.php'; ?>
<?php require __DIR__ . '/../../templates/sidebar.php'; ?>

<div class="admin-alumni">
    <!-- Interactive Pipeline Stage Cards -->
    <section class="ats-pipeline-grid" aria-label="Tahapan lamaran masuk">
        <?php
        $pipelineDefs = [
            '' => ['label' => 'Total Lamaran', 'count' => $stageStats['total'], 'tone' => 'blue'],
            'dikirim' => ['label' => 'Dikirim', 'count' => $stageStats['dikirim'], 'tone' => 'slate'],
            'dilihat' => ['label' => 'Dilihat', 'count' => $stageStats['dilihat'], 'tone' => 'amber'],
            'diproses' => ['label' => 'Diproses', 'count' => $stageStats['diproses'], 'tone' => 'blue'],
            'diterima' => ['label' => 'Diterima', 'count' => $stageStats['diterima'], 'tone' => 'emerald'],
            'ditolak' => ['label' => 'Ditolak', 'count' => $stageStats['ditolak'], 'tone' => 'rose'],
        ];
        foreach ($pipelineDefs as $stKey => $stMeta):
            $isActive = $statusFilter === $stKey;
            $cardQuery = $filters;
            if ($stKey === '') {
                unset($cardQuery['status']);
            } else {
                $cardQuery['status'] = $stKey;
            }
        ?>
            <a class="ats-pipeline-card tone-<?= e($stMeta['tone']) ?><?= $isActive ? ' is-selected' : '' ?>"
               href="<?= e(adminJobUrl($listPath, $cardQuery)) ?>">
                <span class="ats-pipeline-count"><?= number_format($stMeta['count'], 0, ',', '.') ?></span>
                <span class="ats-pipeline-label"><?= e($stMeta['label']) ?></span>
            </a>
        <?php endforeach; ?>
    </section>

    <section class="alumni-admin-list" aria-labelledby="ats-list-title">
        <div class="alumni-admin-intro">
            <div>
                <h2 id="ats-list-title">Daftar Pelamar &amp; Seleksi</h2>
                <p>Menampilkan <?= number_format($total, 0, ',', '.') ?> lamaran<?= $filters ? ' sesuai filter aktif' : '' ?></p>
            </div>
            <div class="alumni-admin-actions">
                <a class="alumni-admin-button" href="<?= e(adminJobUrl($listPath, $filters + ['export' => 'csv'])) ?>">Unduh CSV <span aria-hidden="true">↓</span></a>
                <?php if ($isBkk): ?>
                    <a class="alumni-admin-button" href="<?= e(base_url('/admin/lowongan')) ?>">Kelola Lowongan →</a>
                <?php endif; ?>
            </div>
        </div>

        <div class="alumni-admin-toolbar">
            <form action="<?= e(base_url($listPath)) ?>" method="get" class="alumni-admin-filter <?= $isBkk ? 'is-ats-bkk-filter' : 'is-ats-partner-filter' ?>" role="search" aria-label="Cari dan saring lamaran masuk">
                <div>
                    <label for="ats-search">Cari kandidat / lowongan</label>
                    <input type="search" id="ats-search" name="q" maxlength="120" value="<?= e($search) ?>" placeholder="Nama pelamar, email, atau judul lowongan">
                </div>
                <div>
                    <label for="ats-job-filter">Lowongan</label>
                    <select id="ats-job-filter" name="lowongan">
                        <option value="">Semua lowongan</option>
                        <?php foreach ($lowongans as $jobOpt): ?>
                            <option value="<?= (int) $jobOpt['id'] ?>" <?= $filterLowongan === (string) $jobOpt['id'] ? 'selected' : '' ?>>
                                <?= e((string) $jobOpt['judul']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <?php if ($isBkk): ?>
                    <div>
                        <label for="ats-company-filter">Penerbit / Mitra</label>
                        <select id="ats-company-filter" name="perusahaan">
                            <option value="">Semua penerbit</option>
                            <option value="bkk"<?= $filterPerusahaan === 'bkk' ? ' selected' : '' ?>>BKK SMK Pasundan 2</option>
                            <?php foreach ($companyOptions as $co): ?>
                                <option value="<?= (int) $co['id'] ?>"<?= $filterPerusahaan === (string) $co['id'] ? ' selected' : '' ?>><?= e((string) $co['nama_perusahaan']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                <?php endif; ?>
                <div>
                    <label for="ats-status-filter">Tahap seleksi</label>
                    <select id="ats-status-filter" name="status">
                        <option value="">Semua tahap</option>
                        <?php foreach (ADMIN_APP_STATUSES as $sVal => $sLbl): ?>
                            <option value="<?= e($sVal) ?>"<?= $statusFilter === $sVal ? ' selected' : '' ?>><?= e($sLbl) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="alumni-admin-actions">
                    <button type="submit" class="alumni-admin-button is-primary">Terapkan</button>
                    <?php if ($filters): ?><a class="alumni-admin-link" href="<?= e(base_url($listPath)) ?>">Reset</a><?php endif; ?>
                </div>
            </form>
        </div>

        <?php if (!$lamarans): ?>
            <div class="alumni-admin-empty">
                <h3>Belum ada lamaran masuk</h3>
                <p class="alumni-admin-muted" style="margin-top:.35rem;">
                    <?= $filters ? 'Tidak ada kandidat yang cocok dengan filter tahap atau lowongan saat ini.' : 'Lamaran pekerjaan yang dikirim oleh alumni akan tampil otomatis di sini.' ?>
                </p>
                <?php if ($filters): ?>
                    <a class="alumni-admin-link" style="margin-top:.6rem;" href="<?= e(base_url($listPath)) ?>">Reset Filter</a>
                <?php endif; ?>
            </div>
        <?php else: ?>
            <div class="alumni-admin-table-wrap" role="region" aria-labelledby="ats-list-title" tabindex="0">
                <table class="alumni-admin-table is-ats-table" role="table">
                    <thead role="rowgroup"><tr role="row">
                        <th scope="col" role="columnheader">Kandidat</th>
                        <th scope="col" role="columnheader">Lowongan &amp; Mitra</th>
                        <th scope="col" role="columnheader">Berkas &amp; Pengantar</th>
                        <th scope="col" role="columnheader">Tahap &amp; Tanggal</th>
                        <th scope="col" role="columnheader">Tindak Lanjut</th>
                    </tr></thead>
                    <tbody role="rowgroup">
                        <?php foreach ($lamarans as $lamaran): ?>
                            <?php
                            $appId = (int) $lamaran['id'];
                            $avatarUrl = adminAlumniAvatar($lamaran['foto_profil'] ?? null);
                            $candidateUrl = $isBkk ? base_url('/admin/alumni/detail?id=' . (int) $lamaran['alumni_id']) : null;
                            $appStatus = (string) ($lamaran['status'] ?? 'dikirim');
                            $statusTone = adminAppStatusTone($appStatus);
                            $statusText = ADMIN_APP_STATUSES[$appStatus] ?? ucfirst($appStatus);
                            $coverLetter = trim((string) ($lamaran['surat_lamaran'] ?? ''));
                            $noteText = trim((string) ($lamaran['catatan'] ?? ''));
                            ?>
                            <tr role="row">
                                <th scope="row" role="rowheader" class="alumni-admin-identity">
                                    <div>
                                        <span class="alumni-admin-avatar" aria-hidden="true">
                                            <?php if ($avatarUrl): ?><img src="<?= e($avatarUrl) ?>" alt="" width="36" height="36" loading="lazy">
                                            <?php else: ?><?= e(getInitials((string) $lamaran['nama_lengkap'])) ?><?php endif; ?>
                                        </span>
                                        <div class="alumni-admin-id-text">
                                            <?php if ($candidateUrl): ?>
                                                <a class="alumni-admin-name-link" href="<?= e($candidateUrl) ?>"><?= e((string) $lamaran['nama_lengkap']) ?></a>
                                            <?php else: ?>
                                                <span><?= e((string) $lamaran['nama_lengkap']) ?></span>
                                            <?php endif; ?>
                                            <span class="alumni-admin-submeta">
                                                <?= e((string) $lamaran['email']) ?><?= !empty($lamaran['no_telepon']) ? ' · ' . e((string) $lamaran['no_telepon']) : '' ?>
                                            </span>
                                        </div>
                                    </div>
                                </th>
                                <td role="cell" class="alumni-admin-program">
                                    <a class="alumni-admin-name-link" href="<?= e(base_url('/lowongan/detail?id=' . (int) $lamaran['lowongan_id'])) ?>" target="_blank" rel="noopener noreferrer">
                                        <?= e((string) $lamaran['lowongan_judul']) ?>
                                    </a>
                                    <span class="alumni-admin-muted">
                                        <?= e((string) ($lamaran['posisi'] ?: 'Posisi umum')) ?><?= $isBkk ? ' · ' . e((string) $lamaran['mitra_nama']) : '' ?>
                                    </span>
                                </td>
                                <td role="cell" class="alumni-admin-career">
                                    <?php if (!empty($lamaran['cv_path'])): ?>
                                        <a class="alumni-admin-name-link" href="<?= e(base_url('/lampiran?jenis=cv&id=' . $appId)) ?>" target="_blank" rel="noopener noreferrer">
                                            Lihat CV (PDF) ↗
                                        </a>
                                    <?php else: ?>
                                        <span class="alumni-admin-submeta">Tanpa file CV</span>
                                    <?php endif; ?>
                                    <?php if ($coverLetter !== ''): ?>
                                        <details class="ats-letter-toggle">
                                            <summary>Baca surat lamaran</summary>
                                            <p><?= nl2br(e($coverLetter)) ?></p>
                                        </details>
                                    <?php endif; ?>
                                </td>
                                <td role="cell" class="alumni-admin-status">
                                    <div class="alumni-admin-status-stack">
                                        <span class="alumni-type-pill tone-<?= e($statusTone) ?>"><?= e($statusText) ?></span>
                                        <span class="alumni-admin-vis"><?= e(format_date((string) $lamaran['created_at'], 'j M Y')) ?> · <?= e(time_ago((string) $lamaran['created_at'])) ?></span>
                                        <?php if ($noteText !== ''): ?>
                                            <span class="alumni-admin-submeta">Catatan: <?= e(truncate($noteText, 70)) ?></span>
                                        <?php endif; ?>
                                    </div>
                                </td>
                                <td role="cell" class="alumni-admin-row-action">
                                    <form method="post" action="<?= e(adminJobUrl($listPath, $filters)) ?>" class="ats-followup-form">
                                        <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                                        <input type="hidden" name="action" value="update_status">
                                        <input type="hidden" name="lamaran_id" value="<?= $appId ?>">
                                        <div class="ats-followup-row">
                                            <select name="status" aria-label="Tahap seleksi untuk <?= e((string) $lamaran['nama_lengkap']) ?>">
                                                <?php foreach (ADMIN_APP_STATUSES as $stVal => $stLbl): ?>
                                                    <option value="<?= e($stVal) ?>"<?= $stVal === $appStatus ? ' selected' : '' ?>><?= e($stLbl) ?></option>
                                                <?php endforeach; ?>
                                            </select>
                                            <button type="submit" class="alumni-admin-button is-primary alumni-row-edit-btn">Simpan</button>
                                        </div>
                                        <input type="text" name="catatan" maxlength="500" value="<?= e($noteText) ?>" placeholder="Catatan tindak lanjut (opsional)">
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <div class="alumni-admin-pages">
                <p><?= e($pagination->info()) ?></p>
                <?php if ($pagination->total_pages > 1): ?>
                    <nav class="alumni-admin-actions" aria-label="Halaman daftar lamaran">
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
