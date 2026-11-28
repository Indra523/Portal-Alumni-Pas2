<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/session.php';
require_once __DIR__ . '/../../lib/functions.php';
require_once __DIR__ . '/../../lib/auth.php';

requireRole('alumni');

$db = db();
$userId = getUserId();

// Ensure the alumni_cv table exists
$db->query("
    CREATE TABLE IF NOT EXISTS alumni_cv (
        id INT AUTO_INCREMENT PRIMARY KEY,
        alumni_id INT NOT NULL,
        summary TEXT,
        education TEXT,
        experience TEXT,
        skills TEXT,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        UNIQUE KEY(alumni_id)
    )
");

// Get alumni profile
$alumni = getUserProfile($userId, 'alumni');
if (!$alumni) {
    setFlash('error', 'Profil alumni tidak ditemukan. Silakan lengkapi profil terlebih dahulu.');
    redirect(base_url('pages/alumni/dashboard.php'));
}

// Fetch existing CV data
$cv = $db->selectOne("SELECT * FROM alumni_cv WHERE alumni_id = ?", [$alumni['id']]);

// Prepare initial values
$initialSummary = $cv['summary'] ?? '';
$initialSkills = $cv['skills'] ?? '';
$initialEducation = isset($cv['education']) ? json_decode($cv['education'], true) : [
    ['school' => 'SMK Pasundan 2 Bandung', 'degree' => 'Jurusan ' . ($alumni['jurusan'] ?? ''), 'year' => ($alumni['tahun_lulus'] ?? date('Y'))]
];
$initialExperience = isset($cv['experience']) ? json_decode($cv['experience'], true) : [
    ['company' => '', 'position' => '', 'period' => '', 'description' => '']
];

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_cv'])) {
    csrfVerify();

    $summary = trim($_POST['summary'] ?? '');
    $skills = trim($_POST['skills'] ?? '');
    
    // Parse dynamic array fields
    $schools = $_POST['schools'] ?? [];
    $degrees = $_POST['degrees'] ?? [];
    $years = $_POST['years'] ?? [];
    
    $eduData = [];
    for ($i = 0; $i < count($schools); $i++) {
        if (!empty($schools[$i])) {
            $eduData[] = [
                'school' => trim($schools[$i]),
                'degree' => trim($degrees[$i] ?? ''),
                'year' => trim($years[$i] ?? '')
            ];
        }
    }

    $companies = $_POST['companies'] ?? [];
    $positions = $_POST['positions'] ?? [];
    $periods = $_POST['periods'] ?? [];
    $descriptions = $_POST['descriptions'] ?? [];

    $expData = [];
    for ($i = 0; $i < count($companies); $i++) {
        if (!empty($companies[$i])) {
            $expData[] = [
                'company' => trim($companies[$i]),
                'position' => trim($positions[$i] ?? ''),
                'period' => trim($periods[$i] ?? ''),
                'description' => trim($descriptions[$i] ?? '')
            ];
        }
    }

    $educationJson = json_encode($eduData, JSON_UNESCAPED_UNICODE);
    $experienceJson = json_encode($expData, JSON_UNESCAPED_UNICODE);

    // Save or Update
    if ($cv) {
        $db->update(
            "UPDATE alumni_cv SET summary = ?, education = ?, experience = ?, skills = ? WHERE alumni_id = ?",
            [$summary, $educationJson, $experienceJson, $skills, $alumni['id']]
        );
    } else {
        $db->insert(
            "INSERT INTO alumni_cv (alumni_id, summary, education, experience, skills) VALUES (?, ?, ?, ?, ?)",
            [$alumni['id'], $summary, $educationJson, $experienceJson, $skills]
        );
    }

    // Check if user requested print redirect
    if (isset($_POST['action_print']) && $_POST['action_print'] == '1') {
        redirect(base_url('/alumni/cv-builder?print=1'));
    }

    setFlash('success', 'CV Digital Anda berhasil disimpan.');
    redirect(base_url('/alumni/cv-builder'));
}

// Handle Print Preview mode
if (isset($_GET['print'])) {
    ?>
    <!DOCTYPE html>
    <html lang="id">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>CV_<?= str_replace(' ', '_', e($alumni['nama_lengkap'])) ?>_ATS</title>
        <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700&display=swap" rel="stylesheet">
        <style>
            body {
                font-family: 'Inter', sans-serif;
                color: #1a1a1a;
                line-height: 1.5;
                padding: 40px;
                max-width: 800px;
                margin: 0 auto;
                background-color: #ffffff;
            }
            .header {
                text-align: center;
                border-bottom: 2px solid #e2e8f0;
                padding-bottom: 20px;
                margin-bottom: 20px;
            }
            .name {
                font-size: 26px;
                font-weight: 700;
                margin: 0;
                text-transform: uppercase;
                letter-spacing: 0.5px;
            }
            .contact-info {
                font-size: 12px;
                color: #4a5568;
                margin-top: 5px;
                display: flex;
                justify-content: center;
                gap: 15px;
                flex-wrap: wrap;
            }
            .section {
                margin-bottom: 20px;
            }
            .section-title {
                font-size: 14px;
                font-weight: 700;
                border-bottom: 1px solid #cbd5e1;
                padding-bottom: 4px;
                margin-bottom: 10px;
                text-transform: uppercase;
                letter-spacing: 0.5px;
                color: #2d3748;
            }
            .item-header {
                display: flex;
                justify-content: space-between;
                font-weight: 600;
                font-size: 13px;
                color: #1a1a1a;
            }
            .item-sub {
                font-style: italic;
                font-size: 12px;
                color: #4a5568;
                margin-top: 2px;
            }
            .item-desc {
                font-size: 12px;
                color: #2d3748;
                margin-top: 4px;
                white-space: pre-line;
            }
            .skills-list {
                font-size: 12px;
                color: #2d3748;
            }
            .print-btn-container {
                text-align: center;
                margin-bottom: 30px;
            }
            .print-btn {
                background-color: #3182ce;
                color: white;
                padding: 10px 20px;
                border: none;
                border-radius: 6px;
                font-weight: 600;
                cursor: pointer;
                font-size: 14px;
                display: inline-flex;
                align-items: center;
                gap: 8px;
            }
            .print-btn:hover {
                background-color: #2b6cb0;
            }
            @media print {
                .print-btn-container {
                    display: none;
                }
                body {
                    padding: 0;
                    margin: 0;
                }
            }
        </style>
    </head>
    <body>
        <div class="print-btn-container">
            <button class="print-btn" onclick="window.print()">
                Cetak ke PDF
            </button>
            <button class="print-btn" style="background-color: #718096;" onclick="window.location.href='<?= base_url('/alumni/cv-builder') ?>'">
                Kembali ke Form Editor
            </button>
        </div>

        <div class="header">
            <h1 class="name"><?= e($alumni['nama_lengkap']) ?></h1>
            <div class="contact-info">
                <span>Email: <?= e($alumni['email']) ?></span>
                <?php if (!empty($alumni['no_hp'])): ?>
                    <span>No. HP: <?= e($alumni['no_hp']) ?></span>
                <?php endif; ?>
                <?php if (!empty($alumni['alamat'])): ?>
                    <span>Alamat: <?= e($alumni['alamat']) ?></span>
                <?php endif; ?>
            </div>
        </div>

        <?php if (!empty($initialSummary)): ?>
            <div class="section">
                <h2 class="section-title">Ringkasan Diri</h2>
                <p style="font-size: 12px; margin: 0; text-align: justify;"><?= nl2br(e($initialSummary)) ?></p>
            </div>
        <?php endif; ?>

        <div class="section">
            <h2 class="section-title">Pendidikan</h2>
            <?php foreach ($initialEducation as $edu): ?>
                <?php if (!empty($edu['school'])): ?>
                    <div style="margin-bottom: 12px;">
                        <div class="item-header">
                            <span><?= e($edu['school']) ?></span>
                            <span><?= e($edu['year']) ?></span>
                        </div>
                        <div class="item-sub"><?= e($edu['degree']) ?></div>
                    </div>
                <?php endif; ?>
            <?php endforeach; ?>
        </div>

        <div class="section">
            <h2 class="section-title">Pengalaman Kerja / Prakerin</h2>
            <?php foreach ($initialExperience as $exp): ?>
                <?php if (!empty($exp['company'])): ?>
                    <div style="margin-bottom: 14px;">
                        <div class="item-header">
                            <span><?= e($exp['company']) ?></span>
                            <span><?= e($exp['period']) ?></span>
                        </div>
                        <div class="item-sub"><?= e($exp['position']) ?></div>
                        <?php if (!empty($exp['description'])): ?>
                            <div class="item-desc"><?= e($exp['description']) ?></div>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
            <?php endforeach; ?>
        </div>

        <?php if (!empty($initialSkills)): ?>
            <div class="section">
                <h2 class="section-title">Keahlian & Kompetensi</h2>
                <p class="skills-list"><?= e($initialSkills) ?></p>
            </div>
        <?php endif; ?>
    </body>
    </html>
    <?php
    exit;
}

$csrfToken = generateCSRFToken();

$pageTitle = 'Digital CV Builder';
$pageSubtitle = 'Susun Curriculum Vitae digital Anda dengan desain berstandar ATS.';
$isDashboard = true;

require_once __DIR__ . '/../../templates/header.php';
require_once __DIR__ . '/../../templates/sidebar.php';
?>

<div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6 max-w-4xl" x-data="{
    educations: <?= json_encode($initialEducation) ?>,
    experiences: <?= json_encode($initialExperience) ?>,
    addEdu() {
        this.educations.push({ school: '', degree: '', year: '' });
    },
    removeEdu(index) {
        this.educations.splice(index, 1);
    },
    addExp() {
        this.experiences.push({ company: '', position: '', period: '', description: '' });
    },
    removeExp(index) {
        this.experiences.splice(index, 1);
    }
}">
    <?php if ($flash = getFlash()): ?>
        <div class="mb-6 p-4 rounded-lg bg-green-50 border border-green-200 text-green-700 text-sm font-semibold">
            <?= e($flash['message']) ?>
        </div>
    <?php endif; ?>

    <form method="POST" class="space-y-8" id="cvForm">
        <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
        <input type="hidden" name="save_cv" value="1">
        <input type="hidden" name="action_print" id="actionPrint" value="0">

        <!-- Info Header Form -->
        <div>
            <h3 class="text-lg font-bold text-gray-800 border-b border-gray-150 pb-2 mb-4">Informasi Profil Kontak</h3>
            <p class="text-xs text-gray-500 mb-4">Data kontak di bawah diambil otomatis dari profil akun Anda. Ubah di menu "Profil Saya" jika ingin memperbaruinya.</p>
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4 bg-gray-50 p-4 rounded-xl border border-gray-100">
                <div>
                    <span class="block text-xs font-semibold text-gray-400">NAMA ALUMNI</span>
                    <span class="text-sm font-bold text-gray-800"><?= e($alumni['nama_lengkap']) ?></span>
                </div>
                <div>
                    <span class="block text-xs font-semibold text-gray-400">EMAIL</span>
                    <span class="text-sm font-bold text-gray-800"><?= e($alumni['email']) ?></span>
                </div>
                <div>
                    <span class="block text-xs font-semibold text-gray-400">TELEPON</span>
                    <span class="text-sm font-bold text-gray-800"><?= e($alumni['no_hp'] ?: '-') ?></span>
                </div>
            </div>
        </div>

        <!-- Summary -->
        <div>
            <h3 class="text-lg font-bold text-gray-800 border-b border-gray-150 pb-2 mb-4">Ringkasan Diri (Professional Summary)</h3>
            <textarea name="summary" rows="4" placeholder="Tulis ringkasan singkat mengenai kompetensi, minat karir, dan kelebihan utama Anda..." class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 text-sm"><?= e($initialSummary) ?></textarea>
        </div>

        <!-- Pendidikan -->
        <div>
            <div class="flex items-center justify-between border-b border-gray-150 pb-2 mb-4">
                <h3 class="text-lg font-bold text-gray-800">Riwayat Pendidikan</h3>
                <button type="button" @click="addEdu()" class="px-3 py-1 bg-indigo-50 text-indigo-700 rounded-lg text-xs font-semibold hover:bg-indigo-100 transition flex items-center gap-1">
                    <i class="fas fa-plus"></i> Tambah
                </button>
            </div>

            <div class="space-y-4">
                <template x-for="(edu, index) in educations" :key="index">
                    <div class="p-4 border border-gray-200 rounded-xl relative bg-white space-y-3">
                        <button type="button" @click="removeEdu(index)" class="absolute top-4 right-4 text-red-500 hover:text-red-700" title="Hapus">
                            <i class="fas fa-trash-alt"></i>
                        </button>
                        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                            <div>
                                <label class="block text-xs font-semibold text-gray-500 mb-1">Institusi Sekolah / Kampus</label>
                                <input type="text" name="schools[]" x-model="edu.school" placeholder="Nama sekolah/kampus" required class="w-full px-3 py-1.5 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 text-xs">
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-gray-500 mb-1">Gelar / Jurusan</label>
                                <input type="text" name="degrees[]" x-model="edu.degree" placeholder="Contoh: Teknik Komputer" class="w-full px-3 py-1.5 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 text-xs">
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-gray-500 mb-1">Tahun Lulus</label>
                                <input type="text" name="years[]" x-model="edu.year" placeholder="Contoh: 2021 atau 2021 - 2025" class="w-full px-3 py-1.5 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 text-xs">
                            </div>
                        </div>
                    </div>
                </template>
            </div>
        </div>

        <!-- Pengalaman Kerja -->
        <div>
            <div class="flex items-center justify-between border-b border-gray-150 pb-2 mb-4">
                <h3 class="text-lg font-bold text-gray-800">Pengalaman Kerja & Prakerin</h3>
                <button type="button" @click="addExp()" class="px-3 py-1 bg-indigo-50 text-indigo-700 rounded-lg text-xs font-semibold hover:bg-indigo-100 transition flex items-center gap-1">
                    <i class="fas fa-plus"></i> Tambah
                </button>
            </div>

            <div class="space-y-4">
                <template x-for="(exp, index) in experiences" :key="index">
                    <div class="p-4 border border-gray-200 rounded-xl relative bg-white space-y-3">
                        <button type="button" @click="removeExp(index)" class="absolute top-4 right-4 text-red-500 hover:text-red-700" title="Hapus">
                            <i class="fas fa-trash-alt"></i>
                        </button>
                        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                            <div>
                                <label class="block text-xs font-semibold text-gray-500 mb-1">Nama Perusahaan / Tempat Prakerin</label>
                                <input type="text" name="companies[]" x-model="exp.company" placeholder="Contoh: PT Telkom Indonesia" required class="w-full px-3 py-1.5 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 text-xs">
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-gray-500 mb-1">Posisi / Jabatan</label>
                                <input type="text" name="positions[]" x-model="exp.position" placeholder="Contoh: Network Engineer Intern" class="w-full px-3 py-1.5 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 text-xs">
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-gray-500 mb-1">Periode Kerja</label>
                                <input type="text" name="periods[]" x-model="exp.period" placeholder="Contoh: Jan 2021 - Apr 2021" class="w-full px-3 py-1.5 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 text-xs">
                            </div>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-gray-500 mb-1">Deskripsi Tugas / Pencapaian</label>
                            <textarea name="descriptions[]" x-model="exp.description" rows="2" placeholder="Jelaskan peran Anda..." class="w-full px-3 py-1.5 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 text-xs"></textarea>
                        </div>
                    </div>
                </template>
            </div>
        </div>

        <!-- Keahlian -->
        <div>
            <h3 class="text-lg font-bold text-gray-800 border-b border-gray-150 pb-2 mb-4">Keahlian (Skills)</h3>
            <input type="text" name="skills" value="<?= e($initialSkills) ?>" placeholder="Contoh: Mikrotik Configuration, Web Development, PHP, Troubleshooting (Pisahkan dengan koma)" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 text-sm">
        </div>

        <!-- Buttons -->
        <div class="border-t border-gray-150 pt-6 flex justify-end gap-3">
            <button type="submit" onclick="document.getElementById('actionPrint').value = '0'" class="px-5 py-2.5 bg-gray-600 hover:bg-gray-700 text-white rounded-lg text-sm font-semibold transition">
                Simpan Draft
            </button>
            <button type="submit" onclick="document.getElementById('actionPrint').value = '1'" class="px-5 py-2.5 bg-blue-600 hover:bg-blue-700 text-white rounded-lg text-sm font-semibold transition flex items-center gap-1.5">
                <i class="fas fa-print"></i> Simpan & Pratinjau Cetak
            </button>
        </div>
    </form>
</div>

<?php
require_once __DIR__ . '/../../templates/footer_sidebar.php';
require_once __DIR__ . '/../../templates/footer.php';
?>
