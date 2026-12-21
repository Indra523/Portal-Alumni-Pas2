<?php
/**
 * Reusable Comments Section (Berita & Lowongan)
 * Requires: $commentTargetType ('berita'|'lowongan'), $commentTargetId (int),
 *           $commentReturnUrl (string), $commentState (array), $commentsData (array)
 */
$isCommentAdmin = isAdmin();
$currentCommentUser = getUserId();
$commentList = $commentsData['items'] ?? [];
$visibleCommentCount = (int) ($commentsData['visible_count'] ?? 0);
$commentFlash = getCommentFlash();
$commentCsrf = generateCSRFToken();
?>
<section class="portal-comments" id="komentar" aria-labelledby="komentar-title">
    <div class="portal-comments-head">
        <h2 id="komentar-title">Komentar (<?= $visibleCommentCount ?>)</h2>
        <p class="portal-comments-rule">Dilengkapi filter otomatis untuk menjaga diskusi tetap santun dan sehat.</p>
    </div>

    <?php if (!empty($commentFlash)): ?>
        <div class="<?= ($commentFlash['type'] ?? 'success') === 'error' ? 'portal-comments-alert' : 'portal-comments-flash' ?>" role="status">
            <?= e($commentFlash['message']) ?>
        </div>
    <?php endif; ?>

    <?php if (!empty($commentState['error'])): ?>
        <div class="portal-comments-alert" role="alert">
            <?= e($commentState['error']) ?>
        </div>
    <?php endif; ?>

    <?php if (isLoggedIn()): ?>
        <form class="portal-comment-form" method="post" action="<?= e(base_url($commentReturnUrl)) ?>">
            <input type="hidden" name="csrf_token" value="<?= e($commentCsrf) ?>">
            <input type="hidden" name="comment_action" value="create">
            <label for="comment_isi">Tulis komentar sebagai <?= e(getUserName() ?? 'Pengguna') ?></label>
            <textarea id="comment_isi" name="comment_isi" required minlength="3" maxlength="1000"
                      placeholder="Sampaikan pertanyaan, tanggapan, atau informasi bermanfaat dengan bahasa yang santun..."><?= e(($commentState['old_parent_id'] ?? 0) === 0 ? ($commentState['old_isi'] ?? '') : '') ?></textarea>
            <div class="portal-comment-form-foot">
                <span class="portal-comment-hint">Maks. 1.000 karakter · Kata kasar, spam, dan tautan eksternal otomatis ditolak.</span>
                <button type="submit" class="portal-comment-btn">Kirim Komentar</button>
            </div>
        </form>
    <?php else: ?>
        <div class="portal-comment-guest">
            <span>Masuk dengan akun Alumni, Mitra BKK, atau Admin untuk menulis atau membalas komentar.</span>
            <a class="portal-comment-btn" href="<?= e(base_url('/login')) ?>">Masuk untuk Berkomentar</a>
        </div>
    <?php endif; ?>

    <?php if (empty($commentList)): ?>
        <p class="portal-comment-empty">Belum ada komentar. Jadilah yang pertama memulai diskusi yang sehat.</p>
    <?php else: ?>
        <ul class="portal-comment-list">
            <?php foreach ($commentList as $item): ?>
                <?php
                $isHiddenItem = ($item['status'] ?? 'published') === 'hidden';
                $canDeleteItem = $isCommentAdmin || ($currentCommentUser !== null && (int) $item['user_id'] === (int) $currentCommentUser);
                $roleClass = match ($item['role']) {
                    'admin' => 'role-admin',
                    'perusahaan' => 'role-perusahaan',
                    default => 'role-alumni',
                };
                $roleLabel = match ($item['role']) {
                    'admin' => 'Admin BKK',
                    'perusahaan' => 'Mitra BKK',
                    default => 'Alumni' . (!empty($item['author_tahun_lulus']) ? ' ' . $item['author_tahun_lulus'] : ''),
                };
                ?>
                <li id="komentar-<?= (int) $item['id'] ?>" class="portal-comment-card<?= $isHiddenItem ? ' is-hidden' : '' ?>">
                    <div class="portal-comment-meta">
                        <div class="portal-comment-author">
                            <span class="portal-comment-name"><?= e($item['author_name']) ?></span>
                            <span class="portal-comment-badge <?= e($roleClass) ?>"><?= e($roleLabel) ?></span>
                            <?php if ($isHiddenItem): ?>
                                <span class="portal-comment-badge status-hidden">Disembunyikan</span>
                            <?php endif; ?>
                        </div>
                        <time class="portal-comment-time" datetime="<?= e($item['created_at']) ?>">
                            <?= e(time_ago($item['created_at'])) ?>
                        </time>
                    </div>

                    <p class="portal-comment-body"><?= nl2br(e($item['isi'])) ?></p>

                    <div class="portal-comment-actions">
                        <?php if ($isCommentAdmin): ?>
                            <form method="post" action="<?= e(base_url($commentReturnUrl)) ?>">
                                <input type="hidden" name="csrf_token" value="<?= e($commentCsrf) ?>">
                                <input type="hidden" name="comment_id" value="<?= (int) $item['id'] ?>">
                                <input type="hidden" name="comment_action" value="<?= $isHiddenItem ? 'show' : 'hide' ?>">
                                <button type="submit" class="portal-comment-link warn">
                                    <?= $isHiddenItem ? 'Tampilkan' : 'Sembunyikan' ?>
                                </button>
                            </form>
                        <?php endif; ?>

                        <?php if ($canDeleteItem): ?>
                            <form method="post" action="<?= e(base_url($commentReturnUrl)) ?>" onsubmit="return confirm('Hapus komentar ini?')">
                                <input type="hidden" name="csrf_token" value="<?= e($commentCsrf) ?>">
                                <input type="hidden" name="comment_id" value="<?= (int) $item['id'] ?>">
                                <input type="hidden" name="comment_action" value="delete">
                                <button type="submit" class="portal-comment-link danger">Hapus</button>
                            </form>
                        <?php endif; ?>
                    </div>

                    <?php if (isLoggedIn() && !$isHiddenItem): ?>
                        <details class="portal-comment-reply-details"<?= ((int) ($commentState['old_parent_id'] ?? 0) === (int) $item['id']) ? ' open' : '' ?>>
                            <summary>Balas komentar</summary>
                            <form class="portal-comment-reply-form" method="post" action="<?= e(base_url($commentReturnUrl)) ?>">
                                <input type="hidden" name="csrf_token" value="<?= e($commentCsrf) ?>">
                                <input type="hidden" name="comment_action" value="create">
                                <input type="hidden" name="parent_id" value="<?= (int) $item['id'] ?>">
                                <textarea name="comment_isi" required minlength="3" maxlength="1000"
                                          placeholder="Tulis balasan untuk <?= e($item['author_name']) ?>..."><?= ((int) ($commentState['old_parent_id'] ?? 0) === (int) $item['id']) ? e($commentState['old_isi'] ?? '') : '' ?></textarea>
                                <div class="portal-comment-form-foot">
                                    <span class="portal-comment-hint">Balasan juga diperiksa filter sehat.</span>
                                    <button type="submit" class="portal-comment-btn">Kirim Balasan</button>
                                </div>
                            </form>
                        </details>
                    <?php endif; ?>

                    <?php if (!empty($item['replies'])): ?>
                        <ul class="portal-comment-replies">
                            <?php foreach ($item['replies'] as $reply): ?>
                                <?php
                                $isHiddenReply = ($reply['status'] ?? 'published') === 'hidden';
                                $canDeleteReply = $isCommentAdmin || ($currentCommentUser !== null && (int) $reply['user_id'] === (int) $currentCommentUser);
                                $rRoleClass = match ($reply['role']) {
                                    'admin' => 'role-admin',
                                    'perusahaan' => 'role-perusahaan',
                                    default => 'role-alumni',
                                };
                                $rRoleLabel = match ($reply['role']) {
                                    'admin' => 'Admin BKK',
                                    'perusahaan' => 'Mitra BKK',
                                    default => 'Alumni' . (!empty($reply['author_tahun_lulus']) ? ' ' . $reply['author_tahun_lulus'] : ''),
                                };
                                ?>
                                <li id="komentar-<?= (int) $reply['id'] ?>" class="portal-comment-reply-item<?= $isHiddenReply ? ' is-hidden' : '' ?>">
                                    <div class="portal-comment-meta">
                                        <div class="portal-comment-author">
                                            <span class="portal-comment-name"><?= e($reply['author_name']) ?></span>
                                            <span class="portal-comment-badge <?= e($rRoleClass) ?>"><?= e($rRoleLabel) ?></span>
                                            <?php if ($isHiddenReply): ?>
                                                <span class="portal-comment-badge status-hidden">Disembunyikan</span>
                                            <?php endif; ?>
                                        </div>
                                        <time class="portal-comment-time" datetime="<?= e($reply['created_at']) ?>">
                                            <?= e(time_ago($reply['created_at'])) ?>
                                        </time>
                                    </div>
                                    <p class="portal-comment-body"><?= nl2br(e($reply['isi'])) ?></p>
                                    <?php if ($isCommentAdmin || $canDeleteReply): ?>
                                        <div class="portal-comment-actions">
                                            <?php if ($isCommentAdmin): ?>
                                                <form method="post" action="<?= e(base_url($commentReturnUrl)) ?>">
                                                    <input type="hidden" name="csrf_token" value="<?= e($commentCsrf) ?>">
                                                    <input type="hidden" name="comment_id" value="<?= (int) $reply['id'] ?>">
                                                    <input type="hidden" name="comment_action" value="<?= $isHiddenReply ? 'show' : 'hide' ?>">
                                                    <button type="submit" class="portal-comment-link warn">
                                                        <?= $isHiddenReply ? 'Tampilkan' : 'Sembunyikan' ?>
                                                    </button>
                                                </form>
                                            <?php endif; ?>
                                            <?php if ($canDeleteReply): ?>
                                                <form method="post" action="<?= e(base_url($commentReturnUrl)) ?>" onsubmit="return confirm('Hapus balasan ini?')">
                                                    <input type="hidden" name="csrf_token" value="<?= e($commentCsrf) ?>">
                                                    <input type="hidden" name="comment_id" value="<?= (int) $reply['id'] ?>">
                                                    <input type="hidden" name="comment_action" value="delete">
                                                    <button type="submit" class="portal-comment-link danger">Hapus</button>
                                                </form>
                                            <?php endif; ?>
                                        </div>
                                    <?php endif; ?>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    <?php endif; ?>
                </li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>
</section>
