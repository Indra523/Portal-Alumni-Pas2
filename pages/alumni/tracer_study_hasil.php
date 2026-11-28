<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/session.php';
require_once __DIR__ . '/../../lib/functions.php';
require_once __DIR__ . '/../../lib/auth.php';

requireRole('alumni');

$db = db();
$userId = getUserId();

// Get alumni data
$alumni = getUserProfile($userId, 'alumni');

// Get tracer study response
$tracerStudy = $db->selectOne(
    "SELECT * FROM tracer_study_responses WHERE alumni_id = ?",
    [$alumni['id'] ?? 0]
);

if (!$tracerStudy) {
    setFlash('error', 'Anda belum mengisi tracer study.');
    header('Location: ' . base_url('pages/alumni/tracer_study.php'));
    exit;
}

$tracerResponse = json_decode($tracerStudy['response_data'], true);

$statusLabels = [
    'bekerja' => 'Bekerja',
    'kuliah' => 'Kuliah',
    'wirausaha' => 'Wirausaha'
];

$ratingLabels = [
    1 => 'Sangat Tidak Relevan',
    2 => 'Tidak Relevan',
    3 => 'Netral / Cukup',
    4 => 'Relevan',
    5 => 'Sangat Relevan'
];

$pageTitle = 'Hasil Tracer Study';
$pageSubtitle = 'Tinjau kembali data penelusuran alumni yang telah Anda isi.';
$isDashboard = true;

require_once __DIR__ . '/../../templates/header.php';
require_once __DIR__ . '/../../templates/sidebar.php';
?>

<!-- Action buttons -->
<div class="flex items-center justify-between mb-6 no-print">
    <h2 class="text-2xl font-bold text-gray-800">Hasil Kuesioner</h2>
    <div class="flex items-center gap-3">
        <a href="<?= base_url('pages/alumni/tracer_study.php') ?>" class="px-4 py-2 bg-yellow-500 hover:bg-yellow-600 text-white rounded-lg text-sm font-semibold transition">
            Edit Data
        </a>
        <button onclick="window.print()" class="px-4 py-2 bg-gray-600 hover:bg-gray-700 text-white rounded-lg text-sm font-semibold transition flex items-center gap-2">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/>
            </svg>
            Cetak
        </button>
    </div>
</div>

<!-- Main Details -->
<div class="space-y-6">
    <!-- Summary Card -->
    <div class="bg-white p-6 rounded-xl shadow-sm border border-gray-100 grid grid-cols-1 md:grid-cols-3 gap-6">
        <div>
            <label class="text-xs text-gray-400 font-semibold uppercase">Nama Alumni</label>
            <p class="font-bold text-gray-900 mt-0.5"><?= e($alumni['nama_lengkap'] ?? '-') ?></p>
        </div>
        <div>
            <label class="text-xs text-gray-400 font-semibold uppercase">Tahun Lulus</label>
            <p class="font-bold text-gray-900 mt-0.5"><?= e($alumni['tahun_lulus'] ?? '-') ?></p>
        </div>
        <div>
            <label class="text-xs text-gray-400 font-semibold uppercase">Jurusan</label>
            <p class="font-bold text-gray-900 mt-0.5"><?= e($alumni['jurusan'] ?? '-') ?></p>
        </div>
    </div>

    <!-- Status Utama -->
    <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
        <div class="px-6 py-4 bg-indigo-50 border-b border-indigo-100 flex items-center justify-between">
            <h4 class="font-bold text-indigo-900 text-sm">Status Utama Saat Ini</h4>
            <?= statusBadge($tracerResponse['status_utama']) ?>
        </div>
        <div class="p-6">
            <p class="text-gray-800 font-medium text-lg">
                Saat ini saya berstatus <strong class="text-indigo-600"><?= $statusLabels[$tracerResponse['status_utama']] ?? ucfirst($tracerResponse['status_utama']) ?></strong>.
            </p>
        </div>
    </div>

    <!-- Bekerja Details -->
    <?php if ($tracerResponse['status_utama'] === 'bekerja'): ?>
        <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
            <div class="px-6 py-4 bg-gray-50 border-b border-gray-100">
                <h4 class="font-bold text-gray-800 text-sm">Detail Pekerjaan</h4>
            </div>
            <div class="p-6 grid grid-cols-1 md:grid-cols-2 gap-6">
                <div>
                    <label class="text-xs text-gray-400 font-semibold uppercase">Nama Perusahaan</label>
                    <p class="font-semibold text-gray-850 mt-0.5"><?= e($tracerResponse['nama_perusahaan'] ?? '-') ?></p>
                </div>
                <div>
                    <label class="text-xs text-gray-400 font-semibold uppercase">Posisi / Jabatan</label>
                    <p class="font-semibold text-gray-850 mt-0.5"><?= e($tracerResponse['posisi'] ?? '-') ?></p>
                </div>
                <div>
                    <label class="text-xs text-gray-400 font-semibold uppercase">Rentang Gaji</label>
                    <p class="font-semibold text-gray-850 mt-0.5"><?= e($tracerResponse['gaji_range'] ?? '-') ?></p>
                </div>
                <div>
                    <label class="text-xs text-gray-400 font-semibold uppercase">Alamat Perusahaan</label>
                    <p class="font-semibold text-gray-850 mt-0.5"><?= e($tracerResponse['alamat_perusahaan'] ?? '-') ?></p>
                </div>
            </div>
        </div>
    <?php endif; ?>

    <!-- Kuliah Details -->
    <?php if ($tracerResponse['status_utama'] === 'kuliah'): ?>
        <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
            <div class="px-6 py-4 bg-gray-50 border-b border-gray-100">
                <h4 class="font-bold text-gray-800 text-sm">Detail Pendidikan Tinggi</h4>
            </div>
            <div class="p-6 grid grid-cols-1 md:grid-cols-2 gap-6">
                <div>
                    <label class="text-xs text-gray-400 font-semibold uppercase">Nama Perguruan Tinggi</label>
                    <p class="font-semibold text-gray-850 mt-0.5"><?= e($tracerResponse['nama_pt'] ?? '-') ?></p>
                </div>
                <div>
                    <label class="text-xs text-gray-400 font-semibold uppercase">Program Studi / Jurusan</label>
                    <p class="font-semibold text-gray-850 mt-0.5"><?= e($tracerResponse['jurusan_pt'] ?? '-') ?></p>
                </div>
                <div>
                    <label class="text-xs text-gray-400 font-semibold uppercase">Jenjang</label>
                    <p class="font-semibold text-gray-850 mt-0.5"><?= e($tracerResponse['jenjang'] ?? '-') ?></p>
                </div>
            </div>
        </div>
    <?php endif; ?>

    <!-- Wirausaha Details -->
    <?php if ($tracerResponse['status_utama'] === 'wirausaha'): ?>
        <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
            <div class="px-6 py-4 bg-gray-50 border-b border-gray-100">
                <h4 class="font-bold text-gray-800 text-sm">Detail Usaha</h4>
            </div>
            <div class="p-6 grid grid-cols-1 md:grid-cols-2 gap-6">
                <div>
                    <label class="text-xs text-gray-400 font-semibold uppercase">Nama Usaha</label>
                    <p class="font-semibold text-gray-850 mt-0.5"><?= e($tracerResponse['nama_usaha'] ?? '-') ?></p>
                </div>
                <div>
                    <label class="text-xs text-gray-400 font-semibold uppercase">Bidang Usaha</label>
                    <p class="font-semibold text-gray-850 mt-0.5"><?= e($tracerResponse['bidang_usaha'] ?? '-') ?></p>
                </div>
                <div>
                    <label class="text-xs text-gray-400 font-semibold uppercase">Rentang Omset</label>
                    <p class="font-semibold text-gray-850 mt-0.5"><?= e($tracerResponse['omset'] ?? '-') ?></p>
                </div>
            </div>
        </div>
    <?php endif; ?>

    <!-- Evaluasi & Testimoni -->
    <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6 space-y-6">
        <div>
            <h4 class="font-bold text-gray-850 text-sm mb-2">Evaluasi Relevansi Kompetensi</h4>
            <div class="flex items-center gap-1 text-2xl text-yellow-400 mb-1">
                <?php for ($i = 1; $i <= 5; $i++): ?>
                    <span><?= $i <= ($tracerResponse['relevansi_kompetensi'] ?? 0) ? '★' : '☆' ?></span>
                <?php endfor; ?>
            </div>
            <p class="text-sm font-semibold text-gray-900"><?= $ratingLabels[$tracerResponse['relevansi_kompetensi']] ?? '-' ?></p>
        </div>

        <?php if (!empty($tracerResponse['testimoni'])): ?>
            <div class="border-t border-gray-100 pt-4">
                <h4 class="font-bold text-gray-850 text-sm mb-2">Testimoni / Masukan untuk Sekolah</h4>
                <div class="p-4 bg-gray-50 rounded-lg text-gray-700 text-sm italic border border-gray-100">
                    "<?= nl2br(e($tracerResponse['testimoni'])) ?>"
                </div>
            </div>
        <?php endif; ?>
    </div>

    <!-- Timestamp info -->
    <div class="text-center text-xs text-gray-400 pt-4">
        Diserahkan pada: <?= format_datetime($tracerStudy['submitted_at']) ?>
    </div>
</div>

<?php
require_once __DIR__ . '/../../templates/footer_sidebar.php';
require_once __DIR__ . '/../../templates/footer.php';
?>
