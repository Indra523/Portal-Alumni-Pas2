<?php
$notifCount = getUnreadNotificationCount($userId);
$dashboardUrl = match($userRole) {
    'admin' => base_url('/admin/dashboard'),
    'alumni' => base_url('/alumni/dashboard'),
    'perusahaan' => base_url('/perusahaan/dashboard'),
    default => base_url('/'),
};
$notificationUrl = match ($userRole) {
    'admin' => base_url('/admin/notifikasi'),
    'alumni', 'perusahaan' => $dashboardUrl . '#notifikasi',
    default => $dashboardUrl,
};
$displayAccountName = ($userRole === 'admin' && str_contains((string) ($userName ?? ''), '@'))
    ? 'Admin BKK'
    : ($userName ?? 'User');
$accountRoleLabel = match ($userRole) {
    'admin' => 'Administrator',
    'alumni' => 'Alumni',
    'perusahaan' => 'Mitra BKK',
    default => 'Pengguna',
};
$showNotificationPreview = $userRole === 'admin';
$bellLabel = $notifCount > 0 ? 'Notifikasi, ' . $notifCount . ' belum dibaca' : 'Notifikasi';
$bellClass = 'portal-account-bell relative p-2.5 text-slate-500 hover:text-slate-800 hover:bg-slate-100 rounded-xl transition-colors';
?>
<?php foreach ($showNotificationPreview ? ['link', 'preview'] : ['link'] as $bellVariant): ?>
    <?php if ($bellVariant === 'preview'): ?>
        <button type="button" id="admin-notification-trigger" class="<?= e($bellClass) ?> notification-trigger"
                popovertarget="admin-notification-popover" aria-label="<?= e($bellLabel) ?>">
    <?php else: ?>
        <a href="<?= e($notificationUrl) ?>" class="<?= e($bellClass) ?><?= $showNotificationPreview ? ' notification-fallback' : '' ?>"
           aria-label="<?= e($bellLabel) ?>">
    <?php endif; ?>
        <svg aria-hidden="true" class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/>
        </svg>
        <?php if ($notifCount > 0): ?>
            <span aria-hidden="true" class="absolute top-1.5 right-1.5 w-4 h-4 bg-rose-500 text-white text-[10px] rounded-full flex items-center justify-center font-extrabold ring-2 ring-white"><?= $notifCount > 9 ? '9+' : $notifCount ?></span>
        <?php endif; ?>
    <?php if ($bellVariant === 'preview'): ?>
        </button>
    <?php else: ?>
        </a>
    <?php endif; ?>
<?php endforeach; ?>
<?php if ($showNotificationPreview): ?>
    <?php require __DIR__ . '/admin_notification_preview.php'; ?>
<?php endif; ?>

<!-- User Profile Menu -->
<div class="relative" x-data="{ open: false }" @click.away="open = false"
     @keydown.escape.stop="if (open) { open = false; $refs.accountToggle.focus() }">
    <button type="button" x-ref="accountToggle" @click="open = !open"
            :aria-expanded="open.toString()" aria-controls="site-account-menu" aria-label="Menu akun"
            class="portal-account-toggle flex items-center gap-2.5 px-1.5 sm:pl-2 sm:pr-3 py-1.5 rounded-xl border border-slate-200 bg-white hover:border-blue-300 hover:shadow-sm transition-colors">
        <div class="w-8 h-8 rounded-full bg-[#174fd3] text-white flex items-center justify-center font-bold text-xs shadow-sm">
            <?= e(getInitials($displayAccountName)) ?>
        </div>
        <div class="text-left hidden sm:block">
            <div class="text-sm font-bold text-slate-800 max-w-[160px] truncate leading-tight"><?= e($displayAccountName) ?></div>
            <div class="text-[11px] font-semibold text-slate-500"><?= e($accountRoleLabel) ?></div>
        </div>
        <svg aria-hidden="true" class="hidden sm:block w-4 h-4 text-slate-400 transition-transform duration-200" :class="{'rotate-180': open}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
        </svg>
    </button>

    <div id="site-account-menu" x-show="open"
         x-transition:enter="transition ease-out duration-150"
         x-transition:enter-start="transform opacity-0 scale-95"
         x-transition:enter-end="transform opacity-100 scale-100"
         x-transition:leave="transition ease-in duration-100"
         x-transition:leave-start="transform opacity-100 scale-100"
         x-transition:leave-end="transform opacity-0 scale-95"
         class="absolute right-0 mt-2 w-64 bg-white rounded-2xl shadow-xl border border-slate-100 py-2 z-50"
         style="display: none;">
        <div class="px-4 py-2.5 border-b border-slate-100">
            <p class="text-xs text-slate-400 font-medium">Masuk sebagai</p>
            <p class="text-sm font-bold text-slate-900 truncate"><?= e($userName ?? 'User') ?></p>
            <div class="mt-1"><?= roleBadge($userRole ?? '') ?></div>
        </div>
        <div class="py-1">
            <a href="<?= e($dashboardUrl) ?>"
               class="flex items-center gap-2.5 px-4 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50 hover:text-[#174fd3] transition-colors">
                <svg class="w-4 h-4 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/></svg>
                Dashboard Utama
            </a>
            <?php if ($userRole === 'admin'): ?>
                <a href="<?= e(base_url('/admin/notifikasi')) ?>"
                   class="flex items-center gap-2.5 px-4 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50 hover:text-[#174fd3] transition-colors">
                    <svg class="w-4 h-4 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/></svg>
                    Kotak Notifikasi<?= $notifCount > 0 ? ' (' . $notifCount . ')' : '' ?>
                </a>
            <?php endif; ?>
            <?php if ($userRole === 'alumni'): ?>
                <a href="<?= base_url('/alumni/profil') ?>"
                   class="flex items-center gap-2.5 px-4 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50 hover:text-[#174fd3] transition-colors">
                    <svg class="w-4 h-4 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>
                    Profil &amp; Riwayat
                </a>
                <a href="<?= base_url('/alumni/tracer-study') ?>"
                   class="flex items-center gap-2.5 px-4 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50 hover:text-[#174fd3] transition-colors">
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
