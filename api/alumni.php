<?php
/**
 * =====================================================
 * API: ALUMNI
 * Portal Alumni SMK Pasundan 2 Bandung
 * =====================================================
 */

header('Content-Type: application/json; charset=utf-8');
$apiCfg = require __DIR__ . '/../config/config.php';
header('Access-Control-Allow-Origin: ' . rtrim($apiCfg['app_url'] ?? 'http://172.16.0.190', '/'));
header('Access-Control-Allow-Methods: GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../lib/functions.php';
require_once __DIR__ . '/../lib/validation.php';

$db = db();

try {
    // Only allow GET
    if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
        jsonResponse(['success' => false, 'message' => 'Method not allowed'], 405);
    }

    $page = max(1, (int) ($_GET['page'] ?? 1));
    $limit = min(50, max(5, (int) ($_GET['limit'] ?? 20)));
    $offset = ($page - 1) * $limit;

    $search = sanitize_input($_GET['search'] ?? '');
    $tahun = sanitize_input($_GET['tahun'] ?? '');
    $jurusan = sanitize_input($_GET['jurusan'] ?? '');
    $status = sanitize_input($_GET['status'] ?? '');

    $where = "WHERE u.status = 'active' AND a.is_public = 1";
    $params = [];

    if ($search) {
        $where .= " AND a.nama_lengkap LIKE ?";
        $params[] = "%{$search}%";
    }

    if ($tahun) {
        $where .= " AND a.tahun_lulus = ?";
        $params[] = $tahun;
    }

    if ($jurusan) {
        $where .= " AND a.jurusan = ?";
        $params[] = $jurusan;
    }

    if ($status) {
        $where .= " AND a.status_utama = ?";
        $params[] = $status;
    }

    $total = $db->count(
        "SELECT COUNT(*) FROM alumni a JOIN users u ON u.id = a.user_id {$where}",
        $params
    );

    $alumni = $db->select(
        "SELECT a.id, a.nama_lengkap, a.tahun_lulus, a.jurusan, a.status_utama,
                a.foto_profil, a.jenis_kelamin
         FROM alumni a
         JOIN users u ON u.id = a.user_id
         {$where}
         ORDER BY a.tahun_lulus DESC, a.nama_lengkap ASC
         LIMIT ? OFFSET ?",
        [...$params, $limit, $offset]
    );

    // Add avatar URL
    foreach ($alumni as &$a) {
        if ($a['foto_profil']) {
            $a['avatar_url'] = base_url($a['foto_profil']);
        } else {
            $a['avatar_url'] = null;
        }
        unset($a['foto_profil']);
    }

    jsonResponse([
        'success' => true,
        'data' => $alumni,
        'pagination' => [
            'current_page' => $page,
            'per_page' => $limit,
            'total' => $total,
            'total_pages' => ceil($total / $limit),
        ]
    ]);
} catch (Exception $e) {
    jsonResponse(['success' => false, 'message' => 'Server error'], 500);
}
