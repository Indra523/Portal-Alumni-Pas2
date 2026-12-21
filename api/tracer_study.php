<?php
/**
 * =====================================================
 * API: TRACER STUDY
 * Portal Alumni SMK Pasundan 2 Bandung
 * =====================================================
 */

header('Content-Type: application/json; charset=utf-8');
$apiCfg = require __DIR__ . '/../config/config.php';
header('Access-Control-Allow-Origin: ' . rtrim($apiCfg['app_url'] ?? 'http://172.16.0.190', '/'));
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, X-Requested-With');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../lib/functions.php';
require_once __DIR__ . '/../lib/validation.php';
require_once __DIR__ . '/../lib/auth.php';

$db = db();
$method = $_SERVER['REQUEST_METHOD'];

try {
    switch ($method) {
        case 'GET':
            // Get active form
            $form = $db->selectOne(
                "SELECT * FROM tracer_study_forms WHERE status = 'active' ORDER BY tahun_ajaran DESC LIMIT 1"
            );

            if (!$form) {
                jsonResponse(['success' => false, 'message' => 'Tidak ada tracer study aktif'], 404);
            }

            $data = [
                'form' => $form,
                'questions' => [
                    'status_utama' => [
                        'type' => 'select',
                        'label' => 'Status Utama Saat Ini',
                        'options' => [
                            'bekerja' => 'Bekerja',
                            'kuliah' => 'Kuliah',
                            'wirausaha' => 'Wirausaha',
                            'mencari_kerja' => 'Mencari Kerja',
                            'lainnya' => 'Lainnya',
                        ],
                        'required' => true,
                    ],
                    'nama_perusahaan' => ['type' => 'text', 'label' => 'Nama Perusahaan', 'show_if' => 'bekerja'],
                    'posisi' => ['type' => 'text', 'label' => 'Posisi/Jabatan', 'show_if' => 'bekerja'],
                    'gaji_range' => ['type' => 'select', 'label' => 'Range Gaji', 'show_if' => 'bekerja', 'options' => array_combine($config['gaji_ranges'], $config['gaji_ranges'])],
                    'nama_pt' => ['type' => 'text', 'label' => 'Nama PT/Kampus', 'show_if' => 'kuliah'],
                    'jurusan_pt' => ['type' => 'text', 'label' => 'Jurusan/Klien Prodi', 'show_if' => 'kuliah'],
                    'jenjang' => ['type' => 'select', 'label' => 'Jenjang', 'show_if' => 'kuliah', 'options' => array_combine($config['jenjang_options'], $config['jenjang_options'])],
                    'nama_usaha' => ['type' => 'text', 'label' => 'Nama Usaha', 'show_if' => 'wirausaha'],
                    'bidang_usaha' => ['type' => 'text', 'label' => 'Bidang Usaha', 'show_if' => 'wirausaha'],
                    'omset' => ['type' => 'select', 'label' => 'Omset per Bulan', 'show_if' => 'wirausaha', 'options' => array_combine($config['gaji_ranges'], $config['gaji_ranges'])],
                    'relevansi_kompetensi' => ['type' => 'radio', 'label' => 'Seberapa relevan kompetensi dari sekolah dengan pekerjaan Anda?', 'required' => true, 'options' => $config['kompetensi_labels']],
                    'testimoni' => ['type' => 'textarea', 'label' => 'Testimoni/Saran untuk Sekolah (opsional)'],
                ]
            ];

            // If user is logged in, check if already submitted
            $my_response = null;
            if (isLoggedIn() && getUserRole() === 'alumni') {
                $alumni = getAlumniByUserId(getUserId());
                if ($alumni) {
                    $my_response = $db->selectOne(
                        "SELECT * FROM tracer_study_responses WHERE alumni_id = ? AND form_id = ?",
                        [$alumni['id'], $form['id']]
                    );
                }
            }

            jsonResponse([
                'success' => true,
                'data' => $data,
                'my_response' => $my_response ? json_decode($my_response['response_data'], true) : null,
            ]);
            break;

        case 'POST':
            // Submit tracer study response
            if (!isLoggedIn() || getUserRole() !== 'alumni') {
                jsonResponse(['success' => false, 'message' => 'Unauthorized'], 401);
            }

            $input = json_decode(file_get_contents('php://input'), true);
            $form_id = (int) ($input['form_id'] ?? 0);

            if (!$form_id) {
                jsonResponse(['success' => false, 'message' => 'Form ID diperlukan'], 400);
            }

            $alumni = getAlumniByUserId(getUserId());
            if (!$alumni) {
                jsonResponse(['success' => false, 'message' => 'Profil alumni tidak ditemukan'], 400);
            }

            // Check if already submitted
            $existing = $db->selectOne(
                "SELECT id FROM tracer_study_responses WHERE alumni_id = ? AND form_id = ?",
                [$alumni['id'], $form_id]
            );

            $response_data = json_encode($input['responses'] ?? [], JSON_UNESCAPED_UNICODE);

            if ($existing) {
                // Update
                $db->update(
                    "UPDATE tracer_study_responses SET response_data = ?, submitted_at = NOW() WHERE id = ?",
                    [$response_data, $existing['id']]
                );
                jsonResponse(['success' => true, 'message' => 'Tracer study berhasil diupdate']);
            } else {
                // Insert
                $id = $db->insert(
                    "INSERT INTO tracer_study_responses (alumni_id, form_id, response_data) VALUES (?, ?, ?)",
                    [$alumni['id'], $form_id, $response_data]
                );

                // Also update alumni table
                $responses = $input['responses'] ?? [];
                $db->update(
                    "UPDATE alumni SET status_utama = ?, nama_perusahaan = ?, posisi = ?, gaji_range = ?,
                     nama_pt = ?, jurusan_pt = ?, jenjang = ?, nama_usaha = ?, bidang_usaha = ?, omset = ?,
                     relevansi_kompetensi = ?, testimoni = ?, updated_at = NOW()
                     WHERE user_id = ?",
                    [
                        $responses['status_utama'] ?? null,
                        $responses['nama_perusahaan'] ?? null,
                        $responses['posisi'] ?? null,
                        $responses['gaji_range'] ?? null,
                        $responses['nama_pt'] ?? null,
                        $responses['jurusan_pt'] ?? null,
                        $responses['jenjang'] ?? null,
                        $responses['nama_usaha'] ?? null,
                        $responses['bidang_usaha'] ?? null,
                        $responses['omset'] ?? null,
                        $responses['relevansi_kompetensi'] ?? null,
                        $responses['testimoni'] ?? null,
                        getUserId(),
                    ]
                );

                jsonResponse([
                    'success' => true,
                    'message' => 'Tracer study berhasil dikirim',
                    'data' => ['response_id' => $id]
                ], 201);
            }
            break;

        default:
            jsonResponse(['success' => false, 'message' => 'Method not allowed'], 405);
    }
} catch (Exception $e) {
    jsonResponse(['success' => false, 'message' => 'Server error'], 500);
}
