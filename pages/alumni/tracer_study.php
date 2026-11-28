<?php
/**
 * =====================================================
 * KUESIONER TRACER STUDY ALUMNI
 * Portal Alumni SMK Pasundan 2 Bandung
 * Modern Tailwind CSS & Responsive Multi-Step Form
 * =====================================================
 */

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../config/session.php';
require_once __DIR__ . '/../../config/csrf.php';
require_once __DIR__ . '/../../lib/functions.php';
require_once __DIR__ . '/../../lib/auth.php';

// Auth validation
if (!isLoggedIn()) {
    setFlash('warning', 'Silakan login terlebih dahulu.');
    redirect('/login');
}

$userId = getUserId();
$userName = getUserName();
$db = db();

// Get alumni
$alumni = getAlumniByUserId($userId);
if (!$alumni) {
    setFlash('error', 'Profil alumni tidak ditemukan.');
    redirect('/');
}

// Get active tracer study form
$activeForm = $db->selectOne("SELECT * FROM tracer_study_forms WHERE status = 'active' ORDER BY id DESC LIMIT 1");
if (!$activeForm) {
    // Fallback if none active
    $activeForm = ['id' => 1, 'tahun_ajaran' => date('Y') . '/' . (date('Y') + 1), 'judul' => 'Tracer Study Alumni'];
}

// Check existing submission
$existingResponse = $db->selectOne(
    "SELECT * FROM tracer_study_responses WHERE alumni_id = ? AND form_id = ?",
    [$alumni['id'], $activeForm['id']]
);
$isSubmitted = !empty($existingResponse);
$savedData = $isSubmitted ? json_decode($existingResponse['response_data'], true) : [];

$errors = [];

// Handle Form Submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
        setFlash('error', 'Token keamanan tidak valid. Silakan refresh halaman.');
        redirect('/alumni/tracer-study');
    }

    $status_utama = trim($_POST['status_utama'] ?? '');
    $waktu_tunggu = trim($_POST['waktu_tunggu'] ?? '< 1 bulan');
    $kesesuaian = trim($_POST['kesesuaian_jurusan'] ?? 'Sesuai');
    $relevansi = (int)($_POST['relevansi_kompetensi'] ?? 4);
    $saran_kurikulum = trim($_POST['saran_kurikulum'] ?? '');
    $testimoni = trim($_POST['testimoni'] ?? '');

    // Conditional Fields
    $nama_perusahaan = trim($_POST['nama_perusahaan'] ?? '');
    $posisi = trim($_POST['posisi'] ?? '');
    $gaji_range = trim($_POST['gaji_range'] ?? '');
    $alamat_perusahaan = trim($_POST['alamat_perusahaan'] ?? '');

    $nama_pt = trim($_POST['nama_pt'] ?? '');
    $jurusan_pt = trim($_POST['jurusan_pt'] ?? '');
    $jenjang = trim($_POST['jenjang'] ?? '');

    $nama_usaha = trim($_POST['nama_usaha'] ?? '');
    $bidang_usaha = trim($_POST['bidang_usaha'] ?? '');
    $omset = trim($_POST['omset'] ?? '');

    if (empty($status_utama)) {
        $errors[] = 'Silakan pilih status karir / aktivitas Anda saat ini.';
    }

    if (empty($errors)) {
        // Compile JSON response data
        $responseData = [
            'tahun_ajaran' => $activeForm['tahun_ajaran'],
            'status_utama' => $status_utama,
            'waktu_tunggu' => $waktu_tunggu,
            'kesesuaian_jurusan' => $kesesuaian,
            'relevansi_kompetensi' => $relevansi,
            'saran_kurikulum' => $saran_kurikulum,
            'testimoni' => $testimoni,
            'nama_perusahaan' => $nama_perusahaan,
            'posisi' => $posisi,
            'gaji_range' => $gaji_range,
            'alamat_perusahaan' => $alamat_perusahaan,
            'nama_pt' => $nama_pt,
            'jurusan_pt' => $jurusan_pt,
            'jenjang' => $jenjang,
            'nama_usaha' => $nama_usaha,
            'bidang_usaha' => $bidang_usaha,
            'omset' => $omset,
            'submitted_at' => date('Y-m-d H:i:s')
        ];

        $jsonPayload = json_encode($responseData, JSON_UNESCAPED_UNICODE);

        if ($isSubmitted) {
            $db->update(
                "UPDATE tracer_study_responses SET response_data = ?, submitted_at = NOW() WHERE alumni_id = ? AND form_id = ?",
                [$jsonPayload, $alumni['id'], $activeForm['id']]
            );
        } else {
            $db->insert(
                "INSERT INTO tracer_study_responses (alumni_id, form_id, response_data, submitted_at) VALUES (?, ?, ?, NOW())",
                [$alumni['id'], $activeForm['id'], $jsonPayload]
            );
        }

        // Synchronize with alumni table
        $db->update("
            UPDATE alumni SET
                status_utama = ?,
                nama_perusahaan = ?,
                posisi = ?,
                gaji_range = ?,
                alamat_perusahaan = ?,
                nama_pt = ?,
                jurusan_pt = ?,
                jenjang = ?,
                nama_usaha = ?,
                bidang_usaha = ?,
                omset = ?,
                relevansi_kompetensi = ?,
                testimoni = ?,
                updated_at = NOW()
            WHERE id = ?
        ", [
            $status_utama,
            $nama_perusahaan ?: null,
            $posisi ?: null,
            $gaji_range ?: null,
            $alamat_perusahaan ?: null,
            $nama_pt ?: null,
            $jurusan_pt ?: null,
            $jenjang ?: null,
            $nama_usaha ?: null,
            $bidang_usaha ?: null,
            $omset ?: null,
            $relevansi,
            $testimoni ?: null,
            $alumni['id']
        ]);

        logActivity($userId, 'Isi Tracer Study', "Form {$activeForm['tahun_ajaran']}: Status {$status_utama}");
        setFlash('success', 'Terima kasih! Respon Tracer Study Anda telah berhasil disimpan dan disinkronkan ke sistem.');
        redirect('/alumni/tracer-study');
    }
}

// Initial status for Alpine model
$currentStatus = $savedData['status_utama'] ?? $alumni['status_utama'] ?? '';
$csrfToken = generateCsrfToken();
$pageTitle = 'Tracer Study Alumni';
$pageSubtitle = 'Form pelacakan jejak karir dan evaluasi kurikulum alumni SMK Pasundan 2 Bandung';
?>
<!DOCTYPE html>
<html lang="id" class="h-full bg-slate-50">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle) ?> - Portal Alumni SMK Pasundan 2 Bandung</title>

    <!-- Tailwind CSS CDN -->
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        primary: {
                            50: '#eff6ff', 100: '#dbeafe', 200: '#bfdbfe', 300: '#93c5fd',
                            400: '#60a5fa', 500: '#3b82f6', 600: '#2563eb', 700: '#1d4ed8',
                            800: '#1e40af', 900: '#1e3a8a', 950: '#172554',
                        }
                    },
                    fontFamily: {
                        sans: ['Plus Jakarta Sans', 'Inter', 'sans-serif'],
                    }
                }
            }
        }
    </script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= base_url('/assets/css/style.css') ?>">
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
</head>
<body class="font-sans antialiased text-slate-800 bg-slate-50/60">

<?php require_once __DIR__ . '/../../templates/sidebar.php'; ?>

<!-- Content Area Inside Sidebar Container -->
<div class="max-w-3xl space-y-8" x-data="{ status: '<?= e($currentStatus) ?>' }">

    <!-- Active Form Banner -->
    <div class="bg-gradient-to-r from-primary-900 via-primary-800 to-slate-900 rounded-3xl p-6 sm:p-7 text-white shadow-lg border border-primary-800">
        <div class="flex items-start justify-between gap-4">
            <div>
                <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-emerald-500/20 text-emerald-300 border border-emerald-400/30 text-xs font-semibold mb-2">
                    <span class="w-2 h-2 rounded-full bg-emerald-400 animate-ping"></span>
                    Kuesioner Aktif Tahun Ajaran <?= e($activeForm['tahun_ajaran']) ?>
                </div>
                <h2 class="text-xl sm:text-2xl font-black text-white">
                    <?= e($activeForm['judul'] ?? 'Tracer Study SMK Pasundan 2') ?>
                </h2>
                <p class="text-xs sm:text-sm text-slate-300 mt-1 max-w-xl leading-relaxed">
                    Data yang Anda berikan dilindungi kerahasiaannya dan digunakan semata-mata untuk peningkatan mutu pendidikan, kurikulum kejuruan, dan akreditasi sekolah.
                </p>
            </div>
            <?php if ($isSubmitted): ?>
                <div class="hidden sm:flex flex-col items-center justify-center p-3 rounded-2xl bg-emerald-500/20 border border-emerald-400/30 text-emerald-300 flex-shrink-0">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                    </svg>
                    <span class="text-[10px] font-bold uppercase mt-1">Sudah Diisi</span>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Submission Status Banner if Already Submitted -->
    <?php if ($isSubmitted): ?>
        <div class="bg-emerald-50 border border-emerald-200/80 rounded-3xl p-5 flex items-center justify-between shadow-xs">
            <div class="flex items-center gap-3.5">
                <div class="w-10 h-10 rounded-xl bg-emerald-600 text-white flex items-center justify-center flex-shrink-0 shadow-sm">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                </div>
                <div>
                    <h4 class="font-bold text-sm text-slate-900">Anda telah berpartisipasi dalam Tracer Study ini</h4>
                    <p class="text-xs text-slate-500">Terakhir dikirim pada: <?= format_datetime($existingResponse['submitted_at']) ?>. Anda tetap dapat memperbarui respon jika ada perubahan karir.</p>
                </div>
            </div>
        </div>
    <?php endif; ?>

    <!-- Errors Alert -->
    <?php if (!empty($errors)): ?>
        <div class="bg-rose-50 border border-rose-200 text-rose-700 rounded-2xl p-4 shadow-xs">
            <ul class="list-disc list-inside text-xs space-y-1">
                <?php foreach ($errors as $err): ?>
                    <li><?= e($err) ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <!-- TRACER STUDY QUESTIONNAIRE FORM -->
    <div class="bg-white rounded-3xl p-7 sm:p-9 border border-slate-200/90 shadow-xs">
        <form method="POST" action="" class="space-y-8">
            <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">

            <!-- BAGIAN 1: STATUS UTAMA -->
            <div class="space-y-4">
                <div class="flex items-center gap-3">
                    <span class="w-7 h-7 rounded-xl bg-primary-100 text-primary-700 flex items-center justify-center font-black text-xs">1</span>
                    <h3 class="text-base font-bold text-slate-900">Apa status atau aktivitas utama Anda saat ini?</h3>
                </div>

                <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 pt-1">
                    <label class="flex flex-col items-center p-4 rounded-2xl border-2 cursor-pointer transition-all text-center"
                           :class="status === 'bekerja' ? 'border-emerald-500 bg-emerald-50/50 shadow-xs' : 'border-slate-200 hover:border-slate-300 bg-white'">
                        <input type="radio" name="status_utama" value="bekerja" x-model="status" class="sr-only">
                        <span class="text-2xl mb-1">💼</span>
                        <span class="text-xs font-bold text-slate-900">Bekerja</span>
                    </label>

                    <label class="flex flex-col items-center p-4 rounded-2xl border-2 cursor-pointer transition-all text-center"
                           :class="status === 'kuliah' ? 'border-blue-500 bg-blue-50/50 shadow-xs' : 'border-slate-200 hover:border-slate-300 bg-white'">
                        <input type="radio" name="status_utama" value="kuliah" x-model="status" class="sr-only">
                        <span class="text-2xl mb-1">🎓</span>
                        <span class="text-xs font-bold text-slate-900">Kuliah</span>
                    </label>

                    <label class="flex flex-col items-center p-4 rounded-2xl border-2 cursor-pointer transition-all text-center"
                           :class="status === 'wirausaha' ? 'border-purple-500 bg-purple-50/50 shadow-xs' : 'border-slate-200 hover:border-slate-300 bg-white'">
                        <input type="radio" name="status_utama" value="wirausaha" x-model="status" class="sr-only">
                        <span class="text-2xl mb-1">🚀</span>
                        <span class="text-xs font-bold text-slate-900">Wirausaha</span>
                    </label>

                    <label class="flex flex-col items-center p-4 rounded-2xl border-2 cursor-pointer transition-all text-center"
                           :class="status === 'mencari_kerja' ? 'border-amber-500 bg-amber-50/50 shadow-xs' : 'border-slate-200 hover:border-slate-300 bg-white'">
                        <input type="radio" name="status_utama" value="mencari_kerja" x-model="status" class="sr-only">
                        <span class="text-2xl mb-1">🔍</span>
                        <span class="text-xs font-bold text-slate-900">Mencari Kerja</span>
                    </label>
                </div>
            </div>

            <!-- BAGIAN 2: RINCIAN AKTIVITAS KONDISIONAL -->
            <div x-show="status === 'bekerja'" class="p-5 rounded-2xl bg-emerald-50/40 border border-emerald-100 space-y-4">
                <h4 class="text-xs font-bold uppercase tracking-wider text-emerald-800">Detail Tempat Kerja</h4>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Nama Perusahaan / Kantor</label>
                        <input type="text" name="nama_perusahaan" value="<?= e($savedData['nama_perusahaan'] ?? $alumni['nama_perusahaan'] ?? '') ?>" placeholder="PT..."
                               class="w-full px-3.5 py-2 text-sm bg-white border border-slate-200 rounded-xl focus:ring-1 focus:ring-emerald-600">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Posisi / Jabatan</label>
                        <input type="text" name="posisi" value="<?= e($savedData['posisi'] ?? $alumni['posisi'] ?? '') ?>" placeholder="Staff..."
                               class="w-full px-3.5 py-2 text-sm bg-white border border-slate-200 rounded-xl focus:ring-1 focus:ring-emerald-600">
                    </div>
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Rentang Gaji Saat Ini</label>
                        <select name="gaji_range" class="w-full px-3.5 py-2 text-sm bg-white border border-slate-200 rounded-xl text-slate-700">
                            <option value="">Pilih Rentang Gaji</option>
                            <option value="< Rp 2.500.000" <?= (($savedData['gaji_range'] ?? $alumni['gaji_range'] ?? '') === '< Rp 2.500.000') ? 'selected' : '' ?>>&lt; Rp 2.500.000</option>
                            <option value="Rp 2.500.000 - Rp 4.000.000" <?= (($savedData['gaji_range'] ?? $alumni['gaji_range'] ?? '') === 'Rp 2.500.000 - Rp 4.000.000') ? 'selected' : '' ?>>Rp 2.500.000 - Rp 4.000.000</option>
                            <option value="Rp 4.000.000 - Rp 7.000.000" <?= (($savedData['gaji_range'] ?? $alumni['gaji_range'] ?? '') === 'Rp 4.000.000 - Rp 7.000.000') ? 'selected' : '' ?>>Rp 4.000.000 - Rp 7.000.000</option>
                            <option value="> Rp 7.000.000" <?= (($savedData['gaji_range'] ?? $alumni['gaji_range'] ?? '') === '> Rp 7.000.000') ? 'selected' : '' ?>>&gt; Rp 7.000.000</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Kota Tempat Bekerja</label>
                        <input type="text" name="alamat_perusahaan" value="<?= e($savedData['alamat_perusahaan'] ?? $alumni['alamat_perusahaan'] ?? '') ?>" placeholder="Bandung, Jakarta..."
                               class="w-full px-3.5 py-2 text-sm bg-white border border-slate-200 rounded-xl">
                    </div>
                </div>
            </div>

            <div x-show="status === 'kuliah'" x-cloak class="p-5 rounded-2xl bg-blue-50/40 border border-blue-100 space-y-4">
                <h4 class="text-xs font-bold uppercase tracking-wider text-blue-800">Detail Perguruan Tinggi</h4>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Nama Perguruan Tinggi / Kampus</label>
                        <input type="text" name="nama_pt" value="<?= e($savedData['nama_pt'] ?? $alumni['nama_pt'] ?? '') ?>" placeholder="Universitas..."
                               class="w-full px-3.5 py-2 text-sm bg-white border border-slate-200 rounded-xl focus:ring-1 focus:ring-blue-600">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Program Studi / Jurusan PT</label>
                        <input type="text" name="jurusan_pt" value="<?= e($savedData['jurusan_pt'] ?? $alumni['jurusan_pt'] ?? '') ?>" placeholder="Sistem Informasi..."
                               class="w-full px-3.5 py-2 text-sm bg-white border border-slate-200 rounded-xl focus:ring-1 focus:ring-blue-600">
                    </div>
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Jenjang Pendidikan</label>
                    <select name="jenjang" class="w-full sm:w-64 px-3.5 py-2 text-sm bg-white border border-slate-200 rounded-xl text-slate-700">
                        <option value="S1" <?= (($savedData['jenjang'] ?? $alumni['jenjang'] ?? '') === 'S1') ? 'selected' : '' ?>>S1 (Sarjana)</option>
                        <option value="D4" <?= (($savedData['jenjang'] ?? $alumni['jenjang'] ?? '') === 'D4') ? 'selected' : '' ?>>D4 (Sarjana Terapan)</option>
                        <option value="D3" <?= (($savedData['jenjang'] ?? $alumni['jenjang'] ?? '') === 'D3') ? 'selected' : '' ?>>D3 (Diploma)</option>
                    </select>
                </div>
            </div>

            <div x-show="status === 'wirausaha'" x-cloak class="p-5 rounded-2xl bg-purple-50/40 border border-purple-100 space-y-4">
                <h4 class="text-xs font-bold uppercase tracking-wider text-purple-800">Detail Bisnis / Usaha</h4>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Nama Usaha / Brand</label>
                        <input type="text" name="nama_usaha" value="<?= e($savedData['nama_usaha'] ?? $alumni['nama_usaha'] ?? '') ?>" placeholder="Brand..."
                               class="w-full px-3.5 py-2 text-sm bg-white border border-slate-200 rounded-xl focus:ring-1 focus:ring-purple-600">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Bidang Usaha</label>
                        <input type="text" name="bidang_usaha" value="<?= e($savedData['bidang_usaha'] ?? $alumni['bidang_usaha'] ?? '') ?>" placeholder="Kuliner, IT, dll."
                               class="w-full px-3.5 py-2 text-sm bg-white border border-slate-200 rounded-xl focus:ring-1 focus:ring-purple-600">
                    </div>
                </div>
            </div>

            <!-- BAGIAN 3: WAKTU TUNGGU & KESESUAIAN -->
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-5 pt-2">
                <div>
                    <div class="flex items-center gap-2 mb-2">
                        <span class="w-6 h-6 rounded-lg bg-primary-100 text-primary-700 flex items-center justify-center font-bold text-xs">2</span>
                        <label class="block text-xs font-bold text-slate-800">Waktu tunggu mendapatkan pekerjaan/usaha pertama setelah lulus:</label>
                    </div>
                    <select name="waktu_tunggu" class="w-full px-3.5 py-2.5 text-sm bg-slate-50 border border-slate-200 rounded-xl text-slate-700">
                        <?php 
                        $optsWT = ['Langsung bekerja sebelum lulus', '< 1 bulan', '1 - 3 bulan', '3 - 6 bulan', '> 6 bulan'];
                        $curWT = $savedData['waktu_tunggu'] ?? '< 1 bulan';
                        foreach ($optsWT as $o):
                        ?>
                            <option value="<?= e($o) ?>" <?= $curWT === $o ? 'selected' : '' ?>><?= e($o) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div>
                    <div class="flex items-center gap-2 mb-2">
                        <span class="w-6 h-6 rounded-lg bg-primary-100 text-primary-700 flex items-center justify-center font-bold text-xs">3</span>
                        <label class="block text-xs font-bold text-slate-800">Kesesuaian bidang pekerjaan dengan jurusan SMK:</label>
                    </div>
                    <select name="kesesuaian_jurusan" class="w-full px-3.5 py-2.5 text-sm bg-slate-50 border border-slate-200 rounded-xl text-slate-700">
                        <?php 
                        $optsK = ['Sangat Sesuai', 'Cukup Sesuai', 'Kurang Sesuai', 'Tidak Sesuai / Lintas Bidang'];
                        $curK = $savedData['kesesuaian_jurusan'] ?? 'Sangat Sesuai';
                        foreach ($optsK as $k):
                        ?>
                            <option value="<?= e($k) ?>" <?= $curK === $k ? 'selected' : '' ?>><?= e($k) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <!-- BAGIAN 4: RATING RELEVANSI KURIKULUM -->
            <div class="space-y-2 pt-2">
                <div class="flex items-center gap-2">
                    <span class="w-6 h-6 rounded-lg bg-primary-100 text-primary-700 flex items-center justify-center font-bold text-xs">4</span>
                    <label class="block text-xs font-bold text-slate-800">Tingkat relevansi keterampilan dari sekolah dengan kebutuhan dunia kerja:</label>
                </div>
                <div class="p-4 bg-slate-50 rounded-2xl border border-slate-100 flex items-center justify-around sm:justify-start sm:gap-8">
                    <?php 
                    $curRel = (int)($savedData['relevansi_kompetensi'] ?? $alumni['relevansi_kompetensi'] ?? 4);
                    for ($r = 1; $r <= 5; $r++): 
                    ?>
                        <label class="flex items-center gap-2 cursor-pointer text-xs font-bold text-slate-700">
                            <input type="radio" name="relevansi_kompetensi" value="<?= $r ?>" <?= $curRel === $r ? 'checked' : '' ?> class="text-primary-600 focus:ring-primary-500">
                            <span><?= $r ?> ⭐</span>
                        </label>
                    <?php endfor; ?>
                </div>
            </div>

            <!-- BAGIAN 5: SARAN & TESTIMONI -->
            <div class="space-y-4 pt-2">
                <div>
                    <div class="flex items-center gap-2 mb-2">
                        <span class="w-6 h-6 rounded-lg bg-primary-100 text-primary-700 flex items-center justify-center font-bold text-xs">5</span>
                        <label class="block text-xs font-bold text-slate-800">Saran pengembangan kurikulum atau keahlian tambahan yang perlu diajarkan di sekolah:</label>
                    </div>
                    <textarea name="saran_kurikulum" rows="2" placeholder="Contoh: Perbanyak praktek cloud computing, sertifikasi industri, bahasa inggris kerja..."
                              class="w-full px-4 py-2.5 text-sm bg-slate-50 border border-slate-200 rounded-xl focus:ring-2 focus:ring-primary-500/20 focus:border-primary-600 focus:bg-white transition-all"><?= e($savedData['saran_kurikulum'] ?? '') ?></textarea>
                </div>

                <div>
                    <div class="flex items-center gap-2 mb-2">
                        <span class="w-6 h-6 rounded-lg bg-primary-100 text-primary-700 flex items-center justify-center font-bold text-xs">6</span>
                        <label class="block text-xs font-bold text-slate-800">Pesan dan testimoni untuk almamater SMK Pasundan 2 Bandung:</label>
                    </div>
                    <textarea name="testimoni" rows="2" placeholder="Tuliskan testimoni atau motivasi untuk adik-adik kelas Anda..."
                              class="w-full px-4 py-2.5 text-sm bg-slate-50 border border-slate-200 rounded-xl focus:ring-2 focus:ring-primary-500/20 focus:border-primary-600 focus:bg-white transition-all"><?= e($savedData['testimoni'] ?? $alumni['testimoni'] ?? '') ?></textarea>
                </div>
            </div>

            <!-- SUBMIT BUTTON -->
            <div class="pt-4 border-t border-slate-100 flex items-center justify-between">
                <span class="text-xs text-slate-400">Data Anda tersimpan secara aman</span>
                <button type="submit" class="px-7 py-3 bg-primary-600 hover:bg-primary-700 text-white font-bold text-xs rounded-xl shadow-md shadow-primary-600/25 transition-all flex items-center gap-2">
                    <span><?= $isSubmitted ? 'Perbarui Jawaban Kuesioner' : 'Kirim Respon Tracer Study' ?></span>
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3"/>
                    </svg>
                </button>
            </div>
        </form>
    </div>

</div>

<?php require_once __DIR__ . '/../../templates/footer_sidebar.php'; ?>

</body>
</html>
