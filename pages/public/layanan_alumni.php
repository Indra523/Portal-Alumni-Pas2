<?php

$viewerRole = getUserRole();
$showActions = $viewerRole === null || $viewerRole === 'alumni';
$alumniServices = require __DIR__ . '/../../config/alumni_services.php';
$serviceUrl = static fn (string $service): string => base_url(
    $viewerRole === 'alumni' ? $alumniServices[$service]['path'] : '/login?layanan=' . rawurlencode($service)
);
$otherServices = [
    [
        'id' => 'profil',
        'title' => 'Profil Saya',
        'description' => 'Perbarui biodata dan status karier, serta atur apakah profil tampil di direktori alumni.',
        'action' => 'Perbarui profil',
        'icon' => 'M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2 M16 7a4 4 0 1 1-8 0 4 4 0 0 1 8 0Z',
    ],
    [
        'id' => 'tracer-study',
        'title' => 'Tracer Study',
        'description' => 'Bagikan kegiatan setelah lulus untuk membantu sekolah mengevaluasi pembelajaran.',
        'action' => 'Buka kuesioner',
        'icon' => 'M8 5H6a2 2 0 0 0-2 2v13a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V7a2 2 0 0 0-2-2h-2 M8 5V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v1a2 2 0 0 1-2 2h-4a2 2 0 0 1-2-2Z M8 14l2.5 2.5L16 11',
    ],
];

require_once __DIR__ . '/../../templates/header.php';
?>

<div class="alumni-services">
    <section class="alumni-services-hero" aria-labelledby="layanan-title">
        <div class="alumni-services-wrap">
            <h1 id="layanan-title">Layanan Alumni</h1>
            <p>Urus dokumen sekolah, perbarui profil, dan isi tracer study dari akun alumni.</p>
        </div>
    </section>

    <div class="alumni-services-wrap alumni-services-content">
        <div class="alumni-services-grid">
            <section class="alumni-services-documents" id="dokumen" aria-labelledby="dokumen-title">
                <span class="alumni-service-icon" aria-hidden="true">
                    <svg width="27" height="27" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.65" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M6 2h8l5 5v14a1 1 0 0 1-1 1H6a1 1 0 0 1-1-1V3a1 1 0 0 1 1-1Z M14 2v6h5M8 13h8m-8 4h6"/>
                    </svg>
                </span>
                <h2 id="dokumen-title">Dokumen Sekolah</h2>
                <p>Ajukan legalisir ijazah atau transkrip, surat keterangan lulus, atau duplikat dokumen. Cek progresnya di riwayat pengajuan.</p>

                <?php if ($showActions): ?>
                    <div class="alumni-service-actions">
                        <a class="alumni-service-button alumni-service-primary" href="<?= e($serviceUrl('dokumen')) ?>">Ajukan dokumen</a>
                        <a class="alumni-service-button alumni-service-secondary" href="<?= e($serviceUrl('riwayat-dokumen')) ?>">Lihat riwayat pengajuan</a>
                    </div>
                <?php endif; ?>

                <details class="alumni-service-requirements">
                    <summary>Lihat persyaratan</summary>
                    <ul>
                        <li>Tentukan jenis dokumen, keperluan, dan jumlah salinan.</li>
                        <li>Jika perlu, siapkan lampiran PDF, JPG, atau PNG. Batas ukuran tertera di formulir.</li>
                    </ul>
                    <p>Riwayat menampilkan status, catatan admin, dan jadwal pengambilan jika tersedia.</p>
                </details>
            </section>

            <div class="alumni-services-secondary">
                <?php foreach ($otherServices as $service): ?>
                    <section class="alumni-services-panel" id="<?= e($service['id']) ?>" aria-labelledby="<?= e($service['id'] . '-title') ?>">
                        <span class="alumni-service-icon" aria-hidden="true">
                            <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round">
                                <path d="<?= e($service['icon']) ?>"/>
                            </svg>
                        </span>
                        <div>
                            <h2 id="<?= e($service['id'] . '-title') ?>"><?= e($service['title']) ?></h2>
                            <p><?= e($service['description']) ?></p>
                            <?php if ($showActions): ?>
                                <a class="alumni-service-link" href="<?= e($serviceUrl($service['id'])) ?>">
                                    <?= e($service['action']) ?>
                                    <svg aria-hidden="true" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                        <path d="M4 12h15m-6-6 6 6-6 6"/>
                                    </svg>
                                </a>
                            <?php endif; ?>
                        </div>
                    </section>
                <?php endforeach; ?>
            </div>
        </div>

        <?php if ($viewerRole === null): ?>
            <p class="alumni-service-account">
                Layanan memerlukan akun alumni aktif.
                <a href="<?= e(base_url('/register')) ?>">Daftar sebagai alumni</a>
            </p>
        <?php elseif (!$showActions): ?>
            <p class="alumni-service-account">Layanan ini tersedia melalui akun alumni.</p>
        <?php endif; ?>
    </div>
</div>

<?php require_once __DIR__ . '/../../templates/footer.php'; ?>
