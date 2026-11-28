<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/session.php';
require_once __DIR__ . '/../../lib/functions.php';
require_once __DIR__ . '/../../lib/auth.php';

requireRole('admin');

$db = db();

// Get stats
$totalAlumni = $db->count("SELECT COUNT(*) FROM alumni a JOIN users u ON a.user_id = u.id WHERE u.status = 'active'", []);
$totalPerusahaan = $db->count("SELECT COUNT(*) FROM perusahaan p JOIN users u ON p.user_id = u.id WHERE u.status = 'active'", []);
$totalLowongan = $db->count("SELECT COUNT(*) FROM lowongan WHERE status = 'active'", []);
$totalTracerStudy = $db->count("SELECT COUNT(*) FROM tracer_study_responses", []);

// Alumni by year
$alumniByYear = $db->select("SELECT a.tahun_lulus as tahun, COUNT(*) as total
    FROM alumni a
    JOIN users u ON a.user_id = u.id
    WHERE u.status = 'active' AND a.tahun_lulus IS NOT NULL AND a.tahun_lulus != ''
    GROUP BY a.tahun_lulus
    ORDER BY a.tahun_lulus DESC", []);

// Alumni by status
$alumniByStatus = $db->select("SELECT u.status, COUNT(*) as total
    FROM alumni a
    JOIN users u ON a.user_id = u.id
    GROUP BY u.status", []);

// Alumni by major
$alumniByMajor = $db->select("SELECT a.jurusan, COUNT(*) as total
    FROM alumni a
    JOIN users u ON a.user_id = u.id
    WHERE u.status = 'active' AND a.jurusan IS NOT NULL AND a.jurusan != ''
    GROUP BY a.jurusan
    ORDER BY total DESC", []);

// Alumni by tracer study status
$tracerByStatus = $db->select("SELECT a.status_utama, COUNT(*) as total
    FROM tracer_study_responses r
    JOIN alumni a ON r.alumni_id = a.id
    GROUP BY a.status_utama", []);

// Recent alumni
$recentAlumni = $db->select("SELECT a.*, u.email
    FROM alumni a
    LEFT JOIN users u ON a.user_id = u.id
    WHERE u.status = 'active'
    ORDER BY a.created_at DESC
    LIMIT 10", []);

// Export CSV
if (isset($_GET['export'])) {
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="laporan_alumni_' . date('Y-m-d') . '.csv"');

    $output = fopen('php://output', 'w');
    fputcsv($output, ['Tahun', 'Jumlah Alumni']);

    foreach ($alumniByYear as $row) {
        fputcsv($output, [$row['tahun'], $row['total']]);
    }

    fclose($output);
    exit;
}

$pageTitle = 'Laporan Portal Alumni';
$pageSubtitle = 'Statistik dan data grafik portal alumni.';
$isDashboard = true;

require_once __DIR__ . '/../../templates/header.php';
require_once __DIR__ . '/../../templates/sidebar.php';
?>
<div class="flex items-center justify-between mb-6">
    <div>
        <h1 class="text-2xl font-bold text-gray-800">Laporan</h1>
        <p class="text-sm text-gray-500 mt-1">Statistik dan laporan alumni portal</p>
    </div>
    <div class="flex items-center space-x-3">
        <button onclick="window.print()" class="px-4 py-2 bg-indigo-600 text-white rounded-lg hover:bg-indigo-700">
            <i class="fas fa-print mr-2"></i>Print
        </button>
        <a href="?export=csv" class="px-4 py-2 bg-green-600 text-white rounded-lg hover:bg-green-700">
            <i class="fas fa-download mr-2"></i>Export CSV
        </a>
    </div>
</div>
                <!-- Summary Stats -->
                <div class="grid grid-cols-1 md:grid-cols-4 gap-6 mb-6">
                    <div class="bg-white rounded-xl shadow-sm p-6 border border-gray-100">
                        <div class="flex items-center justify-between">
                            <div>
                                <p class="text-sm font-medium text-gray-500">Total Alumni</p>
                                <p class="text-3xl font-bold text-gray-800 mt-1"><?= number_format($totalAlumni) ?></p>
                            </div>
                            <div class="h-12 w-12 bg-indigo-100 rounded-xl flex items-center justify-center">
                                <i class="fas fa-users text-xl text-indigo-600"></i>
                            </div>
                        </div>
                    </div>
                    <div class="bg-white rounded-xl shadow-sm p-6 border border-gray-100">
                        <div class="flex items-center justify-between">
                            <div>
                                <p class="text-sm font-medium text-gray-500">Perusahaan</p>
                                <p class="text-3xl font-bold text-gray-800 mt-1"><?= number_format($totalPerusahaan) ?></p>
                            </div>
                            <div class="h-12 w-12 bg-blue-100 rounded-xl flex items-center justify-center">
                                <i class="fas fa-building text-xl text-blue-600"></i>
                            </div>
                        </div>
                    </div>
                    <div class="bg-white rounded-xl shadow-sm p-6 border border-gray-100">
                        <div class="flex items-center justify-between">
                            <div>
                                <p class="text-sm font-medium text-gray-500">Lowongan Aktif</p>
                                <p class="text-3xl font-bold text-gray-800 mt-1"><?= number_format($totalLowongan) ?></p>
                            </div>
                            <div class="h-12 w-12 bg-green-100 rounded-xl flex items-center justify-center">
                                <i class="fas fa-briefcase text-xl text-green-600"></i>
                            </div>
                        </div>
                    </div>
                    <div class="bg-white rounded-xl shadow-sm p-6 border border-gray-100">
                        <div class="flex items-center justify-between">
                            <div>
                                <p class="text-sm font-medium text-gray-500">Tracer Study</p>
                                <p class="text-3xl font-bold text-gray-800 mt-1"><?= number_format($totalTracerStudy) ?></p>
                            </div>
                            <div class="h-12 w-12 bg-purple-100 rounded-xl flex items-center justify-center">
                                <i class="fas fa-chart-pie text-xl text-purple-600"></i>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Charts Row -->
                <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-6">
                    <!-- Alumni by Year -->
                    <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6">
                        <h3 class="text-lg font-semibold text-gray-800 mb-4">Alumni per Tahun</h3>
                        <div class="h-72">
                            <canvas id="yearChart"></canvas>
                        </div>
                    </div>

                    <!-- Alumni by Status -->
                    <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6">
                        <h3 class="text-lg font-semibold text-gray-800 mb-4">Distribusi Status Alumni</h3>
                        <div class="h-72">
                            <canvas id="statusChart"></canvas>
                        </div>
                    </div>
                </div>

                <!-- Alumni by Major -->
                <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6 mb-6">
                    <h3 class="text-lg font-semibold text-gray-800 mb-4">Alumni per Jurusan</h3>
                    <div class="overflow-x-auto">
                        <table class="w-full">
                            <thead class="bg-gray-50">
                                <tr>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Jurusan</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Jumlah</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Persentase</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Distribusi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-200">
                                <?php foreach ($alumniByMajor as $major): ?>
                                    <?php $percentage = $totalAlumni > 0 ? round(($major['total'] / $totalAlumni) * 100, 1) : 0; ?>
                                    <tr class="hover:bg-gray-50">
                                        <td class="px-6 py-4 font-medium text-gray-800"><?= e($major['jurusan']) ?></td>
                                        <td class="px-6 py-4 text-gray-600"><?= $major['total'] ?></td>
                                        <td class="px-6 py-4 text-gray-600"><?= $percentage ?>%</td>
                                        <td class="px-6 py-4">
                                            <div class="w-full bg-gray-200 rounded-full h-2">
                                                <div class="bg-indigo-600 h-2 rounded-full" style="width: <?= $percentage ?>%"></div>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- Tracer Study Stats -->
                <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6 mb-6">
                    <h3 class="text-lg font-semibold text-gray-800 mb-4">Status Tracer Study</h3>
                    <div class="grid grid-cols-2 md:grid-cols-5 gap-4">
                        <?php
                        $tracerLabels = [
                            'bekerja' => ['icon' => 'briefcase', 'color' => 'green', 'label' => 'Bekerja'],
                            'kuliah' => ['icon' => 'graduation-cap', 'color' => 'blue', 'label' => 'Kuliah'],
                            'wiraswasta' => ['icon' => 'rocket', 'color' => 'purple', 'label' => 'Wiraswasta'],
                            'mencari_pekerjaan' => ['icon' => 'search', 'color' => 'amber', 'label' => 'Mencari Kerja'],
                            'belum_kerja' => ['icon' => 'clock', 'color' => 'gray', 'label' => 'Belum Kerja']
                        ];
                        foreach ($tracerLabels as $key => $info):
                            $count = 0;
                            foreach ($tracerByStatus as $ts) {
                                if ($ts['status_utama'] === $key) {
                                    $count = $ts['total'];
                                    break;
                                }
                            }
                        ?>
                            <div class="p-4 bg-<?= $info['color'] ?>-50 rounded-lg text-center">
                                <div class="h-12 w-12 bg-<?= $info['color'] ?>-100 rounded-full flex items-center justify-center mx-auto mb-2">
                                    <i class="fas fa-<?= $info['icon'] ?> text-<?= $info['color'] ?>-600"></i>
                                </div>
                                <p class="text-2xl font-bold text-<?= $info['color'] ?>-800"><?= $count ?></p>
                                <p class="text-sm text-<?= $info['color'] ?>-600"><?= $info['label'] ?></p>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>

                <!-- Recent Alumni -->
                <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6">
                    <h3 class="text-lg font-semibold text-gray-800 mb-4">Alumni Terbaru</h3>
                    <div class="overflow-x-auto">
                        <table class="w-full">
                            <thead class="bg-gray-50">
                                <tr>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Nama</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Email</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Jurusan</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Tahun Lulus</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Tanggal Daftar</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-200">
                                <?php foreach ($recentAlumni as $alumni): ?>
                                    <tr class="hover:bg-gray-50">
                                        <td class="px-6 py-4 font-medium text-gray-800"><?= e($alumni['nama']) ?></td>
                                        <td class="px-6 py-4 text-gray-600"><?= e($alumni['email']) ?></td>
                                        <td class="px-6 py-4 text-gray-600"><?= e($alumni['jurusan']) ?></td>
                                        <td class="px-6 py-4 text-gray-600"><?= e($alumni['tahun_lulus']) ?></td>
                                        <td class="px-6 py-4 text-gray-600"><?= format_date($alumni['created_at']) ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
<?php
require_once __DIR__ . '/../../templates/footer_sidebar.php';
?>

    <script>
        // Alumni by Year Bar Chart
        const yearCtx = document.getElementById('yearChart').getContext('2d');
        const yearData = <?= json_encode(array_reverse($alumniByYear)) ?>;
        new Chart(yearCtx, {
            type: 'bar',
            data: {
                labels: yearData.map(s => s.tahun),
                datasets: [{
                    label: 'Jumlah Alumni',
                    data: yearData.map(s => s.total),
                    backgroundColor: '#4f46e5',
                    borderRadius: 8
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { display: false }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: { stepSize: 1 }
                    }
                }
            }
        });

        // Alumni by Status Pie Chart
        const statusCtx = document.getElementById('statusChart').getContext('2d');
        const statusData = <?= json_encode($alumniByStatus) ?>;
        new Chart(statusCtx, {
            type: 'doughnut',
            data: {
                labels: statusData.map(s => s.status.charAt(0).toUpperCase() + s.status.slice(1)),
                datasets: [{
                    data: statusData.map(s => s.total),
                    backgroundColor: ['#10b981', '#f59e0b', '#ef4444', '#6b7280'],
                    borderWidth: 0
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'bottom'
                    }
                }
            }
        });

        // Print styles
        window.onbeforeprint = function() {
            document.querySelector('.flex').classList.add('print-friendly');
        };
    </script>

<?php
require_once __DIR__ . '/../../templates/footer.php';
?>
