<?php
/**
 * =====================================================
 * LOGIN PAGE
 * Portal Alumni SMK Pasundan 2 Bandung
 * Modernized & Secure UI
 * =====================================================
 */

$alumniServices = require __DIR__ . '/../../config/alumni_services.php';
$serviceKey = (string) filter_input(INPUT_GET, 'layanan');
$returnService = $alumniServices[$serviceKey] ?? null;
$returnJob = filter_input(INPUT_GET, 'lowongan', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);

// Redirect if already logged in
if (isLoggedIn()) {
    $dashboardUrl = match (getUserRole()) {
        'admin' => base_url('/admin/dashboard'),
        'alumni' => base_url($returnService['path'] ?? '/alumni/dashboard'),
        'perusahaan' => base_url('/perusahaan/dashboard'),
        default => base_url('/')
    };
    header('Location: ' . $dashboardUrl);
    exit;
}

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
                    'alumni' => base_url($returnJob ? '/lowongan/detail?id=' . $returnJob : ($returnService['path'] ?? '/alumni/dashboard')),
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
$loginFlash = getFlash();
$logoUrl = base_url('/assets/img/logo-smk-pasundan-2.png');
?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Masuk | <?= e($config['app_name']) ?></title>
    <link rel="icon" type="image/png" href="<?= e($logoUrl) ?>">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&amp;display=swap">
    <link rel="stylesheet" href="<?= e(base_url('/assets/css/login.css?v=2')) ?>">
    <script defer src="<?= e(base_url('/assets/js/login.js?v=1')) ?>"></script>
</head>
<body>
    <main class="login-shell">
        <section class="login-card" aria-labelledby="login-title">
            <header class="login-heading">
                <a class="login-brand" href="<?= e(base_url('/')) ?>" aria-label="Beranda Portal Alumni">
                    <img src="<?= e($logoUrl) ?>" alt="" width="380" height="400">
                </a>
                <h1 id="login-title">Masuk ke Portal Alumni</h1>
                <p>SMK Pasundan 2 Bandung</p>
            </header>

            <?php if ($returnJob || $returnService): ?>
                <p class="login-destination">
                    <?php if ($returnJob): ?>
                        Masuk dengan akun alumni untuk kembali ke lowongan.
                    <?php else: ?>
                        Masuk dengan akun alumni untuk melanjutkan ke <?= e($returnService['loginLabel']) ?>.
                    <?php endif; ?>
                </p>
            <?php endif; ?>

            <?php if ($loginFlash): ?>
                <?php $flashProblem = in_array($loginFlash['type'], ['error', 'warning'], true); ?>
                <p class="login-notice<?= $flashProblem ? ' login-notice-problem' : '' ?>" role="alert">
                    <?= e($loginFlash['message']) ?>
                </p>
            <?php endif; ?>

            <?php if ($errors): ?>
                <div class="login-notice login-notice-problem" tabindex="-1" role="group" data-login-errors
                     aria-labelledby="login-error-title" aria-describedby="login-error-messages">
                    <h2 id="login-error-title">Gagal masuk</h2>
                    <ul id="login-error-messages">
                        <?php foreach ($errors as $error): ?>
                            <li><?= e($error) ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>

            <form class="login-form" method="post">
                <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">

                <div class="login-field">
                    <label for="email">Alamat email</label>
                    <input type="email" id="email" name="email" value="<?= e($old['email'] ?? '') ?>"
                           placeholder="nama@email.com" autocomplete="username" spellcheck="false" required>
                </div>

                <div class="login-field">
                    <label for="password">Kata sandi</label>
                    <div class="login-password">
                        <input type="password" id="password" name="password" autocomplete="current-password" enterkeyhint="go" required>
                        <button class="login-toggle" type="button" aria-controls="password" aria-label="Tampilkan kata sandi" hidden>
                            Tampilkan
                        </button>
                    </div>
                </div>

                <button class="login-submit" type="submit">Masuk</button>
            </form>

            <footer class="login-links">
                <div class="login-links-row">
                    <a href="<?= e(base_url('/forgot-password')) ?>">Lupa kata sandi?</a>
                    <a href="<?= e(base_url('/')) ?>">← Kembali ke Beranda</a>
                </div>
                <p class="login-register-prompt">
                    Belum punya akun?
                    <a href="<?= e(base_url('/register')) ?>">Daftar Alumni</a>
                    <span aria-hidden="true">·</span>
                    <a href="<?= e(base_url('/daftar-mitra')) ?>">Daftar Mitra BKK</a>
                </p>
            </footer>
        </section>
    </main>
</body>
</html>
