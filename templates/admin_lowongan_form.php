<?php
/**
 * Shared Full-Page Job Vacancy Form (Create & Edit)
 * Expects: $formMode ('create'|'edit'), $actionUrl, $returnUrl, $values, $errors, $companies, $jobStatus (edit)
 */
$isEdit = ($formMode ?? 'create') === 'edit';
$formTitle = $isEdit ? 'Edit Lowongan Kerja' : 'Formulir Tambah Lowongan Kerja';
$formSubtitle = $isEdit
    ? 'Perbarui detail posisi, kualifikasi, jadwal penutupan, dan status publikasi lowongan.'
    : 'Buat lowongan pekerjaan baru mewakili sekolah (BKK) atau mitra perusahaan rekanan.';
$submitLabel = $isEdit ? 'Simpan Perubahan' : 'Posting Lowongan';
?>
<section class="alumni-admin-list alumni-admin-create alumni-admin-fullform" aria-labelledby="job-form-title">
    <div class="alumni-admin-intro">
        <div>
            <h2 id="job-form-title"><?= e($formTitle) ?></h2>
            <p><?= e($formSubtitle) ?></p>
        </div>
        <?php if ($isEdit && !empty($publicUrl)): ?>
            <div class="alumni-admin-actions">
                <a class="alumni-admin-button" href="<?= e($publicUrl) ?>" target="_blank" rel="noopener noreferrer">Pratinjau Publik ↗</a>
            </div>
        <?php endif; ?>
    </div>

    <form method="post" action="<?= e($actionUrl) ?>" enctype="multipart/form-data" class="alumni-admin-create-form">
        <?= csrfField() ?>
        <?php if ($errors): ?>
            <p class="alumni-admin-create-error" tabindex="-1" role="alert"><?= e($errors['general'] ?? 'Periksa kembali kolom yang ditandai merah.') ?></p>
        <?php endif; ?>

        <!-- 1. Penerbit & Informasi Utama -->
        <fieldset>
            <legend>1. Penerbit &amp; Informasi Utama <span class="alumni-legend-tag is-required">Wajib</span></legend>
            <div class="alumni-admin-create-fields is-wide-grid">
                <div class="alumni-admin-create-field alumni-span-full">
                    <label for="job-company">Penerbit lowongan</label>
                    <select id="job-company" name="perusahaan_id">
                        <option value="">BKK SMK Pasundan 2 Bandung (Hubungan Industri)</option>
                        <?php foreach ($companies as $comp): ?>
                            <option value="<?= (int) $comp['id'] ?>" <?= (string) ($values['perusahaan_id'] ?? '') === (string) $comp['id'] ? 'selected' : '' ?>>
                                <?= e((string) $comp['nama_perusahaan']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="alumni-admin-create-field alumni-span-2">
                    <label for="job-title">Judul lowongan <span class="alumni-req-mark" aria-hidden="true">*</span></label>
                    <input id="job-title" type="text" name="judul" maxlength="255" required
                           placeholder="Contoh: Teknisi Jaringan Fiber Optik" value="<?= e((string) ($values['judul'] ?? '')) ?>"
                           <?= isset($errors['judul']) ? 'aria-invalid="true" aria-describedby="job-title-error"' : '' ?>>
                    <?php if (isset($errors['judul'])): ?><p id="job-title-error" class="alumni-admin-error"><?= e($errors['judul']) ?></p><?php endif; ?>
                </div>

                <div class="alumni-admin-create-field">
                    <label for="job-position">Posisi / jabatan <span class="alumni-req-mark" aria-hidden="true">*</span></label>
                    <input id="job-position" type="text" name="posisi" maxlength="100" required
                           placeholder="Contoh: Field Technician" value="<?= e((string) ($values['posisi'] ?? '')) ?>"
                           <?= isset($errors['posisi']) ? 'aria-invalid="true" aria-describedby="job-position-error"' : '' ?>>
                    <?php if (isset($errors['posisi'])): ?><p id="job-position-error" class="alumni-admin-error"><?= e($errors['posisi']) ?></p><?php endif; ?>
                </div>

                <div class="alumni-admin-create-field">
                    <label for="job-type">Tipe kerja <span class="alumni-req-mark" aria-hidden="true">*</span></label>
                    <select id="job-type" name="tipe_kerja" required <?= isset($errors['tipe_kerja']) ? 'aria-invalid="true" aria-describedby="job-type-error"' : '' ?>>
                        <option value="">Pilih tipe kerja</option>
                        <?php foreach (ADMIN_JOB_TYPES as $tVal => $tLabel): ?>
                            <option value="<?= e($tVal) ?>" <?= ($values['tipe_kerja'] ?? '') === $tVal ? 'selected' : '' ?>><?= e($tLabel) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <?php if (isset($errors['tipe_kerja'])): ?><p id="job-type-error" class="alumni-admin-error"><?= e($errors['tipe_kerja']) ?></p><?php endif; ?>
                </div>

                <div class="alumni-admin-create-field alumni-span-2">
                    <label for="job-location">Lokasi penempatan <span class="alumni-req-mark" aria-hidden="true">*</span></label>
                    <input id="job-location" type="text" name="lokasi" maxlength="100" required
                           placeholder="Contoh: Kota Bandung / Cimahi" value="<?= e((string) ($values['lokasi'] ?? '')) ?>"
                           <?= isset($errors['lokasi']) ? 'aria-invalid="true" aria-describedby="job-location-error"' : '' ?>>
                    <?php if (isset($errors['lokasi'])): ?><p id="job-location-error" class="alumni-admin-error"><?= e($errors['lokasi']) ?></p><?php endif; ?>
                </div>
            </div>
        </fieldset>

        <!-- 2. Jadwal & Kompensasi -->
        <fieldset>
            <legend>2. Batas Lamar &amp; Kisaran Gaji <span class="alumni-legend-tag is-optional">Opsional</span></legend>
            <div class="alumni-admin-create-fields is-wide-grid">
                <div class="alumni-admin-create-field">
                    <label for="job-deadline">Batas akhir lamaran (Deadline)</label>
                    <input id="job-deadline" type="date" name="deadline" value="<?= e((string) ($values['deadline'] ?? '')) ?>"
                           <?= !$isEdit ? 'min="' . date('Y-m-d') . '"' : '' ?>
                           <?= isset($errors['deadline']) ? 'aria-invalid="true" aria-describedby="job-deadline-error"' : '' ?>>
                    <p class="alumni-admin-create-hint">Kosongkan bila lowongan dibuka tanpa batas tanggal tetap.</p>
                    <?php if (isset($errors['deadline'])): ?><p id="job-deadline-error" class="alumni-admin-error"><?= e($errors['deadline']) ?></p><?php endif; ?>
                </div>

                <div class="alumni-admin-create-field">
                    <label for="job-salary-min">Gaji minimum (Rp)</label>
                    <input id="job-salary-min" type="text" name="gaji_min" inputmode="numeric" pattern="[0-9]*"
                           placeholder="Contoh: 3500000" value="<?= e((string) ($values['gaji_min'] ?? '')) ?>"
                           <?= isset($errors['gaji_min']) ? 'aria-invalid="true" aria-describedby="job-salary-min-error"' : '' ?>>
                    <?php if (isset($errors['gaji_min'])): ?><p id="job-salary-min-error" class="alumni-admin-error"><?= e($errors['gaji_min']) ?></p><?php endif; ?>
                </div>

                <div class="alumni-admin-create-field">
                    <label for="job-salary-max">Gaji maksimum (Rp)</label>
                    <input id="job-salary-max" type="text" name="gaji_max" inputmode="numeric" pattern="[0-9]*"
                           placeholder="Contoh: 5500000" value="<?= e((string) ($values['gaji_max'] ?? '')) ?>"
                           <?= isset($errors['gaji_max']) ? 'aria-invalid="true" aria-describedby="job-salary-max-error"' : '' ?>>
                    <?php if (isset($errors['gaji_max'])): ?><p id="job-salary-max-error" class="alumni-admin-error"><?= e($errors['gaji_max']) ?></p><?php endif; ?>
                </div>
            </div>
        </fieldset>

        <!-- 3. Detail Pekerjaan -->
        <fieldset>
            <legend>3. Deskripsi, Kualifikasi &amp; Benefit <span class="alumni-legend-tag is-required">Deskripsi Wajib</span></legend>
            <div class="alumni-admin-create-fields is-wide-grid">
                <div class="alumni-admin-create-field alumni-span-full">
                    <label for="job-desc">Deskripsi pekerjaan <span class="alumni-req-mark" aria-hidden="true">*</span></label>
                    <textarea id="job-desc" name="deskripsi" rows="5" required
                              placeholder="Jelaskan tugas, tanggung jawab harian, dan gambaran kerja..."
                              <?= isset($errors['deskripsi']) ? 'aria-invalid="true" aria-describedby="job-desc-error"' : '' ?>><?= e((string) ($values['deskripsi'] ?? '')) ?></textarea>
                    <?php if (isset($errors['deskripsi'])): ?><p id="job-desc-error" class="alumni-admin-error"><?= e($errors['deskripsi']) ?></p><?php endif; ?>
                </div>

                <div class="alumni-admin-create-field alumni-span-2">
                    <label for="job-req">Persyaratan pelamar</label>
                    <textarea id="job-req" name="requirements" rows="4"
                              placeholder="- Lulusan SMK semua jurusan / jurusan terkait&#10;- Disiplin dan mampu bekerja tim"><?= e((string) ($values['requirements'] ?? '')) ?></textarea>
                    <p class="alumni-admin-create-hint">Pisahkan poin persyaratan dengan baris baru.</p>
                </div>

                <div class="alumni-admin-create-field">
                    <label for="job-benefit">Benefit &amp; fasilitas</label>
                    <textarea id="job-benefit" name="benefit" rows="4"
                              placeholder="- BPJS Kesehatan &amp; Ketenagakerjaan&#10;- Uang transport / makan"><?= e((string) ($values['benefit'] ?? '')) ?></textarea>
                </div>

                <div class="alumni-admin-create-field alumni-span-full">
                    <label for="add-photo">Gambar / poster lowongan (opsional)</label>
                    <div class="alumni-photo-upload">
                        <div class="alumni-photo-preview" id="add-photo-preview" aria-hidden="true">
                            <?php if (!empty($currentPosterUrl)): ?>
                                <img src="<?= e($currentPosterUrl) ?>" alt="">
                            <?php else: ?>
                                <span>Foto</span>
                            <?php endif; ?>
                        </div>
                        <div class="alumni-photo-input-col">
                            <input id="add-photo" type="file" name="gambar" accept="image/jpeg,image/png,image/webp"
                                   aria-describedby="add-photo-hint<?= isset($errors['gambar']) ? ' add-photo-error' : '' ?>"
                                   <?= isset($errors['gambar']) ? 'aria-invalid="true"' : '' ?>>
                            <p id="add-photo-hint" class="alumni-admin-create-hint">Format JPG, PNG, atau WEBP maksimal 2 MB. Jika dikosongkan, kartu lowongan menampilkan logo perusahaan atau logo BKK sekolah.<?= $isEdit && !empty($currentPosterUrl) ? ' Biarkan kosong jika tidak ingin mengganti gambar.' : '' ?></p>
                            <?php if ($isEdit && !empty($currentPosterUrl)): ?>
                                <label style="display:inline-flex;align-items:center;gap:.45rem;margin-top:.35rem;font-size:.82rem;color:#b91c1c;font-weight:600;cursor:pointer;">
                                    <input type="checkbox" name="hapus_gambar" value="1">
                                    Hapus gambar lowongan saat ini
                                </label>
                            <?php endif; ?>
                            <?php if (isset($errors['gambar'])): ?><p id="add-photo-error" class="alumni-admin-error"><?= e($errors['gambar']) ?></p><?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </fieldset>

        <!-- 4. Status Publikasi -->
        <?php $isPublished = ($jobStatus ?? 'active') === 'active'; ?>
        <fieldset>
            <legend>4. Status Publikasi <span class="alumni-legend-tag is-optional">Visibilitas</span></legend>
            <div class="alumni-publish-switch-card">
                <div class="alumni-publish-switch-copy">
                    <label for="job-status-switch" class="alumni-publish-switch-title">Publikasikan lowongan sekarang</label>
                    <p id="job-status-hint" class="alumni-admin-create-hint">
                        <?= $isPublished ? 'Lowongan langsung tampil di portal publik dan dapat dilamar alumni.' : 'Lowongan disimpan dalam kondisi ditutup dan belum menerima pelamar.' ?>
                    </p>
                </div>
                <label class="alumni-switch-control" for="job-status-switch">
                    <input type="hidden" name="status" value="closed">
                    <input id="job-status-switch" class="alumni-switch-input" type="checkbox" switch role="switch"
                           name="status" value="active" aria-describedby="job-status-hint" <?= $isPublished ? 'checked' : '' ?>>
                    <span class="alumni-switch-state" data-state="<?= $isPublished ? 'active' : 'closed' ?>">
                        <?= $isPublished ? 'Aktif / Buka' : 'Ditutup' ?>
                    </span>
                </label>
            </div>
        </fieldset>

        <div class="alumni-admin-create-actions">
            <a href="<?= e($returnUrl) ?>" class="alumni-admin-link">Batal</a>
            <button class="alumni-admin-button is-primary" type="submit"><?= e($submitLabel) ?></button>
        </div>
    </form>
</section>
<script>
(() => {
    const sw = document.getElementById('job-status-switch');
    const label = document.querySelector('.alumni-switch-state');
    const hint = document.getElementById('job-status-hint');
    if (!sw || !label || !hint) return;
    sw.addEventListener('change', () => {
        const active = sw.checked;
        label.dataset.state = active ? 'active' : 'closed';
        label.textContent = active ? 'Aktif / Buka' : 'Ditutup';
        hint.textContent = active
            ? 'Lowongan langsung tampil di portal publik dan dapat dilamar alumni.'
            : 'Lowongan disimpan dalam kondisi ditutup dan belum menerima pelamar.';
    });
})();
</script>
