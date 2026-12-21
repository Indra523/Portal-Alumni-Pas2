<?php
/**
 * =====================================================
 * ADMIN - DETAIL RESPONS TRACER STUDY & EVALUASI DUDI
 * =====================================================
 */

requireRole('admin');
require_once __DIR__ . '/../../lib/tracer_study.php';

$db = db();
$id = filter_var($_GET['id'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$row = $id ? $db->selectOne(
    "SELECT r.*, f.judul AS form_judul, f.tahun_ajaran, f.tahun_survei, f.ump_acuan,
            a.nama_lengkap, a.nisn, a.jurusan, a.tahun_lulus, a.no_hp, u.email
     FROM tracer_study_responses r
     JOIN tracer_study_forms f ON r.form_id = f.id
     JOIN alumni a ON r.alumni_id = a.id
     JOIN users u ON a.user_id = u.id
     WHERE r.id = ?",
    [$id]
) : null;

if (!$row) {
    setFlash('warning', 'Data respons Tracer Study tidak ditemukan.');
    redirect('/admin/tracer-study');
}

$umpAcuan = (float) ($row['ump_acuan'] ?? TRACER_DEFAULT_UMP);
$dudi = $db->selectOne('SELECT * FROM tracer_study_dudi_evaluations WHERE response_id = ?', [$row['id']]);
$norm = tracerNormalizeResponse(array_merge($row, [
    'dudi_status' => $dudi['status'] ?? '',
    'dudi_score' => $dudi['skor_rata'] ?? null,
    'dudi_token' => $dudi['token'] ?? '',
]), $umpAcuan);
$ans = $norm['answers'];

// Buat tautan DUDI otomatis jika responden bekerja namun belum memiliki baris undangan DUDI (misal respons lama 1.0)
if ($norm['is_working'] && !$dudi) {
    $tok = tracerEnsureDudiInvite(
        $db,
        (int) $row['id'],
        (int) $row['form_id'],
        (int) $row['alumni_id'],
        $ans['nama_perusahaan'] ?? null,
        $ans['dudi_nama_penilai'] ?? null,
        $ans['dudi_jabatan_penilai'] ?? null,
        $ans['dudi_email_penilai'] ?? null
    );
    if ($tok) {
        $dudi = $db->selectOne('SELECT * FROM tracer_study_dudi_evaluations WHERE response_id = ?', [$row['id']]);
    }
}

$dudiShareUrl = $dudi ? base_url('/tracer-dudi?token=' . $dudi['token']) : null;

$pageTitle = 'Detail Respons Tracer Study';
$pageSubtitle = 'Rincian jawaban alumni dan hasil penilaian DUDI';
?>
<?php require __DIR__ . '/../../templates/header.php'; ?>
<?php require __DIR__ . '/../../templates/sidebar.php'; ?>

<div class="tracer-admin">
    <div>
        <a href="<?= e(base_url('/admin/tracer-study?form_id=' . (int) $row['form_id'])) ?>" class="tracer-btn">&larr; Kembali ke Analitik Tracer Study</a>
    </div>

    <section class="tracer-card" style="display:flex;flex-wrap:wrap;justify-content:space-between;align-items:center;gap:1rem;">
        <div>
            <div style="display:flex;flex-wrap:wrap;gap:.45rem;margin-bottom:.35rem;">
                <span class="tracer-pill is-blue"><?= e($norm['kombinasi_label']) ?></span>
                <span class="tracer-pill is-slate">Skema v<?= e($norm['schema_version']) ?></span>
                <span class="tracer-pill is-violet">Periode <?= e((string) $row['tahun_ajaran']) ?> (Survei <?= (int) ($row['tahun_survei'] ?? date('Y')) ?>)</span>
            </div>
            <h2 style="font-size:1.25rem;font-weight:800;color:#0f172a;"><?= e($norm['nama_lengkap']) ?></h2>
            <p style="font-size:.82rem;color:#64748b;margin-top:.2rem;">
                <?= e($norm['jurusan']) ?> · Lulus <?= e($norm['tahun_lulus']) ?>
                <?= $norm['nisn'] !== '' ? ' · NISN ' . e($norm['nisn']) : '' ?>
                · <?= e($norm['email']) ?>
            </p>
        </div>
        <div style="text-align:right;font-size:.78rem;color:#64748b;">
            <div>Dikirim: <strong><?= e(format_datetime($norm['submitted_at'])) ?></strong></div>
            <?php if (!empty($row['updated_at']) && $row['updated_at'] !== $row['submitted_at']): ?>
                <div>Diperbarui: <strong><?= e(format_datetime((string) $row['updated_at'])) ?></strong></div>
            <?php endif; ?>
            <div style="margin-top:.35rem;">
                <a href="<?= e(base_url('/admin/alumni/detail?id=' . $norm['alumni_id'])) ?>" class="tracer-btn">Profil Alumni &rarr;</a>
            </div>
        </div>
    </section>

    <section class="tracer-kpi-grid">
        <div class="tracer-kpi">
            <span class="tracer-kpi-label">Masa Tunggu</span>
            <span class="tracer-kpi-val" style="font-size:1.15rem;"><?= e($norm['wait_label']) ?></span>
            <span class="tracer-kpi-sub">Tgl Lulus: <?= e((string) ($ans['tanggal_lulus'] ?? '—')) ?></span>
        </div>
        <div class="tracer-kpi">
            <span class="tracer-kpi-label">Keselarasan Bidang</span>
            <span class="tracer-kpi-val" style="font-size:1.15rem;"><?= e($norm['alignment_label']) ?></span>
        </div>
        <div class="tracer-kpi">
            <span class="tracer-kpi-label">Pendapatan / Keuntungan</span>
            <span class="tracer-kpi-val" style="font-size:1.15rem;"><?= e($norm['income_formatted']) ?></span>
            <span class="tracer-kpi-sub">
                <?= match ($norm['income_vs_ump']) {
                    'above' => '>= UMP (' . format_rupiah($umpAcuan) . ')',
                    'below' => '< UMP (' . format_rupiah($umpAcuan) . ')',
                    default => 'Acuan UMP ' . format_rupiah($umpAcuan),
                } ?>
            </span>
        </div>
        <div class="tracer-kpi">
            <span class="tracer-kpi-label">Sertifikat Kompetensi</span>
            <span class="tracer-kpi-val" style="font-size:1.05rem;">
                <?= e(TRACER_CERTIFICATION_OPTIONS[$norm['cert_status']] ?? ($norm['cert_status'] ?: 'Belum terdata (v1)')) ?>
            </span>
            <span class="tracer-kpi-sub"><?= e((string) ($ans['sertifikasi_nama'] ?? '')) ?></span>
        </div>
    </section>

    <div class="tracer-breakdown-grid">
        <!-- Detail Aktivitas -->
        <section class="tracer-card" style="display:flex;flex-direction:column;gap:.85rem;">
            <h3 style="font-size:.95rem;font-weight:800;color:#0f172a;">Rincian Jawaban Alumni</h3>
            <table class="tracer-table">
                <tbody>
                    <?php if ($norm['is_working']): ?>
                        <tr><th>Perusahaan</th><td><?= e((string) ($ans['nama_perusahaan'] ?? '-')) ?> (<?= e(TRACER_INSTITUTION_TYPES[$ans['jenis_instansi'] ?? ''] ?? '-') ?>)</td></tr>
                        <tr><th>Jabatan &amp; Bidang</th><td><?= e((string) ($ans['jabatan'] ?? '-')) ?> · <?= e((string) ($ans['bidang_usaha'] ?? '-')) ?></td></tr>
                        <tr><th>Lokasi &amp; Mulai Kerja</th><td><?= e((string) ($ans['lokasi_kerja'] ?? '-')) ?> · Mulai <?= e((string) ($ans['tanggal_mulai_kerja'] ?? '-')) ?></td></tr>
                        <tr><th>Sumber Info Kerja</th><td><?= e(TRACER_JOB_SOURCE_OPTIONS[$ans['sumber_info_kerja'] ?? ''] ?? '-') ?></td></tr>
                    <?php endif; ?>
                    <?php if ($norm['is_entrepreneur']): ?>
                        <tr><th>Nama Usaha</th><td><?= e((string) ($ans['nama_usaha'] ?? '-')) ?> (<?= e(TRACER_BUSINESS_SCALES[$ans['skala_usaha'] ?? ''] ?? '-') ?>)</td></tr>
                        <tr><th>Bidang &amp; Lokasi</th><td><?= e((string) ($ans['bidang_usaha_wirausaha'] ?? ($ans['bidang_usaha'] ?? '-'))) ?> · <?= e((string) ($ans['lokasi_usaha'] ?? '-')) ?></td></tr>
                        <tr><th>Mulai &amp; Karyawan</th><td><?= e((string) ($ans['tanggal_mulai_usaha'] ?? '-')) ?> · <?= isset($ans['jumlah_karyawan']) ? (int) $ans['jumlah_karyawan'] . ' karyawan' : '-' ?></td></tr>
                    <?php endif; ?>
                    <?php if ($norm['is_studying']): ?>
                        <tr><th>Perguruan Tinggi</th><td><?= e((string) ($ans['nama_pt'] ?? '-')) ?> (<?= e((string) ($ans['jenjang_studi'] ?? '-')) ?>)</td></tr>
                        <tr><th>Program Studi &amp; Biaya</th><td><?= e((string) ($ans['prodi'] ?? '-')) ?> · <?= e(TRACER_STUDY_FUNDING_OPTIONS[$ans['jalur_biaya'] ?? ''] ?? '-') ?></td></tr>
                    <?php endif; ?>
                    <?php if ($norm['kombinasi'] === 'mencari_kerja' || $norm['kombinasi'] === 'lainnya'): ?>
                        <tr><th>Aktif Melamar</th><td><?= ($ans['aktif_melamar'] ?? '') === 'ya' ? 'Ya' : 'Tidak' ?> (<?= (int) ($ans['jumlah_lamaran'] ?? 0) ?> lamaran)</td></tr>
                        <tr><th>Kendala Pencarian Kerja</th><td>
                            <?php
                            $kList = array_map(
                                static fn(string $k): string => TRACER_SEEK_CONSTRAINTS[$k] ?? $k,
                                is_array($ans['kendala_kerja'] ?? null) ? $ans['kendala_kerja'] : []
                            );
                            echo $kList ? e(implode('; ', $kList)) : '—';
                            ?>
                        </td></tr>
                        <tr><th>Rencana Kegiatan</th><td><?= e((string) ($ans['rencana_kegiatan'] ?? '—')) ?></td></tr>
                    <?php endif; ?>
                    <tr><th>PKL (Durasi / Manfaat)</th><td><?= e((string) ($ans['pkl_durasi'] ?? '-')) ?> · Skor <?= e((string) ($ans['pkl_kesesuaian'] ?? '-')) ?>/5</td></tr>
                    <tr><th>Kompetensi (Teknis/Kom/Dig/Sikap)</th><td>
                        Relevansi <?= e((string) ($ans['relevansi_kompetensi'] ?? '-')) ?>/5 ·
                        Teknis <?= e((string) ($ans['kompetensi_teknis'] ?? '-')) ?> ·
                        Komunikasi <?= e((string) ($ans['kompetensi_komunikasi'] ?? '-')) ?> ·
                        Digital <?= e((string) ($ans['kompetensi_digital'] ?? '-')) ?> ·
                        Sikap <?= e((string) ($ans['kompetensi_sikap'] ?? '-')) ?>
                    </td></tr>
                    <tr><th>Saran Kurikulum</th><td><?= !empty($ans['saran_kurikulum']) ? nl2br(e((string) $ans['saran_kurikulum'])) : '—' ?></td></tr>
                    <tr><th>Testimoni</th><td><?= !empty($ans['testimoni']) ? nl2br(e((string) $ans['testimoni'])) : '—' ?></td></tr>
                </tbody>
            </table>
        </section>

        <!-- Evaluasi Kepuasan DUDI -->
        <section class="tracer-card" style="display:flex;flex-direction:column;gap:.85rem;">
            <h3 style="font-size:.95rem;font-weight:800;color:#0f172a;">Evaluasi Kepuasan Pengguna Lulusan (DUDI)</h3>
            <?php if (!$norm['is_working']): ?>
                <p style="font-size:.84rem;color:#64748b;">Responden tidak sedang bekerja sebagai karyawan pada periode ini, sehingga survei kepuasan DUDI tidak diterapkan.</p>
            <?php elseif ($dudi): ?>
                <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:.5rem;">
                    <span class="tracer-pill <?= $dudi['status'] === 'submitted' ? 'is-emerald' : 'is-amber' ?>">
                        <?= $dudi['status'] === 'submitted' ? 'Sudah Diisi Atasan / HRD' : 'Menunggu Penilaian Atasan / HRD' ?>
                    </span>
                    <?php if ($dudi['status'] === 'submitted'): ?>
                        <strong style="font-size:1.1rem;color:#059669;">Skor <?= number_format((float) $dudi['skor_rata'], 2, ',', '.') ?> / 5,00</strong>
                    <?php endif; ?>
                </div>

                <?php if ($dudiShareUrl): ?>
                    <div style="background:#f8fafc;border:1px solid #e2e8f0;border-radius:12px;padding:.8rem;">
                        <p style="font-size:.75rem;font-weight:700;color:#475569;margin-bottom:.35rem;">Tautan Publik Survei DUDI (Tanpa Login, Patuh UU PDP):</p>
                        <div style="display:flex;gap:.45rem;flex-wrap:wrap;">
                            <input type="text" readonly value="<?= e($dudiShareUrl) ?>" class="tracer-input" style="flex:1;min-width:180px;font-family:monospace;font-size:.76rem;">
                            <a href="<?= e($dudiShareUrl) ?>" target="_blank" rel="noopener noreferrer" class="tracer-btn is-primary">Buka &nearr;</a>
                        </div>
                    </div>
                <?php endif; ?>

                <table class="tracer-table">
                    <tbody>
                        <tr><th>Perusahaan</th><td><?= e((string) ($dudi['nama_perusahaan'] ?: '-')) ?></td></tr>
                        <tr><th>Penilai</th><td><?= e(trim(($dudi['nama_penilai'] ?: '-') . ($dudi['jabatan_penilai'] ? ' (' . $dudi['jabatan_penilai'] . ')' : ''))) ?></td></tr>
                        <?php if ($dudi['status'] === 'submitted'): ?>
                            <?php foreach (TRACER_DUDI_DIMENSIONS as $dimKey => $dimLabel): ?>
                                <tr><th><?= e($dimLabel) ?></th><td><strong><?= (int) ($dudi[$dimKey] ?? 0) ?> / 5</strong></td></tr>
                            <?php endforeach; ?>
                            <tr><th>Bersedia Merekrut Kembali</th><td><strong><?= e(ucfirst((string) ($dudi['minat_rekrut_lagi'] ?? '-'))) ?></strong></td></tr>
                            <tr><th>Keunggulan Lulusan</th><td><?= !empty($dudi['keunggulan_lulusan']) ? nl2br(e((string) $dudi['keunggulan_lulusan'])) : '—' ?></td></tr>
                            <tr><th>Saran Kurikulum DUDI</th><td><?= !empty($dudi['saran_kurikulum_dudi']) ? nl2br(e((string) $dudi['saran_kurikulum_dudi'])) : '—' ?></td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </section>
    </div>
</div>

<?php require __DIR__ . '/../../templates/footer_sidebar.php'; ?>
</main>
</body>
</html>
