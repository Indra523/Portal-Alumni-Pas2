<?php
$heroDashboard = match (getUserRole()) {
    'admin' => '/admin/dashboard',
    'perusahaan' => '/perusahaan/dashboard',
    default => '/alumni/dashboard',
};
$statisticIcons = [
    'M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2M16 7a4 4 0 1 1-8 0 4 4 0 0 1 8 0Z',
    'M9 7V5a1 1 0 0 1 1-1h4a1 1 0 0 1 1 1v2M3 11l9 3 9-3M10 13h4v3h-4zm-7-6h18v13H3z',
    'M3 20h3v-5H3zm7 0h3V11h-3zm7 0h3V8h-3zM3 11l6-4 4 1 7-5m-4 0h4v4',
];
?>
<section class="portal-home-hero" aria-labelledby="portal-title">
    <div class="portal-home-container">
        <div class="portal-hero-layout">
            <div class="portal-hero-copy">
                <p class="portal-hero-eyebrow">Bersama membangun <span>masa depan</span></p>
                <h1 id="portal-title">Tetap terhubung <span>setelah lulus</span></h1>
                <p class="portal-hero-description">Jalin silaturahmi, berbagi cerita, dan temukan peluang baru bersama alumni SMK Pasundan 2 Bandung.</p>
                <div class="portal-hero-actions">
                    <a class="portal-home-button portal-home-button-primary" href="<?= e(base_url(isLoggedIn() ? $heroDashboard : '/register')) ?>">
                        <span><?= isLoggedIn() ? 'Buka Dashboard' : 'Daftar sebagai Alumni' ?></span>
                        <svg aria-hidden="true" width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 12h15m-6-6 6 6-6 6"/>
                        </svg>
                    </a>
                    <a class="portal-home-button portal-home-button-outline" href="<?= e(base_url('/kiprah-alumni')) ?>">Lihat Kiprah Alumni</a>
                </div>
            </div>
            <?php require __DIR__ . '/homepage_carousel.php'; ?>
        </div>
        <section class="portal-home-stats" aria-labelledby="portal-stats-title">
            <div class="portal-home-stats-intro">
                <svg aria-hidden="true" width="46" height="36" fill="currentColor" viewBox="0 0 48 36">
                    <circle cx="24" cy="11" r="6"/><circle cx="11" cy="6" r="5.3"/><circle cx="37" cy="6" r="5.3"/>
                    <path d="M11 14C5 14 1 17 1 23v2h10a13 13 0 0 1 7-6c-1-3-4-5-7-5zm26 0c-3 0-6 2-7 5a13 13 0 0 1 7 6h10v-2c0-6-4-9-10-9zm-13 7c-7 0-12 4-12 10v2h24v-2c0-6-5-10-12-10z"/>
                </svg>
                <h2 id="portal-stats-title">Portal<br> dalam angka</h2>
                <p>Bersama, lebih terhubung</p>
            </div>
            <dl class="portal-home-stats-list">
                <?php $statisticIndex = 0; ?>
                <?php foreach ($portalSummary as $label => $total): ?>
                    <div class="portal-home-stat">
                        <dt><?= e($label) ?></dt>
                        <dd>
                            <?= str_pad(number_format($total, 0, ',', '.'), 2, '0', STR_PAD_LEFT) ?>
                            <span class="portal-home-stat-icon" aria-hidden="true">
                                <svg width="28" height="28" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.25" d="<?= e($statisticIcons[$statisticIndex++]) ?>"/>
                                </svg>
                            </span>
                        </dd>
                    </div>
                <?php endforeach; ?>
            </dl>
        </section>
    </div>
</section>
