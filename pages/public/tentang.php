<?php
/**
 * =====================================================
 * ABOUT PAGE - Tentang Kami
 * Portal Alumni SMK Pasundan 2 Bandung
 * =====================================================
 */

$pageTitle = 'Tentang Kami';
$pageSubtitle = 'Mengenal lebih dekat Portal Alumni SMK Pasundan 2 Bandung';

$config = require __DIR__ . '/../../config/config.php';
$db = db();
?>
<?php require_once __DIR__ . '/../../templates/header.php'; ?>

<!-- Hero Section -->
<section class="bg-gradient-to-br from-primary via-primary to-secondary py-20">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 text-center">
        <h1 class="text-4xl lg:text-5xl font-bold text-white mb-4">Tentang Kami</h1>
        <p class="text-xl text-white/90 max-w-3xl mx-auto">
            Platform resmi untuk menghubungkan seluruh alumni SMK Pasundan 2 Bandung dengan dunia kerja dan tracer study
        </p>
    </div>
</section>

<!-- Main Content -->
<section class="py-16 bg-white">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="grid lg:grid-cols-2 gap-12 items-center">
            <!-- Image/Illustration -->
            <div>
                <div class="relative">
                    <div class="aspect-square bg-gradient-to-br from-primary/10 to-secondary/10 rounded-3xl flex items-center justify-center">
                        <svg class="w-48 h-48 text-primary" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"/>
                        </svg>
                    </div>
                    <!-- Decorative elements -->
                    <div class="absolute -top-4 -left-4 w-24 h-24 bg-secondary/20 rounded-2xl -z-10"></div>
                    <div class="absolute -bottom-4 -right-4 w-32 h-32 bg-primary/20 rounded-full -z-10"></div>
                </div>
            </div>

            <!-- Content -->
            <div>
                <h2 class="text-3xl font-bold text-gray-900 mb-6">Selamat Datang di Portal Alumni</h2>
                <div class="space-y-4 text-gray-600 leading-relaxed">
                    <p>
                        <strong class="text-gray-900">Portal Alumni SMK Pasundan 2 Bandung</strong> adalah platform digital resmi yang dirancang untuk menghubungkan seluruh alumni sekolah dengan dunia kerja dan berbagai informasi penting lainnya.
                    </p>
                    <p>
                        Kami memahami bahwa jejak alumni adalah tolok ukur keberhasilan pendidikan. Melalui portal ini, kami berkomitmen untuk memfasilitasi komunikasi, berbagi informasi lowongan kerja, dan melakukan tracer study secara sistematis.
                    </p>
                    <p>
                        Sistem ini dikembangkan untuk kemudahan seluruh civitas akademika dalam mengelola data alumni, memonitor keberhasilan karir pasca-lulus, serta memberikan layanan administrative digital yang prima.
                    </p>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Vision & Mission -->
<section class="py-16 bg-gray-50">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="text-center mb-12">
            <h2 class="text-3xl font-bold text-gray-900 mb-4">Visi & Misi</h2>
            <p class="text-gray-600 max-w-2xl mx-auto">Komitmen kami dalam melayani seluruh alumni SMK Pasundan 2 Bandung</p>
        </div>

        <div class="grid md:grid-cols-2 gap-8">
            <!-- Vision -->
            <div class="bg-white rounded-2xl p-8 shadow-sm border border-gray-100">
                <div class="w-14 h-14 bg-primary/10 rounded-xl flex items-center justify-center mb-6">
                    <svg class="w-7 h-7 text-primary" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                    </svg>
                </div>
                <h3 class="text-xl font-bold text-gray-900 mb-4">Visi</h3>
                <p class="text-gray-600 leading-relaxed">
                    Menjadikan Portal Alumni sebagai pusat informasi dan komunikasi utama yang memfasilitasi koneksi antar alumni, dunia kerja, dan sekolah dalam ekosistem pendidikan vokasi yang terintegrasi.
                </p>
            </div>

            <!-- Mission -->
            <div class="bg-white rounded-2xl p-8 shadow-sm border border-gray-100">
                <div class="w-14 h-14 bg-secondary/10 rounded-xl flex items-center justify-center mb-6">
                    <svg class="w-7 h-7 text-secondary" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                </div>
                <h3 class="text-xl font-bold text-gray-900 mb-4">Misi</h3>
                <ul class="space-y-3 text-gray-600">
                    <li class="flex items-start gap-3">
                        <svg class="w-5 h-5 text-secondary mt-0.5 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                        </svg>
                        <span>Menyediakan platform mudah digunakan untuk registrasi dan pembaruan data alumni</span>
                    </li>
                    <li class="flex items-start gap-3">
                        <svg class="w-5 h-5 text-secondary mt-0.5 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                        </svg>
                        <span>Memfasilitasi informasi lowongan kerja dan kesempatan magang bagi alumni</span>
                    </li>
                    <li class="flex items-start gap-3">
                        <svg class="w-5 h-5 text-secondary mt-0.5 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                        </svg>
                        <span>Melakukan tracer study untuk mengukur keberhasilan lulusan di dunia kerja</span>
                    </li>
                    <li class="flex items-start gap-3">
                        <svg class="w-5 h-5 text-secondary mt-0.5 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                        </svg>
                        <span>Memberikan layanan pengajuan dokumen secara digital</span>
                    </li>
                </ul>
            </div>
        </div>
    </div>
</section>

<!-- Features -->
<section class="py-16 bg-white">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="text-center mb-12">
            <h2 class="text-3xl font-bold text-gray-900 mb-4">Fitur Utama</h2>
            <p class="text-gray-600 max-w-2xl mx-auto">Berbagai fitur yang kami sediakan untuk kemudahan seluruh alumni</p>
        </div>

        <div class="grid md:grid-cols-2 lg:grid-cols-4 gap-6">
            <!-- Feature 1 -->
            <div class="bg-gradient-to-br from-primary/5 to-primary/10 rounded-2xl p-6 text-center">
                <div class="w-14 h-14 bg-primary/20 rounded-xl flex items-center justify-center mx-auto mb-4">
                    <svg class="w-7 h-7 text-primary" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197m13.5-9a2.5 2.5 0 11-5 0 2.5 2.5 0 015 0z"/>
                    </svg>
                </div>
                <h3 class="font-bold text-gray-900 mb-2">Direktori Alumni</h3>
                <p class="text-sm text-gray-600">Temukan dan connect dengan seluruh alumni SMK Pasundan 2</p>
            </div>

            <!-- Feature 2 -->
            <div class="bg-gradient-to-br from-secondary/5 to-secondary/10 rounded-2xl p-6 text-center">
                <div class="w-14 h-14 bg-secondary/20 rounded-xl flex items-center justify-center mx-auto mb-4">
                    <svg class="w-7 h-7 text-secondary" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 13.255A23.931 23.931 0 0112 15c-3.183 0-6.22-.62-9-1.745M16 6V4a2 2 0 00-2-2h-4a2 2 0 00-2 2v2m4 6h.01M5 20h14a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/>
                    </svg>
                </div>
                <h3 class="font-bold text-gray-900 mb-2">Lowongan Kerja</h3>
                <p class="text-sm text-gray-600">Informasi lowongan kerja eksklusif dari perusahaan rekanan</p>
            </div>

            <!-- Feature 3 -->
            <div class="bg-gradient-to-br from-accent/5 to-accent/10 rounded-2xl p-6 text-center">
                <div class="w-14 h-14 bg-accent/20 rounded-xl flex items-center justify-center mx-auto mb-4">
                    <svg class="w-7 h-7 text-accent" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"/>
                    </svg>
                </div>
                <h3 class="font-bold text-gray-900 mb-2">Tracer Study</h3>
                <p class="text-sm text-gray-600">Wajib isi untuk追踪 keberhasilan karir alumni</p>
            </div>

            <!-- Feature 4 -->
            <div class="bg-gradient-to-br from-purple-500/5 to-purple-500/10 rounded-2xl p-6 text-center">
                <div class="w-14 h-14 bg-purple-500/20 rounded-xl flex items-center justify-center mx-auto mb-4">
                    <svg class="w-7 h-7 text-purple-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                    </svg>
                </div>
                <h3 class="font-bold text-gray-900 mb-2">Pengajuan Dokumen</h3>
                <p class="text-sm text-gray-600">Ajukan surat keterangan dan dokumen alumni secara online</p>
            </div>
        </div>
    </div>
</section>

<!-- Statistics -->
<section class="py-16 bg-gray-900 text-white">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="text-center mb-12">
            <h2 class="text-3xl font-bold mb-4">Portal Alumni dalam Angka</h2>
            <p class="text-gray-400">Data statistik portal alumni SMK Pasundan 2 Bandung</p>
        </div>

        <div class="grid grid-cols-2 lg:grid-cols-4 gap-8">
            <div class="text-center">
                <div class="text-4xl lg:text-5xl font-bold text-primary mb-2"><?= number_format($db->count("SELECT COUNT(*) FROM alumni")) ?></div>
                <div class="text-gray-400">Total Alumni Terdaftar</div>
            </div>
            <div class="text-center">
                <div class="text-4xl lg:text-5xl font-bold text-secondary mb-2"><?= number_format($db->count("SELECT COUNT(*) FROM lowongan WHERE status = 'active' AND (deadline IS NULL OR deadline >= CURDATE())")) ?></div>
                <div class="text-gray-400">Lowongan Aktif</div>
            </div>
            <div class="text-center">
                <div class="text-4xl lg:text-5xl font-bold text-accent mb-2"><?= number_format($db->count("SELECT COUNT(*) FROM tracer_study_responses")) ?></div>
                <div class="text-gray-400">Respon Tracer Study</div>
            </div>
            <div class="text-center">
                <div class="text-4xl lg:text-5xl font-bold text-purple-400 mb-2"><?= number_format($db->count("SELECT COUNT(*) FROM perusahaan WHERE status = 'approved'")) ?></div>
                <div class="text-gray-400">Perusahaan Rekanan</div>
            </div>
        </div>
    </div>
</section>

<!-- Contact -->
<section class="py-16 bg-white">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="grid lg:grid-cols-2 gap-12">
            <div>
                <h2 class="text-3xl font-bold text-gray-900 mb-6">Hubungi Kami</h2>
                <p class="text-gray-600 mb-8 leading-relaxed">
                    Untuk pertanyaan, saran, atau informasi lebih lanjut mengenai Portal Alumni SMK Pasundan 2 Bandung, silakan hubungi kami melalui kontak di bawah ini.
                </p>

                <div class="space-y-4">
                    <div class="flex items-start gap-4">
                        <div class="w-12 h-12 bg-primary/10 rounded-xl flex items-center justify-center flex-shrink-0">
                            <svg class="w-6 h-6 text-primary" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/>
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/>
                            </svg>
                        </div>
                        <div>
                            <h4 class="font-semibold text-gray-900">Alamat</h4>
                            <p class="text-gray-600"><?= e($config['school_address']) ?></p>
                        </div>
                    </div>

                    <div class="flex items-start gap-4">
                        <div class="w-12 h-12 bg-secondary/10 rounded-xl flex items-center justify-center flex-shrink-0">
                            <svg class="w-6 h-6 text-secondary" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z"/>
                            </svg>
                        </div>
                        <div>
                            <h4 class="font-semibold text-gray-900">Telepon</h4>
                            <p class="text-gray-600"><?= e($config['school_phone']) ?></p>
                        </div>
                    </div>

                    <div class="flex items-start gap-4">
                        <div class="w-12 h-12 bg-accent/10 rounded-xl flex items-center justify-center flex-shrink-0">
                            <svg class="w-6 h-6 text-accent" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/>
                            </svg>
                        </div>
                        <div>
                            <h4 class="font-semibold text-gray-900">Email</h4>
                            <p class="text-gray-600"><?= e($config['admin_email']) ?></p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- CTA -->
            <div class="bg-gradient-to-br from-primary to-secondary rounded-3xl p-8 text-white">
                <h3 class="text-2xl font-bold mb-4">Bergabung dengan Portal Alumni</h3>
                <p class="text-white/90 mb-8 leading-relaxed">
                    Daftarkan diri Anda sebagai alumni dan dapatkan akses ke berbagai informasi lowongan kerja, tracer study, dan kemudahan pengajuan dokumen.
                </p>
                <div class="space-y-4">
                    <a href="<?= base_url('/register') ?>"
                       class="flex items-center justify-center gap-2 w-full px-6 py-4 bg-white text-primary font-bold rounded-xl hover:bg-gray-100 transition-colors">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18 9v3m0 0v3m0-3h3m-3 0h-3m-2-5a4 4 0 11-8 0 4 4 0 018 0zM3 20a6 6 0 0112 0v1H3v-1z"/>
                        </svg>
                        Daftar Sebagai Alumni
                    </a>
                    <a href="<?= base_url('/login') ?>"
                       class="flex items-center justify-center gap-2 w-full px-6 py-4 border-2 border-white text-white font-bold rounded-xl hover:bg-white/10 transition-colors">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 16l-4-4m0 0l4-4m-4 4h14m-5 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h7a3 3 0 013 3v1"/>
                        </svg>
                        Login
                    </a>
                </div>
            </div>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/../../templates/footer.php'; ?>
