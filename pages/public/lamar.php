<?php
/**
 * =====================================================
 * HALAMAN FORM LAMARAN KERJA
 * Portal Alumni SMK Pasundan 2 Bandung
 * =====================================================
 */

require_once __DIR__ . '/../../config/database.php';
$db = db();

// Auth check (also enforced by router)
if (!isLoggedIn() || getUserRole() !== 'alumni') {
    setFlash('warning', 'Silakan login sebagai alumni terlebih dahulu.');
    header('Location: ' . base_url('/login'));
    exit;
}

$jobId = isset($_GET['id']) ? (int) $_GET['id'] : 0;
if ($jobId <= 0) {
    setFlash('error', 'Lowongan tidak valid.');
    header('Location: ' . base_url('/lowongan'));
    exit;
}

// Get job details
$job = $db->selectOne("
    SELECT l.*, p.nama_perusahaan
    FROM lowongan l
    LEFT JOIN perusahaan p ON l.perusahaan_id = p.id
    WHERE l.id = ? AND l.status = 'active' AND (l.deadline IS NULL OR l.deadline >= CURDATE())
", [$jobId]);

if (!$job) {
    setFlash('error', 'Lowongan tidak ditemukan atau sudah ditutup.');
    header('Location: ' . base_url('/lowongan'));
    exit;
}

// Check already applied
$alumni = getAlumniByUserId(getUserId());
if ($alumni) {
    $existing = $db->selectOne(
        "SELECT id FROM lamaran WHERE lowongan_id = ? AND alumni_id = ?",
        [$jobId, $alumni['id']]
    );
    if ($existing) {
        setFlash('warning', 'Anda sudah melamar posisi ini.');
        header('Location: ' . base_url('/lowongan/detail?id=' . $jobId));
        exit;
    }
}

$pageTitle = 'Lamar: ' . e($job['judul']);
$csrfToken = generateCsrfToken();
?>
<?php require_once __DIR__ . '/../../templates/header.php'; ?>

<section class="py-10 bg-gray-50 min-h-screen">
    <div class="max-w-2xl mx-auto px-4 sm:px-6">
        <!-- Back link -->
        <a href="<?= base_url('/lowongan/detail?id=' . $jobId) ?>" class="inline-flex items-center gap-2 text-sm text-gray-600 hover:text-primary mb-6">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/>
            </svg>
            Kembali ke Detail Lowongan
        </a>

        <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-8">
            <h1 class="text-2xl font-bold text-gray-900 mb-1">Lamar Lowongan</h1>
            <p class="text-gray-500 mb-6"><?= e($job['judul']) ?> — <?= e($job['nama_perusahaan'] ?? 'BKK SMK Pasundan 2 Bandung') ?></p>

            <?php $flash = getFlash(); ?>
            <?php if (!empty($flash)): ?>
                <div class="mb-4 p-4 rounded-xl <?= $flash['type'] === 'error' ? 'bg-rose-50 text-rose-700 border border-rose-200' : 'bg-emerald-50 text-emerald-700 border border-emerald-200' ?>">
                    <?= e($flash['message']) ?>
                </div>
            <?php endif; ?>

            <form method="POST" action="<?= base_url('/lamaran-action') ?>" enctype="multipart/form-data" class="space-y-5">
                <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                <input type="hidden" name="lowongan_id" value="<?= $jobId ?>">

                <div>
                    <label for="surat_lamaran" class="block text-sm font-semibold text-gray-700 mb-2">Surat Motivasi / Kata Pengantar</label>
                    <textarea id="surat_lamaran" name="surat_lamaran" rows="6" required maxlength="4000"
                              class="w-full px-4 py-3 border border-gray-200 rounded-xl text-sm focus:ring-2 focus:ring-primary/20 focus:border-primary transition-all"
                              placeholder="Ceritakan mengapa Anda tertarik dengan posisi ini dan apa yang membuat Anda cocok..."></textarea>
                </div>

                <div>
                    <label for="cv" class="block text-sm font-semibold text-gray-700 mb-2">Unggah CV (PDF, DOC, DOCX, maks. 2 MB) <span class="text-gray-400 font-normal">— Opsional</span></label>
                    <input type="file" id="cv" name="cv" accept=".pdf,.doc,.docx"
                           class="w-full text-sm text-gray-600 file:mr-4 file:py-2 file:px-4 file:rounded-lg file:border-0 file:text-sm file:font-semibold file:bg-primary/10 file:text-primary hover:file:bg-primary/20 transition-all">
                </div>

                <button type="submit"
                        class="w-full py-3 px-6 bg-primary hover:bg-primary/90 text-white font-bold rounded-xl transition-colors shadow-sm">
                    Kirim Lamaran
                </button>
            </form>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/../../templates/footer.php'; ?>
