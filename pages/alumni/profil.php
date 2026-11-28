<?php
/**
 * =====================================================
 * PROFIL ALUMNI & MANAJEMEN KARIR
 * Portal Alumni SMK Pasundan 2 Bandung
 * Modern Tailwind CSS & Complete Career CRUD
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

// Get alumni record
$alumni = getAlumniByUserId($userId);
if (!$alumni) {
    setFlash('error', 'Data profil alumni tidak ditemukan.');
    redirect('/');
}

$errors = [];
$activeTab = $_GET['tab'] ?? 'biodata';
if (!in_array($activeTab, ['biodata', 'career', 'security'], true)) $activeTab = 'biodata';

// Handle Form Submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
        setFlash('error', 'Token keamanan tidak valid. Silakan refresh halaman.');
        redirect('/alumni/profil');
    }

    $formAction = $_POST['form_action'] ?? '';

    // 1. UPDATE BIODATA
    if ($formAction === 'biodata') {
        $activeTab = 'biodata';
        $nama_lengkap = trim($_POST['nama_lengkap'] ?? '');
        $nisn = trim($_POST['nisn'] ?? '');
        $nik = trim($_POST['nik'] ?? '');
        $tempat_lahir = trim($_POST['tempat_lahir'] ?? '');
        $tanggal_lahir = !empty($_POST['tanggal_lahir']) ? $_POST['tanggal_lahir'] : null;
        $jenis_kelamin = $_POST['jenis_kelamin'] ?? null;
        $no_hp = trim($_POST['no_hp'] ?? '');
        $alamat = trim($_POST['alamat'] ?? '');
        $is_public = isset($_POST['is_public']) ? 1 : 0;

        if (empty($nama_lengkap)) {
            $errors[] = 'Nama lengkap wajib diisi.';
        }

        // Handle Photo Upload
        $foto_profil = $alumni['foto_profil'] ?? null;
        if (!$errors && isset($_FILES['foto_profil']) && $_FILES['foto_profil']['error'] !== UPLOAD_ERR_NO_FILE) {
            require_once __DIR__ . '/../../lib/upload.php';
            $upload = new FileUploader('avatar');
            if ($upload->upload($_FILES['foto_profil'])) {
                $foto_profil = 'uploads/avatars/' . $upload->getFilename();
            } else {
                $errors[] = $upload->getError() ?? 'Gagal menyimpan foto.';
            }
        }

        if (empty($errors)) {
            $sql = "UPDATE alumni SET
                    nama_lengkap = ?,
                    nisn = ?,
                    nik = ?,
                    tempat_lahir = ?,
                    tanggal_lahir = ?,
                    jenis_kelamin = ?,
                    no_hp = ?,
                    alamat = ?,
                    foto_profil = ?,
                    is_public = ?,
                    updated_at = NOW()
                    WHERE id = ?";

            $db->update($sql, [
                $nama_lengkap,
                $nisn ?: null,
                $nik ?: null,
                $tempat_lahir ?: null,
                $tanggal_lahir,
                $jenis_kelamin,
                $no_hp ?: null,
                $alamat ?: null,
                $foto_profil,
                $is_public,
                $alumni['id']
            ]);

            // Update session name if changed
            $_SESSION['user_name'] = $nama_lengkap;

            logActivity($userId, 'Update Profil', 'Memperbarui biodata pribadi');
            setFlash('success', 'Biodata pribadi berhasil diperbarui!');
            redirect('/alumni/profil?tab=biodata');
        }
    }

    // 2. UPDATE CAREER STATUS
    elseif ($formAction === 'career') {
        $activeTab = 'career';
        $status_utama = $_POST['status_utama'] ?? null;
        $relevansi = !empty($_POST['relevansi_kompetensi']) ? (int)$_POST['relevansi_kompetensi'] : null;
        $testimoni = trim($_POST['testimoni'] ?? '');

        // Fields per category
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
            $errors[] = 'Silakan pilih status karir utama Anda saat ini.';
        }

        if (empty($errors)) {
            $sql = "UPDATE alumni SET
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
                    WHERE id = ?";

            $db->update($sql, [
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

            logActivity($userId, 'Update Karir', "Status karir diubah menjadi: {$status_utama}");
            setFlash('success', 'Status karir dan data Tracer Study berhasil diperbarui!');
            redirect('/alumni/profil?tab=career');
        }
    }

    // 3. CHANGE PASSWORD
    elseif ($formAction === 'password') {
        $activeTab = 'security';
        $current_password = $_POST['current_password'] ?? '';
        $new_password = $_POST['new_password'] ?? '';
        $confirm_password = $_POST['confirm_password'] ?? '';

        if (empty($current_password) || empty($new_password)) {
            $errors[] = 'Kata sandi saat ini dan kata sandi baru harus diisi.';
        } elseif (strlen($new_password) < 6) {
            $errors[] = 'Kata sandi baru minimal 6 karakter.';
        } elseif ($new_password !== $confirm_password) {
            $errors[] = 'Konfirmasi kata sandi baru tidak cocok.';
        } else {
            $userRecord = $db->selectOne("SELECT password FROM users WHERE id = ?", [$userId]);
            if ($userRecord && password_verify($current_password, $userRecord['password'])) {
                $newHash = password_hash($new_password, PASSWORD_BCRYPT, ['cost' => 12]);
                $db->update("UPDATE users SET password = ?, updated_at = NOW() WHERE id = ?", [$newHash, $userId]);
                $_SESSION['password_version'] = hash('sha256', $newHash);
                session_regenerate_id(true);
                logActivity($userId, 'Ubah Password', 'Kata sandi akun diubah');
                setFlash('success', 'Kata sandi berhasil diubah! Gunakan sandi baru Anda untuk login berikutnya.');
                redirect('/alumni/profil?tab=security');
            } else {
                $errors[] = 'Kata sandi saat ini yang Anda masukkan salah.';
            }
        }
    }
}

// Refresh alumni data
$alumni = getAlumniByUserId($userId);
$csrfToken = generateCsrfToken();
$pageTitle = 'Profil Saya';
$pageSubtitle = 'Kelola data pribadi, status pekerjaan/studi, dan keamanan akun Anda';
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
<div class="max-w-4xl space-y-8" x-data="{ tab: '<?= e($activeTab) ?>', careerStatus: '<?= e($alumni['status_utama'] ?? '') ?>' }">

    <!-- Flash Errors -->
    <?php if (!empty($errors)): ?>
        <div class="bg-rose-50 border border-rose-200 text-rose-700 rounded-2xl p-4 shadow-xs">
            <div class="flex items-center gap-2 mb-1.5">
                <svg class="w-5 h-5 flex-shrink-0 text-rose-600" fill="currentColor" viewBox="0 0 20 20">
                    <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zM8.707 7.293a1 1 0 00-1.414 1.414L8.586 10l-1.293 1.293a1 1 0 101.414 1.414L10 11.414l1.293 1.293a1 1 0 001.414-1.414L11.414 10l1.293-1.293a1 1 0 00-1.414-1.414L10 8.586 8.707 7.293z" clip-rule="evenodd"/>
                </svg>
                <span class="font-bold text-sm">Gagal Menyimpan Perubahan</span>
            </div>
            <ul class="list-disc list-inside text-xs space-y-1 ml-1 text-rose-600">
                <?php foreach ($errors as $err): ?>
                    <li><?= e($err) ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <!-- Navigation Tabs Header -->
    <div class="bg-white rounded-2xl p-1.5 border border-slate-200/90 shadow-xs flex flex-wrap gap-1">
        <button type="button" @click="tab = 'biodata'"
                :class="tab === 'biodata' ? 'bg-primary-600 text-white shadow-sm' : 'text-slate-600 hover:text-slate-900 hover:bg-slate-100'"
                class="flex-1 min-w-[120px] py-2.5 px-4 text-xs font-bold rounded-xl transition-all flex items-center justify-center gap-2">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/>
            </svg>
            <span>Biodata Pribadi</span>
        </button>

        <button type="button" @click="tab = 'career'"
                :class="tab === 'career' ? 'bg-primary-600 text-white shadow-sm' : 'text-slate-600 hover:text-slate-900 hover:bg-slate-100'"
                class="flex-1 min-w-[120px] py-2.5 px-4 text-xs font-bold rounded-xl transition-all flex items-center justify-center gap-2">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 13.255A23.931 23.931 0 0112 15c-3.183 0-6.22-.62-9-1.745M16 6V4a2 2 0 00-2-2h-4a2 2 0 00-2 2v2m4 6h.01M5 20h14a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/>
            </svg>
            <span>Status Karir & Pekerjaan</span>
        </button>

        <button type="button" @click="tab = 'security'"
                :class="tab === 'security' ? 'bg-primary-600 text-white shadow-sm' : 'text-slate-600 hover:text-slate-900 hover:bg-slate-100'"
                class="flex-1 min-w-[120px] py-2.5 px-4 text-xs font-bold rounded-xl transition-all flex items-center justify-center gap-2">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/>
            </svg>
            <span>Keamanan Akun</span>
        </button>
    </div>

    <!-- TAB 1: BIODATA FORM -->
    <div class="bg-white rounded-3xl p-6 sm:p-8 border border-slate-200/90 shadow-xs" x-show="tab === 'biodata'">
        <form method="POST" action="" enctype="multipart/form-data" class="space-y-6">
            <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
            <input type="hidden" name="form_action" value="biodata">

            <!-- Avatar & Overview Row -->
            <div class="flex flex-col sm:flex-row items-center sm:items-start gap-6 pb-6 border-b border-slate-100">
                <div class="relative group">
                    <div class="w-24 h-24 rounded-3xl bg-slate-100 border-2 border-slate-200 overflow-hidden flex items-center justify-center text-slate-400 font-bold text-2xl shadow-sm">
                        <?php if (!empty($alumni['foto_profil'])): ?>
                            <img src="<?= base_url('/' . e($alumni['foto_profil'])) ?>" alt="Foto Profil" class="w-full h-full object-cover">
                        <?php else: ?>
                            <?= e(getInitials($alumni['nama_lengkap'] ?? 'A')) ?>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="flex-1 text-center sm:text-left">
                    <h3 class="text-lg font-bold text-slate-900"><?= e($alumni['nama_lengkap']) ?></h3>
                    <p class="text-xs text-slate-500 mt-0.5">
                        Alumni <?= e($alumni['jurusan'] ?? 'SMK Pasundan 2') ?> &bull; Lulusan <?= e($alumni['tahun_lulus'] ?? '-') ?>
                    </p>
                    
                    <div class="mt-3">
                        <label class="inline-flex items-center gap-2 px-3.5 py-1.5 rounded-xl border border-slate-200 bg-slate-50 hover:bg-white text-slate-700 text-xs font-semibold cursor-pointer transition-all shadow-2xs">
                            <svg class="w-4 h-4 text-primary-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                            </svg>
                            <span>Ganti Foto Profil</span>
                            <input type="file" name="foto_profil" accept="image/jpeg,image/png,image/webp" class="hidden">
                        </label>
                        <span class="block sm:inline sm:ml-2 text-[11px] text-slate-400 mt-1 sm:mt-0">Maks. 2MB (JPG, PNG, WebP)</span>
                    </div>
                </div>
            </div>

            <!-- Nama Lengkap & NISN -->
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1.5">
                        Nama Lengkap <span class="text-rose-500">*</span>
                    </label>
                    <input type="text" name="nama_lengkap" value="<?= e($alumni['nama_lengkap'] ?? '') ?>" required
                           class="w-full px-4 py-2.5 text-sm bg-slate-50 border border-slate-200 rounded-xl focus:ring-2 focus:ring-primary-500/20 focus:border-primary-600 focus:bg-white transition-all">
                </div>

                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1.5">
                        NISN (Nomor Induk Siswa Nasional)
                    </label>
                    <input type="text" name="nisn" value="<?= e($alumni['nisn'] ?? '') ?>" placeholder="10 digit NISN"
                           class="w-full px-4 py-2.5 text-sm bg-slate-50 border border-slate-200 rounded-xl focus:ring-2 focus:ring-primary-500/20 focus:border-primary-600 focus:bg-white transition-all">
                </div>
            </div>

            <!-- NIK & Jenis Kelamin -->
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1.5">
                        NIK (KTP)
                    </label>
                    <input type="text" name="nik" value="<?= e($alumni['nik'] ?? '') ?>" placeholder="16 digit NIK"
                           class="w-full px-4 py-2.5 text-sm bg-slate-50 border border-slate-200 rounded-xl focus:ring-2 focus:ring-primary-500/20 focus:border-primary-600 focus:bg-white transition-all">
                </div>

                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1.5">
                        Jenis Kelamin
                    </label>
                    <div class="flex items-center gap-6 mt-2">
                        <label class="flex items-center gap-2 text-xs font-semibold text-slate-700 cursor-pointer">
                            <input type="radio" name="jenis_kelamin" value="L" <?= ($alumni['jenis_kelamin'] ?? '') === 'L' ? 'checked' : '' ?> class="text-primary-600 focus:ring-primary-500">
                            <span>Laki-laki</span>
                        </label>
                        <label class="flex items-center gap-2 text-xs font-semibold text-slate-700 cursor-pointer">
                            <input type="radio" name="jenis_kelamin" value="P" <?= ($alumni['jenis_kelamin'] ?? '') === 'P' ? 'checked' : '' ?> class="text-primary-600 focus:ring-primary-500">
                            <span>Perempuan</span>
                        </label>
                    </div>
                </div>
            </div>

            <!-- Tempat & Tanggal Lahir -->
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1.5">
                        Tempat Lahir
                    </label>
                    <input type="text" name="tempat_lahir" value="<?= e($alumni['tempat_lahir'] ?? '') ?>" placeholder="Kota kelahiran"
                           class="w-full px-4 py-2.5 text-sm bg-slate-50 border border-slate-200 rounded-xl focus:ring-2 focus:ring-primary-500/20 focus:border-primary-600 focus:bg-white transition-all">
                </div>

                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1.5">
                        Tanggal Lahir
                    </label>
                    <input type="date" name="tanggal_lahir" value="<?= e($alumni['tanggal_lahir'] ?? '') ?>"
                           class="w-full px-4 py-2.5 text-sm bg-slate-50 border border-slate-200 rounded-xl focus:ring-2 focus:ring-primary-500/20 focus:border-primary-600 focus:bg-white transition-all text-slate-700">
                </div>
            </div>

            <!-- No HP / WhatsApp & Alamat Domisili -->
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1.5">
                        No. HP / WhatsApp
                    </label>
                    <input type="text" name="no_hp" value="<?= e($alumni['no_hp'] ?? '') ?>" placeholder="08xxxxxxxxxx"
                           class="w-full px-4 py-2.5 text-sm bg-slate-50 border border-slate-200 rounded-xl focus:ring-2 focus:ring-primary-500/20 focus:border-primary-600 focus:bg-white transition-all">
                </div>

                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1.5">
                        Alamat Domisili Saat Ini
                    </label>
                    <textarea name="alamat" rows="2" placeholder="Nama jalan, RT/RW, Kelurahan, Kota"
                              class="w-full px-4 py-2.5 text-sm bg-slate-50 border border-slate-200 rounded-xl focus:ring-2 focus:ring-primary-500/20 focus:border-primary-600 focus:bg-white transition-all"><?= e($alumni['alamat'] ?? '') ?></textarea>
                </div>
            </div>

            <!-- Privacy Setting -->
            <div class="p-4 bg-slate-50 rounded-2xl border border-slate-100 flex items-center justify-between">
                <div>
                    <h4 class="text-xs font-bold text-slate-900">Visibilitas di Direktori Alumni Publik</h4>
                    <p class="text-[11px] text-slate-500 mt-0.5">Izinkan nama dan kontak Anda dapat dilihat oleh sesama alumni di portal</p>
                </div>
                <label class="relative inline-flex items-center cursor-pointer">
                    <input type="checkbox" name="is_public" value="1" <?= (!empty($alumni['is_public'])) ? 'checked' : '' ?> class="sr-only peer">
                    <div class="w-11 h-6 bg-slate-200 peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-slate-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-primary-600"></div>
                </label>
            </div>

            <!-- Submit -->
            <div class="flex justify-end pt-2">
                <button type="submit" class="px-6 py-3 bg-primary-600 hover:bg-primary-700 text-white font-bold text-xs rounded-xl shadow-md shadow-primary-600/25 transition-all">
                    Simpan Perubahan Biodata
                </button>
            </div>
        </form>
    </div>

    <!-- TAB 2: CAREER & TRACER STUDY FORM -->
    <div class="bg-white rounded-3xl p-6 sm:p-8 border border-slate-200/90 shadow-xs" x-show="tab === 'career'" x-cloak>
        <form method="POST" action="" class="space-y-6">
            <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
            <input type="hidden" name="form_action" value="career">

            <div class="border-b border-slate-100 pb-4">
                <h3 class="text-lg font-bold text-slate-900">Status Karir & Aktivitas Saat Ini</h3>
                <p class="text-xs text-slate-500 mt-0.5">Pilih status utama Anda untuk disinkronkan ke database Tracer Study sekolah</p>
            </div>

            <!-- Status Karir Radio Cards -->
            <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
                <!-- Bekerja -->
                <label class="relative flex flex-col items-center justify-center p-4 rounded-2xl border-2 cursor-pointer transition-all text-center"
                       :class="careerStatus === 'bekerja' ? 'border-emerald-500 bg-emerald-50/50 shadow-xs' : 'border-slate-200 hover:border-slate-300 bg-white'">
                    <input type="radio" name="status_utama" value="bekerja" x-model="careerStatus" class="sr-only">
                    <span class="text-2xl mb-1.5">💼</span>
                    <span class="text-xs font-bold text-slate-900">Bekerja</span>
                    <span class="text-[10px] text-slate-400 mt-0.5">Karyawan / Instansi</span>
                </label>

                <!-- Kuliah -->
                <label class="relative flex flex-col items-center justify-center p-4 rounded-2xl border-2 cursor-pointer transition-all text-center"
                       :class="careerStatus === 'kuliah' ? 'border-blue-500 bg-blue-50/50 shadow-xs' : 'border-slate-200 hover:border-slate-300 bg-white'">
                    <input type="radio" name="status_utama" value="kuliah" x-model="careerStatus" class="sr-only">
                    <span class="text-2xl mb-1.5">🎓</span>
                    <span class="text-xs font-bold text-slate-900">Kuliah</span>
                    <span class="text-[10px] text-slate-400 mt-0.5">Studi Lanjut PT</span>
                </label>

                <!-- Wirausaha -->
                <label class="relative flex flex-col items-center justify-center p-4 rounded-2xl border-2 cursor-pointer transition-all text-center"
                       :class="careerStatus === 'wirausaha' ? 'border-purple-500 bg-purple-50/50 shadow-xs' : 'border-slate-200 hover:border-slate-300 bg-white'">
                    <input type="radio" name="status_utama" value="wirausaha" x-model="careerStatus" class="sr-only">
                    <span class="text-2xl mb-1.5">🚀</span>
                    <span class="text-xs font-bold text-slate-900">Wirausaha</span>
                    <span class="text-[10px] text-slate-400 mt-0.5">Owner / Bisnis</span>
                </label>

                <!-- Mencari Kerja -->
                <label class="relative flex flex-col items-center justify-center p-4 rounded-2xl border-2 cursor-pointer transition-all text-center"
                       :class="careerStatus === 'mencari_kerja' ? 'border-amber-500 bg-amber-50/50 shadow-xs' : 'border-slate-200 hover:border-slate-300 bg-white'">
                    <input type="radio" name="status_utama" value="mencari_kerja" x-model="careerStatus" class="sr-only">
                    <span class="text-2xl mb-1.5">🔍</span>
                    <span class="text-xs font-bold text-slate-900">Mencari Kerja</span>
                    <span class="text-[10px] text-slate-400 mt-0.5">Job Seeker</span>
                </label>
            </div>

            <!-- CONDITIONAL: BEKERJA -->
            <div x-show="careerStatus === 'bekerja'" class="p-5 rounded-2xl bg-emerald-50/40 border border-emerald-100 space-y-4">
                <h4 class="text-xs font-bold uppercase tracking-wider text-emerald-800">Rincian Tempat Kerja</h4>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Nama Perusahaan / Instansi</label>
                        <input type="text" name="nama_perusahaan" value="<?= e($alumni['nama_perusahaan'] ?? '') ?>" placeholder="PT..."
                               class="w-full px-3.5 py-2 text-sm bg-white border border-slate-200 rounded-xl focus:border-emerald-600 focus:ring-1 focus:ring-emerald-600">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Posisi / Jabatan</label>
                        <input type="text" name="posisi" value="<?= e($alumni['posisi'] ?? '') ?>" placeholder="Staff IT / Teknisi..."
                               class="w-full px-3.5 py-2 text-sm bg-white border border-slate-200 rounded-xl focus:border-emerald-600 focus:ring-1 focus:ring-emerald-600">
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Rentang Gaji / Pendapatan</label>
                        <select name="gaji_range" class="w-full px-3.5 py-2 text-sm bg-white border border-slate-200 rounded-xl text-slate-700">
                            <option value="">Pilih Rentang Gaji</option>
                            <option value="< Rp 2.500.000" <?= ($alumni['gaji_range'] ?? '') === '< Rp 2.500.000' ? 'selected' : '' ?>>&lt; Rp 2.500.000</option>
                            <option value="Rp 2.500.000 - Rp 4.000.000" <?= ($alumni['gaji_range'] ?? '') === 'Rp 2.500.000 - Rp 4.000.000' ? 'selected' : '' ?>>Rp 2.500.000 - Rp 4.000.000 (UMR)</option>
                            <option value="Rp 4.000.000 - Rp 7.000.000" <?= ($alumni['gaji_range'] ?? '') === 'Rp 4.000.000 - Rp 7.000.000' ? 'selected' : '' ?>>Rp 4.000.000 - Rp 7.000.000</option>
                            <option value="> Rp 7.000.000" <?= ($alumni['gaji_range'] ?? '') === '> Rp 7.000.000' ? 'selected' : '' ?>>&gt; Rp 7.000.000</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Kota / Lokasi Kantor</label>
                        <input type="text" name="alamat_perusahaan" value="<?= e($alumni['alamat_perusahaan'] ?? '') ?>" placeholder="Bandung, Jakarta, dll."
                               class="w-full px-3.5 py-2 text-sm bg-white border border-slate-200 rounded-xl">
                    </div>
                </div>
            </div>

            <!-- CONDITIONAL: KULIAH -->
            <div x-show="careerStatus === 'kuliah'" x-cloak class="p-5 rounded-2xl bg-blue-50/40 border border-blue-100 space-y-4">
                <h4 class="text-xs font-bold uppercase tracking-wider text-blue-800">Rincian Perguruan Tinggi</h4>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Nama Universitas / Politeknik</label>
                        <input type="text" name="nama_pt" value="<?= e($alumni['nama_pt'] ?? '') ?>" placeholder="Universitas Pasundan, ITB, dll."
                               class="w-full px-3.5 py-2 text-sm bg-white border border-slate-200 rounded-xl focus:border-blue-600 focus:ring-1 focus:ring-blue-600">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Program Studi / Jurusan</label>
                        <input type="text" name="jurusan_pt" value="<?= e($alumni['jurusan_pt'] ?? '') ?>" placeholder="Teknik Informatika, Manajemen, dll."
                               class="w-full px-3.5 py-2 text-sm bg-white border border-slate-200 rounded-xl focus:border-blue-600 focus:ring-1 focus:ring-blue-600">
                    </div>
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Jenjang Pendidikan</label>
                    <select name="jenjang" class="w-full sm:w-64 px-3.5 py-2 text-sm bg-white border border-slate-200 rounded-xl text-slate-700">
                        <option value="">Pilih Jenjang</option>
                        <option value="D3" <?= ($alumni['jenjang'] ?? '') === 'D3' ? 'selected' : '' ?>>D3 (Diploma 3)</option>
                        <option value="D4" <?= ($alumni['jenjang'] ?? '') === 'D4' ? 'selected' : '' ?>>D4 (Sarjana Terapan)</option>
                        <option value="S1" <?= ($alumni['jenjang'] ?? '') === 'S1' ? 'selected' : '' ?>>S1 (Sarjana)</option>
                    </select>
                </div>
            </div>

            <!-- CONDITIONAL: WIRAUSAHA -->
            <div x-show="careerStatus === 'wirausaha'" x-cloak class="p-5 rounded-2xl bg-purple-50/40 border border-purple-100 space-y-4">
                <h4 class="text-xs font-bold uppercase tracking-wider text-purple-800">Rincian Usaha Mandiri</h4>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Nama Usaha / Brand</label>
                        <input type="text" name="nama_usaha" value="<?= e($alumni['nama_usaha'] ?? '') ?>" placeholder="Nama toko / studio / workshop"
                               class="w-full px-3.5 py-2 text-sm bg-white border border-slate-200 rounded-xl focus:border-purple-600 focus:ring-1 focus:ring-purple-600">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Bidang Bisnis / Usaha</label>
                        <input type="text" name="bidang_usaha" value="<?= e($alumni['bidang_usaha'] ?? '') ?>" placeholder="Kuliner, Service Komputer, Desain..."
                               class="w-full px-3.5 py-2 text-sm bg-white border border-slate-200 rounded-xl focus:border-purple-600 focus:ring-1 focus:ring-purple-600">
                    </div>
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Estimasi Omset per Bulan</label>
                    <input type="text" name="omset" value="<?= e($alumni['omset'] ?? '') ?>" placeholder="Rp..."
                           class="w-full sm:w-64 px-3.5 py-2 text-sm bg-white border border-slate-200 rounded-xl">
                </div>
            </div>

            <!-- EVALUASI RELEVANSI KOMPETENSI (1-5 Scale) -->
            <div class="p-5 bg-slate-50 rounded-2xl border border-slate-100 space-y-3">
                <label class="block text-xs font-bold text-slate-800">
                    Seberapa relevan ilmu/keterampilan dari SMK Pasundan 2 dengan aktivitas karir Anda saat ini?
                </label>
                <div class="flex items-center gap-4">
                    <?php 
                    $currRel = (int)($alumni['relevansi_kompetensi'] ?? 4);
                    for ($r = 1; $r <= 5; $r++): 
                    ?>
                        <label class="flex items-center gap-1.5 cursor-pointer">
                            <input type="radio" name="relevansi_kompetensi" value="<?= $r ?>" <?= $currRel === $r ? 'checked' : '' ?> class="text-primary-600 focus:ring-primary-500">
                            <span class="text-xs font-bold text-slate-700"><?= $r ?> ⭐</span>
                        </label>
                    <?php endfor; ?>
                </div>
                <p class="text-[11px] text-slate-400">1 = Sangat Tidak Relevan &bull; 5 = Sangat Relevan Sesuai Jurusan</p>
            </div>

            <!-- Testimoni / Pesan untuk Sekolah -->
            <div>
                <label class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1.5">
                    Testimoni / Kesan & Pesan untuk Adik Tingkat & Sekolah
                </label>
                <textarea name="testimoni" rows="3" placeholder="Bagikan pengalaman Anda selama bersekolah di SMK Pasundan 2..."
                          class="w-full px-4 py-2.5 text-sm bg-slate-50 border border-slate-200 rounded-xl focus:ring-2 focus:ring-primary-500/20 focus:border-primary-600 focus:bg-white transition-all"><?= e($alumni['testimoni'] ?? '') ?></textarea>
            </div>

            <!-- Submit Career -->
            <div class="flex justify-end pt-2">
                <button type="submit" class="px-6 py-3 bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-xs rounded-xl shadow-md shadow-emerald-600/25 transition-all">
                    Simpan Status Karir
                </button>
            </div>
        </form>
    </div>

    <!-- TAB 3: SECURITY / PASSWORD FORM -->
    <div class="bg-white rounded-3xl p-6 sm:p-8 border border-slate-200/90 shadow-xs" x-show="tab === 'security'" x-cloak>
        <form method="POST" action="" class="space-y-5 max-w-md">
            <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
            <input type="hidden" name="form_action" value="password">

            <div class="border-b border-slate-100 pb-3 mb-4">
                <h3 class="text-lg font-bold text-slate-900">Ubah Kata Sandi</h3>
                <p class="text-xs text-slate-500 mt-0.5">Pastikan kata sandi baru Anda kuat dan sulit ditebak</p>
            </div>

            <div>
                <label class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1.5">
                    Kata Sandi Saat Ini <span class="text-rose-500">*</span>
                </label>
                <input type="password" name="current_password" placeholder="Masukkan sandi lama Anda" required
                       class="w-full px-4 py-2.5 text-sm bg-slate-50 border border-slate-200 rounded-xl focus:ring-2 focus:ring-primary-500/20 focus:border-primary-600 focus:bg-white transition-all">
            </div>

            <div>
                <label class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1.5">
                    Kata Sandi Baru <span class="text-rose-500">*</span>
                </label>
                <input type="password" name="new_password" placeholder="Minimal 6 karakter" required
                       class="w-full px-4 py-2.5 text-sm bg-slate-50 border border-slate-200 rounded-xl focus:ring-2 focus:ring-primary-500/20 focus:border-primary-600 focus:bg-white transition-all">
            </div>

            <div>
                <label class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1.5">
                    Ulangi Kata Sandi Baru <span class="text-rose-500">*</span>
                </label>
                <input type="password" name="confirm_password" placeholder="Konfirmasi kata sandi baru" required
                       class="w-full px-4 py-2.5 text-sm bg-slate-50 border border-slate-200 rounded-xl focus:ring-2 focus:ring-primary-500/20 focus:border-primary-600 focus:bg-white transition-all">
            </div>

            <div class="pt-2">
                <button type="submit" class="px-6 py-3 bg-primary-600 hover:bg-primary-700 text-white font-bold text-xs rounded-xl shadow-md shadow-primary-600/25 transition-all">
                    Perbarui Kata Sandi
                </button>
            </div>
        </form>
    </div>

</div>

<?php require_once __DIR__ . '/../../templates/footer_sidebar.php'; ?>

</body>
</html>
