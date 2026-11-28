<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/session.php';
require_once __DIR__ . '/../../lib/functions.php';
require_once __DIR__ . '/../../lib/auth.php';

requireRole('admin');

$db = db();

// Handle POST actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrfVerify();

    $action = $_POST['action'] ?? '';

    if ($action === 'activate') {
        $id = (int)($_POST['id'] ?? 0);
        $db->update("UPDATE tracer_study_forms SET is_active = 0");
        $db->update("UPDATE tracer_study_forms SET is_active = 1 WHERE id = ?", [$id]);
        logActivity(getUserId(), 'activate_form', "Activated tracer study form ID: $id");
        setFlash('success', 'Form tracer study berhasil diaktifkan');
        header('Location: tracer_study.php');
        exit;
    }

    if ($action === 'deactivate') {
        $id = (int)($_POST['id'] ?? 0);
        $db->update("UPDATE tracer_study_forms SET is_active = 0 WHERE id = ?", [$id]);
        logActivity(getUserId(), 'deactivate_form', "Deactivated tracer study form ID: $id");
        setFlash('success', 'Form tracer study berhasil dinonaktifkan');
        header('Location: tracer_study.php');
        exit;
    }

    if ($action === 'create_form') {
        $tahun = (int)($_POST['tahun'] ?? date('Y'));
        $is_active = isset($_POST['is_active']) ? 1 : 0;

        if ($is_active) {
            $db->update("UPDATE tracer_study_forms SET is_active = 0");
        }

        $db->insert("INSERT INTO tracer_study_forms (tahun, is_active, created_at) VALUES (?, ?, NOW())", [$tahun, $is_active]);
        logActivity(getUserId(), 'create_form', "Created tracer study form for year: $tahun");
        setFlash('success', 'Form tracer study berhasil dibuat');
        header('Location: tracer_study.php');
        exit;
    }
}

// Get year filter
$tahunFilter = $_GET['tahun'] ?? date('Y');

// Get active form
$activeForm = $db->selectOne("SELECT * FROM tracer_study_forms WHERE is_active = 1");

// Get all forms
$forms = $db->select("SELECT * FROM tracer_study_forms ORDER BY tahun DESC");

// Stats by status
$statsByStatus = $db->select("SELECT a.status_utama, COUNT(*) as total FROM tracer_study_responses r JOIN alumni a ON r.alumni_id = a.id WHERE YEAR(r.submitted_at) = ? GROUP BY a.status_utama", [$tahunFilter]);

// Total responses
$totalResponses = $db->count("SELECT COUNT(*) FROM tracer_study_responses WHERE YEAR(submitted_at) = ?", [$tahunFilter]);

// Get responses list with pagination
$page = max(1, (int)($_GET['page'] ?? 1));
$perPage = 20;
$offset = ($page - 1) * $perPage;

$responses = $db->select("SELECT tsr.*, a.nama_lengkap as alumni_nama, a.jurusan, a.tahun_lulus
    FROM tracer_study_responses tsr
    LEFT JOIN alumni a ON tsr.alumni_id = a.id
    WHERE YEAR(tsr.submitted_at) = ?
    ORDER BY tsr.submitted_at DESC
    LIMIT $perPage OFFSET $offset", [$tahunFilter]);

$totalResponsesPage = $db->count("SELECT COUNT(*) FROM tracer_study_responses WHERE YEAR(submitted_at) = ?", [$tahunFilter]);
$totalPages = ceil($totalResponsesPage / $perPage);

// Get available years
$availableYears = $db->select("SELECT DISTINCT YEAR(submitted_at) as tahun FROM tracer_study_responses ORDER BY tahun DESC");

// Calculate statistics
$totalAlumni = $db->count("SELECT COUNT(*) FROM alumni a JOIN users u ON a.user_id = u.id WHERE u.status = 'active'");
$responseRate = $totalAlumni > 0 ? round(($totalResponses / $totalAlumni) * 100, 1) : 0;

// Status colors for chart
$statusColors = [
    'bekerja' => '#10b981',
    'kuliah' => '#3b82f6',
    'wirausaha' => '#8b5cf6',
    'mencari_kerja' => '#f59e0b',
    'lainnya' => '#6b7280'
];

$pageTitle = 'Tracer Study';
$pageSubtitle = 'Kelola dan lihat hasil tracer study alumni';
$isDashboard = true;

require_once __DIR__ . '/../../templates/header.php';
require_once __DIR__ . '/../../templates/sidebar.php';
?>

<div class="p-6">
    <!-- Header -->
    <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4 mb-6">
        <div>
            <h1 class="text-2xl font-bold text-gray-800"><?= e($pageTitle) ?></h1>
            <p class="text-gray-500"><?= e($pageSubtitle) ?></p>
        </div>
        <div class="flex items-center gap-4">
            <select onchange="window.location.href='?tahun='+this.value" class="px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
                <?php foreach ($availableYears as $y): ?>
                    <option value="<?= $y['tahun'] ?>" <?= $y['tahun'] == $tahunFilter ? 'selected' : '' ?>><?= $y['tahun'] ?></option>
                <?php endforeach; ?>
                <?php if (empty($availableYears)): ?>
                    <option value="<?= date('Y') ?>"><?= date('Y') ?></option>
                <?php endif; ?>
            </select>
        </div>
    </div>

    <!-- Stats Overview -->
    <div class="grid grid-cols-1 md:grid-cols-4 gap-6 mb-6">
        <div class="bg-white rounded-xl shadow-sm p-6">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm font-medium text-gray-500">Total Respons</p>
                    <p class="text-2xl font-bold text-gray-800 mt-1"><?= number_format($totalResponses) ?></p>
                </div>
                <div class="h-12 w-12 bg-indigo-100 rounded-xl flex items-center justify-center">
                    <svg class="w-6 h-6 text-indigo-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"></path>
                    </svg>
                </div>
            </div>
        </div>
        <div class="bg-white rounded-xl shadow-sm p-6">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm font-medium text-gray-500">Total Alumni</p>
                    <p class="text-2xl font-bold text-gray-800 mt-1"><?= number_format($totalAlumni) ?></p>
                </div>
                <div class="h-12 w-12 bg-blue-100 rounded-xl flex items-center justify-center">
                    <svg class="w-6 h-6 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"></path>
                    </svg>
                </div>
            </div>
        </div>
        <div class="bg-white rounded-xl shadow-sm p-6">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm font-medium text-gray-500">Response Rate</p>
                    <p class="text-2xl font-bold text-gray-800 mt-1"><?= $responseRate ?>%</p>
                </div>
                <div class="h-12 w-12 bg-green-100 rounded-xl flex items-center justify-center">
                    <svg class="w-6 h-6 text-green-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                    </svg>
                </div>
            </div>
        </div>
        <div class="bg-white rounded-xl shadow-sm p-6">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm font-medium text-gray-500">Tahun</p>
                    <p class="text-2xl font-bold text-gray-800 mt-1"><?= $tahunFilter ?></p>
                </div>
                <div class="h-12 w-12 bg-purple-100 rounded-xl flex items-center justify-center">
                    <svg class="w-6 h-6 text-purple-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"></path>
                    </svg>
                </div>
            </div>
        </div>
    </div>

    <!-- Charts -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-6">
        <!-- Pie Chart -->
        <div class="bg-white rounded-xl shadow-sm p-6">
            <h3 class="text-lg font-semibold text-gray-800 mb-4">Distribusi Status</h3>
            <div class="h-64 flex items-center justify-center">
                <canvas id="statusChart"></canvas>
            </div>
            <div class="mt-4 grid grid-cols-2 gap-2">
                <?php foreach ($statsByStatus as $stat): ?>
                    <div class="flex items-center justify-between p-2 bg-gray-50 rounded-lg">
                        <div class="flex items-center">
                            <div class="h-3 w-3 rounded-full mr-2" style="background-color: <?= $statusColors[$stat['status_utama']] ?? '#6b7280' ?>"></div>
                            <span class="text-sm text-gray-600"><?= ucfirst(str_replace('_', ' ', $stat['status_utama'])) ?></span>
                        </div>
                        <span class="text-sm font-medium text-gray-800"><?= $stat['total'] ?></span>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>

        <!-- Active Form Info -->
        <div class="bg-white rounded-xl shadow-sm p-6">
            <h3 class="text-lg font-semibold text-gray-800 mb-4">Form Aktif</h3>
            <?php if ($activeForm): ?>
                <div class="p-4 bg-green-50 rounded-lg mb-4">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="font-semibold text-green-800">Tracer Study <?= $activeForm['tahun'] ?></p>
                            <p class="text-sm text-green-600">Status: <?= $activeForm['is_active'] ? 'Aktif' : 'Tidak Aktif' ?></p>
                        </div>
                        <form method="POST">
                            <input type="hidden" name="csrf_token" value="<?= csrfGenerate() ?>">
                            <input type="hidden" name="action" value="deactivate">
                            <input type="hidden" name="id" value="<?= $activeForm['id'] ?>">
                            <button type="submit" class="px-4 py-2 bg-red-100 text-red-700 rounded-lg hover:bg-red-200">Nonaktifkan</button>
                        </form>
                    </div>
                </div>
            <?php else: ?>
                <div class="p-4 bg-gray-50 rounded-lg mb-4 text-center text-gray-500">
                    Tidak ada form aktif
                </div>
            <?php endif; ?>

            <!-- Create Form -->
            <form method="POST" class="border-t border-gray-200 pt-4">
                <input type="hidden" name="csrf_token" value="<?= csrfGenerate() ?>">
                <input type="hidden" name="action" value="create_form">
                <h4 class="text-sm font-medium text-gray-700 mb-3">Buat Form Baru</h4>
                <div class="flex gap-3">
                    <input type="number" name="tahun" value="<?= date('Y') ?>" min="2020" max="2030" class="flex-1 px-3 py-2 border border-gray-300 rounded-lg">
                    <label class="flex items-center">
                        <input type="checkbox" name="is_active" class="rounded border-gray-300 text-blue-600 mr-2">
                        <span class="text-sm text-gray-600">Aktifkan langsung</span>
                    </label>
                    <button type="submit" class="px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700">Buat</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Responses List -->
    <div class="bg-white rounded-xl shadow-sm">
        <div class="p-6 border-b border-gray-200 flex items-center justify-between">
            <h3 class="text-lg font-semibold text-gray-800">Daftar Respons</h3>
            <a href="tracer_study_export.php?tahun=<?= $tahunFilter ?>" class="px-4 py-2 bg-green-600 text-white text-sm rounded-lg hover:bg-green-700 inline-flex items-center gap-2">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"></path>
                </svg>
                Export CSV
            </a>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Alumni</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Jurusan</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Status</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Tanggal</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200">
                    <?php if (empty($responses)): ?>
                        <tr>
                            <td colspan="5" class="px-6 py-12 text-center text-gray-500">
                                <svg class="mx-auto h-12 w-12 text-gray-300 mb-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"></path>
                                </svg>
                                Belum ada respons tracer study
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($responses as $resp): ?>
                            <tr class="hover:bg-gray-50">
                                <td class="px-6 py-4">
                                    <p class="font-medium text-gray-800"><?= e($resp['alumni_nama'] ?? '-') ?></p>
                                    <p class="text-xs text-gray-500"><?= e($resp['tahun_lulus'] ?? '') ?></p>
                                </td>
                                <td class="px-6 py-4 text-gray-600"><?= e($resp['jurusan'] ?? '-') ?></td>
                                <td class="px-6 py-4">
                                    <?= statusBadge($resp['status_utama'] ?? 'belum_isi') ?>
                                </td>
                                <td class="px-6 py-4 text-gray-600"><?= format_date($resp['created_at']) ?></td>
                                <td class="px-6 py-4">
                                    <button onclick="viewResponse(<?= htmlspecialchars(json_encode($resp)) ?>)" class="p-2 text-blue-600 hover:bg-blue-100 rounded-lg">
                                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path>
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"></path>
                                        </svg>
                                    </button>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <?php if ($totalPages > 1): ?>
        <div class="px-6 py-4 border-t border-gray-200">
            <?= paginate($page, $totalPages, 'tracer_study.php?tahun=' . $tahunFilter . '&page=') ?>
        </div>
        <?php endif; ?>
    </div>

<!-- Response Detail Modal -->
<div id="responseModal" class="fixed inset-0 bg-black bg-opacity-50 hidden z-50 flex items-center justify-center">
    <div class="bg-white rounded-xl shadow-xl max-w-2xl w-full mx-4 max-h-[90vh] overflow-y-auto">
        <div class="p-6 border-b border-gray-200 flex items-center justify-between sticky top-0 bg-white">
            <h3 class="text-lg font-semibold text-gray-800">Detail Respons Tracer Study</h3>
            <button onclick="closeResponseModal()" class="text-gray-400 hover:text-gray-600">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                </svg>
            </button>
        </div>
        <div class="p-6">
            <div id="responseContent"></div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
const statusData = <?= json_encode($statsByStatus) ?>;
const statusColors = <?= json_encode(array_values($statusColors)) ?>;
const statusLabels = statusData.map(s => s.status_utama.replace('_', ' ').replace(/\b\w/g, l => l.toUpperCase()));
const statusValues = statusData.map(s => s.total);

new Chart(document.getElementById('statusChart'), {
    type: 'pie',
    data: {
        labels: statusLabels,
        datasets: [{
            data: statusValues,
            backgroundColor: statusColors,
            borderWidth: 0
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
            legend: { display: false }
        }
    }
});

function viewResponse(data) {
    let content = '<div class="space-y-4">';
    content += '<div class="grid grid-cols-2 gap-4">';
    content += '<div><p class="text-xs text-gray-500">Nama Alumni</p><p class="font-medium text-gray-800">' + (data.alumni_nama || '-') + '</p></div>';
    content += '<div><p class="text-xs text-gray-500">Jurusan</p><p class="font-medium text-gray-800">' + (data.jurusan || '-') + '</p></div>';
    content += '<div><p class="text-xs text-gray-500">Tahun Lulus</p><p class="font-medium text-gray-800">' + (data.tahun_lulus || '-') + '</p></div>';
    content += '<div><p class="text-xs text-gray-500">Tanggal Pengisian</p><p class="font-medium text-gray-800">' + new Date(data.submitted_at).toLocaleDateString('id-ID') + '</p></div>';
    content += '</div>';

    content += '<div class="mt-4 p-4 bg-indigo-50 rounded-lg">';
    content += '<p class="text-xs text-indigo-500 font-medium">Status Utama</p>';
    content += '<p class="text-lg font-bold text-indigo-800">' + (data.status_utama || 'belum isi').replace('_', ' ').replace(/\b\w/g, l => l.toUpperCase()) + '</p>';
    content += '</div>';

    if (data.status_utama === 'bekerja') {
        content += '<div class="mt-4 p-4 bg-gray-50 rounded-lg grid grid-cols-2 gap-4">';
        content += '<div><p class="text-xs text-gray-500">Nama Perusahaan</p><p class="text-sm font-medium text-gray-800">' + (data.nama_perusahaan || '-') + '</p></div>';
        content += '<div><p class="text-xs text-gray-500">Posisi</p><p class="text-sm font-medium text-gray-800">' + (data.posisi || '-') + '</p></div>';
        content += '</div>';
    } else if (data.status_utama === 'kuliah') {
        content += '<div class="mt-4 p-4 bg-gray-50 rounded-lg grid grid-cols-2 gap-4">';
        content += '<div><p class="text-xs text-gray-500">Nama Universitas</p><p class="text-sm font-medium text-gray-800">' + (data.nama_universitas || '-') + '</p></div>';
        content += '<div><p class="text-xs text-gray-500">Program Studi</p><p class="text-sm font-medium text-gray-800">' + (data.program_studi || '-') + '</p></div>';
        content += '</div>';
    }

    content += '</div>';
    document.getElementById('responseContent').innerHTML = content;
    document.getElementById('responseModal').classList.remove('hidden');
}

function closeResponseModal() {
    document.getElementById('responseModal').classList.add('hidden');
}

document.getElementById('responseModal').addEventListener('click', function(e) {
    if (e.target === this) closeResponseModal();
});
</script>

<?php require_once __DIR__ . '/../../templates/footer_sidebar.php'; ?>
<?php require_once __DIR__ . '/../../templates/footer.php'; ?>
