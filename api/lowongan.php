<?php
/**
 * =====================================================
 * API: LOWONGAN
 * Portal Alumni SMK Pasundan 2 Bandung
 * =====================================================
 */

header('Content-Type: application/json; charset=utf-8');
$apiCfg = require __DIR__ . '/../config/config.php';
header('Access-Control-Allow-Origin: ' . rtrim($apiCfg['app_url'] ?? 'http://172.16.0.190', '/'));
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, X-Requested-With, X-CSRF-TOKEN');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../config/csrf.php';
require_once __DIR__ . '/../lib/functions.php';
require_once __DIR__ . '/../lib/validation.php';
require_once __DIR__ . '/../lib/auth.php';

$db = db();
$method = $_SERVER['REQUEST_METHOD'];

try {
    switch ($method) {
        case 'GET':
            // Get active jobs
            $page = max(1, (int) ($_GET['page'] ?? 1));
            $limit = min(50, max(5, (int) ($_GET['limit'] ?? 20)));
            $offset = ($page - 1) * $limit;

            $tipe = sanitize_input($_GET['tipe'] ?? '');
            $search = sanitize_input($_GET['search'] ?? '');

            $where = "WHERE l.status = 'active'";
            $params = [];

            if ($tipe) {
                $where .= " AND l.tipe_kerja = ?";
                $params[] = $tipe;
            }

            if ($search) {
                $where .= " AND (l.judul LIKE ? OR l.posisi LIKE ? OR l.lokasi LIKE ?)";
                $params[] = "%{$search}%";
                $params[] = "%{$search}%";
                $params[] = "%{$search}%";
            }

            $total = $db->count("SELECT COUNT(*) FROM lowongan l {$where}", $params);

            $jobs = $db->select(
                "SELECT l.*,
                        CASE WHEN l.perusahaan_id IS NOT NULL THEN p.nama_perusahaan ELSE 'BKK SMK Pasundan 2 Bandung' END as perusahaan_nama
                 FROM lowongan l
                 LEFT JOIN perusahaan p ON p.id = l.perusahaan_id
                 {$where}
                 ORDER BY l.created_at DESC
                 LIMIT ? OFFSET ?",
                [...$params, $limit, $offset]
            );

            jsonResponse([
                'success' => true,
                'data' => $jobs,
                'pagination' => [
                    'current_page' => $page,
                    'per_page' => $limit,
                    'total' => $total,
                    'total_pages' => ceil($total / $limit),
                ]
            ]);
            break;

        case 'POST':
            // Apply for job (requires authentication)
            if (!isLoggedIn() || getUserRole() !== 'alumni') {
                jsonResponse(['success' => false, 'message' => 'Unauthorized'], 401);
            }

            $input = json_decode(file_get_contents('php://input'), true) ?: [];
            $csrf = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? ($input['csrf_token'] ?? $_POST['csrf_token'] ?? null);
            if (!validateCSRFToken(is_string($csrf) ? $csrf : null)) {
                jsonResponse(['success' => false, 'message' => 'Token keamanan tidak valid'], 403);
            }

            $lowongan_id = (int) ($input['lowongan_id'] ?? 0);
            $surat_lamaran = sanitize_input($input['surat_lamaran'] ?? '');

            if (!$lowongan_id) {
                jsonResponse(['success' => false, 'message' => 'Lowongan ID diperlukan'], 400);
            }

            // Check job exists
            $job = $db->selectOne(
                "SELECT id FROM lowongan WHERE id = ? AND status = 'active'",
                [$lowongan_id]
            );

            if (!$job) {
                jsonResponse(['success' => false, 'message' => 'Lowongan tidak ditemukan'], 404);
            }

            // Get alumni
            $alumni = getAlumniByUserId(getUserId());
            if (!$alumni) {
                jsonResponse(['success' => false, 'message' => 'Profil alumni tidak ditemukan'], 400);
            }

            // Check duplicate
            $existing = $db->selectOne(
                "SELECT id FROM lamaran WHERE lowongan_id = ? AND alumni_id = ?",
                [$lowongan_id, $alumni['id']]
            );

            if ($existing) {
                jsonResponse(['success' => false, 'message' => 'Anda sudah melamar posisi ini'], 409);
            }

            // Create application
            $id = $db->insert(
                "INSERT INTO lamaran (lowongan_id, alumni_id, surat_lamaran, status) VALUES (?, ?, ?, ?)",
                [$lowongan_id, $alumni['id'], $surat_lamaran, 'dikirim']
            );

            jsonResponse([
                'success' => true,
                'message' => 'Lamaran berhasil dikirim',
                'data' => ['lamaran_id' => $id]
            ], 201);
            break;

        default:
            jsonResponse(['success' => false, 'message' => 'Method not allowed'], 405);
    }
} catch (Exception $e) {
    error_log('API lowongan error: ' . $e->getMessage());
    jsonResponse(['success' => false, 'message' => 'Server error'], 500);
}
