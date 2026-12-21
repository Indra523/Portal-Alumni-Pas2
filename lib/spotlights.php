<?php

const SPOTLIGHT_OFFICIAL_PROGRAMS = [
    'Teknik Pemesinan (TM)',
    'Teknik Audio Video (TAV)',
    'Teknik Kendaraan Ringan Otomotif (TKRO)',
    'Teknik Jaringan Komputer dan Telekomunikasi (TJKT)',
    'Teknik Sepeda Motor (TSM)',
];

const SPOTLIGHT_PROGRAM_FILTERS = [
    'tm' => [
        'short' => 'Teknik Pemesinan (TM)',
        'patterns' => ['Pemesinan', '(TM)'],
    ],
    'tav' => [
        'short' => 'Teknik Audio Video (TAV)',
        'patterns' => ['Audio Video', '(TAV)'],
    ],
    'tkro' => [
        'short' => 'TKRO',
        'patterns' => ['Kendaraan Ringan', 'TKRO'],
    ],
    'tjkt' => [
        'short' => 'TJKT',
        'patterns' => ['Jaringan Komputer', 'TJKT', 'TKJ'],
    ],
    'tsm' => [
        'short' => 'Teknik Sepeda Motor (TSM)',
        'patterns' => ['Sepeda Motor', '(TSM)'],
    ],
];

function spotlightTableAvailable(): bool {
    static $available = null;
    return $available ??= (bool) db()->selectOne(
        'SELECT 1 FROM INFORMATION_SCHEMA.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ?',
        ['alumni_spotlights']
    );
}

function spotlightDemoAssetFilename(?string $photo): ?string {
    $file = trim((string) ($photo ?? ''));
    if ($file !== '' && preg_match('/\Ademo-[a-z0-9-]+\.(?:webp|jpe?g|png)\z/i', $file)) {
        if (is_file(__DIR__ . '/../assets/img/kiprah/' . $file)) {
            return $file;
        }
    }
    return null;
}

function spotlightPhotoUrl(?string $photo, string $slug): ?string {
    $demo = spotlightDemoAssetFilename($photo);
    if ($demo !== null) {
        return base_url('/assets/img/kiprah/' . rawurlencode($demo));
    }
    if (spotlightPhotoExtension($photo) !== null) {
        return base_url('/kiprah-alumni/foto?slug=' . rawurlencode($slug));
    }
    return null;
}

function spotlightPhotoExtension(?string $photo): ?string {
    return $photo !== null && preg_match('/^[a-f0-9]{32}\.(jpg|png|webp)$/D', $photo, $parts) ? $parts[1] : null;
}

function spotlightUploadPath(): string {
    $config = require __DIR__ . '/../config/config.php';
    return dirname(rtrim($config['upload_cv_dir'], '/\\')) . '/kiprah';
}

function spotlightDetailUrl(string $slug): string {
    return base_url('/kiprah-alumni/detail?slug=' . rawurlencode($slug));
}

function spotlightAchievementsList(?string $achievements): array {
    $raw = trim((string) ($achievements ?? ''));
    if ($raw === '') {
        return [];
    }
    return array_values(array_filter(
        array_map('trim', preg_split('/\R/u', $raw) ?: []),
        static fn(string $line): bool => $line !== ''
    ));
}

function spotlightReadingMinutes(array $row): int {
    $text = trim(
        (string) ($row['summary'] ?? '') . ' ' .
        (string) ($row['story'] ?? '') . ' ' .
        (string) ($row['achievements'] ?? '')
    );
    $words = $text === '' ? 0 : count(preg_split('/\s+/u', $text, -1, PREG_SPLIT_NO_EMPTY) ?: []);
    return max(1, (int) ceil($words / 180));
}

function spotlightBuildPublicFilter(string $jurusan, string $search): array {
    $where = "WHERE status = 'published'";
    $params = [];

    if ($jurusan !== '' && isset(SPOTLIGHT_PROGRAM_FILTERS[$jurusan])) {
        $likes = [];
        foreach (SPOTLIGHT_PROGRAM_FILTERS[$jurusan]['patterns'] as $pattern) {
            $likes[] = 'program LIKE ?';
            $params[] = '%' . $pattern . '%';
        }
        $where .= ' AND (' . implode(' OR ', $likes) . ')';
    }

    if ($search !== '') {
        $term = '%' . strtr($search, ['=' => '==', '%' => '=%', '_' => '=_']) . '%';
        $where .= " AND (name LIKE ? ESCAPE '=' OR headline LIKE ? ESCAPE '=' OR field LIKE ? ESCAPE '=' OR program LIKE ? ESCAPE '=' OR summary LIKE ? ESCAPE '=')";
        array_push($params, $term, $term, $term, $term, $term);
    }

    return [$where, $params];
}

function spotlightPublishedList(int $limit, int $offset = 0, bool $featuredOnly = false): array {
    if (!spotlightTableAvailable()) {
        return [];
    }
    $featuredFilter = $featuredOnly ? 'AND featured = 1' : '';
    return db()->select("
        SELECT id, slug, name, program, graduation_year, field, headline, summary, story, achievements, photo, featured, is_demo, created_at
        FROM alumni_spotlights
        WHERE status = 'published' $featuredFilter
        ORDER BY featured DESC, created_at DESC, id DESC
        LIMIT $limit OFFSET $offset
    ");
}

function spotlightFilteredCount(string $jurusan = '', string $search = ''): int {
    if (!spotlightTableAvailable()) {
        return 0;
    }
    [$where, $params] = spotlightBuildPublicFilter($jurusan, $search);
    return (int) db()->count("SELECT COUNT(*) FROM alumni_spotlights $where", $params);
}

function spotlightFilteredList(string $jurusan, string $search, int $limit, int $offset = 0): array {
    if (!spotlightTableAvailable()) {
        return [];
    }
    [$where, $params] = spotlightBuildPublicFilter($jurusan, $search);
    return db()->select(
        "SELECT id, slug, name, program, graduation_year, field, headline, summary, story, achievements, photo, featured, is_demo, created_at
         FROM alumni_spotlights
         $where
         ORDER BY featured DESC, created_at DESC, id DESC
         LIMIT ? OFFSET ?",
        [...$params, $limit, $offset]
    );
}

function spotlightRelatedPublished(int $excludeId, int $limit = 3): array {
    if (!spotlightTableAvailable()) {
        return [];
    }
    return db()->select(
        "SELECT id, slug, name, program, graduation_year, field, headline, summary, photo, featured, is_demo
         FROM alumni_spotlights
         WHERE status = 'published' AND id != ?
         ORDER BY featured DESC, created_at DESC, id DESC
         LIMIT ?",
        [$excludeId, $limit]
    );
}

function spotlightAdminStats(): array {
    if (!spotlightTableAvailable()) {
        return ['total' => 0, 'published' => 0, 'featured' => 0, 'draft' => 0, 'archived' => 0];
    }
    $row = db()->selectOne("
        SELECT COUNT(*) AS total,
               COUNT(CASE WHEN status = 'published' THEN 1 END) AS published,
               COUNT(CASE WHEN status = 'published' AND featured = 1 THEN 1 END) AS featured,
               COUNT(CASE WHEN status = 'draft' THEN 1 END) AS draft,
               COUNT(CASE WHEN status = 'archived' THEN 1 END) AS archived
        FROM alumni_spotlights
    ");
    return [
        'total' => (int) ($row['total'] ?? 0),
        'published' => (int) ($row['published'] ?? 0),
        'featured' => (int) ($row['featured'] ?? 0),
        'draft' => (int) ($row['draft'] ?? 0),
        'archived' => (int) ($row['archived'] ?? 0),
    ];
}

function spotlightBySlug(mixed $slug, bool $includeUnpublished = false): ?array {
    if (!is_string($slug) || strlen($slug) > 160 || !preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/D', $slug)
        || !spotlightTableAvailable()) {
        return null;
    }
    $statusFilter = $includeUnpublished ? '' : "AND status = 'published'";
    return db()->selectOne("SELECT * FROM alumni_spotlights WHERE slug = ? $statusFilter LIMIT 1", [$slug]);
}

function spotlightPortfolioUrl(?string $candidate): ?string {
    if (!$candidate || !filter_var($candidate, FILTER_VALIDATE_URL)) {
        return null;
    }
    $parts = parse_url($candidate);
    if (!$parts || empty($parts['host']) || isset($parts['user']) || isset($parts['pass'])) {
        return null;
    }
    return in_array(strtolower($parts['scheme'] ?? ''), ['http', 'https'], true) ? $candidate : null;
}
