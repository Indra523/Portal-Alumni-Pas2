<?php
/**
 * Shared Full-Page Company Partner Form (Create & Edit)
 * Expects: $formMode ('create'|'edit'), $actionUrl, $returnUrl, $values,
 *          $errors, $currentLogoUrl (nullable), $accountStatus (for edit)
 */
$isEdit = ($formMode ?? 'create') === 'edit';
$formTitle = $isEdit ? 'Edit Data Mitra Perusahaan' : 'Formulir Tambah Mitra Perusahaan';
$formSubtitle = $isEdit
    ? 'Perbarui profil perusahaan, kontak PIC, dan pengaturan akun mitra dalam satu halaman.'
    : 'Kolom bertanda * wajib diisi; kolom opsional dapat dilengkapi nanti oleh mitra perusahaan.';
$submitLabel = $isEdit ? 'Simpan Perubahan' : 'Simpan & Buat Akun Mitra';
?>
<section class="alumni-admin-list alumni-admin-create alumni-admin-fullform" aria-labelledby="partner-form-title">
    <div class="alumni-admin-intro">
        <div>
            <h2 id="partner-form-title"><?= e($formTitle) ?></h2>
            <p><?= e($formSubtitle) ?></p>
        </div>
        <?php if ($isEdit && !empty($detailUrl)): ?>
            <div class="alumni-admin-actions">
                <a class="alumni-admin-button" href="<?= e($detailUrl) ?>">Lihat Profil Mitra</a>
            </div>
        <?php endif; ?>
    </div>

    <form method="post" action="<?= e($actionUrl) ?>" enctype="multipart/form-data" class="alumni-admin-create-form">
        <?= csrfField() ?>
        <?php if ($errors): ?>
            <p class="alumni-admin-create-error" tabindex="-1" role="alert"><?= e($errors['general'] ?? 'Periksa kembali kolom yang ditandai merah.') ?></p>
        <?php endif; ?>

        <!-- 1. Identitas Usaha (Wajib) -->
        <fieldset>
            <legend>1. Identitas Perusahaan <span class="alumni-legend-tag is-required">Wajib</span></legend>
            <div class="alumni-admin-create-fields is-wide-grid">
                <div class="alumni-admin-create-field alumni-span-2">
                    <label for="partner-name">Nama perusahaan <span class="alumni-req-mark" aria-hidden="true">*</span></label>
                    <input id="partner-name" type="text" name="nama_perusahaan" maxlength="255" required autocomplete="organization"
                           placeholder="Contoh: PT Teknologi Nusantara" value="<?= e((string) ($values['nama_perusahaan'] ?? '')) ?>"
                           <?= isset($errors['nama_perusahaan']) ? 'aria-invalid="true" aria-describedby="partner-name-error"' : '' ?>>
                    <?php if (isset($errors['nama_perusahaan'])): ?><p id="partner-name-error" class="alumni-admin-error"><?= e($errors['nama_perusahaan']) ?></p><?php endif; ?>
                </div>

                <div class="alumni-admin-create-field">
                    <label for="partner-sector">Bidang usaha / sektor <span class="alumni-req-mark" aria-hidden="true">*</span></label>
                    <input id="partner-sector" type="text" name="bidang_usaha" maxlength="100" required
                           placeholder="Contoh: Manufaktur, TI, Otomotif" value="<?= e((string) ($values['bidang_usaha'] ?? '')) ?>"
                           <?= isset($errors['bidang_usaha']) ? 'aria-invalid="true" aria-describedby="partner-sector-error"' : '' ?>>
                    <?php if (isset($errors['bidang_usaha'])): ?><p id="partner-sector-error" class="alumni-admin-error"><?= e($errors['bidang_usaha']) ?></p><?php endif; ?>
                </div>
            </div>
        </fieldset>

        <!-- 2. Logo, Profil & Kontak PIC (Opsional) -->
        <fieldset>
            <legend>2. Logo, Profil &amp; Kontak PIC <span class="alumni-legend-tag is-optional">Opsional</span></legend>
            <div class="alumni-admin-create-fields is-wide-grid">
                <div class="alumni-admin-create-field alumni-span-full">
                    <label for="add-photo">Logo perusahaan</label>
                    <div class="alumni-photo-upload">
                        <div class="alumni-photo-preview" id="add-photo-preview" aria-hidden="true">
                            <?php if (!empty($currentLogoUrl)): ?>
                                <img src="<?= e($currentLogoUrl) ?>" alt="">
                            <?php else: ?>
                                <span>Logo</span>
                            <?php endif; ?>
                        </div>
                        <div class="alumni-photo-input-col">
                            <input id="add-photo" type="file" name="logo" accept="image/jpeg,image/png,image/webp"
                                   aria-describedby="add-photo-hint<?= isset($errors['logo']) ? ' add-photo-error' : '' ?>"
                                   <?= isset($errors['logo']) ? 'aria-invalid="true"' : '' ?>>
                            <p id="add-photo-hint" class="alumni-admin-create-hint">Format JPG, PNG, atau WEBP maksimal 2 MB.<?= $isEdit && !empty($currentLogoUrl) ? ' Biarkan kosong jika tidak ingin mengganti logo.' : '' ?></p>
                            <?php if (isset($errors['logo'])): ?><p id="add-photo-error" class="alumni-admin-error"><?= e($errors['logo']) ?></p><?php endif; ?>
                        </div>
                    </div>
                </div>

                <div class="alumni-admin-create-field">
                    <label for="partner-pic">Contact person (HRD / PIC)</label>
                    <input id="partner-pic" type="text" name="contact_person" maxlength="100" placeholder="Nama penanggung jawab"
                           value="<?= e((string) ($values['contact_person'] ?? '')) ?>"
                           <?= isset($errors['contact_person']) ? 'aria-invalid="true" aria-describedby="partner-pic-error"' : '' ?>>
                    <?php if (isset($errors['contact_person'])): ?><p id="partner-pic-error" class="alumni-admin-error"><?= e($errors['contact_person']) ?></p><?php endif; ?>
                </div>

                <div class="alumni-admin-create-field">
                    <label for="partner-phone">Nomor telepon kantor / PIC</label>
                    <input id="partner-phone" type="tel" name="no_telp" maxlength="20" autocomplete="tel" placeholder="Contoh: 022-6034059 / 0812..."
                           value="<?= e((string) ($values['no_telp'] ?? '')) ?>"
                           <?= isset($errors['no_telp']) ? 'aria-invalid="true" aria-describedby="partner-phone-error"' : '' ?>>
                    <?php if (isset($errors['no_telp'])): ?><p id="partner-phone-error" class="alumni-admin-error"><?= e($errors['no_telp']) ?></p><?php endif; ?>
                </div>

                <div class="alumni-admin-create-field">
                    <label for="partner-company-email">Email resmi perusahaan</label>
                    <input id="partner-company-email" type="email" name="company_email" maxlength="254" placeholder="hrd@perusahaan.co.id"
                           value="<?= e((string) ($values['company_email'] ?? '')) ?>"
                           <?= isset($errors['company_email']) ? 'aria-invalid="true" aria-describedby="partner-company-email-error"' : '' ?>>
                    <?php if (isset($errors['company_email'])): ?><p id="partner-company-email-error" class="alumni-admin-error"><?= e($errors['company_email']) ?></p><?php endif; ?>
                </div>

                <div class="alumni-admin-create-field alumni-span-full">
                    <label for="partner-website">Website perusahaan</label>
                    <input id="partner-website" type="url" name="website" maxlength="255" placeholder="https://perusahaan.co.id"
                           value="<?= e((string) ($values['website'] ?? '')) ?>"
                           <?= isset($errors['website']) ? 'aria-invalid="true" aria-describedby="partner-website-error"' : '' ?>>
                    <?php if (isset($errors['website'])): ?><p id="partner-website-error" class="alumni-admin-error"><?= e($errors['website']) ?></p><?php endif; ?>
                </div>

                <div class="alumni-admin-create-field alumni-span-full">
                    <label for="partner-address">Alamat kantor pusat / lokasi</label>
                    <textarea id="partner-address" name="alamat" rows="2" maxlength="2000" autocomplete="street-address"
                              placeholder="Alamat lengkap perusahaan..."><?= e((string) ($values['alamat'] ?? '')) ?></textarea>
                    <?php if (isset($errors['alamat'])): ?><p class="alumni-admin-error"><?= e($errors['alamat']) ?></p><?php endif; ?>
                </div>

                <div class="alumni-admin-create-field alumni-span-full">
                    <label for="partner-desc">Deskripsi profil perusahaan</label>
                    <textarea id="partner-desc" name="deskripsi" rows="3" maxlength="5000"
                              placeholder="Profil singkat mengenai lini bisnis atau kebutuhan rekrutmen mitra BKK..."><?= e((string) ($values['deskripsi'] ?? '')) ?></textarea>
                    <?php if (isset($errors['deskripsi'])): ?><p class="alumni-admin-error"><?= e($errors['deskripsi']) ?></p><?php endif; ?>
                </div>
            </div>
        </fieldset>

        <!-- 3. Akun Login Mitra (Bagian Akhir) -->
        <fieldset>
            <legend>3. Akun Login Mitra <span class="alumni-legend-tag is-required"><?= $isEdit ? 'Akses Akun' : 'Wajib' ?></span></legend>
            <div class="alumni-admin-create-fields is-wide-grid">
                <div class="alumni-admin-create-field<?= $isEdit ? ' alumni-span-2' : '' ?>">
                    <label for="add-email">Alamat email login <span class="alumni-req-mark" aria-hidden="true">*</span></label>
                    <input id="add-email" type="email" name="email" maxlength="254" required autocomplete="username"
                           autocapitalize="none" spellcheck="false" placeholder="akun@perusahaan.co.id"
                           value="<?= e((string) ($values['email'] ?? '')) ?>"
                           <?= isset($errors['email']) ? 'aria-invalid="true" aria-describedby="add-email-error"' : '' ?>>
                    <?php if (isset($errors['email'])): ?><p id="add-email-error" class="alumni-admin-error"><?= e($errors['email']) ?></p><?php endif; ?>
                </div>

                <?php if ($isEdit): ?>
                    <div class="alumni-admin-create-field">
                        <label for="edit-account-status">Status akun</label>
                        <select id="edit-account-status" name="user_status">
                            <?php foreach (ADMIN_COMPANY_STATES as $stVal => $stLbl): ?>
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
                        <?= $isEdit ? 'Isi minimal 8 karakter hanya jika ingin mereset kata sandi mitra.' : 'Minimal 8 karakter. Akun langsung aktif setelah disimpan.' ?>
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
