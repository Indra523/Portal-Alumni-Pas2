<?php
/**
 * =====================================================
 * ALUMNI - PENGAJUAN DOKUMEN & RIWAYAT STATUS
 * =====================================================
 */

requireRole('alumni');
require_once __DIR__ . '/../../lib/admin_dokumen.php';

$db = db();
$userId = getUserId();
$userName = getUserName() ?: 'Alumni';
$alumni = getAlumniByUserId($userId);

if (!$alumni) {
    setFlash('error', 'Profil alumni tidak ditemukan.');
    redirect('/alumni/dashboard');
}

$errors = [];
$form = [
    'jenis_dokumen' => 'legalisir_ijazah',
    'jumlah' => '3',
    'keperluan' => '',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrfVerify();
    $action = trim((string) ($_POST['action'] ?? 'create'));

    if ($action === 'resubmit') {
        $docId = filter_var($_POST['dokumen_id'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $docRow = $docId ? $db->selectOne(
            "SELECT * FROM pengajuan_dokumen WHERE id = ? AND alumni_id = ? AND status = 'perlu_perbaikan'",
            [$docId, $alumni['id']]
        ) : null;

        if (!$docRow) {
            setFlash('error', 'Pengajuan yang diminta untuk perbaikan tidak ditemukan atau statusnya sudah berubah.');
            redirect('/alumni/dokumen');
        }

        $jumlah = max(1, min(10, (int) ($_POST['jumlah'] ?? $docRow['jumlah_salinan'] ?? 1)));
        $keperluan = mb_substr(trim((string) ($_POST['keperluan'] ?? '')), 0, 500);
        if ($keperluan === '') {
            $errors['resubmit_' . $docId] = 'Keterangan keperluan dokumen tidak boleh kosong.';
        }

        $newFilename = $docRow['file_pendukung'];
        if (!empty($_FILES['file_pendukung']['name'])) {
            $uploader = new FileUploader('doc');
            if ($uploader->upload($_FILES['file_pendukung'])) {
                $newFilename = $uploader->getFilename();
            } else {
                $errors['resubmit_' . $docId] = $uploader->getError() ?: 'Gagal mengunggah berkas perbaikan.';
            }
        }

        if (empty($errors)) {
            $db->beginTransaction();
            try {
                $db->update(
                    "UPDATE pengajuan_dokumen SET jumlah_salinan = ?, keperluan = ?, file_pendukung = ?, status = 'menunggu', updated_at = NOW() WHERE id = ?",
                    [$jumlah, $keperluan, $newFilename, $docId]
                );
                recordDocumentLog(
                    $db,
                    (int) $docId,
                    $userId,
                    $alumni['nama_lengkap'] ?: $userName,
                    'alumni',
                    'perlu_perbaikan',
                    'menunggu',
                    'Perbaikan dikirim ulang oleh alumni.'
                );
                $admins = $db->select("SELECT id FROM users WHERE role = 'admin' AND status = 'active'");
                foreach ($admins as $adm) {
                    createNotification(
                        (int) $adm['id'],
                        'Perbaikan Pengajuan Dokumen',
                        $alumni['nama_lengkap'] . ' mengirim ulang perbaikan pengajuan ' . (DOC_TYPES[$docRow['jenis_dokumen']] ?? $docRow['jenis_dokumen']) . '.',
                        'info',
                        base_url('/admin/dokumen/detail?id=' . (int) $docId)
                    );
                }
                $db->commit();
            } catch (Throwable $e) {
                $db->rollback();
                throw $e;
            }

            logActivity($userId, 'resubmit_dokumen', "Dokumen ID: $docId");
            setFlash('success', 'Perbaikan dokumen berhasil dikirim ulang dan sedang menunggu verifikasi.');
            redirect('/alumni/dokumen');
        }
    } else {
        $form['jenis_dokumen'] = trim((string) ($_POST['jenis_dokumen'] ?? ''));
        $form['jumlah'] = (string) max(1, min(10, (int) ($_POST['jumlah'] ?? 1)));
        $form['keperluan'] = mb_substr(trim((string) ($_POST['keperluan'] ?? '')), 0, 500);

        if (!isset(DOC_TYPES[$form['jenis_dokumen']])) {
            $errors['jenis_dokumen'] = 'Pilih jenis dokumen yang valid.';
        }
        if ($form['keperluan'] === '') {
            $errors['keperluan'] = 'Tuliskan keperluan pengajuan dokumen.';
        }

        $uploadedFile = null;
        if (!empty($_FILES['file_pendukung']['name'])) {
            $uploader = new FileUploader('doc');
            if ($uploader->upload($_FILES['file_pendukung'])) {
                $uploadedFile = $uploader->getFilename();
            } else {
                $errors['file_pendukung'] = $uploader->getError() ?: 'Gagal mengunggah lampiran berkas.';
            }
        }

        if (empty($errors)) {
            $db->beginTransaction();
            try {
                $newId = $db->insert(
                    "INSERT INTO pengajuan_dokumen (alumni_id, jenis_dokumen, keperluan, jumlah_salinan, file_pendukung, status, created_at, updated_at)
                     VALUES (?, ?, ?, ?, ?, 'menunggu', NOW(), NOW())",
                    [$alumni['id'], $form['jenis_dokumen'], $form['keperluan'], (int) $form['jumlah'], $uploadedFile]
                );
                recordDocumentLog(
                    $db,
                    $newId,
                    $userId,
                    $alumni['nama_lengkap'] ?: $userName,
                    'alumni',
                    null,
                    'menunggu',
                    'Pengajuan baru dikirim oleh alumni.'
                );
                $admins = $db->select("SELECT id FROM users WHERE role = 'admin' AND status = 'active'");
                foreach ($admins as $adm) {
                    createNotification(
                        (int) $adm['id'],
                        'Pengajuan Dokumen Baru',
                        $alumni['nama_lengkap'] . ' mengajukan ' . DOC_TYPES[$form['jenis_dokumen']] . ' (' . (int) $form['jumlah'] . ' rangkap).',
                        'info',
                        base_url('/admin/dokumen/detail?id=' . $newId)
                    );
                }
                $db->commit();
            } catch (Throwable $e) {
                $db->rollback();
                throw $e;
            }

            logActivity($userId, 'create_dokumen', "Dokumen ID: $newId ({$form['jenis_dokumen']})");
            setFlash('success', 'Pengajuan dokumen berhasil dikirim dan tercatat di riwayat.');
            redirect('/alumni/dokumen');
        }
    }
}

$dokumenList = $db->select(
    'SELECT * FROM pengajuan_dokumen WHERE alumni_id = ? ORDER BY created_at DESC, id DESC',
    [$alumni['id']]
);

$logsByDoc = [];
if (!empty($dokumenList)) {
    $docIds = array_map(static fn(array $r): int => (int) $r['id'], $dokumenList);
    $placeholders = implode(',', array_fill(0, count($docIds), '?'));
    $allLogs = $db->select(
        "SELECT * FROM pengajuan_dokumen_logs WHERE pengajuan_id IN ($placeholders) ORDER BY id DESC",
        $docIds
    );
    foreach ($allLogs as $lg) {
        $logsByDoc[(int) $lg['pengajuan_id']][] = $lg;
    }
}

$pageTitle = 'Pengajuan Dokumen';
$pageSubtitle = 'Ajukan legalisir ijazah, transkrip nilai, SKL, atau duplikat dokumen sekolah';
?>
<?php require __DIR__ . '/../../templates/header.php'; ?>
<?php require __DIR__ . '/../../templates/sidebar.php'; ?>

<div class="max-w-5xl mx-auto space-y-6">
    <!-- Form Pengajuan Baru -->
    <section class="bg-white rounded-3xl border border-slate-200/90 p-6 sm:p-7 shadow-xs">
        <div class="mb-5">
            <h2 class="text-lg font-extrabold text-slate-900">Ajukan Permohonan Dokumen Baru</h2>
            <p class="text-xs text-slate-500 mt-0.5">Petugas TU / BKK akan memverifikasi berkas dan menjadwalkan pengambilan jika disetujui.</p>
        </div>

        <?php if (!empty($errors)): ?>
            <div class="mb-4 bg-rose-50 border border-rose-200 text-rose-800 rounded-2xl p-4 text-xs space-y-1">
                <?php foreach ($errors as $err): ?>
                    <div>• <?= e($err) ?></div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <form method="POST" action="" enctype="multipart/form-data" class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <?= csrfField() ?>
            <input type="hidden" name="action" value="create">

            <div>
                <label for="jenis_dokumen" class="block text-xs font-bold text-slate-700 mb-1">Jenis Dokumen *</label>
                <select id="jenis_dokumen" name="jenis_dokumen" required class="w-full px-3.5 py-2.5 text-sm rounded-xl border border-slate-300 bg-white">
                    <?php foreach (DOC_TYPES as $k => $lbl): ?>
                        <option value="<?= e($k) ?>" <?= $form['jenis_dokumen'] === $k ? 'selected' : '' ?>><?= e($lbl) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div>
                <label for="jumlah" class="block text-xs font-bold text-slate-700 mb-1">Jumlah Lembar / Rangkap *</label>
                <input id="jumlah" name="jumlah" type="number" min="1" max="10" required value="<?= e($form['jumlah']) ?>"
                       class="w-full px-3.5 py-2.5 text-sm rounded-xl border border-slate-300">
            </div>

            <div class="sm:col-span-2">
                <label for="keperluan" class="block text-xs font-bold text-slate-700 mb-1">Keperluan Pengajuan *</label>
                <textarea id="keperluan" name="keperluan" rows="2" required placeholder="Contoh: Persyaratan melamar kerja di PT Telkom Akses / pendaftaran kuliah"
                          class="w-full px-3.5 py-2.5 text-sm rounded-xl border border-slate-300"><?= e($form['keperluan']) ?></textarea>
            </div>

            <div class="sm:col-span-2">
                <label for="file_pendukung" class="block text-xs font-bold text-slate-700 mb-1">Lampiran Berkas Pendukung (PDF / JPG / PNG, maks. 5 MB)</label>
                <input id="file_pendukung" name="file_pendukung" type="file" accept=".pdf,.jpg,.jpeg,.png"
                       class="w-full px-3.5 py-2 text-xs rounded-xl border border-slate-300 bg-slate-50">
                <p class="text-[11px] text-slate-500 mt-1">Disarankan melampirkan scan ijazah/transkrip yang akan dilegalisir untuk mempercepat verifikasi.</p>
            </div>

            <div class="sm:col-span-2 flex justify-end">
                <button type="submit" class="px-6 py-2.5 rounded-xl bg-primary-600 hover:bg-primary-700 text-white text-xs font-bold shadow-md shadow-primary-600/20 transition">
                    Kirim Pengajuan Dokumen
                </button>
            </div>
        </form>
    </section>

    <!-- Daftar & Riwayat Pengajuan Alumni -->
    <section class="space-y-4">
        <div class="flex items-center justify-between">
            <h3 class="text-base font-extrabold text-slate-900">Riwayat Pengajuan Dokumen Anda (<?= count($dokumenList) ?>)</h3>
        </div>

        <?php if (empty($dokumenList)): ?>
            <div class="bg-white rounded-3xl border border-slate-200 p-8 text-center text-sm text-slate-500">
                Anda belum pernah mengajukan dokumen melalui portal ini.
            </div>
        <?php else: ?>
            <?php foreach ($dokumenList as $doc): ?>
                <?php
                $docId = (int) $doc['id'];
                $st = (string) ($doc['status'] ?? 'menunggu');
                $tone = adminDocStatusTone($st);
                $pillClass = match ($tone) {
                    'emerald' => 'bg-emerald-100 text-emerald-800',
                    'rose' => 'bg-rose-100 text-rose-800',
                    'violet' => 'bg-violet-100 text-violet-800',
                    'blue' => 'bg-blue-100 text-blue-800',
                    default => 'bg-amber-100 text-amber-800',
                };
                $docLogs = $logsByDoc[$docId] ?? [];
                ?>
                <article class="bg-white rounded-3xl border border-slate-200/90 p-5 sm:p-6 shadow-xs space-y-4" x-data="{ showLogs: false }">
                    <div class="flex flex-col sm:flex-row sm:items-start justify-between gap-3">
                        <div>
                            <div class="flex flex-wrap items-center gap-2 mb-1.5">
                                <span class="px-3 py-0.5 rounded-full text-[11px] font-bold <?= $pillClass ?>">
                                    <?= e(DOC_STATUS_LABELS[$st] ?? ucfirst($st)) ?>
                                </span>
                                <span class="text-xs text-slate-400">#<?= $docId ?> · Diajukan <?= e(format_datetime((string) $doc['created_at'])) ?></span>
                            </div>
                            <h4 class="text-base font-extrabold text-slate-900">
                                <?= e(DOC_TYPES[$doc['jenis_dokumen']] ?? (string) $doc['jenis_dokumen']) ?>
                                <span class="text-xs font-semibold text-slate-500">(<?= (int) ($doc['jumlah_salinan'] ?? 1) ?> rangkap)</span>
                            </h4>
                            <p class="text-xs sm:text-sm text-slate-600 mt-1"><?= e((string) ($doc['keperluan'] ?? '-')) ?></p>
                        </div>

                        <div class="flex flex-wrap gap-2 flex-shrink-0">
                            <?php if (!empty($doc['file_pendukung'])): ?>
                                <a href="<?= e(base_url('/lampiran?jenis=dokumen&id=' . $docId . '&preview=1')) ?>" target="_blank" rel="noopener noreferrer"
                                   class="px-3.5 py-2 rounded-xl border border-slate-300 text-xs font-bold text-slate-700 hover:bg-slate-50">
                                    Pratinjau Berkas &nearr;
                                </a>
                            <?php endif; ?>
                            <?php if (!empty($docLogs)): ?>
                                <button type="button" @click="showLogs = !showLogs" class="px-3.5 py-2 rounded-xl bg-slate-100 text-xs font-bold text-slate-700 hover:bg-slate-200">
                                    Riwayat (<?= count($docLogs) ?>)
                                </button>
                            <?php endif; ?>
                        </div>
                    </div>

                    <?php if (!empty($doc['catatan_admin']) || !empty($doc['jadwal_pengambilan'])): ?>
                        <div class="p-3.5 rounded-2xl <?= $st === 'perlu_perbaikan' ? 'bg-violet-50 border border-violet-200' : ($st === 'ditolak' ? 'bg-rose-50 border border-rose-200' : 'bg-slate-50 border border-slate-200') ?> text-xs space-y-1">
                            <?php if (!empty($doc['jadwal_pengambilan'])): ?>
                                <div class="font-bold text-emerald-700">Jadwal Pengambilan: <?= e(format_date((string) $doc['jadwal_pengambilan'], 'd F Y')) ?></div>
                            <?php endif; ?>
                            <?php if (!empty($doc['catatan_admin'])): ?>
                                <div class="text-slate-700"><strong>Catatan Petugas:</strong> <?= e((string) $doc['catatan_admin']) ?></div>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>

                    <!-- Form Kirim Ulang Perbaikan jika status perlu_perbaikan -->
                    <?php if ($st === 'perlu_perbaikan'): ?>
                        <form method="POST" action="" enctype="multipart/form-data" class="p-4 rounded-2xl border border-violet-200 bg-violet-50/40 space-y-3">
                            <?= csrfField() ?>
                            <input type="hidden" name="action" value="resubmit">
                            <input type="hidden" name="dokumen_id" value="<?= $docId ?>">
                            <p class="text-xs font-extrabold text-violet-900">Kirim Perbaikan Dokumen &amp; Ajukan Verifikasi Ulang</p>
                            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                                <div>
                                    <label class="block text-[11px] font-bold text-slate-700 mb-1">Jumlah Rangkap</label>
                                    <input type="number" name="jumlah" min="1" max="10" value="<?= (int) ($doc['jumlah_salinan'] ?? 1) ?>"
                                           class="w-full px-3 py-2 text-xs rounded-xl border border-slate-300 bg-white">
                                </div>
                                <div class="sm:col-span-2">
                                    <label class="block text-[11px] font-bold text-slate-700 mb-1">Unggah Berkas Pengganti (Opsional, PDF/JPG/PNG)</label>
                                    <input type="file" name="file_pendukung" accept=".pdf,.jpg,.jpeg,.png"
                                           class="w-full px-3 py-1.5 text-xs rounded-xl border border-slate-300 bg-white">
                                </div>
                            </div>
                            <div>
                                <label class="block text-[11px] font-bold text-slate-700 mb-1">Keterangan / Keperluan *</label>
                                <textarea name="keperluan" rows="2" required class="w-full px-3 py-2 text-xs rounded-xl border border-slate-300 bg-white"><?= e((string) ($doc['keperluan'] ?? '')) ?></textarea>
                            </div>
                            <div class="flex justify-end">
                                <button type="submit" class="px-4 py-2 rounded-xl bg-violet-700 hover:bg-violet-800 text-white text-xs font-bold transition">
                                    Kirim Ulang Perbaikan
                                </button>
                            </div>
                        </form>
                    <?php endif; ?>

                    <!-- Timeline Riwayat -->
                    <?php if (!empty($docLogs)): ?>
                        <div x-show="showLogs" x-cloak class="pt-3 border-t border-slate-100 space-y-2">
                            <?php foreach ($docLogs as $lg): ?>
                                <div class="text-xs border-l-2 border-slate-300 pl-3 py-0.5">
                                    <span class="font-bold text-slate-800"><?= e(DOC_STATUS_LABELS[$lg['status_ke']] ?? $lg['status_ke']) ?></span>
                                    <span class="text-slate-400">· <?= e((string) $lg['actor_name']) ?> · <?= e(format_datetime((string) $lg['created_at'])) ?></span>
                                    <?php if (!empty($lg['catatan'])): ?>
                                        <p class="text-slate-600 mt-0.5"><?= e((string) $lg['catatan']) ?></p>
                                    <?php endif; ?>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </article>
            <?php endforeach; ?>
        <?php endif; ?>
    </section>
</div>

<?php require __DIR__ . '/../../templates/footer_sidebar.php'; ?>
</main>
</body>
</html>
