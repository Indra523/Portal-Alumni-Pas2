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
                            500: '#3b82f6',
                            600: '#2563eb',
                            700: '#1d4ed8',
                            800: '#1e40af',
                            900: '#0f172a',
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

    <!-- Chart.js -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>

    <!-- Custom Styles -->
    <link rel="stylesheet" href="<?= base_url('/assets/css/style.css') ?>">

    <link rel="icon" type="image/svg+xml" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 100 100'><rect fill='%231d4ed8' rx='20' width='100' height='100'/><text y='66' x='50' text-anchor='middle' font-size='52' fill='white' font-family='sans-serif' font-weight='800'>A</text></svg>">
</head>
<body class="bg-slate-50/80 font-sans text-slate-800 min-h-screen flex flex-col antialiased selection:bg-primary-500 selection:text-white">

    <!-- Top Navigation Bar -->
    <header x-data="{ mobileMenu: false }" class="bg-white/90 backdrop-blur-md border-b border-slate-200/80 sticky top-0 z-50 transition-all">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex items-center justify-between gap-2 h-20">

                <!-- Logo & School Branding -->
                <div class="flex items-center gap-3">
                    <a href="<?= base_url('/') ?>" class="flex min-w-0 items-center gap-2 sm:gap-3 group">
                        <div class="w-9 h-9 sm:w-11 sm:h-11 shrink-0 bg-gradient-to-tr from-primary-700 via-primary-600 to-primary-500 rounded-xl flex items-center justify-center shadow-md shadow-primary-500/20 group-hover:scale-105 group-hover:shadow-primary-500/30 transition-all">
                            <svg class="w-6 h-6 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"/>
                            </svg>
                        </div>
                        <div>
                            <div class="text-base font-extrabold text-slate-900 tracking-tight group-hover:text-primary transition-colors"><?= e($config['app_short']) ?></div>
                            <div class="text-xs font-semibold text-slate-500 flex items-center gap-1.5">
                                <span>SMK Pasundan 2 Bandung</span>
                                <span class="hidden xl:inline-block w-1 h-1 rounded-full bg-slate-300"></span>
                                <span class="hidden xl:inline text-secondary-600 font-bold">Terakreditasi A</span>
                            </div>
                        </div>
                    </a>
                </div>

                <!-- Desktop Navigation Links -->
                <nav class="hidden xl:flex items-center gap-1.5 bg-slate-100/80 p-1.5 rounded-full border border-slate-200/60">
                    <a href="<?= base_url('/') ?>"
                       class="px-4 py-2 rounded-full text-xs font-bold transition-all <?= $currentPath === '/' ? 'bg-white text-primary-700 shadow-sm' : 'text-slate-600 hover:text-slate-900' ?>">
                        Beranda
                    </a>
                    <a href="<?= base_url('/lowongan') ?>"
                       class="px-4 py-2 rounded-full text-xs font-bold transition-all <?= str_starts_with($currentPath, '/lowongan') ? 'bg-white text-primary-700 shadow-sm' : 'text-slate-600 hover:text-slate-900' ?>">
                        Lowongan Kerja
                    </a>
                    <a href="<?= base_url('/alumni') ?>"
                       class="px-4 py-2 rounded-full text-xs font-bold transition-all <?= str_starts_with($currentPath, '/alumni') ? 'bg-white text-primary-700 shadow-sm' : 'text-slate-600 hover:text-slate-900' ?>">
                        Direktori Alumni
                    </a>
                    <a href="<?= base_url('/berita') ?>"
                       class="px-4 py-2 rounded-full text-xs font-bold transition-all <?= str_starts_with($currentPath, '/berita') ? 'bg-white text-primary-700 shadow-sm' : 'text-slate-600 hover:text-slate-900' ?>">
                        Berita & Informasi
                    </a>
                    <a href="<?= base_url('/tentang') ?>"
                       class="px-4 py-2 rounded-full text-xs font-bold transition-all <?= str_starts_with($currentPath, '/tentang') ? 'bg-white text-primary-700 shadow-sm' : 'text-slate-600 hover:text-slate-900' ?>">
                        Tentang
                    </a>
                </nav>

                <!-- Right Side Actions & Profile -->
                <div class="flex shrink-0 items-center gap-1 sm:gap-3">
                    <?php if ($isLoggedIn): ?>
                        <?php
                        $notifCount = getUnreadNotificationCount($userId);
                        $dashboardUrl = match($userRole) {
                            'admin' => base_url('/admin/dashboard'),
                            'alumni' => base_url('/alumni/dashboard'),
                            'perusahaan' => base_url('/perusahaan/dashboard'),
                            default => base_url('/'),
                        };
                        ?>
                        <!-- Notification Bell Button -->
                        <a href="<?= $dashboardUrl ?>" class="hidden sm:block relative p-2.5 text-slate-500 hover:text-slate-800 hover:bg-slate-100 rounded-xl transition-colors" title="Notifikasi">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/>
                            </svg>
                            <?php if ($notifCount > 0): ?>
                                <span class="absolute top-1.5 right-1.5 w-4 h-4 bg-rose-500 text-white text-[10px] rounded-full flex items-center justify-center font-extrabold ring-2 ring-white animate-pulse"><?= $notifCount > 9 ? '9+' : $notifCount ?></span>
                            <?php endif; ?>
                        </a>

                        <!-- User Profile Menu -->
                        <div class="relative" x-data="{ open: false }" @click.away="open = false">
                            <button @click="open = !open"
                                    class="flex items-center gap-2.5 pl-2 pr-3 py-1.5 rounded-full border border-slate-200 bg-white hover:border-primary-300 hover:shadow-sm transition-all">
                                <div class="w-8 h-8 rounded-full bg-gradient-to-tr from-primary-600 to-primary-400 text-white flex items-center justify-center font-bold text-xs shadow-sm">
                                    <?= e(getInitials($userName ?? 'U')) ?>
                                </div>
                                <div class="text-left hidden sm:block">
                                    <div class="text-xs font-bold text-slate-800 max-w-[110px] truncate leading-tight"><?= e($userName ?? 'User') ?></div>
                                    <div class="text-[10px] font-semibold text-slate-400 capitalize"><?= e($userRole ?? 'User') ?></div>
                                </div>
                                <svg class="w-4 h-4 text-slate-400 transition-transform duration-200" :class="{'rotate-180': open}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                                </svg>
                            </button>

                            <div x-show="open"
                                 x-transition:enter="transition ease-out duration-150"
                                 x-transition:enter-start="transform opacity-0 scale-95"
                                 x-transition:enter-end="transform opacity-100 scale-100"
                                 x-transition:leave="transition ease-in duration-100"
                                 x-transition:leave-start="transform opacity-100 scale-100"
                                 x-transition:leave-end="transform opacity-0 scale-95"
                                 class="absolute right-0 mt-2 w-60 bg-white rounded-2xl shadow-xl border border-slate-100 py-2 z-50"
                                 style="display: none;">
                                <div class="px-4 py-2.5 border-b border-slate-100">
                                    <p class="text-xs text-slate-400 font-medium">Masuk sebagai</p>
                                    <p class="text-sm font-bold text-slate-900 truncate"><?= e($userName ?? 'User') ?></p>
                                    <div class="mt-1"><?= roleBadge($userRole ?? '') ?></div>
                                </div>
                                <div class="py-1">
                                    <a href="<?= e($dashboardUrl) ?>"
                                       class="flex items-center gap-2.5 px-4 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50 hover:text-primary transition-colors">
                                        <svg class="w-4 h-4 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/></svg>
                                        Dashboard Utama
                                    </a>
                                    <?php if ($userRole === 'alumni'): ?>
                                        <a href="<?= base_url('/alumni/profil') ?>"
                                           class="flex items-center gap-2.5 px-4 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50 hover:text-primary transition-colors">
                                            <svg class="w-4 h-4 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>
                                            Profil & Riwayat
                                        </a>
                                        <a href="<?= base_url('/alumni/tracer-study') ?>"
                                           class="flex items-center gap-2.5 px-4 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50 hover:text-primary transition-colors">
                                            <svg class="w-4 h-4 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"/></svg>
                                            Pengisian Tracer Study
                                        </a>
                                    <?php endif; ?>
                                </div>
                                <div class="border-t border-slate-100 pt-1 mt-1">
                                    <a href="<?= base_url('/logout') ?>"
                                       class="flex items-center gap-2.5 px-4 py-2 text-xs font-bold text-rose-600 hover:bg-rose-50 transition-colors">
                                        <svg class="w-4 h-4 text-rose-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/></svg>
                                        Keluar Akun
                                    </a>
                                </div>
                            </div>
                        </div>
                    <?php else: ?>
                        <div class="hidden sm:flex items-center gap-2">
                            <a href="<?= base_url('/login') ?>"
                               class="px-4 py-2 text-xs font-bold text-slate-700 hover:text-primary transition-colors">
                                Masuk
                            </a>
                            <a href="<?= base_url('/register') ?>"
                               class="inline-flex items-center gap-2 px-5 py-2.5 text-xs font-extrabold text-white bg-gradient-to-r from-primary-600 to-primary-700 hover:from-primary-700 hover:to-primary-800 rounded-full shadow-md shadow-primary-500/25 hover:shadow-lg hover:shadow-primary-500/35 hover:-translate-y-0.5 transition-all">
                                <span>Daftar Alumni</span>
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M14 5l7 7m0 0l-7 7m7-7H3"/></svg>
                            </a>
                        </div>
                    <?php endif; ?>

                    <!-- Mobile Hamburger Button -->
                    <button @click="mobileMenu = !mobileMenu"
                            class="xl:hidden p-2 text-slate-600 hover:text-slate-900 hover:bg-slate-100 rounded-xl transition-colors"
                            :aria-expanded="mobileMenu.toString()" aria-controls="site-mobile-menu" aria-label="Menu utama">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path x-show="!mobileMenu" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/>
                            <path x-show="mobileMenu" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" style="display: none;"/>
                        </svg>
                    </button>
                </div>
            </div>
        </div>

        <!-- Mobile Drawer Menu -->
        <div id="site-mobile-menu" x-show="mobileMenu" @keydown.escape.window="mobileMenu = false"
             x-transition:enter="transition ease-out duration-200"
             x-transition:enter-start="opacity-0 -translate-y-2"
             x-transition:enter-end="opacity-100 translate-y-0"
             x-transition:leave="transition ease-in duration-150"
             x-transition:leave-start="opacity-100 translate-y-0"
             x-transition:leave-end="opacity-0 -translate-y-2"
             class="xl:hidden border-t border-slate-200/80 bg-white/95 backdrop-blur-md px-4 py-4 space-y-1 shadow-lg"
             style="display: none;">
            <a href="<?= base_url('/') ?>" class="block px-3 py-2.5 rounded-xl text-sm font-bold <?= $currentPath === '/' ? 'bg-primary-50 text-primary-700' : 'text-slate-700 hover:bg-slate-50' ?>">Beranda</a>
            <a href="<?= base_url('/lowongan') ?>" class="block px-3 py-2.5 rounded-xl text-sm font-bold <?= str_starts_with($currentPath, '/lowongan') ? 'bg-primary-50 text-primary-700' : 'text-slate-700 hover:bg-slate-50' ?>">Lowongan Kerja</a>
            <a href="<?= base_url('/alumni') ?>" class="block px-3 py-2.5 rounded-xl text-sm font-bold <?= str_starts_with($currentPath, '/alumni') ? 'bg-primary-50 text-primary-700' : 'text-slate-700 hover:bg-slate-50' ?>">Direktori Alumni</a>
            <a href="<?= base_url('/berita') ?>" class="block px-3 py-2.5 rounded-xl text-sm font-bold <?= str_starts_with($currentPath, '/berita') ? 'bg-primary-50 text-primary-700' : 'text-slate-700 hover:bg-slate-50' ?>">Berita & Informasi</a>
            <a href="<?= base_url('/tentang') ?>" class="block px-3 py-2.5 rounded-xl text-sm font-bold <?= str_starts_with($currentPath, '/tentang') ? 'bg-primary-50 text-primary-700' : 'text-slate-700 hover:bg-slate-50' ?>">Tentang Portal</a>
            <?php if (!$isLoggedIn): ?>
                <div class="pt-3 border-t border-slate-100 flex gap-2">
                    <a href="<?= base_url('/login') ?>" class="flex-1 text-center py-2.5 rounded-xl text-sm font-bold text-slate-700 bg-slate-100">Masuk</a>
                    <a href="<?= base_url('/register') ?>" class="flex-1 text-center py-2.5 rounded-xl text-sm font-bold text-white bg-primary-600">Daftar</a>
                </div>
            <?php endif; ?>
        </div>
    </header>

    <!-- Main Content Container -->
    <main class="flex-1">
        <?php
        // Modern Flash Message Alerts
        $flash = getFlash();
        if ($flash):
            $alertClasses = match($flash['type']) {
                'success' => 'bg-emerald-50 text-emerald-800 border-emerald-200',
                'error' => 'bg-rose-50 text-rose-800 border-rose-200',
                'warning' => 'bg-amber-50 text-amber-800 border-amber-200',
                default => 'bg-primary-50 text-primary-800 border-primary-200',
            };
        ?>
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pt-4">
            <div class="rounded-2xl p-4 mb-4 flex items-center justify-between border shadow-sm <?= $alertClasses ?>" role="alert">
                <div class="flex items-center gap-3">
                    <?php if ($flash['type'] === 'success'): ?>
                        <div class="w-8 h-8 rounded-full bg-emerald-100 text-emerald-600 flex items-center justify-center flex-shrink-0">
                            <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/></svg>
                        </div>
                    <?php elseif ($flash['type'] === 'error'): ?>
                        <div class="w-8 h-8 rounded-full bg-rose-100 text-rose-600 flex items-center justify-center flex-shrink-0">
                            <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zM8.707 7.293a1 1 0 00-1.414 1.414L8.586 10l-1.293 1.293a1 1 0 101.414 1.414L10 11.414l1.293 1.293a1 1 0 001.414-1.414L11.414 10l1.293-1.293a1 1 0 00-1.414-1.414L10 8.586 8.707 7.293z" clip-rule="evenodd"/></svg>
                        </div>
                    <?php elseif ($flash['type'] === 'warning'): ?>
                        <div class="w-8 h-8 rounded-full bg-amber-100 text-amber-600 flex items-center justify-center flex-shrink-0">
                            <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M8.257 3.099c.765-1.36 2.722-1.36 3.486 0l5.58 9.92c.75 1.334-.213 2.98-1.742 2.98H4.42c-1.53 0-2.493-1.646-1.743-2.98l5.58-9.92zM11 13a1 1 0 11-2 0 1 1 0 012 0zm-1-8a1 1 0 00-1 1v3a1 1 0 002 0V6a1 1 0 00-1-1z" clip-rule="evenodd"/></svg>
                        </div>
                    <?php else: ?>
                        <div class="w-8 h-8 rounded-full bg-primary-100 text-primary-600 flex items-center justify-center flex-shrink-0">
                            <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7-4a1 1 0 11-2 0 1 1 0 012 0zM9 9a1 1 0 000 2v3a1 1 0 001 1h1a1 1 0 100-2v-3a1 1 0 00-1-1H9z" clip-rule="evenodd"/></svg>
                        </div>
                    <?php endif; ?>
                    <span class="text-sm font-semibold"><?= e($flash['message']) ?></span>
                </div>
            </div>
        </div>
        <?php endif; ?>

