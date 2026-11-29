<?php
/**
 * =====================================================
 * SIDEBAR TEMPLATE (Dashboard pages)
 * Portal Alumni SMK Pasundan 2 Bandung
 * =====================================================
 */

$currentPath = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
$userRole = getUserRole();
$userName = getUserName();

$menuItems = [];

if ($userRole === 'admin') {
    $menuItems = [
        ['icon' => 'M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6', 'label' => 'Dashboard', 'url' => base_url('/admin/dashboard'), 'active' => $currentPath === '/admin/dashboard'],
        ['icon' => 'M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197m13.5-9a2.5 2.5 0 11-5 0 2.5 2.5 0 015 0z', 'label' => 'Kelola Alumni', 'url' => base_url('/admin/alumni'), 'active' => str_starts_with($currentPath, '/admin/alumni')],
        ['icon' => 'M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4', 'label' => 'Kelola Perusahaan', 'url' => base_url('/admin/perusahaan'), 'active' => str_starts_with($currentPath, '/admin/perusahaan')],
        ['icon' => 'M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01', 'label' => 'Tracer Study', 'url' => base_url('/admin/tracer-study'), 'active' => str_starts_with($currentPath, '/admin/tracer-study')],
        ['icon' => 'M21 13.255A23.931 23.931 0 0112 15c-3.183 0-6.22-.62-9-1.745M16 6V4a2 2 0 00-2-2h-4a2 2 0 00-2 2v2m4 6h.01M5 20h14a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z', 'label' => 'Lowongan Kerja', 'url' => base_url('/admin/lowongan'), 'active' => str_starts_with($currentPath, '/admin/lowongan')],
        ['icon' => 'M5 5h14v14H5zM8 9h8m-8 4h8', 'label' => 'Lamaran Masuk', 'url' => base_url('/admin/lamaran'), 'active' => $currentPath === '/admin/lamaran'],
        ['icon' => 'M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z', 'label' => 'Pengajuan Dokumen', 'url' => base_url('/admin/dokumen'), 'active' => str_starts_with($currentPath, '/admin/dokumen')],
        ['icon' => 'M19 20H5a2 2 0 01-2-2V6a2 2 0 012-2h10a2 2 0 012 2v1m2 13a2 2 0 01-2-2V7m2 13a2 2 0 002-2V9a2 2 0 00-2-2h-2m-4-3H9M7 16h6M7 8h6v4H7V8z', 'label' => 'Kelola Berita', 'url' => base_url('/admin/berita'), 'active' => str_starts_with($currentPath, '/admin/berita')],
        ['icon' => 'M12 3l2.39 4.84 5.34.78-3.87 3.78.91 5.34L12 15.22l-4.77 2.52.91-5.34-3.87-3.78 5.34-.78L12 3z', 'label' => 'Kiprah Alumni', 'url' => base_url('/admin/kiprah-alumni'), 'active' => $currentPath === '/admin/kiprah-alumni'],
        ['icon' => 'M4 6h16M4 12h16M4 18h16M7 4v4m5 2v4m5 2v4', 'label' => 'Jurusan Beranda', 'url' => base_url('/admin/jurusan-beranda'), 'active' => $currentPath === '/admin/jurusan-beranda'],
        ['icon' => 'M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z', 'label' => 'Laporan', 'url' => base_url('/admin/laporan'), 'active' => str_starts_with($currentPath, '/admin/laporan')],
    ];
} elseif ($userRole === 'alumni') {
    $menuItems = [
        ['icon' => 'M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6', 'label' => 'Dashboard', 'url' => base_url('/alumni/dashboard'), 'active' => $currentPath === '/alumni/dashboard'],
        ['icon' => 'M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z', 'label' => 'Profil Saya', 'url' => base_url('/alumni/profil'), 'active' => $currentPath === '/alumni/profil'],
        ['icon' => 'M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4', 'label' => 'Tracer Study', 'url' => base_url('/alumni/tracer-study'), 'active' => str_starts_with($currentPath, '/alumni/tracer-study')],
        ['icon' => 'M21 13.255A23.931 23.931 0 0112 15c-3.183 0-6.22-.62-9-1.745M16 6V4a2 2 0 00-2-2h-4a2 2 0 00-2 2v2m4 6h.01M5 20h14a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z', 'label' => 'Lowongan Kerja', 'url' => base_url('/lowongan'), 'active' => str_starts_with($currentPath, '/lowongan')],
        ['icon' => 'M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z', 'label' => 'Lamaran Saya', 'url' => base_url('/alumni/lamaran'), 'active' => $currentPath === '/alumni/lamaran'],
        ['icon' => 'M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z', 'label' => 'Pengajuan Dokumen', 'url' => base_url('/alumni/dokumen'), 'active' => $currentPath === '/alumni/dokumen'],
    ];
} elseif ($userRole === 'perusahaan') {
    $menuItems = [
        ['icon' => 'M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6', 'label' => 'Dashboard', 'url' => base_url('/perusahaan/dashboard'), 'active' => $currentPath === '/perusahaan/dashboard'],
        ['icon' => 'M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4', 'label' => 'Profil Perusahaan', 'url' => base_url('/perusahaan/profil'), 'active' => $currentPath === '/perusahaan/profil'],
        ['icon' => 'M12 4v16m8-8H4', 'label' => 'Posting Lowongan', 'url' => base_url('/perusahaan/lowongan/tambah'), 'active' => $currentPath === '/perusahaan/lowongan/tambah'],
        ['icon' => 'M21 13.255A23.931 23.931 0 0112 15c-3.183 0-6.22-.62-9-1.745M16 6V4a2 2 0 00-2-2h-4a2 2 0 00-2 2v2m4 6h.01M5 20h14a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z', 'label' => 'Kelola Lowongan', 'url' => base_url('/perusahaan/lowongan'), 'active' => str_starts_with($currentPath, '/perusahaan/lowongan')],
        ['icon' => 'M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z', 'label' => 'Pelamar', 'url' => base_url('/perusahaan/lamaran'), 'active' => $currentPath === '/perusahaan/lamaran'],
    ];
}

$roleLabel = match($userRole) {
    'admin' => 'Administrator',
    'alumni' => 'Alumni SMK',
    'perusahaan' => 'Mitra Perusahaan',
    default => 'Pengguna',
};

$roleBadgeClass = match($userRole) {
    'admin' => 'bg-indigo-50 text-indigo-700 border-indigo-200',
    'alumni' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
    'perusahaan' => 'bg-amber-50 text-amber-700 border-amber-200',
    default => 'bg-slate-100 text-slate-700 border-slate-200',
};
?>

<div class="flex flex-col lg:flex-row min-h-screen bg-slate-50/60">
    <details class="lg:hidden border-b border-slate-200 bg-white px-4 py-3">
        <summary class="cursor-pointer font-semibold text-slate-900">Menu dasbor</summary>
        <nav aria-label="Navigasi dasbor" class="mt-3 grid gap-1">
            <?php foreach ($menuItems as $item): ?>
                <a class="rounded-lg px-3 py-2 text-sm <?= $item['active'] ? 'bg-primary-600 text-white' : 'text-slate-700 hover:bg-slate-100' ?>"
                   href="<?= e($item['url']) ?>"<?= $item['active'] ? ' aria-current="page"' : '' ?>><?= e($item['label']) ?></a>
            <?php endforeach; ?>
            <a class="px-3 py-2 text-sm" href="<?= e(base_url('/')) ?>">Halaman utama</a>
            <a class="px-3 py-2 text-sm text-rose-700" href="<?= e(base_url('/logout')) ?>">Keluar akun</a>
        </nav>
    </details>
    <!-- Sidebar Desktop -->
    <aside class="portal-dashboard-sidebar w-64 bg-white border-r border-slate-200/80 hidden lg:flex flex-col flex-shrink-0 fixed overflow-y-auto z-30 shadow-soft">
        <!-- Brand / User Info Card -->
        <div class="p-6 border-b border-slate-100 bg-gradient-to-b from-slate-50/70 to-white">
            <div class="flex items-center gap-3">
                <div class="w-12 h-12 rounded-2xl bg-gradient-to-tr from-primary-700 via-primary-600 to-primary-500 text-white flex items-center justify-center font-bold text-base shadow-md shadow-primary-500/20 flex-shrink-0">
                    <?= e(getInitials($userName ?? 'U')) ?>
                </div>
                <div class="min-w-0">
                    <p class="text-sm font-extrabold text-slate-900 truncate leading-tight"><?= e($userName ?? 'User') ?></p>
                    <span class="inline-flex items-center px-2 py-0.5 mt-1 rounded-full text-[10px] font-bold border <?= $roleBadgeClass ?>">
                        <?= $roleLabel ?>
                    </span>
                </div>
            </div>
        </div>

        <!-- Navigation Links -->
        <nav class="flex-1 p-4 space-y-1.5">
            <div class="px-3 pb-2 text-[10px] font-extrabold text-slate-400 uppercase tracking-wider">Navigasi Utama</div>
            <?php foreach ($menuItems as $item): ?>
                <a href="<?= e($item['url']) ?>"
                   class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-xs font-bold transition-all duration-150 group
                          <?= $item['active']
                              ? 'bg-primary-600 text-white shadow-md shadow-primary-500/25'
                              : 'text-slate-600 hover:bg-slate-100/80 hover:text-slate-900' ?>">
                    <svg class="w-4 h-4 flex-shrink-0 transition-transform group-hover:scale-110 <?= $item['active'] ? 'text-white' : 'text-slate-400 group-hover:text-primary-600' ?>" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="<?= $item['icon'] ?>"/>
                    </svg>
                    <span><?= e($item['label']) ?></span>
                </a>
            <?php endforeach; ?>
        </nav>

        <!-- Bottom Actions -->
        <div class="p-4 border-t border-slate-100 bg-slate-50/50 space-y-1">
            <a href="<?= base_url('/') ?>"
               class="flex items-center gap-2.5 px-3 py-2 rounded-xl text-xs font-bold text-slate-600 hover:bg-white hover:text-slate-900 hover:shadow-sm transition-all">
                <svg class="w-4 h-4 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/>
                </svg>
                <span>Halaman Utama</span>
            </a>
            <a href="<?= base_url('/logout') ?>"
               class="flex items-center gap-2.5 px-3 py-2 rounded-xl text-xs font-bold text-rose-600 hover:bg-rose-50 transition-colors">
                <svg class="w-4 h-4 text-rose-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/>
                </svg>
                <span>Keluar Akun</span>
            </a>
        </div>
    </aside>

    <!-- Main Content Area -->
    <div class="flex-1 lg:ml-64 flex flex-col min-w-0">
        <!-- Top Sticky Header -->
        <div class="portal-dashboard-heading bg-white/90 backdrop-blur-md border-b border-slate-200/80 px-4 lg:px-8 py-4 sticky z-20 shadow-soft">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h1 class="text-xl font-extrabold text-slate-900 tracking-tight"><?= e($pageTitle ?? 'Dashboard') ?></h1>
                    <p class="text-xs font-medium text-slate-500 mt-0.5"><?= e($pageSubtitle ?? '') ?></p>
                </div>
                <?php if (isset($pageActions)): ?>
                    <div class="flex items-center gap-2">
                        <?= $pageActions ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Page Content -->
        <div class="p-4 lg:p-8 min-w-0">
