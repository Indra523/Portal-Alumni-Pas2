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
];
$activityColumns = "
    SELECT l.aktivitas, l.detail, l.created_at,
           CASE u.role
               WHEN 'alumni' THEN a.nama_lengkap
               WHEN 'perusahaan' THEN p.nama_perusahaan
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
    $pendingDocuments = $db->count("SELECT COUNT(*) FROM pengajuan_dokumen WHERE status = 'menunggu'");
    $openJobs = $db->count("SELECT COUNT(*) FROM lowongan
        WHERE status = 'active' AND (deadline IS NULL OR deadline >= CURDATE())");
    $activeForm = $db->selectOne("SELECT id, tahun_ajaran FROM tracer_study_forms WHERE status = 'active' ORDER BY id DESC LIMIT 1");
    $tracerResponses = $activeForm
        ? $db->count('SELECT COUNT(*) FROM tracer_study_responses WHERE form_id = ?', [$activeForm['id']])
        : null;

    $queues = [
        ['label' => 'Verifikasi alumni', 'detail' => 'Pendaftaran akun alumni', 'count' => (int) $alumniCounts['pending_count'], 'path' => '/admin/alumni?status=pending'],
        ['label' => 'Verifikasi mitra BKK', 'detail' => 'Pendaftaran akun perusahaan', 'count' => (int) $partnerCounts['pending_count'], 'path' => '/admin/perusahaan?status=pending'],
        ['label' => 'Pengajuan dokumen', 'detail' => 'Permintaan dokumen dari alumni', 'count' => $pendingDocuments, 'path' => '/admin/dokumen?status=menunggu'],
    ];
    $pendingTotal = array_sum(array_column($queues, 'count'));
    $metrics = [
        ['label' => 'Akun alumni aktif', 'count' => (int) $alumniCounts['active_count']],
        ['label' => 'Akun mitra aktif', 'count' => (int) $partnerCounts['active_count']],
        ['label' => 'Lowongan terbuka', 'count' => $openJobs],
    ];

    $activityKeys = array_keys($activityNames);
    $activityParams = implode(', ', array_fill(0, count($activityKeys), '?'));
    $activity = $db->select(
        $activityColumns . " WHERE l.aktivitas IN ($activityParams) ORDER BY l.created_at DESC, l.id DESC LIMIT 5",
        $activityKeys
    );
}

$pageTitle = $auditMode ? 'Riwayat Aktivitas Portal' : 'Dashboard Administrator';
?>
<?php require __DIR__ . '/../../templates/header.php'; ?>
<?php require __DIR__ . '/../../templates/sidebar.php'; ?>

<div class="admin-overview">
    <?php if (!$auditMode): ?>
        <div class="admin-overview-grid">
            <section class="admin-overview-panel admin-overview-queues" aria-labelledby="overview-queue-title">
                <div class="admin-overview-section-header">
                    <div>
                        <h2 id="overview-queue-title">Perlu Ditangani</h2>
                        <?php if ($pendingTotal === 0): ?>
                            <p class="admin-overview-empty">Semua antrean sudah ditangani.</p>
                        <?php endif; ?>
                    </div>
                    <?php if ($pendingTotal > 0): ?>
                        <p class="admin-overview-total"><?= number_format($pendingTotal, 0, ',', '.') ?> menunggu</p>
                    <?php endif; ?>
                </div>
                <ul class="admin-overview-queue-list" role="list">
                    <?php foreach ($queues as $queue): ?>
                        <li>
                            <a class="admin-overview-queue" href="<?= e(base_url($queue['path'])) ?>">
                                <span class="admin-overview-count<?= $queue['count'] > 0 ? ' has-pending' : '' ?>"><?= number_format($queue['count'], 0, ',', '.') ?><span class="sr-only"> menunggu</span></span>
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
                <h2 id="overview-tracer-title">Tracer Study</h2>
                <?php if ($activeForm): ?>
                    <p class="admin-overview-period">Tahun ajaran <?= e($activeForm['tahun_ajaran']) ?></p>
                    <p class="admin-overview-responses">
                        <strong><?= number_format($tracerResponses, 0, ',', '.') ?></strong>
                        <span>Respons masuk</span>
                    </p>
                <?php else: ?>
                    <p class="admin-overview-period">Belum ada periode aktif.</p>
                <?php endif; ?>
                <a class="admin-overview-tracer-link" href="<?= e(base_url('/admin/tracer-study' . ($activeForm ? '?form=' . (int) $activeForm['id'] : ''))) ?>">
                    <?= $activeForm ? 'Lihat Respons Periode' : 'Kelola Tracer Study' ?> <span aria-hidden="true">→</span>
                </a>
            </section>
        </div>

        <section class="admin-overview-summary" aria-labelledby="overview-metrics-title">
            <h2 id="overview-metrics-title">Ringkasan Portal</h2>
            <dl class="admin-overview-panel admin-overview-metrics">
                <?php foreach ($metrics as $metric): ?>
                    <div>
                        <dt><?= e($metric['label']) ?></dt>
                        <dd><?= number_format($metric['count'], 0, ',', '.') ?></dd>
                    </div>
                <?php endforeach; ?>
            </dl>
        </section>

        <div class="admin-overview-grid admin-overview-bottom">
    <?php endif; ?>

        <section class="admin-overview-panel admin-overview-activity" aria-labelledby="overview-activity-title">
            <div class="admin-overview-section-header">
                <h2 id="overview-activity-title"><?= $auditMode ? 'Catatan Aktivitas' : 'Aktivitas Terbaru' ?></h2>
                <a class="admin-overview-link" href="<?= e(base_url($dashboardPath . ($auditMode ? '' : '?riwayat=1'))) ?>">
                    <?= $auditMode ? 'Kembali ke Dashboard' : 'Lihat Riwayat' ?>
                </a>
            </div>
            <?php if ($activity): ?>
                <ul class="admin-overview-activity-list" role="list">
                    <?php foreach ($activity as $event): ?>
                        <li>
                            <div>
                                <strong><?= e($activityNames[$event['aktivitas']] ?? $event['aktivitas']) ?></strong>
                                <?php if ($auditMode): ?>
                                    <p><?= e($event['actor'] ?: 'Sistem') ?></p>
                                    <?php if (!empty($event['detail'])): ?><p><?= e($event['detail']) ?></p><?php endif; ?>
                                <?php endif; ?>
                            </div>
                            <?php if (!empty($event['created_at'])): ?>
                                <time datetime="<?= e(date(DATE_ATOM, strtotime($event['created_at']))) ?>"><?= e(format_date($event['created_at'], 'j F Y, H:i')) ?></time>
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
                <p class="admin-overview-empty">Belum ada aktivitas yang tercatat di sini.</p>
            <?php endif; ?>
        </section>

    <?php if (!$auditMode): ?>
            <section class="admin-overview-panel admin-overview-actions" aria-labelledby="overview-action-title">
                <h2 id="overview-action-title">Buat Konten</h2>
                <a href="<?= e(base_url('/admin/lowongan/tambah')) ?>">Tambah Lowongan <span aria-hidden="true">→</span></a>
                <a href="<?= e(base_url('/admin/berita/tambah')) ?>">Tulis Berita <span aria-hidden="true">→</span></a>
            </section>
        </div>
    <?php endif; ?>
</div>

<?php require __DIR__ . '/../../templates/footer_sidebar.php'; ?>
</main>
</body>
</html>
