<?php
/**
 * =====================================================
 * HEADER TEMPLATE
 * Portal Alumni SMK Pasundan 2 Bandung
 * =====================================================
 */

$config = require __DIR__ . '/../config/config.php';
$currentPath = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
$isLoggedIn = isLoggedIn();
$userRole = getUserRole();
$userName = getUserName();
$userId = getUserId();
$isPortalHome = $isPortalHome ?? false;
$mainNavigation = [
    '/' => 'Beranda',
    '/alumni' => 'Jejaring Alumni',
    '/lowongan' => 'Karier BKK',
    '/layanan-alumni' => 'Layanan Alumni',
    '/berita' => 'Berita',
    '/tentang' => 'Tentang',
];
$mainNavPath = rtrim($currentPath ?: '/', '/') ?: '/';
$activeMainPath = match ($mainNavPath) {
    '/lowongan/detail', '/alumni/lowongan' => '/lowongan',
    '/berita/detail' => '/berita',
    default => $mainNavPath,
};
?>
<!DOCTYPE html>
<html lang="id" class="scroll-smooth">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="<?= e($config['app_description']) ?>">
    <meta name="author" content="SMK Pasundan 2 Bandung">
    <?= csrfMeta() ?>
    <title><?= isset($pageTitle) ? e($pageTitle) . ' | ' : '' ?><?= e($config['app_name']) ?></title>

    <!-- Google Fonts: Plus Jakarta Sans & Inter -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">

    <!-- Tailwind CSS CDN -->
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        primary: {
                            DEFAULT: '#1d4ed8',
                            50: '#eff6ff',
                            100: '#dbeafe',
                            200: '#bfdbfe',
                            300: '#93c5fd',
                            400: '#60a5fa',
                            500: '#3b82f6',
                            600: '#2563eb',
                            700: '#1d4ed8',
                            800: '#1e40af',
                            900: '#0f172a',
                            950: '#172554',
                        },
                        secondary: {
                            DEFAULT: '#059669',
                            50: '#ecfdf5',
                            100: '#d1fae5',
                            500: '#10b981',
                            600: '#059669',
                            700: '#047857',
                        },
                        accent: {
                            DEFAULT: '#f59e0b',
                            50: '#fffbeb',
                            100: '#fef3c7',
                            500: '#f59e0b',
                            600: '#d97706',
                        },
                        slate: {
                            850: '#131d31',
                            950: '#0a0f1d'
                        }
                    },
                    fontFamily: {
                        sans: ['"Plus Jakarta Sans"', 'Inter', 'system-ui', 'sans-serif'],
                    },
                    boxShadow: {
                        'soft': '0 4px 20px -2px rgba(0, 0, 0, 0.05)',
                        'glow': '0 0 25px -5px rgba(37, 99, 235, 0.3)',
                    }
                }
            }
        }
    </script>

    <!-- Alpine.js -->
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>

    <?php if (!$isPortalHome): ?>
        <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
    <?php endif; ?>

    <!-- Custom Styles -->
    <link rel="stylesheet" href="<?= base_url('/assets/css/style.css') ?>">
    <link rel="stylesheet" href="<?= e(base_url('/assets/css/navigation.css?v=5')) ?>">
    <link rel="stylesheet" href="<?= e(base_url('/assets/css/footer.css?v=1')) ?>">
    <?php if (in_array($mainNavPath, ['/berita', '/berita/detail'], true)): ?>
        <link rel="stylesheet" href="<?= e(base_url('/assets/css/news.css?v=3')) ?>">
    <?php endif; ?>
    <?php if ($mainNavPath === '/berita'): ?>
        <script defer src="<?= e(base_url('/assets/js/news-carousel.js?v=1')) ?>"></script>
    <?php endif; ?>
    <?php if (in_array($mainNavPath, ['/berita/detail', '/lowongan/detail'], true)): ?>
        <link rel="stylesheet" href="<?= e(base_url('/assets/css/comments.css?v=1')) ?>">
    <?php endif; ?>
    <?php if (in_array($mainNavPath, ['/tentang', '/admin/tentang'], true)): ?>
        <link rel="stylesheet" href="<?= e(base_url('/assets/css/portal-about.css?v=1')) ?>">
    <?php endif; ?>
    <?php if ($isLoggedIn && $userRole === 'admin'): ?>
        <link rel="stylesheet" href="<?= e(base_url('/assets/css/admin-notifications.css?v=1')) ?>">
        <script defer src="<?= e(base_url('/assets/js/admin-notifications.js?v=1')) ?>"></script>
    <?php endif; ?>
    <?php if (in_array($mainNavPath, ['/kiprah-alumni', '/kiprah-alumni/detail'], true)): ?>
        <link rel="stylesheet" href="<?= e(base_url('/assets/css/kiprah.css?v=1')) ?>">
        <script defer src="<?= e(base_url('/assets/js/kiprah.js?v=2')) ?>"></script>
    <?php endif; ?>
    <?php if (in_array($mainNavPath, ['/admin/alumni', '/admin/alumni/detail', '/admin/alumni/tambah', '/admin/alumni/edit', '/admin/perusahaan', '/admin/perusahaan/detail', '/admin/perusahaan/tambah', '/admin/perusahaan/edit', '/admin/lowongan', '/admin/lowongan/tambah', '/admin/lowongan/edit', '/admin/lamaran', '/admin/lamaran/detail', '/perusahaan/lamaran', '/perusahaan/lamaran/detail', '/admin/tracer-study', '/admin/tracer-study/detail', '/admin/dokumen', '/admin/dokumen/detail', '/admin/kiprah-alumni'], true)): ?>
        <link rel="stylesheet" href="<?= e(base_url('/assets/css/admin-alumni.css?v=9')) ?>">
    <?php endif; ?>
    <?php if (in_array($mainNavPath, ['/admin/tracer-study', '/admin/tracer-study/detail', '/admin/dokumen', '/admin/dokumen/detail'], true)): ?>
        <link rel="stylesheet" href="<?= e(base_url('/assets/css/admin-tracer.css?v=4')) ?>">
    <?php endif; ?>
    <?php if (in_array($mainNavPath, ['/admin/alumni/tambah', '/admin/alumni/edit', '/admin/perusahaan/tambah', '/admin/perusahaan/edit', '/admin/lowongan/tambah', '/admin/lowongan/edit', '/admin/kiprah-alumni'], true)): ?>
        <script defer src="<?= e(base_url('/assets/js/admin-alumni-add.js?v=3')) ?>"></script>
    <?php endif; ?>
    <?php if ($mainNavPath === '/admin/dashboard'): ?>
        <link rel="stylesheet" href="<?= e(base_url('/assets/css/admin-overview.css?v=2')) ?>">
    <?php endif; ?>
    <?php if ($mainNavPath === '/admin/laporan'): ?>
        <link rel="stylesheet" href="<?= e(base_url('/assets/css/admin-reports.css?v=2')) ?>">
    <?php endif; ?>
    <?php if ($mainNavPath === '/layanan-alumni'): ?>
        <link rel="stylesheet" href="<?= e(base_url('/assets/css/alumni-services.css?v=1')) ?>">
    <?php endif; ?>
    <?php if ($mainNavPath === '/lowongan'): ?>
        <link rel="stylesheet" href="<?= e(base_url('/assets/css/job-board.css?v=2')) ?>">
    <?php endif; ?>
    <?php if ($mainNavPath === '/alumni'): ?>
        <link rel="stylesheet" href="<?= e(base_url('/assets/css/alumni-directory.css?v=1')) ?>">
    <?php endif; ?>
    <?php if ($isPortalHome): ?>
        <link rel="stylesheet" href="<?= e(base_url('/assets/css/homepage.css?v=2')) ?>">
        <link rel="stylesheet" href="<?= e(base_url('/assets/css/homepage-jobs.css?v=2')) ?>">
        <script defer src="<?= e(base_url('/assets/js/homepage-carousel.js')) ?>"></script>
        <script defer src="<?= e(base_url('/assets/js/homepage-jobs.js')) ?>"></script>
    <?php endif; ?>

    <link rel="icon" type="image/png" href="<?= e(base_url('/assets/img/logo-smk-pasundan-2.png')) ?>">
</head>
<body class="bg-slate-50/80 font-sans text-slate-800 min-h-screen flex flex-col antialiased selection:bg-primary-500 selection:text-white">

    <?php if (empty($isDashboardLayout)): ?>
    <!-- Top Navigation Bar -->
    <header x-data="{ mobileMenu: false }" class="portal-site-header"
            @keydown.escape="if (mobileMenu) { mobileMenu = false; $refs.menuToggle.focus() }">
        <div class="portal-nav-container portal-nav-bar">

            <!-- Logo & School Branding -->
            <div class="portal-nav-brand">
                <a href="<?= e(base_url('/')) ?>">
                    <img class="portal-brand-mark" src="<?= e(base_url('/assets/img/logo-smk-pasundan-2.png')) ?>" alt="" width="380" height="400">
                    <span>
                        <strong><?= e($config['app_short']) ?></strong>
                        <small>SMK Pasundan 2 Bandung</small>
                    </span>
                </a>
            </div>

            <!-- Desktop navigation -->
            <nav aria-label="Navigasi utama" class="portal-desktop-nav">
                <?php foreach ($mainNavigation as $navPath => $navLabel): ?>
                    <?php $activeNav = $activeMainPath === $navPath; ?>
                    <a href="<?= e(base_url($navPath)) ?>" <?= $activeNav ? 'aria-current="page"' : '' ?>
                        class="portal-nav-link">
                        <?= e($navLabel) ?>
                    </a>
                <?php endforeach; ?>
            </nav>

            <!-- Right Side Actions & Profile -->
            <div class="portal-nav-actions">
                <?php if ($isLoggedIn): ?>
                    <?php require __DIR__ . '/account_actions.php'; ?>
                <?php else: ?>
                    <div class="portal-nav-auth">
                        <a href="<?= e(base_url('/login')) ?>" class="portal-nav-login">
                            Masuk
                        </a>
                        <a href="<?= e(base_url('/register')) ?>" class="portal-nav-register">
                            <span>Daftar Alumni</span>
                            <svg aria-hidden="true" width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3"/></svg>
                        </a>
                    </div>
                <?php endif; ?>

                <!-- Mobile Hamburger Button -->
                <button type="button" x-ref="menuToggle" @click="mobileMenu = !mobileMenu"
                        class="portal-nav-toggle"
                        :aria-expanded="mobileMenu.toString()" aria-controls="site-mobile-menu" aria-label="Menu utama">
                    <svg aria-hidden="true" width="21" height="21" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path x-show="!mobileMenu" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/>
                        <path x-show="mobileMenu" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" style="display: none;"/>
                    </svg>
                    <span>Menu</span>
                </button>
            </div>
        </div>

        <!-- Mobile Drawer Menu -->
        <div id="site-mobile-menu" x-show="mobileMenu" @click.outside="if (!$refs.menuToggle.contains($event.target)) mobileMenu = false"
             x-transition:enter="transition ease-out duration-200"
             x-transition:enter-start="opacity-0 -translate-y-2"
             x-transition:enter-end="opacity-100 translate-y-0"
             x-transition:leave="transition ease-in duration-150"
             x-transition:leave-start="opacity-100 translate-y-0"
             x-transition:leave-end="opacity-0 -translate-y-2"
             class="portal-mobile-drawer"
             style="display: none;">
            <div class="portal-nav-container">
                <nav aria-label="Navigasi utama seluler" class="portal-mobile-nav">
                    <?php foreach ($mainNavigation as $navPath => $navLabel): ?>
                        <?php $activeNav = $activeMainPath === $navPath; ?>
                        <a href="<?= e(base_url($navPath)) ?>" <?= $activeNav ? 'aria-current="page"' : '' ?>
                            class="portal-nav-link">
                            <?= e($navLabel) ?>
                        </a>
                    <?php endforeach; ?>
                </nav>
                <?php if (!$isLoggedIn): ?>
                    <div class="portal-mobile-auth">
                        <a href="<?= e(base_url('/login')) ?>" class="portal-nav-login">Masuk</a>
                        <a href="<?= e(base_url('/register')) ?>" class="portal-nav-register">Daftar Alumni</a>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </header>
    <?php endif; ?>

    <!-- Main Content Container -->
    <main class="flex-1">
        <?php if (empty($isDashboardLayout)) require __DIR__ . '/flash.php'; ?>
