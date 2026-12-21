<?php
require_once __DIR__ . '/../lib/jobs.php';
$jobTypes = [
    'fulltime' => 'Full Time',
    'parttime' => 'Part Time',
    'magang' => 'Magang / PKL',
    'kontrak' => 'Kontrak',
];
$jobIcons = [
    'location' => 'M20 10c0 5-8 11-8 11S4 15 4 10a8 8 0 1 1 16 0Z M12 13a3 3 0 1 0 0-6 3 3 0 0 0 0 6Z',
    'type' => 'M8 7V5a1 1 0 0 1 1-1h6a1 1 0 0 1 1 1v2 M3 11l9 3 9-3 M3 7h18v13H3z',
    'salary' => 'M3 7l14-4 2 4 M20 7H4a2 2 0 0 0-2 2v10a2 2 0 0 0 2 2h16a1 1 0 0 0 1-1v-3 M21 12V8a1 1 0 0 0-1-1 M22 12h-5a2.5 2.5 0 0 0 0 5h5z',
    'calendar' => 'M7 3v4m10-4v4M3 9h18M5 5h14a2 2 0 0 1 2 2v12a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V7a2 2 0 0 1 2-2Zm2 8h.01M12 13h.01m5 0h.01M7 17h.01M12 17h.01m5 0h.01',
    'arrow' => 'M4 12h15m-6-6 6 6-6 6',
];
$salaryInMillions = static fn (float $amount): string =>
    rtrim(rtrim(number_format($amount / 1000000, 1, ',', '.'), '0'), ',');
?>
<section class="home-jobs" aria-labelledby="home-jobs-title">
    <div class="home-jobs-inner">
        <div class="home-jobs-heading">
            <div class="home-jobs-heading-content">
                <svg class="home-jobs-heading-icon" aria-hidden="true" viewBox="0 0 56 52" fill="none">
                    <rect x="19" y="4" width="18" height="12" rx="4" stroke="currentColor" stroke-width="4"/>
                    <rect x="2" y="11" width="52" height="39" rx="5" fill="currentColor"/>
                    <path d="M2 29h52" stroke="#f7faff" stroke-width="3"/>
                    <circle cx="28" cy="29" r="5.5" fill="currentColor" stroke="#f7faff" stroke-width="3"/>
                </svg>
                <div>
                    <h2 id="home-jobs-title">Lowongan Terbaru</h2>
                    <p>Temukan peluang karier terbaik dari perusahaan dan industri terpercaya.</p>
                </div>
            </div>
            <a class="home-jobs-all" href="<?= e(base_url('/lowongan')) ?>">
                Lihat Semua Lowongan
                <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="<?= $jobIcons['arrow'] ?>"/></svg>
            </a>
        </div>
        <?php if ($recentJobs): ?>
            <div class="home-jobs-carousel" data-jobs-carousel>
                <button class="home-jobs-arrow home-jobs-previous" type="button" aria-label="Lowongan sebelumnya" aria-controls="home-jobs-track" data-jobs-step="-1" disabled>
                    <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><path d="m15 5-7 7 7 7"/></svg>
                </button>
                <ul id="home-jobs-track" class="home-jobs-track" aria-label="Daftar lowongan aktif">
                    <?php foreach ($recentJobs as $job): ?>
                        <?php
                        $jobId = (int) $job['id'];
                        $companyName = trim((string) ($job['nama_perusahaan'] ?? '')) ?: 'BKK SMK Pasundan 2 Bandung';
                        $markUrl = jobCompanyMarkUrl($job['company_logo'] ?? null, $job['perusahaan_id'] ?? null);
                        $posterUrl = jobPosterUrl($job['job_gambar'] ?? null);
                        $minSalary = (float) $job['gaji_min'] > 0 ? $job['gaji_min'] : null;
                        $maxSalary = (float) $job['gaji_max'] > 0 ? $job['gaji_max'] : null;
                        $canUseMillions = $minSalary >= 1000000 && $maxSalary >= 1000000
                            && fmod((float) $minSalary, 100000) === 0.0 && fmod((float) $maxSalary, 100000) === 0.0;
                        $salary = match (true) {
                            $canUseMillions => 'Rp' . $salaryInMillions((float) $minSalary) . '–'
                                . $salaryInMillions((float) $maxSalary) . ' juta',
                            $minSalary !== null || $maxSalary !== null => format_salary_range($minSalary, $maxSalary),
                            default => 'Gaji belum dicantumkan',
                        };
                        $details = [
                            'location' => trim((string) ($job['lokasi'] ?? '')) ?: 'Lokasi belum dicantumkan',
                            'type' => $jobTypes[$job['tipe_kerja'] ?? ''] ?? 'Jenis kerja belum dicantumkan',
                            'salary' => $salary,
                        ];
                        ?>
                        <li class="home-job">
                            <a class="home-job-card" href="<?= e(base_url('/lowongan/detail?id=' . $jobId)) ?>"
                               aria-labelledby="home-job-<?= $jobId ?>" aria-describedby="home-job-employer-<?= $jobId ?>">
                                <?php if ($posterUrl): ?>
                                    <div class="home-job-poster">
                                        <img src="<?= e($posterUrl) ?>" alt="" width="640" height="360" loading="lazy" decoding="async">
                                    </div>
                                <?php endif; ?>
                                <div class="home-job-content">
                                    <div class="home-job-company-mark">
                                        <?php if ($markUrl): ?>
                                            <img src="<?= e($markUrl) ?>" alt="" width="120" height="36" loading="lazy" decoding="async">
                                        <?php else: ?>
                                            <span class="home-job-logo-placeholder" aria-hidden="true">
                                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="<?= $jobIcons['type'] ?>"/></svg>
                                            </span>
                                        <?php endif; ?>
                                        <span class="home-job-status">Aktif</span>
                                    </div>
                                    <h3 id="home-job-<?= $jobId ?>"><?= e($job['judul']) ?></h3>
                                    <p class="home-job-employer" id="home-job-employer-<?= $jobId ?>"><?= e($companyName) ?></p>
                                    <div class="home-job-metadata">
                                        <?php foreach ($details as $kind => $detail): ?>
                                            <p<?= $kind === 'salary' ? ' class="home-job-salary"' : '' ?>>
                                                <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="<?= $jobIcons[$kind] ?>"/></svg>
                                                <span><?= e($detail) ?></span>
                                            </p>
                                        <?php endforeach; ?>
                                    </div>
                                </div>
                                <div class="home-job-deadline">
                                    <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="<?= $jobIcons['calendar'] ?>"/></svg>
                                    <span><?= $job['deadline'] ? 'Deadline: ' . e(format_date($job['deadline'], 'd M Y')) : 'Batas belum dicantumkan' ?></span>
                                    <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="<?= $jobIcons['arrow'] ?>"/></svg>
                                </div>
                            </a>
                        </li>
                    <?php endforeach; ?>
                </ul>
                <button class="home-jobs-arrow home-jobs-next" type="button" aria-label="Lowongan berikutnya" aria-controls="home-jobs-track" data-jobs-step="1" disabled>
                    <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><path d="m9 5 7 7-7 7"/></svg>
                </button>
            </div>
        <?php else: ?>
            <p class="home-jobs-empty">Belum ada lowongan aktif dari Bursa Kerja Khusus.</p>
        <?php endif; ?>
    </div>
</section>
