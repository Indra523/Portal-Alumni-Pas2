<?php

requireRole('admin');
require_once __DIR__ . '/../../lib/admin_perusahaan.php';

$db = db();
$filters = adminCompanyFilters($_GET);
$returnPage = filter_var($_GET['page'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 2]]);
if ($returnPage) {
    $filters['page'] = $returnPage;
}
$returnUrl = adminCompanyUrl('/admin/perusahaan', $filters);
$id = filter_var($_GET['id'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$company = $id ? $db->selectOne(
    "SELECT p.*, u.email AS login_email, u.status AS user_status, u.created_at AS register_date
     FROM perusahaan p JOIN users u ON u.id = p.user_id WHERE p.id = ? AND u.role = 'perusahaan'",
    [$id]
) : null;

if (!$company) {
    setFlash('warning', 'Data mitra perusahaan tidak ditemukan.');
    redirect($returnUrl);
}

$userId = (int) $company['user_id'];
$detailUrl = adminCompanyUrl('/admin/perusahaan/detail', ['id' => $id] + $filters);
$editUrl = adminCompanyUrl('/admin/perusahaan/edit', ['id' => $id] + $filters);
$pending = $company['user_status'] === 'pending';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = $_POST['csrf_token'] ?? null;
    if (!is_string($token) || isCSRFTokenExpired() || !validateCSRFToken($token)) {
        http_response_code(403);
        exit('Sesi formulir tidak valid. Muat ulang halaman dan coba lagi.');
    }

    $action = $_POST['action'] ?? '';
    if (in_array($action, ['approve', 'reject'], true)) {
        $approved = $action === 'approve';
        $reason = is_string($_POST['reason'] ?? null) ? mb_substr(trim($_POST['reason']), 0, 500) : '';
        $db->beginTransaction();
        try {
            $changed = $db->update(
                "UPDATE perusahaan p JOIN users u ON u.id = p.user_id
                 SET p.status = ?, u.status = ?
                 WHERE p.id = ? AND u.role = 'perusahaan' AND u.status = 'pending'",
                [$approved ? 'approved' : 'rejected', $approved ? 'active' : 'rejected', $id]
            );
            if ($changed) {
                $message = $approved
                    ? 'Akun mitra perusahaan Anda telah disetujui dan siap digunakan untuk mempublikasikan lowongan.'
                    : 'Pendaftaran mitra belum dapat disetujui. ' . ($reason !== '' ? $reason : 'Hubungi admin BKK sekolah untuk informasi lebih lanjut.');
                createNotification(
                    $userId,
                    $approved ? 'Akun Mitra Disetujui' : 'Pendaftaran Mitra Ditolak',
                    $message,
                    $approved ? 'success' : 'danger',
                    $approved ? base_url('/perusahaan/dashboard') : null
                );
                logActivity(getUserId(), $action . '_perusahaan', "Verifikasi perusahaan ID: $id");
            }
            $db->commit();
            setFlash($changed ? 'success' : 'warning', $changed ? ($approved ? 'Mitra perusahaan disetujui.' : 'Pendaftaran mitra ditolak.') : 'Pendaftaran mitra ini sudah diproses.');
        } catch (Throwable $error) {
            $db->rollback();
            error_log('Company moderation failed: ' . $error->getCode());
            setFlash('error', 'Keputusan belum tersimpan. Coba lagi.');
            header('Location: ' . $detailUrl, true, 303);
            exit;
        }
        header('Location: ' . $returnUrl, true, 303);
        exit;
    }

    if ($action === 'delete' && ($_POST['confirmed'] ?? '') === '1') {
        $logoFile = trim((string) ($company['logo'] ?? ''));
        if ($db->delete("DELETE FROM users WHERE id = ? AND role = 'perusahaan'", [$userId])) {
            if ($logoFile !== '' && preg_match('/\A[a-zA-Z0-9][a-zA-Z0-9._-]*\.(?:jpe?g|png|webp|gif)\z/i', $logoFile)) {
                @unlink(__DIR__ . '/../../uploads/companies/' . $logoFile);
            }
            logActivity(getUserId(), 'Hapus Perusahaan', "Perusahaan ID: $id (" . $company['nama_perusahaan'] . ')');
            setFlash('success', 'Akun dan data mitra perusahaan berhasil dihapus.');
        }
        header('Location: ' . $returnUrl, true, 303);
        exit;
    }
}

$jobs = $db->select(
    "SELECT id, judul, tipe_kerja, lokasi, status, deadline, created_at
     FROM lowongan WHERE perusahaan_id = ? ORDER BY created_at DESC, id DESC LIMIT 10",
    [$id]
);
$activities = $db->select(
    'SELECT aktivitas, detail, created_at FROM log_aktivitas WHERE user_id = ? ORDER BY created_at DESC, id DESC LIMIT 15',
    [$userId]
);
$logoUrl = adminCompanyLogo($company['logo'] ?? null);
$websiteUrl = trim((string) ($company['website'] ?? ''));
$hasSafeWebsite = $websiteUrl !== '' && preg_match('~\Ahttps?://~i', $websiteUrl);

$profileFields = [
    'Bidang usaha' => $company['bidang_usaha'],
    'Contact person (PIC)' => $company['contact_person'],
    'Nomor telepon' => $company['no_telp'],
    'Email resmi perusahaan' => $company['email'],
    'Email login akun' => $company['login_email'],
    'Alamat kantor' => $company['alamat'],
    'Tanggal terdaftar' => !empty($company['register_date']) ? format_date((string) $company['register_date'], 'j F Y') : null,
];
$pageTitle = $pending ? 'Tinjau Mitra Perusahaan' : 'Detail Mitra Perusahaan';
$pageSubtitle = 'Profil industri, kontak HRD/PIC, dan aktivitas lowongan.';
?>
<?php require __DIR__ . '/../../templates/header.php'; ?>
<?php require __DIR__ . '/../../templates/sidebar.php'; ?>

<div class="admin-alumni alumni-admin-profile">
    <a class="alumni-admin-link alumni-admin-back" href="<?= e($returnUrl) ?>"><span aria-hidden="true">←</span> Kembali ke Daftar Mitra</a>

    <section class="alumni-admin-list alumni-admin-profile-main" aria-labelledby="partner-profile-title">
        <div class="alumni-admin-intro">
            <div class="alumni-admin-profile-id">
                <span class="alumni-admin-avatar" aria-hidden="true">
                    <?php if ($logoUrl): ?><img src="<?= e($logoUrl) ?>" alt="" width="52" height="52">
                    <?php else: ?><?= e(getInitials((string) $company['nama_perusahaan'])) ?><?php endif; ?>
                </span>
                <div>
                    <h2 id="partner-profile-title"><?= e((string) $company['nama_perusahaan']) ?></h2>
                    <p><?= e((string) ($company['bidang_usaha'] ?: 'Bidang usaha belum diisi')) ?></p>
                </div>
            </div>
            <div class="alumni-admin-actions">
                <span class="alumni-admin-badge" data-status="<?= e((string) $company['user_status']) ?>"><?= e(ADMIN_COMPANY_STATES[$company['user_status']] ?? 'Nonaktif') ?></span>
                <a class="alumni-admin-button is-primary" href="<?= e($editUrl) ?>">Edit Data Mitra</a>
            </div>
        </div>

        <div class="alumni-admin-profile-body">
            <h3>Informasi &amp; Kontak Mitra</h3>
            <dl class="alumni-admin-fields">
                <?php foreach ($profileFields as $label => $value): ?>
                    <div><dt><?= e($label) ?></dt><dd><?= e((string) ($value ?: '—')) ?></dd></div>
                <?php endforeach; ?>
                <div>
                    <dt>Website</dt>
                    <dd>
                        <?php if ($hasSafeWebsite): ?>
                            <a class="alumni-admin-name-link" href="<?= e($websiteUrl) ?>" target="_blank" rel="noopener noreferrer"><?= e($websiteUrl) ?></a>
                        <?php else: ?>
                            —
                        <?php endif; ?>
                    </dd>
                </div>
            </dl>

            <?php if (!empty($company['deskripsi'])): ?>
                <div style="margin-top:1.1rem;padding-top:1rem;border-top:1px solid var(--alumni-line);">
                    <strong style="display:block;font-size:.8125rem;color:var(--alumni-muted);margin-bottom:.3rem;">Deskripsi Perusahaan</strong>
                    <p style="margin:0;line-height:1.6;"><?= nl2br(e((string) $company['deskripsi'])) ?></p>
                </div>
            <?php endif; ?>

            <?php if ($pending): ?>
                <section class="alumni-admin-review" aria-labelledby="partner-review-title">
                    <h3 id="partner-review-title">Verifikasi Mitra BKK</h3>
                    <p>Periksa legalitas, bidang usaha, dan kontak penanggung jawab sebelum menyetujui akun perusahaan.</p>
                    <div class="alumni-admin-actions">
                        <form method="post" action="<?= e($detailUrl) ?>">
                            <?= csrfField() ?>
                            <button type="submit" name="action" value="approve" class="alumni-admin-button is-primary">Setujui Mitra</button>
                        </form>
                        <details class="alumni-admin-choice">
                            <summary class="alumni-admin-button is-danger">Tolak Pendaftaran</summary>
                            <form method="post" action="<?= e($detailUrl) ?>">
                                <?= csrfField() ?>
                                <label for="rejection-reason">Alasan penolakan (opsional)</label>
                                <textarea id="rejection-reason" name="reason" rows="3" maxlength="500"></textarea>
                                <button type="submit" name="action" value="reject" class="alumni-admin-button is-danger">Konfirmasi Penolakan</button>
                            </form>
                        </details>
                    </div>
                </section>
            <?php endif; ?>
        </div>
    </section>

    <div class="alumni-admin-profile-secondary">
        <section class="alumni-admin-list alumni-admin-profile-body" aria-labelledby="partner-jobs-title">
            <h3 id="partner-jobs-title">Lowongan Kerja Mitra</h3>
            <?php if (!$jobs): ?>
                <p class="alumni-admin-muted" style="margin-top:.75rem;">Belum ada lowongan yang diterbitkan mitra ini.</p>
            <?php else: ?>
                <ul class="alumni-admin-history" role="list">
                    <?php foreach ($jobs as $job): ?>
                        <li>
                            <strong>
                                <a class="alumni-admin-name-link" href="<?= e(base_url('/lowongan/detail?id=' . (int) $job['id'])) ?>"><?= e((string) $job['judul']) ?></a>
                            </strong>
                            <?= statusBadge((string) $job['status']) ?>
                            <p><?= e(ucfirst((string) $job['tipe_kerja'])) ?><?= !empty($job['lokasi']) ? ' · ' . e((string) $job['lokasi']) : '' ?></p>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </section>

        <section class="alumni-admin-list alumni-admin-profile-body" aria-labelledby="partner-activity-title">
            <h3 id="partner-activity-title">Aktivitas Akun Mitra</h3>
            <?php if (!$activities): ?>
                <p class="alumni-admin-muted" style="margin-top:.75rem;">Belum ada riwayat aktivitas.</p>
            <?php else: ?>
                <ul class="alumni-admin-history" role="list">
                    <?php foreach ($activities as $activity): ?>
                        <li>
                            <strong><?= e((string) $activity['aktivitas']) ?></strong>
                            <p><?= e((string) ($activity['detail'] ?? '')) ?></p>
                            <?php if (!empty($activity['created_at'])): ?><p><?= e(format_date((string) $activity['created_at'], 'j F Y, H:i')) ?></p><?php endif; ?>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </section>
    </div>

    <details class="alumni-admin-removal alumni-admin-detail-panel">
        <summary>Hapus Akun Mitra Perusahaan</summary>
        <form method="post" action="<?= e($detailUrl) ?>">
            <?= csrfField() ?>
            <label><input type="checkbox" name="confirmed" value="1" required> Saya memahami bahwa akun mitra beserta lowongan terkait akan dihapus permanen.</label>
            <button type="submit" name="action" value="delete" class="alumni-admin-button is-danger">Hapus Permanen</button>
        </form>
    </details>
</div>

<?php require __DIR__ . '/../../templates/footer_sidebar.php'; ?>
</main>
</body>
</html>
