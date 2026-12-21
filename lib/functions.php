<?php
/**
 * =====================================================
 * HELPER FUNCTIONS
 * Portal Alumni SMK Pasundan 2 Bandung
 * =====================================================
 */

$config = require __DIR__ . '/../config/config.php';

/**
 * Get base URL
 */
function base_url(string $path = ''): string {
    $config = require __DIR__ . '/../config/config.php';
    $base = rtrim($config['app_url'], '/');
    return $path ? $base . '/' . ltrim($path, '/') : $base;
}

/**
 * Redirect to URL
 */
function redirect(string $url): void {
    $base = rtrim(base_url(), '/');
    $alreadyPrefixed = $base !== '' && ($url === $base || str_starts_with($url, $base . '/'));
    header('Location: ' . ($alreadyPrefixed ? $url : base_url($url)));
    exit;
}

/**
 * Redirect back with optional message
 */
function back(string $type = '', string $message = ''): void {
    $referer = $_SERVER['HTTP_REFERER'] ?? base_url('/');
    if ($type && $message) {
        setFlash($type, $message);
    }
    header('Location: ' . $referer);
    exit;
}

/**
 * Escape HTML output
 */
function e(string $string): string {
    return htmlspecialchars($string, ENT_QUOTES, 'UTF-8');
}

/**
 * Format date in Indonesian
 */
function format_date(string $date, string $format = 'd F Y'): string {
    $months = [
        'January' => 'Januari', 'February' => 'Februari', 'March' => 'Maret',
        'April' => 'April', 'May' => 'Mei', 'June' => 'Juni',
        'July' => 'Juli', 'August' => 'Agustus', 'September' => 'September',
        'October' => 'Oktober', 'November' => 'November', 'December' => 'Desember'
    ];

    $day_en = date('l', strtotime($date));
    $days = [
        'Sunday' => 'Minggu', 'Monday' => 'Senin', 'Tuesday' => 'Selasa',
        'Wednesday' => 'Rabu', 'Thursday' => 'Kamis', 'Friday' => 'Jumat',
        'Saturday' => 'Sabtu'
    ];

    $formatted = date($format, strtotime($date));
    $formatted = str_replace(array_keys($days), array_values($days), $formatted);
    $formatted = str_replace(array_keys($months), array_values($months), $formatted);

    return $formatted;
}

/**
 * Format datetime
 */
function format_datetime(string $datetime): string {
    return format_date($datetime, 'd F Y, H:i');
}

/**
 * Format time only
 */
function format_time(string $time): string {
    return date('H:i', strtotime($time));
}

/**
 * Format relative time (ago)
 */
function time_ago(string $datetime): string {
    $time = strtotime($datetime);
    $diff = time() - $time;

    if ($diff < 60) return 'Baru saja';
    if ($diff < 3600) return floor($diff / 60) . ' menit lalu';
    if ($diff < 86400) return floor($diff / 3600) . ' jam lalu';
    if ($diff < 604800) return floor($diff / 86400) . ' hari lalu';
    if ($diff < 2592000) return floor($diff / 604800) . ' minggu lalu';

    return format_date($datetime);
}

/**
 * Format currency (Rupiah)
 */
function format_rupiah(string $amount): string {
    return 'Rp ' . number_format((float) $amount, 0, ',', '.');
}

/**
 * Format salary range
 */
function format_salary_range(?string $min, ?string $max): string {
    if ($min && $max) {
        return format_rupiah($min) . ' - ' . format_rupiah($max);
    }
    if ($min) {
        return 'Min ' . format_rupiah($min);
    }
    if ($max) {
        return 'Sampai ' . format_rupiah($max);
    }
    return 'Gaji negotiable';
}

/**
 * Truncate text
 */
function truncate(string $text, int $length = 100, string $suffix = '...'): string {
    if (mb_strlen($text) <= $length) return $text;
    return mb_substr($text, 0, $length) . $suffix;
}

/**
 * Generate slug from string
 */
function slugify(string $text): string {
    $text = preg_replace('~[^\pL\d]+~u', '-', $text);
    $text = iconv('utf-8', 'us-ascii//TRANSLIT', $text);
    $text = preg_replace('~[^-\w]+~', '', $text);
    $text = trim($text, '-');
    $text = preg_replace('~-+~', '-', $text);
    return strtolower($text);
}

/**
 * Generate random string
 */
function random_string(int $length = 32): string {
    return bin2hex(random_bytes($length / 2));
}

/**
 * Check if request is AJAX
 */
function isAjax(): bool {
    return !empty($_SERVER['HTTP_X_REQUESTED_WITH']) &&
           strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest';
}

/**
 * JSON response for API
 */
function jsonResponse(array $data, int $status = 200): void {
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

/**
 * Get client IP address
 */
function getClientIP(): string {
    $ip = '';
    if (!empty($_SERVER['HTTP_CLIENT_IP'])) {
        $ip = $_SERVER['HTTP_CLIENT_IP'];
    } elseif (!empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
        $ip = explode(',', $_SERVER['HTTP_X_FORWARDED_FOR'])[0];
    } else {
        $ip = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
    }
    return trim($ip);
}

/**
 * Get user agent
 */
function getUserAgent(): string {
    return $_SERVER['HTTP_USER_AGENT'] ?? '';
}

/**
 * Status badge helper
 */
function statusLabel(string $status): string {
    return match ($status) {
        'dikirim' => 'Dikirim',
        'dilihat' => 'Dilihat',
        'diproses' => 'Diproses',
        'diterima' => 'Diterima',
        'ditolak' => 'Ditolak',
        default => 'Status tidak diketahui',
    };
}

function statusBadge(string $status): string {
    $badges = [
        'active' => '<span class="badge badge-success">Aktif</span>',
        'pending' => '<span class="badge badge-warning">Menunggu</span>',
        'rejected' => '<span class="badge badge-danger">Ditolak</span>',
        'inactive' => '<span class="badge badge-secondary">Tidak Aktif</span>',
        'approved' => '<span class="badge badge-success">Disetujui</span>',
        'menunggu' => '<span class="badge badge-warning">Menunggu</span>',
        'perlu_perbaikan' => '<span class="badge badge-purple">Perlu Perbaikan</span>',
        'disetujui' => '<span class="badge badge-success">Disetujui</span>',
        'ditolak' => '<span class="badge badge-danger">Ditolak</span>',
        'selesai' => '<span class="badge badge-success">Selesai</span>',
        'draft' => '<span class="badge badge-secondary">Draft</span>',
        'published' => '<span class="badge badge-success">Dipublikasi</span>',
        'closed' => '<span class="badge badge-danger">Ditutup</span>',
        'dikirim' => '<span class="badge badge-info">Dikirim</span>',
        'dilihat' => '<span class="badge badge-primary">Dilihat</span>',
        'diproses' => '<span class="badge badge-warning">Diproses</span>',
        'diterima' => '<span class="badge badge-success">Diterima</span>',
    ];

    return $badges[$status] ?? '<span class="badge badge-secondary">' . ucfirst($status) . '</span>';
}

/**
 * Role badge helper
 */
function roleBadge(string $role): string {
    $badges = [
        'admin' => '<span class="badge badge-primary">Admin</span>',
        'alumni' => '<span class="badge badge-success">Alumni</span>',
        'perusahaan' => '<span class="badge badge-purple">Perusahaan</span>',
    ];
    return $badges[$role] ?? '<span class="badge badge-secondary">' . ucfirst($role) . '</span>';
}

/**
 * Active nav helper
 */
function isActiveNav(string $path): string {
    $current = $_SERVER['REQUEST_URI'] ?? '/';
    $current = parse_url($current, PHP_URL_PATH);

    if ($path === '/') {
        return $current === '/' ? 'active' : '';
    }

    return str_starts_with($current, $path) ? 'active' : '';
}

/**
 * Get tahun ajaran options
 */
function getTahunAjaranOptions(): array {
    $current = (int) date('Y');
    $options = [];
    for ($i = $current; $i >= $current - 15; $i--) {
        $options[] = $i . '/' . ($i + 1);
    }
    return $options;
}

/**
 * Get tahun lulus options
 */
function getTahunLulusOptions(): array {
    $current = (int) date('Y');
    $options = [];
    for ($i = $current; $i >= $current - 30; $i--) {
        $options[] = $i;
    }
    return $options;
}

/**
 * Array to options HTML
 */
function arrayToOptions(array $items, $selected = null, bool $useValue = true): string {
    $html = '';
    foreach ($items as $value => $label) {
        if (is_numeric($value) && !is_string($label)) {
            $value = $label;
        }
        $sel = ($selected !== null && $selected == $value) ? ' selected' : '';
        $html .= '<option value="' . e($value) . '"' . $sel . '>' . e($label) . '</option>';
    }
    return $html;
}

/**
 * Get initials from name
 */
function getInitials(string $name): string {
    $words = explode(' ', trim($name));
    if (count($words) >= 2) {
        return strtoupper(substr($words[0], 0, 1) . substr(end($words), 0, 1));
    }
    return strtoupper(substr($name, 0, 2));
}

/**
 * Check if string contains
 */
if (!function_exists('str_contains')) {
    function str_contains(string $haystack, string $needle): bool {
        return strpos($haystack, $needle) !== false;
    }
}

/**
 * Log activity helper
 */
function logActivity(?int $userId, string $activity, ?string $detail = null): void {
    $db = db();
    $db->insert(
        "INSERT INTO log_aktivitas (user_id, aktivitas, detail, ip_address, user_agent) VALUES (?, ?, ?, ?, ?)",
        [$userId, $activity, $detail, getClientIP(), getUserAgent()]
    );
}

/**
 * Create notification
 */
function createNotification(int $userId, string $judul, string $pesan, string $tipe = 'info', ?string $link = null): void {
    $db = db();
    $db->insert(
        "INSERT INTO notifikasi (user_id, judul, pesan, tipe, link) VALUES (?, ?, ?, ?, ?)",
        [$userId, $judul, $pesan, $tipe, $link]
    );
}

/**
 * Get unread notification count
 */
function getUnreadNotificationCount(int $userId): int {
    $db = db();
    return $db->count("SELECT COUNT(*) FROM notifikasi WHERE user_id = ? AND is_read = 0", [$userId]);
}
