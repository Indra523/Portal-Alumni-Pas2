<?php

require_once __DIR__ . '/../../lib/portal_about.php';

$preview = filter_input(INPUT_GET, 'preview') === '1' && getUserRole() === 'admin';
if ($preview) {
    header('Cache-Control: private, no-store');
    header('X-Robots-Tag: noindex, nofollow');
}

$about = portalAboutContent($config, $preview);
$aboutFooterContent = $about;
$contact = portalAboutContact($about);
$photo = portalAboutPhotoUrl($about, $preview);
$pageTitle = $about['heading'];
require_once __DIR__ . '/../../templates/header.php';
?>
<div class="about-page">
    <?php if ($preview): ?>
        <div class="about-preview">
            <div class="about-wrap">
                <span>Pratinjau draf</span>
                <a href="<?= e(base_url('/admin/tentang')) ?>">Kembali ke editor</a>
            </div>
        </div>
    <?php endif; ?>

    <section class="about-hero" aria-labelledby="about-title">
        <div class="about-wrap about-hero-grid">
            <div>
                <p class="about-school">SMK Pasundan 2 Bandung</p>
                <h1 id="about-title"><?= e($about['heading']) ?></h1>
                <p class="about-intro"><?= e($about['intro']) ?></p>
                <a class="about-primary" href="<?= e(base_url('/layanan-alumni')) ?>">Jelajahi Layanan Alumni <span aria-hidden="true">→</span></a>
            </div>
            <img class="about-hero-photo" src="<?= e($photo) ?>" alt="<?= e($about['photo_alt']) ?>"
                 width="1280" height="960" fetchpriority="high">
        </div>
    </section>

    <div class="about-wrap about-content">
        <div class="about-story">
            <section aria-labelledby="about-profile">
                <h2 id="about-profile">Profil Sekolah</h2>
                <?php foreach (preg_split('/\R\s*\R/u', $about['school_profile']) as $paragraph): ?>
                    <p><?= e($paragraph) ?></p>
                <?php endforeach; ?>
            </section>

            <section aria-labelledby="about-purpose">
                <h2 id="about-purpose">Tujuan Portal</h2>
                <?php foreach (preg_split('/\R\s*\R/u', $about['purpose']) as $paragraph): ?>
                    <p><?= e($paragraph) ?></p>
                <?php endforeach; ?>
            </section>
        </div>

        <section class="about-contact" aria-labelledby="about-contact-title">
            <h2 id="about-contact-title">Kontak Sekolah</h2>
            <address>
                <dl>
                    <div>
                        <dt>Alamat</dt>
                        <dd><?= e($contact['address']) ?></dd>
                    </div>
                    <div>
                        <dt>Telepon</dt>
                        <dd><a href="<?= e($contact['tel']) ?>"><?= e($contact['phone']) ?></a></dd>
                    </div>
                    <div>
                        <dt>Email</dt>
                        <dd><a href="<?= e($contact['mailto']) ?>"><?= e($contact['email']) ?></a></dd>
                    </div>
                </dl>
            </address>
            <div class="about-contact-links">
                <a href="<?= e($contact['map']) ?>">Petunjuk arah <span aria-hidden="true">↗</span></a>
                <?php if ($contact['website'] !== ''): ?>
                    <a href="<?= e($contact['website']) ?>">Situs sekolah <span aria-hidden="true">↗</span></a>
                <?php endif; ?>
            </div>
        </section>
    </div>
</div>
<?php require_once __DIR__ . '/../../templates/footer.php'; ?>
