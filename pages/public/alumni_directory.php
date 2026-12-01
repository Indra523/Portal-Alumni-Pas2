<?php

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../lib/functions.php';

$pageTitle = 'Jejaring Alumni';
$db = db();
$directoryUrl = base_url('/alumni');
$readQuery = static fn (string $key): string => trim((string) filter_input(INPUT_GET, $key));
$careers = [
    'bekerja' => 'Bekerja',
    'kuliah' => 'Melanjutkan studi',
    'wirausaha' => 'Berwirausaha',
    'mencari_kerja' => 'Mencari kerja',
    'lainnya' => 'Lainnya',
];

$search = $readQuery('q');
$year = max(0, (int) $readQuery('tahun'));
$program = $readQuery('jurusan');
$status = $readQuery('status');
$status = array_key_exists($status, $careers) ? $status : '';
$view = $readQuery('view') === 'table' ? 'table' : 'grid';

$filters = array_filter(
    ['q' => $search, 'jurusan' => $program, 'tahun' => $year, 'status' => $status],
    static fn ($value): bool => $value !== '' && $value !== 0
);
$viewQuery = $view === 'table' ? ['view' => $view] : [];
$resultsUrl = static function (array $query) use ($directoryUrl): string {
    return $directoryUrl . ($query ? '?' . http_build_query($query) : '') . '#hasil-alumni';
};

$publicProfiles = "FROM alumni a JOIN users u ON u.id = a.user_id
                   WHERE a.is_public = 1 AND u.status = 'active' AND u.role = 'alumni'";
$options = $db->select("SELECT DISTINCT a.jurusan, a.tahun_lulus $publicProfiles");
$programs = array_values(array_unique(array_filter(array_column($options, 'jurusan'))));
if ($program !== '' && !in_array($program, $programs, true)) {
    $programs[] = $program;
}
natcasesort($programs);
$years = array_values(array_unique(array_filter(array_map('intval', array_column($options, 'tahun_lulus')))));
if ($year > 0 && !in_array($year, $years, true)) {
    $years[] = $year;
}
rsort($years, SORT_NUMERIC);

$where = $publicProfiles;
$params = [];
if ($search !== '') {
    $where .= ' AND (a.nama_lengkap LIKE ? OR a.posisi LIKE ? OR a.nama_perusahaan LIKE ? OR a.nama_pt LIKE ? OR a.nama_usaha LIKE ?)';
    $params = array_fill(0, 5, '%' . $search . '%');
}
foreach (['jurusan' => $program, 'tahun_lulus' => $year, 'status_utama' => $status] as $column => $value) {
    if ($value !== '' && $value !== 0) {
        $where .= " AND a.$column = ?";
        $params[] = $value;
    }
}

$perPage = 12;
$total = $db->count("SELECT COUNT(*) $where", $params);
$totalPages = max(1, (int) ceil($total / $perPage));
$page = min($totalPages, max(1, (int) $readQuery('page')));
$offset = ($page - 1) * $perPage;
$profiles = $db->select(
    "SELECT a.nama_lengkap, a.foto_profil, a.tahun_lulus, a.jurusan, a.status_utama,
            a.nama_perusahaan, a.posisi, a.nama_pt, a.jurusan_pt, a.nama_usaha
     $where
     ORDER BY a.tahun_lulus DESC, a.nama_lengkap ASC, a.id ASC
     LIMIT ? OFFSET ?",
    [...$params, $perPage, $offset]
);

foreach ($profiles as &$profile) {
    $career = $profile['status_utama'] ?? '';
    [$role, $organization] = match ($career) {
        'bekerja' => [$profile['posisi'], $profile['nama_perusahaan']],
        'kuliah' => [$profile['jurusan_pt'], $profile['nama_pt']],
        'wirausaha' => [null, $profile['nama_usaha']],
        default => [null, null],
    };
    $profile['affiliation'] = implode(' · ', array_filter([$role, $organization]));
    $profile['career_label'] = $careers[$career] ?? 'Status belum diisi';
    $profile['career_key'] = isset($careers[$career]) ? $career : 'unknown';
    $profile['avatar_url'] = '';
    $photo = basename(str_replace('\\', '/', (string) $profile['foto_profil']));
    if ($photo !== '' && $photo !== '.' && $photo !== '..'
        && is_file(__DIR__ . '/../../uploads/avatars/' . $photo)) {
        $profile['avatar_url'] = base_url('/uploads/avatars/' . rawurlencode($photo));
    }
}
unset($profile);

require_once __DIR__ . '/../../templates/header.php';
?>

<div class="alumni-directory">
    <section class="directory-hero" aria-labelledby="directory-title">
        <div class="directory-wrap directory-hero-inner">
            <div class="directory-intro">
                <p class="directory-school">SMK Pasundan 2 Bandung</p>
                <h1 id="directory-title">Jejaring Alumni</h1>
                <p>Cari teman seangkatan dan kenali perjalanan alumni dalam dunia kerja, studi, dan wirausaha.</p>
            </div>
            <img class="directory-school-photo" src="<?= e(base_url('/assets/img/carousel/carou1.webp')) ?>"
                 width="1280" height="960" alt="Siswa berbaris di halaman SMK Pasundan 2 Bandung"
                 fetchpriority="high">
        </div>
    </section>

    <div class="directory-wrap directory-content">
        <search aria-label="Pencarian dan filter alumni">
            <form class="directory-filters" method="get" action="<?= e($resultsUrl([])) ?>">
                <?php if ($view === 'table'): ?>
                    <input type="hidden" name="view" value="table">
                <?php endif; ?>

                <div class="directory-field directory-query">
                    <label for="directory-search">Cari alumni</label>
                    <div class="directory-search-input">
                        <svg aria-hidden="true" width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round">
                            <circle cx="11" cy="11" r="7"/><path d="m16 16 4 4"/>
                        </svg>
                        <input type="search" id="directory-search" name="q" value="<?= e($search) ?>"
                               placeholder="Nama, profesi, atau tempat kerja">
                    </div>
                </div>

                <div class="directory-field directory-program">
                    <label for="directory-program">Jurusan</label>
                    <select id="directory-program" name="jurusan">
                        <option value="">Semua jurusan</option>
                        <?php foreach ($programs as $option): ?>
                            <option value="<?= e($option) ?>"<?= $program === $option ? ' selected' : '' ?>><?= e($option) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="directory-field">
                    <label for="directory-year">Tahun lulus</label>
                    <select id="directory-year" name="tahun">
                        <option value="">Semua tahun</option>
                        <?php foreach ($years as $option): ?>
                            <option value="<?= $option ?>"<?= $year === $option ? ' selected' : '' ?>><?= $option ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="directory-field">
                    <label for="directory-status">Status karier</label>
                    <select id="directory-status" name="status">
                        <option value="">Semua status</option>
                        <?php foreach ($careers as $key => $label): ?>
                            <option value="<?= e($key) ?>"<?= $status === $key ? ' selected' : '' ?>><?= e($label) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <button class="directory-button" type="submit">Cari</button>
            </form>
        </search>

        <section class="directory-results" aria-labelledby="hasil-alumni">
            <div class="directory-results-heading">
                <div>
                    <h2 id="hasil-alumni"><?= number_format($total, 0, ',', '.') ?> profil alumni</h2>
                    <p>Menampilkan profil yang dipublikasikan oleh alumni.</p>
                    <?php if ($filters && $total > 0): ?>
                        <a class="directory-reset" href="<?= e($resultsUrl($viewQuery)) ?>">Hapus filter</a>
                    <?php endif; ?>
                </div>

                <?php if ($total > 0): ?>
                    <nav class="directory-view" aria-label="Tampilan hasil">
                        <?php
                        $modeQuery = $filters + ($page > 1 ? ['page' => $page] : []);
                        foreach (['grid' => 'Profil', 'table' => 'Tabel'] as $mode => $label):
                        ?>
                            <a href="<?= e($resultsUrl($modeQuery + ['view' => $mode])) ?>"
                               <?= $mode === $view ? 'aria-current="page"' : '' ?>><?= e($label) ?></a>
                        <?php endforeach; ?>
                    </nav>
                <?php endif; ?>
            </div>

            <?php if (!$profiles): ?>
                <div class="directory-empty">
                    <h3><?= $filters ? 'Tidak ada profil yang cocok' : 'Belum ada profil publik' ?></h3>
                    <?php if ($filters): ?>
                        <p>Coba kata kunci lain atau hapus filter untuk melihat semua profil.</p>
                        <a class="directory-button" href="<?= e($resultsUrl($viewQuery)) ?>">Hapus filter</a>
                    <?php endif; ?>
                </div>

            <?php elseif ($view === 'table'): ?>
                <p class="directory-table-hint">Geser tabel untuk melihat kolom lainnya.</p>
                <div class="directory-table-scroll" role="region" aria-label="Tabel profil alumni" tabindex="0">
                    <table class="directory-table">
                        <caption class="sr-only">Profil alumni yang cocok dengan pencarian</caption>
                        <thead>
                            <tr>
                                <th scope="col">Nama alumni</th>
                                <th scope="col">Jurusan</th>
                                <th scope="col">Tahun lulus</th>
                                <th scope="col">Status karier</th>
                                <th scope="col">Pekerjaan, studi, atau usaha</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($profiles as $profile): ?>
                                <tr>
                                    <th scope="row"><?= e($profile['nama_lengkap']) ?></th>
                                    <td><?= e($profile['jurusan']) ?></td>
                                    <td><?= e((string) $profile['tahun_lulus']) ?></td>
                                    <td><span class="directory-career" data-career="<?= e($profile['career_key']) ?>"><?= e($profile['career_label']) ?></span></td>
                                    <td><?= e($profile['affiliation'] ?: '—') ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

            <?php else: ?>
                <ul class="directory-profiles" role="list">
                    <?php foreach ($profiles as $profile): ?>
                        <li class="directory-profile">
                            <span class="directory-avatar" aria-hidden="true">
                                <?php if ($profile['avatar_url']): ?>
                                    <img src="<?= e($profile['avatar_url']) ?>" width="56" height="56" alt=""
                                         loading="lazy" decoding="async">
                                <?php else: ?>
                                    <?= e(getInitials($profile['nama_lengkap'])) ?>
                                <?php endif; ?>
                            </span>
                            <div class="directory-profile-main">
                                <h3><?= e($profile['nama_lengkap']) ?></h3>
                                <p><?= e($profile['jurusan']) ?> <span class="directory-year">Lulus <?= e((string) $profile['tahun_lulus']) ?></span></p>
                            </div>
                            <div class="directory-profile-career">
                                <span class="directory-career" data-career="<?= e($profile['career_key']) ?>"><?= e($profile['career_label']) ?></span>
                                <?php if ($profile['affiliation'] !== ''): ?>
                                    <p><?= e($profile['affiliation']) ?></p>
                                <?php endif; ?>
                            </div>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>

            <?php if ($totalPages > 1): ?>
                <nav class="directory-pagination" aria-label="Halaman hasil alumni">
                    <?php $pageQuery = $filters + $viewQuery; ?>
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
    </div>
</div>

<?php require_once __DIR__ . '/../../templates/footer.php'; ?>
