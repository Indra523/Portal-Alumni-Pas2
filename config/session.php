<?php
/**
 * =====================================================
 * SESSION MANAGEMENT
 * Portal Alumni SMK Pasundan 2 Bandung
 * =====================================================
 */

ini_set('session.use_strict_mode', '1');
session_name('ALUMNI_SESSION');
session_set_cookie_params([
    'lifetime' => 28800,
    'path' => '/',
    'domain' => '',
    'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
    'httponly' => true,
    'samesite' => 'Lax',
]);

// Start session if not started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/**
 * Set flash message
 */
function setFlash(string $type, string $message): void {
    $_SESSION['flash'] = [
        'type' => $type,
        'message' => $message,
    ];
}

/**
 * Get and clear flash message
 */
function getFlash(): ?array {
    if (isset($_SESSION['flash'])) {
        $flash = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $flash;
    }
    return null;
}

/**
 * Check if user is logged in
 */
function isLoggedIn(): bool {
    if (!isset($_SESSION['user_id'], $_SESSION['role'], $_SESSION['password_version'])) {
        return false;
    }

    static $verified = null;
    if ($verified === null) {
        require_once __DIR__ . '/database.php';
        $account = db()->selectOne('SELECT role, status, password FROM users WHERE id = ?', [(int) $_SESSION['user_id']]);
        $verified = $account && $account['status'] === 'active' && $account['role'] === $_SESSION['role']
            && hash_equals($_SESSION['password_version'], hash('sha256', $account['password']));
        if (!$verified) {
            $_SESSION = [];
            session_regenerate_id(true);
        }
    }
    return $verified;
}

/**
 * Get current user role
 */
function getUserRole(): ?string {
    return isLoggedIn() ? $_SESSION['role'] : null;
}

/**
 * Get current user ID
 */
function getUserId(): ?int {
    return isLoggedIn() ? (int) $_SESSION['user_id'] : null;
}

/**
 * Get current user name
 */
function getUserName(): ?string {
    return $_SESSION['nama'] ?? null;
}

/**
 * Check if current user is admin
 */
function isAdmin(): bool {
    return getUserRole() === 'admin';
}

/**
 * Check if current user is alumni
 */
function isAlumni(): bool {
    return getUserRole() === 'alumni';
}

/**
 * Check if current user is perusahaan
 */
function isPerusahaan(): bool {
    return getUserRole() === 'perusahaan';
}

/**
 * Require login - redirect if not logged in
 */
function requireLogin(): void {
    if (!isLoggedIn()) {
        header('Location: ' . base_url('/login'));
        exit;
    }
}

/**
 * Require specific role(s) - redirect if unauthorized
 */
function requireRole(string|array $roles): void {
    requireLogin();
    $roles = is_array($roles) ? $roles : [$roles];
    if (!in_array(getUserRole(), $roles)) {
        setFlash('error', 'Anda tidak memiliki akses ke halaman tersebut.');
        header('Location: ' . base_url('/'));
        exit;
    }
}

/**
 * Regenerate session ID (call after login)
 */
function regenerateSession(): void {
    session_regenerate_id(true);
}

/**
 * Login user
 */
function loginUser(int $userId, string $role, string $nama, string $passwordHash): void {
    regenerateSession();
    $_SESSION = [];
    $_SESSION['password_version'] = hash('sha256', $passwordHash);
    $_SESSION['user_id'] = $userId;
    $_SESSION['role'] = $role;
    $_SESSION['nama'] = $nama;
    $_SESSION['login_time'] = time();
}

/**
 * Update session name (after profile update)
 */
function updateSessionName(string $nama): void {
    $_SESSION['nama'] = $nama;
}

/**
 * Logout user
 */
function logout(): void {
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000,
            $params['path'], $params['domain'],
            $params['secure'], $params['httponly']
        );
    }
    session_destroy();
}

/**
 * Check session timeout (8 hours)
 */
function checkSessionTimeout(): bool {
    if (isset($_SESSION['login_time'])) {
        $elapsed = time() - $_SESSION['login_time'];
        $max = 28800; // 8 hours
        if ($elapsed > $max) {
            logout();
            setFlash('warning', 'Sesi Anda telah habis. Silakan login kembali.');
            return false;
        }
        // Refresh session time on activity
        $_SESSION['login_time'] = time();
    }
    return true;
}

// Check session timeout on every request
if (isLoggedIn()) {
    checkSessionTimeout();
}
