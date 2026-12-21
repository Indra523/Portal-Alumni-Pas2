<?php
/**
 * =====================================================
 * SIDEBAR TEMPLATE (Dashboard pages)
 * Portal Alumni SMK Pasundan 2 Bandung
 * =====================================================
 */

$currentPath = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
$userRole = getUserRole();

$menuGroups = [];

if ($userRole === 'admin') {
    $sidebarBadges = ['alumni' => 0, 'perusahaan' => 0, 'dokumen' => 0, 'komentar' => 0];
    try {
        $sbDb = db();
        $sidebarBadges['alumni'] = (int) $sbDb->count("SELECT COUNT(*) FROM alumni a JOIN users u ON u.id = a.user_id WHERE u.status = 'pending'");
        $sidebarBadges['perusahaan'] = (int) $sbDb->count("SELECT COUNT(*) FROM perusahaan p JOIN users u ON u.id = p.user_id WHERE u.status = 'pending'");
        $sidebarBadges['dokumen'] = (int) $sbDb->count("SELECT COUNT(*) FROM pengajuan_dokumen WHERE status = 'menunggu'");
        $sidebarBadges['komentar'] = (int) $sbDb->count("SELECT COUNT(*) FROM komentar WHERE status = 'hidden'");
    } catch (Throwable $e) {
        // Abaikan jika query badge gagal
    }

    $menuGroups = [
        [
            'title' => 'Utama',
            'items' => [
                ['icon' => 'M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6', 'label' => 'Dashboard', 'url' => base_url('/admin/dashboard'), 'active' => $currentPath === '/admin/dashboard'],
                ['icon' => 'M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z', 'label' => 'Laporan & Statistik', 'url' => base_url('/admin/laporan'), 'active' => str_starts_with($currentPath, '/admin/laporan')],
            ],
        ],
        [
            'title' => 'Data & Karier BKK',
            'items' => [
                ['icon' => 'M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197m13.5-9a2.5 2.5 0 11-5 0 2.5 2.5 0 015 0z', 'label' => 'Alumni', 'url' => base_url('/admin/alumni'), 'active' => str_starts_with($currentPath, '/admin/alumni'), 'badge' => $sidebarBadges['alumni']],
                ['icon' => 'M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4', 'label' => 'Mitra Perusahaan', 'url' => base_url('/admin/perusahaan'), 'active' => str_starts_with($currentPath, '/admin/perusahaan'), 'badge' => $sidebarBadges['perusahaan']],
                ['icon' => 'M21 13.255A23.931 23.931 0 0112 15c-3.183 0-6.22-.62-9-1.745M16 6V4a2 2 0 00-2-2h-4a2 2 0 00-2 2v2m4 6h.01M5 20h14a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z', 'label' => 'Lowongan Kerja', 'url' => base_url('/admin/lowongan'), 'active' => str_starts_with($currentPath, '/admin/lowongan')],
                ['icon' => 'M5 5h14v14H5zM8 9h8m-8 4h8', 'label' => 'Lamaran Masuk', 'url' => base_url('/admin/lamaran'), 'active' => $currentPath === '/admin/lamaran'],
            ],
        ],
        [
            'title' => 'Layanan & Tracer',
            'items' => [
                ['icon' => 'M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01', 'label' => 'Tracer Study', 'url' => base_url('/admin/tracer-study'), 'active' => str_starts_with($currentPath, '/admin/tracer-study')],
                ['icon' => 'M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z', 'label' => 'Pengajuan Dokumen', 'url' => base_url('/admin/dokumen'), 'active' => str_starts_with($currentPath, '/admin/dokumen'), 'badge' => $sidebarBadges['dokumen']],
            ],
        ],
        [
            'title' => 'Konten & Moderasi',
            'items' => [
                ['icon' => 'M19 20H5a2 2 0 01-2-2V6a2 2 0 012-2h10a2 2 0 012 2v1m2 13a2 2 0 01-2-2V7m2 13a2 2 0 002-2V9a2 2 0 00-2-2h-2m-4-3H9M7 16h6M7 8h6v4H7V8z', 'label' => 'Berita & Agenda', 'url' => base_url('/admin/berita'), 'active' => str_starts_with($currentPath, '/admin/berita')],
                ['icon' => 'M7 8h10M7 12h6m-1 8l-4-4H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-3l-4 4z', 'label' => 'Komentar & Filter', 'url' => base_url('/admin/komentar'), 'active' => str_starts_with($currentPath, '/admin/komentar'), 'badge' => $sidebarBadges['komentar']],
                ['icon' => 'M12 3l2.39 4.84 5.34.78-3.87 3.78.91 5.34L12 15.22l-4.77 2.52.91-5.34-3.87-3.78 5.34-.78L12 3z', 'label' => 'Kiprah Alumni', 'url' => base_url('/admin/kiprah-alumni'), 'active' => $currentPath === '/admin/kiprah-alumni'],
                ['icon' => 'M4 6h16M4 12h16M4 18h16M7 4v4m5 2v4m5 2v4', 'label' => 'Jurusan Beranda', 'url' => base_url('/admin/jurusan-beranda'), 'active' => $currentPath === '/admin/jurusan-beranda'],
                ['icon' => 'M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z', 'label' => 'Halaman Tentang', 'url' => base_url('/admin/tentang'), 'active' => $currentPath === '/admin/tentang'],
            ],
        ],
        [
            'title' => 'Sistem',
            'items' => [
                ['icon' => 'M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z', 'label' => 'Kelola Pengguna', 'url' => base_url('/admin/pengguna'), 'active' => str_starts_with($currentPath, '/admin/pengguna')],
            ],
        ],
    ];
} elseif ($userRole === 'alumni') {
    $menuGroups = [
        [
            'title' => 'Menu Alumni',
            'items' => [
                ['icon' => 'M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6', 'label' => 'Dashboard', 'url' => base_url('/alumni/dashboard'), 'active' => $currentPath === '/alumni/dashboard'],
                ['icon' => 'M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z', 'label' => 'Profil Saya', 'url' => base_url('/alumni/profil'), 'active' => $currentPath === '/alumni/profil'],
                ['icon' => 'M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4', 'label' => 'Tracer Study', 'url' => base_url('/alumni/tracer-study'), 'active' => str_starts_with($currentPath, '/alumni/tracer-study')],
                ['icon' => 'M21 13.255A23.931 23.931 0 0112 15c-3.183 0-6.22-.62-9-1.745M16 6V4a2 2 0 00-2-2h-4a2 2 0 00-2 2v2m4 6h.01M5 20h14a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z', 'label' => 'Lowongan Kerja', 'url' => base_url('/lowongan'), 'active' => str_starts_with($currentPath, '/lowongan')],
                ['icon' => 'M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z', 'label' => 'Lamaran Saya', 'url' => base_url('/alumni/lamaran'), 'active' => $currentPath === '/alumni/lamaran'],
                ['icon' => 'M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z', 'label' => 'Pengajuan Dokumen', 'url' => base_url('/alumni/dokumen'), 'active' => $currentPath === '/alumni/dokumen'],
            ],
        ],
    ];
} elseif ($userRole === 'perusahaan') {
    $menuGroups = [
        [
            'title' => 'Menu Mitra BKK',
            'items' => [
                ['icon' => 'M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6', 'label' => 'Dashboard', 'url' => base_url('/perusahaan/dashboard'), 'active' => $currentPath === '/perusahaan/dashboard'],
                ['icon' => 'M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4', 'label' => 'Profil Perusahaan', 'url' => base_url('/perusahaan/profil'), 'active' => $currentPath === '/perusahaan/profil'],
                ['icon' => 'M12 4v16m8-8H4', 'label' => 'Posting Lowongan', 'url' => base_url('/perusahaan/lowongan/tambah'), 'active' => $currentPath === '/perusahaan/lowongan/tambah'],
                ['icon' => 'M21 13.255A23.931 23.931 0 0112 15c-3.183 0-6.22-.62-9-1.745M16 6V4a2 2 0 00-2-2h-4a2 2 0 00-2 2v2m4 6h.01M5 20h14a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z', 'label' => 'Kelola Lowongan', 'url' => base_url('/perusahaan/lowongan'), 'active' => $currentPath === '/perusahaan/lowongan' || str_starts_with($currentPath, '/perusahaan/lowongan/edit')],
                ['icon' => 'M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z', 'label' => 'Pelamar', 'url' => base_url('/perusahaan/lamaran'), 'active' => $currentPath === '/perusahaan/lamaran'],
            ],
        ],
    ];
}

$roleLabel = match($userRole) {
    'admin' => 'Administrator BKK',
    'alumni' => 'Alumni SMK',
    'perusahaan' => 'Mitra Perusahaan',
    default => 'Pengguna',
};
?>

<div class="flex flex-col lg:flex-row min-h-screen bg-slate-50/70">
    <!-- Sidebar Desktop -->
    <aside class="portal-dashboard-sidebar w-64 bg-white border-r border-slate-200/90 hidden lg:flex flex-col flex-shrink-0 fixed z-30">
        <div class="portal-sidebar-brand">
            <img class="portal-brand-mark" src="<?= e(base_url('/assets/img/logo-smk-pasundan-2.png')) ?>" alt="" width="380" height="400">
            <div class="min-w-0">
                <p class="text-[15px] font-extrabold text-slate-900 tracking-tight leading-tight">Alumni Portal</p>
                <p class="text-xs font-semibold text-slate-500 truncate mt-0.5"><?= e($roleLabel) ?></p>
            </div>
        </div>

        <!-- Grouped Navigation Links -->
        <nav class="portal-sidebar-nav flex-1 px-3 py-3 space-y-4 overflow-y-auto" aria-label="Navigasi dasbor">
            <?php foreach ($menuGroups as $group): ?>
                <div class="portal-sidebar-group">
                    <p class="portal-sidebar-group-title"><?= e($group['title']) ?></p>
                    <div class="space-y-0.5">
                        <?php foreach ($group['items'] as $item): ?>
                            <?php $badgeCount = (int) ($item['badge'] ?? 0); ?>
                            <a href="<?= e($item['url']) ?>"<?= $item['active'] ? ' aria-current="page"' : '' ?>
                               class="portal-sidebar-link<?= $item['active'] ? ' is-active' : '' ?>">
                                <svg class="portal-sidebar-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="<?= $item['icon'] ?>"/>
                                </svg>
                                <span class="truncate flex-1"><?= e($item['label']) ?></span>
                                <?php if ($badgeCount > 0): ?>
                                    <span class="portal-sidebar-badge"><?= $badgeCount > 99 ? '99+' : $badgeCount ?></span>
                                <?php endif; ?>
                            </a>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </nav>

        <!-- Bottom Actions -->
        <div class="p-3 border-t border-slate-100 bg-slate-50/70">
            <a href="<?= e(base_url('/')) ?>" class="portal-sidebar-link">
                <svg class="portal-sidebar-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/>
                </svg>
                <span>Kembali ke Portal Publik</span>
            </a>
        </div>
    </aside>

    <!-- Main Content Area -->
    <div class="flex-1 lg:ml-64 flex flex-col min-w-0">
        <!-- Top Sticky Header -->
        <div class="portal-dashboard-heading">
            <div class="min-w-0">
                <h1 class="text-base sm:text-lg font-extrabold text-slate-900 tracking-tight break-words"><?= e($pageTitle ?? 'Dashboard') ?></h1>
                <?php if (!empty($pageSubtitle)): ?>
                    <p class="hidden sm:block text-xs font-medium text-slate-500 mt-0.5 truncate"><?= e($pageSubtitle) ?></p>
                <?php endif; ?>
            </div>
            <div class="portal-dashboard-controls">
                <details class="portal-dashboard-menu lg:hidden" x-data
                         @click.outside="$el.open = false"
                         @keydown.escape="if ($el.open) { $el.open = false; $refs.toggle.focus() }">
                    <summary class="portal-dashboard-menu-toggle" x-ref="toggle">
                        <svg aria-hidden="true" width="20" height="20" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/>
                        </svg>
                        <span class="sr-only">Menu Dasbor</span>
                    </summary>
                    <nav aria-label="Navigasi dasbor" class="portal-dashboard-menu-panel">
                        <?php foreach ($menuGroups as $group): ?>
                            <p class="px-3 pt-2 pb-1 text-[10px] font-extrabold uppercase tracking-wider text-slate-400"><?= e($group['title']) ?></p>
                            <?php foreach ($group['items'] as $item): ?>
                                <?php $badgeCount = (int) ($item['badge'] ?? 0); ?>
                                <a class="flex items-center justify-between gap-2 rounded-lg px-3 py-2 text-sm font-semibold <?= $item['active'] ? 'bg-blue-50 text-[#174fd3]' : 'text-slate-700 hover:bg-slate-100' ?>"
                                   href="<?= e($item['url']) ?>"<?= $item['active'] ? ' aria-current="page"' : '' ?>>
                                    <span><?= e($item['label']) ?></span>
                                    <?php if ($badgeCount > 0): ?>
                                        <span class="portal-sidebar-badge"><?= $badgeCount ?></span>
                                    <?php endif; ?>
                                </a>
                            <?php endforeach; ?>
                        <?php endforeach; ?>
                        <a class="mt-1 border-t border-slate-100 pt-2 rounded-lg px-3 py-2 text-sm font-bold text-[#174fd3] hover:bg-blue-50" href="<?= e(base_url('/')) ?>">← Kembali ke Portal Publik</a>
                    </nav>
                </details>
                <?php require __DIR__ . '/account_actions.php'; ?>
            </div>
        </div>

        <!-- Page Content -->
        <div class="p-4 lg:p-6 min-w-0">
            <?php require __DIR__ . '/flash.php'; ?>
            <?php if (isset($pageActions)): ?>
                <div class="flex flex-wrap items-center justify-end gap-2 mb-4">
                    <?= $pageActions ?>
                </div>
            <?php endif; ?>
