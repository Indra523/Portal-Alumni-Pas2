<?php

const TRACER_SCHEMA_VERSION = '2.0';
const TRACER_DEFAULT_UMP = 2191232;

const TRACER_ACTIVITY_COMBINATIONS = [
    'bekerja' => 'Bekerja',
    'kuliah' => 'Melanjutkan Studi',
    'wirausaha' => 'Berwirausaha',
    'bekerja_kuliah' => 'Bekerja sambil Kuliah',
    'wirausaha_kuliah' => 'Wirausaha sambil Kuliah',
    'mencari_kerja' => 'Mencari Kerja',
    'lainnya' => 'Lainnya / Belum Bekerja',
];

const TRACER_PRIMARY_MAP = [
    'bekerja' => 'bekerja',
    'bekerja_kuliah' => 'bekerja',
    'kuliah' => 'kuliah',
    'wirausaha' => 'wirausaha',
    'wirausaha_kuliah' => 'wirausaha',
    'mencari_kerja' => 'mencari_kerja',
    'lainnya' => 'lainnya',
];

const TRACER_ALIGNMENT_OPTIONS = [
    'sangat_selaras' => 'Sangat Selaras',
    'selaras' => 'Selaras / Sesuai',
    'cukup_selaras' => 'Cukup Selaras',
    'kurang_selaras' => 'Kurang Selaras',
    'tidak_selaras' => 'Tidak Selaras / Lintas Bidang',
];

const TRACER_INSTITUTION_TYPES = [
    'swasta_nasional' => 'Perusahaan Swasta Nasional',
    'swasta_multinasional' => 'Perusahaan Multinasional / PMA',
    'bumn_bumd' => 'BUMN / BUMD',
    'pemerintah' => 'Instansi Pemerintah / TNI / Polri',
    'umkm' => 'UMKM / Usaha Lokal',
    'lembaga_pendidikan' => 'Lembaga Pendidikan / Yayasan',
    'lainnya' => 'Lainnya',
];

const TRACER_JOB_SOURCE_OPTIONS = [
    'bkk_sekolah' => 'BKK SMK Pasundan 2 Bandung',
    'pkl_magang' => 'Tempat PKL / Prakerin',
    'job_fair' => 'Bursa Kerja / Job Fair',
    'portal_online' => 'Portal Lowongan / Media Sosial',
    'relasi' => 'Relasi Guru / Alumni / Keluarga',
    'melamar_langsung' => 'Melamar Langsung ke Perusahaan',
    'lainnya' => 'Lainnya',
];

const TRACER_CERTIFICATION_OPTIONS = [
    'lsp_p1' => 'Ya — Sertifikat LSP-P1 Sekolah',
    'lsp_bnsp' => 'Ya — Sertifikat LSP-P2/P3 / BNSP',
    'industri' => 'Ya — Sertifikat Kompetensi Industri / DUDI',
    'sekolah' => 'Ya — Sertifikat Uji Kompetensi Sekolah',
    'tidak' => 'Belum Memiliki Sertifikat Kompetensi',
];

const TRACER_STUDY_LEVELS = ['D1', 'D2', 'D3', 'D4', 'S1', 'S2'];

const TRACER_STUDY_FUNDING_OPTIONS = [
    'mandiri' => 'Biaya Mandiri / Keluarga',
    'kip_kuliah' => 'KIP-Kuliah / Bidikmisi',
    'beasiswa_pt' => 'Beasiswa Perguruan Tinggi',
    'beasiswa_pemda_dudi' => 'Beasiswa Pemda / Industri / Yayasan',
    'lainnya' => 'Lainnya',
];

const TRACER_BUSINESS_SCALES = [
    'mikro_perorangan' => 'Usaha Perorangan / Mikro',
    'kecil' => 'Usaha Kecil (UMKM Berizin / NIB)',
    'cv_pt' => 'Badan Usaha (CV / PT / Koperasi)',
    'freelance' => 'Pekerja Lepas / Jasa Mandiri',
];

const TRACER_PKL_DURATIONS = [
    '< 3 bulan' => 'Kurang dari 3 bulan',
    '3 - 4 bulan' => '3 – 4 bulan',
    '5 - 6 bulan' => '5 – 6 bulan',
    '> 6 bulan' => 'Lebih dari 6 bulan',
];

const TRACER_SEEK_CONSTRAINTS = [
    'persaingan_ketat' => 'Persaingan pelamar ketat / kuota terbatas',
    'kurang_pengalaman' => 'Belum memiliki pengalaman kerja cukup',
    'belum_sertifikat' => 'Belum memiliki sertifikat kompetensi pendukung',
    'akses_info' => 'Kesulitan akses informasi lowongan sesuai jurusan',
    'lokasi_gaji' => 'Lokasi kerja / tawaran gaji belum sesuai',
    'lainnya' => 'Kendala lainnya',
];

const TRACER_DUDI_DIMENSIONS = [
    'etos_kerja' => 'Etos kerja, kedisiplinan, dan tanggung jawab',
    'kompetensi_teknis' => 'Penguasaan kemampuan teknis / kejuruan',
    'kerjasama_komunikasi' => 'Kerja sama tim dan komunikasi di tempat kerja',
    'adaptasi_teknologi' => 'Kemampuan belajar hal baru dan adaptasi teknologi',
    'kesesuaian_kualifikasi' => 'Kesesuaian kompetensi lulusan dengan kebutuhan industri',
    'kepuasan_keseluruhan' => 'Kepuasan keseluruhan terhadap kinerja lulusan',
];

function tracerComputeCombination(bool $isStudying, string $workMode): array {
    $workMode = in_array($workMode, ['bekerja', 'wirausaha', 'mencari_kerja', 'lainnya'], true) ? $workMode : 'lainnya';
    if ($workMode === 'bekerja') {
        $kombinasi = $isStudying ? 'bekerja_kuliah' : 'bekerja';
    } elseif ($workMode === 'wirausaha') {
        $kombinasi = $isStudying ? 'wirausaha_kuliah' : 'wirausaha';
    } elseif ($isStudying) {
        $kombinasi = 'kuliah';
    } else {
        $kombinasi = $workMode;
    }
    return [
        'kombinasi' => $kombinasi,
        'status_utama' => TRACER_PRIMARY_MAP[$kombinasi] ?? 'lainnya',
    ];
}

function tracerComputeWaitMonths(?string $gradDate, ?string $startDate, ?string $legacyCategory): array {
    $gradDate = trim((string) ($gradDate ?? ''));
    $startDate = trim((string) ($startDate ?? ''));
    if ($gradDate !== '' && $startDate !== '') {
        $gDt = DateTimeImmutable::createFromFormat('Y-m-d', $gradDate);
        $sDt = DateTimeImmutable::createFromFormat('Y-m-d', $startDate);
        if ($gDt && $sDt) {
            if ($sDt <= $gDt) {
                return ['months' => 0.0, 'source' => 'date', 'label' => '0 bulan (sebelum/saat lulus)'];
            }
            $days = (int) $gDt->diff($sDt)->days;
            $months = round($days / 30.4375, 1);
            return ['months' => $months, 'source' => 'date', 'label' => number_format($months, 1, ',', '.') . ' bulan'];
        }
    }

    $legacyCategory = trim((string) ($legacyCategory ?? ''));
    if ($legacyCategory !== '') {
        $mapped = match ($legacyCategory) {
            'Langsung bekerja sebelum lulus' => 0.0,
            '< 1 bulan' => 0.5,
            '1 - 3 bulan' => 2.0,
            '3 - 6 bulan' => 4.5,
            '> 6 bulan' => 7.5,
            default => null,
        };
        if ($mapped !== null) {
            return ['months' => $mapped, 'source' => 'legacy', 'label' => $legacyCategory . ' (estimasi lama)'];
        }
    }

    return ['months' => null, 'source' => null, 'label' => 'Belum terdata'];
}

function tracerMapLegacyAlignment(?string $raw): array {
    $raw = trim((string) ($raw ?? ''));
    if ($raw === '') {
        return ['key' => '', 'label' => 'Belum diisi', 'aligned' => null];
    }
    if (isset(TRACER_ALIGNMENT_OPTIONS[$raw])) {
        $aligned = in_array($raw, ['sangat_selaras', 'selaras', 'cukup_selaras'], true);
        return ['key' => $raw, 'label' => TRACER_ALIGNMENT_OPTIONS[$raw], 'aligned' => $aligned];
    }
    $lower = mb_strtolower($raw);
    return match (true) {
        str_contains($lower, 'sangat') => ['key' => 'sangat_selaras', 'label' => TRACER_ALIGNMENT_OPTIONS['sangat_selaras'], 'aligned' => true],
        str_contains($lower, 'cukup') => ['key' => 'cukup_selaras', 'label' => TRACER_ALIGNMENT_OPTIONS['cukup_selaras'], 'aligned' => true],
        str_contains($lower, 'sesuai') && !str_contains($lower, 'tidak') && !str_contains($lower, 'kurang') => ['key' => 'selaras', 'label' => TRACER_ALIGNMENT_OPTIONS['selaras'], 'aligned' => true],
        str_contains($lower, 'kurang') => ['key' => 'kurang_selaras', 'label' => TRACER_ALIGNMENT_OPTIONS['kurang_selaras'], 'aligned' => false],
        str_contains($lower, 'tidak') || str_contains($lower, 'lintas') => ['key' => 'tidak_selaras', 'label' => TRACER_ALIGNMENT_OPTIONS['tidak_selaras'], 'aligned' => false],
        default => ['key' => 'selaras', 'label' => $raw, 'aligned' => true],
    };
}

function tracerEstimateIncome(array $answers, float $umpAcuan): array {
    $numeric = null;
    if (isset($answers['pendapatan_bulanan']) && is_numeric($answers['pendapatan_bulanan']) && (float) $answers['pendapatan_bulanan'] > 0) {
        $numeric = (float) $answers['pendapatan_bulanan'];
    } elseif (isset($answers['keuntungan_bulanan']) && is_numeric($answers['keuntungan_bulanan']) && (float) $answers['keuntungan_bulanan'] > 0) {
        $numeric = (float) $answers['keuntungan_bulanan'];
    }

    if ($numeric !== null) {
        return [
            'amount' => $numeric,
            'formatted' => 'Rp ' . number_format($numeric, 0, ',', '.'),
            'vs_ump' => $numeric >= $umpAcuan ? 'above' : 'below',
        ];
    }

    $range = trim((string) ($answers['gaji_range'] ?? ($answers['omset'] ?? '')));
    if ($range === '') {
        return ['amount' => null, 'formatted' => '-', 'vs_ump' => 'unknown'];
    }
    if (str_contains($range, '< Rp 2.500.000') || str_contains($range, '< Rp 2.000.000')) {
        return ['amount' => null, 'formatted' => $range, 'vs_ump' => 'below'];
    }
    if (preg_match('/Rp\s*([0-9\.]+)/', $range, $m)) {
        $floor = (float) str_replace('.', '', $m[1]);
        if ($floor > 0) {
            return [
                'amount' => null,
                'formatted' => $range,
                'vs_ump' => $floor >= $umpAcuan ? 'above' : 'unknown',
            ];
        }
    }
    return ['amount' => null, 'formatted' => $range, 'vs_ump' => 'unknown'];
}

function tracerNormalizeResponse(array $row, float $umpAcuan = TRACER_DEFAULT_UMP): array {
    $answers = json_decode((string) ($row['response_data'] ?? '{}'), true);
    if (!is_array($answers)) {
        $answers = [];
    }
    $schemaVersion = (string) ($answers['schema_version'] ?? ($row['schema_version'] ?? '1.0'));
    $kombinasi = (string) ($answers['aktivitas_kombinasi'] ?? ($answers['status_utama'] ?? ($row['status_utama'] ?? 'lainnya')));
    if (!isset(TRACER_ACTIVITY_COMBINATIONS[$kombinasi])) {
        $kombinasi = 'lainnya';
    }

    $isWorking = in_array($kombinasi, ['bekerja', 'bekerja_kuliah'], true);
    $isStudying = in_array($kombinasi, ['kuliah', 'bekerja_kuliah', 'wirausaha_kuliah'], true);
    $isEntrepreneur = in_array($kombinasi, ['wirausaha', 'wirausaha_kuliah'], true);
    $isAbsorbed = $isWorking || $isStudying || $isEntrepreneur;

    $startDate = $answers['tanggal_mulai_kerja'] ?? ($answers['tanggal_mulai_usaha'] ?? ($answers['tanggal_mulai_kuliah'] ?? null));
    $wait = tracerComputeWaitMonths($answers['tanggal_lulus'] ?? null, $startDate, $answers['waktu_tunggu'] ?? null);
    $alignment = tracerMapLegacyAlignment($answers['kesesuaian_jurusan'] ?? null);
    $income = ($isWorking || $isEntrepreneur) ? tracerEstimateIncome($answers, $umpAcuan) : ['amount' => null, 'formatted' => '-', 'vs_ump' => 'unknown'];

    $certRaw = trim((string) ($answers['sertifikasi_status'] ?? ''));
    $hasCert = $certRaw === '' ? null : ($certRaw !== 'tidak');

    $relevansi = isset($answers['relevansi_kompetensi']) && is_numeric($answers['relevansi_kompetensi'])
        ? max(1, min(5, (int) $answers['relevansi_kompetensi']))
        : null;

    return [
        'id' => (int) ($row['id'] ?? 0),
        'alumni_id' => (int) ($row['alumni_id'] ?? 0),
        'nama_lengkap' => (string) ($row['nama_lengkap'] ?? '-'),
        'nisn' => (string) ($row['nisn'] ?? ''),
        'email' => (string) ($row['email'] ?? ''),
        'jurusan' => (string) ($row['jurusan'] ?? '-'),
        'tahun_lulus' => (string) ($row['tahun_lulus'] ?? '-'),
        'submitted_at' => (string) ($row['submitted_at'] ?? ''),
        'schema_version' => $schemaVersion,
        'answers' => $answers,
        'kombinasi' => $kombinasi,
        'kombinasi_label' => TRACER_ACTIVITY_COMBINATIONS[$kombinasi],
        'status_utama' => TRACER_PRIMARY_MAP[$kombinasi] ?? 'lainnya',
        'is_working' => $isWorking,
        'is_studying' => $isStudying,
        'is_entrepreneur' => $isEntrepreneur,
        'is_absorbed' => $isAbsorbed,
        'wait_months' => $wait['months'],
        'wait_source' => $wait['source'],
        'wait_label' => $wait['label'],
        'alignment_key' => $alignment['key'],
        'alignment_label' => $alignment['label'],
        'is_aligned' => $alignment['aligned'],
        'income_amount' => $income['amount'],
        'income_formatted' => $income['formatted'],
        'income_vs_ump' => $income['vs_ump'],
        'cert_status' => $certRaw,
        'has_cert' => $hasCert,
        'relevansi' => $relevansi,
        'dudi_status' => (string) ($row['dudi_status'] ?? ''),
        'dudi_score' => isset($row['dudi_score']) && is_numeric($row['dudi_score']) ? (float) $row['dudi_score'] : null,
        'dudi_token' => (string) ($row['dudi_token'] ?? ''),
    ];
}

function tracerComputeAnalytics(array $normalizedRows, int $targetPopulation, array $dudiSubmittedRows, int $dudiPendingCount, float $umpAcuan): array {
    $responded = count($normalizedRows);
    $notResponded = max(0, $targetPopulation - $responded);
    $participationRate = $targetPopulation > 0 ? round(($responded / $targetPopulation) * 100, 1) : 0.0;

    $absorbed = 0;
    $working = 0;
    $studying = 0;
    $entrepreneur = 0;
    $seeking = 0;
    $other = 0;
    $comboCounts = array_fill_keys(array_keys(TRACER_ACTIVITY_COMBINATIONS), 0);

    $waitValues = [];
    $alignedCount = 0;
    $alignedDenom = 0;
    $aboveUmp = 0;
    $belowUmp = 0;
    $incomeDenom = 0;
    $certCount = 0;
    $certDenom = 0;
    $relevansiValues = [];

    $byMajor = [];
    $byYear = [];

    foreach ($normalizedRows as $item) {
        $comboCounts[$item['kombinasi']] = ($comboCounts[$item['kombinasi']] ?? 0) + 1;
        if ($item['is_absorbed']) $absorbed++;
        if ($item['is_working']) $working++;
        if ($item['is_studying']) $studying++;
        if ($item['is_entrepreneur']) $entrepreneur++;
        if ($item['kombinasi'] === 'mencari_kerja') $seeking++;
        if ($item['kombinasi'] === 'lainnya') $other++;

        if ($item['wait_months'] !== null && ($item['is_working'] || $item['is_entrepreneur'])) {
            $waitValues[] = $item['wait_months'];
        }
        if ($item['is_aligned'] !== null && ($item['is_working'] || $item['is_entrepreneur'] || $item['is_studying'])) {
            $alignedDenom++;
            if ($item['is_aligned']) $alignedCount++;
        }
        if ($item['is_working'] || $item['is_entrepreneur']) {
            if ($item['income_vs_ump'] === 'above') {
                $aboveUmp++;
                $incomeDenom++;
            } elseif ($item['income_vs_ump'] === 'below') {
                $belowUmp++;
                $incomeDenom++;
            }
        }
        if ($item['has_cert'] !== null) {
            $certDenom++;
            if ($item['has_cert']) $certCount++;
        }
        if ($item['relevansi'] !== null) {
            $relevansiValues[] = $item['relevansi'];
        }

        $m = $item['jurusan'] ?: 'Lainnya';
        if (!isset($byMajor[$m])) {
            $byMajor[$m] = ['responded' => 0, 'absorbed' => 0, 'working' => 0, 'studying' => 0, 'entrepreneur' => 0, 'aligned' => 0, 'aligned_denom' => 0, 'rel_sum' => 0, 'rel_cnt' => 0];
        }
        $byMajor[$m]['responded']++;
        if ($item['is_absorbed']) $byMajor[$m]['absorbed']++;
        if ($item['is_working']) $byMajor[$m]['working']++;
        if ($item['is_studying']) $byMajor[$m]['studying']++;
        if ($item['is_entrepreneur']) $byMajor[$m]['entrepreneur']++;
        if ($item['is_aligned'] !== null) {
            $byMajor[$m]['aligned_denom']++;
            if ($item['is_aligned']) $byMajor[$m]['aligned']++;
        }
        if ($item['relevansi'] !== null) {
            $byMajor[$m]['rel_sum'] += $item['relevansi'];
            $byMajor[$m]['rel_cnt']++;
        }

        $y = $item['tahun_lulus'] ?: 'Lainnya';
        if (!isset($byYear[$y])) {
            $byYear[$y] = ['responded' => 0, 'absorbed' => 0, 'working' => 0, 'studying' => 0, 'entrepreneur' => 0];
        }
        $byYear[$y]['responded']++;
        if ($item['is_absorbed']) $byYear[$y]['absorbed']++;
        if ($item['is_working']) $byYear[$y]['working']++;
        if ($item['is_studying']) $byYear[$y]['studying']++;
        if ($item['is_entrepreneur']) $byYear[$y]['entrepreneur']++;
    }

    $dudiCount = count($dudiSubmittedRows);
    $dudiDimAvgs = array_fill_keys(array_keys(TRACER_DUDI_DIMENSIONS), 0.0);
    $dudiTotalSum = 0.0;
    $rehireYes = 0;
    foreach ($dudiSubmittedRows as $dRow) {
        $dudiTotalSum += (float) ($dRow['skor_rata'] ?? 0);
        foreach (array_keys(TRACER_DUDI_DIMENSIONS) as $dimKey) {
            $dudiDimAvgs[$dimKey] += (float) ($dRow[$dimKey] ?? 0);
        }
        if (($dRow['minat_rekrut_lagi'] ?? '') === 'ya') {
            $rehireYes++;
        }
    }
    if ($dudiCount > 0) {
        foreach ($dudiDimAvgs as $dimKey => $sum) {
            $dudiDimAvgs[$dimKey] = round($sum / $dudiCount, 2);
        }
    }

    krsort($byYear);

    return [
        'ump_acuan' => $umpAcuan,
        'target_population' => $targetPopulation,
        'responded_count' => $responded,
        'not_responded_count' => $notResponded,
        'participation_rate' => $participationRate,
        'absorption_count' => $absorbed,
        'absorption_rate' => $responded > 0 ? round(($absorbed / $responded) * 100, 1) : 0.0,
        'working_count' => $working,
        'working_rate' => $responded > 0 ? round(($working / $responded) * 100, 1) : 0.0,
        'studying_count' => $studying,
        'studying_rate' => $responded > 0 ? round(($studying / $responded) * 100, 1) : 0.0,
        'entrepreneur_count' => $entrepreneur,
        'entrepreneur_rate' => $responded > 0 ? round(($entrepreneur / $responded) * 100, 1) : 0.0,
        'seeking_count' => $seeking,
        'other_count' => $other,
        'combo_counts' => $comboCounts,
        'avg_wait_months' => $waitValues ? round(array_sum($waitValues) / count($waitValues), 1) : null,
        'wait_denom' => count($waitValues),
        'aligned_count' => $alignedCount,
        'aligned_denom' => $alignedDenom,
        'aligned_rate' => $alignedDenom > 0 ? round(($alignedCount / $alignedDenom) * 100, 1) : 0.0,
        'above_ump_count' => $aboveUmp,
        'below_ump_count' => $belowUmp,
        'income_denom' => $incomeDenom,
        'above_ump_rate' => $incomeDenom > 0 ? round(($aboveUmp / $incomeDenom) * 100, 1) : 0.0,
        'cert_count' => $certCount,
        'cert_denom' => $certDenom,
        'cert_rate' => $certDenom > 0 ? round(($certCount / $certDenom) * 100, 1) : 0.0,
        'avg_relevansi' => $relevansiValues ? round(array_sum($relevansiValues) / count($relevansiValues), 2) : null,
        'dudi_submitted_count' => $dudiCount,
        'dudi_pending_count' => $dudiPendingCount,
        'dudi_avg_score' => $dudiCount > 0 ? round($dudiTotalSum / $dudiCount, 2) : null,
        'dudi_rehire_rate' => $dudiCount > 0 ? round(($rehireYes / $dudiCount) * 100, 1) : 0.0,
        'dudi_dim_avgs' => $dudiDimAvgs,
        'by_major' => $byMajor,
        'by_year' => $byYear,
    ];
}

function tracerEnsureDudiInvite(Database $db, int $responseId, int $formId, int $alumniId, ?string $companyName, ?string $supervisorName, ?string $supervisorRole, ?string $supervisorEmail): ?string {
    $existing = $db->selectOne('SELECT id, token, status FROM tracer_study_dudi_evaluations WHERE response_id = ?', [$responseId]);
    if ($existing) {
        if ($existing['status'] === 'pending') {
            $db->update(
                'UPDATE tracer_study_dudi_evaluations SET nama_perusahaan = ?, nama_penilai = ?, jabatan_penilai = ?, email_penilai = ? WHERE id = ?',
                [$companyName ?: null, $supervisorName ?: null, $supervisorRole ?: null, $supervisorEmail ?: null, $existing['id']]
            );
        }
        return (string) $existing['token'];
    }
    $token = bin2hex(random_bytes(32));
    $db->insert(
        'INSERT INTO tracer_study_dudi_evaluations (response_id, form_id, alumni_id, token, nama_perusahaan, nama_penilai, jabatan_penilai, email_penilai)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?)',
        [$responseId, $formId, $alumniId, $token, $companyName ?: null, $supervisorName ?: null, $supervisorRole ?: null, $supervisorEmail ?: null]
    );
    return $token;
}
