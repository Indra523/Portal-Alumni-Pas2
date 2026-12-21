<?php
/**
 * Shared Full-Page Alumni Form (Create & Edit)
 * Expects: $formMode ('create'|'edit'), $actionUrl, $returnUrl, $values, $isPublic,
 *          $errors, $jurusanOptions, $currentPhotoUrl (nullable), $accountStatus (for edit)
 */
$isEdit = ($formMode ?? 'create') === 'edit';
$formTitle = $isEdit ? 'Edit Data Alumni' : 'Formulir Pendataan Alumni Baru';
$formSubtitle = $isEdit
    ? 'Perbarui identitas, kontak, status karier, dan pengaturan akun alumni dalam satu halaman.'
    : 'Kolom bertanda * wajib diisi; kolom opsional dapat dilengkapi nanti oleh alumni.';
$submitLabel = $isEdit ? 'Simpan Perubahan' : 'Simpan & Buat Akun Alumni';
$effectiveJurusanOpts = (!empty($values['jurusan']) && !in_array($values['jurusan'], $jurusanOptions, true))
    ? array_merge([$values['jurusan']], $jurusanOptions)
    : $jurusanOptions;
?>
<section class="alumni-admin-list alumni-admin-create alumni-admin-fullform" aria-labelledby="alumni-form-title">
    <div class="alumni-admin-intro">
        <div>
            <h2 id="alumni-form-title"><?= e($formTitle) ?></h2>
            <p><?= e($formSubtitle) ?></p>
        </div>
        <?php if ($isEdit && !empty($detailUrl)): ?>
            <div class="alumni-admin-actions">
                <a class="alumni-admin-button" href="<?= e($detailUrl) ?>">Lihat Profil</a>
            </div>
        <?php endif; ?>
    </div>

    <form method="post" action="<?= e($actionUrl) ?>" enctype="multipart/form-data" class="alumni-admin-create-form">
        <?= csrfField() ?>
        <?php if ($errors): ?>
            <p class="alumni-admin-create-error" tabindex="-1" role="alert"><?= e($errors['general'] ?? 'Periksa kembali kolom yang ditandai merah.') ?></p>
        <?php endif; ?>

        <!-- 1. Identitas Kelulusan (Wajib) -->
        <fieldset>
            <legend>1. Identitas Kelulusan <span class="alumni-legend-tag is-required">Wajib</span></legend>
            <div class="alumni-admin-create-fields is-wide-grid">
                <div class="alumni-admin-create-field alumni-span-2">
                    <label for="add-name">Nama lengkap <span class="alumni-req-mark" aria-hidden="true">*</span></label>
                    <input id="add-name" type="text" name="nama_lengkap" maxlength="255" required autocomplete="name"
                           value="<?= e((string) ($values['nama_lengkap'] ?? '')) ?>"
                           aria-describedby="add-name-hint<?= isset($errors['nama_lengkap']) ? ' add-name-error' : '' ?>"
                           <?= isset($errors['nama_lengkap']) ? 'aria-invalid="true"' : '' ?>>
                    <p id="add-name-hint" class="alumni-admin-create-hint">Gunakan nama sesuai ijazah sekolah.</p>
                    <?php if (isset($errors['nama_lengkap'])): ?><p id="add-name-error" class="alumni-admin-error"><?= e($errors['nama_lengkap']) ?></p><?php endif; ?>
                </div>

                <div class="alumni-admin-create-field">
                    <label for="add-year">Tahun lulus <span class="alumni-req-mark" aria-hidden="true">*</span></label>
                    <input id="add-year" type="text" name="tahun_lulus" maxlength="4" inputmode="numeric" pattern="[0-9]{4}"
                           placeholder="Contoh: 2025" required value="<?= e((string) ($values['tahun_lulus'] ?? '')) ?>"
                           <?= isset($errors['tahun_lulus']) ? 'aria-invalid="true" aria-describedby="add-year-error"' : '' ?>>
                    <?php if (isset($errors['tahun_lulus'])): ?><p id="add-year-error" class="alumni-admin-error"><?= e($errors['tahun_lulus']) ?></p><?php endif; ?>
                </div>

                <div class="alumni-admin-create-field alumni-span-full">
                    <label for="add-program">Jurusan <span class="alumni-req-mark" aria-hidden="true">*</span></label>
                    <select id="add-program" name="jurusan" required <?= isset($errors['jurusan']) ? 'aria-invalid="true" aria-describedby="add-program-error"' : '' ?>>
                        <option value="">Pilih jurusan</option>
                        <?php foreach ($effectiveJurusanOpts as $program): ?>
                            <option value="<?= e($program) ?>"<?= ($values['jurusan'] ?? '') === $program ? ' selected' : '' ?>><?= e($program) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <?php if (isset($errors['jurusan'])): ?><p id="add-program-error" class="alumni-admin-error"><?= e($errors['jurusan']) ?></p><?php endif; ?>
                </div>
            </div>
        </fieldset>

        <!-- 2. Foto, Biodata & Kontak (Opsional) -->
        <fieldset>
            <legend>2. Foto, Biodata &amp; Kontak <span class="alumni-legend-tag is-optional">Opsional</span></legend>
            <div class="alumni-admin-create-fields is-wide-grid">
                <div class="alumni-admin-create-field alumni-span-full">
                    <label for="add-photo">Foto profil alumni</label>
                    <div class="alumni-photo-upload">
                        <div class="alumni-photo-preview" id="add-photo-preview" aria-hidden="true">
                            <?php if (!empty($currentPhotoUrl)): ?>
                                <img src="<?= e($currentPhotoUrl) ?>" alt="">
                            <?php else: ?>
                                <span>Foto</span>
                            <?php endif; ?>
                        </div>
                        <div class="alumni-photo-input-col">
                            <input id="add-photo" type="file" name="foto_profil" accept="image/jpeg,image/png,image/webp"
                                   aria-describedby="add-photo-hint<?= isset($errors['foto_profil']) ? ' add-photo-error' : '' ?>"
                                   <?= isset($errors['foto_profil']) ? 'aria-invalid="true"' : '' ?>>
                            <p id="add-photo-hint" class="alumni-admin-create-hint">Format JPG, PNG, atau WEBP maksimal 2 MB.<?= $isEdit && !empty($currentPhotoUrl) ? ' Biarkan kosong jika tidak ingin mengganti foto.' : '' ?></p>
                            <?php if (isset($errors['foto_profil'])): ?><p id="add-photo-error" class="alumni-admin-error"><?= e($errors['foto_profil']) ?></p><?php endif; ?>
                        </div>
                    </div>
                </div>

                <div class="alumni-admin-create-field">
                    <label for="add-nisn">NISN</label>
                    <input id="add-nisn" type="text" name="nisn" maxlength="20" inputmode="numeric" placeholder="Opsional"
                           value="<?= e((string) ($values['nisn'] ?? '')) ?>" <?= isset($errors['nisn']) ? 'aria-invalid="true" aria-describedby="add-nisn-error"' : '' ?>>
                    <?php if (isset($errors['nisn'])): ?><p id="add-nisn-error" class="alumni-admin-error"><?= e($errors['nisn']) ?></p><?php endif; ?>
                </div>

                <div class="alumni-admin-create-field">
                    <label for="add-nik">NIK</label>
                    <input id="add-nik" type="text" name="nik" maxlength="16" inputmode="numeric" placeholder="16 digit (opsional)"
                           value="<?= e((string) ($values['nik'] ?? '')) ?>" <?= isset($errors['nik']) ? 'aria-invalid="true" aria-describedby="add-nik-error"' : '' ?>>
                    <?php if (isset($errors['nik'])): ?><p id="add-nik-error" class="alumni-admin-error"><?= e($errors['nik']) ?></p><?php endif; ?>
                </div>

                <div class="alumni-admin-create-field">
                    <label for="add-phone">Nomor HP / WhatsApp</label>
                    <input id="add-phone" type="tel" name="no_hp" maxlength="20" autocomplete="tel" placeholder="Contoh: 081234567890"
                           value="<?= e((string) ($values['no_hp'] ?? '')) ?>" <?= isset($errors['no_hp']) ? 'aria-invalid="true" aria-describedby="add-phone-error"' : '' ?>>
                    <?php if (isset($errors['no_hp'])): ?><p id="add-phone-error" class="alumni-admin-error"><?= e($errors['no_hp']) ?></p><?php endif; ?>
                </div>

                <div class="alumni-admin-create-field">
                    <label for="add-birthplace">Tempat lahir</label>
                    <input id="add-birthplace" type="text" name="tempat_lahir" maxlength="100" placeholder="Contoh: Bandung"
                           value="<?= e((string) ($values['tempat_lahir'] ?? '')) ?>" <?= isset($errors['tempat_lahir']) ? 'aria-invalid="true" aria-describedby="add-birthplace-error"' : '' ?>>
                    <?php if (isset($errors['tempat_lahir'])): ?><p id="add-birthplace-error" class="alumni-admin-error"><?= e($errors['tempat_lahir']) ?></p><?php endif; ?>
                </div>

                <div class="alumni-admin-create-field">
                    <label for="add-birthdate">Tanggal lahir</label>
                    <input id="add-birthdate" type="date" name="tanggal_lahir" max="<?= date('Y-m-d') ?>" autocomplete="bday"
                           value="<?= e((string) ($values['tanggal_lahir'] ?? '')) ?>" <?= isset($errors['tanggal_lahir']) ? 'aria-invalid="true" aria-describedby="add-birthdate-error"' : '' ?>>
                    <?php if (isset($errors['tanggal_lahir'])): ?><p id="add-birthdate-error" class="alumni-admin-error"><?= e($errors['tanggal_lahir']) ?></p><?php endif; ?>
                </div>

                <div class="alumni-admin-create-field">
                    <span class="alumni-field-label" id="add-gender-label">Jenis kelamin</span>
                    <div class="alumni-radio-group" role="radiogroup" aria-labelledby="add-gender-label">
                        <?php foreach (['' => 'Belum diisi', 'L' => 'Laki-laki', 'P' => 'Perempuan'] as $gVal => $gLabel): ?>
                            <label class="alumni-radio-pill">
                                <input type="radio" name="jenis_kelamin" value="<?= e($gVal) ?>" <?= ($values['jenis_kelamin'] ?? '') === $gVal ? 'checked' : '' ?>>
                                <span><?= e($gLabel) ?></span>
                            </label>
                        <?php endforeach; ?>
                    </div>
                    <?php if (isset($errors['jenis_kelamin'])): ?><p class="alumni-admin-error"><?= e($errors['jenis_kelamin']) ?></p><?php endif; ?>
                </div>

                <div class="alumni-admin-create-field alumni-span-full">
                    <label for="add-address">Alamat lengkap</label>
                    <textarea id="add-address" name="alamat" rows="3" maxlength="2000" autocomplete="street-address"
                              placeholder="Jalan, RT/RW, Kelurahan, Kecamatan, Kota/Kabupaten"><?= e((string) ($values['alamat'] ?? '')) ?></textarea>
                    <?php if (isset($errors['alamat'])): ?><p class="alumni-admin-error"><?= e($errors['alamat']) ?></p><?php endif; ?>
                </div>
            </div>
        </fieldset>

        <!-- 3. Status Karier & Direktori (Opsional) -->
        <fieldset>
            <legend>3. Status Karier &amp; Direktori <span class="alumni-legend-tag is-optional">Opsional</span></legend>
            <div class="alumni-admin-create-fields is-wide-grid">
                <div class="alumni-admin-create-field alumni-span-2">
                    <label for="add-career">Status karier saat ini</label>
                    <select id="add-career" name="status_utama">
                        <option value="">Belum diisi (dilengkapi alumni nanti)</option>
                        <?php foreach (ADMIN_ALUMNI_CAREER_STATES as $cKey => $cLabel): ?>
                            <option value="<?= e($cKey) ?>" <?= ($values['status_utama'] ?? '') === $cKey ? 'selected' : '' ?>><?= e($cLabel) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="alumni-admin-create-field" style="align-self:end;">
                    <label class="alumni-checkbox-row" for="add-public">
                        <input id="add-public" type="checkbox" name="is_public" value="1" <?= !empty($isPublic) ? 'checked' : '' ?>>
                        <span>Tampilkan di <strong>Jejaring Alumni</strong> publik</span>
                    </label>
                </div>

                <div class="alumni-career-branch alumni-span-full" data-career-group="bekerja" <?= ($values['status_utama'] ?? '') === 'bekerja' ? '' : 'hidden' ?>>
                    <div class="alumni-admin-create-field">
                        <label for="add-company">Nama perusahaan / instansi</label>
                        <input id="add-company" type="text" name="nama_perusahaan" maxlength="255" value="<?= e((string) ($values['nama_perusahaan'] ?? '')) ?>">
                    </div>
                    <div class="alumni-admin-create-field">
                        <label for="add-position">Jabatan / posisi</label>
                        <input id="add-position" type="text" name="posisi" maxlength="100" value="<?= e((string) ($values['posisi'] ?? '')) ?>">
                    </div>
                </div>

                <div class="alumni-career-branch alumni-span-full" data-career-group="kuliah" <?= ($values['status_utama'] ?? '') === 'kuliah' ? '' : 'hidden' ?>>
                    <div class="alumni-admin-create-field">
                        <label for="add-pt">Perguruan tinggi</label>
                        <input id="add-pt" type="text" name="nama_pt" maxlength="255" value="<?= e((string) ($values['nama_pt'] ?? '')) ?>">
                    </div>
                    <div class="alumni-admin-create-field">
                        <label for="add-pt-major">Program studi</label>
                        <input id="add-pt-major" type="text" name="jurusan_pt" maxlength="100" value="<?= e((string) ($values['jurusan_pt'] ?? '')) ?>">
                    </div>
                </div>

                <div class="alumni-career-branch alumni-span-full" data-career-group="wirausaha" <?= ($values['status_utama'] ?? '') === 'wirausaha' ? '' : 'hidden' ?>>
                    <div class="alumni-admin-create-field">
                        <label for="add-usaha">Nama usaha</label>
                        <input id="add-usaha" type="text" name="nama_usaha" maxlength="255" value="<?= e((string) ($values['nama_usaha'] ?? '')) ?>">
                    </div>
                    <div class="alumni-admin-create-field">
                        <label for="add-bidang">Bidang usaha</label>
                        <input id="add-bidang" type="text" name="bidang_usaha" maxlength="100" value="<?= e((string) ($values['bidang_usaha'] ?? '')) ?>">
                    </div>
                </div>
            </div>
        </fieldset>

        <!-- 4. Akun Login Alumni (Bagian Akhir) -->
        <fieldset>
            <legend>4. Akun Login Alumni <span class="alumni-legend-tag is-required"><?= $isEdit ? 'Akses Akun' : 'Wajib' ?></span></legend>
            <div class="alumni-admin-create-fields is-wide-grid">
                <div class="alumni-admin-create-field<?= $isEdit ? ' alumni-span-2' : '' ?>">
                    <label for="add-email">Alamat email (Username login) <span class="alumni-req-mark" aria-hidden="true">*</span></label>
                    <input id="add-email" type="email" name="email" maxlength="254" required autocomplete="username"
                           autocapitalize="none" spellcheck="false" placeholder="nama@email.com" value="<?= e((string) ($values['email'] ?? '')) ?>"
                           <?= isset($errors['email']) ? 'aria-invalid="true" aria-describedby="add-email-error"' : '' ?>>
                    <?php if (isset($errors['email'])): ?><p id="add-email-error" class="alumni-admin-error"><?= e($errors['email']) ?></p><?php endif; ?>
                </div>

                <?php if ($isEdit): ?>
                    <div class="alumni-admin-create-field">
                        <label for="edit-account-status">Status akun</label>
                        <select id="edit-account-status" name="user_status">
                            <?php foreach (ADMIN_ALUMNI_ACCOUNT_STATES as $stVal => $stLbl): ?>
                                <option value="<?= e($stVal) ?>"<?= ($accountStatus ?? 'active') === $stVal ? ' selected' : '' ?>><?= e($stLbl) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                <?php endif; ?>

                <div class="alumni-admin-create-field<?= $isEdit ? ' alumni-span-full' : ' alumni-span-2' ?>">
                    <label for="add-password"><?= $isEdit ? 'Kata sandi baru (opsional)' : 'Kata sandi awal' ?><?php if (!$isEdit): ?> <span class="alumni-req-mark" aria-hidden="true">*</span><?php endif; ?></label>
                    <div class="alumni-admin-create-secret is-with-generate">
                        <input id="add-password" type="password" name="password" maxlength="72" <?= $isEdit ? '' : 'minlength="8" required' ?> autocomplete="new-password"
                               placeholder="<?= $isEdit ? 'Kosongkan jika tidak diubah' : 'Minimal 8 karakter' ?>"
                               aria-describedby="add-password-hint<?= isset($errors['password']) ? ' add-password-error' : '' ?>"
                               <?= isset($errors['password']) ? 'aria-invalid="true"' : '' ?>>
                        <button type="button" class="alumni-admin-button alumni-admin-password-generate" data-target="add-password" hidden>Buat Sandi</button>
                        <button type="button" class="alumni-admin-button alumni-admin-password-toggle" aria-controls="add-password"
                                aria-label="Tampilkan kata sandi" aria-pressed="false" hidden>Tampilkan</button>
                    </div>
                    <p id="add-password-hint" class="alumni-admin-create-hint">
                        <?= $isEdit ? 'Isi minimal 8 karakter hanya jika ingin mereset kata sandi alumni.' : 'Minimal 8 karakter. Akun langsung aktif setelah disimpan.' ?>
                    </p>
                    <?php if (isset($errors['password'])): ?><p id="add-password-error" class="alumni-admin-error"><?= e($errors['password']) ?></p><?php endif; ?>
                </div>
            </div>
        </fieldset>

        <div class="alumni-admin-create-actions">
            <a href="<?= e($returnUrl) ?>" class="alumni-admin-link">Batal</a>
            <button class="alumni-admin-button is-primary" type="submit"><?= e($submitLabel) ?></button>
        </div>
    </form>
</section>
