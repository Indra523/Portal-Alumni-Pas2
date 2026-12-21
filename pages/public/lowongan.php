<?php

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../lib/functions.php';
require_once __DIR__ . '/../../lib/jobs.php';

$pageTitle = 'Lowongan Kerja & Magang';
$db = db();
$boardUrl = base_url('/lowongan');
$readQuery = static fn (string $key): string => trim((string) filter_input(INPUT_GET, $key));
$workTypes = ['fulltime' => 'Full-time', 'parttime' => 'Part-time', 'magang' => 'Magang', 'kontrak' => 'Kontrak'];
$sortOptions = ['newest' => 'Terbaru', 'deadline' => 'Tenggat terdekat', 'salary' => 'Gaji tertinggi'];

$search = $readQuery('q');
$type = $readQuery('tipe');
$type = array_key_exists($type, $workTypes) ? $type : '';
$sort = $readQuery('sort');
$sort = array_key_exists($sort, $sortOptions) ? $sort : 'newest';
$status = $readQuery('status');
$status = in_array($status, ['closed', 'all'], true) ? $status : 'open';
$hasFilters = $search !== '' || $type !== '';

$criteria = array_filter(
    ['q' => $search, 'tipe' => $type, 'sort' => $sort === 'newest' ? '' : $sort],
    static fn (string $value): bool => $value !== ''
);
$statusQuery = $status === 'open' ? [] : ['status' => $status];
$resultsUrl = static function (array $query) use ($boardUrl): string {
    return $boardUrl . ($query ? '?' . http_build_query($query) : '') . '#hasil-lowongan';
};

$openRule = "(l.status = 'active' AND (l.deadline IS NULL OR l.deadline >= CURDATE()))";
$where = "WHERE l.status IN ('active', 'closed')";
$where .= match ($status) {
    'open' => " AND $openRule",
    'closed' => " AND NOT $openRule",
    default => '',
};

$params = [];
if ($search !== '') {
    $where .= ' AND (l.judul LIKE ? OR p.nama_perusahaan LIKE ? OR l.lokasi LIKE ? OR l.posisi LIKE ?)';
    $params = array_fill(0, 4, '%' . $search . '%');
}
if ($type !== '') {
    $where .= ' AND l.tipe_kerja = ?';
    $params[] = $type;
}

$priorityOrder = match ($sort) {
    'deadline' => '(l.deadline IS NULL), l.deadline ASC, ',
    'salary' => 'COALESCE(NULLIF(l.gaji_max, 0), NULLIF(l.gaji_min, 0)) DESC, ',
    default => '',
};

$source = 'FROM lowongan l LEFT JOIN perusahaan p ON l.perusahaan_id = p.id';
$total = $db->count("SELECT COUNT(*) $source $where", $params);
$perPage = 9;
$totalPages = max(1, (int) ceil($total / $perPage));
$page = min($totalPages, max(1, (int) $readQuery('page')));
$offset = ($page - 1) * $perPage;
$jobs = $db->select(
    "SELECT l.id, l.perusahaan_id, l.judul, l.gambar AS job_gambar, l.lokasi, l.tipe_kerja, l.gaji_min, l.gaji_max, l.deadline,
            $openRule AS is_open, DATEDIFF(l.deadline, CURDATE()) AS days_left,
            p.nama_perusahaan, p.logo AS company_logo
     $source $where
     ORDER BY $priorityOrder l.created_at DESC, l.id DESC
     LIMIT ? OFFSET ?",
    [...$params, $perPage, $offset]
);

$resultsTitle = match ($status) {
    'closed' => 'Arsip lowongan',
    'all' => 'Semua lowongan',
    default => 'Lowongan terbuka',
};
$emptyTitle = match (true) {
    $hasFilters => 'Tidak ada lowongan yang cocok',
    $status === 'closed' => 'Belum ada lowongan di arsip',
    default => 'Belum ada lowongan terbuka',
};
$isPartnerUser = getUserRole() === 'perusahaan';
$partnerUrl = $isPartnerUser ? '/perusahaan/lowongan/tambah' : '/login';

require_once __DIR__ . '/../../templates/header.php';
?>

<div class="job-board">
    <section class="job-board-hero" aria-labelledby="job-board-title">
        <div class="job-board-wrap">
            <p class="job-board-bkk">Bursa Kerja Khusus</p>
            <h1 id="job-board-title">Lowongan Kerja &amp; Magang</h1>
            <p>Cari peluang kerja dan magang dari BKK SMK Pasundan 2 Bandung.</p>

            <search aria-label="Pencarian dan filter lowongan">
                <form class="job-board-filters" method="get" action="<?= e($resultsUrl([])) ?>">
                    <?php if ($status !== 'open'): ?>
                        <input type="hidden" name="status" value="<?= e($status) ?>">
                    <?php endif; ?>

                    <div class="job-board-field job-board-query">
                        <label for="job-board-search">Cari lowongan</label>
                        <div class="job-board-search-input">
                            <svg aria-hidden="true" width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round">
                                <circle cx="11" cy="11" r="7"/><path d="m16 16 4 4"/>
                            </svg>
                            <input type="search" id="job-board-search" name="q" value="<?= e($search) ?>"
                                   placeholder="Posisi, perusahaan, atau kota">
                        </div>
                    </div>

                    <div class="job-board-field">
                        <label for="job-board-type">Tipe kerja</label>
                        <select id="job-board-type" name="tipe">
                            <option value="">Semua tipe</option>
                            <?php foreach ($workTypes as $value => $label): ?>
                                <option value="<?= e($value) ?>"<?= $type === $value ? ' selected' : '' ?>><?= e($label) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="job-board-field">
                        <label for="job-board-sort">Urutkan</label>
                        <select id="job-board-sort" name="sort">
                            <?php foreach ($sortOptions as $value => $label): ?>
                                <option value="<?= e($value) ?>"<?= $sort === $value ? ' selected' : '' ?>><?= e($label) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <button class="job-board-button" type="submit">Cari</button>
                </form>
            </search>
        </div>
    </section>

    <div class="job-board-wrap job-board-content">
        <section aria-labelledby="hasil-lowongan">
            <div class="job-board-results">
                <div>
                    <h2 id="hasil-lowongan"><?= e($resultsTitle) ?></h2>
                    <p>
                        <?= number_format($total, 0, ',', '.') ?> lowongan
                        <?= $hasFilters ? 'sesuai pencarian' : ($status === 'closed' ? 'di arsip' : 'tersedia') ?>
                        <?php if ($criteria && $total > 0): ?>
                            <a class="job-board-text-link" href="<?= e($resultsUrl($statusQuery)) ?>">Reset filter</a>
                        <?php endif; ?>
                    </p>
                </div>
                <?php if ($status === 'open'): ?>
                    <a class="job-board-text-link" href="<?= e($resultsUrl($criteria + ['status' => 'closed'])) ?>">Lihat arsip</a>
                <?php else: ?>
                    <a class="job-board-text-link" href="<?= e($resultsUrl($criteria)) ?>">Lihat lowongan terbuka</a>
                <?php endif; ?>
            </div>

            <?php if (!$jobs): ?>
                <div class="job-board-empty">
                    <h3><?= e($emptyTitle) ?></h3>
                    <?php if ($hasFilters): ?>
                        <p>Coba kata kunci lain atau reset filter untuk melihat semua hasil.</p>
                        <a class="job-board-button" href="<?= e($resultsUrl($statusQuery)) ?>">Reset filter</a>
                    <?php elseif ($status === 'open'): ?>
                        <p>Cek kembali nanti untuk lowongan terbaru dari BKK.</p>
                    <?php endif; ?>
                </div>
            <?php else: ?>
                <ul class="job-board-list" role="list">
                    <?php foreach ($jobs as $job): ?>
                        <?php
                        $detailUrl = base_url('/lowongan/detail?id=' . (int) $job['id']);
                        $companyName = trim((string) $job['nama_perusahaan']) ?: 'BKK SMK Pasundan 2 Bandung';
                        $markUrl = jobCompanyMarkUrl($job['company_logo'] ?? null, $job['perusahaan_id'] ?? null);
                        $posterUrl = jobPosterUrl($job['job_gambar'] ?? null);
                        $salaryMin = (float) $job['gaji_min'] > 0 ? $job['gaji_min'] : null;
                        $salaryMax = (float) $job['gaji_max'] > 0 ? $job['gaji_max'] : null;
                        $hasSalary = $salaryMin !== null || $salaryMax !== null;
                        $salary = $hasSalary
                            ? str_replace(' - ', ' – ', format_salary_range($salaryMin, $salaryMax))
                            : 'Belum dicantumkan';
                        $closingToday = $job['is_open'] && $job['days_left'] !== null && (int) $job['days_left'] === 0;
                        ?>
                        <li class="job-board-row">
                            <div class="job-board-summary">
                                <span class="job-board-company-mark" aria-hidden="true">
                                    <?php if ($markUrl): ?>
                                        <img src="<?= e($markUrl) ?>" alt=""
                                             width="40" height="40" loading="lazy" decoding="async">
                                    <?php else: ?>
                                        <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round">
                                            <rect x="3" y="7" width="18" height="14" rx="2"/>
                                            <path d="M8 7V5a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2M3 12a26 26 0 0 0 18 0m-9 1v2"/>
                                        </svg>
                                    <?php endif; ?>
                                </span>

                                <div>
                                    <h3><?= e($job['judul']) ?></h3>
                                    <p class="job-board-company"><?= e($companyName) ?></p>
                                    <p class="job-board-meta">
                                        <span><?= e(trim((string) $job['lokasi']) ?: 'Lokasi belum dicantumkan') ?></span>
                                        <?php if (isset($workTypes[$job['tipe_kerja']])): ?>
                                            <span class="job-board-type"><?= e($workTypes[$job['tipe_kerja']]) ?></span>
                                        <?php endif; ?>
                                    </p>
                                    <?php if ($posterUrl): ?>
                                        <a class="job-board-poster-thumb" href="<?= e($detailUrl) ?>" tabindex="-1" aria-hidden="true">
                                            <img src="<?= e($posterUrl) ?>" alt="" width="240" height="135" loading="lazy" decoding="async">
                                        </a>
                                    <?php endif; ?>
                                </div>
                            </div>

                            <dl class="job-board-facts">
                                <div>
                                    <dt>Gaji</dt>
                                    <dd class="<?= $hasSalary ? 'job-board-salary' : 'job-board-unspecified' ?>"><?= e($salary) ?></dd>
                                </div>
                                <div>
                                    <dt>Batas lamaran</dt>
                                    <dd>
                                        <?php if (!$job['is_open']): ?>
                                            <span class="job-board-closed">Ditutup</span>
                                        <?php elseif ($closingToday): ?>
                                            <span class="job-board-today">Hari terakhir</span>
                                        <?php endif; ?>
                                        <?php if ($job['deadline']): ?>
                                            <time datetime="<?= e($job['deadline']) ?>"><?= e(format_date($job['deadline'], 'j F Y')) ?></time>
                                        <?php elseif ($job['is_open']): ?>
                                            <span class="job-board-unspecified">Tanpa tenggat</span>
                                        <?php endif; ?>
                                    </dd>
                                </div>
                            </dl>

                            <a class="job-board-detail" href="<?= e($detailUrl) ?>"
                               aria-label="Lihat detail <?= e($job['judul']) ?> di <?= e($companyName) ?>">
                                Lihat detail
                                <svg aria-hidden="true" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M4 12h15m-6-6 6 6-6 6"/>
                                </svg>
                            </a>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>

            <?php if ($totalPages > 1): ?>
                <nav class="job-board-pagination" aria-label="Halaman hasil lowongan">
                    <?php $pageQuery = $criteria + $statusQuery; ?>
                    <?php if ($page > 1): ?>
                        <a href="<?= e($resultsUrl($pageQuery + ['page' => $page - 1])) ?>" rel="prev">Sebelumnya</a>
                    <?php endif; ?>
                    <span>Halaman <?= $page ?> dari <?= $totalPages ?></span>
                    <?php if ($page < $totalPages): ?>
                        <a href="<?= e($resultsUrl($pageQuery + ['page' => $page + 1])) ?>" rel="next">Berikutnya</a>
                    <?php endif; ?>
                </nav>
            <?php endif; ?>
        </section>

        <aside class="job-board-partners" aria-labelledby="job-board-partners">
            <h2 id="job-board-partners">Untuk perusahaan</h2>
            <a class="job-board-text-link" href="<?= e(base_url($partnerUrl)) ?>"><?= $isPartnerUser ? 'Pasang lowongan' : 'Masuk Mitra BKK (akun dibuat Admin)' ?> <span aria-hidden="true">→</span></a>
        </aside>
    </div>
</div>

<?php require_once __DIR__ . '/../../templates/footer.php'; ?>
