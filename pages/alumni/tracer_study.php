<?php
/**
 * =====================================================
 * ALUMNI - TRACER STUDY V2 (KEMENDIKDASMEN STANDAR VOKASI)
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

// Ambil periode aktif terbaru (fallback jika ada query form_id yang masih aktif)
$requestedFormId = filter_var($_GET['form_id'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$activeForm = $requestedFormId
    ? $db->selectOne("SELECT * FROM tracer_study_forms WHERE id = ? AND status = 'active'", [$requestedFormId])
    : null;
if (!$activeForm) {
    $activeForm = $db->selectOne("SELECT * FROM tracer_study_forms WHERE status = 'active' ORDER BY tahun_survei DESC, id DESC LIMIT 1");
}

$existingResponse = $activeForm ? $db->selectOne(
    'SELECT * FROM tracer_study_responses WHERE form_id = ? AND alumni_id = ?',
    [$activeForm['id'], $alumni['id']]
) : null;

$normExisting = $existingResponse
    ? tracerNormalizeResponse(array_merge($alumni, $existingResponse), (float) ($activeForm['ump_acuan'] ?? TRACER_DEFAULT_UMP))
    : null;
$savedAnswers = $normExisting['answers'] ?? [];

$existingDudi = $existingResponse
    ? $db->selectOne('SELECT token, status FROM tracer_study_dudi_evaluations WHERE response_id = ?', [$existingResponse['id']])
    : null;

$defaultGradDate = '';
if (!empty($savedAnswers['tanggal_lulus'])) {
    $defaultGradDate = (string) $savedAnswers['tanggal_lulus'];
} elseif (!empty($alumni['tahun_lulus']) && preg_match('/^\d{4}$/', (string) $alumni['tahun_lulus'])) {
    $defaultGradDate = $alumni['tahun_lulus'] . '-05-15';
}

$initKombinasi = $normExisting['kombinasi'] ?? ((string) ($alumni['status_utama'] ?? 'bekerja'));
if (!isset(TRACER_ACTIVITY_COMBINATIONS[$initKombinasi])) {
    $initKombinasi = 'bekerja';
}
$initIsStudying = in_array($initKombinasi, ['kuliah', 'bekerja_kuliah', 'wirausaha_kuliah'], true);
$initWorkMode = match ($initKombinasi) {
    'bekerja', 'bekerja_kuliah' => 'bekerja',
    'wirausaha', 'wirausaha_kuliah' => 'wirausaha',
    'mencari_kerja' => 'mencari_kerja',
    default => 'lainnya',
};

$errors = [];
$form = [
    'is_studying' => $initIsStudying ? '1' : '0',
    'work_mode' => $initWorkMode,
    'tanggal_lulus' => $defaultGradDate,
    'nama_perusahaan' => (string) ($savedAnswers['nama_perusahaan'] ?? ($alumni['nama_perusahaan'] ?? '')),
    'jenis_instansi' => (string) ($savedAnswers['jenis_instansi'] ?? ''),
    'jabatan' => (string) ($savedAnswers['jabatan'] ?? ($alumni['posisi'] ?? '')),
    'bidang_usaha' => (string) ($savedAnswers['bidang_usaha'] ?? ($alumni['bidang_usaha'] ?? '')),
    'lokasi_kerja' => (string) ($savedAnswers['lokasi_kerja'] ?? ($alumni['alamat_perusahaan'] ?? '')),
    'tanggal_mulai_kerja' => (string) ($savedAnswers['tanggal_mulai_kerja'] ?? ''),
    'sumber_info_kerja' => (string) ($savedAnswers['sumber_info_kerja'] ?? ''),
    'pendapatan_bulanan' => (string) ($savedAnswers['pendapatan_bulanan'] ?? ''),
    'gaji_range' => (string) ($savedAnswers['gaji_range'] ?? ($alumni['gaji_range'] ?? '')),
    'kesesuaian_jurusan' => (string) ($normExisting['alignment_key'] ?: ($savedAnswers['kesesuaian_jurusan'] ?? '')),
    'dudi_nama_penilai' => (string) ($savedAnswers['dudi_nama_penilai'] ?? ''),
    'dudi_jabatan_penilai' => (string) ($savedAnswers['dudi_jabatan_penilai'] ?? ''),
    'dudi_email_penilai' => (string) ($savedAnswers['dudi_email_penilai'] ?? ''),
    'nama_usaha' => (string) ($savedAnswers['nama_usaha'] ?? ($alumni['nama_usaha'] ?? '')),
    'skala_usaha' => (string) ($savedAnswers['skala_usaha'] ?? ''),
    'bidang_usaha_wirausaha' => (string) ($savedAnswers['bidang_usaha_wirausaha'] ?? ($savedAnswers['bidang_usaha'] ?? '')),
    'lokasi_usaha' => (string) ($savedAnswers['lokasi_usaha'] ?? ''),
    'tanggal_mulai_usaha' => (string) ($savedAnswers['tanggal_mulai_usaha'] ?? ''),
    'jumlah_karyawan' => (string) ($savedAnswers['jumlah_karyawan'] ?? ''),
    'keuntungan_bulanan' => (string) ($savedAnswers['keuntungan_bulanan'] ?? ''),
    'omset' => (string) ($savedAnswers['omset'] ?? ''),
    'nama_pt' => (string) ($savedAnswers['nama_pt'] ?? ($alumni['nama_pt'] ?? '')),
    'jenjang_studi' => (string) ($savedAnswers['jenjang_studi'] ?? ($alumni['jenjang'] ?? '')),
    'prodi' => (string) ($savedAnswers['prodi'] ?? ($alumni['jurusan_pt'] ?? '')),
    'jalur_biaya' => (string) ($savedAnswers['jalur_biaya'] ?? ''),
    'tanggal_mulai_kuliah' => (string) ($savedAnswers['tanggal_mulai_kuliah'] ?? ''),
    'aktif_melamar' => (string) ($savedAnswers['aktif_melamar'] ?? 'ya'),
    'jumlah_lamaran' => (string) ($savedAnswers['jumlah_lamaran'] ?? ''),
    'kendala_kerja' => is_array($savedAnswers['kendala_kerja'] ?? null) ? $savedAnswers['kendala_kerja'] : [],
    'rencana_kegiatan' => (string) ($savedAnswers['rencana_kegiatan'] ?? ''),
    'waktu_tunggu' => (string) ($savedAnswers['waktu_tunggu'] ?? ''),
    'pkl_durasi' => (string) ($savedAnswers['pkl_durasi'] ?? ''),
    'pkl_kesesuaian' => (string) ($savedAnswers['pkl_kesesuaian'] ?? '4'),
    'sertifikasi_status' => (string) ($savedAnswers['sertifikasi_status'] ?? ''),
    'sertifikasi_nama' => (string) ($savedAnswers['sertifikasi_nama'] ?? ''),
    'relevansi_kompetensi' => (string) ($savedAnswers['relevansi_kompetensi'] ?? '4'),
    'kompetensi_teknis' => (string) ($savedAnswers['kompetensi_teknis'] ?? '4'),
    'kompetensi_komunikasi' => (string) ($savedAnswers['kompetensi_komunikasi'] ?? '4'),
    'kompetensi_digital' => (string) ($savedAnswers['kompetensi_digital'] ?? '4'),
    'kompetensi_sikap' => (string) ($savedAnswers['kompetensi_sikap'] ?? '4'),
    'saran_kurikulum' => (string) ($savedAnswers['saran_kurikulum'] ?? ''),
    'testimoni' => (string) ($savedAnswers['testimoni'] ?? ''),
    'persetujuan_pdp' => !empty($savedAnswers['persetujuan_pdp']) ? '1' : '',
];

$cleanMoney = static function (string $val): ?int {
    $digits = preg_replace('/[^\d]/', '', $val);
    if ($digits === '' || $digits === null) {
        return null;
    }
    $num = (int) $digits;
    return $num > 0 ? $num : null;
};

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $activeForm) {
    csrfVerify();

    $form['is_studying'] = ($_POST['is_studying'] ?? '0') === '1' ? '1' : '0';
    $form['work_mode'] = trim((string) ($_POST['work_mode'] ?? 'lainnya'));
    if (!in_array($form['work_mode'], ['bekerja', 'wirausaha', 'mencari_kerja', 'lainnya'], true)) {
        $form['work_mode'] = 'lainnya';
    }

    $combo = tracerComputeCombination($form['is_studying'] === '1', $form['work_mode']);
    $kombinasi = $combo['kombinasi'];
    $primaryStatus = $combo['status_utama'];

    $isWorking = in_array($kombinasi, ['bekerja', 'bekerja_kuliah'], true);
    $isStudying = in_array($kombinasi, ['kuliah', 'bekerja_kuliah', 'wirausaha_kuliah'], true);
    $isEntrepreneur = in_array($kombinasi, ['wirausaha', 'wirausaha_kuliah'], true);
    $isSeekingOrOther = in_array($kombinasi, ['mencari_kerja', 'lainnya'], true);

    foreach (array_keys($form) as $k) {
        if ($k === 'is_studying' || $k === 'work_mode') continue;
        if ($k === 'kendala_kerja') {
            $rawKendala = is_array($_POST['kendala_kerja'] ?? null) ? $_POST['kendala_kerja'] : [];
            $form['kendala_kerja'] = array_values(array_filter(
                array_map('strval', $rawKendala),
                static fn(string $item): bool => isset(TRACER_SEEK_CONSTRAINTS[$item])
            ));
            continue;
        }
        if ($k === 'persetujuan_pdp') {
            $form[$k] = isset($_POST['persetujuan_pdp']) ? '1' : '';
            continue;
        }
        $form[$k] = mb_substr(trim((string) ($_POST[$k] ?? '')), 0, 1500);
    }

    $isValidDate = static function (string $d): bool {
        if ($d === '') return false;
        $dt = DateTimeImmutable::createFromFormat('Y-m-d', $d);
        return $dt && $dt->format('Y-m-d') === $d;
    };

    if (!$isValidDate($form['tanggal_lulus'])) {
        $errors['tanggal_lulus'] = 'Tanggal kelulusan wajib diisi dengan format yang valid.';
    }

    $pendapatanNum = null;
    if ($isWorking) {
        if ($form['nama_perusahaan'] === '') {
            $errors['nama_perusahaan'] = 'Nama perusahaan / tempat bekerja wajib diisi.';
        }
        if ($form['jabatan'] === '') {
            $errors['jabatan'] = 'Jabatan / posisi pekerjaan wajib diisi.';
        }
        if (!$isValidDate($form['tanggal_mulai_kerja'])) {
            $errors['tanggal_mulai_kerja'] = 'Tanggal mulai bekerja wajib diisi untuk menghitung masa tunggu.';
        }
        $pendapatanNum = $cleanMoney($form['pendapatan_bulanan']);
        if ($pendapatanNum === null) {
            $errors['pendapatan_bulanan'] = 'Masukkan perkiraan pendapatan bulanan dalam rupiah.';
        }
        if ($form['dudi_email_penilai'] !== '' && !filter_var($form['dudi_email_penilai'], FILTER_VALIDATE_EMAIL)) {
            $errors['dudi_email_penilai'] = 'Format email atasan/HRD tidak valid.';
        }
    }

    $keuntunganNum = null;
    if ($isEntrepreneur) {
        if ($form['nama_usaha'] === '') {
            $errors['nama_usaha'] = 'Nama usaha / merek bisnis wajib diisi.';
        }
        if (!$isValidDate($form['tanggal_mulai_usaha'])) {
            $errors['tanggal_mulai_usaha'] = 'Tanggal mulai usaha wajib diisi.';
        }
        $keuntunganNum = $cleanMoney($form['keuntungan_bulanan']);
        if ($keuntunganNum === null) {
            $errors['keuntungan_bulanan'] = 'Masukkan perkiraan keuntungan bersih bulanan dalam rupiah.';
        }
    }

    if ($isStudying) {
        if ($form['nama_pt'] === '') {
            $errors['nama_pt'] = 'Nama perguruan tinggi wajib diisi.';
        }
        if ($form['prodi'] === '') {
            $errors['prodi'] = 'Program studi / jurusan kuliah wajib diisi.';
        }
    }

    if (($isWorking || $isEntrepreneur || $isStudying) && !isset(TRACER_ALIGNMENT_OPTIONS[$form['kesesuaian_jurusan']])) {
        $errors['kesesuaian_jurusan'] = 'Pilih tingkat kesesuaian bidang kerja/usaha/studi dengan jurusan SMK.';
    }

    if (!isset(TRACER_CERTIFICATION_OPTIONS[$form['sertifikasi_status']])) {
        $errors['sertifikasi_status'] = 'Pilih status kepemilikan sertifikat kompetensi.';
    }

    if ($form['persetujuan_pdp'] !== '1') {
        $errors['persetujuan_pdp'] = 'Anda harus menyetujui pernyataan perlindungan data pribadi (UU PDP) sebelum mengirim.';
    }

    if (empty($errors)) {
        $umpVal = (float) ($activeForm['ump_acuan'] ?? TRACER_DEFAULT_UMP);
        $deriveRange = static function (?int $amount): string {
            if ($amount === null) return '';
            if ($amount < 2500000) return '< Rp 2.500.000';
            if ($amount < 4000000) return 'Rp 2.500.000 - Rp 4.000.000';
            if ($amount < 6000000) return 'Rp 4.000.000 - Rp 6.000.000';
            return '> Rp 6.000.000';
        };

        $gajiRangeStr = $isWorking ? ($form['gaji_range'] !== '' ? $form['gaji_range'] : $deriveRange($pendapatanNum)) : $form['gaji_range'];
        $omsetStr = $isEntrepreneur ? ($form['omset'] !== '' ? $form['omset'] : $deriveRange($keuntunganNum)) : $form['omset'];

        $startDateForWait = $isWorking ? $form['tanggal_mulai_kerja'] : ($isEntrepreneur ? $form['tanggal_mulai_usaha'] : null);
        $waitCalc = tracerComputeWaitMonths($form['tanggal_lulus'], $startDateForWait, null);
        $waitLabelCat = $waitCalc['months'] === null ? $form['waktu_tunggu'] : match (true) {
            $waitCalc['months'] <= 0.1 => 'Langsung bekerja sebelum lulus',
            $waitCalc['months'] < 1.0 => '< 1 bulan',
            $waitCalc['months'] <= 3.0 => '1 - 3 bulan',
            $waitCalc['months'] <= 6.0 => '3 - 6 bulan',
            default => '> 6 bulan',
        };

        $clampRating = static fn(string $v): int => max(1, min(5, (int) ($v !== '' ? $v : 4)));

        $responseData = [
            'schema_version' => TRACER_SCHEMA_VERSION,
            'tahun_survei' => (int) ($activeForm['tahun_survei'] ?? date('Y')),
            'aktivitas_kombinasi' => $kombinasi,
            'sedang_studi' => $isStudying,
            'mode_kerja' => $form['work_mode'],
            'status_utama' => $primaryStatus,
            'tanggal_lulus' => $form['tanggal_lulus'],

            // Pekerjaan
            'nama_perusahaan' => $isWorking ? $form['nama_perusahaan'] : null,
            'jenis_instansi' => $isWorking ? ($form['jenis_instansi'] ?: null) : null,
            'jabatan' => $isWorking ? $form['jabatan'] : null,
            'bidang_usaha' => $isWorking ? ($form['bidang_usaha'] ?: null) : ($isEntrepreneur ? ($form['bidang_usaha_wirausaha'] ?: null) : null),
            'lokasi_kerja' => $isWorking ? ($form['lokasi_kerja'] ?: null) : null,
            'tanggal_mulai_kerja' => $isWorking ? $form['tanggal_mulai_kerja'] : null,
            'sumber_info_kerja' => $isWorking ? ($form['sumber_info_kerja'] ?: null) : null,
            'pendapatan_bulanan' => $isWorking ? $pendapatanNum : null,
            'gaji_range' => $isWorking ? ($gajiRangeStr ?: null) : null,

            // DUDI evaluator contact (dipakai membuat tautan token terpisah)
            'dudi_nama_penilai' => $isWorking ? ($form['dudi_nama_penilai'] ?: null) : null,
            'dudi_jabatan_penilai' => $isWorking ? ($form['dudi_jabatan_penilai'] ?: null) : null,
            'dudi_email_penilai' => $isWorking ? ($form['dudi_email_penilai'] ?: null) : null,

            // Wirausaha
            'nama_usaha' => $isEntrepreneur ? $form['nama_usaha'] : null,
            'skala_usaha' => $isEntrepreneur ? ($form['skala_usaha'] ?: null) : null,
            'bidang_usaha_wirausaha' => $isEntrepreneur ? ($form['bidang_usaha_wirausaha'] ?: null) : null,
            'lokasi_usaha' => $isEntrepreneur ? ($form['lokasi_usaha'] ?: null) : null,
            'tanggal_mulai_usaha' => $isEntrepreneur ? $form['tanggal_mulai_usaha'] : null,
            'jumlah_karyawan' => $isEntrepreneur && $form['jumlah_karyawan'] !== '' ? max(0, (int) $form['jumlah_karyawan']) : null,
            'keuntungan_bulanan' => $isEntrepreneur ? $keuntunganNum : null,
            'omset' => $isEntrepreneur ? ($omsetStr ?: null) : null,

            // Pendidikan lanjut
            'nama_pt' => $isStudying ? $form['nama_pt'] : null,
            'jenjang_studi' => $isStudying ? ($form['jenjang_studi'] ?: null) : null,
            'prodi' => $isStudying ? $form['prodi'] : null,
            'jalur_biaya' => $isStudying ? ($form['jalur_biaya'] ?: null) : null,
            'tanggal_mulai_kuliah' => $isStudying ? ($form['tanggal_mulai_kuliah'] ?: null) : null,

            // Pencarian kerja / lainnya
            'aktif_melamar' => $isSeekingOrOther ? $form['aktif_melamar'] : null,
            'jumlah_lamaran' => $isSeekingOrOther && $form['jumlah_lamaran'] !== '' ? max(0, (int) $form['jumlah_lamaran']) : null,
            'kendala_kerja' => $isSeekingOrOther ? $form['kendala_kerja'] : [],
            'rencana_kegiatan' => $isSeekingOrOther ? ($form['rencana_kegiatan'] ?: null) : null,

            // Masa tunggu, keselarasan, sertifikasi, PKL & kompetensi
            'waktu_tunggu' => $waitLabelCat ?: null,
            'kesesuaian_jurusan' => ($isWorking || $isEntrepreneur || $isStudying) ? $form['kesesuaian_jurusan'] : null,
            'pkl_durasi' => $form['pkl_durasi'] ?: null,
            'pkl_kesesuaian' => $clampRating($form['pkl_kesesuaian']),
            'sertifikasi_status' => $form['sertifikasi_status'],
            'sertifikasi_nama' => $form['sertifikasi_nama'] ?: null,
            'relevansi_kompetensi' => $clampRating($form['relevansi_kompetensi']),
            'kompetensi_teknis' => $clampRating($form['kompetensi_teknis']),
            'kompetensi_komunikasi' => $clampRating($form['kompetensi_komunikasi']),
            'kompetensi_digital' => $clampRating($form['kompetensi_digital']),
            'kompetensi_sikap' => $clampRating($form['kompetensi_sikap']),

            // Saran & testimoni
            'saran_kurikulum' => $form['saran_kurikulum'] ?: null,
            'testimoni' => $form['testimoni'] ?: null,
            'persetujuan_pdp' => true,
            'persetujuan_pdp_at' => date('c'),
        ];

        $jsonPayload = json_encode($responseData, JSON_UNESCAPED_UNICODE);

        $db->beginTransaction();
        try {
            if ($existingResponse) {
                $db->update(
                    'UPDATE tracer_study_responses SET schema_version = ?, response_data = ?, updated_at = NOW() WHERE id = ?',
                    [TRACER_SCHEMA_VERSION, $jsonPayload, $existingResponse['id']]
                );
                $responseId = (int) $existingResponse['id'];
            } else {
                $responseId = $db->insert(
                    'INSERT INTO tracer_study_responses (form_id, alumni_id, schema_version, response_data, submitted_at, updated_at)
                     VALUES (?, ?, ?, ?, NOW(), NOW())',
                    [$activeForm['id'], $alumni['id'], TRACER_SCHEMA_VERSION, $jsonPayload]
                );
            }

            // Sinkronisasi ringkas ke tabel alumni (memastikan ENUM status_utama & kolom skema kompatibel)
            $db->update(
                'UPDATE alumni SET
                    status_utama = ?,
                    nama_perusahaan = ?,
                    posisi = ?,
                    alamat_perusahaan = ?,
                    gaji_range = ?,
                    nama_pt = ?,
                    jurusan_pt = ?,
                    jenjang = ?,
                    nama_usaha = ?,
                    bidang_usaha = ?,
                    omset = ?,
                    relevansi_kompetensi = ?,
                    testimoni = ?,
                    updated_at = NOW()
                 WHERE id = ?',
                [
                    $primaryStatus,
                    $responseData['nama_perusahaan'],
                    $responseData['jabatan'],
                    $responseData['lokasi_kerja'],
                    $responseData['gaji_range'],
                    $responseData['nama_pt'],
                    $responseData['prodi'],
                    $responseData['jenjang_studi'],
                    $responseData['nama_usaha'],
                    $responseData['bidang_usaha'],
                    $responseData['omset'],
                    $responseData['relevansi_kompetensi'],
                    $responseData['testimoni'],
                    $alumni['id'],
                ]
            );

            if ($isWorking) {
                tracerEnsureDudiInvite(
                    $db,
                    $responseId,
                    (int) $activeForm['id'],
                    (int) $alumni['id'],
                    $form['nama_perusahaan'],
                    $form['dudi_nama_penilai'],
                    $form['dudi_jabatan_penilai'],
                    $form['dudi_email_penilai']
                );
            }

            $db->commit();
        } catch (Throwable $e) {
            $db->rollback();
            throw $e;
        }

        logActivity($userId, 'submit_tracer_v2', "Periode ID: {$activeForm['id']}, Kombinasi: {$kombinasi}");
        setFlash('success', $existingResponse
            ? 'Jawaban Tracer Study Anda berhasil diperbarui.'
            : 'Terima kasih! Jawaban Tracer Study berhasil disimpan.'
        );
        redirect('/alumni/tracer-study/hasil?form_id=' . (int) $activeForm['id']);
    }
}

$pageTitle = 'Tracer Study Alumni';
$pageSubtitle = 'Kuesioner Penelusuran Lulusan Vokasi SMK Pasundan 2 Bandung';
?>
<?php require __DIR__ . '/../../templates/header.php'; ?>
<?php require __DIR__ . '/../../templates/sidebar.php'; ?>

<?php if (!$activeForm): ?>
    <div class="max-w-3xl mx-auto">
        <div class="bg-white rounded-3xl border border-slate-200 p-8 sm:p-10 text-center shadow-xs">
            <div class="w-16 h-16 rounded-2xl bg-slate-100 text-slate-400 flex items-center justify-center mx-auto mb-4">
                <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            </div>
            <h2 class="text-xl font-extrabold text-slate-900">Periode Tracer Study Belum Dibuka</h2>
            <p class="text-sm text-slate-500 mt-2 max-w-md mx-auto">
                Saat ini belum ada periode survei Tracer Study yang aktif. Silakan cek kembali berkala atau lihat riwayat pengisian Anda sebelumnya.
            </p>
            <div class="mt-6 flex flex-wrap justify-center gap-3">
                <a href="<?= base_url('/alumni/tracer-study/hasil') ?>" class="px-5 py-2.5 bg-primary-600 text-white text-xs font-bold rounded-xl hover:bg-primary-700 transition">Lihat Riwayat Respons</a>
                <a href="<?= base_url('/alumni/dashboard') ?>" class="px-5 py-2.5 bg-slate-100 text-slate-700 text-xs font-bold rounded-xl hover:bg-slate-200 transition">Kembali ke Dashboard</a>
            </div>
        </div>
    </div>
<?php else: ?>
    <?php
    $umpDisplay = format_rupiah((float) ($activeForm['ump_acuan'] ?? TRACER_DEFAULT_UMP));
    $targetInfo = !empty($activeForm['target_tahun_lulus'])
        ? 'Target Angkatan: ' . e((string) $activeForm['target_tahun_lulus'])
        : 'Seluruh Angkatan Lulusan';
    ?>
    <div class="max-w-4xl mx-auto space-y-6"
         x-data="{
             isStudying: <?= $form['is_studying'] === '1' ? 'true' : 'false' ?>,
             workMode: '<?= e($form['work_mode']) ?>',
             get isWorking() { return this.workMode === 'bekerja'; },
             get isEntrepreneur() { return this.workMode === 'wirausaha'; },
             get isSeekingOrOther() { return !this.isStudying && (this.workMode === 'mencari_kerja' || this.workMode === 'lainnya'); },
             get hasAlignment() { return this.isStudying || this.isWorking || this.isEntrepreneur; }
         }">

        <!-- Header & Period Info -->
        <div class="rounded-3xl p-6 sm:p-8 text-white shadow-lg" style="background: linear-gradient(135deg, #174fd3 0%, #0f172a 100%);">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                <div>
                    <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-white/15 text-xs font-semibold mb-3">
                        <span>Periode <?= e((string) $activeForm['tahun_ajaran']) ?></span>
                        <span>•</span>
                        <span>Survei <?= (int) ($activeForm['tahun_survei'] ?? date('Y')) ?></span>
                    </div>
                    <h2 class="text-xl sm:text-2xl font-extrabold"><?= e((string) $activeForm['judul']) ?></h2>
                    <p class="text-sm sm:text-base text-blue-100/95 mt-2 leading-relaxed">
                        Instrumen Tracer Study Vokasi mengacu pada standar Kemendikdasmen, Perpres No. 68/2022, Perdirjen Vokasi No. 24/2023, dan Rapor Pendidikan SMK.
                    </p>
                </div>
                <div class="flex flex-col items-start sm:items-end gap-2 flex-shrink-0">
                    <span class="px-3.5 py-1.5 rounded-xl bg-white/10 text-sm font-semibold border border-white/15"><?= $targetInfo ?></span>
                    <?php if ($existingResponse): ?>
                        <a href="<?= base_url('/alumni/tracer-study/hasil?form_id=' . (int) $activeForm['id']) ?>" class="text-sm font-bold text-emerald-300 hover:underline">
                            Lihat Ringkasan Jawaban Saya &rarr;
                        </a>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <?php if (!empty($errors)): ?>
            <div class="bg-rose-50 border border-rose-200 text-rose-800 rounded-2xl p-4 text-sm">
                <p class="font-bold mb-1">Periksa kembali isian berikut:</p>
                <ul class="list-disc pl-5 space-y-1 text-sm">
                    <?php foreach ($errors as $err): ?>
                        <li><?= e($err) ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <form method="POST" action="" class="space-y-6" novalidate>
            <?= csrfField() ?>

            <!-- Identitas Singkat Terverifikasi -->
            <section class="bg-white rounded-3xl border border-slate-200/90 p-5 sm:p-6 shadow-xs">
                <div class="flex flex-wrap items-center justify-between gap-4">
                    <div>
                        <p class="text-xs font-bold uppercase tracking-wider text-slate-400">Identitas Responden</p>
                        <h3 class="text-lg font-extrabold text-slate-900 mt-0.5"><?= e((string) $alumni['nama_lengkap']) ?></h3>
                        <p class="text-sm text-slate-600 mt-0.5">
                            <?= e((string) ($alumni['jurusan'] ?: '-')) ?> · Angkatan Lulus <?= e((string) ($alumni['tahun_lulus'] ?: '-')) ?>
                            <?= !empty($alumni['nisn']) ? ' · NISN ' . e((string) $alumni['nisn']) : '' ?>
                        </p>
                    </div>
                    <div class="w-full sm:w-64">
                        <label for="tanggal_lulus" class="block text-sm font-bold text-slate-700 mb-1.5">Tanggal Lulus (Ijazah / SKL) *</label>
                        <input id="tanggal_lulus" name="tanggal_lulus" type="date" value="<?= e($form['tanggal_lulus']) ?>" required
                               class="w-full px-4 py-2.5 text-sm sm:text-base rounded-xl border border-slate-300 focus:ring-2 focus:ring-primary-500 focus:border-primary-500">
                    </div>
                </div>
            </section>

            <!-- BLOK 1: AKTIVITAS KOMBINASI ALUMNI -->
            <section class="bg-white rounded-3xl border border-slate-200/90 p-5 sm:p-7 shadow-xs space-y-5">
                <div class="flex items-start gap-3.5">
                    <span class="w-9 h-9 rounded-xl bg-primary-600 text-white text-base font-extrabold flex items-center justify-center flex-shrink-0">1</span>
                    <div>
                        <h3 class="text-lg sm:text-xl font-extrabold text-slate-900">Aktivitas Utama &amp; Kombinasi Setelah Lulus</h3>
                        <p class="text-sm text-slate-600 mt-0.5">Anda dapat mengombinasikan status pendidikan lanjut (kuliah) dengan bekerja atau berwirausaha.</p>
                    </div>
                </div>

                <!-- Sub-tanya A: Apakah sedang melanjutkan pendidikan? -->
                <div class="p-4 sm:p-5 rounded-2xl bg-slate-50 border border-slate-200/80 space-y-3">
                    <label class="block text-sm sm:text-base font-bold text-slate-800">Apakah Anda saat ini sedang melanjutkan pendidikan tinggi (kuliah / akademi / vokasi lanjutan)?</label>
                    <input type="hidden" name="is_studying" :value="isStudying ? '1' : '0'">
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <button type="button" @click="isStudying = true"
                                :class="isStudying ? 'border-primary-600 bg-primary-50 text-primary-900 ring-2 ring-primary-200' : 'border-slate-200 bg-white text-slate-700 hover:border-slate-300'"
                                class="text-left p-4 rounded-xl border transition">
                            <span class="block text-base font-bold">Ya, sedang kuliah</span>
                            <span class="block text-sm text-slate-600 mt-1">D1–D4, S1, atau program pendidikan lanjut lainnya</span>
                        </button>
                        <button type="button" @click="isStudying = false"
                                :class="!isStudying ? 'border-primary-600 bg-primary-50 text-primary-900 ring-2 ring-primary-200' : 'border-slate-200 bg-white text-slate-700 hover:border-slate-300'"
                                class="text-left p-4 rounded-xl border transition">
                            <span class="block text-base font-bold">Tidak kuliah saat ini</span>
                            <span class="block text-sm text-slate-600 mt-1">Fokus bekerja, berwirausaha, atau mencari peluang</span>
                        </button>
                    </div>
                </div>

                <!-- Sub-tanya B: Aktivitas Ekonomi / Pekerjaan -->
                <div class="space-y-3">
                    <label class="block text-sm sm:text-base font-bold text-slate-800">Aktivitas pekerjaan atau kegiatan ekonomi saat ini *</label>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <label class="cursor-pointer p-4 rounded-2xl border transition flex items-start gap-3"
                               :class="workMode === 'bekerja' ? 'border-primary-600 bg-primary-50/70 ring-2 ring-primary-200' : 'border-slate-200 hover:border-slate-300'">
                            <input type="radio" name="work_mode" value="bekerja" x-model="workMode" class="mt-1.5 text-primary-600">
                            <span>
                                <span class="block text-base font-bold text-slate-900">Bekerja / Karyawan</span>
                                <span class="block text-sm text-slate-600 mt-0.5">Bekerja penuh waktu, paruh waktu, kontrak, atau magang berpenghasilan</span>
                            </span>
                        </label>
                        <label class="cursor-pointer p-4 rounded-2xl border transition flex items-start gap-3"
                               :class="workMode === 'wirausaha' ? 'border-primary-600 bg-primary-50/70 ring-2 ring-primary-200' : 'border-slate-200 hover:border-slate-300'">
                            <input type="radio" name="work_mode" value="wirausaha" x-model="workMode" class="mt-1.5 text-primary-600">
                            <span>
                                <span class="block text-base font-bold text-slate-900">Berwirausaha / Usaha Mandiri</span>
                                <span class="block text-sm text-slate-600 mt-0.5">Memiliki usaha sendiri, UMKM, atau pekerja lepas (freelance)</span>
                            </span>
                        </label>
                        <label class="cursor-pointer p-4 rounded-2xl border transition flex items-start gap-3"
                               :class="workMode === 'mencari_kerja' ? 'border-primary-600 bg-primary-50/70 ring-2 ring-primary-200' : 'border-slate-200 hover:border-slate-300'">
                            <input type="radio" name="work_mode" value="mencari_kerja" x-model="workMode" class="mt-1.5 text-primary-600">
                            <span>
                                <span class="block text-base font-bold text-slate-900">Sedang Mencari Kerja</span>
                                <span class="block text-sm text-slate-600 mt-0.5">Aktif melamar pekerjaan atau menunggu panggilan seleksi</span>
                            </span>
                        </label>
                        <label class="cursor-pointer p-4 rounded-2xl border transition flex items-start gap-3"
                               :class="workMode === 'lainnya' ? 'border-primary-600 bg-primary-50/70 ring-2 ring-primary-200' : 'border-slate-200 hover:border-slate-300'">
                            <input type="radio" name="work_mode" value="lainnya" x-model="workMode" class="mt-1.5 text-primary-600">
                            <span>
                                <span class="block text-base font-bold text-slate-900" x-text="isStudying ? 'Fokus Kuliah Saja (Tidak bekerja/usaha)' : 'Lainnya / Belum Bekerja'"></span>
                                <span class="block text-sm text-slate-600 mt-0.5">Mengikuti pelatihan, kursus, atau kegiatan keluarga/lainnya</span>
                            </span>
                        </label>
                    </div>
                </div>
            </section>

            <!-- BLOK 2: DETAIL CABANG AKTIVITAS -->
            <section class="bg-white rounded-3xl border border-slate-200/90 p-5 sm:p-7 shadow-xs space-y-6">
                <div class="flex items-start gap-3.5">
                    <span class="w-9 h-9 rounded-xl bg-primary-600 text-white text-base font-extrabold flex items-center justify-center flex-shrink-0">2</span>
                    <div>
                        <h3 class="text-lg sm:text-xl font-extrabold text-slate-900">Detail Pekerjaan, Wirausaha, Studi, atau Pencarian Kerja</h3>
                        <p class="text-sm text-slate-600 mt-0.5">Bagian yang ditampilkan menyesuaikan pilihan kombinasi aktivitas Anda di atas.</p>
                    </div>
                </div>

                <!-- 2A. Cabang Pekerjaan -->
                <div x-show="isWorking" x-cloak class="space-y-4 p-5 rounded-2xl border border-blue-200 bg-blue-50/30">
                    <h4 class="font-extrabold text-primary-700 text-base uppercase tracking-wider">Detail Pekerjaan</h4>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label for="nama_perusahaan" class="block text-sm font-bold text-slate-700 mb-1.5">Nama Perusahaan / Instansi *</label>
                            <input id="nama_perusahaan" name="nama_perusahaan" type="text" value="<?= e($form['nama_perusahaan']) ?>" :required="isWorking"
                                   placeholder="Contoh: PT Telkom Akses Bandung"
                                   class="w-full px-4 py-2.5 text-sm sm:text-base rounded-xl border border-slate-300 bg-white">
                        </div>
                        <div>
                            <label for="jenis_instansi" class="block text-sm font-bold text-slate-700 mb-1.5">Jenis Perusahaan / Instansi</label>
                            <select id="jenis_instansi" name="jenis_instansi" class="w-full px-4 py-2.5 text-sm sm:text-base rounded-xl border border-slate-300 bg-white">
                                <option value="">-- Pilih Jenis Instansi --</option>
                                <?php foreach (TRACER_INSTITUTION_TYPES as $k => $lbl): ?>
                                    <option value="<?= e($k) ?>" <?= $form['jenis_instansi'] === $k ? 'selected' : '' ?>><?= e($lbl) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div>
                            <label for="jabatan" class="block text-sm font-bold text-slate-700 mb-1.5">Jabatan / Posisi *</label>
                            <input id="jabatan" name="jabatan" type="text" value="<?= e($form['jabatan']) ?>" :required="isWorking"
                                   placeholder="Contoh: Teknisi Jaringan / Operator Produksi"
                                   class="w-full px-4 py-2.5 text-sm sm:text-base rounded-xl border border-slate-300 bg-white">
                        </div>
                        <div>
                            <label for="bidang_usaha" class="block text-sm font-bold text-slate-700 mb-1.5">Sektor / Bidang Usaha</label>
                            <input id="bidang_usaha" name="bidang_usaha" type="text" value="<?= e($form['bidang_usaha']) ?>"
                                   placeholder="Contoh: Telekomunikasi / Manufaktur Otomotif"
                                   class="w-full px-4 py-2.5 text-sm sm:text-base rounded-xl border border-slate-300 bg-white">
                        </div>
                        <div>
                            <label for="lokasi_kerja" class="block text-sm font-bold text-slate-700 mb-1.5">Kota / Kabupaten Tempat Kerja</label>
                            <input id="lokasi_kerja" name="lokasi_kerja" type="text" value="<?= e($form['lokasi_kerja']) ?>"
                                   placeholder="Contoh: Kota Bandung"
                                   class="w-full px-4 py-2.5 text-sm sm:text-base rounded-xl border border-slate-300 bg-white">
                        </div>
                        <div>
                            <label for="tanggal_mulai_kerja" class="block text-sm font-bold text-slate-700 mb-1.5">Tanggal Mulai Bekerja *</label>
                            <input id="tanggal_mulai_kerja" name="tanggal_mulai_kerja" type="date" value="<?= e($form['tanggal_mulai_kerja']) ?>" :required="isWorking"
                                   class="w-full px-4 py-2.5 text-sm sm:text-base rounded-xl border border-slate-300 bg-white">
                        </div>
                        <div>
                            <label for="sumber_info_kerja" class="block text-sm font-bold text-slate-700 mb-1.5">Sumber Informasi Lowongan</label>
                            <select id="sumber_info_kerja" name="sumber_info_kerja" class="w-full px-4 py-2.5 text-sm sm:text-base rounded-xl border border-slate-300 bg-white">
                                <option value="">-- Pilih Sumber --</option>
                                <?php foreach (TRACER_JOB_SOURCE_OPTIONS as $k => $lbl): ?>
                                    <option value="<?= e($k) ?>" <?= $form['sumber_info_kerja'] === $k ? 'selected' : '' ?>><?= e($lbl) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div>
                            <label for="pendapatan_bulanan" class="block text-sm font-bold text-slate-700 mb-1.5">Pendapatan Bulanan Rata-rata (Rp) *</label>
                            <input id="pendapatan_bulanan" name="pendapatan_bulanan" type="number" min="100000" step="50000"
                                   value="<?= e($form['pendapatan_bulanan']) ?>" :required="isWorking"
                                   placeholder="Contoh: 3500000"
                                   class="w-full px-4 py-2.5 text-sm sm:text-base rounded-xl border border-slate-300 bg-white">
                            <p class="text-sm text-slate-600 mt-1">Acuan UMP periode ini: <?= e($umpDisplay) ?></p>
                        </div>
                    </div>

                    <!-- Kontak Atasan/HRD untuk Survei Kepuasan DUDI -->
                    <div class="pt-4 mt-2 border-t border-blue-200/80 space-y-3">
                        <div>
                            <h5 class="text-sm font-extrabold uppercase tracking-wider text-slate-700">Penilai DUDI / Atasan Langsung (Opsional)</h5>
                            <p class="text-sm text-slate-600 mt-0.5">Setelah Anda menyimpan formulir, sistem akan membuat tautan evaluasi kepuasan DUDI khusus (tanpa menampilkan NIK/NISN/gaji Anda).</p>
                        </div>
                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                            <div>
                                <label for="dudi_nama_penilai" class="block text-sm font-semibold text-slate-700 mb-1.5">Nama Atasan / HRD</label>
                                <input id="dudi_nama_penilai" name="dudi_nama_penilai" type="text" value="<?= e($form['dudi_nama_penilai']) ?>" placeholder="Contoh: Bpk. Hendra"
                                       class="w-full px-4 py-2.5 text-sm sm:text-base rounded-xl border border-slate-300 bg-white">
                            </div>
                            <div>
                                <label for="dudi_jabatan_penilai" class="block text-sm font-semibold text-slate-700 mb-1.5">Jabatan Penilai</label>
                                <input id="dudi_jabatan_penilai" name="dudi_jabatan_penilai" type="text" value="<?= e($form['dudi_jabatan_penilai']) ?>" placeholder="Supervisor / HRD"
                                       class="w-full px-4 py-2.5 text-sm sm:text-base rounded-xl border border-slate-300 bg-white">
                            </div>
                            <div>
                                <label for="dudi_email_penilai" class="block text-sm font-semibold text-slate-700 mb-1.5">Email Penilai (Opsional)</label>
                                <input id="dudi_email_penilai" name="dudi_email_penilai" type="email" value="<?= e($form['dudi_email_penilai']) ?>" placeholder="hrd@perusahaan.co.id"
                                       class="w-full px-4 py-2.5 text-sm sm:text-base rounded-xl border border-slate-300 bg-white">
                            </div>
                        </div>
                    </div>
                </div>

                <!-- 2B. Cabang Wirausaha -->
                <div x-show="isEntrepreneur" x-cloak class="space-y-4 p-5 rounded-2xl border border-emerald-200 bg-emerald-50/30">
                    <h4 class="font-extrabold text-emerald-800 text-base uppercase tracking-wider">Detail Kewirausahaan</h4>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label for="nama_usaha" class="block text-sm font-bold text-slate-700 mb-1.5">Nama Usaha / Brand *</label>
                            <input id="nama_usaha" name="nama_usaha" type="text" value="<?= e($form['nama_usaha']) ?>" :required="isEntrepreneur"
                                   placeholder="Contoh: Bengkel Motor Jaya Teknik"
                                   class="w-full px-4 py-2.5 text-sm sm:text-base rounded-xl border border-slate-300 bg-white">
                        </div>
                        <div>
                            <label for="skala_usaha" class="block text-sm font-bold text-slate-700 mb-1.5">Skala / Bentuk Usaha</label>
                            <select id="skala_usaha" name="skala_usaha" class="w-full px-4 py-2.5 text-sm sm:text-base rounded-xl border border-slate-300 bg-white">
                                <option value="">-- Pilih Skala Usaha --</option>
                                <?php foreach (TRACER_BUSINESS_SCALES as $k => $lbl): ?>
                                    <option value="<?= e($k) ?>" <?= $form['skala_usaha'] === $k ? 'selected' : '' ?>><?= e($lbl) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div>
                            <label for="bidang_usaha_wirausaha" class="block text-sm font-bold text-slate-700 mb-1.5">Bidang Usaha</label>
                            <input id="bidang_usaha_wirausaha" name="bidang_usaha_wirausaha" type="text" value="<?= e($form['bidang_usaha_wirausaha']) ?>"
                                   placeholder="Contoh: Otomotif / Jasa IT / Kuliner"
                                   class="w-full px-4 py-2.5 text-sm sm:text-base rounded-xl border border-slate-300 bg-white">
                        </div>
                        <div>
                            <label for="lokasi_usaha" class="block text-sm font-bold text-slate-700 mb-1.5">Kota / Lokasi Usaha</label>
                            <input id="lokasi_usaha" name="lokasi_usaha" type="text" value="<?= e($form['lokasi_usaha']) ?>"
                                   placeholder="Contoh: Cimahi / Bandung"
                                   class="w-full px-4 py-2.5 text-sm sm:text-base rounded-xl border border-slate-300 bg-white">
                        </div>
                        <div>
                            <label for="tanggal_mulai_usaha" class="block text-sm font-bold text-slate-700 mb-1.5">Tanggal Mulai Merintis Usaha *</label>
                            <input id="tanggal_mulai_usaha" name="tanggal_mulai_usaha" type="date" value="<?= e($form['tanggal_mulai_usaha']) ?>" :required="isEntrepreneur"
                                   class="w-full px-4 py-2.5 text-sm sm:text-base rounded-xl border border-slate-300 bg-white">
                        </div>
                        <div>
                            <label for="jumlah_karyawan" class="block text-sm font-bold text-slate-700 mb-1.5">Jumlah Tenaga Kerja / Karyawan</label>
                            <input id="jumlah_karyawan" name="jumlah_karyawan" type="number" min="0" value="<?= e($form['jumlah_karyawan']) ?>" placeholder="0 jika dikerjakan sendiri"
                                   class="w-full px-4 py-2.5 text-sm sm:text-base rounded-xl border border-slate-300 bg-white">
                        </div>
                        <div class="sm:col-span-2">
                            <label for="keuntungan_bulanan" class="block text-sm font-bold text-slate-700 mb-1.5">Perkiraan Keuntungan Bersih per Bulan (Rp) *</label>
                            <input id="keuntungan_bulanan" name="keuntungan_bulanan" type="number" min="100000" step="50000"
                                   value="<?= e($form['keuntungan_bulanan']) ?>" :required="isEntrepreneur"
                                   placeholder="Contoh: 3000000"
                                   class="w-full px-4 py-2.5 text-sm sm:text-base rounded-xl border border-slate-300 bg-white">
                            <p class="text-sm text-slate-600 mt-1">Acuan UMP periode ini: <?= e($umpDisplay) ?></p>
                        </div>
                    </div>
                </div>

                <!-- 2C. Cabang Pendidikan Lanjut (bisa bersamaan dengan Bekerja/Wirausaha!) -->
                <div x-show="isStudying" x-cloak class="space-y-4 p-5 rounded-2xl border border-indigo-200 bg-indigo-50/30">
                    <h4 class="font-extrabold text-indigo-900 text-base uppercase tracking-wider">Detail Pendidikan Lanjut (Kuliah)</h4>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label for="nama_pt" class="block text-sm font-bold text-slate-700 mb-1.5">Nama Perguruan Tinggi *</label>
                            <input id="nama_pt" name="nama_pt" type="text" value="<?= e($form['nama_pt']) ?>" :required="isStudying"
                                   placeholder="Contoh: Politeknik Negeri Bandung / UNPAS"
                                   class="w-full px-4 py-2.5 text-sm sm:text-base rounded-xl border border-slate-300 bg-white">
                        </div>
                        <div>
                            <label for="jenjang_studi" class="block text-sm font-bold text-slate-700 mb-1.5">Jenjang Pendidikan</label>
                            <select id="jenjang_studi" name="jenjang_studi" class="w-full px-4 py-2.5 text-sm sm:text-base rounded-xl border border-slate-300 bg-white">
                                <option value="">-- Pilih Jenjang --</option>
                                <?php foreach (TRACER_STUDY_LEVELS as $lvl): ?>
                                    <option value="<?= e($lvl) ?>" <?= $form['jenjang_studi'] === $lvl ? 'selected' : '' ?>><?= e($lvl) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div>
                            <label for="prodi" class="block text-sm font-bold text-slate-700 mb-1.5">Program Studi / Jurusan *</label>
                            <input id="prodi" name="prodi" type="text" value="<?= e($form['prodi']) ?>" :required="isStudying"
                                   placeholder="Contoh: Teknik Informatika"
                                   class="w-full px-4 py-2.5 text-sm sm:text-base rounded-xl border border-slate-300 bg-white">
                        </div>
                        <div>
                            <label for="jalur_biaya" class="block text-sm font-bold text-slate-700 mb-1.5">Sumber Pembiayaan Kuliah</label>
                            <select id="jalur_biaya" name="jalur_biaya" class="w-full px-4 py-2.5 text-sm sm:text-base rounded-xl border border-slate-300 bg-white">
                                <option value="">-- Pilih Sumber Biaya --</option>
                                <?php foreach (TRACER_STUDY_FUNDING_OPTIONS as $k => $lbl): ?>
                                    <option value="<?= e($k) ?>" <?= $form['jalur_biaya'] === $k ? 'selected' : '' ?>><?= e($lbl) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div>
                            <label for="tanggal_mulai_kuliah" class="block text-sm font-bold text-slate-700 mb-1.5">Tanggal Mulai Perkuliahan</label>
                            <input id="tanggal_mulai_kuliah" name="tanggal_mulai_kuliah" type="date" value="<?= e($form['tanggal_mulai_kuliah']) ?>"
                                   class="w-full px-4 py-2.5 text-sm sm:text-base rounded-xl border border-slate-300 bg-white">
                        </div>
                    </div>
                </div>

                <!-- 2D. Cabang Pencarian Kerja / Lainnya -->
                <div x-show="isSeekingOrOther" x-cloak class="space-y-4 p-5 rounded-2xl border border-amber-200 bg-amber-50/40">
                    <h4 class="font-extrabold text-amber-900 text-base uppercase tracking-wider">Detail Pencarian Kerja &amp; Rencana Pengembangan</h4>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label for="aktif_melamar" class="block text-sm font-bold text-slate-700 mb-1.5">Apakah aktif melamar dalam 4 minggu terakhir?</label>
                            <select id="aktif_melamar" name="aktif_melamar" class="w-full px-4 py-2.5 text-sm sm:text-base rounded-xl border border-slate-300 bg-white">
                                <option value="ya" <?= $form['aktif_melamar'] === 'ya' ? 'selected' : '' ?>>Ya, aktif melamar</option>
                                <option value="tidak" <?= $form['aktif_melamar'] === 'tidak' ? 'selected' : '' ?>>Belum aktif melamar</option>
                            </select>
                        </div>
                        <div>
                            <label for="jumlah_lamaran" class="block text-sm font-bold text-slate-700 mb-1.5">Perkiraan jumlah perusahaan yang sudah dilamar</label>
                            <input id="jumlah_lamaran" name="jumlah_lamaran" type="number" min="0" value="<?= e($form['jumlah_lamaran']) ?>" placeholder="Contoh: 5"
                                   class="w-full px-4 py-2.5 text-sm sm:text-base rounded-xl border border-slate-300 bg-white">
                        </div>
                    </div>
                    <div>
                        <span class="block text-sm font-bold text-slate-700 mb-2">Kendala utama yang dirasakan dalam mendapatkan pekerjaan (boleh pilih lebih dari satu):</span>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                            <?php foreach (TRACER_SEEK_CONSTRAINTS as $k => $lbl): ?>
                                <label class="flex items-start gap-2.5 p-3 rounded-xl bg-white border border-slate-200 text-sm text-slate-700 cursor-pointer">
                                    <input type="checkbox" name="kendala_kerja[]" value="<?= e($k) ?>" <?= in_array($k, $form['kendala_kerja'], true) ? 'checked' : '' ?> class="mt-0.5 rounded text-primary-600">
                                    <span><?= e($lbl) ?></span>
                                </label>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    <div>
                        <label for="rencana_kegiatan" class="block text-sm font-bold text-slate-700 mb-1.5">Rencana kegiatan atau kebutuhan pendampingan dari BKK sekolah</label>
                        <textarea id="rencana_kegiatan" name="rencana_kegiatan" rows="2" placeholder="Contoh: Mengikuti pelatihan sertifikasi BNSP atau program pemagangan BKK"
                                  class="w-full px-4 py-2.5 text-sm sm:text-base rounded-xl border border-slate-300 bg-white"><?= e($form['rencana_kegiatan']) ?></textarea>
                    </div>
                </div>

                <!-- Keselarasan Bidang (untuk bekerja / wirausaha / kuliah) -->
                <div x-show="hasAlignment" x-cloak class="pt-2">
                    <label for="kesesuaian_jurusan" class="block text-sm sm:text-base font-bold text-slate-800 mb-2">
                        Tingkat keselarasan pekerjaan / usaha / prodi kuliah dengan kompetensi jurusan SMK *
                    </label>
                    <select id="kesesuaian_jurusan" name="kesesuaian_jurusan" :required="hasAlignment"
                            class="w-full px-4 py-3 text-sm sm:text-base rounded-xl border border-slate-300 bg-white">
                        <option value="">-- Pilih Tingkat Keselarasan --</option>
                        <?php foreach (TRACER_ALIGNMENT_OPTIONS as $k => $lbl): ?>
                            <option value="<?= e($k) ?>" <?= $form['kesesuaian_jurusan'] === $k ? 'selected' : '' ?>><?= e($lbl) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </section>

            <!-- BLOK 3: EVALUASI PKL, SERTIFIKASI & KOMPETENSI -->
            <section class="bg-white rounded-3xl border border-slate-200/90 p-5 sm:p-7 shadow-xs space-y-5">
                <div class="flex items-start gap-3.5">
                    <span class="w-9 h-9 rounded-xl bg-primary-600 text-white text-base font-extrabold flex items-center justify-center flex-shrink-0">3</span>
                    <div>
                        <h3 class="text-lg sm:text-xl font-extrabold text-slate-900">Evaluasi Pembelajaran, PKL &amp; Sertifikasi Kompetensi</h3>
                        <p class="text-sm text-slate-600 mt-0.5">Digunakan untuk mengukur kesiapan lulusan dan indikator kepemilikan sertifikat kompetensi (Rapor Pendidikan).</p>
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label for="sertifikasi_status" class="block text-sm font-bold text-slate-700 mb-1.5">Kepemilikan Sertifikat Kompetensi *</label>
                        <select id="sertifikasi_status" name="sertifikasi_status" required class="w-full px-4 py-2.5 text-sm sm:text-base rounded-xl border border-slate-300 bg-white">
                            <option value="">-- Pilih Status Sertifikat --</option>
                            <?php foreach (TRACER_CERTIFICATION_OPTIONS as $k => $lbl): ?>
                                <option value="<?= e($k) ?>" <?= $form['sertifikasi_status'] === $k ? 'selected' : '' ?>><?= e($lbl) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div>
                        <label for="sertifikasi_nama" class="block text-sm font-bold text-slate-700 mb-1.5">Nama Skema / Bidang Sertifikat (jika ada)</label>
                        <input id="sertifikasi_nama" name="sertifikasi_nama" type="text" value="<?= e($form['sertifikasi_nama']) ?>"
                               placeholder="Contoh: Teknisi Instalasi Fiber Optik / Pemeliharaan Mesin"
                               class="w-full px-4 py-2.5 text-sm sm:text-base rounded-xl border border-slate-300 bg-white">
                    </div>
                    <div>
                        <label for="pkl_durasi" class="block text-sm font-bold text-slate-700 mb-1.5">Durasi Praktik Kerja Lapangan (PKL) saat SMK</label>
                        <select id="pkl_durasi" name="pkl_durasi" class="w-full px-4 py-2.5 text-sm sm:text-base rounded-xl border border-slate-300 bg-white">
                            <option value="">-- Pilih Durasi PKL --</option>
                            <?php foreach (TRACER_PKL_DURATIONS as $k => $lbl): ?>
                                <option value="<?= e($k) ?>" <?= $form['pkl_durasi'] === $k ? 'selected' : '' ?>><?= e($lbl) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div>
                        <label for="pkl_kesesuaian" class="block text-sm font-bold text-slate-700 mb-1.5">Manfaat Pengalaman PKL terhadap Kesiapan Kerja (Skala 1–5)</label>
                        <select id="pkl_kesesuaian" name="pkl_kesesuaian" class="w-full px-4 py-2.5 text-sm sm:text-base rounded-xl border border-slate-300 bg-white">
                            <?php for ($i = 5; $i >= 1; $i--): ?>
                                <option value="<?= $i ?>" <?= (int) $form['pkl_kesesuaian'] === $i ? 'selected' : '' ?>><?= $i ?> — <?= match ($i) { 5 => 'Sangat Bermanfaat', 4 => 'Bermanfaat', 3 => 'Cukup Bermanfaat', 2 => 'Kurang Bermanfaat', default => 'Tidak Bermanfaat' } ?></option>
                            <?php endfor; ?>
                        </select>
                    </div>
                </div>

                <?php
                $compFields = [
                    'relevansi_kompetensi' => 'Relevansi keseluruhan kurikulum sekolah dengan dunia kerja/kuliah',
                    'kompetensi_teknis' => 'Penguasaan keterampilan teknis / kejuruan praktik bengkel & lab',
                    'kompetensi_komunikasi' => 'Kemampuan komunikasi, kerja tim, dan presentasi di tempat kerja',
                    'kompetensi_digital' => 'Literasi digital & penguasaan perangkat lunak sesuai bidang',
                    'kompetensi_sikap' => 'Kedisiplinan, etika kerja, K3, dan tanggung jawab profesional',
                ];
                ?>
                <div class="space-y-3 pt-2">
                    <p class="text-sm font-bold text-slate-800">Penilaian kontribusi pembelajaran SMK (1 = Sangat Kurang, 5 = Sangat Baik):</p>
                    <?php foreach ($compFields as $fieldKey => $fieldDesc): ?>
                        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2.5 p-3.5 rounded-2xl bg-slate-50 border border-slate-200/80">
                            <span class="text-sm font-semibold text-slate-800"><?= e($fieldDesc) ?></span>
                            <div class="flex items-center gap-2 flex-shrink-0">
                                <?php for ($s = 1; $s <= 5; $s++): ?>
                                    <label class="cursor-pointer">
                                        <input type="radio" name="<?= e($fieldKey) ?>" value="<?= $s ?>" <?= (int) $form[$fieldKey] === $s ? 'checked' : '' ?> class="sr-only peer">
                                        <span class="w-10 h-9 rounded-xl border border-slate-300 bg-white text-sm font-bold text-slate-700 flex items-center justify-center peer-checked:bg-primary-600 peer-checked:text-white peer-checked:border-primary-600 transition"><?= $s ?></span>
                                    </label>
                                <?php endfor; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </section>

            <!-- BLOK 4: SARAN KURIKULUM, TESTIMONI & PERSETUJUAN UU PDP -->
            <section class="bg-white rounded-3xl border border-slate-200/90 p-5 sm:p-7 shadow-xs space-y-5">
                <div class="flex items-start gap-3.5">
                    <span class="w-9 h-9 rounded-xl bg-primary-600 text-white text-base font-extrabold flex items-center justify-center flex-shrink-0">4</span>
                    <div>
                        <h3 class="text-lg sm:text-xl font-extrabold text-slate-900">Masukan Kurikulum, Testimoni &amp; Perlindungan Data</h3>
                        <p class="text-sm text-slate-600 mt-0.5">Saran Anda membantu sekolah memperbarui materi ajar, praktik, dan kemitraan DUDI.</p>
                    </div>
                </div>

                <div>
                    <label for="saran_kurikulum" class="block text-sm font-bold text-slate-700 mb-1.5">Saran Peningkatan Kurikulum, Alat Praktik, atau Pembelajaran</label>
                    <textarea id="saran_kurikulum" name="saran_kurikulum" rows="3"
                              placeholder="Tuliskan teknologi, sertifikasi, atau keterampilan baru yang perlu diperkuat sekolah..."
                              class="w-full px-4 py-3 text-sm sm:text-base rounded-xl border border-slate-300"><?= e($form['saran_kurikulum']) ?></textarea>
                </div>

                <div>
                    <label for="testimoni" class="block text-sm font-bold text-slate-700 mb-1.5">Testimoni untuk Adik Kelas &amp; Sekolah (Opsional)</label>
                    <textarea id="testimoni" name="testimoni" rows="3"
                              placeholder="Bagikan pesan singkat atau pengalaman Anda setelah lulus dari SMK Pasundan 2 Bandung..."
                              class="w-full px-4 py-3 text-sm sm:text-base rounded-xl border border-slate-300"><?= e($form['testimoni']) ?></textarea>
                </div>

                <div class="p-4 sm:p-5 rounded-2xl bg-slate-50 border border-slate-200 space-y-2">
                    <label class="flex items-start gap-3 cursor-pointer">
                        <input type="checkbox" name="persetujuan_pdp" value="1" <?= $form['persetujuan_pdp'] === '1' ? 'checked' : '' ?> required class="mt-1 rounded text-primary-600">
                        <span class="text-sm text-slate-700 leading-relaxed">
                            <strong class="text-slate-900">Persetujuan Pemrosesan Data (UU No. 27 Tahun 2022 tentang Pelindungan Data Pribadi):</strong>
                            Saya menyetujui bahwa data Tracer Study yang saya kirimkan digunakan secara teragregasi oleh BKK SMK Pasundan 2 Bandung untuk evaluasi kurikulum, pelaporan Tracer Vokasi Kemendikdasmen, serta pemetaan serapan alumni. Identitas pribadi sensitif dan rincian gaji tidak dibagikan kepada pihak luar maupun dalam kuesioner atasan DUDI.
                        </span>
                    </label>
                </div>

                <div class="flex flex-col sm:flex-row items-center justify-between gap-3 pt-2">
                    <a href="<?= base_url('/alumni/dashboard') ?>" class="w-full sm:w-auto text-center px-5 py-3 rounded-xl border border-slate-300 text-sm font-bold text-slate-700 hover:bg-slate-50 transition">
                        Kembali ke Dashboard
                    </a>
                    <button type="submit" class="w-full sm:w-auto px-7 py-3.5 rounded-xl bg-primary-600 hover:bg-primary-700 text-white text-sm sm:text-base font-bold shadow-md shadow-primary-600/20 transition">
                        <?= $existingResponse ? 'Simpan Perubahan Tracer Study' : 'Kirim Jawaban Tracer Study' ?>
                    </button>
                </div>
            </section>
        </form>
    </div>
<?php endif; ?>

<?php require __DIR__ . '/../../templates/footer_sidebar.php'; ?>
</main>
</body>
</html>
