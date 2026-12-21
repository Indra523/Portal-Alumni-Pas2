<?php
/**
 * =====================================================
 * ADMIN - DETAIL & TINDAK LANJUT PENGAJUAN DOKUMEN
 * =====================================================
 */

requireRole('admin');
require_once __DIR__ . '/../../lib/admin_dokumen.php';

$db = db();
$userId = getUserId();
$userName = getUserName() ?: 'Admin BKK';

$filters = adminDocFilters($_GET);
$pageVal = filter_var($_GET['page'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 2]]);
if ($pageVal) {
    $filters['page'] = $pageVal;
}
$returnUrl = adminDocUrl('/admin/dokumen', $filters);

$id = filter_var($_GET['id'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$doc = $id ? $db->selectOne(
    "SELECT d.*, a.id AS alumni_id, a.user_id AS alumni_user_id, a.nama_lengkap, a.nisn, a.jurusan, a.tahun_lulus, a.no_hp, u.email
     FROM pengajuan_dokumen d
     JOIN alumni a ON d.alumni_id = a.id
     JOIN users u ON a.user_id = u.id
     WHERE d.id = ?",
    [$id]
) : null;

if (!$doc) {
    setFlash('warning', 'Data pengajuan dokumen tidak ditemukan.');
    redirect($returnUrl);
}

$detailUrl = adminDocUrl('/admin/dokumen/detail', ['id' => $id] + $filters);
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrfVerify();

    $newStatus = trim((string) ($_POST['status'] ?? ''));
    $catatanAdmin = mb_substr(trim((string) ($_POST['catatan_admin'] ?? '')), 0, 800);
    $tanggalAmbil = trim((string) ($_POST['tanggal_ambil'] ?? ''));

    if (!isset(DOC_STATUS_LABELS[$newStatus])) {
        $errors['status'] = 'Pilih status pengajuan dokumen yang valid.';
    }
    if (in_array($newStatus, ['perlu_perbaikan', 'ditolak'], true) && $catatanAdmin === '') {
        $errors['catatan_admin'] = 'Alasan / catatan wajib diisi saat status Perlu Perbaikan atau Ditolak.';
    }
    if ($tanggalAmbil !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $tanggalAmbil)) {
        $errors['tanggal_ambil'] = 'Format tanggal pengambilan tidak valid.';
    }

    if (empty($errors)) {
        $oldStatus = (string) ($doc['status'] ?? 'menunggu');
        $tglParam = ($tanggalAmbil !== '' && in_array($newStatus, ['disetujui', 'selesai'], true)) ? $tanggalAmbil : null;

        $db->beginTransaction();
        try {
            $db->update(
                'UPDATE pengajuan_dokumen SET status = ?, catatan_admin = ?, jadwal_pengambilan = ?, updated_at = NOW() WHERE id = ?',
                [$newStatus, $catatanAdmin !== '' ? $catatanAdmin : null, $tglParam, $id]
            );

            $statusChanged = $oldStatus !== $newStatus;
            $noteChanged = trim((string) ($doc['catatan_admin'] ?? '')) !== $catatanAdmin;
            if ($statusChanged || ($noteChanged && $catatanAdmin !== '') || ($doc['jadwal_pengambilan'] ?? null) !== $tglParam) {
                recordDocumentLog(
                    $db,
                    (int) $id,
                    $userId,
                    $userName,
                    'admin',
                    $oldStatus,
                    $newStatus,
                    $catatanAdmin !== '' ? $catatanAdmin : ($tglParam ? 'Jadwal pengambilan: ' . $tglParam : null)
                );

                $docLabel = DOC_TYPES[$doc['jenis_dokumen']] ?? (string) $doc['jenis_dokumen'];
                $notifType = match ($newStatus) {
                    'disetujui', 'selesai' => 'success',
                    'ditolak' => 'danger',
                    'perlu_perbaikan' => 'warning',
                    default => 'info',
                };
                $msg = 'Status pengajuan ' . $docLabel . ' Anda diperbarui menjadi: ' . DOC_STATUS_LABELS[$newStatus] . '.';
                if ($tglParam) {
                    $msg .= ' Jadwal pengambilan: ' . format_date($tglParam, 'd F Y') . '.';
                }
                if ($catatanAdmin !== '') {
                    $msg .= ' Catatan petugas: ' . $catatanAdmin;
                }
                createNotification((int) $doc['alumni_user_id'], 'Pembaruan Pengajuan Dokumen', $msg, $notifType, base_url('/alumni/dokumen'));
            }
            $db->commit();
        } catch (Throwable $e) {
            $db->rollback();
            throw $e;
        }

        logActivity($userId, 'update_pengajuan_dokumen', "Dokumen ID: $id ($oldStatus -> $newStatus)");
        setFlash('success', 'Status pengajuan dokumen berhasil diperbarui.');
        header('Location: ' . $detailUrl, true, 303);
        exit;
    }
}

$logs = $db->select(
    'SELECT * FROM pengajuan_dokumen_logs WHERE pengajuan_id = ? ORDER BY id DESC',
    [$id]
);

$filePath = (string) ($doc['file_pendukung'] ?? '');
$fileExt = $filePath !== '' ? strtolower(pathinfo($filePath, PATHINFO_EXTENSION)) : '';
$previewUrl = $filePath !== '' ? base_url('/lampiran?jenis=dokumen&id=' . (int) $doc['id'] . '&preview=1') : '';
$downloadUrl = $filePath !== '' ? base_url('/lampiran?jenis=dokumen&id=' . (int) $doc['id']) : '';

$statusDescriptions = [
    'menunggu' => 'Permohonan baru masuk / menunggu verifikasi petugas TU & BKK',
    'perlu_perbaikan' => 'Berkas kurang lengkap; alumni diminta mengunggah perbaikan',
    'disetujui' => 'Berkas valid dan dokumen sedang/sudah siap diambil',
    'ditolak' => 'Permohonan tidak dapat diproses (wajib sertakan alasan)',
    'selesai' => 'Dokumen legalisir/surat telah diserahkan kepada alumni',
];

$curStatus = (string) ($doc['status'] ?? 'menunggu');
$curTone = adminDocStatusTone($curStatus);

$pageTitle = 'Proses Pengajuan Dokumen';
$pageSubtitle = 'Periksa berkas pendukung, riwayat status, dan tindak lanjut layanan';
?>
<?php require __DIR__ . '/../../templates/header.php'; ?>
<?php require __DIR__ . '/../../templates/sidebar.php'; ?>

<div class="tracer-admin">
    <div style="display:flex;flex-wrap:wrap;justify-content:space-between;align-items:center;gap:.65rem;">
        <a href="<?= e($returnUrl) ?>" class="tracer-btn">&larr; Kembali ke Daftar Pengajuan</a>
        <a href="<?= e(base_url('/admin/alumni/detail?id=' . (int) $doc['alumni_id'])) ?>" class="tracer-btn">Profil Alumni &rarr;</a>
    </div>

    <!-- Header Pengajuan -->
    <section class="tracer-card" style="display:flex;flex-wrap:wrap;justify-content:space-between;align-items:center;gap:1rem;">
        <div>
            <div style="display:flex;flex-wrap:wrap;gap:.45rem;margin-bottom:.35rem;">
                <span class="tracer-pill is-<?= e($curTone === 'violet' ? 'violet' : ($curTone === 'emerald' ? 'emerald' : ($curTone === 'rose' ? 'rose' : ($curTone === 'blue' ? 'blue' : 'amber')))) ?>">
                    <?= e(DOC_STATUS_LABELS[$curStatus] ?? ucfirst($curStatus)) ?>
                </span>
                <span class="tracer-pill is-slate">ID #<?= (int) $doc['id'] ?></span>
            </div>
            <h2 style="font-size:1.2rem;font-weight:800;color:#0f172a;">
                <?= e(DOC_TYPES[$doc['jenis_dokumen']] ?? (string) $doc['jenis_dokumen']) ?> — <?= e((string) $doc['nama_lengkap']) ?>
            </h2>
            <p style="font-size:.82rem;color:#64748b;margin-top:.2rem;">
                <?= e((string) ($doc['jurusan'] ?: '-')) ?> · Lulus <?= e((string) ($doc['tahun_lulus'] ?: '-')) ?>
                <?= !empty($doc['nisn']) ? ' · NISN ' . e((string) $doc['nisn']) : '' ?>
                · <?= e((string) $doc['email']) ?>
            </p>
        </div>
        <div style="text-align:right;font-size:.78rem;color:#64748b;">
            <div>Diajukan: <strong><?= e(format_datetime((string) $doc['created_at'])) ?></strong></div>
            <?php if (!empty($doc['updated_at'])): ?>
                <div>Diperbarui: <strong><?= e(format_datetime((string) $doc['updated_at'])) ?></strong></div>
            <?php endif; ?>
        </div>
    </section>

    <div class="doc-detail-grid">
        <!-- Kolom Kiri: Info, Pratinjau Berkas & Audit Log -->
        <div style="display:flex;flex-direction:column;gap:1.15rem;">
            <section class="tracer-card">
                <h3 style="font-size:.95rem;font-weight:800;color:#0f172a;margin-bottom:.75rem;">Rincian Permohonan</h3>
                <table class="tracer-table">
                    <tbody>
                        <tr><th>Jenis Dokumen</th><td><strong><?= e(DOC_TYPES[$doc['jenis_dokumen']] ?? (string) $doc['jenis_dokumen']) ?></strong></td></tr>
                        <tr><th>Jumlah Rangkap</th><td><?= (int) ($doc['jumlah_salinan'] ?? 1) ?> lembar / rangkap</td></tr>
                        <tr><th>Keperluan</th><td><?= nl2br(e((string) ($doc['keperluan'] ?? '-'))) ?></td></tr>
                        <tr><th>No. HP / WA Pemohon</th><td><?= e((string) ($doc['no_hp'] ?: '—')) ?></td></tr>
                        <tr><th>Jadwal Pengambilan</th><td><?= !empty($doc['jadwal_pengambilan']) ? e(format_date((string) $doc['jadwal_pengambilan'], 'd F Y')) : 'Belum dijadwalkan' ?></td></tr>
                        <tr><th>Catatan Terakhir Admin</th><td><?= !empty($doc['catatan_admin']) ? nl2br(e((string) $doc['catatan_admin'])) : '—' ?></td></tr>
                    </tbody>
                </table>
            </section>

            <section class="tracer-card" style="display:flex;flex-direction:column;gap:.85rem;">
                <div style="display:flex;flex-wrap:wrap;justify-content:space-between;align-items:center;gap:.5rem;">
                    <h3 style="font-size:.95rem;font-weight:800;color:#0f172a;">Pratinjau Berkas Pendukung</h3>
                    <?php if ($filePath !== ''): ?>
                        <div style="display:flex;gap:.45rem;flex-wrap:wrap;">
                            <a href="<?= e($previewUrl) ?>" target="_blank" rel="noopener noreferrer" class="tracer-btn">Buka Tab Baru &nearr;</a>
                            <a href="<?= e($downloadUrl) ?>" class="tracer-btn is-primary">Unduh Berkas</a>
                        </div>
                    <?php endif; ?>
                </div>

                <?php if ($filePath === ''): ?>
                    <p style="font-size:.84rem;color:#64748b;padding:1rem;background:#f8fafc;border-radius:10px;">
                        Pemohon tidak mengunggah berkas lampiran. Jika berkas wajib (misal scan ijazah/rapor), ubah status ke <strong>Perlu Perbaikan</strong> agar alumni dapat mengunggah ulang.
                    </p>
                <?php elseif ($fileExt === 'pdf'): ?>
                    <iframe src="<?= e($previewUrl) ?>" title="Pratinjau PDF Dokumen" class="doc-preview-frame"></iframe>
                <?php elseif (in_array($fileExt, ['jpg', 'jpeg', 'png'], true)): ?>
                    <div style="border:1px solid #e2e8f0;border-radius:12px;overflow:hidden;background:#f8fafc;text-align:center;padding:.75rem;">
                        <img src="<?= e($previewUrl) ?>" alt="Pratinjau Dokumen Pendukung" style="max-width:100%;max-height:460px;object-fit:contain;margin:0 auto;">
                    </div>
                <?php else: ?>
                    <p style="font-size:.84rem;color:#64748b;">Format berkas tidak mendukung pratinjau langsung. Gunakan tombol Unduh Berkas di atas.</p>
                <?php endif; ?>
            </section>

            <section class="tracer-card" style="display:flex;flex-direction:column;gap:.85rem;">
                <h3 style="font-size:.95rem;font-weight:800;color:#0f172a;">Riwayat Proses &amp; Audit Trail</h3>
                <?php if (empty($logs)): ?>
                    <p style="font-size:.84rem;color:#64748b;">Belum ada catatan perubahan status pada permohonan ini.</p>
                <?php else: ?>
                    <div class="doc-timeline">
                        <?php foreach ($logs as $lg): ?>
                            <div class="doc-timeline-item">
                                <div style="display:flex;flex-wrap:wrap;align-items:center;gap:.45rem;">
                                    <strong style="font-size:.82rem;color:#0f172a;"><?= e((string) $lg['actor_name']) ?></strong>
                                    <span class="tracer-pill is-slate"><?= e(ucfirst((string) $lg['actor_role'])) ?></span>
                                    <span style="font-size:.76rem;color:#174fd3;font-weight:700;">
                                        <?= $lg['status_dari'] ? e(DOC_STATUS_LABELS[$lg['status_dari']] ?? $lg['status_dari']) . ' → ' : '' ?>
                                        <?= e(DOC_STATUS_LABELS[$lg['status_ke']] ?? $lg['status_ke']) ?>
                                    </span>
                                </div>
                                <?php if (!empty($lg['catatan'])): ?>
                                    <p style="font-size:.8rem;color:#334155;"><?= e((string) $lg['catatan']) ?></p>
                                <?php endif; ?>
                                <span style="font-size:.72rem;color:#64748b;"><?= e(format_datetime((string) $lg['created_at'])) ?></span>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </section>
        </div>

        <!-- Kolom Kanan: Form Tindak Lanjut Admin -->
        <aside class="tracer-card" style="display:flex;flex-direction:column;gap:.9rem;">
            <div>
                <h3 style="font-size:.98rem;font-weight:800;color:#0f172a;">Tindak Lanjut Petugas</h3>
                <p style="font-size:.76rem;color:#64748b;margin-top:.2rem;">Setiap perubahan akan mencatat riwayat dan mengirim notifikasi ke akun alumni.</p>
            </div>

            <?php if (!empty($errors)): ?>
                <div style="background:#fff1f2;border:1px solid #fecdd3;color:#be123c;border-radius:10px;padding:.75rem;font-size:.78rem;">
                    <?php foreach ($errors as $err): ?>
                        <div>• <?= e($err) ?></div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <form method="POST" action="" style="display:flex;flex-direction:column;gap:.9rem;">
                <?= csrfField() ?>

                <div style="display:flex;flex-direction:column;gap:.45rem;">
                    <span style="font-size:.76rem;font-weight:700;color:#334155;">Status Pengajuan *</span>
                    <?php foreach (DOC_STATUS_LABELS as $stKey => $stLabel): ?>
                        <label style="display:flex;align-items:flex-start;gap:.55rem;padding:.6rem .7rem;border:1px solid #e2e8f0;border-radius:10px;cursor:pointer;background:<?= $curStatus === $stKey ? '#eff6ff' : '#ffffff' ?>;">
                            <input type="radio" name="status" value="<?= e($stKey) ?>" <?= $curStatus === $stKey ? 'checked' : '' ?> style="margin-top:.2rem;">
                            <span>
                                <strong style="display:block;font-size:.82rem;color:#0f172a;"><?= e($stLabel) ?></strong>
                                <small style="display:block;font-size:.72rem;color:#64748b;"><?= e($statusDescriptions[$stKey] ?? '') ?></small>
                            </span>
                        </label>
                    <?php endforeach; ?>
                </div>

                <div>
                    <label for="tanggal_ambil" style="display:block;font-size:.76rem;font-weight:700;color:#334155;margin-bottom:.25rem;">
                        Jadwal Pengambilan Dokumen (opsional untuk Disetujui / Selesai)
                    </label>
                    <input id="tanggal_ambil" type="date" name="tanggal_ambil" value="<?= e((string) ($doc['jadwal_pengambilan'] ?? '')) ?>" class="tracer-input">
                </div>

                <div>
                    <label for="catatan_admin" style="display:block;font-size:.76rem;font-weight:700;color:#334155;margin-bottom:.25rem;">
                        Catatan / Alasan Perbaikan atau Penolakan
                    </label>
                    <textarea id="catatan_admin" name="catatan_admin" rows="4" maxlength="800"
                              placeholder="Wajib diisi jika memilih Perlu Perbaikan atau Ditolak. Contoh: Scan ijazah buram, mohon unggah ulang format PDF maksimal 5 MB."
                              class="tracer-textarea"><?= e((string) ($doc['catatan_admin'] ?? '')) ?></textarea>
                </div>

                <button type="submit" class="tracer-btn is-primary" style="width:100%;padding:.72rem;">
                    Simpan Tindak Lanjut &amp; Notifikasi Alumni
                </button>
            </form>
        </aside>
    </div>
</div>

<?php require __DIR__ . '/../../templates/footer_sidebar.php'; ?>
</main>
</body>
</html>
