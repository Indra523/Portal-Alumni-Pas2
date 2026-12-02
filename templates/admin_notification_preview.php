<?php
$notificationPreview = db()->select(
    'SELECT id, judul, pesan, tipe, is_read, created_at FROM notifikasi WHERE user_id = ? ORDER BY created_at DESC, id DESC LIMIT 5',
    [$userId]
);
?>
<section class="notification-popover" id="admin-notification-popover" popover="auto" aria-labelledby="admin-notification-heading">
    <div class="notification-popover-header">
        <div>
            <h2 id="admin-notification-heading">Notifikasi</h2>
            <p><?= $notifCount > 0 ? number_format($notifCount, 0, ',', '.') . ' belum dibaca' : 'Semua sudah dibaca' ?></p>
        </div>
        <button class="notification-close" id="admin-notification-close" type="button" popovertarget="admin-notification-popover"
                popovertargetaction="hide" aria-label="Tutup notifikasi">×</button>
    </div>
    <div class="notification-popover-body">
        <?php if ($notificationPreview): ?>
            <ul role="list">
                <?php foreach ($notificationPreview as $preview): ?>
                    <?php $tone = in_array($preview['tipe'], ['success', 'warning', 'danger'], true) ? $preview['tipe'] : 'info'; ?>
                    <li>
                        <form method="post" action="<?= e($notificationUrl) ?>">
                            <?= csrfField() ?>
                            <input type="hidden" name="id" value="<?= (int) $preview['id'] ?>">
                            <button class="notification-preview-item<?= $preview['is_read'] ? '' : ' is-unread' ?>" type="submit" name="action" value="open">
                                <span class="notification-marker" data-tone="<?= e($tone) ?>" aria-hidden="true"></span>
                                <span class="notification-preview-copy">
                                    <strong><?= e($preview['judul']) ?></strong>
                                    <span class="notification-preview-message"><?= e($preview['pesan']) ?></span>
                                    <span class="notification-preview-meta">
                                        <?php if (!empty($preview['created_at'])): ?>
                                            <time datetime="<?= e(date(DATE_ATOM, strtotime($preview['created_at']))) ?>"><?= e(time_ago($preview['created_at'])) ?></time>
                                        <?php endif; ?>
                                        <?php if (!$preview['is_read']): ?><span class="notification-state">Belum dibaca</span><?php endif; ?>
                                    </span>
                                </span>
                                <span class="notification-preview-arrow" aria-hidden="true">›</span>
                            </button>
                        </form>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php else: ?>
            <p class="notification-empty">Belum ada notifikasi.</p>
        <?php endif; ?>
    </div>
    <div class="notification-popover-footer">
        <a href="<?= e($notificationUrl) ?>">Lihat Semua Notifikasi <span aria-hidden="true">→</span></a>
    </div>
</section>
