<?php
/**
 * =====================================================
 * LOGIN PAGE
 * Portal Alumni SMK Pasundan 2 Bandung
 * Modernized & Secure UI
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

$returnJob = filter_input(INPUT_GET, 'lowongan', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$errors = [];
$old = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    // Validate CSRF
    if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
        $errors[] = 'Token keamanan tidak valid. Silakan refresh halaman.';
    } else {
        $old = ['email' => $email];

        // Validate
        if (empty($email)) {
            $errors[] = 'Email harus diisi.';
        }
        if (empty($password)) {
            $errors[] = 'Password harus diisi.';
        }

        if (empty($errors)) {
            $result = authenticateUser($email, $password);

            if ($result['success']) {
                $userObj = $result['user'] ?? $result['data'] ?? [];
                $userRole = $userObj['role'] ?? getUserRole();
                $userName = $userObj['nama'] ?? $userObj['name'] ?? getUserName();

                // Login successful
                $redirectUrl = match ($userRole) {
                    'admin' => base_url('/admin/dashboard'),
                    'alumni' => base_url($returnJob ? '/lowongan/detail?id=' . $returnJob : '/alumni/dashboard'),
                    'perusahaan' => base_url('/perusahaan/dashboard'),
                    default => base_url('/')
                };

                setFlash('success', 'Login berhasil! Selamat datang, ' . e($userName) . '.');
                header('Location: ' . $redirectUrl);
                exit;
            } else {
                $errors[] = $result['message'];
            }
        }
    }
}

$csrfToken = generateCsrfToken();
$pageTitle = 'Masuk ke Portal';
?>
<?php require_once __DIR__ . '/../../templates/header.php'; ?>

<section class="relative min-h-[calc(100vh-140px)] flex items-center justify-center py-16 px-4 sm:px-6 lg:px-8 bg-slate-50 overflow-hidden">
    <!-- Ambient Background Blobs -->
    <div class="absolute top-1/4 left-1/2 -translate-x-1/2 -translate-y-1/2 w-[600px] h-[400px] bg-primary-100/60 rounded-full blur-3xl pointer-events-none -z-10"></div>
    <div class="absolute bottom-10 right-10 w-80 h-80 bg-emerald-100/40 rounded-full blur-3xl pointer-events-none -z-10"></div>

    <div class="w-full max-w-md relative z-10" x-data="{ showPass: false }">
        
        <!-- Header / School Logo -->
        <div class="text-center mb-8">
            <div class="inline-flex items-center justify-center w-16 h-16 rounded-2xl bg-primary-600 text-white shadow-xl shadow-primary-600/25 mb-4 transform hover:scale-105 transition-transform">
                <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 14l9-5-9-5-9 5 9 5z"/>
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 14l6.16-3.422a12.083 12.083 0 01.665 6.479A11.952 11.952 0 0012 20.055a11.952 11.952 0 00-6.824-2.998 12.078 12.078 0 01.665-6.479L12 14z"/>
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 14l9-5-9-5-9 5 9 5zm0 0v6"/>
                </svg>
            </div>
            <h1 class="text-2xl sm:text-3xl font-black text-slate-900 tracking-tight">Selamat Datang Kembali</h1>
            <p class="text-sm text-slate-500 mt-1">Masuk ke Portal Alumni & Tracer Study SMK Pasundan 2</p>
        </div>

        <!-- Main Card -->
        <div class="bg-white rounded-3xl shadow-xl shadow-slate-200/60 border border-slate-200/90 p-8 sm:p-9 transition-all">
            
            <?php if (!empty($errors)): ?>
                <div class="bg-rose-50 border border-rose-200/80 text-rose-700 rounded-2xl p-4 mb-6 shadow-xs animate-shake">
                    <div class="flex items-center gap-2 mb-1.5">
                        <svg class="w-5 h-5 flex-shrink-0 text-rose-600" fill="currentColor" viewBox="0 0 20 20">
                            <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zM8.707 7.293a1 1 0 00-1.414 1.414L8.586 10l-1.293 1.293a1 1 0 101.414 1.414L10 11.414l1.293 1.293a1 1 0 001.414-1.414L11.414 10l1.293-1.293a1 1 0 00-1.414-1.414L10 8.586 8.707 7.293z" clip-rule="evenodd"/>
                        </svg>
                        <span class="font-bold text-sm">Gagal Masuk</span>
                    </div>
                    <ul class="list-disc list-inside text-xs space-y-1 text-rose-600 ml-1">
                        <?php foreach ($errors as $error): ?>
                            <li><?= e($error) ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>

            <form method="POST" action="" class="space-y-5">
                <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">

                <!-- Email Input -->
                <div>
                    <label for="email" class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-2">
                        Alamat Email
                    </label>
                    <div class="relative">
                        <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-slate-400">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 12a4 4 0 10-8 0 4 4 0 008 0zm0 0v1.5a2.5 2.5 0 005 0V12a9 9 0 10-9 9m4.5-1.206a8.959 8.959 0 01-4.5 1.207"/>
                            </svg>
                        </div>
                        <input type="email"
                               id="email"
                               name="email"
                               value="<?= e($old['email'] ?? '') ?>"
                               placeholder="nama@email.com"
                               required
                               autofocus
                               class="w-full pl-11 pr-4 py-3 text-sm bg-slate-50 border border-slate-200 rounded-xl focus:ring-2 focus:ring-primary-500/20 focus:border-primary-600 focus:bg-white transition-all text-slate-900 placeholder:text-slate-400">
                    </div>
                </div>

                <!-- Password Input -->
                <div>
                    <div class="flex items-center justify-between mb-2">
                        <label for="password" class="block text-xs font-bold uppercase tracking-wider text-slate-700">
                            Kata Sandi
                        </label>
                    </div>
                    <div class="relative">
                        <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-slate-400">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/>
                            </svg>
                        </div>
                        <input :type="showPass ? 'text' : 'password'"
                               id="password"
                               name="password"
                               placeholder="••••••••"
                               required
                               class="w-full pl-11 pr-11 py-3 text-sm bg-slate-50 border border-slate-200 rounded-xl focus:ring-2 focus:ring-primary-500/20 focus:border-primary-600 focus:bg-white transition-all text-slate-900 placeholder:text-slate-400">
                        <button type="button"
                                @click="showPass = !showPass"
                                class="absolute inset-y-0 right-0 pr-3.5 flex items-center text-slate-400 hover:text-slate-600 transition-colors focus:outline-none">
                            <!-- Eye icon -->
                            <svg x-show="!showPass" class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                            </svg>
                            <!-- Eye off icon -->
                            <svg x-show="showPass" x-cloak class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l3.59 3.59m0 0A9.953 9.953 0 0112 5c4.478 0 8.268 2.943 9.543 7a10.025 10.025 0 01-4.132 5.411m0 0L21 21"/>
                            </svg>
                        </button>
                    </div>
                </div>

                <!-- Remember Me -->
                <div class="flex items-center justify-between pt-1">
                    <label class="flex items-center gap-2.5 cursor-pointer select-none">
                        <input type="checkbox" name="remember" class="w-4 h-4 text-primary-600 border-slate-300 rounded focus:ring-primary-500">
                        <span class="text-xs text-slate-600 font-medium">Ingat saya di perangkat ini</span>
                    </label>
                    <span class="text-xs text-slate-400">Bantuan Hubungi Admin</span>
                </div>

                <!-- Submit Button -->
                <button type="submit"
                        class="w-full py-3.5 px-4 bg-primary-600 hover:bg-primary-700 active:scale-[0.99] text-white font-bold text-sm rounded-xl shadow-md shadow-primary-600/30 hover:shadow-lg hover:shadow-primary-600/40 transition-all duration-200 flex items-center justify-center gap-2">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 16l-4-4m0 0l4-4m-4 4h14m-5 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h7a3 3 0 013 3v1"/>
                    </svg>
                    <span>Masuk ke Akun</span>
                </button>
            </form>

            <!-- Divider -->
            <div class="relative my-7">
                <div class="absolute inset-0 flex items-center">
                    <div class="w-full border-t border-slate-200"></div>
                </div>
                <div class="relative flex justify-center text-xs">
                    <span class="px-3 bg-white text-slate-400 font-medium">Belum memiliki akun?</span>
                </div>
            </div>

            <!-- Registration Options -->
            <div class="grid grid-cols-2 gap-3 text-center">
                <a href="<?= base_url('/register?role=alumni') ?>" 
                   class="py-2.5 px-3 rounded-xl border border-slate-200 bg-slate-50 hover:bg-white hover:border-primary-300 hover:text-primary-700 text-xs font-semibold text-slate-700 transition-all">
                    Daftar Alumni
                </a>
                <a href="<?= base_url('/register?role=perusahaan') ?>" 
                   class="py-2.5 px-3 rounded-xl border border-slate-200 bg-slate-50 hover:bg-white hover:border-primary-300 hover:text-primary-700 text-xs font-semibold text-slate-700 transition-all">
                    Daftar Mitra PT
                </a>
            </div>
        </div>

        <!-- Info Note Footer -->
        <div class="mt-6 text-center text-xs text-slate-400">
            <p>Sistem Informasi Terpadu Alumni & Tracer Study &copy; <?= date('Y') ?></p>
            <p class="mt-0.5">SMK Pasundan 2 Bandung &bull; Terakreditasi A</p>
        </div>

    </div>
</section>

<?php require_once __DIR__ . '/../../templates/footer.php'; ?>
