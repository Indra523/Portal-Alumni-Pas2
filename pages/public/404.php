<?php
/**
 * =====================================================
 * 404 PAGE - Halaman Tidak Ditemukan
 * Portal Alumni SMK Pasundan 2 Bandung
 * =====================================================
 */

require_once __DIR__ . '/../../templates/header.php';
?>

<div class="min-h-[calc(100vh-400px)] flex items-center justify-center px-4 py-16">
    <div class="text-center max-w-lg mx-auto">
        <!-- 404 Illustration -->
        <div class="relative mx-auto w-64 h-64 mb-8">
            <!-- Background Circle -->
            <div class="absolute inset-0 bg-gradient-to-br from-primary/10 to-secondary/10 rounded-full"></div>

            <!-- 404 Text -->
            <div class="absolute inset-0 flex items-center justify-center">
                <div class="text-center">
                    <div class="text-8xl font-black text-transparent bg-clip-text bg-gradient-to-br from-primary to-secondary opacity-20">
                        404
                    </div>
                    <svg class="w-32 h-32 mx-auto -mt-16 text-primary" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5"
                              d="M9.172 16.172a4 4 0 015.656 0M9 10h.01M15 10h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                </div>
            </div>

            <!-- Decorative Elements -->
            <div class="absolute -top-2 -left-2 w-8 h-8 bg-accent/20 rounded-full animate-pulse"></div>
            <div class="absolute -bottom-4 -right-4 w-6 h-6 bg-secondary/20 rounded-full animate-pulse" style="animation-delay: 0.5s;"></div>
            <div class="absolute top-1/2 -right-6 w-4 h-4 bg-primary/20 rounded-full animate-bounce" style="animation-delay: 0.3s;"></div>
        </div>

        <!-- Error Message -->
        <h1 class="text-3xl md:text-4xl font-bold text-gray-900 mb-4">
            Halaman Tidak Ditemukan
        </h1>
        <p class="text-lg text-gray-600 mb-8">
            Maaf, halaman yang Anda cari tidak tersedia atau telah dipindahkan.
            Mungkin URL yang Anda masukkan salah atau halaman sudah tidak aktif.
        </p>

        <!-- Error Details -->
        <div class="bg-gray-50 rounded-xl p-4 mb-8">
            <div class="flex items-center justify-center gap-2 text-sm text-gray-500">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                </svg>
                <span>Error Code: 404 - Page Not Found</span>
            </div>
        </div>

        <!-- Action Buttons -->
        <div class="flex flex-col sm:flex-row items-center justify-center gap-4">
            <a href="<?= base_url('/') ?>"
               class="w-full sm:w-auto inline-flex items-center justify-center gap-2 px-6 py-3 bg-primary hover:bg-primary/90 text-white font-semibold rounded-xl shadow-lg shadow-primary/30 hover:shadow-xl hover:shadow-primary/40 transition-all duration-200">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/>
                </svg>
                Kembali ke Beranda
            </a>
            <a href="javascript:history.back()"
               class="w-full sm:w-auto inline-flex items-center justify-center gap-2 px-6 py-3 bg-white hover:bg-gray-50 text-gray-700 font-semibold rounded-xl border border-gray-200 hover:border-gray-300 transition-all duration-200">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/>
                </svg>
                Halaman Sebelumnya
            </a>
        </div>

        <!-- Search Box (Optional) -->
        <div class="mt-10">
            <p class="text-sm text-gray-500 mb-4">Atau cari sesuatu:</p>
            <form action="<?= base_url('/') ?>" method="GET" class="flex items-center max-w-md mx-auto">
                <div class="relative flex-1">
                    <input type="text"
                           name="search"
                           placeholder="Cari di portal alumni..."
                           class="w-full pl-4 pr-12 py-3 border border-gray-200 rounded-l-xl focus:ring-2 focus:ring-primary/20 focus:border-primary transition-all">
                    <button type="submit"
                            class="absolute right-0 top-0 h-full px-4 text-gray-400 hover:text-primary transition-colors">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                        </svg>
                    </button>
                </div>
            </form>
        </div>

        <!-- Quick Links -->
        <div class="mt-12 pt-8 border-t border-gray-100">
            <p class="text-sm text-gray-500 mb-4">atau navigasi ke:</p>
            <div class="flex flex-wrap items-center justify-center gap-3">
                <a href="<?= base_url('/alumni') ?>"
                   class="px-4 py-2 bg-white hover:bg-gray-50 text-gray-600 text-sm font-medium rounded-lg border border-gray-200 hover:border-primary hover:text-primary transition-all">
                    Direktori Alumni
                </a>
                <a href="<?= base_url('/lowongan') ?>"
                   class="px-4 py-2 bg-white hover:bg-gray-50 text-gray-600 text-sm font-medium rounded-lg border border-gray-200 hover:border-primary hover:text-primary transition-all">
                    Lowongan Kerja
                </a>
                <a href="<?= base_url('/berita') ?>"
                   class="px-4 py-2 bg-white hover:bg-gray-50 text-gray-600 text-sm font-medium rounded-lg border border-gray-200 hover:border-primary hover:text-primary transition-all">
                    Berita
                </a>
                <a href="<?= base_url('/tentang') ?>"
                   class="px-4 py-2 bg-white hover:bg-gray-50 text-gray-600 text-sm font-medium rounded-lg border border-gray-200 hover:border-primary hover:text-primary transition-all">
                    Tentang Kami
                </a>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../../templates/footer.php'; ?>
