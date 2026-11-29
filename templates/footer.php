<?php
/**
 * =====================================================
 * FOOTER TEMPLATE
 * Portal Alumni SMK Pasundan 2 Bandung
 * =====================================================
 */

$config = require __DIR__ . '/../config/config.php';
?>
    </main>

    <!-- Modern Dark Footer -->
    <footer class="bg-slate-950 text-slate-400 border-t border-slate-800/80 relative<?= empty($isPortalHome) ? ' mt-20' : '' ?>">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-16">
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-10">

                <!-- School Brand & Identity -->
                <div class="lg:col-span-1 space-y-4">
                    <div class="flex items-center gap-3">
                        <div class="w-10 h-10 bg-gradient-to-tr from-primary-600 to-primary-500 rounded-xl flex items-center justify-center shadow-md shadow-primary-500/20">
                            <svg class="w-5 h-5 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"/>
                            </svg>
                        </div>
                        <div>
                            <div class="text-base font-extrabold text-white tracking-tight"><?= e($config['app_short']) ?></div>
                            <div class="text-xs text-slate-400 font-medium">SMK Pasundan 2 Bandung</div>
                        </div>
                    </div>
                    <p class="text-xs text-slate-400 leading-relaxed">
                        Sistem informasi karir terpadu, tracer study resmi, dan jaringan jejaring alumni SMK Pasundan 2 Bandung untuk mencetak lulusan unggul siap kerja dan berwirausaha.
                    </p>
                    <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-slate-900 border border-slate-800 text-[11px] text-emerald-400 font-semibold">
                        <span class="w-2 h-2 rounded-full bg-emerald-500 animate-pulse"></span>
                        Terakreditasi A BAN-SM
                    </div>
                </div>

                <!-- Quick Navigation Links -->
                <div>
                    <h3 class="text-xs font-bold text-white uppercase tracking-wider mb-4 flex items-center gap-2">
                        <span class="w-2 h-2 rounded-full bg-primary-500"></span>
                        Eksplorasi
                    </h3>
                    <ul class="space-y-2.5 text-xs font-medium">
                        <li><a href="<?= base_url('/') ?>" class="hover:text-white transition-colors">Beranda Utama</a></li>
                        <li><a href="<?= base_url('/lowongan') ?>" class="hover:text-white transition-colors">Bursa Kerja Khusus (BKK)</a></li>
                        <li><a href="<?= base_url('/alumni') ?>" class="hover:text-white transition-colors">Direktori & Tracer Study</a></li>
                        <li><a href="<?= base_url('/berita') ?>" class="hover:text-white transition-colors">Kabar & Agenda Sekolah</a></li>
                        <li><a href="<?= base_url('/tentang') ?>" class="hover:text-white transition-colors">Tentang Portal & Sekolah</a></li>
                    </ul>
                </div>

                <!-- Services for Alumni & Company -->
                <div>
                    <h3 class="text-xs font-bold text-white uppercase tracking-wider mb-4 flex items-center gap-2">
                        <span class="w-2 h-2 rounded-full bg-secondary-500"></span>
                        Layanan Alumni & Mitra
                    </h3>
                    <ul class="space-y-2.5 text-xs font-medium">
                        <li><a href="<?= base_url('/register') ?>" class="hover:text-white transition-colors">Pendaftaran Alumni Baru</a></li>
                        <li><a href="<?= base_url('/login') ?>" class="hover:text-white transition-colors">Login Portal Siswa / Alumni</a></li>
                        <li><a href="<?= base_url('/alumni/tracer-study') ?>" class="hover:text-white transition-colors">Kuesioner Tracer Study</a></li>
                        <li><a href="<?= base_url('/alumni/dokumen') ?>" class="hover:text-white transition-colors">Legalisir & Dokumen Online</a></li>
                        <li><a href="<?= base_url('/login') ?>" class="hover:text-white transition-colors">Portal Mitra Perusahaan (DUDI)</a></li>
                    </ul>
                </div>

                <!-- Verified Contact Info -->
                <div>
                    <h3 class="text-xs font-bold text-white uppercase tracking-wider mb-4 flex items-center gap-2">
                        <span class="w-2 h-2 rounded-full bg-accent-500"></span>
                        Sekretariat & BKK
                    </h3>
                    <ul class="space-y-3 text-xs">
                        <li class="flex items-start gap-2.5">
                            <svg class="w-4 h-4 text-primary-400 mt-0.5 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                            <span><?= e($config['school_address']) ?></span>
                        </li>
                        <li class="flex items-center gap-2.5">
                            <svg class="w-4 h-4 text-secondary-400 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z"/></svg>
                            <span><?= e($config['school_phone']) ?></span>
                        </li>
                        <li class="flex items-center gap-2.5">
                            <svg class="w-4 h-4 text-accent-400 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/></svg>
                            <span><?= e($config['admin_email']) ?></span>
                        </li>
                    </ul>
                </div>
            </div>

            <!-- Bottom Copyright -->
            <div class="border-t border-slate-800/80 mt-12 pt-8 flex flex-col sm:flex-row items-center justify-between gap-4 text-xs text-slate-500">
                <p>
                    &copy; <?= date('Y') ?> <span class="font-bold text-slate-300"><?= e($config['app_name']) ?></span>. Seluruh hak cipta dilindungi.
                </p>
                <div class="flex items-center gap-4">
                    <span class="inline-flex items-center gap-1">
                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                        Sistem Berjalan Stabil
                    </span>
                    <span>v<?= e($config['app_version'] ?? '1.0') ?></span>
                </div>
            </div>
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

    <!-- Custom JS -->
    <script src="<?= base_url('/assets/js/app.js') ?>"></script>
</body>
</html>
