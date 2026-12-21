<?php
/**
 * =====================================================
 * ALUMNI - HASIL PENGISIAN TRACER STUDY
 * =====================================================
 */

requireRole('alumni');
require_once __DIR__ . '/../../lib/tracer_study.php';

$db = db();
$userId = getUserId();
$alumni = getAlumniByUserId($userId);

if (!$alumni) {
    setFlash('error', 'Profil alumni tidak ditemukan.');
    redirect('/alumni/dashboard');
}

$requestedFormId = filter_var($_GET['form_id'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$response = null;
if ($requestedFormId) {
    $response = $db->selectOne(
        'SELECT r.*, f.judul, f.tahun_ajaran, f.tahun_survei, f.ump_acuan, f.status AS form_status
         FROM tracer_study_responses r
         JOIN tracer_study_forms f ON r.form_id = f.id
         WHERE r.alumni_id = ? AND r.form_id = ?',
        [$alumni['id'], $requestedFormId]
    );
}
if (!$response) {
    $response = $db->selectOne(
        'SELECT r.*, f.judul, f.tahun_ajaran, f.tahun_survei, f.ump_acuan, f.status AS form_status
         FROM tracer_study_responses r
         JOIN tracer_study_forms f ON r.form_id = f.id
         WHERE r.alumni_id = ?
         ORDER BY r.submitted_at DESC, r.id DESC
         LIMIT 1',
        [$alumni['id']]
    );
}

if (!$response) {
    setFlash('warning', 'Anda belum mengisi kuesioner Tracer Study.');
    redirect('/alumni/tracer-study');
}

$umpAcuan = (float) ($response['ump_acuan'] ?? TRACER_DEFAULT_UMP);
$norm = tracerNormalizeResponse(array_merge($alumni, $response), $umpAcuan);
$ans = $norm['answers'];

$dudiEval = $db->selectOne(
    'SELECT * FROM tracer_study_dudi_evaluations WHERE response_id = ?',
    [$response['id']]
);
if ($norm['is_working'] && !$dudiEval && !empty($ans['nama_perusahaan'])) {
    $tok = tracerEnsureDudiInvite(
        $db,
        (int) $response['id'],
        (int) $response['form_id'],
        (int) $alumni['id'],
        $ans['nama_perusahaan'] ?? null,
        $ans['dudi_nama_penilai'] ?? null,
        $ans['dudi_jabatan_penilai'] ?? null,
        $ans['dudi_email_penilai'] ?? null
    );
    if ($tok) {
        $dudiEval = $db->selectOne('SELECT * FROM tracer_study_dudi_evaluations WHERE response_id = ?', [$response['id']]);
    }
}

$dudiShareUrl = $dudiEval ? base_url('/tracer-dudi?token=' . $dudiEval['token']) : null;

$pageTitle = 'Hasil Tracer Study';
$pageSubtitle = 'Ringkasan partisipasi dan detail jawaban Tracer Study Anda';
?>
<?php require __DIR__ . '/../../templates/header.php'; ?>
<?php require __DIR__ . '/../../templates/sidebar.php'; ?>

<div class="max-w-4xl mx-auto space-y-6">
    <!-- Banner Status Pengisian -->
    <div class="rounded-3xl p-6 sm:p-7 text-white shadow-lg" style="background: linear-gradient(135deg, #059669 0%, #0f172a 100%);">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div class="flex items-start gap-4">
                <div class="w-12 h-12 rounded-2xl bg-white/15 flex items-center justify-center flex-shrink-0">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                </div>
                <div>
                    <div class="text-xs font-semibold text-emerald-200">
                        Periode <?= e((string) $response['tahun_ajaran']) ?> · Skema v<?= e($norm['schema_version']) ?>
                    </div>
                    <h2 class="text-xl font-extrabold mt-0.5"><?= e((string) $response['judul']) ?></h2>
                    <p class="text-xs text-emerald-100/90 mt-1">
                        Dikirim <?= e(format_datetime((string) $response['submitted_at'])) ?>
                        <?php if (!empty($response['updated_at']) && $response['updated_at'] !== $response['submitted_at']): ?>
                            · Diperbarui <?= e(format_datetime((string) $response['updated_at'])) ?>
                        <?php endif; ?>
                    </p>
                </div>
            </div>
            <?php if (($response['form_status'] ?? '') === 'active'): ?>
                <a href="<?= base_url('/alumni/tracer-study?form_id=' . (int) $response['form_id']) ?>"
                   class="px-4 py-2.5 rounded-xl bg-white text-slate-900 text-xs font-bold hover:bg-emerald-50 transition text-center flex-shrink-0">
                    Ubah Jawaban
                </a>
            <?php endif; ?>
        </div>
    </div>

    <!-- Tautan Survei Kepuasan DUDI untuk Atasan (jika bekerja) -->
    <?php if ($norm['is_working'] && $dudiEval): ?>
        <div class="bg-white rounded-3xl border border-blue-200 p-5 sm:p-6 shadow-xs space-y-3" x-data="{ copied: false }">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div>
                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-bold <?= $dudiEval['status'] === 'submitted' ? 'bg-emerald-100 text-emerald-800' : 'bg-blue-100 text-blue-800' ?>">
                        <?= $dudiEval['status'] === 'submitted' ? 'Evaluasi DUDI Sudah Diisi' : 'Menunggu Penilaian Atasan / HRD' ?>
                    </span>
                    <h3 class="text-base font-extrabold text-slate-900 mt-1">Tautan Survei Kepuasan Dunia Kerja (DUDI)</h3>
                    <p class="text-xs text-slate-500 mt-0.5">
                        Bagikan tautan berikut kepada atasan langsung atau HRD di <strong><?= e((string) ($ans['nama_perusahaan'] ?: 'perusahaan Anda')) ?></strong>. Tautan ini aman tanpa perlu login dan tidak membuka data pribadi sensitif Anda.
                    </p>
                </div>
                <?php if ($dudiEval['status'] === 'submitted' && $dudiEval['skor_rata'] !== null): ?>
                    <div class="px-4 py-2 rounded-2xl bg-emerald-50 border border-emerald-200 text-right">
                        <span class="block text-[11px] font-bold text-emerald-700">Skor Kepuasan DUDI</span>
                        <span class="text-xl font-black text-emerald-800"><?= number_format((float) $dudiEval['skor_rata'], 2, ',', '.') ?> / 5,00</span>
                    </div>
                <?php endif; ?>
            </div>
            <?php if ($dudiShareUrl): ?>
                <div class="flex flex-col sm:flex-row gap-2">
                    <input type="text" readonly value="<?= e($dudiShareUrl) ?>"
                           class="flex-1 px-3.5 py-2.5 text-xs font-mono rounded-xl border border-slate-300 bg-slate-50 text-slate-700">
                    <button type="button"
                            @click="navigator.clipboard?.writeText('<?= e($dudiShareUrl) ?>'); copied = true; setTimeout(() => copied = false, 2200)"
                            class="px-4 py-2.5 rounded-xl bg-primary-600 hover:bg-primary-700 text-white text-xs font-bold transition flex-shrink-0">
                        <span x-text="copied ? 'Tautan Tersalin' : 'Salin Tautan DUDI'"></span>
                    </button>
                    <a href="<?= e($dudiShareUrl) ?>" target="_blank" rel="noopener noreferrer"
                       class="px-4 py-2.5 rounded-xl border border-slate-300 text-xs font-bold text-slate-700 hover:bg-slate-50 text-center flex-shrink-0">
                        Buka Formulir &nearr;
                    </a>
                </div>
            <?php endif; ?>
        </div>
    <?php endif; ?>

    <!-- Ringkasan Jawaban -->
    <div class="bg-white rounded-3xl border border-slate-200/90 p-6 sm:p-7 shadow-xs space-y-6">
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 pb-5 border-b border-slate-100">
            <div>
                <p class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Kombinasi Aktivitas</p>
                <p class="text-sm font-extrabold text-primary-700 mt-1"><?= e($norm['kombinasi_label']) ?></p>
            </div>
            <div>
                <p class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Masa Tunggu</p>
                <p class="text-sm font-bold text-slate-900 mt-1"><?= e($norm['wait_label']) ?></p>
            </div>
            <div>
                <p class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Keselarasan Jurusan</p>
                <p class="text-sm font-bold text-slate-900 mt-1"><?= e($norm['alignment_label']) ?></p>
            </div>
            <div>
                <p class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Sertifikat Kompetensi</p>
                <p class="text-sm font-bold text-slate-900 mt-1">
                    <?= e(TRACER_CERTIFICATION_OPTIONS[$norm['cert_status']] ?? ($norm['cert_status'] !== '' ? $norm['cert_status'] : 'Belum terdata')) ?>
                </p>
            </div>
        </div>

        <?php if ($norm['is_working']): ?>
            <div class="space-y-3">
                <h3 class="text-sm font-extrabold uppercase tracking-wider text-slate-700">Detail Pekerjaan</h3>
                <dl class="grid grid-cols-1 sm:grid-cols-2 gap-3 text-sm">
                    <div class="p-3 rounded-xl bg-slate-50"><dt class="text-xs text-slate-500">Perusahaan / Instansi</dt><dd class="font-bold text-slate-900"><?= e((string) ($ans['nama_perusahaan'] ?? '-')) ?></dd></div>
                    <div class="p-3 rounded-xl bg-slate-50"><dt class="text-xs text-slate-500">Jabatan</dt><dd class="font-bold text-slate-900"><?= e((string) ($ans['jabatan'] ?? '-')) ?></dd></div>
                    <div class="p-3 rounded-xl bg-slate-50"><dt class="text-xs text-slate-500">Lokasi Kerja</dt><dd class="font-semibold text-slate-800"><?= e((string) ($ans['lokasi_kerja'] ?? '-')) ?></dd></div>
                    <div class="p-3 rounded-xl bg-slate-50"><dt class="text-xs text-slate-500">Pendapatan per Bulan</dt><dd class="font-bold text-slate-900"><?= e($norm['income_formatted']) ?></dd></div>
                </dl>
            </div>
        <?php endif; ?>

        <?php if ($norm['is_entrepreneur']): ?>
            <div class="space-y-3">
                <h3 class="text-sm font-extrabold uppercase tracking-wider text-slate-700">Detail Kewirausahaan</h3>
                <dl class="grid grid-cols-1 sm:grid-cols-2 gap-3 text-sm">
                    <div class="p-3 rounded-xl bg-slate-50"><dt class="text-xs text-slate-500">Nama Usaha</dt><dd class="font-bold text-slate-900"><?= e((string) ($ans['nama_usaha'] ?? '-')) ?></dd></div>
                    <div class="p-3 rounded-xl bg-slate-50"><dt class="text-xs text-slate-500">Bidang Usaha</dt><dd class="font-semibold text-slate-800"><?= e((string) ($ans['bidang_usaha_wirausaha'] ?? ($ans['bidang_usaha'] ?? '-'))) ?></dd></div>
                    <div class="p-3 rounded-xl bg-slate-50"><dt class="text-xs text-slate-500">Keuntungan / Omset</dt><dd class="font-bold text-slate-900"><?= e($norm['income_formatted']) ?></dd></div>
                    <div class="p-3 rounded-xl bg-slate-50"><dt class="text-xs text-slate-500">Skala / Karyawan</dt><dd class="font-semibold text-slate-800"><?= e(TRACER_BUSINESS_SCALES[$ans['skala_usaha'] ?? ''] ?? '-') ?><?= isset($ans['jumlah_karyawan']) ? ' · ' . (int) $ans['jumlah_karyawan'] . ' karyawan' : '' ?></dd></div>
                </dl>
            </div>
        <?php endif; ?>

        <?php if ($norm['is_studying']): ?>
            <div class="space-y-3">
                <h3 class="text-sm font-extrabold uppercase tracking-wider text-slate-700">Detail Pendidikan Lanjut</h3>
                <dl class="grid grid-cols-1 sm:grid-cols-2 gap-3 text-sm">
                    <div class="p-3 rounded-xl bg-slate-50"><dt class="text-xs text-slate-500">Perguruan Tinggi</dt><dd class="font-bold text-slate-900"><?= e((string) ($ans['nama_pt'] ?? '-')) ?></dd></div>
                    <div class="p-3 rounded-xl bg-slate-50"><dt class="text-xs text-slate-500">Program Studi &amp; Jenjang</dt><dd class="font-bold text-slate-900"><?= e(trim(($ans['jenjang_studi'] ?? '') . ' ' . ($ans['prodi'] ?? '-'))) ?></dd></div>
                </dl>
            </div>
        <?php endif; ?>

        <?php if ($norm['kombinasi'] === 'mencari_kerja' || $norm['kombinasi'] === 'lainnya'): ?>
            <div class="space-y-3">
                <h3 class="text-sm font-extrabold uppercase tracking-wider text-slate-700">Status Pencarian Kerja &amp; Rencana</h3>
                <dl class="grid grid-cols-1 sm:grid-cols-2 gap-3 text-sm">
                    <div class="p-3 rounded-xl bg-slate-50"><dt class="text-xs text-slate-500">Aktif Melamar</dt><dd class="font-bold text-slate-900"><?= ($ans['aktif_melamar'] ?? '') === 'ya' ? 'Ya' : 'Tidak' ?><?= isset($ans['jumlah_lamaran']) ? ' (' . (int) $ans['jumlah_lamaran'] . ' lamaran)' : '' ?></dd></div>
                    <div class="p-3 rounded-xl bg-slate-50"><dt class="text-xs text-slate-500">Rencana Kegiatan</dt><dd class="font-semibold text-slate-800"><?= e((string) ($ans['rencana_kegiatan'] ?? '-')) ?></dd></div>
                </dl>
            </div>
        <?php endif; ?>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 pt-2 border-t border-slate-100">
            <div class="p-4 rounded-2xl bg-slate-50">
                <p class="text-xs font-bold text-slate-500 mb-1">Saran Kurikulum &amp; Pembelajaran</p>
                <p class="text-sm text-slate-800"><?= !empty($ans['saran_kurikulum']) ? nl2br(e((string) $ans['saran_kurikulum'])) : '—' ?></p>
            </div>
            <div class="p-4 rounded-2xl bg-slate-50">
                <p class="text-xs font-bold text-slate-500 mb-1">Testimoni Alumni</p>
                <p class="text-sm text-slate-800"><?= !empty($ans['testimoni']) ? nl2br(e((string) $ans['testimoni'])) : '—' ?></p>
            </div>
        </div>

        <div class="flex flex-wrap justify-between items-center gap-3 pt-2">
            <a href="<?= base_url('/alumni/dashboard') ?>" class="px-5 py-2.5 rounded-xl border border-slate-300 text-xs font-bold text-slate-700 hover:bg-slate-50 transition">
                &larr; Kembali ke Dashboard
            </a>
            <?php if (($response['form_status'] ?? '') === 'active'): ?>
                <a href="<?= base_url('/alumni/tracer-study?form_id=' . (int) $response['form_id']) ?>" class="px-5 py-2.5 rounded-xl bg-primary-600 text-white text-xs font-bold hover:bg-primary-700 transition">
                    Perbarui Data Tracer Study
                </a>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php require __DIR__ . '/../../templates/footer_sidebar.php'; ?>
</main>
</body>
</html>
