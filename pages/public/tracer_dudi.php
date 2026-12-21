<?php
/**
 * =====================================================
 * PUBLIK - KUESIONER KEPUASAN PENGGUNA LULUSAN (DUDI)
 * Akses via token unik tanpa login (patuh UU PDP No. 27/2022)
 * =====================================================
 */

require_once __DIR__ . '/../../lib/tracer_study.php';

$db = db();
$token = strtolower(trim((string) ($_GET['token'] ?? $_POST['token'] ?? '')));
$isValidTokenFormat = preg_match('/^[a-f0-9]{64}$/', $token) === 1;

// Minimisasi data: HANYA menampilkan nama lengkap, jurusan, tahun lulus (tanpa NIK/NISN/alamat/HP/gaji)
$evaluation = $isValidTokenFormat ? $db->selectOne(
    "SELECT d.*,
            a.nama_lengkap, a.jurusan, a.tahun_lulus,
            f.judul AS form_judul, f.tahun_ajaran, f.tahun_survei
     FROM tracer_study_dudi_evaluations d
     JOIN alumni a ON d.alumni_id = a.id
     JOIN tracer_study_forms f ON d.form_id = f.id
     WHERE d.token = ?",
    [$token]
) : null;

$errors = [];
$submittedSuccess = false;

$form = [
    'nama_perusahaan' => (string) ($evaluation['nama_perusahaan'] ?? ''),
    'nama_penilai' => (string) ($evaluation['nama_penilai'] ?? ''),
    'jabatan_penilai' => (string) ($evaluation['jabatan_penilai'] ?? ''),
    'email_penilai' => (string) ($evaluation['email_penilai'] ?? ''),
    'minat_rekrut_lagi' => (string) ($evaluation['minat_rekrut_lagi'] ?? 'ya'),
    'keunggulan_lulusan' => (string) ($evaluation['keunggulan_lulusan'] ?? ''),
    'saran_kurikulum_dudi' => (string) ($evaluation['saran_kurikulum_dudi'] ?? ''),
    'persetujuan_pdp' => '',
];
foreach (array_keys(TRACER_DUDI_DIMENSIONS) as $dimKey) {
    $form[$dimKey] = (string) ($evaluation[$dimKey] ?? '4');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $evaluation && ($evaluation['status'] ?? '') !== 'submitted') {
    csrfVerify();

    $form['nama_perusahaan'] = mb_substr(trim((string) ($_POST['nama_perusahaan'] ?? '')), 0, 200);
    $form['nama_penilai'] = mb_substr(trim((string) ($_POST['nama_penilai'] ?? '')), 0, 150);
    $form['jabatan_penilai'] = mb_substr(trim((string) ($_POST['jabatan_penilai'] ?? '')), 0, 120);
    $form['email_penilai'] = mb_substr(trim((string) ($_POST['email_penilai'] ?? '')), 0, 150);
    $form['minat_rekrut_lagi'] = trim((string) ($_POST['minat_rekrut_lagi'] ?? 'ya'));
    $form['keunggulan_lulusan'] = mb_substr(trim((string) ($_POST['keunggulan_lulusan'] ?? '')), 0, 1200);
    $form['saran_kurikulum_dudi'] = mb_substr(trim((string) ($_POST['saran_kurikulum_dudi'] ?? '')), 0, 1200);
    $form['persetujuan_pdp'] = isset($_POST['persetujuan_pdp']) ? '1' : '';

    if ($form['nama_perusahaan'] === '') {
        $errors['nama_perusahaan'] = 'Nama perusahaan / instansi wajib diisi.';
    }
    if ($form['nama_penilai'] === '') {
        $errors['nama_penilai'] = 'Nama penilai / atasan wajib diisi.';
    }
    if ($form['email_penilai'] !== '' && !filter_var($form['email_penilai'], FILTER_VALIDATE_EMAIL)) {
        $errors['email_penilai'] = 'Format email penilai tidak valid.';
    }
    if (!in_array($form['minat_rekrut_lagi'], ['ya', 'mungkin', 'tidak'], true)) {
        $errors['minat_rekrut_lagi'] = 'Pilih kesediaan merekrut kembali lulusan.';
    }

    $ratings = [];
    foreach (TRACER_DUDI_DIMENSIONS as $dimKey => $dimLabel) {
        $val = filter_var($_POST[$dimKey] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 5]]);
        $form[$dimKey] = (string) ($_POST[$dimKey] ?? '');
        if ($val === false) {
            $errors[$dimKey] = 'Berikan nilai 1–5 untuk aspek: ' . $dimLabel;
        } else {
            $ratings[$dimKey] = (int) $val;
        }
    }

    if ($form['persetujuan_pdp'] !== '1') {
        $errors['persetujuan_pdp'] = 'Setujui pernyataan persetujuan data sebelum mengirim penilaian.';
    }

    if (empty($errors)) {
        $avgScore = round(array_sum($ratings) / count($ratings), 2);
        $db->update(
            "UPDATE tracer_study_dudi_evaluations SET
                nama_perusahaan = ?,
                nama_penilai = ?,
                jabatan_penilai = ?,
                email_penilai = ?,
                etos_kerja = ?,
                kompetensi_teknis = ?,
                kerjasama_komunikasi = ?,
                adaptasi_teknologi = ?,
                kesesuaian_kualifikasi = ?,
                kepuasan_keseluruhan = ?,
                skor_rata = ?,
                keunggulan_lulusan = ?,
                saran_kurikulum_dudi = ?,
                minat_rekrut_lagi = ?,
                persetujuan_pdp = 1,
                status = 'submitted',
                submitted_at = NOW()
             WHERE id = ? AND status = 'pending'",
            [
                $form['nama_perusahaan'],
                $form['nama_penilai'],
                $form['jabatan_penilai'] ?: null,
                $form['email_penilai'] ?: null,
                $ratings['etos_kerja'],
                $ratings['kompetensi_teknis'],
                $ratings['kerjasama_komunikasi'],
                $ratings['adaptasi_teknologi'],
                $ratings['kesesuaian_kualifikasi'],
                $ratings['kepuasan_keseluruhan'],
                $avgScore,
                $form['keunggulan_lulusan'] ?: null,
                $form['saran_kurikulum_dudi'] ?: null,
                $form['minat_rekrut_lagi'],
                $evaluation['id'],
            ]
        );

        $evaluation = $db->selectOne(
            "SELECT d.*, a.nama_lengkap, a.jurusan, a.tahun_lulus, f.judul AS form_judul, f.tahun_ajaran
             FROM tracer_study_dudi_evaluations d
             JOIN alumni a ON d.alumni_id = a.id
             JOIN tracer_study_forms f ON d.form_id = f.id
             WHERE d.id = ?",
            [$evaluation['id']]
        );
        $submittedSuccess = true;
    }
}

$pageTitle = 'Evaluasi Kepuasan DUDI — Tracer Study';
?>
<?php require __DIR__ . '/../../templates/header.php'; ?>

<section class="py-10 px-4 sm:px-6 bg-slate-50 min-h-[75vh]">
    <div class="max-w-3xl mx-auto space-y-6">
        <?php if (!$evaluation): ?>
            <div class="bg-white rounded-3xl border border-slate-200 p-8 sm:p-10 text-center shadow-xs">
                <h1 class="text-xl font-extrabold text-slate-900">Tautan Evaluasi DUDI Tidak Ditemukan</h1>
                <p class="text-sm text-slate-500 mt-2">
                    Pastikan tautan yang Anda buka lengkap atau hubungi pihak BKK SMK Pasundan 2 Bandung jika memerlukan tautan baru.
                </p>
                <a href="<?= base_url('/') ?>" class="inline-flex items-center mt-6 px-5 py-2.5 rounded-xl bg-primary-600 text-white text-xs font-bold hover:bg-primary-700 transition">
                    Kembali ke Beranda Portal
                </a>
            </div>
        <?php elseif (($evaluation['status'] ?? '') === 'submitted'): ?>
            <div class="bg-white rounded-3xl border border-emerald-200 p-8 sm:p-10 text-center shadow-xs space-y-4">
                <div class="w-16 h-16 rounded-2xl bg-emerald-100 text-emerald-700 flex items-center justify-center mx-auto">
                    <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                </div>
                <h1 class="text-2xl font-extrabold text-slate-900">Terima Kasih Atas Penilaian Bapak/Ibu</h1>
                <p class="text-sm text-slate-600 max-w-xl mx-auto">
                    Evaluasi kepuasan dunia kerja untuk lulusan <strong><?= e((string) $evaluation['nama_lengkap']) ?></strong> telah tercatat oleh BKK SMK Pasundan 2 Bandung dengan rata-rata skor <strong><?= number_format((float) $evaluation['skor_rata'], 2, ',', '.') ?> / 5,00</strong>.
                </p>
                <p class="text-xs text-slate-400">Dikirim <?= !empty($evaluation['submitted_at']) ? e(format_datetime((string) $evaluation['submitted_at'])) : '' ?></p>
            </div>
        <?php else: ?>
            <!-- Header Survei DUDI -->
            <div class="rounded-3xl p-6 sm:p-8 text-white shadow-lg" style="background: linear-gradient(135deg, #174fd3 0%, #0f172a 100%);">
                <span class="inline-flex items-center px-3 py-1 rounded-full bg-white/15 text-xs font-semibold mb-3">
                    Kuesioner Kepuasan Pengguna Lulusan (DUDI) · <?= e((string) $evaluation['tahun_ajaran']) ?>
                </span>
                <h1 class="text-xl sm:text-2xl font-extrabold">Penilaian Kinerja Lulusan SMK Pasundan 2 Bandung</h1>
                <p class="text-xs sm:text-sm text-blue-100/90 mt-2 leading-relaxed">
                    Penilaian objektif dari dunia usaha dan dunia industri (DUDI) menjadi tolok ukur utama Rapor Pendidikan dan penyelarasan kurikulum SMK.
                </p>
            </div>

            <!-- Identitas Lulusan (Diminimalkan sesuai UU PDP) -->
            <div class="bg-white rounded-3xl border border-slate-200 p-5 sm:p-6 shadow-xs flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div>
                    <p class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Lulusan yang Dinilai</p>
                    <h2 class="text-lg font-extrabold text-slate-900 mt-0.5"><?= e((string) $evaluation['nama_lengkap']) ?></h2>
                    <p class="text-xs text-slate-500 mt-0.5"><?= e((string) $evaluation['jurusan']) ?> · Lulus Tahun <?= e((string) $evaluation['tahun_lulus']) ?></p>
                </div>
                <span class="px-3 py-1.5 rounded-xl bg-blue-50 text-primary-700 text-xs font-bold self-start">Privat &amp; Terlindungi UU PDP</span>
            </div>

            <?php if (!empty($errors)): ?>
                <div class="bg-rose-50 border border-rose-200 text-rose-800 rounded-2xl p-4 text-xs space-y-1">
                    <p class="font-bold">Mohon lengkapi bagian berikut:</p>
                    <ul class="list-disc pl-5">
                        <?php foreach ($errors as $err): ?>
                            <li><?= e($err) ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>

            <form method="POST" action="" class="space-y-6">
                <?= csrfField() ?>
                <input type="hidden" name="token" value="<?= e($token) ?>">

                <section class="bg-white rounded-3xl border border-slate-200 p-5 sm:p-7 shadow-xs space-y-4">
                    <h3 class="text-base font-extrabold text-slate-900">1. Identitas Penilai &amp; Perusahaan</h3>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label for="nama_perusahaan" class="block text-xs font-bold text-slate-700 mb-1">Nama Perusahaan / Instansi *</label>
                            <input id="nama_perusahaan" name="nama_perusahaan" type="text" required value="<?= e($form['nama_perusahaan']) ?>"
                                   class="w-full px-3.5 py-2.5 text-sm rounded-xl border border-slate-300">
                        </div>
                        <div>
                            <label for="nama_penilai" class="block text-xs font-bold text-slate-700 mb-1">Nama Penilai (Atasan / HRD) *</label>
                            <input id="nama_penilai" name="nama_penilai" type="text" required value="<?= e($form['nama_penilai']) ?>"
                                   placeholder="Contoh: Hendra Kusuma"
                                   class="w-full px-3.5 py-2.5 text-sm rounded-xl border border-slate-300">
                        </div>
                        <div>
                            <label for="jabatan_penilai" class="block text-xs font-bold text-slate-700 mb-1">Jabatan Penilai</label>
                            <input id="jabatan_penilai" name="jabatan_penilai" type="text" value="<?= e($form['jabatan_penilai']) ?>"
                                   placeholder="Supervisor / Kepala Bagian / HRD"
                                   class="w-full px-3.5 py-2.5 text-sm rounded-xl border border-slate-300">
                        </div>
                        <div>
                            <label for="email_penilai" class="block text-xs font-bold text-slate-700 mb-1">Email Resmi Penilai (Opsional)</label>
                            <input id="email_penilai" name="email_penilai" type="email" value="<?= e($form['email_penilai']) ?>"
                                   placeholder="hrd@perusahaan.co.id"
                                   class="w-full px-3.5 py-2.5 text-sm rounded-xl border border-slate-300">
                        </div>
                    </div>
                </section>

                <section class="bg-white rounded-3xl border border-slate-200 p-5 sm:p-7 shadow-xs space-y-4">
                    <div>
                        <h3 class="text-base font-extrabold text-slate-900">2. Penilaian Kinerja &amp; Kepuasan (Skala 1–5)</h3>
                        <p class="text-xs text-slate-500 mt-0.5">1 = Sangat Kurang, 2 = Kurang, 3 = Cukup, 4 = Baik, 5 = Sangat Baik.</p>
                    </div>
                    <div class="space-y-3">
                        <?php foreach (TRACER_DUDI_DIMENSIONS as $dimKey => $dimLabel): ?>
                            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 p-3.5 rounded-2xl bg-slate-50 border border-slate-200/80">
                                <span class="text-xs sm:text-sm font-semibold text-slate-800"><?= e($dimLabel) ?></span>
                                <div class="flex items-center gap-1.5 flex-shrink-0">
                                    <?php for ($s = 1; $s <= 5; $s++): ?>
                                        <label class="cursor-pointer">
                                            <input type="radio" name="<?= e($dimKey) ?>" value="<?= $s ?>" <?= (int) $form[$dimKey] === $s ? 'checked' : '' ?> required class="sr-only peer">
                                            <span class="w-9 h-8 rounded-lg border border-slate-300 bg-white text-xs font-bold text-slate-600 flex items-center justify-center peer-checked:bg-primary-600 peer-checked:text-white peer-checked:border-primary-600 transition"><?= $s ?></span>
                                        </label>
                                    <?php endfor; ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </section>

                <section class="bg-white rounded-3xl border border-slate-200 p-5 sm:p-7 shadow-xs space-y-4">
                    <h3 class="text-base font-extrabold text-slate-900">3. Masukan Industri untuk Sekolah</h3>
                    <div>
                        <span class="block text-xs font-bold text-slate-700 mb-2">Apakah perusahaan bersedia merekrut kembali lulusan SMK Pasundan 2 Bandung? *</span>
                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-2.5">
                            <?php foreach (['ya' => 'Ya, Bersedia', 'mungkin' => 'Mungkin / Sesuai Kebutuhan', 'tidak' => 'Belum Saat Ini'] as $val => $lbl): ?>
                                <label class="flex items-center gap-2 p-3 rounded-xl border border-slate-200 text-xs font-bold text-slate-800 cursor-pointer">
                                    <input type="radio" name="minat_rekrut_lagi" value="<?= e($val) ?>" <?= $form['minat_rekrut_lagi'] === $val ? 'checked' : '' ?> required>
                                    <span><?= e($lbl) ?></span>
                                </label>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    <div>
                        <label for="keunggulan_lulusan" class="block text-xs font-bold text-slate-700 mb-1">Keunggulan Lulusan yang Paling Terlihat</label>
                        <textarea id="keunggulan_lulusan" name="keunggulan_lulusan" rows="2" placeholder="Contoh: Cepat beradaptasi dengan SOP bengkel dan disiplin..."
                                  class="w-full px-3.5 py-2.5 text-sm rounded-xl border border-slate-300"><?= e($form['keunggulan_lulusan']) ?></textarea>
                    </div>
                    <div>
                        <label for="saran_kurikulum_dudi" class="block text-xs font-bold text-slate-700 mb-1">Saran Kompetensi / Kurikulum yang Perlu Ditingkatkan</label>
                        <textarea id="saran_kurikulum_dudi" name="saran_kurikulum_dudi" rows="2" placeholder="Contoh: Penguatan K3 industri, troubleshooting perangkat terbaru..."
                                  class="w-full px-3.5 py-2.5 text-sm rounded-xl border border-slate-300"><?= e($form['saran_kurikulum_dudi']) ?></textarea>
                    </div>

                    <div class="p-4 rounded-2xl bg-slate-50 border border-slate-200">
                        <label class="flex items-start gap-3 cursor-pointer">
                            <input type="checkbox" name="persetujuan_pdp" value="1" <?= $form['persetujuan_pdp'] === '1' ? 'checked' : '' ?> required class="mt-1 rounded text-primary-600">
                            <span class="text-xs text-slate-600 leading-relaxed">
                                <strong class="text-slate-900">Pernyataan Persetujuan Data (UU PDP No. 27 Tahun 2022):</strong>
                                Penilaian ini digunakan secara internal oleh SMK Pasundan 2 Bandung untuk evaluasi mutu pendidikan vokasi dan peningkatan kualitas lulusan.
                            </span>
                        </label>
                    </div>

                    <button type="submit" class="w-full py-3.5 rounded-xl bg-primary-600 hover:bg-primary-700 text-white text-sm font-bold shadow-md shadow-primary-600/20 transition">
                        Kirim Penilaian DUDI
                    </button>
                </section>
            </form>
        <?php endif; ?>
    </div>
</section>

<?php require __DIR__ . '/../../templates/footer.php'; ?>
