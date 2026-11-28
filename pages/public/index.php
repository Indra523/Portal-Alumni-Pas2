<?php
/**
 * =====================================================
 * LANDING PAGE - Public Home
 * Portal Alumni SMK Pasundan 2 Bandung
 * =====================================================
 */

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../config/session.php';
require_once __DIR__ . '/../../config/csrf.php';
require_once __DIR__ . '/../../lib/functions.php';
require_once __DIR__ . '/../../lib/validation.php';
require_once __DIR__ . '/../../lib/auth.php';

$db = db();

// Set page title
$pageTitle = 'Beranda';

// Get stats
$totalAlumni = $db->count("SELECT COUNT(*) FROM alumni a JOIN users u ON u.id = a.user_id WHERE u.status = 'active'");
$lowonganAktif = $db->count("SELECT COUNT(*) FROM lowongan WHERE status = 'active' AND (deadline IS NULL OR deadline >= CURDATE())");
$alumniBekerja = $db->count("SELECT COUNT(*) FROM alumni WHERE status_utama = 'bekerja'");
$tracerResponses = $db->count("SELECT COUNT(*) FROM tracer_study_responses");

// Get recent jobs (limit 4)
$recentJobs = $db->select("
    SELECT l.*, p.nama_perusahaan
    FROM lowongan l
    LEFT JOIN perusahaan p ON l.perusahaan_id = p.id
    WHERE l.status = 'active' AND (l.deadline IS NULL OR l.deadline >= CURDATE())
    ORDER BY l.created_at DESC
    LIMIT 4
");

// Get recent news (limit 3)
$recentNews = $db->select("
    SELECT b.*, u.email as author_name
    FROM berita b
    LEFT JOIN users u ON u.id = b.user_id
    WHERE b.status = 'published'
    ORDER BY b.created_at DESC
    LIMIT 3
");

// Get tracer study distribution
$statsStatus = $db->select("
    SELECT status_utama, COUNT(*) as total 
    FROM alumni 
    WHERE status_utama IS NOT NULL 
    GROUP BY status_utama
", []);
$statusCounts = ['bekerja' => 0, 'kuliah' => 0, 'wirausaha' => 0, 'mencari_kerja' => 0];
$totalStatusRecorded = 0;
foreach ($statsStatus as $row) {
    if (isset($statusCounts[$row['status_utama']])) {
        $statusCounts[$row['status_utama']] = (int)$row['total'];
        $totalStatusRecorded += (int)$row['total'];
    }
}
$serapanPersen = $totalAlumni > 0 ? round((($alumniBekerja + $statusCounts['wirausaha']) / max(1, $totalAlumni)) * 100, 1) : 0;
?>
<?php require_once __DIR__ . '/../../templates/header.php'; ?>

<!-- Hero Section with Modern Mesh Gradient -->
<section class="relative overflow-hidden hero-mesh text-white py-20 lg:py-28">
    <!-- Subtle Background Glows -->
    <div class="absolute top-1/4 left-10 w-72 h-72 bg-primary-500/20 rounded-full blur-3xl pointer-events-none"></div>
    <div class="absolute bottom-10 right-10 w-80 h-80 bg-secondary-500/15 rounded-full blur-3xl pointer-events-none"></div>

    <div class="relative max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="grid lg:grid-cols-12 gap-12 items-center">
            
            <!-- Left Hero Content -->
            <div class="lg:col-span-7 space-y-6 text-center lg:text-left">
                <!-- Verified Pill Tag -->
                <div class="inline-flex items-center gap-2 px-3.5 py-1.5 rounded-full bg-white/10 backdrop-blur-md border border-white/15 text-xs font-semibold text-slate-200 shadow-sm">
                    <span class="flex h-2 w-2 relative">
                        <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-emerald-400 opacity-75"></span>
                        <span class="relative inline-flex rounded-full h-2 w-2 bg-emerald-500"></span>
                    </span>
                    <span>Portal Resmi Alumni & Tracer Study Pasundan 2</span>
                </div>

                <!-- Main Hero Headline -->
                <h1 class="text-4xl sm:text-5xl lg:text-6xl font-extrabold tracking-tight leading-[1.15]">
                    Membangun Masa Depan, <br>
                    <span class="text-gradient-primary">Menghubungkan Alumni</span> <br class="hidden sm:inline">
                    <span class="text-gradient-accent">Berdaya Saing Global</span>
                </h1>

                <p class="text-base sm:text-lg text-slate-300 font-normal leading-relaxed max-w-2xl mx-auto lg:mx-0">
                    Jembatan sinergis antara lulusan SMK Pasundan 2 Bandung dengan Dunia Usaha & Industri (DUDI), penelusuran rekam jejak karir (Tracer Study), serta komunitas alumni terdepan.
                </p>

                <!-- Search & Quick Navigation Bar -->
                <div class="pt-2 max-w-xl mx-auto lg:mx-0">
                    <form action="<?= base_url('/lowongan') ?>" method="GET" class="flex flex-col sm:flex-row gap-2 bg-white/10 p-2 rounded-2xl backdrop-blur-md border border-white/20 shadow-xl">
                        <div class="relative flex-1">
                            <svg class="w-5 h-5 text-slate-400 absolute left-3.5 top-1/2 -translate-y-1/2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                            </svg>
                            <input type="text" name="q" placeholder="Cari posisi kerja, perusahaan, atau keahlian..." 
                                   class="w-full pl-11 pr-4 py-2.5 rounded-xl bg-slate-900/60 text-white placeholder-slate-400 text-xs sm:text-sm focus:outline-none focus:ring-2 focus:ring-primary-400 border border-white/10">
                        </div>
                        <button type="submit" class="px-6 py-2.5 rounded-xl bg-gradient-to-r from-primary-600 to-primary-500 hover:from-primary-500 hover:to-primary-400 text-white font-extrabold text-xs sm:text-sm shadow-md transition-all flex items-center justify-center gap-1.5">
                            <span>Cari Lowongan</span>
                        </button>
                    </form>
                </div>

                <!-- Secondary CTAs -->
                <div class="flex flex-wrap items-center justify-center lg:justify-start gap-4 pt-2">
                    <a href="<?= base_url('/register') ?>"
                       class="inline-flex items-center gap-2 px-6 py-3 rounded-xl bg-white text-slate-900 font-extrabold text-xs sm:text-sm hover:bg-slate-100 shadow-xl transition-all hover:-translate-y-0.5">
                        <svg class="w-4 h-4 text-primary-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M18 9v3m0 0v3m0-3h3m-3 0h-3m-2-5a4 4 0 11-8 0 4 4 0 018 0zM3 20a6 6 0 0112 0v1H3v-1z"/></svg>
                        <span>Registrasi Alumni</span>
                    </a>
                    <a href="<?= base_url('/alumni') ?>"
                       class="inline-flex items-center gap-2 px-6 py-3 rounded-xl bg-white/10 hover:bg-white/15 text-white font-bold text-xs sm:text-sm border border-white/20 backdrop-blur-md transition-all">
                        <svg class="w-4 h-4 text-emerald-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                        <span>Jelajahi Direktori Alumni</span>
                    </a>
                </div>
            </div>

            <!-- Right Hero Visual & Live Stats Card -->
            <div class="lg:col-span-5">
                <div class="relative mx-auto max-w-md">
                    <!-- Glass Card -->
                    <div class="relative rounded-3xl p-6 sm:p-8 glass-dark shadow-2xl space-y-6">
                        <div class="flex items-center justify-between border-b border-white/10 pb-4">
                            <div>
                                <h2 class="text-sm font-extrabold text-white">Ringkasan Eksekutif</h2>
                                <p class="text-xs text-slate-400">Data Terintegrasi Pasundan 2</p>
                            </div>
                            <span class="inline-flex items-center px-2.5 py-1 rounded-full text-[10px] font-bold bg-primary-500/20 text-primary-300 border border-primary-500/30">
                                Live Sync
                            </span>
                        </div>

                        <!-- 2x2 Metric Grid -->
                        <div class="grid grid-cols-2 gap-4">
                            <div class="p-4 rounded-2xl bg-white/5 border border-white/10 hover:bg-white/10 transition-colors">
                                <div class="text-2xl sm:text-3xl font-black text-white"><?= number_format($totalAlumni) ?></div>
                                <div class="text-[11px] font-semibold text-slate-300 mt-1">Alumni Terdaftar</div>
                                <div class="text-[10px] text-emerald-400 mt-0.5 flex items-center gap-1 font-bold">
                                    <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 10l7-7m0 0l7 7"/></svg>
                                    Terverifikasi
                                </div>
                            </div>

                            <div class="p-4 rounded-2xl bg-white/5 border border-white/10 hover:bg-white/10 transition-colors">
                                <div class="text-2xl sm:text-3xl font-black text-emerald-400"><?= $serapanPersen ?>%</div>
                                <div class="text-[11px] font-semibold text-slate-300 mt-1">Serapan Kerja & Usaha</div>
                                <div class="text-[10px] text-slate-400 mt-0.5">DUDI & Mandiri</div>
                            </div>

                            <div class="p-4 rounded-2xl bg-white/5 border border-white/10 hover:bg-white/10 transition-colors">
                                <div class="text-2xl sm:text-3xl font-black text-accent-400"><?= number_format($lowonganAktif) ?></div>
                                <div class="text-[11px] font-semibold text-slate-300 mt-1">Lowongan BKK Aktif</div>
                                <div class="text-[10px] text-slate-400 mt-0.5">Mitra Industri</div>
                            </div>

                            <div class="p-4 rounded-2xl bg-white/5 border border-white/10 hover:bg-white/10 transition-colors">
                                <div class="text-2xl sm:text-3xl font-black text-sky-400"><?= number_format($tracerResponses) ?></div>
                                <div class="text-[11px] font-semibold text-slate-300 mt-1">Tracer Terisi</div>
                                <div class="text-[10px] text-slate-400 mt-0.5">Feedback Kurikulum</div>
                            </div>
                        </div>

                        <!-- Mini Callout -->
                        <div class="p-4 rounded-2xl bg-gradient-to-r from-primary-900/60 to-slate-900/60 border border-primary-500/30 flex items-center justify-between">
                            <div class="text-xs">
                                <p class="font-bold text-white">Alumni Belum Mengisi Tracer?</p>
                                <p class="text-slate-400 text-[11px]">Bantu sekolah meningkatkan akreditasi</p>
                            </div>
                            <a href="<?= base_url('/alumni/tracer-study') ?>" class="px-3 py-1.5 rounded-lg bg-primary-600 hover:bg-primary-500 text-white font-bold text-xs transition-colors flex-shrink-0">
                                Isi Sekarang
                            </a>
                        </div>
                    </div>
                </div>
            </div>

        </div>
    </div>
</section>

<!-- Key Metrics Strip Section -->
<section class="py-12 bg-white border-b border-slate-200/80">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-6">
            <!-- Metric 1 -->
            <div class="flex items-center gap-4 p-5 rounded-2xl bg-slate-50 border border-slate-100 hover:shadow-md transition-all">
                <div class="w-13 h-13 rounded-2xl bg-primary-100 text-primary-600 flex items-center justify-center p-3 flex-shrink-0">
                    <svg class="w-7 h-7" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/>
                    </svg>
                </div>
                <div>
                    <div class="text-2xl font-black text-slate-900"><?= number_format($totalAlumni) ?></div>
                    <div class="text-xs font-bold text-slate-500">Database Alumni</div>
                    <div class="text-[11px] text-slate-400">Dari berbagai angkatan</div>
                </div>
            </div>

            <!-- Metric 2 -->
            <div class="flex items-center gap-4 p-5 rounded-2xl bg-slate-50 border border-slate-100 hover:shadow-md transition-all">
                <div class="w-13 h-13 rounded-2xl bg-emerald-100 text-emerald-600 flex items-center justify-center p-3 flex-shrink-0">
                    <svg class="w-7 h-7" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 13.255A23.931 23.931 0 0112 15c-3.183 0-6.22-.62-9-1.745M16 6V4a2 2 0 00-2-2h-4a2 2 0 00-2 2v2m4 6h.01M5 20h14a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/>
                    </svg>
                </div>
                <div>
                    <div class="text-2xl font-black text-slate-900"><?= number_format($lowonganAktif) ?></div>
                    <div class="text-xs font-bold text-slate-500">Lowongan BKK Aktif</div>
                    <div class="text-[11px] text-emerald-600 font-semibold">Siap dilamar alumni</div>
                </div>
            </div>

            <!-- Metric 3 -->
            <div class="flex items-center gap-4 p-5 rounded-2xl bg-slate-50 border border-slate-100 hover:shadow-md transition-all">
                <div class="w-13 h-13 rounded-2xl bg-accent-100 text-accent-600 flex items-center justify-center p-3 flex-shrink-0">
                    <svg class="w-7 h-7" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/>
                    </svg>
                </div>
                <div>
                    <div class="text-2xl font-black text-slate-900"><?= number_format($alumniBekerja) ?></div>
                    <div class="text-xs font-bold text-slate-500">Alumni Bekerja</div>
                    <div class="text-[11px] text-slate-400">Industri formal & BUMN</div>
                </div>
            </div>

            <!-- Metric 4 -->
            <div class="flex items-center gap-4 p-5 rounded-2xl bg-slate-50 border border-slate-100 hover:shadow-md transition-all">
                <div class="w-13 h-13 rounded-2xl bg-indigo-100 text-indigo-600 flex items-center justify-center p-3 flex-shrink-0">
                    <svg class="w-7 h-7" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/>
                    </svg>
                </div>
                <div>
                    <div class="text-2xl font-black text-slate-900"><?= number_format($tracerResponses) ?></div>
                    <div class="text-xs font-bold text-slate-500">Tracer Terisi</div>
                    <div class="text-[11px] text-indigo-600 font-semibold">Tervalidasi sistem</div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Interactive Tracer Study Insights Section -->
<section class="py-16 bg-slate-50/70 border-b border-slate-200/60">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex flex-col md:flex-row md:items-end justify-between gap-4 mb-10">
            <div>
                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-extrabold bg-primary-50 text-primary-700 border border-primary-200 mb-2">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7h8m0 0v8m0-8l-8 8-4-4-6 6"/></svg>
                    Analitik & Keterlacakan
                </span>
                <h2 class="text-2xl sm:text-3xl font-extrabold text-slate-900 tracking-tight">Sebaran Karir Lulusan (Tracer Study)</h2>
                <p class="text-xs sm:text-sm text-slate-500 mt-1">Evaluasi transparansi serapan lulusan SMK Pasundan 2 di dunia kerja dan studi lanjut.</p>
            </div>
            <a href="<?= base_url('/alumni') ?>" class="inline-flex items-center gap-1.5 text-xs font-bold text-primary-600 hover:text-primary-700 transition-colors">
                <span>Lihat Data Selengkapnya</span>
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
            </a>
        </div>

        <div class="grid lg:grid-cols-12 gap-8 items-center">
            <!-- Left: Breakdown List & Bars -->
            <div class="lg:col-span-7 bg-white rounded-3xl p-6 sm:p-8 shadow-sm border border-slate-200/80 space-y-6">
                <h3 class="text-base font-extrabold text-slate-900 border-b border-slate-100 pb-3">Distribusi Jalur Karir Alumni</h3>

                <!-- Bekerja -->
                <?php
                $bekerjaCount = $statusCounts['bekerja'];
                $kuliahCount = $statusCounts['kuliah'];
                $usahaCount = $statusCounts['wirausaha'];
                $mencariCount = $statusCounts['mencari_kerja'];
                $sampleTotal = max(1, $bekerjaCount + $kuliahCount + $usahaCount + $mencariCount);
                $pBekerja = round(($bekerjaCount / $sampleTotal) * 100);
                $pKuliah = round(($kuliahCount / $sampleTotal) * 100);
                $pUsaha = round(($usahaCount / $sampleTotal) * 100);
                $pMencari = round(($mencariCount / $sampleTotal) * 100);
                ?>

                <div class="space-y-2">
                    <div class="flex justify-between items-center text-xs font-bold">
                        <span class="flex items-center gap-2 text-slate-700">
                            <span class="w-3 h-3 rounded-full bg-emerald-500"></span>
                            Bekerja di Perusahaan / Instansi
                        </span>
                        <span class="text-slate-900 font-extrabold"><?= $bekerjaCount ?> Alumni (<?= $pBekerja ?>%)</span>
                    </div>
                    <div class="w-full h-3 bg-slate-100 rounded-full overflow-hidden">
                        <div class="h-full bg-gradient-to-r from-emerald-500 to-emerald-400 rounded-full transition-all duration-1000" style="width: <?= max(5, $pBekerja) ?>%"></div>
                    </div>
                </div>

                <!-- Melanjutkan Studi / Kuliah -->
                <div class="space-y-2">
                    <div class="flex justify-between items-center text-xs font-bold">
                        <span class="flex items-center gap-2 text-slate-700">
                            <span class="w-3 h-3 rounded-full bg-primary-500"></span>
                            Melanjutkan Studi (Perguruan Tinggi)
                        </span>
                        <span class="text-slate-900 font-extrabold"><?= $kuliahCount ?> Alumni (<?= $pKuliah ?>%)</span>
                    </div>
                    <div class="w-full h-3 bg-slate-100 rounded-full overflow-hidden">
                        <div class="h-full bg-gradient-to-r from-primary-600 to-primary-400 rounded-full transition-all duration-1000" style="width: <?= max(5, $pKuliah) ?>%"></div>
                    </div>
                </div>

                <!-- Wirausaha -->
                <div class="space-y-2">
                    <div class="flex justify-between items-center text-xs font-bold">
                        <span class="flex items-center gap-2 text-slate-700">
                            <span class="w-3 h-3 rounded-full bg-accent-500"></span>
                            Wirausaha & Freelance
                        </span>
                        <span class="text-slate-900 font-extrabold"><?= $usahaCount ?> Alumni (<?= $pUsaha ?>%)</span>
                    </div>
                    <div class="w-full h-3 bg-slate-100 rounded-full overflow-hidden">
                        <div class="h-full bg-gradient-to-r from-accent-500 to-accent-400 rounded-full transition-all duration-1000" style="width: <?= max(5, $pUsaha) ?>%"></div>
                    </div>
                </div>

                <!-- Masa Transisi -->
                <div class="space-y-2">
                    <div class="flex justify-between items-center text-xs font-bold">
                        <span class="flex items-center gap-2 text-slate-700">
                            <span class="w-3 h-3 rounded-full bg-slate-400"></span>
                            Mencari Kerja / Masa Transisi
                        </span>
                        <span class="text-slate-900 font-extrabold"><?= $mencariCount ?> Alumni (<?= $pMencari ?>%)</span>
                    </div>
                    <div class="w-full h-3 bg-slate-100 rounded-full overflow-hidden">
                        <div class="h-full bg-slate-400 rounded-full transition-all duration-1000" style="width: <?= max(5, $pMencari) ?>%"></div>
                    </div>
                </div>

                <div class="pt-2 text-[11px] text-slate-400 flex items-center justify-between border-t border-slate-100">
                    <span>* Data otomatis diperbarui dari pengisian kuesioner tracer alumni.</span>
                    <span class="font-bold text-slate-600">SMK Pasundan 2 Bandung</span>
                </div>
            </div>

            <!-- Right: Interactive Donut Chart Container -->
            <div class="lg:col-span-5 bg-white rounded-3xl p-6 sm:p-8 shadow-sm border border-slate-200/80 flex flex-col items-center justify-center">
                <h3 class="text-xs font-bold text-slate-400 uppercase tracking-wider mb-4">Diagram Sebaran Lulusan</h3>
                <div class="relative w-64 h-64">
                    <canvas id="tracerDistributionChart"></canvas>
                </div>
                <div class="mt-4 text-center">
                    <div class="text-xs font-extrabold text-slate-800">Tingkat Keterserapan Positif</div>
                    <div class="text-2xl font-black text-emerald-600"><?= $serapanPersen ?>%</div>
                    <p class="text-[11px] text-slate-500">Alumni berhasil bekerja atau merintis usaha mandiri.</p>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Lowongan Kerja BKK Terbaru Section -->
<section class="py-16 bg-white">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4 mb-10">
            <div>
                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-extrabold bg-emerald-50 text-emerald-700 border border-emerald-200 mb-2">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 13.255A23.931 23.931 0 0112 15c-3.183 0-6.22-.62-9-1.745M16 6V4a2 2 0 00-2-2h-4a2 2 0 00-2 2v2m4 6h.01M5 20h14a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/></svg>
                    Bursa Kerja Khusus (BKK)
                </span>
                <h2 class="text-2xl sm:text-3xl font-extrabold text-slate-900 tracking-tight">Peluang Karir & Magang Pilihan</h2>
                <p class="text-xs sm:text-sm text-slate-500 mt-1">Dihubungkan langsung dari mitra perusahaan terpercaya untuk alumni SMK Pasundan 2.</p>
            </div>
            <a href="<?= base_url('/lowongan') ?>" class="inline-flex items-center gap-2 px-5 py-2.5 rounded-full bg-slate-100 hover:bg-slate-200 text-slate-800 font-extrabold text-xs transition-colors shadow-sm">
                <span>Lihat Semua Lowongan</span>
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3"/></svg>
            </a>
        </div>

        <?php if (empty($recentJobs)): ?>
            <div class="text-center py-16 bg-slate-50 rounded-3xl border border-dashed border-slate-200">
                <div class="w-16 h-16 rounded-2xl bg-slate-100 text-slate-400 flex items-center justify-center mx-auto mb-4">
                    <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M21 13.255A23.931 23.931 0 0112 15c-3.183 0-6.22-.62-9-1.745M16 6V4a2 2 0 00-2-2h-4a2 2 0 00-2 2v2m4 6h.01M5 20h14a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/></svg>
                </div>
                <h3 class="text-sm font-bold text-slate-800">Belum Ada Lowongan Aktif</h3>
                <p class="text-xs text-slate-500 mt-1 max-w-sm mx-auto">Pantau secara berkala atau hubungi tim BKK untuk info kemitraan kerja baru.</p>
            </div>
        <?php else: ?>
            <div class="grid md:grid-cols-2 lg:grid-cols-4 gap-6">
                <?php foreach ($recentJobs as $job): ?>
                    <?php
                    $tipeBadge = match($job['tipe_kerja'] ?? '') {
                        'fulltime' => '<span class="px-2.5 py-0.5 bg-emerald-50 text-emerald-700 border border-emerald-200 text-[10px] font-extrabold rounded-full">Full Time</span>',
                        'parttime' => '<span class="px-2.5 py-0.5 bg-sky-50 text-sky-700 border border-sky-200 text-[10px] font-extrabold rounded-full">Part Time</span>',
                        'magang' => '<span class="px-2.5 py-0.5 bg-amber-50 text-amber-700 border border-amber-200 text-[10px] font-extrabold rounded-full">Magang / PKL</span>',
                        default => '<span class="px-2.5 py-0.5 bg-slate-100 text-slate-700 border border-slate-200 text-[10px] font-extrabold rounded-full">Kontrak</span>',
                    };
                    $daysLeft = !empty($job['deadline']) ? ceil((strtotime($job['deadline']) - time()) / 86400) : null;
                    ?>
                    <div class="group bg-white rounded-3xl border border-slate-200/80 hover:border-primary-400 hover:shadow-xl transition-all duration-300 flex flex-col justify-between overflow-hidden p-6 hover:-translate-y-1">
                        <div>
                            <!-- Header Card: Company Avatar & Job Type -->
                            <div class="flex items-start justify-between gap-3 mb-4">
                                <div class="w-12 h-12 rounded-2xl bg-gradient-to-tr from-slate-100 to-slate-200 text-primary-700 font-extrabold flex items-center justify-center text-sm border border-slate-200/60 shadow-sm group-hover:scale-105 transition-transform">
                                    <?= e(substr($job['nama_perusahaan'] ?? 'P', 0, 2)) ?>
                                </div>
                                <?= $tipeBadge ?>
                            </div>

                            <!-- Job Title -->
                            <h3 class="font-extrabold text-slate-900 text-base group-hover:text-primary-600 transition-colors line-clamp-2 leading-snug">
                                <a href="<?= base_url('/lowongan/detail?id=' . $job['id']) ?>">
                                    <?= e($job['judul']) ?>
                                </a>
                            </h3>

                            <!-- Company Name -->
                            <p class="text-xs font-bold text-slate-500 mt-1 flex items-center gap-1.5">
                                <svg class="w-3.5 h-3.5 text-slate-400 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/></svg>
                                <span><?= e($job['nama_perusahaan'] ?? 'Mitra BKK Pasundan 2') ?></span>
                            </p>

                            <!-- Location & Deadline -->
                            <div class="mt-4 space-y-2 text-xs text-slate-500">
                                <div class="flex items-center gap-2">
                                    <svg class="w-3.5 h-3.5 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                                    <span><?= e($job['lokasi'] ?? 'Bandung & Sekitarnya') ?></span>
                                </div>
                                <div class="flex items-center gap-2">
                                    <svg class="w-3.5 h-3.5 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                                    <?php if ($daysLeft !== null && $daysLeft >= 0): ?>
                                        <span class="<?= $daysLeft <= 3 ? 'text-rose-600 font-extrabold' : 'text-slate-500' ?>">
                                            Batas: <?= format_date($job['deadline'], 'd M Y') ?> (<?= $daysLeft ?> hari lagi)
                                        </span>
                                    <?php else: ?>
                                        <span>Batas Waktu: Fleksibel</span>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>

                        <!-- Footer Card: Salary & Quick Apply -->
                        <div class="mt-6 pt-4 border-t border-slate-100 flex items-center justify-between">
                            <span class="text-xs font-black text-emerald-700">
                                <?= format_salary_range($job['gaji_min'] ?? null, $job['gaji_max'] ?? null) ?>
                            </span>
                            <a href="<?= base_url('/lowongan/detail?id=' . $job['id']) ?>" 
                               class="inline-flex items-center gap-1 text-xs font-bold text-primary-600 group-hover:text-primary-700 transition-colors">
                                <span>Detail</span>
                                <svg class="w-3.5 h-3.5 group-hover:translate-x-0.5 transition-transform" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M9 5l7 7-7 7"/></svg>
                            </a>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</section>

<!-- Program Keahlian / 6 Jurusan SMK Pasundan 2 Bandung -->
<section class="py-16 bg-slate-50 border-t border-slate-200/80">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="text-center max-w-2xl mx-auto mb-12">
            <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-extrabold bg-primary-50 text-primary-700 border border-primary-200 mb-2">
                Konsentrasi Keahlian
            </span>
            <h2 class="text-2xl sm:text-3xl font-extrabold text-slate-900 tracking-tight">6 Jurusan Unggulan</h2>
            <p class="text-xs sm:text-sm text-slate-500 mt-1">Mencetak tenaga ahli terampil, adaptif teknologi, dan siap bersaing di pasar kerja modern.</p>
        </div>

        <div class="grid sm:grid-cols-2 lg:grid-cols-3 gap-6">
            <!-- 1. TKJ -->
            <div class="bg-white rounded-3xl p-6 border border-slate-200/80 hover:shadow-xl hover:border-sky-300 transition-all group">
                <div class="w-12 h-12 rounded-2xl bg-sky-50 text-sky-600 flex items-center justify-center font-bold text-lg mb-4 border border-sky-100 group-hover:scale-110 transition-transform">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9.75 17L9 20l-1 1h8l-1-1-.75-3M3 13h18M5 17h14a2 2 0 002-2V5a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/></svg>
                </div>
                <span class="badge-tkj text-[10px] font-extrabold px-2.5 py-0.5 rounded-full">TKJ</span>
                <h3 class="text-base font-extrabold text-slate-900 mt-2">Teknik Komputer & Jaringan</h3>
                <p class="text-xs text-slate-500 mt-1 leading-relaxed">Administrator jaringan, cloud computing, keamanan siber, dan teknisi infrastruktur TI.</p>
                <a href="<?= base_url('/alumni?jurusan=' . urlencode('Teknik Komputer dan Jaringan (TKJ)')) ?>" class="inline-flex items-center gap-1 text-xs font-bold text-sky-600 mt-4 hover:gap-1.5 transition-all">
                    <span>Lihat Alumni TKJ</span>
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                </a>
            </div>

            <!-- 2. MM -->
            <div class="bg-white rounded-3xl p-6 border border-slate-200/80 hover:shadow-xl hover:border-indigo-300 transition-all group">
                <div class="w-12 h-12 rounded-2xl bg-indigo-50 text-indigo-600 flex items-center justify-center font-bold text-lg mb-4 border border-indigo-100 group-hover:scale-110 transition-transform">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 10l4.553-2.276A1 1 0 0121 8.618v6.764a1 1 0 01-1.447.894L15 14M5 18h8a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v8a2 2 0 002 2z"/></svg>
                </div>
                <span class="badge-mm text-[10px] font-extrabold px-2.5 py-0.5 rounded-full">MM / DKV</span>
                <h3 class="text-base font-extrabold text-slate-900 mt-2">Multimedia / DKV</h3>
                <p class="text-xs text-slate-500 mt-1 leading-relaxed">Desain grafis, produksi video, animasi 2D/3D, UI/UX, dan creative content creator.</p>
                <a href="<?= base_url('/alumni?jurusan=' . urlencode('Multimedia (MM)')) ?>" class="inline-flex items-center gap-1 text-xs font-bold text-indigo-600 mt-4 hover:gap-1.5 transition-all">
                    <span>Lihat Alumni MM</span>
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                </a>
            </div>

            <!-- 3. AKL -->
            <div class="bg-white rounded-3xl p-6 border border-slate-200/80 hover:shadow-xl hover:border-emerald-300 transition-all group">
                <div class="w-12 h-12 rounded-2xl bg-emerald-50 text-emerald-600 flex items-center justify-center font-bold text-lg mb-4 border border-emerald-100 group-hover:scale-110 transition-transform">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 7h6m0 10v-3m-3 3h.01M9 17h.01M9 14h.01M12 14h.01M15 11h.01M12 11h.01M9 11h.01M7 21h10a2 2 0 002-2V5a2 2 0 00-2-2H7a2 2 0 00-2 2v14a2 2 0 002 2z"/></svg>
                </div>
                <span class="badge-akl text-[10px] font-extrabold px-2.5 py-0.5 rounded-full">AKL</span>
                <h3 class="text-base font-extrabold text-slate-900 mt-2">Akuntansi & Keuangan Lembaga</h3>
                <p class="text-xs text-slate-500 mt-1 leading-relaxed">Pengelolaan pembukuan, perpajakan, audit perbankan, dan sistem akuntansi digital.</p>
                <a href="<?= base_url('/alumni?jurusan=' . urlencode('Akuntansi dan Keuangan Lembaga (AKL)')) ?>" class="inline-flex items-center gap-1 text-xs font-bold text-emerald-600 mt-4 hover:gap-1.5 transition-all">
                    <span>Lihat Alumni AKL</span>
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                </a>
            </div>

            <!-- 4. OTKP -->
            <div class="bg-white rounded-3xl p-6 border border-slate-200/80 hover:shadow-xl hover:border-amber-300 transition-all group">
                <div class="w-12 h-12 rounded-2xl bg-amber-50 text-amber-600 flex items-center justify-center font-bold text-lg mb-4 border border-amber-100 group-hover:scale-110 transition-transform">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"/></svg>
                </div>
                <span class="badge-otkp text-[10px] font-extrabold px-2.5 py-0.5 rounded-full">OTKP</span>
                <h3 class="text-base font-extrabold text-slate-900 mt-2">Otomatisasi Tata Kelola Perkantoran</h3>
                <p class="text-xs text-slate-500 mt-1 leading-relaxed">Manajemen administrasi kantor, kesekretariatan modern, kearsipan digital & humas.</p>
                <a href="<?= base_url('/alumni?jurusan=' . urlencode('Otomatisasi dan Tata Kelola Perkantoran (OTKP)')) ?>" class="inline-flex items-center gap-1 text-xs font-bold text-amber-600 mt-4 hover:gap-1.5 transition-all">
                    <span>Lihat Alumni OTKP</span>
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                </a>
            </div>

            <!-- 5. BDP -->
            <div class="bg-white rounded-3xl p-6 border border-slate-200/80 hover:shadow-xl hover:border-rose-300 transition-all group">
                <div class="w-12 h-12 rounded-2xl bg-rose-50 text-rose-600 flex items-center justify-center font-bold text-lg mb-4 border border-rose-100 group-hover:scale-110 transition-transform">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"/></svg>
                </div>
                <span class="badge-bdp text-[10px] font-extrabold px-2.5 py-0.5 rounded-full">BDP</span>
                <h3 class="text-base font-extrabold text-slate-900 mt-2">Bisnis Daring & Pemasaran</h3>
                <p class="text-xs text-slate-500 mt-1 leading-relaxed">E-commerce management, digital marketing, copywriter, retail, dan online sales specialist.</p>
                <a href="<?= base_url('/alumni?jurusan=' . urlencode('Bisnis Daring dan Pemasaran (BDP)')) ?>" class="inline-flex items-center gap-1 text-xs font-bold text-rose-600 mt-4 hover:gap-1.5 transition-all">
                    <span>Lihat Alumni BDP</span>
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                </a>
            </div>

            <!-- 6. Pariwisata -->
            <div class="bg-white rounded-3xl p-6 border border-slate-200/80 hover:shadow-xl hover:border-teal-300 transition-all group">
                <div class="w-12 h-12 rounded-2xl bg-teal-50 text-teal-600 flex items-center justify-center font-bold text-lg mb-4 border border-teal-100 group-hover:scale-110 transition-transform">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3.055 11H5a2 2 0 012 2v1a2 2 0 002 2 2 2 0 012 2v2.945M8 3.935V5.5A2.5 2.5 0 0010.5 8h.5a2 2 0 012 2 2 2 0 104 0 2 2 0 012-2h1.064M15 20.488V18a2 2 0 012-2h3.064"/></svg>
                </div>
                <span class="badge-pariwisata text-[10px] font-extrabold px-2.5 py-0.5 rounded-full">Pariwisata</span>
                <h3 class="text-base font-extrabold text-slate-900 mt-2">Perhotelan & Pariwisata</h3>
                <p class="text-xs text-slate-500 mt-1 leading-relaxed">Hospitality, manajemen front office hotel, tour and travel guide, event organizer.</p>
                <a href="<?= base_url('/alumni?jurusan=' . urlencode('Perhotelan dan Jasa Pariwisata (Pariwisata)')) ?>" class="inline-flex items-center gap-1 text-xs font-bold text-teal-600 mt-4 hover:gap-1.5 transition-all">
                    <span>Lihat Alumni Pariwisata</span>
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                </a>
            </div>
        </div>
    </div>
</section>

<!-- Berita & Informasi Sekolah Section -->
<?php if (!empty($recentNews)): ?>
<section class="py-16 bg-white">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4 mb-10">
            <div>
                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-extrabold bg-indigo-50 text-indigo-700 border border-indigo-200 mb-2">
                    Kabar Terkini
                </span>
                <h2 class="text-2xl sm:text-3xl font-extrabold text-slate-900 tracking-tight">Berita & Agenda Sekolah</h2>
                <p class="text-xs sm:text-sm text-slate-500 mt-1">Informasi kegiatan sekolah, prestasi, dan agenda temu alumni.</p>
            </div>
            <a href="<?= base_url('/berita') ?>" class="inline-flex items-center gap-1.5 text-xs font-bold text-primary-600 hover:text-primary-700 transition-colors">
                <span>Lihat Semua Berita</span>
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
            </a>
        </div>

        <div class="grid md:grid-cols-3 gap-8">
            <?php foreach ($recentNews as $news): ?>
                <article class="group bg-white rounded-3xl overflow-hidden border border-slate-200/80 hover:shadow-xl hover:border-primary-300 transition-all duration-300 flex flex-col justify-between">
                    <div>
                        <!-- Thumbnail -->
                        <div class="aspect-[16/10] bg-slate-100 relative overflow-hidden">
                            <?php if (!empty($news['gambar'])): ?>
                                <img src="<?= base_url('/uploads/berita/' . e($news['gambar'])) ?>" alt="<?= e($news['judul']) ?>" 
                                     class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500">
                            <?php else: ?>
                                <div class="w-full h-full bg-gradient-to-tr from-slate-800 to-primary-900 flex items-center justify-center text-white/30">
                                    <svg class="w-12 h-12" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M19 20H5a2 2 0 01-2-2V6a2 2 0 012-2h10a2 2 0 012 2v1m2 13a2 2 0 01-2-2V7m2 13a2 2 0 002-2V9a2 2 0 00-2-2h-2m-4-3H9M7 16h6M7 8h6v4H7V8z"/></svg>
                                </div>
                            <?php endif; ?>
                            <span class="absolute bottom-3 left-3 px-2.5 py-1 rounded-full bg-slate-900/80 backdrop-blur-md text-[10px] font-bold text-white">
                                <?= format_date($news['created_at'] ?? date('Y-m-d'), 'd M Y') ?>
                            </span>
                        </div>

                        <!-- Content -->
                        <div class="p-6">
                            <h3 class="font-extrabold text-slate-900 text-base group-hover:text-primary-600 transition-colors line-clamp-2 leading-snug">
                                <a href="<?= base_url('/berita/detail?slug=' . rawurlencode($news['slug'])) ?>">
                                    <?= e($news['judul']) ?>
                                </a>
                            </h3>
                            <p class="text-xs text-slate-500 mt-2 line-clamp-3 leading-relaxed">
                                <?= e(truncate(strip_tags($news['konten'] ?? ''), 130)) ?>
                            </p>
                        </div>
                    </div>

                    <div class="px-6 pb-6 pt-2 border-t border-slate-100 flex items-center justify-between text-xs">
                        <span class="text-slate-400 font-medium">Oleh Humas SMK</span>
                        <a href="<?= base_url('/berita/detail?slug=' . rawurlencode($news['slug'])) ?>" class="font-extrabold text-primary-600 hover:text-primary-700 flex items-center gap-1">
                            <span>Baca Lengkap</span>
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                        </a>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    </div>
</section>
<?php endif; ?>

<!-- Call to Action Banner -->
<section class="py-16 bg-slate-900 relative overflow-hidden text-white">
    <div class="absolute inset-0 bg-gradient-to-r from-primary-950/80 via-primary-900/60 to-slate-950"></div>
    <div class="relative max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 text-center space-y-6">
        <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-extrabold bg-white/10 text-slate-200 border border-white/20">
            Komunitas Alumni SMK Pasundan 2
        </span>
        <h2 class="text-3xl sm:text-4xl font-extrabold tracking-tight">
            Sudahkah Anda Terhubung di Portal Alumni?
        </h2>
        <p class="text-slate-300 text-sm sm:text-base max-w-2xl mx-auto leading-relaxed">
            Perbarui data karir Anda, dapatkan akses prioritas ke informasi loker BKK, ajukan legalisir dokumen secara online, dan perkuat jejaring sesama lulusan.
        </p>
        <div class="flex flex-wrap items-center justify-center gap-4 pt-2">
            <a href="<?= base_url('/register') ?>" 
               class="px-8 py-3.5 rounded-full bg-gradient-to-r from-primary-500 to-primary-600 hover:from-primary-600 hover:to-primary-700 text-white font-extrabold text-xs sm:text-sm shadow-xl shadow-primary-500/25 transition-all hover:scale-105">
                Daftar Akun Alumni Baru
            </a>
            <a href="<?= base_url('/login') ?>" 
               class="px-8 py-3.5 rounded-full bg-white/10 hover:bg-white/15 text-white font-extrabold text-xs sm:text-sm border border-white/20 backdrop-blur-md transition-all">
                Masuk ke Portal
            </a>
        </div>
    </div>
</section>

<!-- Chart.js Initialization for Tracer Study Donut Chart -->
<script>
document.addEventListener('DOMContentLoaded', function() {
    const ctx = document.getElementById('tracerDistributionChart');
    if (ctx && typeof Chart !== 'undefined') {
        new Chart(ctx, {
            type: 'doughnut',
            data: {
                labels: ['Bekerja', 'Kuliah / Studi', 'Wirausaha', 'Mencari Kerja'],
                datasets: [{
                    data: [<?= $bekerjaCount ?>, <?= $kuliahCount ?>, <?= $usahaCount ?>, <?= $mencariCount ?>],
                    backgroundColor: [
                        '#10b981', // Emerald
                        '#3b82f6', // Blue
                        '#f59e0b', // Amber
                        '#94a3b8'  // Slate
                    ],
                    borderWidth: 3,
                    borderColor: '#ffffff',
                    hoverOffset: 6
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'bottom',
                        labels: {
                            boxWidth: 12,
                            boxHeight: 12,
                            padding: 14,
                            font: {
                                size: 11,
                                weight: '600'
                            }
                        }
                    }
                },
                cutout: '70%'
            }
        });
    }
});
</script>

<?php require_once __DIR__ . '/../../templates/footer.php'; ?>

