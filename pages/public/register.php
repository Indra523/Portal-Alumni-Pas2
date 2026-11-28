<?php
/**
 * =====================================================
 * REGISTRATION PAGE - Portal Alumni SMK Pasundan 2 Bandung
 * Modern Tailwind CSS & Responsive Multi-Role Registration
 * =====================================================
 */

// Redirect if already logged in
if (isLoggedIn()) {
    $dashboardUrl = match (getUserRole()) {
        'admin' => base_url('/admin/dashboard'),
        'alumni' => base_url('/alumni/dashboard'),
        'perusahaan' => base_url('/perusahaan/dashboard'),
        default => base_url('/')
    };
    header('Location: ' . $dashboardUrl);
    exit;
}

$errors = [];
$old = [];
$activeTab = $_GET['role'] ?? 'alumni';
if (!in_array($activeTab, ['alumni', 'perusahaan'])) {
    $activeTab = 'alumni';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $activeTab = ($_POST['tab'] ?? '') === 'perusahaan' ? 'perusahaan' : 'alumni';

    if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
        $errors['general'] = 'Token keamanan tidak valid. Silakan refresh halaman.';
    } else {
        $old = $_POST;

        if ($activeTab === 'alumni') {
            // Alumni Validation
            $nama_lengkap = trim($_POST['nama_lengkap'] ?? '');
            $nisn = trim($_POST['nisn'] ?? '');
            $tahun_lulus = trim($_POST['tahun_lulus'] ?? '');
            $jurusan = trim($_POST['jurusan'] ?? '');
            $no_hp = trim($_POST['no_hp'] ?? '');
            $email = trim($_POST['email'] ?? '');
            $password = $_POST['password'] ?? '';
            $password_confirm = $_POST['password_confirm'] ?? '';

            if (empty($nama_lengkap)) {
                $errors['nama_lengkap'] = 'Nama lengkap harus diisi.';
            } elseif (strlen($nama_lengkap) < 3) {
                $errors['nama_lengkap'] = 'Nama lengkap minimal 3 karakter.';
            }

            if (empty($nisn)) {
                $errors['nisn'] = 'NISN harus diisi.';
            } elseif (!is_numeric($nisn)) {
                $errors['nisn'] = 'NISN harus berupa angka.';
            }

            if (empty($tahun_lulus)) {
                $errors['tahun_lulus'] = 'Tahun lulus harus dipilih.';
            }

            if (empty($jurusan)) {
                $errors['jurusan'] = 'Jurusan harus dipilih.';
            }

            if (empty($email)) {
                $errors['email'] = 'Email harus diisi.';
            } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $errors['email'] = 'Format email tidak valid.';
            }

            if (empty($password)) {
                $errors['password'] = 'Password harus diisi.';
            } elseif (strlen($password) < 6) {
                $errors['password'] = 'Password minimal 6 karakter.';
            }

            if ($password !== $password_confirm) {
                $errors['password_confirm'] = 'Konfirmasi password tidak cocok.';
            }

            if (empty($errors)) {
                $result = registerUser([
                    'role' => 'alumni',
                    'nama_lengkap' => $nama_lengkap,
                    'nisn' => $nisn,
                    'tahun_lulus' => $tahun_lulus,
                    'jurusan' => $jurusan,
                    'no_hp' => $no_hp,
                    'email' => $email,
                    'password' => $password,
                ]);

                if ($result['success']) {
                    setFlash('success', 'Pendaftaran alumni berhasil! Akun Anda sedang diverifikasi admin. Anda dapat mencoba login setelah disetujui.');
                    header('Location: ' . base_url('/login'));
                    exit;
                } else {
                    $errors['general'] = $result['message'];
                }
            }
        } elseif ($activeTab === 'perusahaan') {
            // Company Validation
            $nama_perusahaan = trim($_POST['nama_perusahaan'] ?? '');
            $contact_person = trim($_POST['contact_person'] ?? '');
            $bidang_usaha = trim($_POST['bidang_usaha'] ?? '');
            $no_telp = trim($_POST['no_telp'] ?? '');
            $email = trim($_POST['email'] ?? '');
            $password = $_POST['password'] ?? '';
            $password_confirm = $_POST['password_confirm'] ?? '';

            if (empty($nama_perusahaan)) {
                $errors['nama_perusahaan'] = 'Nama perusahaan harus diisi.';
            }
            if (empty($contact_person)) {
                $errors['contact_person'] = 'Nama PIC / Contact Person harus diisi.';
            }
            if (empty($bidang_usaha)) {
                $errors['bidang_usaha'] = 'Bidang usaha harus dipilih.';
            }
            if (empty($email)) {
                $errors['email'] = 'Email resmi perusahaan harus diisi.';
            } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $errors['email'] = 'Format email tidak valid.';
            }
            if (empty($password)) {
                $errors['password'] = 'Password harus diisi.';
            } elseif (strlen($password) < 6) {
                $errors['password'] = 'Password minimal 6 karakter.';
            }
            if ($password !== $password_confirm) {
                $errors['password_confirm'] = 'Konfirmasi password tidak cocok.';
            }

            if (empty($errors)) {
                $result = registerUser([
                    'role' => 'perusahaan',
                    'nama_perusahaan' => $nama_perusahaan,
                    'contact_person' => $contact_person,
                    'bidang_usaha' => $bidang_usaha,
                    'no_telp' => $no_telp,
                    'email' => $email,
                    'password' => $password,
                ]);

                if ($result['success']) {
                    setFlash('success', 'Pendaftaran mitra industri berhasil! Administrator sekolah akan segera memverifikasi legalitas perusahaan Anda.');
                    header('Location: ' . base_url('/login'));
                    exit;
                } else {
                    $errors['general'] = $result['message'];
                }
            }
        }
    }
}

$pageTitle = 'Pendaftaran Akun';
$csrfToken = generateCsrfToken();

$jurusanOptions = [
    'Teknik Komputer dan Jaringan (TKJ)',
    'Multimedia (MM)',
    'Akuntansi dan Keuangan Lembaga (AKL)',
    'Otomatisasi dan Tata Kelola Perkantoran (OTKP)',
    'Bisnis Daring dan Pemasaran (BDP)',
    'Perhotelan dan Jasa Pariwisata (Pariwisata)'
];

$bidangUsahaOptions = [
    'Teknologi Informasi & Software',
    'Manufaktur & Rekayasa',
    'Keuangan & Perbankan',
    'Perhotelan & Pariwisata',
    'Retail & E-Commerce',
    'Media, Desain & Komunikasi',
    'Pendidikan & Pelatihan',
    'Kesehatan & Farmasi',
    'Lainnya'
];
?>
<?php require_once __DIR__ . '/../../templates/header.php'; ?>

<section class="py-14 sm:py-18 bg-slate-50 min-h-screen relative overflow-hidden" x-data="{ tab: '<?= e($activeTab) ?>', showPass: false }">
    <!-- Ambient Background Blobs -->
    <div class="absolute top-10 left-1/2 -translate-x-1/2 w-[700px] h-[350px] bg-primary-100/50 rounded-full blur-3xl pointer-events-none -z-10"></div>
    <div class="absolute bottom-10 right-10 w-96 h-96 bg-emerald-100/40 rounded-full blur-3xl pointer-events-none -z-10"></div>

    <div class="max-w-2xl mx-auto px-4 sm:px-6 lg:px-8 relative z-10">
        
        <!-- Header -->
        <div class="text-center mb-8">
            <div class="inline-flex items-center justify-center w-14 h-14 rounded-2xl bg-primary-600 text-white shadow-lg shadow-primary-600/25 mb-4">
                <svg class="w-7 h-7" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18 9v3m0 0v3m0-3h3m-3 0h-3m-2-5a4 4 0 11-8 0 4 4 0 018 0zM3 20a6 6 0 0112 0v1H3v-1z"/>
                </svg>
            </div>
            <h1 class="text-2xl sm:text-3xl font-black text-slate-900 tracking-tight">Buat Akun Portal</h1>
            <p class="text-sm text-slate-500 mt-1 max-w-md mx-auto">
                Bergabunglah ke jaringan alumni dan mitra resmi SMK Pasundan 2 Bandung
            </p>
        </div>

        <!-- Tab Toggle Buttons -->
        <div class="flex p-1.5 bg-slate-200/80 rounded-2xl mb-8 max-w-md mx-auto shadow-inner">
            <button type="button" 
                    @click="tab = 'alumni'" 
                    :class="tab === 'alumni' ? 'bg-white text-primary-700 shadow-sm' : 'text-slate-600 hover:text-slate-900'"
                    class="flex-1 py-2.5 px-4 text-xs sm:text-sm font-bold rounded-xl transition-all flex items-center justify-center gap-2">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 14l9-5-9-5-9 5 9 5z"/>
                </svg>
                <span>Sebagai Alumni</span>
            </button>
            <button type="button" 
                    @click="tab = 'perusahaan'" 
                    :class="tab === 'perusahaan' ? 'bg-white text-primary-700 shadow-sm' : 'text-slate-600 hover:text-slate-900'"
                    class="flex-1 py-2.5 px-4 text-xs sm:text-sm font-bold rounded-xl transition-all flex items-center justify-center gap-2">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/>
                </svg>
                <span>Sebagai Mitra PT</span>
            </button>
        </div>

        <!-- Main Registration Card -->
        <div class="bg-white rounded-3xl shadow-xl shadow-slate-200/60 border border-slate-200/90 p-7 sm:p-9 transition-all">
            
            <?php if (!empty($errors['general'])): ?>
                <div class="bg-rose-50 border border-rose-200 text-rose-700 rounded-2xl p-4 mb-6 shadow-xs flex items-center gap-3">
                    <svg class="w-5 h-5 flex-shrink-0 text-rose-600" fill="currentColor" viewBox="0 0 20 20">
                        <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zM8.707 7.293a1 1 0 00-1.414 1.414L8.586 10l-1.293 1.293a1 1 0 101.414 1.414L10 11.414l1.293 1.293a1 1 0 001.414-1.414L11.414 10l1.293-1.293a1 1 0 00-1.414-1.414L10 8.586 8.707 7.293z" clip-rule="evenodd"/>
                    </svg>
                    <span class="text-xs sm:text-sm font-semibold"><?= e($errors['general']) ?></span>
                </div>
            <?php endif; ?>

            <!-- ALUMNI REGISTRATION FORM -->
            <form method="POST" action="" x-show="tab === 'alumni'" class="space-y-5">
                <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                <input type="hidden" name="tab" value="alumni">

                <div class="border-b border-slate-100 pb-3 mb-4">
                    <h3 class="text-base font-extrabold text-slate-900">Biodata Alumni</h3>
                    <p class="text-xs text-slate-400 mt-0.5">Pastikan NISN dan nama sesuai ijazah kelulusan</p>
                </div>

                <!-- Nama Lengkap -->
                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1.5">
                        Nama Lengkap <span class="text-rose-500">*</span>
                    </label>
                    <input type="text" name="nama_lengkap" value="<?= e($old['nama_lengkap'] ?? '') ?>" placeholder="Sesuai ijazah sekolah" required
                           class="w-full px-4 py-2.5 text-sm bg-slate-50 border border-slate-200 rounded-xl focus:ring-2 focus:ring-primary-500/20 focus:border-primary-600 focus:bg-white transition-all <?= isset($errors['nama_lengkap']) ? 'border-rose-300 bg-rose-50/50' : '' ?>">
                    <?php if (isset($errors['nama_lengkap'])): ?>
                        <p class="text-xs text-rose-600 mt-1"><?= e($errors['nama_lengkap']) ?></p>
                    <?php endif; ?>
                </div>

                <!-- NISN & Tahun Lulus (2 Cols) -->
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1.5">
                            NISN <span class="text-rose-500">*</span>
                        </label>
                        <input type="text" name="nisn" value="<?= e($old['nisn'] ?? '') ?>" placeholder="10 digit nomor NISN" required
                               class="w-full px-4 py-2.5 text-sm bg-slate-50 border border-slate-200 rounded-xl focus:ring-2 focus:ring-primary-500/20 focus:border-primary-600 focus:bg-white transition-all <?= isset($errors['nisn']) ? 'border-rose-300 bg-rose-50/50' : '' ?>">
                        <?php if (isset($errors['nisn'])): ?>
                            <p class="text-xs text-rose-600 mt-1"><?= e($errors['nisn']) ?></p>
                        <?php endif; ?>
                    </div>

                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1.5">
                            Tahun Kelulusan <span class="text-rose-500">*</span>
                        </label>
                        <select name="tahun_lulus" required
                                class="w-full px-4 py-2.5 text-sm bg-slate-50 border border-slate-200 rounded-xl focus:ring-2 focus:ring-primary-500/20 focus:border-primary-600 focus:bg-white transition-all text-slate-700">
                            <option value="">Pilih Tahun Lulus</option>
                            <?php 
                            $currYear = (int)date('Y');
                            for ($y = $currYear; $y >= 2000; $y--): 
                            ?>
                                <option value="<?= $y ?>" <?= ($old['tahun_lulus'] ?? '') == $y ? 'selected' : '' ?>><?= $y ?></option>
                            <?php endfor; ?>
                        </select>
                        <?php if (isset($errors['tahun_lulus'])): ?>
                            <p class="text-xs text-rose-600 mt-1"><?= e($errors['tahun_lulus']) ?></p>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Jurusan -->
                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1.5">
                        Kompetensi Keahlian (Jurusan) <span class="text-rose-500">*</span>
                    </label>
                    <select name="jurusan" required
                            class="w-full px-4 py-2.5 text-sm bg-slate-50 border border-slate-200 rounded-xl focus:ring-2 focus:ring-primary-500/20 focus:border-primary-600 focus:bg-white transition-all text-slate-700">
                        <option value="">Pilih Jurusan Saat SMK</option>
                        <?php foreach ($jurusanOptions as $j): ?>
                            <option value="<?= e($j) ?>" <?= ($old['jurusan'] ?? '') === $j ? 'selected' : '' ?>><?= e($j) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <?php if (isset($errors['jurusan'])): ?>
                        <p class="text-xs text-rose-600 mt-1"><?= e($errors['jurusan']) ?></p>
                    <?php endif; ?>
                </div>

                <!-- No HP (WhatsApp) -->
                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1.5">
                        No. WhatsApp / HP Aktif
                    </label>
                    <input type="text" name="no_hp" value="<?= e($old['no_hp'] ?? '') ?>" placeholder="08xxxxxxxxxx"
                           class="w-full px-4 py-2.5 text-sm bg-slate-50 border border-slate-200 rounded-xl focus:ring-2 focus:ring-primary-500/20 focus:border-primary-600 focus:bg-white transition-all">
                </div>

                <div class="border-b border-slate-100 pb-3 pt-3 mb-4">
                    <h3 class="text-base font-extrabold text-slate-900">Kredensial Akun</h3>
                    <p class="text-xs text-slate-400 mt-0.5">Digunakan untuk masuk ke sistem</p>
                </div>

                <!-- Email -->
                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1.5">
                        Alamat Email <span class="text-rose-500">*</span>
                    </label>
                    <input type="email" name="email" value="<?= e($old['email'] ?? '') ?>" placeholder="nama@email.com" required
                           class="w-full px-4 py-2.5 text-sm bg-slate-50 border border-slate-200 rounded-xl focus:ring-2 focus:ring-primary-500/20 focus:border-primary-600 focus:bg-white transition-all <?= isset($errors['email']) ? 'border-rose-300 bg-rose-50/50' : '' ?>">
                    <?php if (isset($errors['email'])): ?>
                        <p class="text-xs text-rose-600 mt-1"><?= e($errors['email']) ?></p>
                    <?php endif; ?>
                </div>

                <!-- Password & Confirm (2 Cols) -->
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1.5">
                            Kata Sandi <span class="text-rose-500">*</span>
                        </label>
                        <input :type="showPass ? 'text' : 'password'" name="password" placeholder="Minimal 6 karakter" required
                               class="w-full px-4 py-2.5 text-sm bg-slate-50 border border-slate-200 rounded-xl focus:ring-2 focus:ring-primary-500/20 focus:border-primary-600 focus:bg-white transition-all <?= isset($errors['password']) ? 'border-rose-300 bg-rose-50/50' : '' ?>">
                        <?php if (isset($errors['password'])): ?>
                            <p class="text-xs text-rose-600 mt-1"><?= e($errors['password']) ?></p>
                        <?php endif; ?>
                    </div>

                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1.5">
                            Ulangi Sandi <span class="text-rose-500">*</span>
                        </label>
                        <input :type="showPass ? 'text' : 'password'" name="password_confirm" placeholder="Ulangi kata sandi" required
                               class="w-full px-4 py-2.5 text-sm bg-slate-50 border border-slate-200 rounded-xl focus:ring-2 focus:ring-primary-500/20 focus:border-primary-600 focus:bg-white transition-all <?= isset($errors['password_confirm']) ? 'border-rose-300 bg-rose-50/50' : '' ?>">
                        <?php if (isset($errors['password_confirm'])): ?>
                            <p class="text-xs text-rose-600 mt-1"><?= e($errors['password_confirm']) ?></p>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="flex items-center gap-2 pt-1">
                    <input type="checkbox" id="showPassToggleAlumni" @click="showPass = !showPass" class="rounded border-slate-300 text-primary-600 focus:ring-primary-500">
                    <label for="showPassToggleAlumni" class="text-xs text-slate-500 cursor-pointer select-none">Tampilkan kata sandi</label>
                </div>

                <!-- Submit Alumni -->
                <div class="pt-4">
                    <button type="submit" class="w-full py-3.5 px-4 bg-primary-600 hover:bg-primary-700 active:scale-[0.99] text-white font-bold text-sm rounded-xl shadow-md shadow-primary-600/30 transition-all flex items-center justify-center gap-2">
                        <span>Daftar Akun Alumni</span>
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3"/>
                        </svg>
                    </button>
                </div>
            </form>

            <!-- COMPANY REGISTRATION FORM -->
            <form method="POST" action="" x-show="tab === 'perusahaan'" x-cloak class="space-y-5">
                <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                <input type="hidden" name="tab" value="perusahaan">

                <div class="border-b border-slate-100 pb-3 mb-4">
                    <h3 class="text-base font-extrabold text-slate-900">Profil Perusahaan / Mitra Industri</h3>
                    <p class="text-xs text-slate-400 mt-0.5">Daftarkan perusahaan Anda untuk menjaring lulusan terampil</p>
                </div>

                <!-- Nama Perusahaan -->
                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1.5">
                        Nama Perusahaan / Instansi <span class="text-rose-500">*</span>
                    </label>
                    <input type="text" name="nama_perusahaan" value="<?= e($old['nama_perusahaan'] ?? '') ?>" placeholder="PT / CV / Lembaga" required
                           class="w-full px-4 py-2.5 text-sm bg-slate-50 border border-slate-200 rounded-xl focus:ring-2 focus:ring-primary-500/20 focus:border-primary-600 focus:bg-white transition-all <?= isset($errors['nama_perusahaan']) ? 'border-rose-300 bg-rose-50/50' : '' ?>">
                    <?php if (isset($errors['nama_perusahaan'])): ?>
                        <p class="text-xs text-rose-600 mt-1"><?= e($errors['nama_perusahaan']) ?></p>
                    <?php endif; ?>
                </div>

                <!-- Bidang Usaha & PIC (2 Cols) -->
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1.5">
                            Bidang Usaha <span class="text-rose-500">*</span>
                        </label>
                        <select name="bidang_usaha" required
                                class="w-full px-4 py-2.5 text-sm bg-slate-50 border border-slate-200 rounded-xl focus:ring-2 focus:ring-primary-500/20 focus:border-primary-600 focus:bg-white transition-all text-slate-700">
                            <option value="">Pilih Bidang Industri</option>
                            <?php foreach ($bidangUsahaOptions as $b): ?>
                                <option value="<?= e($b) ?>" <?= ($old['bidang_usaha'] ?? '') === $b ? 'selected' : '' ?>><?= e($b) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <?php if (isset($errors['bidang_usaha'])): ?>
                            <p class="text-xs text-rose-600 mt-1"><?= e($errors['bidang_usaha']) ?></p>
                        <?php endif; ?>
                    </div>

                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1.5">
                            Contact Person / PIC <span class="text-rose-500">*</span>
                        </label>
                        <input type="text" name="contact_person" value="<?= e($old['contact_person'] ?? '') ?>" placeholder="Nama HRD / Pengelola" required
                               class="w-full px-4 py-2.5 text-sm bg-slate-50 border border-slate-200 rounded-xl focus:ring-2 focus:ring-primary-500/20 focus:border-primary-600 focus:bg-white transition-all <?= isset($errors['contact_person']) ? 'border-rose-300 bg-rose-50/50' : '' ?>">
                        <?php if (isset($errors['contact_person'])): ?>
                            <p class="text-xs text-rose-600 mt-1"><?= e($errors['contact_person']) ?></p>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- No Telepon Kantor / WA -->
                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1.5">
                        No. Telepon / WhatsApp Perusahaan
                    </label>
                    <input type="text" name="no_telp" value="<?= e($old['no_telp'] ?? '') ?>" placeholder="(022) xxxxxx / 08xxxxxxxxxx"
                           class="w-full px-4 py-2.5 text-sm bg-slate-50 border border-slate-200 rounded-xl focus:ring-2 focus:ring-primary-500/20 focus:border-primary-600 focus:bg-white transition-all">
                </div>

                <div class="border-b border-slate-100 pb-3 pt-3 mb-4">
                    <h3 class="text-base font-extrabold text-slate-900">Kredensial Login Mitra</h3>
                    <p class="text-xs text-slate-400 mt-0.5">Gunakan email kantor atau HRD resmi</p>
                </div>

                <!-- Email Perusahaan -->
                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1.5">
                        Email Resmi Perusahaan <span class="text-rose-500">*</span>
                    </label>
                    <input type="email" name="email" value="<?= e($old['email'] ?? '') ?>" placeholder="hrd@perusahaan.com" required
                           class="w-full px-4 py-2.5 text-sm bg-slate-50 border border-slate-200 rounded-xl focus:ring-2 focus:ring-primary-500/20 focus:border-primary-600 focus:bg-white transition-all <?= isset($errors['email']) ? 'border-rose-300 bg-rose-50/50' : '' ?>">
                    <?php if (isset($errors['email'])): ?>
                        <p class="text-xs text-rose-600 mt-1"><?= e($errors['email']) ?></p>
                    <?php endif; ?>
                </div>

                <!-- Password & Confirm (2 Cols) -->
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1.5">
                            Kata Sandi <span class="text-rose-500">*</span>
                        </label>
                        <input :type="showPass ? 'text' : 'password'" name="password" placeholder="Minimal 6 karakter" required
                               class="w-full px-4 py-2.5 text-sm bg-slate-50 border border-slate-200 rounded-xl focus:ring-2 focus:ring-primary-500/20 focus:border-primary-600 focus:bg-white transition-all <?= isset($errors['password']) ? 'border-rose-300 bg-rose-50/50' : '' ?>">
                        <?php if (isset($errors['password'])): ?>
                            <p class="text-xs text-rose-600 mt-1"><?= e($errors['password']) ?></p>
                        <?php endif; ?>
                    </div>

                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1.5">
                            Ulangi Sandi <span class="text-rose-500">*</span>
                        </label>
                        <input :type="showPass ? 'text' : 'password'" name="password_confirm" placeholder="Ulangi kata sandi" required
                               class="w-full px-4 py-2.5 text-sm bg-slate-50 border border-slate-200 rounded-xl focus:ring-2 focus:ring-primary-500/20 focus:border-primary-600 focus:bg-white transition-all <?= isset($errors['password_confirm']) ? 'border-rose-300 bg-rose-50/50' : '' ?>">
                        <?php if (isset($errors['password_confirm'])): ?>
                            <p class="text-xs text-rose-600 mt-1"><?= e($errors['password_confirm']) ?></p>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="flex items-center gap-2 pt-1">
                    <input type="checkbox" id="showPassToggleCorp" @click="showPass = !showPass" class="rounded border-slate-300 text-primary-600 focus:ring-primary-500">
                    <label for="showPassToggleCorp" class="text-xs text-slate-500 cursor-pointer select-none">Tampilkan kata sandi</label>
                </div>

                <!-- Submit Company -->
                <div class="pt-4">
                    <button type="submit" class="w-full py-3.5 px-4 bg-emerald-600 hover:bg-emerald-700 active:scale-[0.99] text-white font-bold text-sm rounded-xl shadow-md shadow-emerald-600/30 transition-all flex items-center justify-center gap-2">
                        <span>Daftarkan Perusahaan</span>
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3"/>
                        </svg>
                    </button>
                </div>
            </form>

            <!-- Bottom Link -->
            <div class="mt-8 pt-6 border-t border-slate-100 text-center">
                <p class="text-xs sm:text-sm text-slate-500">
                    Sudah memiliki akun terdaftar? 
                    <a href="<?= base_url('/login') ?>" class="font-bold text-primary-600 hover:text-primary-700 underline transition-colors">
                        Masuk di sini
                    </a>
                </p>
            </div>

        </div>

    </div>
</section>

<?php require_once __DIR__ . '/../../templates/footer.php'; ?>
