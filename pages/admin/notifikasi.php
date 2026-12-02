<?php

requireRole('admin');

$db = db();
$recipientId = getUserId();
$notificationPath = '/admin/notifikasi';
$filter = ($_GET['filter'] ?? '') === 'unread' ? 'unread' : 'all';
$rawSearch = $_GET['search'] ?? '';
$search = is_string($rawSearch) ? mb_substr(trim($rawSearch), 0, 120) : '';
$viewId = filter_var($_GET['lihat'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$queryString = http_build_query(array_filter([
    'filter' => $filter !== 'all' ? $filter : '',
    'search' => $search,
], static fn(string $value): bool => $value !== ''));
$listUrl = base_url($notificationPath . ($queryString !== '' ? '?' . $queryString : ''));

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = $_POST['csrf_token'] ?? null;
    if (!is_string($token) || isCSRFTokenExpired() || !validateCSRFToken($token)) {
        http_response_code(403);
        exit('Sesi formulir tidak valid. Muat ulang halaman dan coba lagi.');
    }

    $action = $_POST['action'] ?? '';
    $notificationId = filter_var($_POST['id'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    $redirectTo = $listUrl;

    if ($action === 'mark_all_read') {
        if ($db->update('UPDATE notifikasi SET is_read = 1 WHERE user_id = ? AND is_read = 0', [$recipientId])) {
            logActivity($recipientId, 'Semua notifikasi ditandai dibaca');
            setFlash('success', 'Semua notifikasi ditandai sudah dibaca.');
        }
    } elseif ($action === 'delete_all') {
        if ($db->delete('DELETE FROM notifikasi WHERE user_id = ?', [$recipientId])) {
            logActivity($recipientId, 'Semua notifikasi dihapus');
            setFlash('success', 'Semua notifikasi di kotak masuk Anda dihapus.');
        }
    } elseif ($notificationId && in_array($action, ['open', 'mark_read', 'delete'], true)) {
        $notification = $db->selectOne('SELECT id, link FROM notifikasi WHERE id = ? AND user_id = ?', [$notificationId, $recipientId]);
        if (!$notification) {
            setFlash('warning', 'Notifikasi tidak tersedia.');
        } elseif ($action === 'delete') {
            if ($db->delete('DELETE FROM notifikasi WHERE id = ? AND user_id = ?', [$notificationId, $recipientId])) {
                logActivity($recipientId, 'Notifikasi dihapus', "ID: $notificationId");
                setFlash('success', 'Notifikasi dihapus.');
            }
        } else {
            if ($db->update('UPDATE notifikasi SET is_read = 1 WHERE id = ? AND user_id = ? AND is_read = 0', [$notificationId, $recipientId])) {
                logActivity($recipientId, 'Notifikasi dibaca', "ID: $notificationId");
            }

            if ($action === 'open') {
                $redirectTo = base_url($notificationPath . '?lihat=' . $notificationId);
                $storedLink = trim($notification['link'] ?? '');
                $linkParts = parse_url($storedLink);
                $portalParts = parse_url(base_url());
                if ($storedLink !== '' && $linkParts !== false && !preg_match('/[\x00-\x20\x7f\\\\]/', $storedLink)) {
                    if (str_starts_with($storedLink, '/') && !str_starts_with($storedLink, '//')) {
                        $redirectTo = base_url($storedLink);
                    } elseif (
                        !isset($linkParts['user']) && !isset($linkParts['pass'])
                        && strcasecmp($linkParts['scheme'] ?? '', $portalParts['scheme'] ?? '') === 0
                        && strcasecmp($linkParts['host'] ?? '', $portalParts['host'] ?? '') === 0
                        && ($linkParts['port'] ?? null) === ($portalParts['port'] ?? null)
                        && !empty($linkParts['host'])
                    ) {
                        $redirectTo = $storedLink;
                    }
                }
            }
        }
    }

    header('Location: ' . $redirectTo, true, 303);
    exit;
}

$counts = $db->selectOne(
    'SELECT COUNT(*) AS total, COUNT(CASE WHEN is_read = 0 THEN 1 END) AS unread FROM notifikasi WHERE user_id = ?',
    [$recipientId]
);
$where = 'WHERE user_id = ?';
$params = [$recipientId];
if ($viewId) {
    $where .= ' AND id = ?';
    $params[] = $viewId;
} else {
    if ($filter === 'unread') {
        $where .= ' AND is_read = 0';
    }
    if ($search !== '') {
        $needle = '%' . strtr($search, ['=' => '==', '%' => '=%', '_' => '=_']) . '%';
        $where .= " AND (judul LIKE ? ESCAPE '=' OR pesan LIKE ? ESCAPE '=')";
        $params[] = $needle;
        $params[] = $needle;
    }
}

$total = $db->count("SELECT COUNT(*) FROM notifikasi $where", $params);
$pagination = paginate($total, 20, $listUrl);
$notifications = $db->select(
    "SELECT id, judul, pesan, tipe, is_read, created_at FROM notifikasi $where
     ORDER BY created_at DESC, id DESC LIMIT {$pagination->per_page} OFFSET {$pagination->offset}",
    $params
);
if ($viewId && !$notifications) {
    http_response_code(404);
}

$pageTitle = $viewId ? 'Detail Notifikasi' : 'Notifikasi';
$pageSubtitle = 'Kotak masuk Anda';
?>
<?php require __DIR__ . '/../../templates/header.php'; ?>
<?php require __DIR__ . '/../../templates/sidebar.php'; ?>

<div class="admin-notifications">
    <?php if ($viewId): ?>
        <a class="notification-link notification-back" href="<?= e($listUrl) ?>">← Kembali ke semua notifikasi</a>
    <?php else: ?>
        <section class="notification-tools" aria-label="Filter dan tindakan notifikasi">
            <nav class="notification-tabs" aria-label="Filter notifikasi">
                <a href="<?= e(base_url($notificationPath . ($search !== '' ? '?' . http_build_query(['search' => $search]) : ''))) ?>"
                   <?= $filter === 'all' ? 'aria-current="page"' : '' ?>>Semua <span><?= (int) $counts['total'] ?></span></a>
                <a href="<?= e(base_url($notificationPath . '?' . http_build_query(['filter' => 'unread'] + ($search !== '' ? ['search' => $search] : [])))) ?>"
                   <?= $filter === 'unread' ? 'aria-current="page"' : '' ?>>Belum dibaca <span><?= (int) $counts['unread'] ?></span></a>
            </nav>
            <form class="notification-search" method="get" action="<?= e(base_url($notificationPath)) ?>" role="search">
                <?php if ($filter === 'unread'): ?><input type="hidden" name="filter" value="unread"><?php endif; ?>
                <label class="sr-only" for="notification-search">Cari notifikasi</label>
                <input type="search" id="notification-search" name="search" maxlength="120" placeholder="Cari notifikasi" value="<?= e($search) ?>">
                <button class="notification-control" type="submit">Cari</button>
            </form>
            <?php if ((int) $counts['unread'] > 0): ?>
                <form method="post" action="<?= e($listUrl) ?>">
                    <?= csrfField() ?>
                    <button class="notification-control" type="submit" name="action" value="mark_all_read">Tandai semua dibaca</button>
                </form>
            <?php endif; ?>
        </section>
    <?php endif; ?>

    <section class="notification-inbox" aria-labelledby="notification-inbox-title">
        <h2 class="sr-only" id="notification-inbox-title"><?= $viewId ? 'Isi notifikasi' : 'Daftar notifikasi' ?></h2>
        <?php if (!$notifications): ?>
            <p class="notification-empty">
                <?= $viewId ? 'Notifikasi ini tidak tersedia.' : ($search !== '' ? 'Tidak ada hasil yang sesuai.' : ($filter === 'unread' ? 'Semua notifikasi sudah dibaca.' : 'Belum ada notifikasi.')) ?>
            </p>
        <?php else: ?>
            <ul class="notification-inbox-list" role="list">
                <?php foreach ($notifications as $item): ?>
                    <?php
                    $isUnread = !(bool) $item['is_read'];
                    $itemId = (int) $item['id'];
                    $tone = in_array($item['tipe'], ['success', 'warning', 'danger'], true) ? $item['tipe'] : 'info';
                    ?>
                    <li class="notification-record<?= $isUnread ? ' is-unread' : '' ?>">
                        <span class="notification-marker" data-tone="<?= e($tone) ?>" aria-hidden="true"></span>
                        <div class="notification-record-copy">
                            <div class="notification-record-heading">
                                <h3><?= e($item['judul']) ?></h3>
                                <?php if ($isUnread): ?><span class="notification-state">Belum dibaca</span><?php endif; ?>
                            </div>
                            <p><?= e($item['pesan']) ?></p>
                            <?php if (!empty($item['created_at'])): ?>
                                <time datetime="<?= e(date(DATE_ATOM, strtotime($item['created_at']))) ?>"><?= e(format_date($item['created_at'], 'j F Y, H:i')) ?></time>
                            <?php endif; ?>
                        </div>
                        <div class="notification-record-actions">
                            <?php if (!$viewId || $isUnread): ?>
                                <form method="post" action="<?= e($listUrl) ?>">
                                    <?= csrfField() ?>
                                    <input type="hidden" name="id" value="<?= $itemId ?>">
                                    <?php if (!$viewId): ?><button class="notification-link" type="submit" name="action" value="open">Buka <span class="sr-only"><?= e($item['judul']) ?></span></button><?php endif; ?>
                                    <?php if ($isUnread): ?><button class="notification-link" type="submit" name="action" value="mark_read">Tandai dibaca <span class="sr-only"><?= e($item['judul']) ?></span></button><?php endif; ?>
                                </form>
                            <?php endif; ?>
                            <details class="notification-delete">
                                <summary>Hapus <span class="sr-only"><?= e($item['judul']) ?></span></summary>
                                <form method="post" action="<?= e($listUrl) ?>">
                                    <?= csrfField() ?>
                                    <input type="hidden" name="id" value="<?= $itemId ?>">
                                    <button class="notification-control is-danger" type="submit" name="action" value="delete">Konfirmasi hapus</button>
                                </form>
                            </details>
                        </div>
                    </li>
                <?php endforeach; ?>
            </ul>

            <?php if ($pagination->total_pages > 1): ?>
                <nav class="notification-pagination" aria-label="Halaman notifikasi">
                    <?php if ($pagination->current_page > 1): ?><a class="notification-link" href="<?= e($pagination->url($pagination->current_page - 1)) ?>" rel="prev">Sebelumnya</a><?php endif; ?>
                    <span>Halaman <?= $pagination->current_page ?> dari <?= $pagination->total_pages ?></span>
                    <?php if ($pagination->current_page < $pagination->total_pages): ?><a class="notification-link" href="<?= e($pagination->url($pagination->current_page + 1)) ?>" rel="next">Berikutnya</a><?php endif; ?>
                </nav>
            <?php endif; ?>
        <?php endif; ?>
    </section>

    <?php if (!$viewId && (int) $counts['total'] > 0): ?>
        <details class="notification-delete notification-delete-all">
            <summary>Hapus semua notifikasi</summary>
            <p>Semua notifikasi di kotak masuk Anda akan dihapus permanen.</p>
            <form method="post" action="<?= e($listUrl) ?>">
                <?= csrfField() ?>
                <button class="notification-control is-danger" type="submit" name="action" value="delete_all">Konfirmasi hapus semua</button>
            </form>
        </details>
    <?php endif; ?>
</div>

<?php require __DIR__ . '/../../templates/footer_sidebar.php'; ?>
</main>
</body>
</html>
