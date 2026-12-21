<?php

requireRole('admin');
require_once __DIR__ . '/../../lib/admin_alumni.php';
require_once __DIR__ . '/../../lib/upload.php';

$db = db();
$returnFilters = adminAlumniFilters($_GET);
$returnPage = filter_var($_GET['page'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 2]]);
if ($returnPage) {
    $returnFilters['page'] = $returnPage;
}
$returnUrl = adminAlumniUrl('/admin/alumni', $returnFilters);
$actionUrl = adminAlumniUrl('/admin/alumni/tambah', $returnFilters);
$jurusanOptions = $config['jurusans'] ?? [];
$currentYear = (int) date('Y');

$fields = [
    'nama_lengkap', 'tahun_lulus', 'jurusan',
    'nisn', 'nik', 'jenis_kelamin', 'tempat_lahir', 'tanggal_lahir', 'no_hp', 'alamat',
    'status_utama', 'nama_perusahaan', 'posisi', 'nama_pt', 'jurusan_pt', 'nama_usaha', 'bidang_usaha',
    'email',
];
$values = array_fill_keys($fields, '');
$isPublic = false;
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = $_POST['csrf_token'] ?? null;
    if (!is_string($token) || isCSRFTokenExpired() || !validateCSRFToken($token)) {
        http_response_code(403);
        exit('Sesi formulir tidak valid. Muat ulang halaman dan coba lagi.');
    }

    foreach ($fields as $field) {
        $values[$field] = is_string($_POST[$field] ?? null) ? trim($_POST[$field]) : '';
    }
    $isPublic = ($_POST['is_public'] ?? '') === '1';
    $password = $_POST['password'] ?? null;

    // Validasi wajib identitas & akun
    if ($values['nama_lengkap'] === '' || mb_strlen($values['nama_lengkap']) > 255) {
        $errors['nama_lengkap'] = 'Isi nama lengkap dengan maksimal 255 karakter.';
    }
    if (!preg_match('/\A[0-9]{4}\z/', $values['tahun_lulus']) || (int) $values['tahun_lulus'] < 1901 || (int) $values['tahun_lulus'] > $currentYear) {
        $errors['tahun_lulus'] = 'Masukkan tahun lulus antara 1901 hingga ' . $currentYear . '.';
    }
    if (!in_array($values['jurusan'], $jurusanOptions, true) || mb_strlen($values['jurusan']) > 100) {
        $errors['jurusan'] = 'Pilih jurusan yang tersedia.';
    }
    if (strlen($values['email']) > 254 || !filter_var($values['email'], FILTER_VALIDATE_EMAIL)) {
        $errors['email'] = 'Masukkan alamat email yang valid.';
    }
    if (!is_string($password) || mb_strlen($password) < 8 || strlen($password) > 72 || str_contains($password, "\0")) {
        $errors['password'] = 'Gunakan kata sandi minimal 8 karakter dan maksimal 72 byte.';
    }

    // Validasi kolom opsional bila diisi
    if ($values['nisn'] !== '' && (!preg_match('/\A[0-9]{5,20}\z/', $values['nisn']))) {
        $errors['nisn'] = 'NISN harus berupa angka 5–20 digit.';
    }
    if ($values['nik'] !== '' && (!preg_match('/\A[0-9]{16}\z/', $values['nik']))) {
        $errors['nik'] = 'NIK harus terdiri dari 16 digit angka.';
    }
    if ($values['jenis_kelamin'] !== '' && !in_array($values['jenis_kelamin'], ['L', 'P'], true)) {
        $errors['jenis_kelamin'] = 'Pilih jenis kelamin yang valid.';
    }
    if (mb_strlen($values['tempat_lahir']) > 100) {
        $errors['tempat_lahir'] = 'Tempat lahir maksimal 100 karakter.';
    }
    if ($values['tanggal_lahir'] !== '') {
        $dt = DateTimeImmutable::createFromFormat('Y-m-d', $values['tanggal_lahir']);
        if (!$dt || $dt->format('Y-m-d') !== $values['tanggal_lahir'] || (int) $dt->format('Y') > $currentYear) {
            $errors['tanggal_lahir'] = 'Tanggal lahir tidak valid.';
        }
    }
    if ($values['no_hp'] !== '' && !preg_match('/\A[0-9+\-\s()]{7,20}\z/', $values['no_hp'])) {
        $errors['no_hp'] = 'Nomor HP/WhatsApp minimal 7 digit dan maksimal 20 karakter.';
    }
    if (mb_strlen($values['alamat']) > 2000) {
        $errors['alamat'] = 'Alamat maksimal 2000 karakter.';
    }
    if ($values['status_utama'] !== '' && !array_key_exists($values['status_utama'], ADMIN_ALUMNI_CAREER_STATES)) {
        $errors['status_utama'] = 'Pilih status karier yang tersedia.';
    }
    foreach (['nama_perusahaan' => 255, 'posisi' => 100, 'nama_pt' => 255, 'jurusan_pt' => 100, 'nama_usaha' => 255, 'bidang_usaha' => 100] as $cf => $maxLen) {
        if (mb_strlen($values[$cf]) > $maxLen) {
            $errors[$cf] = "Maksimal $maxLen karakter.";
        }
    }

    // Validasi & upload foto profil opsional (hanya jika tidak ada error form lain)
    $uploadedPhotoRel = null;
    $uploader = null;
    $uploadedFilename = null;
    $hasPhoto = isset($_FILES['foto_profil']) && (int) ($_FILES['foto_profil']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE;
    if (!$errors && $hasPhoto) {
        $ext = strtolower(pathinfo((string) ($_FILES['foto_profil']['name'] ?? ''), PATHINFO_EXTENSION));
        if (!in_array($ext, ['jpg', 'jpeg', 'png', 'webp'], true)) {
            $errors['foto_profil'] = 'Format foto harus JPG, PNG, atau WEBP.';
        } else {
            $uploader = new FileUploader('avatar');
            if ($uploader->upload($_FILES['foto_profil'])) {
                $uploadedFilename = $uploader->getFilename();
                $uploadedPhotoRel = 'uploads/avatars/' . $uploadedFilename;
            } else {
                $errors['foto_profil'] = $uploader->getError() ?: 'Gagal mengunggah foto profil.';
            }
        }
    }

    if (!$errors) {
        $hash = password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]);
        $db->beginTransaction();
        try {
            $userId = $db->insert(
                "INSERT INTO users (email, password, role, status) VALUES (?, ?, 'alumni', 'active')",
                [$values['email'], $hash]
            );
            $alumniId = $db->insert(
                'INSERT INTO alumni (
                    user_id, nisn, nik, nama_lengkap, jenis_kelamin, tempat_lahir, tanggal_lahir,
                    tahun_lulus, jurusan, no_hp, alamat, foto_profil, status_utama,
                    nama_perusahaan, posisi, nama_pt, jurusan_pt, nama_usaha, bidang_usaha, is_public
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
                [
                    $userId,
                    $values['nisn'] ?: null,
                    $values['nik'] ?: null,
                    $values['nama_lengkap'],
                    $values['jenis_kelamin'] ?: null,
                    $values['tempat_lahir'] ?: null,
                    $values['tanggal_lahir'] ?: null,
                    $values['tahun_lulus'],
                    $values['jurusan'],
                    $values['no_hp'] ?: null,
                    $values['alamat'] ?: null,
                    $uploadedPhotoRel,
                    $values['status_utama'] ?: null,
                    $values['status_utama'] === 'bekerja' ? ($values['nama_perusahaan'] ?: null) : null,
                    $values['status_utama'] === 'bekerja' ? ($values['posisi'] ?: null) : null,
                    $values['status_utama'] === 'kuliah' ? ($values['nama_pt'] ?: null) : null,
                    $values['status_utama'] === 'kuliah' ? ($values['jurusan_pt'] ?: null) : null,
                    $values['status_utama'] === 'wirausaha' ? ($values['nama_usaha'] ?: null) : null,
                    $values['status_utama'] === 'wirausaha' ? ($values['bidang_usaha'] ?: null) : null,
                    $isPublic ? 1 : 0,
                ]
            );
            logActivity(getUserId(), 'Tambah Alumni Manual', "Alumni ID: $alumniId (" . $values['nama_lengkap'] . ')');
            $db->commit();
            setFlash('success', 'Data dan akun alumni berhasil ditambahkan.');
            header('Location: ' . adminAlumniUrl('/admin/alumni/detail', ['id' => $alumniId] + $returnFilters), true, 303);
            exit;
        } catch (PDOException $error) {
            $db->rollback();
            if ($uploader && $uploadedFilename) {
                $uploader->delete($uploadedFilename);
            }
            if ((int) ($error->errorInfo[1] ?? 0) === 1062) {
                $errors['email'] = 'Alamat email sudah terdaftar.';
            } else {
                error_log('Manual alumni creation failed: ' . $error->getCode());
                $errors['general'] = 'Data alumni belum tersimpan. Periksa kembali isian dan coba lagi.';
            }
        }
    }
}

$pageTitle = 'Tambah Alumni';
$pageSubtitle = 'Lengkapi data alumni baru dan buat akun loginnya.';
?>
<?php require __DIR__ . '/../../templates/header.php'; ?>
<?php require __DIR__ . '/../../templates/sidebar.php'; ?>

<div class="admin-alumni">
    <a class="alumni-admin-link alumni-admin-back" href="<?= e($returnUrl) ?>"><span aria-hidden="true">←</span> Kembali ke Daftar Alumni</a>
    <div class="alumni-admin-add">
        <section class="alumni-admin-list alumni-admin-create" aria-labelledby="alumni-add-title">
            <div class="alumni-admin-intro">
                <div>
                    <h2 id="alumni-add-title">Formulir Pendataan Alumni Baru</h2>
                    <p>Kolom bertanda <span class="alumni-req-mark">*</span> wajib diisi; kolom opsional dapat dilengkapi nanti oleh alumni.</p>
                </div>
            </div>

            <form method="post" action="<?= e($actionUrl) ?>" enctype="multipart/form-data" class="alumni-admin-create-form">
                <?= csrfField() ?>
                <?php if ($errors): ?>
                    <p class="alumni-admin-create-error" tabindex="-1" role="alert"><?= e($errors['general'] ?? 'Periksa kembali kolom yang ditandai merah.') ?></p>
                <?php endif; ?>

                <!-- 1. Identitas Wajib -->
                <fieldset>
                    <legend>1. Identitas Kelulusan <span class="alumni-legend-tag is-required">Wajib</span></legend>
                    <div class="alumni-admin-create-fields">
                        <div class="alumni-admin-create-field alumni-admin-create-nama_lengkap">
                            <label for="add-name">Nama lengkap <span class="alumni-req-mark" aria-hidden="true">*</span></label>
                            <input id="add-name" type="text" name="nama_lengkap" maxlength="255" required autocomplete="name"
                                   value="<?= e($values['nama_lengkap']) ?>" aria-describedby="add-name-hint<?= isset($errors['nama_lengkap']) ? ' add-name-error' : '' ?>"
                                   <?= isset($errors['nama_lengkap']) ? 'aria-invalid="true"' : '' ?>>
                            <p id="add-name-hint" class="alumni-admin-create-hint">Gunakan nama sesuai ijazah sekolah.</p>
                            <?php if (isset($errors['nama_lengkap'])): ?><p id="add-name-error" class="alumni-admin-error"><?= e($errors['nama_lengkap']) ?></p><?php endif; ?>
                        </div>

                        <div class="alumni-admin-create-field">
                            <label for="add-year">Tahun lulus <span class="alumni-req-mark" aria-hidden="true">*</span></label>
                            <input id="add-year" type="text" name="tahun_lulus" maxlength="4" inputmode="numeric" pattern="[0-9]{4}"
                                   placeholder="Contoh: 2025" required value="<?= e($values['tahun_lulus']) ?>"
                                   <?= isset($errors['tahun_lulus']) ? 'aria-invalid="true" aria-describedby="add-year-error"' : '' ?>>
                            <?php if (isset($errors['tahun_lulus'])): ?><p id="add-year-error" class="alumni-admin-error"><?= e($errors['tahun_lulus']) ?></p><?php endif; ?>
                        </div>

                        <div class="alumni-admin-create-field">
                            <label for="add-program">Jurusan <span class="alumni-req-mark" aria-hidden="true">*</span></label>
                            <select id="add-program" name="jurusan" required <?= isset($errors['jurusan']) ? 'aria-invalid="true" aria-describedby="add-program-error"' : '' ?>>
                                <option value="">Pilih jurusan</option>
                                <?php foreach ($jurusanOptions as $program): ?>
                                    <option value="<?= e($program) ?>"<?= $values['jurusan'] === $program ? ' selected' : '' ?>><?= e($program) ?></option>
                                <?php endforeach; ?>
                            </select>
                            <?php if (isset($errors['jurusan'])): ?><p id="add-program-error" class="alumni-admin-error"><?= e($errors['jurusan']) ?></p><?php endif; ?>
                        </div>
                    </div>
                </fieldset>

                <!-- 2. Biodata, Foto & Kontak (Opsional) -->
                <fieldset>
                    <legend>2. Foto, Biodata &amp; Kontak <span class="alumni-legend-tag is-optional">Opsional</span></legend>
                    <div class="alumni-admin-create-fields">
                        <div class="alumni-admin-create-field alumni-admin-create-full">
                            <label for="add-photo">Foto profil alumni</label>
                            <div class="alumni-photo-upload">
                                <div class="alumni-photo-preview" id="add-photo-preview" aria-hidden="true">
                                    <span>Foto</span>
                                </div>
                                <div class="alumni-photo-input-col">
                                    <input id="add-photo" type="file" name="foto_profil" accept="image/jpeg,image/png,image/webp"
                                           aria-describedby="add-photo-hint<?= isset($errors['foto_profil']) ? ' add-photo-error' : '' ?>"
                                           <?= isset($errors['foto_profil']) ? 'aria-invalid="true"' : '' ?>>
                                    <p id="add-photo-hint" class="alumni-admin-create-hint">Format JPG, PNG, atau WEBP maksimal 2 MB.</p>
                                    <?php if (isset($errors['foto_profil'])): ?><p id="add-photo-error" class="alumni-admin-error"><?= e($errors['foto_profil']) ?></p><?php endif; ?>
                                </div>
                            </div>
                        </div>

                        <div class="alumni-admin-create-field">
                            <label for="add-nisn">NISN</label>
                            <input id="add-nisn" type="text" name="nisn" maxlength="20" inputmode="numeric" placeholder="Opsional"
                                   value="<?= e($values['nisn']) ?>" <?= isset($errors['nisn']) ? 'aria-invalid="true" aria-describedby="add-nisn-error"' : '' ?>>
                            <?php if (isset($errors['nisn'])): ?><p id="add-nisn-error" class="alumni-admin-error"><?= e($errors['nisn']) ?></p><?php endif; ?>
                        </div>

                        <div class="alumni-admin-create-field">
                            <label for="add-nik">NIK</label>
                            <input id="add-nik" type="text" name="nik" maxlength="16" inputmode="numeric" placeholder="16 digit (opsional)"
                                   value="<?= e($values['nik']) ?>" <?= isset($errors['nik']) ? 'aria-invalid="true" aria-describedby="add-nik-error"' : '' ?>>
                            <?php if (isset($errors['nik'])): ?><p id="add-nik-error" class="alumni-admin-error"><?= e($errors['nik']) ?></p><?php endif; ?>
                        </div>

                        <div class="alumni-admin-create-field alumni-admin-create-full">
                            <span class="alumni-field-label" id="add-gender-label">Jenis kelamin</span>
                            <div class="alumni-radio-group" role="radiogroup" aria-labelledby="add-gender-label">
                                <?php foreach (['' => 'Belum diisi', 'L' => 'Laki-laki', 'P' => 'Perempuan'] as $gVal => $gLabel): ?>
                                    <label class="alumni-radio-pill">
                                        <input type="radio" name="jenis_kelamin" value="<?= e($gVal) ?>" <?= $values['jenis_kelamin'] === $gVal ? 'checked' : '' ?>>
                                        <span><?= e($gLabel) ?></span>
                                    </label>
                                <?php endforeach; ?>
                            </div>
                            <?php if (isset($errors['jenis_kelamin'])): ?><p class="alumni-admin-error"><?= e($errors['jenis_kelamin']) ?></p><?php endif; ?>
                        </div>

                        <div class="alumni-admin-create-field">
                            <label for="add-birthplace">Tempat lahir</label>
                            <input id="add-birthplace" type="text" name="tempat_lahir" maxlength="100" placeholder="Contoh: Bandung"
                                   value="<?= e($values['tempat_lahir']) ?>" <?= isset($errors['tempat_lahir']) ? 'aria-invalid="true" aria-describedby="add-birthplace-error"' : '' ?>>
                            <?php if (isset($errors['tempat_lahir'])): ?><p id="add-birthplace-error" class="alumni-admin-error"><?= e($errors['tempat_lahir']) ?></p><?php endif; ?>
                        </div>

                        <div class="alumni-admin-create-field">
                            <label for="add-birthdate">Tanggal lahir</label>
                            <input id="add-birthdate" type="date" name="tanggal_lahir" max="<?= date('Y-m-d') ?>" autocomplete="bday"
                                   value="<?= e($values['tanggal_lahir']) ?>" <?= isset($errors['tanggal_lahir']) ? 'aria-invalid="true" aria-describedby="add-birthdate-error"' : '' ?>>
                            <?php if (isset($errors['tanggal_lahir'])): ?><p id="add-birthdate-error" class="alumni-admin-error"><?= e($errors['tanggal_lahir']) ?></p><?php endif; ?>
                        </div>

                        <div class="alumni-admin-create-field alumni-admin-create-full">
                            <label for="add-phone">Nomor HP / WhatsApp</label>
                            <input id="add-phone" type="tel" name="no_hp" maxlength="20" autocomplete="tel" placeholder="Contoh: 081234567890"
                                   value="<?= e($values['no_hp']) ?>" <?= isset($errors['no_hp']) ? 'aria-invalid="true" aria-describedby="add-phone-error"' : '' ?>>
                            <?php if (isset($errors['no_hp'])): ?><p id="add-phone-error" class="alumni-admin-error"><?= e($errors['no_hp']) ?></p><?php endif; ?>
                        </div>

                        <div class="alumni-admin-create-field alumni-admin-create-full">
                            <label for="add-address">Alamat lengkap</label>
                            <textarea id="add-address" name="alamat" rows="3" maxlength="2000" autocomplete="street-address"
                                      placeholder="Jalan, RT/RW, Kelurahan, Kecamatan, Kota/Kabupaten"><?= e($values['alamat']) ?></textarea>
                            <?php if (isset($errors['alamat'])): ?><p class="alumni-admin-error"><?= e($errors['alamat']) ?></p><?php endif; ?>
                        </div>
                    </div>
                </fieldset>

                <!-- 3. Status Karier & Direktori (Opsional) -->
                <fieldset>
                    <legend>3. Status Karier &amp; Direktori <span class="alumni-legend-tag is-optional">Opsional</span></legend>
                    <div class="alumni-admin-create-fields">
                        <div class="alumni-admin-create-field alumni-admin-create-full">
                            <label for="add-career">Status karier saat ini</label>
                            <select id="add-career" name="status_utama">
                                <option value="">Belum diisi (dilengkapi alumni nanti)</option>
                                <?php foreach (ADMIN_ALUMNI_CAREER_STATES as $cKey => $cLabel): ?>
                                    <option value="<?= e($cKey) ?>" <?= $values['status_utama'] === $cKey ? 'selected' : '' ?>><?= e($cLabel) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="alumni-career-branch alumni-admin-create-full" data-career-group="bekerja" <?= $values['status_utama'] === 'bekerja' ? '' : 'hidden' ?>>
                            <div class="alumni-admin-create-field">
                                <label for="add-company">Nama perusahaan / instansi</label>
                                <input id="add-company" type="text" name="nama_perusahaan" maxlength="255" value="<?= e($values['nama_perusahaan']) ?>">
                            </div>
                            <div class="alumni-admin-create-field">
                                <label for="add-position">Jabatan / posisi</label>
                                <input id="add-position" type="text" name="posisi" maxlength="100" value="<?= e($values['posisi']) ?>">
                            </div>
                        </div>

                        <div class="alumni-career-branch alumni-admin-create-full" data-career-group="kuliah" <?= $values['status_utama'] === 'kuliah' ? '' : 'hidden' ?>>
                            <div class="alumni-admin-create-field">
                                <label for="add-pt">Perguruan tinggi</label>
                                <input id="add-pt" type="text" name="nama_pt" maxlength="255" value="<?= e($values['nama_pt']) ?>">
                            </div>
                            <div class="alumni-admin-create-field">
                                <label for="add-pt-major">Program studi</label>
                                <input id="add-pt-major" type="text" name="jurusan_pt" maxlength="100" value="<?= e($values['jurusan_pt']) ?>">
                            </div>
                        </div>

                        <div class="alumni-career-branch alumni-admin-create-full" data-career-group="wirausaha" <?= $values['status_utama'] === 'wirausaha' ? '' : 'hidden' ?>>
                            <div class="alumni-admin-create-field">
                                <label for="add-usaha">Nama usaha</label>
                                <input id="add-usaha" type="text" name="nama_usaha" maxlength="255" value="<?= e($values['nama_usaha']) ?>">
                            </div>
                            <div class="alumni-admin-create-field">
                                <label for="add-bidang">Bidang usaha</label>
                                <input id="add-bidang" type="text" name="bidang_usaha" maxlength="100" value="<?= e($values['bidang_usaha']) ?>">
                            </div>
                        </div>

                        <div class="alumni-admin-create-field alumni-admin-create-full">
                            <label class="alumni-checkbox-row" for="add-public">
                                <input id="add-public" type="checkbox" name="is_public" value="1" <?= $isPublic ? 'checked' : '' ?>>
                                <span>Tampilkan profil di halaman publik <strong>Jejaring Alumni</strong></span>
                            </label>
                        </div>
                    </div>
                </fieldset>

                <!-- 4. Akses Akun (Bagian Akhir - Wajib) -->
                <fieldset>
                    <legend>4. Akun Login Alumni <span class="alumni-legend-tag is-required">Wajib</span></legend>
                    <div class="alumni-admin-create-fields">
                        <div class="alumni-admin-create-field alumni-admin-create-email">
                            <label for="add-email">Alamat email (Username login) <span class="alumni-req-mark" aria-hidden="true">*</span></label>
                            <input id="add-email" type="email" name="email" maxlength="254" required autocomplete="username"
                                   autocapitalize="none" spellcheck="false" placeholder="nama@email.com" value="<?= e($values['email']) ?>"
                                   <?= isset($errors['email']) ? 'aria-invalid="true" aria-describedby="add-email-error"' : '' ?>>
                            <?php if (isset($errors['email'])): ?><p id="add-email-error" class="alumni-admin-error"><?= e($errors['email']) ?></p><?php endif; ?>
                        </div>

                        <div class="alumni-admin-create-field alumni-admin-create-password">
                            <label for="add-password">Kata sandi awal <span class="alumni-req-mark" aria-hidden="true">*</span></label>
                            <div class="alumni-admin-create-secret is-with-generate">
                                <input id="add-password" type="password" name="password" maxlength="72" minlength="8" required autocomplete="new-password"
                                       aria-describedby="add-password-hint<?= isset($errors['password']) ? ' add-password-error' : '' ?>"
                                       <?= isset($errors['password']) ? 'aria-invalid="true"' : '' ?>>
                                <button type="button" class="alumni-admin-button alumni-admin-password-generate" data-target="add-password" hidden>Buat Sandi</button>
                                <button type="button" class="alumni-admin-button alumni-admin-password-toggle" aria-controls="add-password"
                                        aria-label="Tampilkan kata sandi awal" aria-pressed="false" hidden>Tampilkan</button>
                            </div>
                            <p id="add-password-hint" class="alumni-admin-create-hint">Minimal 8 karakter. Simpan dan berikan ke alumni yang bersangkutan.</p>
                            <?php if (isset($errors['password'])): ?><p id="add-password-error" class="alumni-admin-error"><?= e($errors['password']) ?></p><?php endif; ?>
                        </div>
                    </div>
                </fieldset>

                <div class="alumni-admin-create-actions">
                    <a href="<?= e($returnUrl) ?>" class="alumni-admin-link">Batal</a>
                    <button class="alumni-admin-button is-primary" type="submit">Simpan &amp; Buat Akun Alumni</button>
                </div>
            </form>
        </section>

        <aside class="alumni-admin-create-guide" aria-labelledby="alumni-add-guide">
            <h2 id="alumni-add-guide">Panduan Pengisian</h2>
            <dl>
                <div>
                    <dt>Wajib vs Opsional</dt>
                    <dd>Admin cukup mengisi identitas kelulusan &amp; akun login. Data alamat, foto, atau pekerjaan dapat dikosongkan dan diisi sendiri oleh alumni setelah masuk.</dd>
                </div>
                <div>
                    <dt>Akun langsung aktif</dt>
                    <dd>Alumni dapat langsung masuk menggunakan email dan kata sandi awal pada bagian akhir formulir.</dd>
                </div>
                <div>
                    <dt>Privasi Direktori</dt>
                    <dd>Secara bawaan profil berstatus privat hingga alumni atau admin mengaktifkan tampilan direktori publik.</dd>
                </div>
            </dl>
        </aside>
    </div>
</div>
<?php require __DIR__ . '/../../templates/footer_sidebar.php'; ?>
</main>
</body>
</html>
