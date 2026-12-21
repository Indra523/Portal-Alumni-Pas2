<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($registrationTitle) ?> | <?= e($config['app_name']) ?></title>
    <meta name="description" content="<?= e($registrationSubtitle) ?>">
    <link rel="icon" type="image/png" href="<?= e(base_url('/assets/img/logo-smk-pasundan-2.png')) ?>">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&amp;display=swap">
    <link rel="stylesheet" href="<?= e(base_url('/assets/css/register.css?v=2')) ?>">
    <script defer src="<?= e(base_url('/assets/js/register.js?v=1')) ?>"></script>
</head>
<body>
    <header class="registration-header">
        <div class="registration-bar">
            <a class="registration-brand" href="<?= e(base_url('/')) ?>">
                <img src="<?= e(base_url('/assets/img/logo-smk-pasundan-2.png')) ?>" alt="" width="380" height="400">
                <span><strong>Portal Alumni</strong><small>SMK Pasundan 2 Bandung</small></span>
            </a>
            <a class="registration-login" href="<?= e(base_url('/login')) ?>">Masuk <span aria-hidden="true">→</span></a>
        </div>
    </header>

    <main class="registration-layout">
        <header class="registration-intro">
            <a class="registration-back" href="<?= e(base_url($isPartnerRegistration ? '/lowongan' : '/')) ?>">
                <span aria-hidden="true">←</span> <?= $isPartnerRegistration ? 'Kembali ke Karier BKK' : 'Kembali ke Beranda' ?>
            </a>
            <h1><?= e($registrationTitle) ?></h1>
            <p><?= e($registrationSubtitle) ?></p>
        </header>

        <div class="registration-card">
            <?php if ($errors): ?>
                <div class="registration-errors" tabindex="-1" data-registration-errors aria-labelledby="registration-error-title" role="group">
                    <h2 id="registration-error-title">Pendaftaran belum terkirim</h2>
                    <ul>
                        <?php foreach ($errors as $fieldName => $error): ?>
                            <li>
                                <?php if ($fieldName === 'general'): ?>
                                    <?= e($error) ?>
                                <?php else: ?>
                                    <a href="#<?= e($fieldName) ?>"><?= e($error) ?></a>
                                <?php endif; ?>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>

            <form method="post" action="<?= e(base_url($registrationPath)) ?>">
                <?= csrfField() ?>
                <?php foreach ([
                    ($isPartnerRegistration ? 'Data Perusahaan' : 'Data Kelulusan') => $profileFields,
                    'Akun Portal' => $accountFields,
                ] as $legend => $fields): ?>
                    <fieldset>
                        <legend><?= e($legend) ?></legend>
                        <div class="registration-fields">
                            <?php foreach ($fields as $name => $field): ?>
                                <?php
                                $type = $field['type'] ?? 'text';
                                $hasError = isset($errors[$name]);
                                $hint = $field['hint'] ?? '';
                                $helpLink = $name === 'nisn' || $name === 'jurusan';
                                $descriptions = [];
                                if ($hint || $helpLink) {
                                    $descriptions[] = $name . '-hint';
                                }
                                if ($hasError) {
                                    $descriptions[] = $name . '-error';
                                }
                                ?>
                                <div class="registration-field<?= empty($field['wide']) ? '' : ' registration-wide' ?>">
                                    <label for="<?= e($name) ?>">
                                        <?= e($field['label']) ?>
                                        <?php if (!empty($field['optional'])): ?><span>(opsional)</span><?php endif; ?>
                                    </label>
                                    <?php if (isset($field['options'])): ?>
                                        <select id="<?= e($name) ?>" name="<?= e($name) ?>" required
                                                <?= $hasError ? 'aria-invalid="true"' : '' ?>
                                                <?php if ($descriptions): ?>aria-describedby="<?= e(implode(' ', $descriptions)) ?>"<?php endif; ?>>
                                            <option value="">Pilih <?= e(strtolower($field['label'])) ?></option>
                                            <?php foreach ($field['options'] as $option): ?>
                                                <option value="<?= e($option) ?>" <?= ($values[$name] ?? '') === $option ? 'selected' : '' ?>><?= e($option) ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    <?php else: ?>
                                        <div class="registration-input<?= $type === 'password' ? ' registration-password' : '' ?>">
                                            <input id="<?= e($name) ?>" name="<?= e($name) ?>" type="<?= e($type) ?>"
                                                   maxlength="<?= $field['max'] ?>"
                                                   <?= empty($field['optional']) ? 'required' : '' ?>
                                                   <?= $hasError ? 'aria-invalid="true"' : '' ?>
                                                   <?php if ($type === 'password'): ?>minlength="8"<?php else: ?>value="<?= e($values[$name] ?? '') ?>"<?php endif; ?>
                                                   <?php if (isset($field['autocomplete'])): ?>autocomplete="<?= e($field['autocomplete']) ?>"<?php endif; ?>
                                                   <?php if (isset($field['inputmode'])): ?>inputmode="<?= e($field['inputmode']) ?>"<?php endif; ?>
                                                   <?php if (isset($field['pattern'])): ?>pattern="<?= e($field['pattern']) ?>"<?php endif; ?>
                                                   <?php if ($descriptions): ?>aria-describedby="<?= e(implode(' ', $descriptions)) ?>"<?php endif; ?>>
                                            <?php if ($type === 'password'): ?>
                                                <button class="registration-password-toggle" type="button" aria-controls="password"
                                                        aria-label="Tampilkan kata sandi" aria-pressed="false" hidden>Tampilkan</button>
                                            <?php endif; ?>
                                        </div>
                                    <?php endif; ?>
                                    <?php if ($hint || $helpLink): ?>
                                        <div class="registration-hint" id="<?= e($name) ?>-hint">
                                            <?php if ($hint): ?><p><?= e($hint) ?></p><?php endif; ?>
                                            <?php if ($helpLink): ?>
                                                <a href="<?= e(base_url('/tentang#about-contact-title')) ?>"><?= $name === 'nisn'
                                                    ? 'Lupa NISN? Hubungi sekolah'
                                                    : 'Jurusan belum tersedia? Hubungi sekolah' ?></a>
                                            <?php endif; ?>
                                        </div>
                                    <?php endif; ?>
                                    <?php if ($hasError): ?>
                                        <p class="registration-field-error" id="<?= e($name) ?>-error"><?= e($errors[$name]) ?></p>
                                    <?php endif; ?>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </fieldset>
                <?php endforeach; ?>
                <button class="registration-submit" type="submit">Kirim Pendaftaran</button>
            </form>
        </div>

        <aside class="registration-guide" aria-labelledby="registration-guide-title">
            <h2 id="registration-guide-title">Setelah mendaftar</h2>
            <ol>
                <?php if ($isPartnerRegistration): ?>
                    <li>Tim sekolah memeriksa data perusahaan dan kontak penanggung jawab.</li>
                    <li>Setelah akun disetujui, masuk untuk mengajukan lowongan melalui BKK.</li>
                <?php else: ?>
                    <li>Admin sekolah mencocokkan data pendaftaran dengan data kelulusan.</li>
                    <li>Setelah akun disetujui, masuk untuk mengakses layanan alumni dan melamar lowongan.</li>
                <?php endif; ?>
            </ol>
            <img class="registration-photo" src="<?= e(base_url($isPartnerRegistration
                ? '/assets/img/carousel/carou3.webp'
                : '/assets/img/carousel/carou1.webp')) ?>"
                 alt="<?= $isPartnerRegistration ? 'Siswa dan guru di laboratorium komputer sekolah' : 'Siswa mengikuti kegiatan di halaman sekolah' ?>"
                 width="<?= $isPartnerRegistration ? 1024 : 1280 ?>" height="<?= $isPartnerRegistration ? 454 : 960 ?>" decoding="async">
        </aside>
    </main>
</body>
</html>
