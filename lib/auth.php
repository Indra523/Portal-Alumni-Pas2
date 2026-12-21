<?php
/**
 * =====================================================
 * AUTHENTICATION HELPERS
 * Portal Alumni SMK Pasundan 2 Bandung
 * =====================================================
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/csrf.php';

/**
 * Register new user
 * Supports either ($email, $password, $role, $data) OR ($dataArray)
 */
function registerUser($emailOrData, string $password = '', string $role = 'alumni', array $data = []): array {
    $db = db();

    // If passed as a single associative array
    if (is_array($emailOrData)) {
        $data = $emailOrData;
        $email = trim($data['email'] ?? '');
        $password = $data['password'] ?? '';
        $role = $data['role'] ?? 'alumni';
    } else {
        $email = trim($emailOrData);
    }

    if (empty($email) || empty($password)) {
        return ['success' => false, 'message' => 'Email dan kata sandi harus diisi.'];
    }
    if ($role !== 'alumni') {
        return ['success' => false, 'message' => 'Pendaftaran publik hanya tersedia untuk akun alumni. Mitra perusahaan didaftarkan oleh Admin.'];
    }

    $duplicateEmail = [
        'success' => false,
        'field' => 'email',
        'message' => 'Email sudah terdaftar. Silakan masuk atau gunakan email lain.',
    ];
    if ($db->selectOne('SELECT id FROM users WHERE email = ?', [$email])) {
        return $duplicateEmail;
    }

    $hashedPassword = password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]);
    $db->beginTransaction();
    try {
        $userId = $db->insert(
            "INSERT INTO users (email, password, role, status) VALUES (?, ?, ?, 'pending')",
            [$email, $hashedPassword, $role]
        );

        if ($role === 'alumni') {
            $db->insert(
                'INSERT INTO alumni (user_id, nama_lengkap, nisn, tahun_lulus, jurusan, no_hp, is_public) VALUES (?, ?, ?, ?, ?, ?, 0)',
                [
                    $userId,
                    $data['nama_lengkap'] ?? '',
                    $data['nisn'] ?? null,
                    $data['tahun_lulus'] ?? date('Y'),
                    $data['jurusan'] ?? '',
                    ($data['no_hp'] ?? '') ?: null,
                ]
            );
        } else {
            $db->insert(
                'INSERT INTO perusahaan (user_id, nama_perusahaan, bidang_usaha, contact_person, no_telp, email) VALUES (?, ?, ?, ?, ?, ?)',
                [
                    $userId,
                    $data['nama_perusahaan'] ?? '',
                    $data['bidang_usaha'] ?? '',
                    $data['contact_person'] ?? '',
                    ($data['no_telp'] ?? '') ?: null,
                    $email,
                ]
            );
        }

        $db->commit();
    } catch (PDOException $error) {
        if ($db->getConnection()->inTransaction()) {
            $db->rollback();
        }
        if (($error->errorInfo[1] ?? null) === 1062 && $db->selectOne('SELECT id FROM users WHERE email = ?', [$email])) {
            return $duplicateEmail;
        }

        error_log('Portal registration could not be saved. SQLSTATE: ' . $error->getCode());
        return ['success' => false, 'message' => 'Pendaftaran belum dapat disimpan. Silakan coba lagi beberapa saat.'];
    }

    $registrationLabel = $role === 'alumni' ? 'alumni' : 'mitra BKK';
    $moderationPath = $role === 'alumni' ? '/admin/alumni?status=pending' : '/admin/perusahaan?status=pending';
    // Notify admin (create notification)
    try {
        $adminUsers = $db->select("SELECT id FROM users WHERE role = 'admin'");
        foreach ($adminUsers as $admin) {
            createNotification(
                $admin['id'],
                "Pendaftaran {$registrationLabel} baru",
                "Pendaftaran {$registrationLabel} dari {$email} menunggu verifikasi.",
                'info',
                base_url($moderationPath)
            );
        }
    } catch (Exception $e) {
        // Notification failure shouldn't block registration
    }

    // Log activity
    try {
        logActivity($userId, "Registrasi {$role}", "Email: {$email}");
    } catch (Exception $e) {
        // Ignore log failure
    }

    return ['success' => true, 'message' => 'Registrasi berhasil! Akun Anda sedang menunggu persetujuan admin.', 'user_id' => $userId];
}

/**
 * Authenticate user (login)
 */
function authenticateUser(string $email, string $password): array {
    $db = db();

    $user = $db->selectOne(
        "SELECT u.*,
            CASE
                WHEN u.role = 'alumni' THEN a.nama_lengkap
                WHEN u.role = 'perusahaan' THEN p.nama_perusahaan
                ELSE u.email
            END as nama
        FROM users u
        LEFT JOIN alumni a ON a.user_id = u.id
        LEFT JOIN perusahaan p ON p.user_id = u.id
        WHERE u.email = ?",
        [$email]
    );

    if (!$user) {
        logActivity(null, "Login gagal", "Email tidak ditemukan: {$email}");
        return ['success' => false, 'message' => 'Email atau password salah.'];
    }

    // Check password
    if (!password_verify($password, $user['password'])) {
        logActivity($user['id'], "Login gagal", "Password salah untuk: {$email}");
        return ['success' => false, 'message' => 'Email atau password salah.'];
    }

    // Check account status
    if ($user['status'] === 'pending') {
        return ['success' => false, 'message' => 'Akun Anda belum disetujui oleh admin. Silakan tunggu konfirmasi.'];
    }

    if ($user['status'] === 'rejected') {
        return ['success' => false, 'message' => 'Akun Anda ditolak oleh admin. Hubungi administrator.'];
    }

    if ($user['status'] === 'inactive') {
        return ['success' => false, 'message' => 'Akun Anda dinonaktifkan. Hubungi administrator.'];
    }

    // Update last login
    $db->update("UPDATE users SET last_login = NOW() WHERE id = ?", [$user['id']]);

    // Login user
    loginUser($user['id'], $user['role'], $user['nama'] ?? 'User', $user['password']);

    // Log successful login
    logActivity($user['id'], "Login berhasil", "Role: {$user['role']}");

    return [
        'success' => true,
        'message' => 'Login berhasil!',
        'user' => [
            'id' => $user['id'],
            'email' => $user['email'],
            'role' => $user['role'],
            'nama' => $user['nama'] ?? 'User',
        ]
    ];
}

/**
 * Update user password
 */
function updatePassword(int $userId, string $newPassword): bool {
    $db = db();
    $hashed = password_hash($newPassword, PASSWORD_BCRYPT, ['cost' => 12]);
    $result = $db->update("UPDATE users SET password = ? WHERE id = ?", [$hashed, $userId]);
    if ($result) {
        logActivity($userId, "Password diubah", "User ID: {$userId}");
    }
    return $result > 0;
}

/**
 * Verify current password
 */
function verifyPassword(int $userId, string $password): bool {
    $db = db();
    $user = $db->selectOne("SELECT password FROM users WHERE id = ?", [$userId]);
    return $user && password_verify($password, $user['password']);
}

/**
 * Get user profile based on role
 */
function getUserProfile(int $userId, string $role): ?array {
    $db = db();

    if ($role === 'admin') {
        return $db->selectOne(
            "SELECT u.id, u.email, u.role, u.status, u.last_login, u.created_at
             FROM users u WHERE u.id = ?",
            [$userId]
        );
    }

    if ($role === 'alumni') {
        return $db->selectOne(
            "SELECT u.id as user_id, u.email, u.role, u.status, u.created_at,
                    a.*
             FROM users u
             JOIN alumni a ON a.user_id = u.id
             WHERE u.id = ?",
            [$userId]
        );
    }

    if ($role === 'perusahaan') {
        return $db->selectOne(
            "SELECT u.id as user_id, u.email, u.role, u.status, u.created_at,
                    p.*
             FROM users u
             JOIN perusahaan p ON p.user_id = u.id
             WHERE u.id = ?",
            [$userId]
        );
    }

    return null;
}

/**
 * Update alumni profile
 */
function updateAlumniProfile(int $userId, array $data): bool {
    $db = db();

    $fields = [];
    $values = [];

    $allowed = [
        'nisn', 'nik', 'nama_lengkap', 'jenis_kelamin', 'tempat_lahir',
        'tanggal_lahir', 'tahun_lulus', 'jurusan', 'no_hp', 'alamat',
        'is_public'
    ];

    foreach ($allowed as $field) {
        if (isset($data[$field])) {
            $fields[] = "{$field} = ?";
            $values[] = $data[$field];
        }
    }

    if (empty($fields)) return false;

    $values[] = $userId;
    $sql = "UPDATE alumni SET " . implode(', ', $fields) . ", updated_at = NOW() WHERE user_id = ?";
    $result = $db->update($sql, $values);

    if ($result && isset($data['nama_lengkap'])) {
        updateSessionName($data['nama_lengkap']);
    }

    return $result > 0;
}

/**
 * Update tracer study data for alumni
 */
function updateTracerStudyData(int $userId, array $data): bool {
    $db = db();

    $fields = [
        'status_utama = ?',
        'nama_perusahaan = ?',
        'posisi = ?',
        'gaji_range = ?',
        'alamat_perusahaan = ?',
        'nama_pt = ?',
        'jurusan_pt = ?',
        'jenjang = ?',
        'nama_usaha = ?',
        'bidang_usaha = ?',
        'omset = ?',
        'relevansi_kompetensi = ?',
        'testimoni = ?',
    ];

    $values = [
        $data['status_utama'] ?? null,
        $data['nama_perusahaan'] ?? null,
        $data['posisi'] ?? null,
        $data['gaji_range'] ?? null,
        $data['alamat_perusahaan'] ?? null,
        $data['nama_pt'] ?? null,
        $data['jurusan_pt'] ?? null,
        $data['jenjang'] ?? null,
        $data['nama_usaha'] ?? null,
        $data['bidang_usaha'] ?? null,
        $data['omset'] ?? null,
        $data['relevansi_kompetensi'] ?? null,
        $data['testimoni'] ?? null,
    ];

    $values[] = $userId;
    $sql = "UPDATE alumni SET " . implode(', ', $fields) . ", updated_at = NOW() WHERE user_id = ?";

    return $db->update($sql, $values) > 0;
}

/**
 * Approve/reject user registration
 */
function updateUserStatus(int $userId, string $status): bool {
    $db = db();
    $result = $db->update("UPDATE users SET status = ? WHERE id = ?", [$status, $userId]);

    if ($result) {
        $user = $db->selectOne("SELECT email, role FROM users WHERE id = ?", [$userId]);
        if ($user) {
            $statusText = $status === 'active' ? 'disetujui' : 'ditolak';
            createNotification(
                $userId,
                "Pendaftaran {$statusText}",
                "Akun Anda telah {$statusText}. Sekarang Anda dapat login.",
                $status === 'active' ? 'success' : 'danger'
            );
            logActivity($userId, "Status diubah ke {$status}", "By admin");
        }
    }

    return $result > 0;
}

/**
 * Get alumni by user ID
 */
function getAlumniByUserId(int $userId): ?array {
    $db = db();
    return $db->selectOne("SELECT * FROM alumni WHERE user_id = ?", [$userId]);
}

/**
 * Get perusahaan by user ID
 */
function getPerusahaanByUserId(int $userId): ?array {
    $db = db();
    return $db->selectOne("SELECT * FROM perusahaan WHERE user_id = ?", [$userId]);
}
