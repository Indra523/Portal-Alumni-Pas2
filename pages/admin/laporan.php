<?php
requireRole('admin');

$db = db();
$reportPath = '/admin/laporan';

/**
 * Bangun URL laporan dengan parameter filter aktif yang tervalidasi.
 */
function adminReportUrl(string $path, array $query = []): string
{
    $clean = array_filter($query, static fn($value): bool => $value !== null && $value !== '' && $value !== 'all');
    return base_url($path . ($clean ? '?' . http_build_query($clean) : ''));
}

/**
 * Lindungi nilai sel CSV dari injeksi rumus spreadsheet.
 */
function reportCsvCell($value): string
{
    $text = $value === null || $value === '' ? '-' : (string) $value;
    if (preg_match('/\A(?:[\t\r\n]|[\p{Z}\p{C}]*[=+@\-])/u', $text)) {
        return "'" . $text;
    }
    return $text;
}

/**
 * Render inline Heroicon SVG dekoratif.
 */
function reportIconSvg(string $pathData): string
{
    return '<svg fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="' . e($pathData) . '"/></svg>';
}

$careerLabels = [
    'bekerja' => ['label' => 'Bekerja', 'tone' => 'emerald', 'color' => '#059669', 'icon' => 'M21 13.255A23.931 23.931 0 0112 15c-3.183 0-6.22-.62-9-1.745M16 6V4a2 2 0 00-2-2h-4a2 2 0 00-2 2v2m4 6h.01M5 20h14a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z'],
    'kuliah' => ['label' => 'Kuliah', 'tone' => 'blue', 'color' => '#174fd3', 'icon' => 'M12 14l9-5-9-5-9 5 9 5zm0 0l6.16-3.422a12.083 12.083 0 01.665 6.479A11.952 11.952 0 0012 20.055a11.952 11.952 0 00-6.824-2.998 12.078 12.078 0 01.665-6.479L12 14zm-4 6v-7.5l4-2.222'],
    'wirausaha' => ['label' => 'Wirausaha', 'tone' => 'amber', 'color' => '#d97706', 'icon' => 'M13 10V3L4 14h7v7l9-11h-7z'],
    'mencari_kerja' => ['label' => 'Mencari Kerja', 'tone' => 'slate', 'color' => '#64748b', 'icon' => 'M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z'],
    'lainnya' => ['label' => 'Lainnya', 'tone' => 'violet', 'color' => '#7c3aed', 'icon' => 'M5 12h.01M12 12h.01M19 12h.01M6 12a1 1 0 11-2 0 1 1 0 012 0zm7 0a1 1 0 11-2 0 1 1 0 012 0zm7 0a1 1 0 11-2 0 1 1 0 012 0z'],
];

$yearOptions = array_column(
    $db->select("SELECT DISTINCT a.tahun_lulus FROM alumni a JOIN users u ON u.id = a.user_id WHERE u.role = 'alumni' AND a.tahun_lulus IS NOT NULL ORDER BY a.tahun_lulus DESC"),
    'tahun_lulus'
);
$majorOptions = array_column(
    $db->select("SELECT DISTINCT a.jurusan FROM alumni a JOIN users u ON u.id = a.user_id WHERE u.role = 'alumni' AND a.jurusan IS NOT NULL AND a.jurusan <> '' ORDER BY a.jurusan"),
    'jurusan'
);
$tracerForms = $db->select("SELECT id, tahun_ajaran, judul, status FROM tracer_study_forms ORDER BY id DESC");

$selectedYear = is_string($_GET['tahun'] ?? null) && preg_match('/\A[0-9]{4}\z/', $_GET['tahun']) ? $_GET['tahun'] : '';
$selectedMajor = is_string($_GET['jurusan'] ?? null) && in_array($_GET['jurusan'], $majorOptions, true) ? $_GET['jurusan'] : '';
$selectedCareer = is_string($_GET['karier'] ?? null) && isset($careerLabels[$_GET['karier']]) ? $_GET['karier'] : '';

$activeForm = null;
$selectedForm = null;
$requestedFormId = filter_var($_GET['form'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
foreach ($tracerForms as $formRow) {
    if ($formRow['status'] === 'active') {
        $activeForm ??= $formRow;
    }
    if ($requestedFormId && (int) $formRow['id'] === $requestedFormId) {
        $selectedForm = $formRow;
    }
}
$selectedForm ??= $activeForm ?? ($tracerForms[0] ?? null);
$selectedFormId = $selectedForm ? (int) $selectedForm['id'] : 0;

$activeFilters = array_filter([
    'tahun' => $selectedYear,
    'jurusan' => $selectedMajor,
    'karier' => $selectedCareer,
    'form' => ($requestedFormId && $selectedFormId) ? (string) $selectedFormId : '',
], static fn(string $v): bool => $v !== '');

// Kondisi filter kohort alumni aktif
$cohortWhere = ["u.role = 'alumni'", "u.status = 'active'"];
$cohortParams = [];
if ($selectedYear !== '') {
    $cohortWhere[] = 'a.tahun_lulus = ?';
    $cohortParams[] = $selectedYear;
}
if ($selectedMajor !== '') {
    $cohortWhere[] = 'a.jurusan = ?';
    $cohortParams[] = $selectedMajor;
}
if ($selectedCareer !== '') {
    $cohortWhere[] = 'a.status_utama = ?';
    $cohortParams[] = $selectedCareer;
}
$cohortSqlWhere = implode(' AND ', $cohortWhere);

// Kondisi akun keseluruhan (berdasarkan filter tahun & jurusan)
$accountWhere = ["u.role = 'alumni'"];
$accountParams = [];
if ($selectedYear !== '') {
    $accountWhere[] = 'a.tahun_lulus = ?';
    $accountParams[] = $selectedYear;
}
if ($selectedMajor !== '') {
    $accountWhere[] = 'a.jurusan = ?';
    $accountParams[] = $selectedMajor;
}
$accountSqlWhere = implode(' AND ', $accountWhere);

// Statistik ringkas utama
$totalAlumni = (int) $db->count("SELECT COUNT(*) FROM alumni a JOIN users u ON u.id = a.user_id WHERE $cohortSqlWhere", $cohortParams);
$totalAllActiveAlumni = (int) $db->count("SELECT COUNT(*) FROM alumni a JOIN users u ON u.id = a.user_id WHERE u.role = 'alumni' AND u.status = 'active'");

$partnerAgg = $db->selectOne("
    SELECT COUNT(CASE WHEN u.status = 'active' THEN 1 END) AS active_count,
           COUNT(CASE WHEN u.status = 'pending' THEN 1 END) AS pending_count
    FROM perusahaan p JOIN users u ON u.id = p.user_id
");
$totalPerusahaan = (int) ($partnerAgg['active_count'] ?? 0);
$pendingPerusahaan = (int) ($partnerAgg['pending_count'] ?? 0);

$jobAgg = $db->selectOne("
    SELECT COUNT(CASE WHEN status = 'active' THEN 1 END) AS active_count,
           COUNT(*) AS total_count
    FROM lowongan
");
$totalLowongan = (int) ($jobAgg['active_count'] ?? 0);

$lamaranStatsRaw = $db->select("SELECT status, COUNT(*) AS total FROM lamaran GROUP BY status");
$lamaranByStatus = ['dikirim' => 0, 'dilihat' => 0, 'diproses' => 0, 'diterima' => 0, 'ditolak' => 0];
foreach ($lamaranStatsRaw as $lr) {
    if (isset($lamaranByStatus[$lr['status']])) {
        $lamaranByStatus[$lr['status']] = (int) $lr['total'];
    }
}
$totalLamaran = array_sum($lamaranByStatus);

// Respons Tracer Study periode terpilih (mengikuti filter kohort bila aktif)
$tracerResponseCount = 0;
$tracerStatusCounts = array_fill_keys(array_keys($careerLabels), 0);
if ($selectedFormId > 0) {
    $tracerRows = $db->select("
        SELECT COALESCE(NULLIF(JSON_UNQUOTE(JSON_EXTRACT(r.response_data, '$.status_utama')), ''), a.status_utama) AS outcome,
               COUNT(*) AS total
        FROM tracer_study_responses r
        JOIN alumni a ON a.id = r.alumni_id
        JOIN users u ON u.id = a.user_id
        WHERE r.form_id = ? AND $cohortSqlWhere
        GROUP BY outcome
    ", array_merge([$selectedFormId], $cohortParams));
    foreach ($tracerRows as $tr) {
        $key = (string) ($tr['outcome'] ?? '');
        if (isset($tracerStatusCounts[$key])) {
            $tracerStatusCounts[$key] += (int) $tr['total'];
        }
        $tracerResponseCount += (int) $tr['total'];
    }
}
$tracerRate = $totalAlumni > 0 ? min(100, (int) round(($tracerResponseCount / $totalAlumni) * 100)) : 0;

// Sebaran alumni per tahun lulus
$alumniByYear = $db->select("
    SELECT a.tahun_lulus AS tahun, COUNT(*) AS total
    FROM alumni a
    JOIN users u ON u.id = a.user_id
    WHERE $cohortSqlWhere AND a.tahun_lulus IS NOT NULL
    GROUP BY a.tahun_lulus
    ORDER BY a.tahun_lulus ASC
", $cohortParams);

// Sebaran status akun alumni
$accountStatusCounts = ['active' => 0, 'pending' => 0, 'rejected' => 0, 'inactive' => 0];
foreach ($db->select("SELECT u.status, COUNT(*) AS total FROM alumni a JOIN users u ON u.id = a.user_id WHERE $accountSqlWhere GROUP BY u.status", $accountParams) as $st) {
    if (isset($accountStatusCounts[$st['status']])) {
        $accountStatusCounts[$st['status']] = (int) $st['total'];
    }
}

// Sebaran status karier pada kohort alumni aktif
$careerStatusCounts = array_fill_keys(array_keys($careerLabels), 0);
foreach ($db->select("SELECT a.status_utama, COUNT(*) AS total FROM alumni a JOIN users u ON u.id = a.user_id WHERE $cohortSqlWhere AND a.status_utama IS NOT NULL GROUP BY a.status_utama", $cohortParams) as $cs) {
    if (isset($careerStatusCounts[$cs['status_utama']])) {
        $careerStatusCounts[$cs['status_utama']] = (int) $cs['total'];
    }
}

// Rekap per jurusan (alumni, bekerja/wirausaha, kuliah, partisipasi tracer periode terpilih)
$majorJoinTracer = $selectedFormId > 0 ? "LEFT JOIN tracer_study_responses tr ON tr.alumni_id = a.id AND tr.form_id = " . (int) $selectedFormId : '';
$tracerSelectExpr = $selectedFormId > 0 ? "COUNT(DISTINCT tr.alumni_id) AS tracer_count" : "0 AS tracer_count";
$majorBreakdown = $db->select("
    SELECT a.jurusan,
           COUNT(DISTINCT a.id) AS total,
           COUNT(DISTINCT CASE WHEN a.status_utama IN ('bekerja', 'wirausaha') THEN a.id END) AS working_count,
           COUNT(DISTINCT CASE WHEN a.status_utama = 'kuliah' THEN a.id END) AS study_count,
           $tracerSelectExpr
    FROM alumni a
    JOIN users u ON u.id = a.user_id
    $majorJoinTracer
    WHERE $cohortSqlWhere AND a.jurusan IS NOT NULL AND a.jurusan <> ''
    GROUP BY a.jurusan
    ORDER BY total DESC, a.jurusan ASC
", $cohortParams);

// Dokumen & Komentar summary
$docStatsRaw = $db->select("SELECT status, COUNT(*) AS total FROM pengajuan_dokumen GROUP BY status");
$docCounts = ['menunggu' => 0, 'disetujui' => 0, 'selesai' => 0, 'ditolak' => 0];
foreach ($docStatsRaw as $dr) {
    if (isset($docCounts[$dr['status']])) {
        $docCounts[$dr['status']] = (int) $dr['total'];
    }
}

$commentAgg = $db->selectOne("
    SELECT COUNT(CASE WHEN status = 'published' THEN 1 END) AS published_count,
           COUNT(CASE WHEN status = 'hidden' THEN 1 END) AS hidden_count
    FROM komentar
");
$publishedComments = (int) ($commentAgg['published_count'] ?? 0);
$hiddenComments = (int) ($commentAgg['hidden_count'] ?? 0);

// Daftar alumni terbaru sesuai filter
$recentAlumni = $db->select("
    SELECT a.id, a.nama_lengkap, a.jurusan, a.tahun_lulus, a.status_utama,
           a.nama_perusahaan, a.nama_pt, a.nama_usaha, a.created_at, u.email
    FROM alumni a
    JOIN users u ON u.id = a.user_id
    WHERE $cohortSqlWhere
    ORDER BY a.created_at DESC, a.id DESC
    LIMIT 10
", $cohortParams);

// Export CSV (alumni lengkap atau ringkasan jurusan)
$exportMode = $_GET['export'] ?? '';
if (in_array($exportMode, ['csv', 'csv_alumni', 'csv_ringkasan'], true)) {
    header('Content-Type: text/csv; charset=utf-8');
    header('Cache-Control: no-store');
    $output = fopen('php://output', 'wb');
    fwrite($output, "\xEF\xBB\xBF");

    if ($exportMode === 'csv_ringkasan') {
        header('Content-Disposition: attachment; filename="ringkasan_jurusan_' . date('Y-m-d') . '.csv"');
        fputcsv($output, ['Jurusan', 'Total Alumni', 'Persentase (%)', 'Bekerja / Wirausaha', 'Melanjutkan Kuliah', 'Respons Tracer Study'], ',', '"', '');
        foreach ($majorBreakdown as $mRow) {
            $pct = $totalAlumni > 0 ? round(((int) $mRow['total'] / $totalAlumni) * 100, 1) : 0;
            fputcsv($output, [
                reportCsvCell($mRow['jurusan']),
                (int) $mRow['total'],
                $pct,
                (int) $mRow['working_count'],
                (int) $mRow['study_count'],
                (int) $mRow['tracer_count'],
            ], ',', '"', '');
        }
    } else {
        header('Content-Disposition: attachment; filename="laporan_alumni_' . date('Y-m-d') . '.csv"');
        $exportRows = $db->select("
            SELECT a.id, a.nisn, a.nama_lengkap, a.jurusan, a.tahun_lulus,
                   a.status_utama, a.nama_perusahaan, a.posisi, a.nama_pt, a.nama_usaha,
                   a.no_hp, u.email, a.created_at
            FROM alumni a
            JOIN users u ON u.id = a.user_id
            WHERE $cohortSqlWhere
            ORDER BY a.tahun_lulus DESC, a.nama_lengkap ASC, a.id ASC
        ", $cohortParams);
        fputcsv($output, ['ID', 'NISN', 'Nama Lengkap', 'Jurusan', 'Tahun Lulus', 'Status Karier', 'Perusahaan', 'Posisi', 'Kampus PT', 'Nama Usaha', 'No HP', 'Email', 'Tanggal Daftar'], ',', '"', '');
        foreach ($exportRows as $row) {
            $careerText = $careerLabels[$row['status_utama'] ?? '']['label'] ?? ($row['status_utama'] ?? '-');
            $row['status_utama'] = $careerText;
            fputcsv($output, array_map('reportCsvCell', array_values($row)), ',', '"', '');
        }
    }

    fclose($output);
    exit;
}

$pageTitle = 'Laporan & Statistik Portal';
$pageSubtitle = 'Rekapitulasi alumni, partisipasi tracer study, dan penyaluran kerja BKK SMK Pasundan 2 Bandung';

$yearChartPayload = array_map(static fn(array $r): array => [
    'tahun' => (string) $r['tahun'],
    'total' => (int) $r['total'],
], $alumniByYear);

$careerChartPayload = [];
foreach ($careerLabels as $cKey => $cMeta) {
    $careerChartPayload[] = [
        'key' => $cKey,
        'label' => $cMeta['label'],
        'total' => (int) ($careerStatusCounts[$cKey] ?? 0),
        'color' => $cMeta['color'],
    ];
}

require_once __DIR__ . '/../../templates/header.php';
require_once __DIR__ . '/../../templates/sidebar.php';
?>
<div class="admin-reports">
    <!-- Toolbar Filter & Aksi -->
    <section class="report-panel report-toolbar" aria-labelledby="report-toolbar-heading">
        <div class="report-toolbar-top">
            <div>
                <h2 id="report-toolbar-heading" class="report-toolbar-title">Filter &amp; Ekspor Laporan</h2>
                <p class="report-toolbar-sub">
                    Menampilkan <strong><?= number_format($totalAlumni, 0, ',', '.') ?></strong> alumni aktif<?= $activeFilters ? ' sesuai filter aktif' : ' dari seluruh angkatan' ?>
                    <?php if ($selectedForm): ?>
                        · Periode Tracer: <strong><?= e((string) $selectedForm['tahun_ajaran']) ?></strong>
                    <?php endif; ?>
                </p>
            </div>
            <div class="report-actions">
                <a class="report-btn" href="<?= e(adminReportUrl($reportPath, $activeFilters + ['export' => 'csv_ringkasan'])) ?>">
                    <?= reportIconSvg('M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z') ?>
                    <span>Export Ringkasan</span>
                </a>
                <a class="report-btn" href="<?= e(adminReportUrl($reportPath, $activeFilters + ['export' => 'csv_alumni'])) ?>">
                    <?= reportIconSvg('M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4') ?>
                    <span>Export CSV Alumni</span>
                </a>
                <button type="button" onclick="window.print()" class="report-btn is-primary">
                    <?= reportIconSvg('M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z') ?>
                    <span>Cetak Laporan</span>
                </button>
            </div>
        </div>

        <form method="GET" action="<?= e(base_url($reportPath)) ?>" class="report-filter-form">
            <div class="report-field">
                <label for="filter-tahun">Tahun Lulus</label>
                <select id="filter-tahun" name="tahun">
                    <option value="">Semua Tahun</option>
                    <?php foreach ($yearOptions as $yearOpt): ?>
                        <option value="<?= e((string) $yearOpt) ?>" <?= $selectedYear === (string) $yearOpt ? 'selected' : '' ?>>
                            Angkatan <?= e((string) $yearOpt) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="report-field">
                <label for="filter-jurusan">Jurusan</label>
                <select id="filter-jurusan" name="jurusan">
                    <option value="">Semua Jurusan</option>
                    <?php foreach ($majorOptions as $majorOpt): ?>
                        <option value="<?= e((string) $majorOpt) ?>" <?= $selectedMajor === (string) $majorOpt ? 'selected' : '' ?>>
                            <?= e((string) $majorOpt) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="report-field">
                <label for="filter-karier">Status Karier</label>
                <select id="filter-karier" name="karier">
                    <option value="">Semua Status</option>
                    <?php foreach ($careerLabels as $cKey => $cMeta): ?>
                        <option value="<?= e($cKey) ?>" <?= $selectedCareer === $cKey ? 'selected' : '' ?>>
                            <?= e($cMeta['label']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="report-field">
                <label for="filter-form">Periode Tracer Study</label>
                <select id="filter-form" name="form">
                    <?php if (!$tracerForms): ?>
                        <option value="">Belum ada periode</option>
                    <?php else: ?>
                        <?php foreach ($tracerForms as $fOpt): ?>
                            <option value="<?= (int) $fOpt['id'] ?>" <?= $selectedFormId === (int) $fOpt['id'] ? 'selected' : '' ?>>
                                <?= e((string) $fOpt['tahun_ajaran']) ?><?= $fOpt['status'] === 'active' ? ' (Aktif)' : '' ?>
                            </option>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </select>
            </div>

            <div class="report-filter-actions">
                <button type="submit" class="report-btn is-primary">Terapkan</button>
                <?php if ($selectedYear !== '' || $selectedMajor !== '' || $selectedCareer !== '' || $requestedFormId): ?>
                    <a class="report-btn" href="<?= e(base_url($reportPath)) ?>">Reset</a>
                <?php endif; ?>
            </div>
        </form>

        <?php if ($selectedYear !== '' || $selectedMajor !== '' || $selectedCareer !== ''): ?>
            <div class="report-active-chips" aria-label="Filter aktif">
                <?php if ($selectedYear !== ''): ?>
                    <span class="report-chip">Angkatan: <?= e($selectedYear) ?></span>
                <?php endif; ?>
                <?php if ($selectedMajor !== ''): ?>
                    <span class="report-chip">Jurusan: <?= e($selectedMajor) ?></span>
                <?php endif; ?>
                <?php if ($selectedCareer !== ''): ?>
                    <span class="report-chip">Status: <?= e($careerLabels[$selectedCareer]['label']) ?></span>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </section>

    <!-- 4 KPI Utama dengan Drill-down Link -->
    <section class="report-kpi-grid" aria-label="Ringkasan statistik utama">
        <?php
        $kpiCards = [
            [
                'label' => $activeFilters ? 'Alumni Sesuai Filter' : 'Alumni Aktif',
                'value' => number_format($totalAlumni, 0, ',', '.'),
                'note' => 'Dari ' . number_format($totalAllActiveAlumni, 0, ',', '.') . ' total aktif',
                'link_label' => 'Lihat Alumni →',
                'url' => adminReportUrl('/admin/alumni', ['status' => 'active', 'tahun' => $selectedYear, 'jurusan' => $selectedMajor]),
                'tone' => 'blue',
                'icon' => 'M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z',
            ],
            [
                'label' => 'Mitra BKK Aktif',
                'value' => number_format($totalPerusahaan, 0, ',', '.'),
                'note' => $pendingPerusahaan > 0 ? "$pendingPerusahaan menunggu verifikasi" : 'Perusahaan terverifikasi',
                'link_label' => 'Kelola Mitra →',
                'url' => base_url('/admin/perusahaan' . ($pendingPerusahaan > 0 ? '?status=pending' : '?status=active')),
                'tone' => 'indigo',
                'icon' => 'M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4',
            ],
            [
                'label' => 'Lowongan Aktif',
                'value' => number_format($totalLowongan, 0, ',', '.'),
                'note' => number_format($totalLamaran, 0, ',', '.') . ' lamaran · ' . $lamaranByStatus['diterima'] . ' diterima',
                'link_label' => 'Buka Lowongan →',
                'url' => base_url('/admin/lowongan?status=buka'),
                'tone' => 'emerald',
                'icon' => 'M21 13.255A23.931 23.931 0 0112 15c-3.183 0-6.22-.62-9-1.745M16 6V4a2 2 0 00-2-2h-4a2 2 0 00-2 2v2m4 6h.01M5 20h14a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z',
            ],
            [
                'label' => 'Respons Tracer Study',
                'value' => number_format($tracerResponseCount, 0, ',', '.'),
                'note' => $selectedForm ? "{$tracerRate}% tingkat pengisian ({$selectedForm['tahun_ajaran']})" : 'Belum ada periode aktif',
                'link_label' => 'Lihat Respons →',
                'url' => base_url('/admin/tracer-study' . ($selectedFormId > 0 ? '?form=' . $selectedFormId : '')),
                'tone' => 'amber',
                'icon' => 'M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z',
            ],
        ];
        foreach ($kpiCards as $card):
        ?>
            <a class="report-kpi-card tone-<?= e($card['tone']) ?>" href="<?= e($card['url']) ?>">
                <div class="report-kpi-head">
                    <span class="report-kpi-label"><?= e($card['label']) ?></span>
                    <span class="report-kpi-icon"><?= reportIconSvg($card['icon']) ?></span>
                </div>
                <p class="report-kpi-value"><?= e($card['value']) ?></p>
                <div class="report-kpi-foot">
                    <span><?= e($card['note']) ?></span>
                    <span class="report-kpi-link"><?= e($card['link_label']) ?></span>
                </div>
            </a>
        <?php endforeach; ?>
    </section>

    <!-- Grafik Bar & Doughnut -->
    <div class="report-two-col">
        <section class="report-panel" aria-labelledby="chart-year-title">
            <div class="report-section-head">
                <div>
                    <h2 id="chart-year-title">Alumni per Tahun Lulus</h2>
                    <p>Klik batang tahun pada grafik untuk menyaring laporan angkatan tersebut.</p>
                </div>
                <a class="report-inline-link" href="<?= e(adminReportUrl('/admin/alumni', ['tahun' => $selectedYear, 'jurusan' => $selectedMajor])) ?>">
                    Buka Direktori →
                </a>
            </div>
            <?php if ($yearChartPayload): ?>
                <div class="report-chart-box">
                    <canvas id="yearChart" aria-label="Grafik jumlah alumni per tahun lulus" role="img"></canvas>
                </div>
            <?php else: ?>
                <div class="report-chart-empty">Belum ada data angkatan alumni untuk kombinasi filter saat ini.</div>
            <?php endif; ?>
        </section>

        <section class="report-panel" aria-labelledby="chart-career-title">
            <div class="report-section-head">
                <div>
                    <h2 id="chart-career-title">Distribusi Status Karier Alumni</h2>
                    <p>Proporsi profil karier alumni aktif serta ringkasan status akun.</p>
                </div>
                <a class="report-inline-link" href="<?= e(base_url('/admin/tracer-study' . ($selectedFormId > 0 ? '?form=' . $selectedFormId : ''))) ?>">
                    Detail Tracer →
                </a>
            </div>
            <?php if ($totalAlumni > 0): ?>
                <div class="report-chart-box">
                    <canvas id="careerChart" aria-label="Grafik distribusi status karier alumni" role="img"></canvas>
                </div>
            <?php else: ?>
                <div class="report-chart-empty">Belum ada data status karier alumni pada filter yang dipilih.</div>
            <?php endif; ?>

            <div class="report-account-pills" aria-label="Ringkasan status akun alumni">
                <?php
                $accountPillDefs = [
                    'active' => ['label' => 'Akun Aktif', 'color' => '#10b981'],
                    'pending' => ['label' => 'Menunggu Verifikasi', 'color' => '#f59e0b'],
                    'rejected' => ['label' => 'Ditolak', 'color' => '#ef4444'],
                    'inactive' => ['label' => 'Nonaktif', 'color' => '#64748b'],
                ];
                foreach ($accountPillDefs as $stKey => $stMeta):
                ?>
                    <a class="report-status-pill" href="<?= e(adminReportUrl('/admin/alumni', ['status' => $stKey, 'tahun' => $selectedYear, 'jurusan' => $selectedMajor])) ?>">
                        <span class="report-status-dot" style="background: <?= e($stMeta['color']) ?>"></span>
                        <span><?= e($stMeta['label']) ?>: <strong><?= number_format($accountStatusCounts[$stKey], 0, ',', '.') ?></strong></span>
                    </a>
                <?php endforeach; ?>
            </div>
        </section>
    </div>

    <!-- Status Tracer Study & Profil Karier (Clickable Filter Drill-down) -->
    <section class="report-panel" aria-labelledby="tracer-status-title">
        <div class="report-section-head">
            <div>
                <h2 id="tracer-status-title">Status Karier &amp; Tracer Study</h2>
                <p>Klik kartu status untuk memfilter laporan ini; gunakan pintasan kanan untuk membuka formulir &amp; respons Tracer Study.</p>
            </div>
            <a class="report-inline-link" href="<?= e(base_url('/admin/tracer-study' . ($selectedFormId > 0 ? '?form=' . $selectedFormId : ''))) ?>">
                Kelola Tracer Study →
            </a>
        </div>
        <div class="report-career-grid">
            <?php foreach ($careerLabels as $cKey => $cMeta): ?>
                <?php
                $cohortCount = (int) ($careerStatusCounts[$cKey] ?? 0);
                $tracerCount = (int) ($tracerStatusCounts[$cKey] ?? 0);
                $sharePct = $totalAlumni > 0 ? round(($cohortCount / $totalAlumni) * 100, 1) : 0;
                $isSelected = $selectedCareer === $cKey;
                $nextQuery = $activeFilters;
                if ($isSelected) {
                    unset($nextQuery['karier']);
                } else {
                    $nextQuery['karier'] = $cKey;
                }
                ?>
                <a class="report-career-card tone-<?= e($cMeta['tone']) ?><?= $isSelected ? ' is-selected' : '' ?>"
                   href="<?= e(adminReportUrl($reportPath, $nextQuery)) ?>"
                   title="<?= $isSelected ? 'Klik untuk hapus filter status' : 'Filter laporan status ' . e($cMeta['label']) ?>">
                    <div class="report-career-top">
                        <span class="report-career-icon"><?= reportIconSvg($cMeta['icon']) ?></span>
                        <span class="report-career-share"><?= $sharePct ?>%</span>
                    </div>
                    <div class="report-career-count"><?= number_format($cohortCount, 0, ',', '.') ?></div>
                    <div class="report-career-label"><?= e($cMeta['label']) ?></div>
                    <div class="report-career-meta">Tracer periode ini: <?= number_format($tracerCount, 0, ',', '.') ?> respons</div>
                </a>
            <?php endforeach; ?>
        </div>
    </section>

    <!-- Rekap per Jurusan -->
    <section class="report-panel" aria-labelledby="major-table-title">
        <div class="report-section-head">
            <div>
                <h2 id="major-table-title">Rekap Kinerja per Jurusan</h2>
                <p>Klik nama jurusan untuk membuka daftar lengkap alumni jurusan tersebut di Kelola Alumni.</p>
            </div>
            <a class="report-inline-link" href="<?= e(adminReportUrl('/admin/alumni', ['tahun' => $selectedYear])) ?>">
                Lihat Semua Jurusan →
            </a>
        </div>

        <?php if ($majorBreakdown): ?>
            <div tabindex="0" role="region" aria-labelledby="major-table-title" class="report-table-wrap">
                <table class="report-table">
                    <thead>
                        <tr>
                            <th scope="col">Jurusan</th>
                            <th scope="col">Alumni</th>
                            <th scope="col">Bekerja / Wirausaha</th>
                            <th scope="col">Kuliah</th>
                            <th scope="col">Tracer Terisi</th>
                            <th scope="col">Porsi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($majorBreakdown as $majorRow): ?>
                            <?php
                            $mTotal = (int) $majorRow['total'];
                            $mPct = $totalAlumni > 0 ? round(($mTotal / $totalAlumni) * 100, 1) : 0;
                            $mWorkPct = $mTotal > 0 ? round(((int) $majorRow['working_count'] / $mTotal) * 100) : 0;
                            $mUrl = adminReportUrl('/admin/alumni', [
                                'status' => 'active',
                                'jurusan' => (string) $majorRow['jurusan'],
                                'tahun' => $selectedYear,
                            ]);
                            ?>
                            <tr>
                                <th scope="row">
                                    <a class="report-row-link" href="<?= e($mUrl) ?>">
                                        <?= e((string) $majorRow['jurusan']) ?> →
                                    </a>
                                </th>
                                <td data-label="Alumni"><?= number_format($mTotal, 0, ',', '.') ?></td>
                                <td data-label="Bekerja / Wirausaha">
                                    <span class="report-badge tone-emerald">
                                        <?= number_format((int) $majorRow['working_count'], 0, ',', '.') ?> (<?= $mWorkPct ?>%)
                                    </span>
                                </td>
                                <td data-label="Kuliah"><?= number_format((int) $majorRow['study_count'], 0, ',', '.') ?></td>
                                <td data-label="Tracer Terisi"><?= number_format((int) $majorRow['tracer_count'], 0, ',', '.') ?> / <?= number_format($mTotal, 0, ',', '.') ?></td>
                                <td data-label="Porsi">
                                    <div style="display:flex;align-items:center;gap:.65rem;">
                                        <div class="report-bar-track" aria-hidden="true">
                                            <div class="report-bar-fill" style="width: <?= $mPct ?>%"></div>
                                        </div>
                                        <span><?= $mPct ?>%</span>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php else: ?>
            <div class="report-chart-empty">Tidak ada data jurusan untuk filter yang dipilih.</div>
        <?php endif; ?>
    </section>

    <!-- Operasional BKK & Layanan Portal -->
    <div class="report-two-col">
        <section class="report-panel" aria-labelledby="bkk-pipeline-title">
            <div class="report-section-head">
                <div>
                    <h2 id="bkk-pipeline-title">Pipeline Lamaran &amp; Lowongan BKK</h2>
                    <p>Distribusi status lamaran alumni ke mitra perusahaan BKK.</p>
                </div>
                <a class="report-inline-link" href="<?= e(base_url('/admin/lamaran')) ?>">Kelola Lamaran →</a>
            </div>
            <div class="report-stat-list">
                <?php
                $pipelineItems = [
                    ['label' => 'Lamaran Diterima Perusahaan', 'sub' => 'Alumni lolos seleksi mitra BKK', 'val' => $lamaranByStatus['diterima'], 'url' => base_url('/admin/lamaran')],
                    ['label' => 'Sedang Diproses / Dilihat', 'sub' => $lamaranByStatus['dikirim'] . ' baru dikirim · ' . $lamaranByStatus['dilihat'] . ' dilihat', 'val' => $lamaranByStatus['diproses'] + $lamaranByStatus['dilihat'] + $lamaranByStatus['dikirim'], 'url' => base_url('/admin/lamaran')],
                    ['label' => 'Lowongan Aktif Tersedia', 'sub' => 'Dari total ' . (int) ($jobAgg['total_count'] ?? 0) . ' lowongan tercatat', 'val' => $totalLowongan, 'url' => base_url('/admin/lowongan?status=buka')],
                ];
                foreach ($pipelineItems as $pItem):
                ?>
                    <a class="report-stat-item" href="<?= e($pItem['url']) ?>">
                        <div>
                            <strong><?= e($pItem['label']) ?></strong>
                            <small><?= e($pItem['sub']) ?></small>
                        </div>
                        <span class="report-stat-val"><?= number_format($pItem['val'], 0, ',', '.') ?> →</span>
                    </a>
                <?php endforeach; ?>
            </div>
        </section>

        <section class="report-panel" aria-labelledby="service-summary-title">
            <div class="report-section-head">
                <div>
                    <h2 id="service-summary-title">Layanan Dokumen &amp; Moderasi Komentar</h2>
                    <p>Ringkasan layanan administrasi lulusan serta interaksi komunitas.</p>
                </div>
                <a class="report-inline-link" href="<?= e(base_url('/admin/komentar')) ?>">Kelola Komentar →</a>
            </div>
            <div class="report-stat-list">
                <a class="report-stat-item" href="<?= e(base_url('/admin/dokumen')) ?>">
                    <div>
                        <strong>Pengajuan Dokumen Menunggu</strong>
                        <small><?= $docCounts['disetujui'] + $docCounts['selesai'] ?> disetujui/selesai · <?= $docCounts['ditolak'] ?> ditolak</small>
                    </div>
                    <span class="report-stat-val"><?= number_format($docCounts['menunggu'], 0, ',', '.') ?> →</span>
                </a>
                <a class="report-stat-item" href="<?= e(base_url('/admin/komentar?status=hidden')) ?>">
                    <div>
                        <strong>Komentar Disembunyikan Filter</strong>
                        <small>Terkena moderasi kata tidak pantas / spam</small>
                    </div>
                    <span class="report-stat-val"><?= number_format($hiddenComments, 0, ',', '.') ?> →</span>
                </a>
                <a class="report-stat-item" href="<?= e(base_url('/admin/komentar?status=published')) ?>">
                    <div>
                        <strong>Komentar Publik Aktif</strong>
                        <small>Tampil di halaman Berita &amp; Lowongan Kerja</small>
                    </div>
                    <span class="report-stat-val"><?= number_format($publishedComments, 0, ',', '.') ?> →</span>
                </a>
            </div>
        </section>
    </div>

    <!-- Daftar Alumni Terbaru sesuai Filter -->
    <section class="report-panel" aria-labelledby="recent-alumni-title">
        <div class="report-section-head">
            <div>
                <h2 id="recent-alumni-title">Alumni Terbaru <?= $activeFilters ? '(Sesuai Filter)' : '' ?></h2>
                <p>Klik nama alumni untuk membuka halaman profil detail beserta data tracer dan dokumen.</p>
            </div>
            <a class="report-inline-link" href="<?= e(adminReportUrl('/admin/alumni', ['status' => 'active', 'tahun' => $selectedYear, 'jurusan' => $selectedMajor])) ?>">
                Lihat Direktori Lengkap →
            </a>
        </div>

        <?php if ($recentAlumni): ?>
            <div tabindex="0" role="region" aria-labelledby="recent-alumni-title" class="report-table-wrap">
                <table class="report-table">
                    <thead>
                        <tr>
                            <th scope="col">Nama Lengkap</th>
                            <th scope="col">Jurusan</th>
                            <th scope="col">Angkatan</th>
                            <th scope="col">Status &amp; Instansi</th>
                            <th scope="col">Tanggal Daftar</th>
                            <th scope="col">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($recentAlumni as $alum): ?>
                            <?php
                            $cKey = (string) ($alum['status_utama'] ?? '');
                            $cMeta = $careerLabels[$cKey] ?? ['label' => 'Belum diisi', 'tone' => 'slate'];
                            $instansi = match ($cKey) {
                                'bekerja' => $alum['nama_perusahaan'] ?? '',
                                'kuliah' => $alum['nama_pt'] ?? '',
                                'wirausaha' => $alum['nama_usaha'] ?? '',
                                default => '',
                            };
                            $detailUrl = base_url('/admin/alumni/detail?id=' . (int) $alum['id']);
                            $daftarDate = !empty($alum['created_at']) ? format_date((string) $alum['created_at']) : '-';
                            ?>
                            <tr>
                                <th scope="row">
                                    <a class="report-row-link" href="<?= e($detailUrl) ?>">
                                        <?= e((string) ($alum['nama_lengkap'] ?: $alum['email'])) ?>
                                    </a>
                                    <div style="font-size:.76rem;font-weight:500;color:#526581;">
                                        <?= e((string) ($alum['email'] ?? '-')) ?>
                                    </div>
                                </th>
                                <td data-label="Jurusan"><?= e((string) ($alum['jurusan'] ?: '-')) ?></td>
                                <td data-label="Angkatan"><?= e((string) ($alum['tahun_lulus'] ?: '-')) ?></td>
                                <td data-label="Status">
                                    <div style="display:grid;justify-items:start;gap:.2rem;">
                                        <span class="report-badge tone-<?= e($cMeta['tone']) ?>"><?= e($cMeta['label']) ?></span>
                                        <?php if ($instansi !== ''): ?>
                                            <span style="font-size:.76rem;color:#526581;"><?= e((string) $instansi) ?></span>
                                        <?php endif; ?>
                                    </div>
                                </td>
                                <td data-label="Tanggal Daftar"><?= e($daftarDate) ?></td>
                                <td data-label="Aksi">
                                    <a class="report-inline-link" href="<?= e($detailUrl) ?>">Detail →</a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php else: ?>
            <div class="report-chart-empty">Tidak ada alumni yang cocok dengan filter saat ini.</div>
        <?php endif; ?>
    </section>
</div>
<?php
require_once __DIR__ . '/../../templates/footer_sidebar.php';
?>
<script>
document.addEventListener('DOMContentLoaded', function () {
    if (typeof Chart === 'undefined') return;

    const yearData = <?= json_encode($yearChartPayload, JSON_UNESCAPED_UNICODE) ?>;
    const yearCanvas = document.getElementById('yearChart');
    if (yearCanvas && yearData.length) {
        const currentYear = <?= json_encode($selectedYear) ?>;
        const baseQuery = <?= json_encode(array_filter(['jurusan' => $selectedMajor, 'karier' => $selectedCareer, 'form' => $requestedFormId ? (string) $selectedFormId : ''])) ?>;
        new Chart(yearCanvas.getContext('2d'), {
            type: 'bar',
            data: {
                labels: yearData.map(item => 'Angkatan ' + item.tahun),
                datasets: [{
                    label: 'Jumlah Alumni',
                    data: yearData.map(item => item.total),
                    backgroundColor: yearData.map(item => item.tahun === currentYear ? '#0f39a6' : '#174fd3'),
                    borderRadius: 8,
                    maxBarThickness: 48
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                onClick: function (event, elements) {
                    if (!elements.length) return;
                    const clickedYear = yearData[elements[0].index]?.tahun;
                    if (!clickedYear) return;
                    const params = new URLSearchParams(baseQuery);
                    if (clickedYear !== currentYear) {
                        params.set('tahun', clickedYear);
                    }
                    const qs = params.toString();
                    window.location.href = <?= json_encode(base_url($reportPath)) ?> + (qs ? '?' + qs : '');
                },
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        callbacks: {
                            afterLabel: () => 'Klik untuk filter angkatan ini'
                        }
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: { stepSize: 1, precision: 0 },
                        grid: { color: '#eef2f8' }
                    },
                    x: {
                        grid: { display: false }
                    }
                }
            }
        });
    }

    const careerData = <?= json_encode($careerChartPayload, JSON_UNESCAPED_UNICODE) ?>.filter(item => item.total > 0);
    const careerCanvas = document.getElementById('careerChart');
    if (careerCanvas && careerData.length) {
        new Chart(careerCanvas.getContext('2d'), {
            type: 'doughnut',
            data: {
                labels: careerData.map(item => item.label),
                datasets: [{
                    data: careerData.map(item => item.total),
                    backgroundColor: careerData.map(item => item.color),
                    borderWidth: 2,
                    borderColor: '#ffffff'
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                cutout: '62%',
                plugins: {
                    legend: {
                        position: 'bottom',
                        labels: {
                            usePointStyle: true,
                            padding: 16
                        }
                    }
                }
            }
        });
    }
});
</script>
<?php
require_once __DIR__ . '/../../templates/footer.php';
?>
