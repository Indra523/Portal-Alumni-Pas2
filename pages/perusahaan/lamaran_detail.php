<?php

requireRole(['admin', 'perusahaan']);
require_once __DIR__ . '/../../lib/admin_jobs.php';
require_once __DIR__ . '/../../lib/admin_alumni.php';

$isBkk = isAdmin();
$listPath = $isBkk ? '/admin/lamaran' : '/perusahaan/lamaran';
$detailPath = $isBkk ? '/admin/lamaran/detail' : '/perusahaan/lamaran/detail';

$db = db();
$userId = getUserId();

$company = $isBkk ? null : getPerusahaanByUserId($userId);
if (!$isBkk && !$company) {
    setFlash('error', 'Lengkapi profil perusahaan terlebih dahulu.');
    redirect('/perusahaan/profil');
}

$filters = adminAppFilters($_GET, $isBkk);
$pageVal = filter_var($_GET['page'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 2]]);
if ($pageVal) {
    $filters['page'] = $pageVal;
}
$returnUrl = adminJobUrl($listPath, $filters);

$id = filter_var($_GET['id'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$lamaran = $id ? $db->selectOne(
    "SELECT l.*,
            lo.id AS job_id, lo.judul AS lowongan_judul, lo.posisi, lo.lokasi, lo.tipe_kerja,
            a.id AS alumni_id, a.user_id AS alumni_user_id, a.nama_lengkap, a.nisn, a.jurusan, a.tahun_lulus,
            a.foto_profil, a.no_hp, a.alamat, a.status_utama, a.nama_perusahaan AS alumni_perusahaan,
            a.nama_pt AS alumni_pt, a.nama_usaha AS alumni_usaha,
            u.email AS alumni_email,
            COALESCE(p.nama_perusahaan, 'BKK SMK Pasundan 2 Bandung') AS mitra_nama
     FROM lamaran l
     JOIN lowongan lo ON l.lowongan_id = lo.id
     JOIN alumni a ON l.alumni_id = a.id
     JOIN users u ON a.user_id = u.id
     LEFT JOIN perusahaan p ON lo.perusahaan_id = p.id
     WHERE l.id = ?" . (!$isBkk ? ' AND lo.perusahaan_id = ?' : ''),
    $isBkk ? [$id] : [$id, $company['id']]
) : null;

if (!$lamaran) {
    setFlash('warning', 'Data lamaran tidak ditemukan atau Anda tidak memiliki akses.');
    redirect($returnUrl);
}

$detailUrl = adminJobUrl($detailPath, ['id' => $id] + $filters);
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrfVerify();
    $newStatus = trim((string) ($_POST['status'] ?? ''));
    $catatan = mb_substr(trim((string) ($_POST['catatan'] ?? '')), 0, 500);

    if (!isset(ADMIN_APP_STATUSES[$newStatus])) {
        $errors['status'] = 'Pilih tahap seleksi yang valid.';
    } else {
        $db->update(
            'UPDATE lamaran SET status = ?, catatan = ?, updated_at = NOW() WHERE id = ?',
            [$newStatus, $catatan !== '' ? $catatan : null, $id]
        );
        $statusChanged = ($lamaran['status'] ?? '') !== $newStatus;
        $noteChanged = trim((string) ($lamaran['catatan'] ?? '')) !== $catatan;
        if ($statusChanged || ($noteChanged && $catatan !== '')) {
            $notifType = match ($newStatus) {
                'diterima' => 'success',
                'ditolak' => 'danger',
                default => 'info',
            };
            $msg = 'Status lamaran Anda pada "' . $lamaran['lowongan_judul'] . '" saat ini: ' . ADMIN_APP_STATUSES[$newStatus] . '.';
            if ($catatan !== '') {
                $msg .= ' Catatan: ' . $catatan;
            }
            createNotification((int) $lamaran['alumni_user_id'], 'Pembaruan Status Lamaran', $msg, $notifType, base_url('/alumni/lamaran'));
        }
        logActivity($userId, 'update_status_lamaran', "Lamaran ID: $id -> $newStatus");
        setFlash('success', 'Tindak lanjut lamaran berhasil disimpan.');
        header('Location: ' . $detailUrl, true, 303);
        exit;
    }
}

$appStatus = (string) ($lamaran['status'] ?? 'dikirim');
$statusTone = adminAppStatusTone($appStatus);
$statusText = ADMIN_APP_STATUSES[$appStatus] ?? ucfirst($appStatus);
$avatarUrl = adminAlumniAvatar($lamaran['foto_profil'] ?? null);
$careerInfo = adminAlumniCareerSummary($lamaran);
$coverLetter = trim((string) ($lamaran['surat_lamaran'] ?? ''));
$currentNote = trim((string) ($lamaran['catatan'] ?? ''));

$stageDescriptions = [
    'dikirim' => 'Lamaran baru masuk dari pelamar',
    'dilihat' => 'Berkas dan CV telah ditinjau',
    'diproses' => 'Kandidat masuk tahap wawancara / tes',
    'diterima' => 'Pelamar dinyatakan lolos seleksi',
    'ditolak' => 'Pelamar belum sesuai kualifikasi',
];

$pageTitle = 'Tindak Lanjut Lamaran';
$pageSubtitle = 'Tinjau berkas kandidat, surat lamaran, dan perbarui tahapan seleksi.';
?>
<?php require __DIR__ . '/../../templates/header.php'; ?>
<?php require __DIR__ . '/../../templates/sidebar.php'; ?>

<div class="admin-alumni alumni-admin-profile">
    <a class="alumni-admin-link alumni-admin-back" href="<?= e($returnUrl) ?>"><span aria-hidden="true">←</span> Kembali ke Lamaran Masuk</a>

    <!-- Header Kandidat & Lowongan -->
    <section class="alumni-admin-list alumni-admin-profile-main" aria-labelledby="ats-detail-title">
        <div class="alumni-admin-intro">
            <div class="alumni-admin-profile-id">
                <span class="alumni-admin-avatar" aria-hidden="true">
                    <?php if ($avatarUrl): ?><img src="<?= e($avatarUrl) ?>" alt="" width="52" height="52">
                    <?php else: ?><?= e(getInitials((string) $lamaran['nama_lengkap'])) ?><?php endif; ?>
                </span>
                <div>
                    <h2 id="ats-detail-title"><?= e((string) $lamaran['nama_lengkap']) ?></h2>
                    <p>Melamar <strong><?= e((string) $lamaran['lowongan_judul']) ?></strong> · <?= e((string) $lamaran['mitra_nama']) ?></p>
                </div>
            </div>
            <div class="alumni-admin-actions">
                <span class="alumni-type-pill tone-<?= e($statusTone) ?>"><?= e($statusText) ?></span>
                <?php if ($isBkk): ?>
                    <a class="alumni-admin-button" href="<?= e(base_url('/admin/alumni/detail?id=' . (int) $lamaran['alumni_id'])) ?>">Profil Alumni →</a>
                <?php endif; ?>
                <a class="alumni-admin-button" href="<?= e(base_url('/lowongan/detail?id=' . (int) $lamaran['job_id'])) ?>" target="_blank" rel="noopener noreferrer">Lihat Lowongan ↗</a>
            </div>
        </div>
    </section>

    <div class="ats-detail-grid">
        <!-- Kolom Kiri: Data Pelamar, CV & Surat Lamaran -->
        <div class="ats-detail-main">
            <section class="alumni-admin-list alumni-admin-profile-body" aria-labelledby="ats-candidate-info">
                <h3 id="ats-candidate-info">Profil &amp; Kontak Kandidat</h3>
                <dl class="alumni-admin-fields">
                    <div><dt>Email</dt><dd><?= e((string) $lamaran['alumni_email']) ?></dd></div>
                    <div><dt>Nomor HP / WhatsApp</dt><dd><?= e((string) ($lamaran['no_hp'] ?: '—')) ?></dd></div>
                    <div><dt>Jurusan</dt><dd><?= e((string) ($lamaran['jurusan'] ?: '—')) ?></dd></div>
                    <div><dt>Tahun lulus</dt><dd><?= e((string) ($lamaran['tahun_lulus'] ?: '—')) ?></dd></div>
                    <div><dt>Posisi dilamar</dt><dd><?= e((string) ($lamaran['posisi'] ?: 'Umum')) ?></dd></div>
                    <div><dt>Status karier saat ini</dt><dd><?= e($careerInfo['label']) ?></dd></div>
                    <div><dt>Tanggal melamar</dt><dd><?= e(format_date((string) $lamaran['created_at'], 'j F Y, H:i')) ?></dd></div>
                    <div><dt>Diperbarui</dt><dd><?= !empty($lamaran['updated_at']) ? e(format_date((string) $lamaran['updated_at'], 'j F Y, H:i')) : '—' ?></dd></div>
                </dl>
            </section>

            <section class="alumni-admin-list alumni-admin-profile-body" aria-labelledby="ats-cv-title">
                <div class="alumni-admin-intro" style="padding:0 0 .9rem 0;border-bottom:1px solid var(--alumni-line);margin-bottom:1rem;">
                    <div>
                        <h3 id="ats-cv-title">Curriculum Vitae &amp; Surat Lamaran</h3>
                        <p>Periksa dokumen pendukung sebelum menentukan tahap seleksi.</p>
                    </div>
                    <?php if (!empty($lamaran['cv_path'])): ?>
                        <a class="alumni-admin-button is-primary" href="<?= e(base_url('/lampiran?jenis=cv&id=' . (int) $lamaran['id'])) ?>" target="_blank" rel="noopener noreferrer">
                            Buka / Unduh CV ↗
                        </a>
                    <?php endif; ?>
                </div>

                <?php if (empty($lamaran['cv_path'])): ?>
                    <p class="alumni-admin-muted" style="margin-bottom:1rem;">Pelamar tidak melampirkan berkas CV terpisah.</p>
                <?php endif; ?>

                <div class="ats-cover-letter-box">
                    <strong class="ats-cover-letter-label">Surat Lamaran / Pengantar</strong>
                    <?php if ($coverLetter !== ''): ?>
                        <p class="ats-cover-letter-text"><?= nl2br(e($coverLetter)) ?></p>
                    <?php else: ?>
                        <p class="alumni-admin-muted" style="margin:.35rem 0 0;">Tidak ada surat pengantar yang ditulis pelamar.</p>
                    <?php endif; ?>
                </div>
            </section>
        </div>

        <!-- Kolom Kanan: Panel Tindak Lanjut Seleksi -->
        <aside class="alumni-admin-list alumni-admin-profile-body ats-detail-side" aria-labelledby="ats-action-title">
            <h3 id="ats-action-title">Keputusan &amp; Tindak Lanjut</h3>
            <p class="alumni-admin-muted" style="margin:.25rem 0 1rem;">Perubahan status akan mengirim notifikasi ke akun alumni pelamar.</p>

            <?php if ($errors): ?>
                <p class="alumni-admin-create-error" role="alert" style="margin-bottom:.85rem;"><?= e(reset($errors)) ?></p>
            <?php endif; ?>

            <form method="post" action="<?= e($detailUrl) ?>" class="ats-action-panel-form">
                <?= csrfField() ?>

                <fieldset style="border:0;margin:0;padding:0;">
                    <legend class="alumni-field-label" style="margin-bottom:.5rem;">Pilih Tahap Seleksi</legend>
                    <div class="ats-stage-radios">
                        <?php foreach (ADMIN_APP_STATUSES as $stKey => $stLabel): ?>
                            <label class="ats-stage-option">
                                <input type="radio" name="status" value="<?= e($stKey) ?>" <?= $appStatus === $stKey ? 'checked' : '' ?>>
                                <span>
                                    <strong><?= e($stLabel) ?></strong>
                                    <small><?= e($stageDescriptions[$stKey] ?? '') ?></small>
                                </span>
                            </label>
                        <?php endforeach; ?>
                    </div>
                </fieldset>

                <div class="alumni-admin-create-field">
                    <label for="ats-note">Catatan tindak lanjut / informasi wawancara (opsional)</label>
                    <textarea id="ats-note" name="catatan" rows="4" maxlength="500"
                              placeholder="Contoh: Jadwal interview Senin 10.00 WIB di kantor HRD, harap membawa fotokopi KTP &amp; ijazah."><?= e($currentNote) ?></textarea>
                </div>

                <div class="ats-detail-submit-row">
                    <button type="submit" class="alumni-admin-button is-primary" style="width:100%;">Simpan Tindak Lanjut</button>
                </div>
            </form>
        </aside>
    </div>
</div>

<?php require __DIR__ . '/../../templates/footer_sidebar.php'; ?>
</main>
</body>
</html>
