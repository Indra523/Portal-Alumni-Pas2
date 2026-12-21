<?php

requireRole('admin');
require_once __DIR__ . '/../../lib/admin_alumni.php';
require_once __DIR__ . '/../../lib/upload.php';

$db = db();
$filters = adminAlumniFilters($_GET);
$returnPage = filter_var($_GET['page'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 2]]);
if ($returnPage) {
    $filters['page'] = $returnPage;
}
$returnUrl = adminAlumniUrl('/admin/alumni', $filters);
$id = filter_var($_GET['id'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$alumni = $id ? $db->selectOne(
    "SELECT a.*, u.email, u.status AS user_status, u.created_at AS register_date
     FROM alumni a JOIN users u ON u.id = a.user_id WHERE a.id = ? AND u.role = 'alumni'",
    [$id]
) : null;

if (!$alumni) {
    setFlash('warning', 'Data alumni tidak ditemukan.');
    redirect($returnUrl);
}

$userId = (int) $alumni['user_id'];
$detailUrl = adminAlumniUrl('/admin/alumni/detail', ['id' => $id] + $filters);
$pending = $alumni['user_status'] === 'pending';
$jurusanOptions = $config['jurusans'] ?? [];
$currentYear = (int) date('Y');
$editErrors = [];
$editValues = $alumni;
$editIsPublic = !empty($alumni['is_public']);
$editFields = [
    'nama_lengkap' => ['Nama lengkap', 255, 'text', true],
    'email' => ['Alamat email', 254, 'email', true],
    'nisn' => ['NISN', 20, 'text', false],
    'nik' => ['NIK', 16, 'text', false],
    'jenis_kelamin' => ['Jenis kelamin', 1, 'select_gender', false],
    'tempat_lahir' => ['Tempat lahir', 100, 'text', false],
    'tanggal_lahir' => ['Tanggal lahir', 10, 'date', false],
    'tahun_lulus' => ['Tahun lulus', 4, 'text', true],
    'jurusan' => ['Jurusan', 100, 'select_jurusan', true],
    'no_hp' => ['Nomor HP', 20, 'tel', false],
    'status_utama' => ['Status karier', 30, 'select_career', false],
    'nama_perusahaan' => ['Perusahaan', 255, 'text', false],
    'posisi' => ['Posisi', 100, 'text', false],
    'nama_pt' => ['Perguruan tinggi', 255, 'text', false],
    'jurusan_pt' => ['Program studi', 100, 'text', false],
    'nama_usaha' => ['Nama usaha', 255, 'text', false],
    'bidang_usaha' => ['Bidang usaha', 100, 'text', false],
    'alamat' => ['Alamat lengkap', 2000, 'textarea', false],
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = $_POST['csrf_token'] ?? null;
    if (!is_string($token) || isCSRFTokenExpired() || !validateCSRFToken($token)) {
        http_response_code(403);
        exit('Sesi formulir tidak valid. Muat ulang halaman dan coba lagi.');
    }

    $action = $_POST['action'] ?? '';
    if (in_array($action, ['approve', 'reject'], true)) {
        $approved = $action === 'approve';
        $reason = is_string($_POST['reason'] ?? null) ? mb_substr(trim($_POST['reason']), 0, 500) : '';
        $db->beginTransaction();
        try {
            $changed = $db->update(
                "UPDATE users SET status = ? WHERE id = ? AND role = 'alumni' AND status = 'pending'",
                [$approved ? 'active' : 'rejected', $userId]
            );
            if ($changed) {
                $message = $approved
                    ? 'Akun Anda sudah disetujui. Anda dapat masuk dan menggunakan layanan alumni.'
                    : 'Pendaftaran Anda belum dapat disetujui. ' . ($reason !== '' ? $reason : 'Hubungi sekolah jika Anda perlu bantuan.');
                createNotification(
                    $userId, $approved ? 'Akun Alumni Disetujui' : 'Pendaftaran Alumni Ditolak',
                    $message, $approved ? 'success' : 'danger', $approved ? base_url('/alumni/dashboard') : null
                );
                logActivity(getUserId(), $approved ? 'Approve Alumni' : 'Reject Alumni', "Alumni ID: $id");
            }
            $db->commit();
            if ($changed) {
                setFlash('success', $approved ? 'Akun alumni disetujui.' : 'Pendaftaran alumni ditolak.');
            } else {
                setFlash('warning', 'Pendaftaran alumni ini sudah diproses.');
            }
        } catch (Throwable $error) {
            $db->rollback();
            error_log('Alumni moderation failed: ' . $error->getCode());
            setFlash('error', 'Keputusan belum tersimpan. Coba lagi.');
            header('Location: ' . $detailUrl, true, 303);
            exit;
        }
        header('Location: ' . $returnUrl, true, 303);
        exit;
    }

    if ($action === 'delete' && ($_POST['confirmed'] ?? '') === '1') {
        if ($db->delete("DELETE FROM users WHERE id = ? AND role = 'alumni'", [$userId])) {
            logActivity(getUserId(), 'Hapus Alumni', "Alumni ID: $id");
            setFlash('success', 'Akun dan data alumni dihapus.');
        }
        header('Location: ' . $returnUrl, true, 303);
        exit;
    }

    if ($action === 'update') {
        foreach ($editFields as $field => [$label, $max, $type, $required]) {
            $value = $_POST[$field] ?? '';
            $value = is_string($value) ? trim($value) : '';
            $editValues[$field] = $value;
            if ($required && $value === '') {
                $editErrors[$field] = $label . ' wajib diisi.';
            } elseif (mb_strlen($value) > $max) {
                $editErrors[$field] = $label . ' maksimal ' . $max . ' karakter.';
            }
        }
        $editIsPublic = ($_POST['is_public'] ?? '') === '1';

        if (!$editErrors && !filter_var($editValues['email'], FILTER_VALIDATE_EMAIL)) {
            $editErrors['email'] = 'Masukkan alamat email yang valid.';
        }
        if (!isset($editErrors['tahun_lulus']) && (!ctype_digit($editValues['tahun_lulus']) || (int) $editValues['tahun_lulus'] < 1901 || (int) $editValues['tahun_lulus'] > $currentYear)) {
            $editErrors['tahun_lulus'] = 'Masukkan tahun kelulusan yang valid.';
        }
        if ($editValues['jenis_kelamin'] !== '' && !in_array($editValues['jenis_kelamin'], ['L', 'P'], true)) {
            $editErrors['jenis_kelamin'] = 'Pilih jenis kelamin yang valid.';
        }
        if ($editValues['tanggal_lahir'] !== '') {
            $dt = DateTimeImmutable::createFromFormat('Y-m-d', $editValues['tanggal_lahir']);
            if (!$dt || $dt->format('Y-m-d') !== $editValues['tanggal_lahir']) {
                $editErrors['tanggal_lahir'] = 'Tanggal lahir tidak valid.';
            }
        }
        if ($editValues['status_utama'] !== '' && !array_key_exists($editValues['status_utama'], ADMIN_ALUMNI_CAREER_STATES)) {
            $editErrors['status_utama'] = 'Pilih status karier yang tersedia.';
        }

        $newPhotoRel = $alumni['foto_profil'] ?? null;
        $uploader = null;
        $uploadedFilename = null;
        $hasPhoto = isset($_FILES['foto_profil']) && (int) ($_FILES['foto_profil']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE;
        if (!$editErrors && $hasPhoto) {
            $ext = strtolower(pathinfo((string) ($_FILES['foto_profil']['name'] ?? ''), PATHINFO_EXTENSION));
            if (!in_array($ext, ['jpg', 'jpeg', 'png', 'webp'], true)) {
                $editErrors['foto_profil'] = 'Format foto harus JPG, PNG, atau WEBP.';
            } else {
                $uploader = new FileUploader('avatar');
                if ($uploader->upload($_FILES['foto_profil'])) {
                    $uploadedFilename = $uploader->getFilename();
                    $newPhotoRel = 'uploads/avatars/' . $uploadedFilename;
                } else {
                    $editErrors['foto_profil'] = $uploader->getError() ?: 'Gagal mengunggah foto profil.';
                }
            }
        }

        if (!$editErrors) {
            $db->beginTransaction();
            try {
                $db->update(
                    'UPDATE alumni SET
                        nama_lengkap = ?, nisn = ?, nik = ?, jenis_kelamin = ?, tempat_lahir = ?, tanggal_lahir = ?,
                        tahun_lulus = ?, jurusan = ?, no_hp = ?, alamat = ?, foto_profil = ?,
                        status_utama = ?, nama_perusahaan = ?, posisi = ?, nama_pt = ?, jurusan_pt = ?,
                        nama_usaha = ?, bidang_usaha = ?, is_public = ?
                     WHERE id = ?',
                    [
                        $editValues['nama_lengkap'],
                        $editValues['nisn'] ?: null,
                        $editValues['nik'] ?: null,
                        $editValues['jenis_kelamin'] ?: null,
                        $editValues['tempat_lahir'] ?: null,
                        $editValues['tanggal_lahir'] ?: null,
                        $editValues['tahun_lulus'],
                        $editValues['jurusan'],
                        $editValues['no_hp'] ?: null,
                        $editValues['alamat'] ?: null,
                        $newPhotoRel,
                        $editValues['status_utama'] ?: null,
                        $editValues['nama_perusahaan'] ?: null,
                        $editValues['posisi'] ?: null,
                        $editValues['nama_pt'] ?: null,
                        $editValues['jurusan_pt'] ?: null,
                        $editValues['nama_usaha'] ?: null,
                        $editValues['bidang_usaha'] ?: null,
                        $editIsPublic ? 1 : 0,
                        $id,
                    ]
                );
                $db->update("UPDATE users SET email = ? WHERE id = ? AND role = 'alumni'", [$editValues['email'], $userId]);
                logActivity(getUserId(), 'Update Alumni Profile', "Alumni ID: $id");
                $db->commit();
                setFlash('success', 'Perubahan data alumni tersimpan.');
                header('Location: ' . $detailUrl, true, 303);
                exit;
            } catch (PDOException $error) {
                $db->rollback();
                if ($uploader && $uploadedFilename) {
                    $uploader->delete($uploadedFilename);
                }
                if ((int) ($error->errorInfo[1] ?? 0) === 1062) {
                    $editErrors['email'] = 'Alamat email sudah digunakan.';
                } else {
                    error_log('Alumni update failed: ' . $error->getCode());
                    $editErrors['general'] = 'Perubahan belum tersimpan. Coba lagi.';
                }
            }
        }
    }
}

$ttlText = implode(', ', array_filter([
    trim((string) ($alumni['tempat_lahir'] ?? '')),
    !empty($alumni['tanggal_lahir']) ? format_date((string) $alumni['tanggal_lahir'], 'j F Y') : '',
]));
$genderText = match ($alumni['jenis_kelamin'] ?? '') {
    'L' => 'Laki-laki',
    'P' => 'Perempuan',
    default => null,
};

$profileFields = [
    'NISN' => $alumni['nisn'],
    'NIK' => $alumni['nik'],
    'Jenis kelamin' => $genderText,
    'Tempat, tanggal lahir' => $ttlText ?: null,
    'Jurusan' => $alumni['jurusan'],
    'Tahun lulus' => $alumni['tahun_lulus'],
    'Email' => $alumni['email'],
    'Nomor HP' => $alumni['no_hp'],
    'Alamat' => $alumni['alamat'],
    'Visibilitas direktori' => !empty($alumni['is_public']) ? 'Tampil di direktori publik' : 'Privat (khusus internal)',
    'Tanggal daftar' => $alumni['register_date'] ? format_date((string) $alumni['register_date'], 'j F Y') : null,
];
$careerStatus = (string) ($alumni['status_utama'] ?? '');
$careerFields = match ($careerStatus) {
    'bekerja' => ['Perusahaan' => $alumni['nama_perusahaan'], 'Posisi' => $alumni['posisi']],
    'kuliah' => ['Perguruan tinggi' => $alumni['nama_pt'], 'Program studi' => $alumni['jurusan_pt']],
    'wirausaha' => ['Nama usaha' => $alumni['nama_usaha'], 'Bidang usaha' => $alumni['bidang_usaha']],
    default => [],
};
$tracerStudy = $db->selectOne(
    'SELECT f.tahun_ajaran, r.submitted_at FROM tracer_study_responses r JOIN tracer_study_forms f ON f.id = r.form_id
     WHERE r.alumni_id = ? ORDER BY r.submitted_at DESC, r.id DESC LIMIT 1',
    [$id]
);
$applications = $db->select(
    'SELECT l.status, l.created_at, lo.judul, p.nama_perusahaan FROM lamaran l JOIN lowongan lo ON lo.id = l.lowongan_id
     LEFT JOIN perusahaan p ON p.id = lo.perusahaan_id WHERE l.alumni_id = ? ORDER BY l.created_at DESC, l.id DESC LIMIT 10',
    [$id]
);
$activities = $db->select('SELECT aktivitas, detail, created_at FROM log_aktivitas WHERE user_id = ? ORDER BY created_at DESC, id DESC LIMIT 20', [$userId]);
$avatar = adminAlumniAvatar($alumni['foto_profil'] ?? null);
$pageTitle = $pending ? 'Tinjau Pendaftaran' : 'Profil Alumni';
$pageSubtitle = 'Identitas, kelulusan, dan aktivitas alumni.';
?>
<?php require __DIR__ . '/../../templates/header.php'; ?>
<?php require __DIR__ . '/../../templates/sidebar.php'; ?>

<div class="admin-alumni alumni-admin-profile">
    <a class="alumni-admin-link alumni-admin-back" href="<?= e($returnUrl) ?>"><span aria-hidden="true">←</span> Kembali ke Daftar Alumni</a>

    <section class="alumni-admin-list alumni-admin-profile-main" aria-labelledby="alumni-profile-title">
        <div class="alumni-admin-intro">
            <div class="alumni-admin-profile-id">
                <span class="alumni-admin-avatar" aria-hidden="true">
                    <?php if ($avatar): ?><img src="<?= e($avatar) ?>" alt="" width="52" height="52">
                    <?php else: ?><?= e(getInitials((string) $alumni['nama_lengkap'])) ?><?php endif; ?>
                </span>
                <div>
                    <h2 id="alumni-profile-title"><?= e((string) $alumni['nama_lengkap']) ?></h2>
                    <p><?= e((string) $alumni['jurusan']) ?> · Lulus <?= e((string) $alumni['tahun_lulus']) ?></p>
                </div>
            </div>
            <span class="alumni-admin-badge" data-status="<?= e((string) $alumni['user_status']) ?>"><?= e(ADMIN_ALUMNI_ACCOUNT_STATES[$alumni['user_status']] ?? 'Nonaktif') ?></span>
        </div>

        <div class="alumni-admin-profile-body">
            <h3>Identitas dan Kelulusan</h3>
            <dl class="alumni-admin-fields">
                <?php foreach ($profileFields as $label => $value): ?>
                    <div><dt><?= e($label) ?></dt><dd><?= e((string) ($value ?: '—')) ?></dd></div>
                <?php endforeach; ?>
            </dl>

            <?php if ($pending): ?>
                <section class="alumni-admin-review" aria-labelledby="alumni-review-title">
                    <h3 id="alumni-review-title">Verifikasi Akun</h3>
                    <p>Cocokkan nama, NISN, jurusan, dan tahun lulus dengan data sekolah sebelum mengambil keputusan.</p>
                    <div class="alumni-admin-actions">
                        <form method="post" action="<?= e($detailUrl) ?>">
                            <?= csrfField() ?>
                            <button type="submit" name="action" value="approve" class="alumni-admin-button is-primary">Setujui Akun</button>
                        </form>
                        <details class="alumni-admin-choice">
                            <summary class="alumni-admin-button is-danger">Tolak Pendaftaran</summary>
                            <form method="post" action="<?= e($detailUrl) ?>">
                                <?= csrfField() ?>
                                <label for="rejection-reason">Alasan untuk alumni (opsional)</label>
                                <textarea id="rejection-reason" name="reason" rows="3" maxlength="500"></textarea>
                                <button type="submit" name="action" value="reject" class="alumni-admin-button is-danger">Konfirmasi Penolakan</button>
                            </form>
                        </details>
                    </div>
                </section>
            <?php endif; ?>

            <details class="alumni-admin-detail-panel" <?= $editErrors ? 'open' : '' ?>>
                <summary>Edit Data Alumni</summary>
                <?php if ($editErrors): ?>
                    <p class="alumni-admin-error" role="alert"><?= e($editErrors['general'] ?? 'Periksa kembali kolom yang ditandai.') ?></p>
                <?php endif; ?>
                <form class="alumni-admin-edit" method="post" action="<?= e($detailUrl) ?>" enctype="multipart/form-data">
                    <?= csrfField() ?>
                    <div class="alumni-admin-fields">
                        <div>
                            <label for="edit-photo">Perbarui foto profil (opsional)</label>
                            <input id="edit-photo" name="foto_profil" type="file" accept="image/jpeg,image/png,image/webp">
                            <?php if (isset($editErrors['foto_profil'])): ?><p class="alumni-admin-error"><?= e($editErrors['foto_profil']) ?></p><?php endif; ?>
                        </div>
                        <?php foreach ($editFields as $field => [$label, $max, $type, $required]): ?>
                            <div>
                                <label for="edit-<?= e($field) ?>"><?= e($label) ?></label>
                                <?php if ($type === 'textarea'): ?>
                                    <textarea id="edit-<?= e($field) ?>" name="<?= e($field) ?>" maxlength="<?= $max ?>"><?= e((string) ($editValues[$field] ?? '')) ?></textarea>
                                <?php elseif ($type === 'select_gender'): ?>
                                    <select id="edit-<?= e($field) ?>" name="<?= e($field) ?>">
                                        <option value="">Belum diisi</option>
                                        <option value="L"<?= ($editValues[$field] ?? '') === 'L' ? ' selected' : '' ?>>Laki-laki</option>
                                        <option value="P"<?= ($editValues[$field] ?? '') === 'P' ? ' selected' : '' ?>>Perempuan</option>
                                    </select>
                                <?php elseif ($type === 'select_jurusan'): ?>
                                    <?php $opts = in_array($editValues[$field] ?? '', $jurusanOptions, true) || empty($editValues[$field]) ? $jurusanOptions : array_merge([$editValues[$field]], $jurusanOptions); ?>
                                    <select id="edit-<?= e($field) ?>" name="<?= e($field) ?>" required>
                                        <?php foreach ($opts as $opt): ?>
                                            <option value="<?= e($opt) ?>"<?= ($editValues[$field] ?? '') === $opt ? ' selected' : '' ?>><?= e($opt) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                <?php elseif ($type === 'select_career'): ?>
                                    <select id="edit-<?= e($field) ?>" name="<?= e($field) ?>">
                                        <option value="">Belum diisi</option>
                                        <?php foreach (ADMIN_ALUMNI_CAREER_STATES as $cKey => $cLabel): ?>
                                            <option value="<?= e($cKey) ?>"<?= ($editValues[$field] ?? '') === $cKey ? ' selected' : '' ?>><?= e($cLabel) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                <?php else: ?>
                                    <input id="edit-<?= e($field) ?>" name="<?= e($field) ?>" type="<?= e($type) ?>" maxlength="<?= $max ?>"
                                           value="<?= e((string) ($editValues[$field] ?? '')) ?>" <?= $required ? 'required' : '' ?>
                                           <?= $field === 'tahun_lulus' ? 'inputmode="numeric"' : '' ?>
                                           <?= isset($editErrors[$field]) ? 'aria-invalid="true" aria-describedby="' . e('edit-' . $field . '-error') . '"' : '' ?>>
                                <?php endif; ?>
                                <?php if (isset($editErrors[$field])): ?><p class="alumni-admin-error" id="edit-<?= e($field) ?>-error"><?= e($editErrors[$field]) ?></p><?php endif; ?>
                            </div>
                        <?php endforeach; ?>
                        <div style="grid-column: 1 / -1;">
                            <label class="alumni-checkbox-row" for="edit-public">
                                <input id="edit-public" type="checkbox" name="is_public" value="1" <?= $editIsPublic ? 'checked' : '' ?>>
                                <span>Tampilkan profil di direktori publik <strong>Jejaring Alumni</strong></span>
                            </label>
                        </div>
                    </div>
                    <button type="submit" name="action" value="update" class="alumni-admin-button is-primary">Simpan Perubahan</button>
                </form>
            </details>
        </div>
    </section>

    <div class="alumni-admin-profile-secondary">
        <section class="alumni-admin-list alumni-admin-profile-body" aria-labelledby="alumni-career-title">
            <h3 id="alumni-career-title">Karier dan Tracer Study</h3>
            <dl class="alumni-admin-fields">
                <?php foreach (['Status karier' => ADMIN_ALUMNI_CAREER_STATES[$careerStatus] ?? 'Belum tercantum'] + $careerFields + [
                    'Respons terakhir' => $tracerStudy ? 'Tahun ajaran ' . $tracerStudy['tahun_ajaran'] : 'Belum ada respons',
                ] as $label => $value): ?>
                    <div><dt><?= e($label) ?></dt><dd><?= e((string) ($value ?: '—')) ?></dd></div>
                <?php endforeach; ?>
            </dl>
        </section>

        <section class="alumni-admin-list alumni-admin-profile-body" aria-labelledby="alumni-history-title">
            <h3 id="alumni-history-title">Riwayat</h3>
            <details class="alumni-admin-detail-panel">
                <summary>Lamaran Kerja</summary>
                <?php if (!$applications): ?><p class="alumni-admin-muted">Belum ada lamaran.</p><?php endif; ?>
                <ul class="alumni-admin-history" role="list">
                    <?php foreach ($applications as $application): ?>
                        <li><strong><?= e((string) $application['judul']) ?></strong> <?= statusBadge((string) $application['status']) ?><p><?= e((string) ($application['nama_perusahaan'] ?? '')) ?></p></li>
                    <?php endforeach; ?>
                </ul>
            </details>
            <details class="alumni-admin-detail-panel">
                <summary>Aktivitas Akun</summary>
                <?php if (!$activities): ?><p class="alumni-admin-muted">Belum ada aktivitas.</p><?php endif; ?>
                <ul class="alumni-admin-history" role="list">
                    <?php foreach ($activities as $activity): ?>
                        <li><strong><?= e((string) $activity['aktivitas']) ?></strong>
                            <p><?= e((string) ($activity['detail'] ?? '')) ?></p>
                            <?php if (!empty($activity['created_at'])): ?><p><?= e(format_date((string) $activity['created_at'], 'j F Y, H:i')) ?></p><?php endif; ?>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </details>
        </section>
    </div>

    <details class="alumni-admin-removal alumni-admin-detail-panel">
        <summary>Hapus Akun Alumni</summary>
        <form method="post" action="<?= e($detailUrl) ?>">
            <?= csrfField() ?>
            <label><input type="checkbox" name="confirmed" value="1" required> Saya memahami bahwa akun dan data terkait akan dihapus permanen.</label>
            <button type="submit" name="action" value="delete" class="alumni-admin-button is-danger">Hapus Permanen</button>
        </form>
    </details>
</div>

<?php require __DIR__ . '/../../templates/footer_sidebar.php'; ?>
</main>
</body>
</html>
