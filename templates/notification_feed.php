<!-- Notifications Feed -->
<section id="notifikasi" aria-labelledby="notifikasi-title" class="portal-notification-feed bg-white rounded-3xl p-6 border border-slate-200/90 shadow-xs">
    <div class="flex items-center justify-between mb-4">
        <h2 id="notifikasi-title" class="text-base font-bold text-slate-900 flex items-center gap-2">
            <svg class="w-5 h-5 text-primary-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/>
            </svg>
            <span>Notifikasi Terkini</span>
        </h2>
    </div>

    <?php if (empty($notifications)): ?>
        <div class="py-8 text-center text-slate-400">
            <p class="text-xs">Belum ada notifikasi baru untuk Anda.</p>
        </div>
    <?php else: ?>
        <div class="divide-y divide-slate-100">
            <?php foreach ($notifications as $notif): ?>
                <div class="py-3 flex items-start gap-3">
                    <div class="w-2 h-2 rounded-full bg-primary-600 mt-1.5 flex-shrink-0"></div>
                    <div class="flex-1 min-w-0">
                        <h3 class="text-xs font-bold text-slate-800 line-clamp-1"><?= e($notif['judul']) ?></h3>
                        <p class="text-[11px] text-slate-500 line-clamp-2 mt-0.5"><?= e($notif['pesan']) ?></p>
                        <span class="text-[10px] text-slate-400 mt-1 block"><?= time_ago($notif['created_at']) ?></span>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>
