<?php

requireRole('admin');

$db = db();
$dashboardPath = '/admin/dashboard';
$auditMode = ($_GET['riwayat'] ?? '') === '1';
$activityNames = [
    'Approve Alumni' => 'Akun alumni disetujui',
    'Reject Alumni' => 'Pendaftaran alumni ditolak',
    'approve_perusahaan' => 'Mitra BKK disetujui',
    'reject_perusahaan' => 'Pendaftaran mitra BKK ditolak',
    'Approve Dokumen' => 'Pengajuan dokumen disetujui',
    'Reject Dokumen' => 'Pengajuan dokumen ditolak',
    'Complete Dokumen' => 'Pengajuan dokumen selesai',
    'activate_lowongan' => 'Lowongan dibuka',
    'close_lowongan' => 'Lowongan ditutup',
    'Tambah Lowongan Admin' => 'Lowongan ditambahkan',
    'activate_form' => 'Periode Tracer Study diaktifkan',
    'deactivate_form' => 'Periode Tracer Study ditutup',
    'create_form' => 'Periode Tracer Study dibuat',
    'Membuat berita' => 'Berita ditambahkan',
    'Mengedit berita' => 'Berita diperbarui',
    'Terbitkan halaman Tentang' => 'Halaman Tentang diterbitkan',
    'Komentar baru' => 'Komentar baru dikirim',
    'Kelola komentar' => 'Moderasi komentar',
    'Update Profil' => 'Pembaruan profil alumni',
    'Registrasi alumni' => 'Registrasi alumni baru',
    'Registrasi perusahaan' => 'Registrasi mitra baru',
];
$activityColumns = "
    SELECT l.aktivitas, l.detail, l.created_at,
           CASE u.role
               WHEN 'alumni' THEN COALESCE(NULLIF(a.nama_lengkap, ''), u.email)
               WHEN 'perusahaan' THEN COALESCE(NULLIF(p.nama_perusahaan, ''), u.email)
               WHEN 'admin' THEN 'Admin BKK'
               ELSE u.email
           END AS actor
    FROM log_aktivitas l
    LEFT JOIN users u ON u.id = l.user_id
    LEFT JOIN alumni a ON a.user_id = u.id
    LEFT JOIN perusahaan p ON p.user_id = u.id
";

if ($auditMode) {
    $auditPage = paginate($db->count('SELECT COUNT(*) FROM log_aktivitas'), 20, base_url($dashboardPath . '?riwayat=1'));
    $activity = $db->select($activityColumns . " ORDER BY l.created_at DESC, l.id DESC LIMIT {$auditPage->per_page} OFFSET {$auditPage->offset}");
} else {
    $alumniCounts = $db->selectOne("
        SELECT COUNT(CASE WHEN u.status = 'active' THEN 1 END) AS active_count,
               COUNT(CASE WHEN u.status = 'pending' THEN 1 END) AS pending_count
        FROM alumni a JOIN users u ON u.id = a.user_id
    ");
    $partnerCounts = $db->selectOne("
        SELECT COUNT(CASE WHEN u.status = 'active' THEN 1 END) AS active_count,
               COUNT(CASE WHEN u.status = 'pending' THEN 1 END) AS pending_count
        FROM perusahaan p JOIN users u ON u.id = p.user_id
    ");
    $pendingDocuments = (int) $db->count("SELECT COUNT(*) FROM pengajuan_dokumen WHERE status = 'menunggu'");
    $openJobs = (int) $db->count("SELECT COUNT(*) FROM lowongan WHERE status = 'active' AND (deadline IS NULL OR deadline >= CURDATE())");
    $totalLamaran = (int) $db->count("SELECT COUNT(*) FROM lamaran");
    $commentStats = $db->selectOne("
        SELECT COUNT(CASE WHEN status = 'published' THEN 1 END) AS published_count,
               COUNT(CASE WHEN status = 'hidden' THEN 1 END) AS hidden_count
        FROM komentar
    ");

    $activeForm = $db->selectOne("SELECT id, tahun_ajaran FROM tracer_study_forms WHERE status = 'active' ORDER BY id DESC LIMIT 1");
    $tracerResponses = $activeForm
        ? (int) $db->count('SELECT COUNT(*) FROM tracer_study_responses WHERE form_id = ?', [$activeForm['id']])
        : 0;
    $activeAlumniTotal = (int) ($alumniCounts['active_count'] ?? 0);
    $tracerParticipation = ($activeForm && $activeAlumniTotal > 0)
        ? min(100, (int) round(($tracerResponses / $activeAlumniTotal) * 100))
        : 0;

    $queues = [
        ['label' => 'Verifikasi alumni', 'detail' => 'Pendaftaran akun alumni baru', 'count' => (int) ($alumniCounts['pending_count'] ?? 0), 'path' => '/admin/alumni?status=pending'],
        ['label' => 'Verifikasi mitra BKK', 'detail' => 'Pendaftaran perusahaan rekanan', 'count' => (int) ($partnerCounts['pending_count'] ?? 0), 'path' => '/admin/perusahaan?status=pending'],
        ['label' => 'Pengajuan dokumen', 'detail' => 'Permohonan legalisir & SKL', 'count' => $pendingDocuments, 'path' => '/admin/dokumen?status=menunggu'],
        ['label' => 'Komentar disembunyikan', 'detail' => 'Perlu tinjauan moderator', 'count' => (int) ($commentStats['hidden_count'] ?? 0), 'path' => '/admin/komentar?status=hidden'],
    ];
    $pendingTotal = array_sum(array_column($queues, 'count'));

    $kpis = [
        ['label' => 'Alumni Aktif', 'count' => $activeAlumniTotal, 'note' => 'Terdaftar di direktori', 'path' => '/admin/alumni', 'tone' => 'blue'],
        ['label' => 'Mitra BKK Aktif', 'count' => (int) ($partnerCounts['active_count'] ?? 0), 'note' => 'Perusahaan terverifikasi', 'path' => '/admin/perusahaan', 'tone' => 'indigo'],
        ['label' => 'Lowongan Terbuka', 'count' => $openJobs, 'note' => number_format($totalLamaran, 0, ',', '.') . ' lamaran masuk', 'path' => '/admin/lowongan', 'tone' => 'emerald'],
        ['label' => 'Komentar Publik', 'count' => (int) ($commentStats['published_count'] ?? 0), 'note' => 'Terproteksi filter sehat', 'path' => '/admin/komentar', 'tone' => 'amber'],
    ];

    // Sebaran Status Karier Alumni
    $careerMap = [
        'bekerja' => ['label' => 'Bekerja', 'color' => '#059669', 'count' => 0],
        'kuliah' => ['label' => 'Melanjutkan Studi', 'color' => '#174fd3', 'count' => 0],
        'wirausaha' => ['label' => 'Wirausaha', 'color' => '#d97706', 'count' => 0],
        'mencari_kerja' => ['label' => 'Mencari Kerja', 'color' => '#64748b', 'count' => 0],
        'lainnya' => ['label' => 'Lainnya', 'color' => '#7c3aed', 'count' => 0],
    ];
    $careerRows = $db->select("
        SELECT a.status_utama, COUNT(*) AS total
        FROM alumni a
        JOIN users u ON u.id = a.user_id
        WHERE u.status = 'active' AND a.status_utama IS NOT NULL
        GROUP BY a.status_utama
    ");
    foreach ($careerRows as $cr) {
        if (isset($careerMap[$cr['status_utama']])) {
            $careerMap[$cr['status_utama']]['count'] = (int) $cr['total'];
        }
    }
    $careerTotal = array_sum(array_column($careerMap, 'count'));

    $activityKeys = array_keys($activityNames);
    $activityParams = implode(', ', array_fill(0, count($activityKeys), '?'));
    $activity = $db->select(
        $activityColumns . " WHERE l.aktivitas IN ($activityParams) ORDER BY l.created_at DESC, l.id DESC LIMIT 6",
        $activityKeys
    );
}

$pageTitle = $auditMode ? 'Riwayat Aktivitas Portal' : 'Dashboard Administrator';
$pageSubtitle = $auditMode
    ? 'Catatan lengkap aktivitas admin, alumni, dan mitra BKK'
    : 'Ringkasan operasional portal alumni dan antrean kerja BKK SMK Pasundan 2 Bandung';
?>
<?php require __DIR__ . '/../../templates/header.php'; ?>
<?php require __DIR__ . '/../../templates/sidebar.php'; ?>

<div class="admin-overview">
    <?php if (!$auditMode): ?>
        <!-- Baris 1: 4 KPI Utama Interaktif -->
        <section aria-labelledby="overview-metrics-title">
            <h2 id="overview-metrics-title" class="sr-only">Ringkasan Portal</h2>
            <div class="admin-kpi-grid">
                <?php foreach ($kpis as $kpi): ?>
                    <a href="<?= e(base_url($kpi['path'])) ?>" class="admin-kpi-card tone-<?= e($kpi['tone']) ?>">
                        <div class="admin-kpi-top">
                            <span class="admin-kpi-label"><?= e($kpi['label']) ?></span>
                            <span class="admin-kpi-arrow" aria-hidden="true">→</span>
                        </div>
                        <p class="admin-kpi-value"><?= number_format($kpi['count'], 0, ',', '.') ?></p>
                        <p class="admin-kpi-note"><?= e($kpi['note']) ?></p>
                    </a>
                <?php endforeach; ?>
            </div>
        </section>

        <!-- Baris 2: Antrean Kerja + Sorotan Tracer Study -->
        <div class="admin-overview-grid">
            <section class="admin-overview-panel admin-overview-queues" aria-labelledby="overview-queue-title">
                <div class="admin-overview-section-header">
                    <div>
                        <h2 id="overview-queue-title">Perlu Ditangani</h2>
                        <?php if ($pendingTotal === 0): ?>
                            <p class="admin-overview-empty">Semua antrean verifikasi dan permohonan sudah ditangani.</p>
                        <?php else: ?>
                            <p class="admin-overview-empty">Prioritas tindak lanjut admin sekolah &amp; BKK.</p>
                        <?php endif; ?>
                    </div>
                    <span class="admin-overview-badge<?= $pendingTotal > 0 ? ' is-pending' : ' is-clear' ?>">
                        <?= $pendingTotal > 0 ? number_format($pendingTotal, 0, ',', '.') . ' menunggu' : 'Semua beres' ?>
                    </span>
                </div>
                <ul class="admin-overview-queue-list" role="list">
                    <?php foreach ($queues as $queue): ?>
                        <li>
                            <a class="admin-overview-queue" href="<?= e(base_url($queue['path'])) ?>">
                                <span class="admin-overview-count<?= $queue['count'] > 0 ? ' has-pending' : '' ?>"><?= number_format($queue['count'], 0, ',', '.') ?></span>
                                <span class="admin-overview-queue-copy">
                                    <strong><?= e($queue['label']) ?></strong>
                                    <span><?= e($queue['detail']) ?></span>
                                </span>
                                <span class="admin-overview-queue-arrow" aria-hidden="true">→</span>
                            </a>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </section>

            <section class="admin-overview-panel admin-overview-tracer" aria-labelledby="overview-tracer-title">
                <div class="admin-tracer-head">
                    <h2 id="overview-tracer-title">Tracer Study</h2>
                    <?php if ($activeForm): ?>
                        <span class="admin-tracer-pill">Aktif</span>
                    <?php endif; ?>
                </div>
                <?php if ($activeForm): ?>
                    <p class="admin-overview-period">Tahun ajaran <?= e($activeForm['tahun_ajaran']) ?></p>
                    <p class="admin-overview-responses">
                        <strong><?= number_format($tracerResponses, 0, ',', '.') ?></strong>
                        <span>Respons masuk dari <?= number_format($activeAlumniTotal, 0, ',', '.') ?> alumni aktif</span>
                    </p>
                    <div class="admin-tracer-progress" aria-label="Partisipasi tracer study <?= $tracerParticipation ?> persen">
                        <div class="admin-tracer-progress-bar" style="width: <?= $tracerParticipation ?>%"></div>
                    </div>
                    <p class="admin-tracer-rate"><?= $tracerParticipation ?>% tingkat pengisian periode berjalan</p>
                <?php else: ?>
                    <p class="admin-overview-period">Belum ada periode tracer study aktif saat ini.</p>
                <?php endif; ?>
                <a class="admin-overview-tracer-link" href="<?= e(base_url('/admin/tracer-study' . ($activeForm ? '?form=' . (int) $activeForm['id'] : ''))) ?>">
                    <?= $activeForm ? 'Lihat Respons Periode' : 'Kelola Tracer Study' ?> <span aria-hidden="true">→</span>
                </a>
            </section>
        </div>

        <!-- Baris 3: Aktivitas Terbaru + Sebaran Karier & Aksi Cepat -->
        <div class="admin-overview-grid admin-overview-bottom">
    <?php endif; ?>

        <section class="admin-overview-panel admin-overview-activity" aria-labelledby="overview-activity-title">
            <div class="admin-overview-section-header">
                <div>
                    <h2 id="overview-activity-title"><?= $auditMode ? 'Catatan Aktivitas Lengkap' : 'Aktivitas Terbaru' ?></h2>
                    <?php if (!$auditMode): ?>
                        <p class="admin-overview-empty">Jejak perubahan sistem, moderasi, dan verifikasi terakhir.</p>
                    <?php endif; ?>
                </div>
                <a class="admin-overview-link" href="<?= e(base_url($dashboardPath . ($auditMode ? '' : '?riwayat=1'))) ?>">
                    <?= $auditMode ? '← Kembali ke Dashboard' : 'Lihat Semua Riwayat →' ?>
                </a>
            </div>
            <?php if ($activity): ?>
                <ul class="admin-overview-activity-list" role="list">
                    <?php foreach ($activity as $event): ?>
                        <li>
                            <div class="admin-activity-main">
                                <strong><?= e($activityNames[$event['aktivitas']] ?? $event['aktivitas']) ?></strong>
                                <p class="admin-activity-meta">
                                    <span><?= e($event['actor'] ?: 'Sistem') ?></span>
                                    <?php if (!empty($event['detail'])): ?>
                                        <span aria-hidden="true">·</span>
                                        <span><?= e($event['detail']) ?></span>
                                    <?php endif; ?>
                                </p>
                            </div>
                            <?php if (!empty($event['created_at'])): ?>
                                <time datetime="<?= e(date(DATE_ATOM, strtotime($event['created_at']))) ?>"><?= e(format_date($event['created_at'], 'j M Y, H:i')) ?></time>
                            <?php endif; ?>
                        </li>
                    <?php endforeach; ?>
                </ul>
                <?php if ($auditMode && $auditPage->total_pages > 1): ?>
                    <nav class="admin-overview-audit-pages" aria-label="Halaman riwayat">
                        <?php if ($auditPage->current_page > 1): ?><a href="<?= e($auditPage->url($auditPage->current_page - 1)) ?>" rel="prev">Sebelumnya</a><?php endif; ?>
                        <span>Halaman <?= $auditPage->current_page ?> dari <?= $auditPage->total_pages ?></span>
                        <?php if ($auditPage->current_page < $auditPage->total_pages): ?><a href="<?= e($auditPage->url($auditPage->current_page + 1)) ?>" rel="next">Berikutnya</a><?php endif; ?>
                    </nav>
                <?php endif; ?>
            <?php else: ?>
                <p class="admin-overview-empty">Belum ada aktivitas yang tercatat.</p>
            <?php endif; ?>
        </section>

    <?php if (!$auditMode): ?>
            <div class="admin-overview-side-stack">
                <section class="admin-overview-panel" aria-labelledby="overview-career-title">
                    <div class="admin-overview-section-header">
                        <h2 id="overview-career-title">Sebaran Karier Alumni</h2>
                        <a class="admin-overview-link" href="<?= e(base_url('/admin/laporan')) ?>">Detail →</a>
                    </div>
                    <?php if ($careerTotal > 0): ?>
                        <ul class="admin-career-list" role="list">
                            <?php foreach ($careerMap as $item): ?>
                                <?php if ($item['count'] === 0 && $item['label'] === 'Lainnya') continue; ?>
                                <?php $pct = $careerTotal > 0 ? round(($item['count'] / $careerTotal) * 100) : 0; ?>
                                <li>
                                    <div class="admin-career-row">
                                        <span><?= e($item['label']) ?></span>
                                        <strong><?= $item['count'] ?> <span>(<?= $pct ?>%)</span></strong>
                                    </div>
                                    <div class="admin-career-track">
                                        <div class="admin-career-fill" style="width: <?= $pct ?>%; background: <?= e($item['color']) ?>"></div>
                                    </div>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    <?php else: ?>
                        <p class="admin-overview-empty">Belum ada data status karier alumni.</p>
                    <?php endif; ?>
                </section>

                <section class="admin-overview-panel admin-overview-actions" aria-labelledby="overview-action-title">
                    <h2 id="overview-action-title">Aksi Cepat</h2>
                    <div class="admin-quick-grid">
                        <a href="<?= e(base_url('/admin/lowongan/tambah')) ?>">+ Tambah Lowongan</a>
                        <a href="<?= e(base_url('/admin/berita/tambah')) ?>">+ Tulis Berita</a>
                        <a href="<?= e(base_url('/admin/alumni/tambah')) ?>">+ Tambah Alumni</a>
                        <a href="<?= e(base_url('/admin/komentar?tab=filter')) ?>">Kelola Filter Kata</a>
                    </div>
                </section>
            </div>
        </div>
    <?php endif; ?>
</div>

<?php require __DIR__ . '/../../templates/footer_sidebar.php'; ?>
</main>
</body>
</html>
