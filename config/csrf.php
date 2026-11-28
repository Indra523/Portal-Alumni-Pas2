<?php
/**
 * =====================================================
 * CSRF PROTECTION
 * Portal Alumni SMK Pasundan 2 Bandung
 * =====================================================
 */

/**
 * Generate CSRF token
 */
function generateCSRFToken(): string {
    if (empty($_SESSION['csrf_token']) || isCSRFTokenExpired()) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        $_SESSION['csrf_token_time'] = time();
    }
    return $_SESSION['csrf_token'];
}

/**
 * Check if CSRF token is expired (2 hours)
 */
function isCSRFTokenExpired(): bool {
    if (!isset($_SESSION['csrf_token_time'])) {
        return true;
    }
    return (time() - $_SESSION['csrf_token_time']) > 7200;
}

/**
 * Validate CSRF token
 */
function validateCSRFToken(?string $token = null): bool {
    $token = $token ?? ($_POST['csrf_token'] ?? $_GET['csrf_token'] ?? null);

    if (empty($token) || empty($_SESSION['csrf_token'])) {
        return false;
    }

    if (!hash_equals($_SESSION['csrf_token'], $token)) {
        return false;
    }

    return true;
}

/**
 * Get CSRF hidden input field HTML
 */
function csrfField(): string {
    $token = generateCSRFToken();
    return '<input type="hidden" name="csrf_token" value="' . htmlspecialchars($token) . '">';
}

/**
 * Get CSRF meta tag for AJAX
 */
function csrfMeta(): string {
    $token = generateCSRFToken();
    return '<meta name="csrf-token" content="' . htmlspecialchars($token) . '">';
}

/**
 * Get current CSRF token
 */
function getCSRFToken(): string {
    return generateCSRFToken();
}

/**
 * Clear CSRF token (after form submission)
 */
function clearCSRFToken(): void {
    unset($_SESSION['csrf_token']);
    unset($_SESSION['csrf_token_time']);
}

/**
 * Check and handle CSRF validation - call at top of POST forms
 * Returns true if valid, dies with error if not
 */
function csrfVerify(): bool {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        return true;
    }

    if (!validateCSRFToken()) {
        http_response_code(403);
        header('Content-Type: text/plain; charset=utf-8');
        echo 'Sesi formulir tidak valid. Kembali ke halaman sebelumnya dan muat ulang.';
        exit;
    }

    return true;
}

/**
 * Aliases for compatibility
 */
if (!function_exists('verifyCsrfToken')) {
    function verifyCsrfToken(?string $token = null): bool {
        return validateCSRFToken($token);
    }
}
