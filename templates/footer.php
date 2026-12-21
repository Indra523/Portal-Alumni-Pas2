<?php if (empty($isDashboardLayout)): ?>
<?php
$config = require __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../lib/portal_about.php';
$footerContact = portalAboutContact($aboutFooterContent ?? portalAboutContent($config));
?>
<?php endif; ?>
    </main>

<?php if (empty($isDashboardLayout)): ?>
    <footer class="portal-footer<?= empty($isPortalHome) ? ' portal-footer-spaced' : '' ?>">
        <div class="portal-footer-inner">
            <div class="portal-footer-grid">
                <div class="portal-footer-identity">
                    <a class="portal-footer-brand" href="<?= e(base_url('/')) ?>">
                        <img src="<?= e(base_url('/assets/img/logo-smk-pasundan-2.png')) ?>" alt=""
                             width="380" height="400" loading="lazy" decoding="async">
                        <span>
                            <strong><?= e($config['app_short']) ?></strong>
                            <span>SMK Pasundan 2 Bandung</span>
                        </span>
                    </a>
                    <p>Temukan teman seangkatan, peluang kerja dari BKK, dan layanan sekolah setelah lulus.</p>
                </div>

                <nav aria-labelledby="footer-explore">
                    <h2 id="footer-explore">Jelajahi Portal</h2>
                    <ul role="list">
                        <li><a href="<?= e(base_url('/alumni')) ?>">Jejaring Alumni</a></li>
                        <li><a href="<?= e(base_url('/kiprah-alumni')) ?>">Kiprah Alumni</a></li>
                        <li><a href="<?= e(base_url('/lowongan')) ?>">Karier BKK</a></li>
                        <li><a href="<?= e(base_url('/daftar-mitra')) ?>">Daftar Mitra BKK</a></li>
                        <li><a href="<?= e(base_url('/berita')) ?>">Berita Sekolah</a></li>
                        <li><a href="<?= e(base_url('/tentang')) ?>">Tentang Sekolah</a></li>
                    </ul>
                </nav>

                <nav aria-labelledby="footer-services">
                    <h2 id="footer-services">Layanan Alumni</h2>
                    <ul role="list">
                        <li><a href="<?= e(base_url('/register')) ?>">Daftar Alumni</a></li>
                        <li><a href="<?= e(base_url('/login')) ?>">Masuk ke Portal</a></li>
                        <li><a href="<?= e(base_url('/alumni/tracer-study')) ?>">Tracer Study</a></li>
                        <li><a href="<?= e(base_url('/alumni/dokumen')) ?>">Pengajuan Dokumen</a></li>
                    </ul>
                </nav>

                <div class="portal-footer-contact">
                    <h2>Kontak Sekolah</h2>
                    <address>
                        <p><?= e($footerContact['address']) ?></p>
                        <ul role="list">
                            <li><a href="<?= e($footerContact['tel']) ?>"><?= e($footerContact['phone']) ?></a></li>
                            <li><a href="<?= e($footerContact['mailto']) ?>"><?= e($footerContact['email']) ?></a></li>
                        </ul>
                    </address>
                    <a class="portal-footer-map" href="<?= e($footerContact['map']) ?>">
                        <svg aria-hidden="true" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M20 10c0 5-8 11-8 11s-8-6-8-11a8 8 0 1 1 16 0Z"/>
                            <circle cx="12" cy="10" r="2.5"/>
                        </svg>
                        Lihat di Google Maps
                    </a>
                </div>
            </div>

            <p class="portal-footer-copyright">&copy; <?= date('Y') ?> <?= e($config['app_name']) ?>.</p>
        </div>
    </footer>

    <!-- Back to Top Button -->
    <button id="backToTop" onclick="window.scrollTo({top: 0, behavior: 'smooth'})"
            class="fixed bottom-6 right-6 w-11 h-11 bg-gradient-to-tr from-primary-700 to-primary-500 hover:from-primary-600 hover:to-primary-400 text-white rounded-full shadow-lg shadow-primary-500/30 flex items-center justify-center transition-all duration-300 opacity-0 translate-y-4 z-40 hover:scale-110"
            aria-label="Kembali ke atas">
        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 10l7-7m0 0l7 7m-7-7v18"/>
        </svg>
    </button>
<?php endif; ?>

    <!-- Custom JS -->
    <script src="<?= base_url('/assets/js/app.js') ?>"></script>
</body>
</html>
