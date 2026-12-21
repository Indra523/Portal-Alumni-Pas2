<?php
/**
 * =====================================================
 * COMMENT SYSTEM & HEALTHY CONTENT FILTER
 * Portal Alumni SMK Pasundan 2 Bandung
 * =====================================================
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../config/csrf.php';
require_once __DIR__ . '/functions.php';
require_once __DIR__ . '/auth.php';

function setCommentFlash(string $type, string $message): void {
    $_SESSION['comment_flash'] = ['type' => $type, 'message' => $message];
}

function getCommentFlash(): ?array {
    if (isset($_SESSION['comment_flash'])) {
        $flash = $_SESSION['comment_flash'];
        unset($_SESSION['comment_flash']);
        return $flash;
    }
    return null;
}

function commentFilterCategories(): array {
    return [
        'kasar' => 'Kata Kasar / Makian',
        'sara_porno' => 'Pornografi / SARA',
        'spam_judi' => 'Spam / Judi Online',
        'umum' => 'Lainnya / Umum',
    ];
}

/**
 * Daftar bawaan kata & frasa tidak sehat (digunakan untuk seed awal & fallback)
 */
function commentDefaultFilterEntries(): array {
    $entries = [];

    $kasar = [
        'anjing', 'anjir', 'anjay', 'anjrit', 'anjrot', 'babi', 'bangsat', 'bajingan',
        'brengsek', 'bedebah', 'kampret', 'keparat', 'bangke', 'sialan', 'kurangajar',
        'goblok', 'goblog', 'tolol', 'idiot', 'bego', 'begok', 'bloon', 'dungu', 'oon',
        'bodoh', 'geblek', 'gila', 'sinting', 'sarap', 'setan', 'iblis', 'jahanam',
        'bitch', 'fuck', 'fucking', 'shit', 'asshole', 'bastard', 'dick', 'pussy', 'whore', 'slut',
        'taik', 'tai', 'taek', 'berak', 'kencing', 'bacot', 'cocot', 'congormu', 'congor',
        'kimak', 'pukimak', 'puki', 'jancok', 'jancuk', 'cukimai', 'cok', 'asu',
        'kehed', 'sia', 'jurig', 'koplok', 'belegug', 'boloho',
    ];
    foreach ($kasar as $w) {
        $entries[] = ['kata' => $w, 'jenis' => 'kata', 'kategori' => 'kasar'];
    }

    $saraPorno = [
        'kontol', 'memek', 'jembut', 'pepek', 'ngentot', 'entot', 'ngewe', 'ewe',
        'perek', 'pelacur', 'lonte', 'sundal', 'jalang', 'jablay',
        'bokep', 'porno', 'pornografi', 'bugil', 'mesum', 'cabul',
    ];
    foreach ($saraPorno as $w) {
        $entries[] = ['kata' => $w, 'jenis' => 'kata', 'kategori' => 'sara_porno'];
    }

    $spamJudi = [
        'judol', 'judi', 'slotgacor', 'gacor', 'maxwin', 'togel', 'sbobet', 'casino',
        'jackpot', 'scatter', 'zeus', 'bo',
    ];
    foreach ($spamJudi as $w) {
        $entries[] = ['kata' => $w, 'jenis' => 'kata', 'kategori' => 'spam_judi'];
    }

    $phrasesKasar = ['anak haram', 'otak udang'];
    foreach ($phrasesKasar as $p) {
        $entries[] = ['kata' => $p, 'jenis' => 'frasa', 'kategori' => 'kasar'];
    }

    $phrasesSpam = [
        'slot gacor', 'situs gacor', 'link gacor', 'judi online', 'main slot',
        'bonus new member', 'pinjaman online', 'jasa joki', 'open bo',
    ];
    foreach ($phrasesSpam as $p) {
        $entries[] = ['kata' => $p, 'jenis' => 'frasa', 'kategori' => 'spam_judi'];
    }

    return $entries;
}

function commentFilterTableAvailable(): bool {
    static $available = null;
    if ($available === null) {
        $available = (bool) db()->selectOne(
            'SELECT 1 FROM INFORMATION_SCHEMA.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ?',
            ['komentar_filter_kata']
        );
    }
    return $available;
}

/**
 * Seed daftar kata bawaan ke database (tidak menimpa kata yang sudah ada)
 */
function commentSeedDefaultFilters(?int $adminId = null): int {
    if (!commentFilterTableAvailable()) {
        return 0;
    }
    $db = db();
    $inserted = 0;
    foreach (commentDefaultFilterEntries() as $item) {
        $rows = $db->update(
            'INSERT IGNORE INTO komentar_filter_kata (kata, jenis, kategori, is_active, created_by) VALUES (?, ?, ?, 1, ?)',
            [$item['kata'], $item['jenis'], $item['kategori'], $adminId]
        );
        $inserted += $rows;
    }
    return $inserted;
}

/**
 * Ambil daftar kata dan frasa aktif dari database (atau fallback bawaan jika tabel belum ada)
 */
function commentActiveFilterLists(bool $refresh = false): array {
    static $cache = null;
    if ($cache !== null && !$refresh) {
        return $cache;
    }

    if (!commentFilterTableAvailable()) {
        $words = [];
        $phrases = [];
        foreach (commentDefaultFilterEntries() as $item) {
            if ($item['jenis'] === 'frasa') {
                $phrases[] = $item['kata'];
            } else {
                $words[] = $item['kata'];
            }
        }
        $cache = ['words' => $words, 'phrases' => $phrases];
        return $cache;
    }

    $rows = db()->select('SELECT kata, jenis FROM komentar_filter_kata WHERE is_active = 1');
    $words = [];
    $phrases = [];
    foreach ($rows as $r) {
        $val = trim(mb_strtolower((string) $r['kata'], 'UTF-8'));
        if ($val === '') continue;
        if (($r['jenis'] ?? 'kata') === 'frasa' || str_contains($val, ' ')) {
            $phrases[] = $val;
        } else {
            $words[] = $val;
        }
    }

    $cache = ['words' => $words, 'phrases' => $phrases];
    return $cache;
}

function commentBlockedWords(): array {
    return commentActiveFilterLists()['words'];
}

function commentBlockedPhrases(): array {
    return commentActiveFilterLists()['phrases'];
}

/**
 * Tambah satu atau beberapa kata/frasa (dipisah koma atau baris baru) ke tabel filter
 */
function commentAddFilterEntries(string $rawInput, string $kategori = 'umum', ?int $adminId = null): array {
    $allowedCats = array_keys(commentFilterCategories());
    if (!in_array($kategori, $allowedCats, true)) {
        $kategori = 'umum';
    }

    $parts = preg_split('/[\r\n,]+/u', $rawInput) ?: [];
    $added = 0;
    $skipped = 0;
    $invalid = 0;
    $db = db();

    foreach ($parts as $part) {
        $clean = trim(preg_replace('/\s+/u', ' ', mb_strtolower($part, 'UTF-8')) ?? '');
        if ($clean === '') continue;
        $len = mb_strlen($clean, 'UTF-8');
        if ($len < 2 || $len > 80) {
            $invalid++;
            continue;
        }
        $jenis = str_contains($clean, ' ') ? 'frasa' : 'kata';
        $affected = $db->update(
            'INSERT IGNORE INTO komentar_filter_kata (kata, jenis, kategori, is_active, created_by) VALUES (?, ?, ?, 1, ?)',
            [$clean, $jenis, $kategori, $adminId]
        );
        if ($affected > 0) {
            $added++;
        } else {
            $skipped++;
        }
    }

    commentActiveFilterLists(true);
    return ['added' => $added, 'skipped' => $skipped, 'invalid' => $invalid];
}

function commentNormalizeLeetspeak(string $text): string {
    $lower = mb_strtolower($text, 'UTF-8');
    $map = [
        '@' => 'a', '4' => 'a',
        '1' => 'i', '!' => 'i', '|' => 'i',
        '3' => 'e',
        '0' => 'o',
        '$' => 's', '5' => 's',
        '7' => 't',
        '9' => 'g',
    ];
    return strtr($lower, $map);
}

/**
 * Periksa kesehatan komentar sebelum disimpan.
 * Mengembalikan ['ok' => bool, 'reason' => ?string, 'message' => ?string]
 */
function commentCheckHealth(string $text, bool $isAdmin = false): array {
    $clean = trim(preg_replace('/\s+/u', ' ', $text) ?? '');
    $len = mb_strlen($clean, 'UTF-8');

    if ($len < 3) {
        return ['ok' => false, 'reason' => 'Terlalu pendek', 'message' => 'Komentar minimal terdiri dari 3 karakter.'];
    }
    if ($len > 1000) {
        return ['ok' => false, 'reason' => 'Terlalu panjang', 'message' => 'Komentar maksimal 1.000 karakter.'];
    }

    // Tolak pengulangan satu karakter ekstrem (mis. "aaaaaaa" atau "!!!!!!!")
    if (preg_match('/(.)\1{6,}/u', $clean)) {
        return ['ok' => false, 'reason' => 'Spam karakter', 'message' => 'Komentar terdeteksi mengandung pengulangan karakter berlebihan.'];
    }

    // Tolak tautan eksternal / shortlink untuk pengguna non-admin
    if (!$isAdmin && preg_match('/\b(?:https?:\/\/|www\.|bit\.ly\/|tinyurl\.com\/|s\.id\/|t\.me\/|wa\.me\/)/iu', $clean)) {
        return ['ok' => false, 'reason' => 'Tautan eksternal', 'message' => 'Demi keamanan bersama, tautan eksternal tidak diperbolehkan pada kolom komentar.'];
    }

    $lower = mb_strtolower($clean, 'UTF-8');
    $leet = commentNormalizeLeetspeak($clean);
    $lists = commentActiveFilterLists();

    // 1. Cek frasa terlarang
    foreach ($lists['phrases'] as $phrase) {
        if (preg_match('/(?<![a-z0-9])' . preg_quote($phrase, '/') . '(?![a-z0-9])/u', $lower)
            || preg_match('/(?<![a-z0-9])' . preg_quote($phrase, '/') . '(?![a-z0-9])/u', $leet)) {
            return [
                'ok' => false,
                'reason' => 'Frasa tidak pantas/spam',
                'message' => 'Komentar mengandung frasa yang tidak sesuai etika komunitas portal. Mohon gunakan bahasa yang santun.',
            ];
        }
    }

    // 2. Cek kata terlarang dengan batas kata ketat (cegah false positive substring)
    $words = $lists['words'];
    if ($words) {
        foreach ([$lower, $leet] as $candidate) {
            $tokens = preg_split('/[^a-z0-9]+/u', $candidate, -1, PREG_SPLIT_NO_EMPTY);
            foreach ($tokens as $tok) {
                $squashed = preg_replace('/(.)\1{2,}/u', '$1', $tok);
                $doubleSquashed = preg_replace('/(.)\1+/u', '$1', $tok);
                if (in_array($tok, $words, true)
                    || in_array($squashed, $words, true)
                    || in_array($doubleSquashed, $words, true)) {
                    return [
                        'ok' => false,
                        'reason' => 'Kata tidak pantas/spam',
                        'message' => 'Komentar mengandung kata yang kurang pantas atau terindikasi spam. Mohon gunakan bahasa yang sehat dan santun.',
                    ];
                }
            }
        }

        // 3. Cek trik spasi/titik antarhuruf tunggal (mis. "a n j i n g" atau "j.u.d.o.l")
        $collapsedSpaces = preg_replace('/(?<=\b[a-z0-9])[\s.\-_*]+(?=[a-z0-9]\b)/u', '', $leet);
        if ($collapsedSpaces && $collapsedSpaces !== $leet) {
            $tokens = preg_split('/[^a-z0-9]+/u', $collapsedSpaces, -1, PREG_SPLIT_NO_EMPTY);
            foreach ($tokens as $tok) {
                if (mb_strlen($tok, 'UTF-8') >= 4 && in_array($tok, $words, true)) {
                    return [
                        'ok' => false,
                        'reason' => 'Kata terlarang tersamarkan',
                        'message' => 'Komentar mengandung kata yang tidak sesuai etika komunitas portal. Mohon gunakan bahasa yang santun.',
                    ];
                }
            }
        }
    }

    return ['ok' => true, 'reason' => null, 'message' => null];
}

/**
 * Validasi penuh termasuk rate limit & anti-duplikasi
 */
function validateAndFilterComment(string $rawText, int $userId, bool $isAdmin, string $targetType, int $targetId): array {
    $text = trim(preg_replace("/\r\n|\r/u", "\n", $rawText) ?? '');
    $text = preg_replace("/\n{3,}/u", "\n\n", $text) ?? '';

    $health = commentCheckHealth($text, $isAdmin);
    if (!$health['ok']) {
        return $health + ['text' => $text];
    }

    $db = db();
    // Rate limit 10 detik untuk pengguna non-admin
    if (!$isAdmin) {
        $recent = $db->selectOne(
            'SELECT created_at FROM komentar WHERE user_id = ? AND created_at >= (NOW() - INTERVAL 10 SECOND) ORDER BY id DESC LIMIT 1',
            [$userId]
        );
        if ($recent) {
            return [
                'ok' => false,
                'reason' => 'Terlalu cepat',
                'message' => 'Mohon tunggu beberapa detik sebelum mengirim komentar berikutnya.',
                'text' => $text,
            ];
        }
    }

    // Cegah duplikasi komentar sama dalam 5 menit terakhir pada unggahan yang sama
    $dup = $db->selectOne(
        'SELECT id FROM komentar WHERE user_id = ? AND target_type = ? AND target_id = ? AND isi = ? AND created_at >= (NOW() - INTERVAL 5 MINUTE) LIMIT 1',
        [$userId, $targetType, $targetId, $text]
    );
    if ($dup) {
        return [
            'ok' => false,
            'reason' => 'Duplikat',
            'message' => 'Komentar yang sama baru saja Anda kirimkan.',
            'text' => $text,
        ];
    }

    return ['ok' => true, 'reason' => null, 'message' => null, 'text' => $text];
}

/**
 * Proses aksi POST komentar sebelum output HTML (PRG pattern)
 */
function handleCommentRequest(string $targetType, int $targetId, string $returnUrl, string $targetTitle = ''): array {
    $state = [
        'error' => null,
        'old_isi' => '',
        'old_parent_id' => 0,
    ];

    if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_POST['comment_action'])) {
        return $state;
    }

    csrfVerify();

    if (!isLoggedIn()) {
        setFlash('warning', 'Silakan masuk terlebih dahulu untuk berpartisipasi di kolom komentar.');
        redirect('/login');
    }

    $db = db();
    $userId = (int) getUserId();
    $isAdmin = isAdmin();
    $action = (string) ($_POST['comment_action'] ?? '');

    if ($action === 'create') {
        $rawIsi = (string) ($_POST['comment_isi'] ?? '');
        $parentId = (int) ($_POST['parent_id'] ?? 0);
        $state['old_isi'] = $rawIsi;
        $state['old_parent_id'] = $parentId;

        $parent = null;
        if ($parentId > 0) {
            $parent = $db->selectOne(
                "SELECT id, user_id, parent_id FROM komentar WHERE id = ? AND target_type = ? AND target_id = ? AND status = 'published'",
                [$parentId, $targetType, $targetId]
            );
            if (!$parent) {
                $state['error'] = 'Komentar yang dibalas tidak ditemukan atau sudah disembunyikan.';
                return $state;
            }
            if (!empty($parent['parent_id'])) {
                $parentId = (int) $parent['parent_id'];
            }
        } else {
            $parentId = null;
        }

        $check = validateAndFilterComment($rawIsi, $userId, $isAdmin, $targetType, $targetId);
        if (!$check['ok']) {
            $state['error'] = $check['message'];
            return $state;
        }

        $commentId = $db->insert(
            "INSERT INTO komentar (target_type, target_id, user_id, parent_id, isi, status) VALUES (?, ?, ?, ?, ?, 'published')",
            [$targetType, $targetId, $userId, $parentId, $check['text']]
        );

        logActivity($userId, 'Komentar baru', ucfirst($targetType) . " ID: {$targetId}, Komentar ID: {$commentId}");

        try {
            $cleanUrl = preg_replace('/#.*/', '', $returnUrl) . '#komentar-' . $commentId;
            $label = $targetType === 'berita' ? 'berita' : 'lowongan';
            $actorName = getUserName() ?? 'Pengguna';
            if ($parentId && $parent && (int) $parent['user_id'] !== $userId) {
                createNotification(
                    (int) $parent['user_id'],
                    'Balasan komentar baru',
                    $actorName . " membalas komentar Anda pada {$label}" . ($targetTitle ? " \"{$targetTitle}\"" : '') . '.',
                    'info',
                    base_url($cleanUrl)
                );
            }
            if (!$isAdmin) {
                $admins = $db->select("SELECT id FROM users WHERE role = 'admin' AND status = 'active'");
                foreach ($admins as $adm) {
                    if ((int) $adm['id'] === $userId) continue;
                    createNotification(
                        (int) $adm['id'],
                        'Komentar baru pada ' . $label,
                        $actorName . " menulis komentar pada {$label}" . ($targetTitle ? " \"{$targetTitle}\"" : '') . '.',
                        'info',
                        base_url('/admin/komentar')
                    );
                }
            }
        } catch (Throwable $e) {
            // Abaikan jika notifikasi gagal
        }

        setCommentFlash('success', 'Komentar berhasil dipublikasikan.');
        header('Location: ' . base_url($returnUrl), true, 303);
        exit;
    }

    if (in_array($action, ['delete', 'hide', 'show'], true)) {
        $commentId = (int) ($_POST['comment_id'] ?? 0);
        $comment = $db->selectOne(
            'SELECT id, user_id FROM komentar WHERE id = ? AND target_type = ? AND target_id = ?',
            [$commentId, $targetType, $targetId]
        );
        if (!$comment) {
            setCommentFlash('error', 'Komentar tidak ditemukan.');
            header('Location: ' . base_url($returnUrl), true, 303);
            exit;
        }

        if ($action === 'delete' && ($isAdmin || (int) $comment['user_id'] === $userId)) {
            $db->delete('DELETE FROM komentar WHERE id = ?', [$commentId]);
            logActivity($userId, 'Kelola komentar', "Hapus komentar ID: {$commentId}");
            setCommentFlash('success', 'Komentar berhasil dihapus.');
        } elseif ($action === 'hide' && $isAdmin) {
            $db->update("UPDATE komentar SET status = 'hidden', alasan_filter = 'Disembunyikan moderator' WHERE id = ?", [$commentId]);
            logActivity($userId, 'Kelola komentar', "Sembunyikan komentar ID: {$commentId}");
            setCommentFlash('success', 'Komentar disembunyikan dari tampilan publik.');
        } elseif ($action === 'show' && $isAdmin) {
            $db->update("UPDATE komentar SET status = 'published', alasan_filter = NULL WHERE id = ?", [$commentId]);
            logActivity($userId, 'Kelola komentar', "Tampilkan komentar ID: {$commentId}");
            setCommentFlash('success', 'Komentar ditampilkan kembali.');
        } else {
            setCommentFlash('error', 'Anda tidak memiliki hak untuk tindakan tersebut.');
        }

        header('Location: ' . base_url($returnUrl), true, 303);
        exit;
    }

    return $state;
}

/**
 * Ambil daftar komentar terstruktur (induk + balasan) untuk satu unggahan
 */
function fetchComments(string $targetType, int $targetId, bool $includeHidden = false): array {
    $db = db();
    $statusSql = $includeHidden ? '' : " AND k.status = 'published'";
    $rows = $db->select(
        "SELECT k.*, u.role,
                CASE
                    WHEN u.role = 'alumni' THEN COALESCE(NULLIF(a.nama_lengkap, ''), u.email)
                    WHEN u.role = 'perusahaan' THEN COALESCE(NULLIF(p.nama_perusahaan, ''), u.email)
                    ELSE 'Admin BKK SMK Pasundan 2'
                END AS author_name,
                a.jurusan AS author_jurusan,
                a.tahun_lulus AS author_tahun_lulus
         FROM komentar k
         JOIN users u ON u.id = k.user_id
         LEFT JOIN alumni a ON a.user_id = u.id
         LEFT JOIN perusahaan p ON p.user_id = u.id
         WHERE k.target_type = ? AND k.target_id = ? {$statusSql}
         ORDER BY k.created_at ASC, k.id ASC",
        [$targetType, $targetId]
    );

    $parents = [];
    $repliesByParent = [];
    $visibleCount = 0;

    foreach ($rows as $row) {
        if ($row['status'] === 'published') {
            $visibleCount++;
        }
        if (empty($row['parent_id'])) {
            $row['replies'] = [];
            $parents[(int) $row['id']] = $row;
        } else {
            $repliesByParent[(int) $row['parent_id']][] = $row;
        }
    }

    foreach ($repliesByParent as $pid => $children) {
        if (isset($parents[$pid])) {
            $parents[$pid]['replies'] = $children;
        }
    }

    return [
        'items' => array_values($parents),
        'visible_count' => $visibleCount,
        'total_count' => count($rows),
    ];
}
