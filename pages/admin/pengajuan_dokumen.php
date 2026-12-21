<?php
/**
 * =====================================================
 * ADMIN - KELOLA PENGAJUAN DOKUMEN ALUMNI
 * =====================================================
 */

requireRole('admin');
require_once __DIR__ . '/../../lib/admin_dokumen.php';

$db = db();
$filters = adminDocFilters($_GET);

// Hitung statistik tiap status
$rawCounts = $db->select('SELECT status, COUNT(*) AS total FROM pengajuan_dokumen GROUP BY status');
$statusCounts = array_fill_keys(array_keys(DOC_STATUS_LABELS), 0);
$totalAll = 0;
foreach ($rawCounts as $rc) {
    $st = (string) ($rc['status'] ?? '');
    $cnt = (int) ($rc['total'] ?? 0);
    if (isset($statusCounts[$st])) {
        $statusCounts[$st] = $cnt;
    }
    $totalAll += $cnt;
}

// Susun WHERE berdasarkan filter aktif
$where = [];
$params = [];
if (!empty($filters['status'])) {
    $where[] = 'd.status = ?';
    $params[] = $filters['status'];
}
if (!empty($filters['jenis'])) {
    $where[] = 'd.jenis_dokumen = ?';
    $params[] = $filters['jenis'];
}
if (!empty($filters['q'])) {
    $where[] = '(a.nama_lengkap LIKE ? OR a.nisn LIKE ? OR d.keperluan LIKE ?)';
    $qLike = '%' . $filters['q'] . '%';
    $params[] = $qLike;
    $params[] = $qLike;
    $params[] = $qLike;
}
$whereSql = $where ? 'WHERE ' . implode(' AND ', $where) : '';

// Ekspor CSV (UTF-8 BOM)
if (($_GET['export'] ?? '') === 'csv') {
    $exportRows = $db->select(
        "SELECT d.*, a.nama_lengkap, a.nisn, a.jurusan, a.tahun_lulus, a.no_hp, u.email
         FROM pengajuan_dokumen d
         JOIN alumni a ON d.alumni_id = a.id
         JOIN users u ON a.user_id = u.id
         $whereSql
         ORDER BY d.created_at DESC, d.id DESC",
        $params
    );
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="pengajuan-dokumen-' . date('Ymd-His') . '.csv"');
    echo "\xEF\xBB\xBF";
    $out = fopen('php://output', 'w');
    fputcsv($out, [
        'ID', 'Nama Alumni', 'NISN', 'Jurusan', 'Tahun Lulus', 'Email', 'No HP',
        'Jenis Dokumen', 'Jumlah Rangkap', 'Keperluan', 'Status', 'Catatan Admin',
        'Jadwal Pengambilan', 'Tanggal Pengajuan', 'Terakhir Diperbarui'
    ]);
    foreach ($exportRows as $er) {
        fputcsv($out, [
            $er['id'],
            $er['nama_lengkap'],
            $er['nisn'],
            $er['jurusan'],
            $er['tahun_lulus'],
            $er['email'],
            $er['no_hp'],
            DOC_TYPES[$er['jenis_dokumen']] ?? $er['jenis_dokumen'],
            $er['jumlah_salinan'],
            $er['keperluan'],
            DOC_STATUS_LABELS[$er['status']] ?? $er['status'],
            $er['catatan_admin'] ?? '',
            $er['jadwal_pengambilan'] ?? '',
            $er['created_at'],
            $er['updated_at'] ?? '',
        ]);
    }
    fclose($out);
    exit;
}

$filteredTotal = (int) $db->count(
    "SELECT COUNT(*) FROM pengajuan_dokumen d JOIN alumni a ON d.alumni_id = a.id $whereSql",
    $params
);
$pagination = paginate($filteredTotal, 15, adminDocUrl('/admin/dokumen', $filters));

$rows = $db->select(
    "SELECT d.*, a.nama_lengkap, a.nisn, a.jurusan, a.tahun_lulus, a.no_hp, u.email
     FROM pengajuan_dokumen d
     JOIN alumni a ON d.alumni_id = a.id
     JOIN users u ON a.user_id = u.id
     $whereSql
     ORDER BY (d.status = 'menunggu') DESC, (d.status = 'perlu_perbaikan') DESC, d.created_at DESC, d.id DESC
     LIMIT {$pagination->per_page} OFFSET {$pagination->offset}",
    $params
);

$currentStatus = $filters['status'] ?? '';

$pageTitle = 'Pengajuan Dokumen';
$pageSubtitle = 'Verifikasi berkas legalisir ijazah, transkrip nilai, SKL, dan duplikat dokumen alumni';
?>
<?php require __DIR__ . '/../../templates/header.php'; ?>
<?php require __DIR__ . '/../../templates/sidebar.php'; ?>

<div class="tracer-admin">
    <section class="tracer-card" style="display:flex;flex-direction:column;gap:1rem;">
        <div style="display:flex;flex-wrap:wrap;justify-content:space-between;align-items:center;gap:.75rem;">
            <div class="tracer-tabs">
                <a href="<?= e(adminDocUrl('/admin/dokumen', array_diff_key($filters, ['status' => true]))) ?>"
                   class="tracer-tab-link <?= $currentStatus === '' ? 'is-active' : '' ?>">
                    Semua <span class="tracer-tab-count"><?= $totalAll ?></span>
                </a>
                <?php foreach (DOC_STATUS_LABELS as $stKey => $stLabel): ?>
                    <a href="<?= e(adminDocUrl('/admin/dokumen', array_merge($filters, ['status' => $stKey]))) ?>"
                       class="tracer-tab-link <?= $currentStatus === $stKey ? 'is-active' : '' ?>">
                        <?= e($stLabel) ?> <span class="tracer-tab-count"><?= $statusCounts[$stKey] ?? 0 ?></span>
                    </a>
                <?php endforeach; ?>
            </div>

            <a href="<?= e(adminDocUrl('/admin/dokumen', array_merge($filters, ['export' => 'csv']))) ?>" class="tracer-btn is-primary">
                Ekspor CSV
            </a>
        </div>

        <form method="GET" action="<?= e(base_url('/admin/dokumen')) ?>" class="doc-filter-bar">
            <?php if ($currentStatus !== ''): ?>
                <input type="hidden" name="status" value="<?= e($currentStatus) ?>">
            <?php endif; ?>
            <input type="text" name="q" value="<?= e($filters['q'] ?? '') ?>" placeholder="Cari nama alumni, NISN, atau keperluan dokumen..." class="tracer-input">
            <select name="jenis" class="tracer-select">
                <option value="">Semua Jenis Dokumen</option>
                <?php foreach (DOC_TYPES as $jKey => $jLabel): ?>
                    <option value="<?= e($jKey) ?>" <?= ($filters['jenis'] ?? '') === $jKey ? 'selected' : '' ?>><?= e($jLabel) ?></option>
                <?php endforeach; ?>
            </select>
            <div style="display:flex;gap:.45rem;">
                <button type="submit" class="tracer-btn is-primary">Filter</button>
                <?php if (!empty($filters)): ?>
                    <a href="<?= e(base_url('/admin/dokumen')) ?>" class="tracer-btn">Reset</a>
                <?php endif; ?>
            </div>
        </form>

        <div class="tracer-table-wrap">
            <table class="tracer-table">
                <thead>
                    <tr>
                        <th>Pemohon</th>
                        <th>Jenis &amp; Keperluan</th>
                        <th>Lampiran</th>
                        <th>Status</th>
                        <th>Jadwal &amp; Tanggal</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($rows)): ?>
                        <tr>
                            <td colspan="6" style="text-align:center;padding:2.2rem;color:#64748b;">
                                Belum ada pengajuan dokumen yang sesuai filter saat ini.
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($rows as $row): ?>
                            <?php
                            $st = (string) ($row['status'] ?? 'menunggu');
                            $tone = adminDocStatusTone($st);
                            $detailLink = adminDocUrl('/admin/dokumen/detail', ['id' => (int) $row['id']] + $filters + ($pagination->current_page > 1 ? ['page' => $pagination->current_page] : []));
                            ?>
                            <tr>
                                <td>
                                    <div style="font-weight:700;color:#0f172a;"><?= e((string) $row['nama_lengkap']) ?></div>
                                    <div style="font-size:.75rem;color:#64748b;">
                                        <?= e((string) ($row['jurusan'] ?: '-')) ?> · Lulus <?= e((string) ($row['tahun_lulus'] ?: '-')) ?>
                                        <?= !empty($row['nisn']) ? ' · NISN ' . e((string) $row['nisn']) : '' ?>
                                    </div>
                                </td>
                                <td>
                                    <div style="font-weight:700;color:#1e293b;">
                                        <?= e(DOC_TYPES[$row['jenis_dokumen']] ?? (string) $row['jenis_dokumen']) ?>
                                        <span style="font-weight:600;color:#64748b;">(<?= (int) ($row['jumlah_salinan'] ?? 1) ?> rangkap)</span>
                                    </div>
                                    <div style="font-size:.78rem;color:#475569;margin-top:.2rem;max-width:340px;">
                                        <?= e(truncate((string) ($row['keperluan'] ?? '-'), 95)) ?>
                                    </div>
                                </td>
                                <td>
                                    <?php if (!empty($row['file_pendukung'])): ?>
                                        <a href="<?= e(base_url('/lampiran?jenis=dokumen&id=' . (int) $row['id'] . '&preview=1')) ?>" target="_blank" rel="noopener noreferrer" class="tracer-pill is-blue" style="text-decoration:none;">
                                            Pratinjau &nearr;
                                        </a>
                                    <?php else: ?>
                                        <span class="tracer-pill is-slate">Tanpa berkas</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <span class="tracer-pill is-<?= e($tone === 'violet' ? 'violet' : ($tone === 'emerald' ? 'emerald' : ($tone === 'rose' ? 'rose' : ($tone === 'blue' ? 'blue' : 'amber')))) ?>">
                                        <?= e(DOC_STATUS_LABELS[$st] ?? ucfirst($st)) ?>
                                    </span>
                                    <?php if (!empty($row['catatan_admin'])): ?>
                                        <div style="font-size:.74rem;color:#64748b;margin-top:.25rem;max-width:220px;">
                                            <?= e(truncate((string) $row['catatan_admin'], 65)) ?>
                                        </div>
                                    <?php endif; ?>
                                </td>
                                <td style="font-size:.78rem;color:#475569;">
                                    <div>Diajukan: <strong><?= e(format_date((string) $row['created_at'], 'd M Y')) ?></strong></div>
                                    <?php if (!empty($row['jadwal_pengambilan'])): ?>
                                        <div style="color:#059669;font-weight:700;">Ambil: <?= e(format_date((string) $row['jadwal_pengambilan'], 'd M Y')) ?></div>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <a href="<?= e($detailLink) ?>" class="tracer-btn is-primary">Proses</a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <?php if ($pagination->total_pages > 1): ?>
            <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:.5rem;padding-top:.5rem;border-top:1px solid #f1f5f9;">
                <span style="font-size:.78rem;color:#64748b;">
                    Menampilkan halaman <?= $pagination->current_page ?> dari <?= $pagination->total_pages ?> (<?= $filteredTotal ?> pengajuan)
                </span>
                <div style="display:flex;gap:.4rem;">
                    <?php if ($pagination->current_page > 1): ?>
                        <a href="<?= e(adminDocUrl('/admin/dokumen', array_merge($filters, ['page' => $pagination->current_page - 1]))) ?>" class="tracer-btn">&larr; Sebelumnya</a>
                    <?php endif; ?>
                    <?php if ($pagination->current_page < $pagination->total_pages): ?>
                        <a href="<?= e(adminDocUrl('/admin/dokumen', array_merge($filters, ['page' => $pagination->current_page + 1]))) ?>" class="tracer-btn">Berikutnya &rarr;</a>
                    <?php endif; ?>
                </div>
            </div>
        <?php endif; ?>
    </section>
</div>

<?php require __DIR__ . '/../../templates/footer_sidebar.php'; ?>
</main>
</body>
</html>
