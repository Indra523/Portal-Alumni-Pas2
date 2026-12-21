<?php
/**
 * =====================================================
 * ADMIN - ANALITIK & MANAJEMEN TRACER STUDY VOKASI
 * =====================================================
 */

requireRole('admin');
require_once __DIR__ . '/../../lib/tracer_study.php';

$db = db();
$userId = getUserId();

// Daftar semua periode survei
$forms = $db->select('SELECT * FROM tracer_study_forms ORDER BY tahun_survei DESC, id DESC');

// Periode terpilih (prioritas: ?form_id -> aktif -> terbaru)
$requestedFormId = filter_var($_GET['form_id'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$selectedForm = null;
foreach ($forms as $f) {
    if ($requestedFormId && (int) $f['id'] === $requestedFormId) {
        $selectedForm = $f;
        break;
    }
}
if (!$selectedForm) {
    foreach ($forms as $f) {
        if (($f['status'] ?? '') === 'active') {
            $selectedForm = $f;
            break;
        }
    }
}
if (!$selectedForm && !empty($forms)) {
    $selectedForm = $forms[0];
}
$selectedFormId = (int) ($selectedForm['id'] ?? 0);

// Aksi POST manajemen periode
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrfVerify();
    $action = trim((string) ($_POST['action'] ?? ''));

    if ($action === 'create_form' || $action === 'update_form') {
        $editId = $action === 'update_form'
            ? (int) ($_POST['form_id'] ?? 0)
            : 0;
        $judul = mb_substr(trim((string) ($_POST['judul'] ?? '')), 0, 200);
        $tahunAjaran = mb_substr(trim((string) ($_POST['tahun_ajaran'] ?? '')), 0, 20);
        $tahunSurvei = filter_var($_POST['tahun_survei'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 2000, 'max_range' => 2100]]);
        $targetLulus = trim((string) ($_POST['target_tahun_lulus'] ?? ''));
        $umpAcuan = filter_var(preg_replace('/[^\d]/', '', (string) ($_POST['ump_acuan'] ?? '')), FILTER_VALIDATE_INT, ['options' => ['min_range' => 500000]]);
        $tglMulai = trim((string) ($_POST['tanggal_mulai'] ?? ''));
        $tglSelesai = trim((string) ($_POST['tanggal_selesai'] ?? ''));
        $statusBaru = ($_POST['status'] ?? 'closed') === 'active' ? 'active' : 'closed';

        if ($judul === '' || $tahunAjaran === '' || !$tahunSurvei || !$umpAcuan) {
            setFlash('error', 'Judul periode, tahun ajaran, tahun pelaksanaan survei, dan UMP acuan wajib diisi dengan valid.');
            redirect('/admin/tracer-study' . ($selectedFormId ? '?form_id=' . $selectedFormId : ''));
        }

        $targetLulusParam = ($targetLulus !== '' && preg_match('/^\d{4}$/', $targetLulus)) ? (int) $targetLulus : null;
        $mulaiParam = preg_match('/^\d{4}-\d{2}-\d{2}$/', $tglMulai) ? $tglMulai : null;
        $selesaiParam = preg_match('/^\d{4}-\d{2}-\d{2}$/', $tglSelesai) ? $tglSelesai : null;

        if ($action === 'create_form') {
            $newId = $db->insert(
                'INSERT INTO tracer_study_forms (judul, tahun_ajaran, tahun_survei, target_tahun_lulus, ump_acuan, tanggal_mulai, tanggal_selesai, status)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?)',
                [$judul, $tahunAjaran, (int) $tahunSurvei, $targetLulusParam, (int) $umpAcuan, $mulaiParam, $selesaiParam, $statusBaru]
            );
            logActivity($userId, 'create_tracer_form', "Form ID: $newId ($judul)");
            setFlash('success', 'Periode Tracer Study baru berhasil dibuat.');
            redirect('/admin/tracer-study?form_id=' . $newId);
        } elseif ($editId > 0) {
            $db->update(
                'UPDATE tracer_study_forms SET judul = ?, tahun_ajaran = ?, tahun_survei = ?, target_tahun_lulus = ?, ump_acuan = ?, tanggal_mulai = ?, tanggal_selesai = ?, status = ? WHERE id = ?',
                [$judul, $tahunAjaran, (int) $tahunSurvei, $targetLulusParam, (int) $umpAcuan, $mulaiParam, $selesaiParam, $statusBaru, $editId]
            );
            logActivity($userId, 'update_tracer_form', "Form ID: $editId ($judul)");
            setFlash('success', 'Konfigurasi periode Tracer Study berhasil diperbarui.');
            redirect('/admin/tracer-study?form_id=' . $editId);
        }
    } elseif ($action === 'toggle_status') {
        $targetFormId = (int) ($_POST['form_id'] ?? 0);
        $nextStatus = ($_POST['next_status'] ?? 'closed') === 'active' ? 'active' : 'closed';
        if ($targetFormId > 0) {
            $db->update('UPDATE tracer_study_forms SET status = ? WHERE id = ?', [$nextStatus, $targetFormId]);
            logActivity($userId, 'toggle_tracer_form', "Form ID: $targetFormId -> $nextStatus");
            setFlash('success', $nextStatus === 'active' ? 'Periode Tracer Study dibuka kembali untuk alumni.' : 'Periode Tracer Study berhasil ditutup.');
            redirect('/admin/tracer-study?form_id=' . $targetFormId);
        }
    }
}

// Ambil seluruh respons untuk periode terpilih beserta status DUDI
$umpAcuan = (float) ($selectedForm['ump_acuan'] ?? TRACER_DEFAULT_UMP);
$targetTahunFilter = !empty($selectedForm['target_tahun_lulus']) ? (string) $selectedForm['target_tahun_lulus'] : '';

$targetSql = "SELECT a.id, a.nama_lengkap, a.nisn, a.jurusan, a.tahun_lulus, a.no_hp, u.email
              FROM alumni a
              JOIN users u ON a.user_id = u.id
              WHERE u.status = 'active'";
$targetParams = [];
if ($targetTahunFilter !== '') {
    $targetSql .= ' AND a.tahun_lulus = ?';
    $targetParams[] = $targetTahunFilter;
}
$targetSql .= ' ORDER BY a.tahun_lulus DESC, a.nama_lengkap ASC';
$targetAlumni = $selectedForm ? $db->select($targetSql, $targetParams) : [];

$rawResponses = $selectedForm ? $db->select(
    "SELECT r.*, a.nama_lengkap, a.nisn, a.jurusan, a.tahun_lulus, u.email,
            d.status AS dudi_status, d.skor_rata AS dudi_score, d.token AS dudi_token
     FROM tracer_study_responses r
     JOIN alumni a ON r.alumni_id = a.id
     JOIN users u ON a.user_id = u.id
     LEFT JOIN tracer_study_dudi_evaluations d ON d.response_id = r.id
     WHERE r.form_id = ?
     ORDER BY r.submitted_at DESC, r.id DESC",
    [$selectedFormId]
) : [];

$normalizedRows = [];
$respondedAlumniIds = [];
foreach ($rawResponses as $r) {
    $norm = tracerNormalizeResponse($r, $umpAcuan);
    $normalizedRows[] = $norm;
    $respondedAlumniIds[$norm['alumni_id']] = true;
}

// Hitung populasi sasaran: alumni approved target (+ jika responden ada di luar target angkatan, pastikan tetap terhitung)
$notRespondedList = [];
$targetIdSet = [];
foreach ($targetAlumni as $ta) {
    $aid = (int) $ta['id'];
    $targetIdSet[$aid] = true;
    if (!isset($respondedAlumniIds[$aid])) {
        $notRespondedList[] = $ta;
    }
}
$targetPopulation = count($targetAlumni);
if ($targetTahunFilter === '') {
    foreach ($respondedAlumniIds as $aid => $_) {
        if (!isset($targetIdSet[$aid])) {
            $targetPopulation++;
        }
    }
} else {
    // Jika form punya target angkatan spesifik, pastikan denominator populasi tidak pernah < jumlah respons pada form
    $targetPopulation = max($targetPopulation, count($normalizedRows));
}

$dudiRows = $selectedForm ? $db->select(
    "SELECT d.*, a.nama_lengkap, a.jurusan, a.tahun_lulus
     FROM tracer_study_dudi_evaluations d
     JOIN alumni a ON d.alumni_id = a.id
     WHERE d.form_id = ?
     ORDER BY (d.status = 'submitted') DESC, d.submitted_at DESC, d.id DESC",
    [$selectedFormId]
) : [];

$dudiSubmittedRows = array_values(array_filter($dudiRows, static fn(array $d): bool => ($d['status'] ?? '') === 'submitted'));
$dudiPendingCount = count($dudiRows) - count($dudiSubmittedRows);

$analytics = tracerComputeAnalytics($normalizedRows, $targetPopulation, $dudiSubmittedRows, $dudiPendingCount, $umpAcuan);

// Export CSV Lengkap (UTF-8 BOM untuk kompatibilitas Excel)
if (($_GET['export'] ?? '') === 'csv' && $selectedForm) {
    $filename = 'tracer-study-' . preg_replace('/[^a-zA-Z0-9_-]/', '-', (string) $selectedForm['tahun_ajaran']) . '-' . date('Ymd') . '.csv';
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    echo "\xEF\xBB\xBF";
    $out = fopen('php://output', 'w');
    fputcsv($out, [
        'ID Respons', 'Versi Skema', 'Periode', 'Tahun Survei', 'Nama Alumni', 'NISN', 'Email', 'Jurusan', 'Tahun Lulus',
        'Kombinasi Aktivitas', 'Status Utama', 'Perusahaan / Usaha / Perguruan Tinggi', 'Jabatan / Prodi',
        'Tanggal Lulus', 'Tanggal Mulai', 'Masa Tunggu (Bulan)', 'Sumber Masa Tunggu', 'Keselarasan Jurusan',
        'Pendapatan / Keuntungan (Rp)', 'Keterangan Gaji/Omset', 'Status UMP', 'Sertifikat Kompetensi',
        'Durasi PKL', 'Manfaat PKL (1-5)', 'Relevansi Kurikulum (1-5)', 'Status DUDI', 'Skor Kepuasan DUDI',
        'Saran Kurikulum', 'Waktu Pengisian'
    ]);

    foreach ($normalizedRows as $item) {
        $ans = $item['answers'];
        $orgName = $ans['nama_perusahaan'] ?? ($ans['nama_usaha'] ?? ($ans['nama_pt'] ?? '-'));
        $roleOrProdi = $ans['jabatan'] ?? ($ans['bidang_usaha_wirausaha'] ?? ($ans['prodi'] ?? '-'));
        $startDate = $ans['tanggal_mulai_kerja'] ?? ($ans['tanggal_mulai_usaha'] ?? ($ans['tanggal_mulai_kuliah'] ?? '-'));
        $umpStatus = match ($item['income_vs_ump']) {
            'above' => '>= UMP',
            'below' => '< UMP',
            default => '-',
        };
        fputcsv($out, [
            $item['id'],
            'v' . $item['schema_version'],
            $selectedForm['tahun_ajaran'],
            (int) ($selectedForm['tahun_survei'] ?? date('Y')),
            $item['nama_lengkap'],
            $item['nisn'],
            $item['email'],
            $item['jurusan'],
            $item['tahun_lulus'],
            $item['kombinasi_label'],
            $item['status_utama'],
            $orgName,
            $roleOrProdi,
            $ans['tanggal_lulus'] ?? '-',
            $startDate,
            $item['wait_months'] !== null ? $item['wait_months'] : '-',
            $item['wait_source'] ?? '-',
            $item['alignment_label'],
            $item['income_amount'] !== null ? $item['income_amount'] : '-',
            $item['income_formatted'],
            $umpStatus,
            TRACER_CERTIFICATION_OPTIONS[$item['cert_status']] ?? ($item['cert_status'] ?: '-'),
            $ans['pkl_durasi'] ?? '-',
            $ans['pkl_kesesuaian'] ?? '-',
            $item['relevansi'] ?? '-',
            $item['dudi_status'] ?: '-',
            $item['dudi_score'] !== null ? $item['dudi_score'] : '-',
            $ans['saran_kurikulum'] ?? '',
            $item['submitted_at'],
        ]);
    }
    fclose($out);
    exit;
}

// Filter Tab & Pencarian
$activeTab = in_array($_GET['tab'] ?? '', ['responden', 'belum', 'dudi'], true) ? (string) $_GET['tab'] : 'responden';
$searchQ = mb_substr(trim((string) ($_GET['q'] ?? '')), 0, 120);
$filterJurusan = trim((string) ($_GET['jurusan'] ?? ''));
$filterTahun = trim((string) ($_GET['tahun'] ?? ''));
$filterAktivitas = trim((string) ($_GET['aktivitas'] ?? ''));
$filterDudiStatus = trim((string) ($_GET['dudi_status'] ?? ''));

$jurusanOptions = array_values(array_filter(array_map(
    static fn(array $r): string => trim((string) ($r['jurusan'] ?? '')),
    $db->select("SELECT DISTINCT jurusan FROM alumni WHERE jurusan IS NOT NULL AND jurusan <> '' ORDER BY jurusan")
)));
$yearOptions = array_values(array_unique(array_filter(array_map(
    static fn(array $r): string => (string) ($r['tahun_lulus'] ?? ''),
    array_merge($targetAlumni, $rawResponses)
))));
rsort($yearOptions);

$filteredResponden = array_values(array_filter($normalizedRows, static function (array $item) use ($searchQ, $filterJurusan, $filterTahun, $filterAktivitas): bool {
    if ($filterJurusan !== '' && $item['jurusan'] !== $filterJurusan) return false;
    if ($filterTahun !== '' && $item['tahun_lulus'] !== $filterTahun) return false;
    if ($filterAktivitas !== '' && $item['kombinasi'] !== $filterAktivitas) return false;
    if ($searchQ !== '') {
        $needle = mb_strtolower($searchQ);
        $ans = $item['answers'];
        $hay = mb_strtolower(implode(' ', [
            $item['nama_lengkap'],
            $item['nisn'],
            $item['jurusan'],
            (string) ($ans['nama_perusahaan'] ?? ''),
            (string) ($ans['nama_usaha'] ?? ''),
            (string) ($ans['nama_pt'] ?? ''),
        ]));
        if (!str_contains($hay, $needle)) return false;
    }
    return true;
}));

$filteredBelum = array_values(array_filter($notRespondedList, static function (array $a) use ($searchQ, $filterJurusan, $filterTahun): bool {
    if ($filterJurusan !== '' && ($a['jurusan'] ?? '') !== $filterJurusan) return false;
    if ($filterTahun !== '' && (string) ($a['tahun_lulus'] ?? '') !== $filterTahun) return false;
    if ($searchQ !== '') {
        $needle = mb_strtolower($searchQ);
        $hay = mb_strtolower(implode(' ', [$a['nama_lengkap'] ?? '', $a['nisn'] ?? '', $a['email'] ?? '']));
        if (!str_contains($hay, $needle)) return false;
    }
    return true;
}));

$filteredDudi = array_values(array_filter($dudiRows, static function (array $d) use ($searchQ, $filterJurusan, $filterDudiStatus): bool {
    if ($filterJurusan !== '' && ($d['jurusan'] ?? '') !== $filterJurusan) return false;
    if ($filterDudiStatus !== '' && ($d['status'] ?? '') !== $filterDudiStatus) return false;
    if ($searchQ !== '') {
        $needle = mb_strtolower($searchQ);
        $hay = mb_strtolower(implode(' ', [$d['nama_lengkap'] ?? '', $d['nama_perusahaan'] ?? '', $d['nama_penilai'] ?? '']));
        if (!str_contains($hay, $needle)) return false;
    }
    return true;
}));

$perPage = 15;
$reqPage = max(1, (int) ($_GET['page'] ?? 1));
$makeSubPag = static function (array $items, string $tabName) use ($activeTab, $perPage, $reqPage): array {
    $total = count($items);
    $totalPages = max(1, (int) ceil($total / $perPage));
    $curPage = ($activeTab === $tabName) ? min($reqPage, $totalPages) : 1;
    $offset = ($curPage - 1) * $perPage;
    return [
        'total' => $total,
        'total_pages' => $totalPages,
        'current_page' => $curPage,
        'items' => array_slice($items, $offset, $perPage),
    ];
};
$pagResponden = $makeSubPag($filteredResponden, 'responden');
$pagBelum = $makeSubPag($filteredBelum, 'belum');
$pagDudi = $makeSubPag($filteredDudi, 'dudi');

$buildUrl = static function (array $overrides = []) use ($selectedFormId, $activeTab, $searchQ, $filterJurusan, $filterTahun, $filterAktivitas, $filterDudiStatus): string {
    $params = array_merge([
        'form_id' => $selectedFormId ?: null,
        'tab' => $activeTab,
        'q' => $searchQ !== '' ? $searchQ : null,
        'jurusan' => $filterJurusan !== '' ? $filterJurusan : null,
        'tahun' => $filterTahun !== '' ? $filterTahun : null,
        'aktivitas' => $filterAktivitas !== '' ? $filterAktivitas : null,
        'dudi_status' => $filterDudiStatus !== '' ? $filterDudiStatus : null,
    ], $overrides);
    $clean = array_filter($params, static fn($v): bool => $v !== null && $v !== '');
    return base_url('/admin/tracer-study' . ($clean ? '?' . http_build_query($clean) : ''));
};

$pageTitle = 'Analitik Tracer Study';
$pageSubtitle = 'Indikator Vokasi Kemendikdasmen, Perpres 68/2022, Rapor Pendidikan & Evaluasi DUDI';
?>
<?php require __DIR__ . '/../../templates/header.php'; ?>
<?php require __DIR__ . '/../../templates/sidebar.php'; ?>

<div class="tracer-admin" x-data="{ showCreateForm: false, showEditForm: false }">

    <!-- Kontrol Periode & Ekspor -->
    <section class="tracer-card">
        <div class="tracer-period-header">
            <div class="tracer-period-info">
                <span class="tracer-period-eyebrow">Periode Survei Terpilih</span>
                <?php if ($selectedForm): ?>
                    <h2 class="tracer-period-title"><?= e((string) $selectedForm['judul']) ?></h2>
                    <div class="tracer-period-badges">
                        <span class="tracer-pill <?= ($selectedForm['status'] ?? '') === 'active' ? 'is-emerald' : 'is-slate' ?>">
                            <?= ($selectedForm['status'] ?? '') === 'active' ? 'Periode Aktif' : 'Periode Ditutup' ?>
                        </span>
                        <span class="tracer-pill is-slate">TA <?= e((string) $selectedForm['tahun_ajaran']) ?> · Survei <?= (int) ($selectedForm['tahun_survei'] ?? date('Y')) ?></span>
                        <span class="tracer-pill is-blue">
                            Target: <?= !empty($selectedForm['target_tahun_lulus']) ? 'Angkatan ' . e((string) $selectedForm['target_tahun_lulus']) : 'Semua Angkatan' ?>
                        </span>
                        <span class="tracer-pill is-violet">
                            UMP Acuan: <?= e(format_rupiah($umpAcuan)) ?>
                        </span>
                        <?php if (!empty($selectedForm['tanggal_mulai']) || !empty($selectedForm['tanggal_selesai'])): ?>
                            <span class="tracer-pill is-slate">
                                <?= !empty($selectedForm['tanggal_mulai']) ? e(format_date((string) $selectedForm['tanggal_mulai'], 'd M Y')) : '—' ?>
                                s.d.
                                <?= !empty($selectedForm['tanggal_selesai']) ? e(format_date((string) $selectedForm['tanggal_selesai'], 'd M Y')) : '—' ?>
                            </span>
                        <?php endif; ?>
                    </div>
                <?php else: ?>
                    <h2 class="tracer-period-title">Belum ada periode survei dibuat</h2>
                <?php endif; ?>
            </div>

            <div class="tracer-period-actions">
                <?php if ($selectedForm): ?>
                    <form method="POST" action="" style="display:inline;">
                        <?= csrfField() ?>
                        <input type="hidden" name="action" value="toggle_status">
                        <input type="hidden" name="form_id" value="<?= $selectedFormId ?>">
                        <input type="hidden" name="next_status" value="<?= ($selectedForm['status'] ?? '') === 'active' ? 'closed' : 'active' ?>">
                        <button type="submit" class="tracer-btn <?= ($selectedForm['status'] ?? '') === 'active' ? 'is-danger' : 'is-success' ?>">
                            <?= ($selectedForm['status'] ?? '') === 'active' ? 'Tutup Periode' : 'Aktifkan Periode' ?>
                        </button>
                    </form>
                    <button type="button" @click="showEditForm = !showEditForm; showCreateForm = false" class="tracer-btn">
                        Edit Konfigurasi
                    </button>
                    <a href="<?= e($buildUrl(['export' => 'csv', 'page' => null])) ?>" class="tracer-btn">
                        Ekspor CSV/Excel
                    </a>
                <?php endif; ?>
                <button type="button" @click="showCreateForm = !showCreateForm; showEditForm = false" class="tracer-btn is-primary">
                    + Buat Periode
                </button>
            </div>
        </div>

        <?php if (!empty($forms)): ?>
            <form method="GET" action="<?= e(base_url('/admin/tracer-study')) ?>" class="tracer-period-switcher">
                <label for="select-period">Ganti Periode Survei:</label>
                <select id="select-period" name="form_id" onchange="this.form.submit()" class="tracer-select" style="flex:1 1 280px;min-width:0;max-width:100%;">
                    <?php foreach ($forms as $f): ?>
                        <option value="<?= (int) $f['id'] ?>" <?= (int) $f['id'] === $selectedFormId ? 'selected' : '' ?>>
                            <?= e((string) $f['tahun_ajaran']) ?> (Survei <?= (int) ($f['tahun_survei'] ?? date('Y')) ?>) — <?= e(truncate((string) $f['judul'], 58)) ?> · <?= ($f['status'] ?? '') === 'active' ? 'Aktif' : 'Ditutup' ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </form>
        <?php endif; ?>

        <!-- Form Buat Periode Baru -->
        <div x-show="showCreateForm" x-cloak style="margin-top:1.1rem;padding-top:1.1rem;border-top:1px solid #e2e8f0;">
            <h3 style="font-size:.95rem;font-weight:800;margin-bottom:.75rem;color:#0f172a;">Buat Periode Tracer Study Baru</h3>
            <form method="POST" action="" style="display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:.75rem;">
                <?= csrfField() ?>
                <input type="hidden" name="action" value="create_form">
                <div>
                    <label style="display:block;font-size:.75rem;font-weight:700;margin-bottom:.25rem;">Judul Survei *</label>
                    <input type="text" name="judul" required placeholder="Tracer Study Lulusan Vokasi 2026" class="tracer-input">
                </div>
                <div>
                    <label style="display:block;font-size:.75rem;font-weight:700;margin-bottom:.25rem;">Tahun Ajaran *</label>
                    <input type="text" name="tahun_ajaran" required placeholder="2025/2026" class="tracer-input">
                </div>
                <div>
                    <label style="display:block;font-size:.75rem;font-weight:700;margin-bottom:.25rem;">Tahun Pelaksanaan Survei *</label>
                    <input type="number" name="tahun_survei" required value="<?= (int) date('Y') ?>" min="2020" max="2100" class="tracer-input">
                </div>
                <div>
                    <label style="display:block;font-size:.75rem;font-weight:700;margin-bottom:.25rem;">Target Angkatan Lulus (Kosongkan = Semua)</label>
                    <input type="number" name="target_tahun_lulus" placeholder="Contoh: 2025" min="2000" max="2100" class="tracer-input">
                </div>
                <div>
                    <label style="display:block;font-size:.75rem;font-weight:700;margin-bottom:.25rem;">Acuan UMP (Rp) *</label>
                    <input type="number" name="ump_acuan" required value="<?= TRACER_DEFAULT_UMP ?>" class="tracer-input">
                </div>
                <div>
                    <label style="display:block;font-size:.75rem;font-weight:700;margin-bottom:.25rem;">Tanggal Mulai</label>
                    <input type="date" name="tanggal_mulai" class="tracer-input">
                </div>
                <div>
                    <label style="display:block;font-size:.75rem;font-weight:700;margin-bottom:.25rem;">Tanggal Selesai</label>
                    <input type="date" name="tanggal_selesai" class="tracer-input">
                </div>
                <div>
                    <label style="display:block;font-size:.75rem;font-weight:700;margin-bottom:.25rem;">Status Awal</label>
                    <select name="status" class="tracer-select">
                        <option value="active">Aktif</option>
                        <option value="closed">Draft / Ditutup</option>
                    </select>
                </div>
                <div style="grid-column:1 / -1;display:flex;justify-content:flex-end;gap:.5rem;">
                    <button type="button" @click="showCreateForm = false" class="tracer-btn">Batal</button>
                    <button type="submit" class="tracer-btn is-primary">Simpan Periode Baru</button>
                </div>
            </form>
        </div>

        <!-- Form Edit Periode Terpilih -->
        <?php if ($selectedForm): ?>
            <div x-show="showEditForm" x-cloak style="margin-top:1.1rem;padding-top:1.1rem;border-top:1px solid #e2e8f0;">
                <h3 style="font-size:.95rem;font-weight:800;margin-bottom:.75rem;color:#0f172a;">Edit Konfigurasi Periode Terpilih</h3>
                <form method="POST" action="" style="display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:.75rem;">
                    <?= csrfField() ?>
                    <input type="hidden" name="action" value="update_form">
                    <input type="hidden" name="form_id" value="<?= $selectedFormId ?>">
                    <div>
                        <label style="display:block;font-size:.75rem;font-weight:700;margin-bottom:.25rem;">Judul Survei *</label>
                        <input type="text" name="judul" required value="<?= e((string) $selectedForm['judul']) ?>" class="tracer-input">
                    </div>
                    <div>
                        <label style="display:block;font-size:.75rem;font-weight:700;margin-bottom:.25rem;">Tahun Ajaran *</label>
                        <input type="text" name="tahun_ajaran" required value="<?= e((string) $selectedForm['tahun_ajaran']) ?>" class="tracer-input">
                    </div>
                    <div>
                        <label style="display:block;font-size:.75rem;font-weight:700;margin-bottom:.25rem;">Tahun Pelaksanaan Survei *</label>
                        <input type="number" name="tahun_survei" required value="<?= (int) ($selectedForm['tahun_survei'] ?? date('Y')) ?>" class="tracer-input">
                    </div>
                    <div>
                        <label style="display:block;font-size:.75rem;font-weight:700;margin-bottom:.25rem;">Target Angkatan Lulus (Kosong = Semua)</label>
                        <input type="number" name="target_tahun_lulus" value="<?= e((string) ($selectedForm['target_tahun_lulus'] ?? '')) ?>" class="tracer-input">
                    </div>
                    <div>
                        <label style="display:block;font-size:.75rem;font-weight:700;margin-bottom:.25rem;">Acuan UMP (Rp) *</label>
                        <input type="number" name="ump_acuan" required value="<?= (int) ($selectedForm['ump_acuan'] ?? TRACER_DEFAULT_UMP) ?>" class="tracer-input">
                    </div>
                    <div>
                        <label style="display:block;font-size:.75rem;font-weight:700;margin-bottom:.25rem;">Tanggal Mulai</label>
                        <input type="date" name="tanggal_mulai" value="<?= e((string) ($selectedForm['tanggal_mulai'] ?? '')) ?>" class="tracer-input">
                    </div>
                    <div>
                        <label style="display:block;font-size:.75rem;font-weight:700;margin-bottom:.25rem;">Tanggal Selesai</label>
                        <input type="date" name="tanggal_selesai" value="<?= e((string) ($selectedForm['tanggal_selesai'] ?? '')) ?>" class="tracer-input">
                    </div>
                    <div>
                        <label style="display:block;font-size:.75rem;font-weight:700;margin-bottom:.25rem;">Status</label>
                        <select name="status" class="tracer-select">
                            <option value="active" <?= ($selectedForm['status'] ?? '') === 'active' ? 'selected' : '' ?>>Aktif</option>
                            <option value="closed" <?= ($selectedForm['status'] ?? '') !== 'active' ? 'selected' : '' ?>>Ditutup</option>
                        </select>
                    </div>
                    <div style="grid-column:1 / -1;display:flex;justify-content:flex-end;gap:.5rem;">
                        <button type="button" @click="showEditForm = false" class="tracer-btn">Batal</button>
                        <button type="submit" class="tracer-btn is-primary">Simpan Perubahan</button>
                    </div>
                </form>
            </div>
        <?php endif; ?>
    </section>

    <!-- 11 Indikator Utama Tracer Vokasi & Rapor Pendidikan -->
    <section class="tracer-kpi-grid" aria-label="Indikator Utama Tracer Study">
        <div class="tracer-kpi">
            <span class="tracer-kpi-label">Populasi Sasaran</span>
            <span class="tracer-kpi-val"><?= number_format($analytics['target_population']) ?></span>
            <span class="tracer-kpi-sub">Alumni terverifikasi target survei</span>
        </div>
        <div class="tracer-kpi">
            <span class="tracer-kpi-label">Respons Lengkap</span>
            <span class="tracer-kpi-val is-primary"><?= number_format($analytics['responded_count']) ?></span>
            <span class="tracer-kpi-sub"><?= number_format($analytics['not_responded_count']) ?> alumni belum mengisi</span>
        </div>
        <div class="tracer-kpi">
            <span class="tracer-kpi-label">Tingkat Partisipasi</span>
            <span class="tracer-kpi-val is-primary"><?= number_format($analytics['participation_rate'], 1, ',', '.') ?>%</span>
            <span class="tracer-kpi-sub"><?= $analytics['responded_count'] ?> dari <?= $analytics['target_population'] ?> sasaran</span>
        </div>
        <div class="tracer-kpi">
            <span class="tracer-kpi-label">Penyerapan Lulusan (BMW)</span>
            <span class="tracer-kpi-val is-emerald"><?= number_format($analytics['absorption_rate'], 1, ',', '.') ?>%</span>
            <span class="tracer-kpi-sub"><?= $analytics['absorption_count'] ?> dari <?= $analytics['responded_count'] ?> responden terserap</span>
        </div>
        <div class="tracer-kpi">
            <span class="tracer-kpi-label">Bekerja / Kuliah / Wirausaha</span>
            <span class="tracer-kpi-val" style="font-size:1.1rem;">
                <?= number_format($analytics['working_rate'], 0) ?>% · <?= number_format($analytics['studying_rate'], 0) ?>% · <?= number_format($analytics['entrepreneur_rate'], 0) ?>%
            </span>
            <span class="tracer-kpi-sub"><?= $analytics['working_count'] ?> kerja, <?= $analytics['studying_count'] ?> kuliah, <?= $analytics['entrepreneur_count'] ?> usaha</span>
        </div>
        <div class="tracer-kpi">
            <span class="tracer-kpi-label">Rata-rata Masa Tunggu</span>
            <span class="tracer-kpi-val"><?= $analytics['avg_wait_months'] !== null ? number_format($analytics['avg_wait_months'], 1, ',', '.') . ' bln' : '—' ?></span>
            <span class="tracer-kpi-sub">Denominator: <?= $analytics['wait_denom'] ?> lulusan bekerja/usaha</span>
        </div>
        <div class="tracer-kpi">
            <span class="tracer-kpi-label">Keselarasan Bidang</span>
            <span class="tracer-kpi-val is-emerald"><?= number_format($analytics['aligned_rate'], 1, ',', '.') ?>%</span>
            <span class="tracer-kpi-sub"><?= $analytics['aligned_count'] ?> dari <?= $analytics['aligned_denom'] ?> responden selaras</span>
        </div>
        <div class="tracer-kpi">
            <span class="tracer-kpi-label">Pendapatan &ge; UMP</span>
            <span class="tracer-kpi-val"><?= number_format($analytics['above_ump_rate'], 1, ',', '.') ?>%</span>
            <span class="tracer-kpi-sub"><?= $analytics['above_ump_count'] ?> dari <?= $analytics['income_denom'] ?> terdata (UMP <?= format_rupiah($umpAcuan) ?>)</span>
        </div>
        <div class="tracer-kpi">
            <span class="tracer-kpi-label">Sertifikat Kompetensi</span>
            <span class="tracer-kpi-val is-primary"><?= $analytics['cert_denom'] > 0 ? number_format($analytics['cert_rate'], 1, ',', '.') . '%' : '—' ?></span>
            <span class="tracer-kpi-sub">
                <?= $analytics['cert_denom'] > 0 ? ($analytics['cert_count'] . ' dari ' . $analytics['cert_denom'] . ' responden v2') : 'Menunggu isian skema v2' ?>
            </span>
        </div>
        <div class="tracer-kpi">
            <span class="tracer-kpi-label">Kepuasan DUDI</span>
            <span class="tracer-kpi-val is-emerald"><?= $analytics['dudi_avg_score'] !== null ? number_format($analytics['dudi_avg_score'], 2, ',', '.') . ' / 5' : '—' ?></span>
            <span class="tracer-kpi-sub">
                <?= $analytics['dudi_submitted_count'] ?> dinilai · <?= $analytics['dudi_pending_count'] ?> menunggu · Minat rekrut <?= number_format($analytics['dudi_rehire_rate'], 0) ?>%
            </span>
        </div>
        <div class="tracer-kpi">
            <span class="tracer-kpi-label">Relevansi Kurikulum</span>
            <span class="tracer-kpi-val"><?= $analytics['avg_relevansi'] !== null ? number_format($analytics['avg_relevansi'], 2, ',', '.') . ' / 5' : '—' ?></span>
            <span class="tracer-kpi-sub">Rata-rata penilaian seluruh responden</span>
        </div>
    </section>

    <!-- Visualisasi Grafik -->
    <section class="tracer-charts-grid">
        <div class="tracer-card">
            <h3 style="font-size:.95rem;font-weight:800;color:#0f172a;margin-bottom:.25rem;">Distribusi Aktivitas Lulusan (Termasuk Kombinasi)</h3>
            <p style="font-size:.76rem;color:#64748b;margin-bottom:.85rem;">Menggambarkan status tunggal maupun kombinasi Bekerja/Wirausaha sambil Kuliah.</p>
            <div class="tracer-chart-box"><canvas id="tracerComboChart"></canvas></div>
        </div>
        <div class="tracer-card">
            <h3 style="font-size:.95rem;font-weight:800;color:#0f172a;margin-bottom:.25rem;">Profil Kepuasan DUDI per Aspek (Skala 1–5)</h3>
            <p style="font-size:.76rem;color:#64748b;margin-bottom:.85rem;">Hasil evaluasi langsung atasan/HRD terhadap lulusan yang bekerja.</p>
            <div class="tracer-chart-box"><canvas id="tracerDudiChart"></canvas></div>
        </div>
    </section>

    <!-- Analisis Per Jurusan & Per Tahun Lulus -->
    <section class="tracer-breakdown-grid">
        <div class="tracer-card">
            <h3 style="font-size:.95rem;font-weight:800;color:#0f172a;margin-bottom:.75rem;">Ringkasan per Jurusan</h3>
            <div class="tracer-table-wrap">
                <table class="tracer-table">
                    <thead>
                        <tr>
                            <th>Jurusan</th>
                            <th>Responden</th>
                            <th>Serapan BMW</th>
                            <th>Selaras</th>
                            <th>Relevansi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($analytics['by_major'])): ?>
                            <tr><td colspan="5" style="text-align:center;color:#64748b;">Belum ada data respons.</td></tr>
                        <?php else: ?>
                            <?php foreach ($analytics['by_major'] as $mName => $mStat): ?>
                                <?php
                                $bmwPct = $mStat['responded'] > 0 ? round(($mStat['absorbed'] / $mStat['responded']) * 100, 1) : 0;
                                $selPct = $mStat['aligned_denom'] > 0 ? round(($mStat['aligned'] / $mStat['aligned_denom']) * 100, 1) : 0;
                                $relAvg = $mStat['rel_cnt'] > 0 ? round($mStat['rel_sum'] / $mStat['rel_cnt'], 2) : null;
                                ?>
                                <tr>
                                    <td style="font-weight:700;"><?= e($mName) ?></td>
                                    <td><?= $mStat['responded'] ?></td>
                                    <td><strong><?= number_format($bmwPct, 1, ',', '.') ?>%</strong></td>
                                    <td><?= $mStat['aligned_denom'] > 0 ? number_format($selPct, 1, ',', '.') . '%' : '—' ?></td>
                                    <td><?= $relAvg !== null ? number_format($relAvg, 2, ',', '.') : '—' ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="tracer-card">
            <h3 style="font-size:.95rem;font-weight:800;color:#0f172a;margin-bottom:.75rem;">Ringkasan per Tahun Kelulusan</h3>
            <div class="tracer-table-wrap">
                <table class="tracer-table">
                    <thead>
                        <tr>
                            <th>Tahun Lulus</th>
                            <th>Responden</th>
                            <th>Bekerja</th>
                            <th>Kuliah</th>
                            <th>Wirausaha</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($analytics['by_year'])): ?>
                            <tr><td colspan="5" style="text-align:center;color:#64748b;">Belum ada data respons.</td></tr>
                        <?php else: ?>
                            <?php foreach ($analytics['by_year'] as $yr => $yStat): ?>
                                <tr>
                                    <td style="font-weight:700;"><?= e((string) $yr) ?></td>
                                    <td><?= $yStat['responded'] ?></td>
                                    <td><?= $yStat['working'] ?></td>
                                    <td><?= $yStat['studying'] ?></td>
                                    <td><?= $yStat['entrepreneur'] ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </section>

    <!-- Tab Daftar Responden / Belum Mengisi / Evaluasi DUDI (Instant Switch tanpa refresh) -->
    <section id="tracer-tabs-section" class="tracer-card" style="display:flex;flex-direction:column;gap:1rem;"
             x-data="{
                 activeTab: '<?= e($activeTab) ?>',
                 switchTab(t) {
                     this.activeTab = t;
                     try {
                         const url = new URL(window.location.href);
                         url.searchParams.set('tab', t);
                         url.searchParams.delete('page');
                         window.history.replaceState({}, '', url.toString());
                     } catch (e) {}
                 }
             }">
        <div class="tracer-tabs" role="tablist" aria-label="Kategori Data Tracer Study">
            <button type="button" role="tab" :aria-selected="activeTab === 'responden'"
                    @click="switchTab('responden')"
                    :class="activeTab === 'responden' ? 'tracer-tab-link is-active' : 'tracer-tab-link'">
                Sudah Mengisi <span class="tracer-tab-count"><?= count($normalizedRows) ?></span>
            </button>
            <button type="button" role="tab" :aria-selected="activeTab === 'belum'"
                    @click="switchTab('belum')"
                    :class="activeTab === 'belum' ? 'tracer-tab-link is-active' : 'tracer-tab-link'">
                Belum Mengisi <span class="tracer-tab-count"><?= count($notRespondedList) ?></span>
            </button>
            <button type="button" role="tab" :aria-selected="activeTab === 'dudi'"
                    @click="switchTab('dudi')"
                    :class="activeTab === 'dudi' ? 'tracer-tab-link is-active' : 'tracer-tab-link'">
                Evaluasi DUDI <span class="tracer-tab-count"><?= count($dudiRows) ?></span>
            </button>
        </div>

        <form method="GET" action="<?= e(base_url('/admin/tracer-study')) ?>" class="tracer-filter-bar">
            <input type="hidden" name="form_id" value="<?= $selectedFormId ?>">
            <input type="hidden" name="tab" :value="activeTab">
            <input type="text" name="q" value="<?= e($searchQ) ?>" placeholder="Cari nama, NISN, perusahaan, atau kampus..." class="tracer-input">
            <select name="jurusan" class="tracer-select">
                <option value="">Semua Jurusan</option>
                <?php foreach ($jurusanOptions as $jur): ?>
                    <option value="<?= e($jur) ?>" <?= $filterJurusan === $jur ? 'selected' : '' ?>><?= e($jur) ?></option>
                <?php endforeach; ?>
            </select>
            <select name="tahun" class="tracer-select" x-show="activeTab !== 'dudi'" :disabled="activeTab === 'dudi'">
                <option value="">Semua Angkatan</option>
                <?php foreach ($yearOptions as $yr): ?>
                    <option value="<?= e((string) $yr) ?>" <?= $filterTahun === (string) $yr ? 'selected' : '' ?>>Lulus <?= e((string) $yr) ?></option>
                <?php endforeach; ?>
            </select>
            <select name="aktivitas" class="tracer-select" x-show="activeTab === 'responden'" :disabled="activeTab !== 'responden'">
                <option value="">Semua Aktivitas</option>
                <?php foreach (TRACER_ACTIVITY_COMBINATIONS as $k => $lbl): ?>
                    <option value="<?= e($k) ?>" <?= $filterAktivitas === $k ? 'selected' : '' ?>><?= e($lbl) ?></option>
                <?php endforeach; ?>
            </select>
            <select name="dudi_status" class="tracer-select" x-show="activeTab === 'dudi'" x-cloak :disabled="activeTab !== 'dudi'">
                <option value="">Semua Status DUDI</option>
                <option value="submitted" <?= $filterDudiStatus === 'submitted' ? 'selected' : '' ?>>Sudah Dinilai</option>
                <option value="pending" <?= $filterDudiStatus === 'pending' ? 'selected' : '' ?>>Menunggu Penilaian</option>
            </select>
            <div x-show="activeTab === 'belum'" x-cloak></div>
            <button type="submit" class="tracer-btn is-primary">Terapkan Filter</button>
        </form>

        <!-- Panel 1: Sudah Mengisi -->
        <div class="tracer-tab-panel" x-show="activeTab === 'responden'">
            <div class="tracer-table-wrap">
                <table class="tracer-table">
                    <thead>
                        <tr>
                            <th>Alumni</th>
                            <th>Aktivitas &amp; Instansi</th>
                            <th>Masa Tunggu &amp; Gaji</th>
                            <th>Keselarasan &amp; Sertifikasi</th>
                            <th>Skema / DUDI</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($pagResponden['items'])): ?>
                            <tr><td colspan="6" style="text-align:center;padding:2rem;color:#64748b;">Tidak ada respons yang sesuai filter.</td></tr>
                        <?php else: ?>
                            <?php foreach ($pagResponden['items'] as $item): ?>
                                <?php
                                $ans = $item['answers'];
                                $org = $ans['nama_perusahaan'] ?? ($ans['nama_usaha'] ?? ($ans['nama_pt'] ?? '—'));
                                ?>
                                <tr>
                                    <td>
                                        <div style="font-weight:700;color:#0f172a;"><?= e($item['nama_lengkap']) ?></div>
                                        <div style="font-size:.75rem;color:#64748b;"><?= e($item['jurusan']) ?> · Lulus <?= e($item['tahun_lulus']) ?></div>
                                    </td>
                                    <td>
                                        <span class="tracer-pill is-blue"><?= e($item['kombinasi_label']) ?></span>
                                        <div style="font-size:.78rem;color:#334155;margin-top:.25rem;"><?= e((string) $org) ?></div>
                                    </td>
                                    <td>
                                        <div style="font-weight:600;"><?= e($item['wait_label']) ?></div>
                                        <div style="font-size:.75rem;color:#64748b;">
                                            <?= e($item['income_formatted']) ?>
                                            <?php if ($item['income_vs_ump'] === 'above'): ?>
                                                · <strong style="color:#059669;">&ge; UMP</strong>
                                            <?php elseif ($item['income_vs_ump'] === 'below'): ?>
                                                · <strong style="color:#d97706;">&lt; UMP</strong>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                    <td>
                                        <div><?= e($item['alignment_label']) ?></div>
                                        <div style="font-size:.75rem;color:#64748b;">
                                            <?= $item['has_cert'] === true ? 'Memiliki Sertifikat' : ($item['has_cert'] === false ? 'Belum Bersertifikat' : 'Data v1 (non-sertifikat)') ?>
                                        </div>
                                    </td>
                                    <td>
                                        <span class="tracer-pill is-slate">v<?= e($item['schema_version']) ?></span>
                                        <?php if ($item['dudi_status'] === 'submitted' && $item['dudi_score'] !== null): ?>
                                            <span class="tracer-pill is-emerald">DUDI <?= number_format($item['dudi_score'], 1) ?>/5</span>
                                        <?php elseif ($item['dudi_status'] === 'pending'): ?>
                                            <span class="tracer-pill is-amber">DUDI Pending</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <a href="<?= e(base_url('/admin/tracer-study/detail?id=' . $item['id'])) ?>" class="tracer-btn">Detail</a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
            <?php if ($pagResponden['total_pages'] > 1): ?>
                <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:.5rem;padding-top:.75rem;margin-top:.5rem;border-top:1px solid #f1f5f9;">
                    <span style="font-size:.78rem;color:#64748b;">Halaman <?= $pagResponden['current_page'] ?> dari <?= $pagResponden['total_pages'] ?> (<?= $pagResponden['total'] ?> data)</span>
                    <div style="display:flex;gap:.4rem;">
                        <?php if ($pagResponden['current_page'] > 1): ?>
                            <a href="<?= e($buildUrl(['tab' => 'responden', 'page' => $pagResponden['current_page'] - 1])) ?>" class="tracer-btn">&larr; Sebelumnya</a>
                        <?php endif; ?>
                        <?php if ($pagResponden['current_page'] < $pagResponden['total_pages']): ?>
                            <a href="<?= e($buildUrl(['tab' => 'responden', 'page' => $pagResponden['current_page'] + 1])) ?>" class="tracer-btn">Berikutnya &rarr;</a>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endif; ?>
        </div>

        <!-- Panel 2: Belum Mengisi -->
        <div class="tracer-tab-panel" x-show="activeTab === 'belum'" x-cloak>
            <div class="tracer-table-wrap">
                <table class="tracer-table">
                    <thead>
                        <tr>
                            <th>Nama Alumni</th>
                            <th>NISN</th>
                            <th>Jurusan &amp; Angkatan</th>
                            <th>Kontak</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($pagBelum['items'])): ?>
                            <tr><td colspan="5" style="text-align:center;padding:2rem;color:#64748b;">Seluruh alumni sasaran yang difilter sudah mengisi periode ini.</td></tr>
                        <?php else: ?>
                            <?php foreach ($pagBelum['items'] as $a): ?>
                                <tr>
                                    <td style="font-weight:700;"><?= e((string) $a['nama_lengkap']) ?></td>
                                    <td><?= e((string) ($a['nisn'] ?: '—')) ?></td>
                                    <td><?= e((string) ($a['jurusan'] ?: '-')) ?> · Lulus <?= e((string) ($a['tahun_lulus'] ?: '-')) ?></td>
                                    <td>
                                        <div style="font-size:.78rem;"><?= e((string) ($a['email'] ?: '-')) ?></div>
                                        <div style="font-size:.74rem;color:#64748b;"><?= e((string) ($a['no_hp'] ?: '-')) ?></div>
                                    </td>
                                    <td>
                                        <a href="<?= e(base_url('/admin/alumni/detail?id=' . (int) $a['id'])) ?>" class="tracer-btn">Lihat Profil</a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
            <?php if ($pagBelum['total_pages'] > 1): ?>
                <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:.5rem;padding-top:.75rem;margin-top:.5rem;border-top:1px solid #f1f5f9;">
                    <span style="font-size:.78rem;color:#64748b;">Halaman <?= $pagBelum['current_page'] ?> dari <?= $pagBelum['total_pages'] ?> (<?= $pagBelum['total'] ?> data)</span>
                    <div style="display:flex;gap:.4rem;">
                        <?php if ($pagBelum['current_page'] > 1): ?>
                            <a href="<?= e($buildUrl(['tab' => 'belum', 'page' => $pagBelum['current_page'] - 1])) ?>" class="tracer-btn">&larr; Sebelumnya</a>
                        <?php endif; ?>
                        <?php if ($pagBelum['current_page'] < $pagBelum['total_pages']): ?>
                            <a href="<?= e($buildUrl(['tab' => 'belum', 'page' => $pagBelum['current_page'] + 1])) ?>" class="tracer-btn">Berikutnya &rarr;</a>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endif; ?>
        </div>

        <!-- Panel 3: Evaluasi DUDI -->
        <div class="tracer-tab-panel" x-show="activeTab === 'dudi'" x-cloak>
            <div class="tracer-table-wrap">
                <table class="tracer-table">
                    <thead>
                        <tr>
                            <th>Alumni Dinilai</th>
                            <th>Perusahaan &amp; Penilai</th>
                            <th>Status Evaluasi</th>
                            <th>Skor / Minat Rekrut</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($pagDudi['items'])): ?>
                            <tr><td colspan="5" style="text-align:center;padding:2rem;color:#64748b;">Belum ada tautan atau evaluasi DUDI untuk periode ini.</td></tr>
                        <?php else: ?>
                            <?php foreach ($pagDudi['items'] as $d): ?>
                                <?php $dudiUrl = base_url('/tracer-dudi?token=' . $d['token']); ?>
                                <tr>
                                    <td>
                                        <div style="font-weight:700;"><?= e((string) $d['nama_lengkap']) ?></div>
                                        <div style="font-size:.75rem;color:#64748b;"><?= e((string) $d['jurusan']) ?> · <?= e((string) $d['tahun_lulus']) ?></div>
                                    </td>
                                    <td>
                                        <div style="font-weight:600;"><?= e((string) ($d['nama_perusahaan'] ?: 'Belum terisi')) ?></div>
                                        <div style="font-size:.75rem;color:#64748b;"><?= e(trim(($d['nama_penilai'] ?? '-') . ' ' . ($d['jabatan_penilai'] ? '(' . $d['jabatan_penilai'] . ')' : ''))) ?></div>
                                    </td>
                                    <td>
                                        <span class="tracer-pill <?= ($d['status'] ?? '') === 'submitted' ? 'is-emerald' : 'is-amber' ?>">
                                            <?= ($d['status'] ?? '') === 'submitted' ? 'Sudah Dinilai' : 'Menunggu Penilaian' ?>
                                        </span>
                                    </td>
                                    <td>
                                        <?php if (($d['status'] ?? '') === 'submitted'): ?>
                                            <strong><?= number_format((float) $d['skor_rata'], 2, ',', '.') ?> / 5,00</strong>
                                            <div style="font-size:.74rem;color:#64748b;">Rekrut lagi: <?= e(ucfirst((string) ($d['minat_rekrut_lagi'] ?? '-'))) ?></div>
                                        <?php else: ?>
                                            <span style="color:#64748b;">Menunggu submit DUDI</span>
                                        <?php endif; ?>
                                    </td>
                                    <td style="display:flex;gap:.4rem;flex-wrap:wrap;">
                                        <a href="<?= e($dudiUrl) ?>" target="_blank" rel="noopener noreferrer" class="tracer-btn">Buka Tautan &nearr;</a>
                                        <a href="<?= e(base_url('/admin/tracer-study/detail?id=' . (int) $d['response_id'])) ?>" class="tracer-btn">Detail</a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
            <?php if ($pagDudi['total_pages'] > 1): ?>
                <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:.5rem;padding-top:.75rem;margin-top:.5rem;border-top:1px solid #f1f5f9;">
                    <span style="font-size:.78rem;color:#64748b;">Halaman <?= $pagDudi['current_page'] ?> dari <?= $pagDudi['total_pages'] ?> (<?= $pagDudi['total'] ?> data)</span>
                    <div style="display:flex;gap:.4rem;">
                        <?php if ($pagDudi['current_page'] > 1): ?>
                            <a href="<?= e($buildUrl(['tab' => 'dudi', 'page' => $pagDudi['current_page'] - 1])) ?>" class="tracer-btn">&larr; Sebelumnya</a>
                        <?php endif; ?>
                        <?php if ($pagDudi['current_page'] < $pagDudi['total_pages']): ?>
                            <a href="<?= e($buildUrl(['tab' => 'dudi', 'page' => $pagDudi['current_page'] + 1])) ?>" class="tracer-btn">Berikutnya &rarr;</a>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </section>
</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
    if (typeof Chart === 'undefined') return;

    const comboLabels = <?= json_encode(array_values(TRACER_ACTIVITY_COMBINATIONS)) ?>;
    const comboValues = <?= json_encode(array_map(
        static fn(string $k): int => (int) ($analytics['combo_counts'][$k] ?? 0),
        array_keys(TRACER_ACTIVITY_COMBINATIONS)
    )) ?>;

    const c1 = document.getElementById('tracerComboChart');
    if (c1) {
        new Chart(c1, {
            type: 'bar',
            data: {
                labels: comboLabels,
                datasets: [{
                    label: 'Jumlah Alumni',
                    data: comboValues,
                    backgroundColor: '#174fd3',
                    borderRadius: 6,
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { display: false } },
                scales: { y: { beginAtZero: true, ticks: { precision: 0 } } }
            }
        });
    }

    const dudiLabels = <?= json_encode(['Etos Kerja', 'Teknis', 'Komunikasi', 'Teknologi', 'Kualifikasi', 'Keseluruhan']) ?>;
    const dudiValues = <?= json_encode(array_values($analytics['dudi_dim_avgs'])) ?>;
    const c2 = document.getElementById('tracerDudiChart');
    if (c2) {
        new Chart(c2, {
            type: 'bar',
            data: {
                labels: dudiLabels,
                datasets: [{
                    label: 'Skor Rata-rata (1-5)',
                    data: dudiValues,
                    backgroundColor: '#059669',
                    borderRadius: 6,
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { display: false } },
                scales: { y: { min: 0, max: 5, ticks: { stepSize: 1 } } }
            }
        });
    }
});
</script>

<?php require __DIR__ . '/../../templates/footer_sidebar.php'; ?>
</main>
</body>
</html>
