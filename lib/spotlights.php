<?php

function spotlightTableAvailable(): bool {
    static $available = null;
    return $available ??= (bool) db()->selectOne(
        'SELECT 1 FROM INFORMATION_SCHEMA.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ?',
        ['alumni_spotlights']
    );
}

function spotlightPhotoUrl(?string $photo, string $slug): ?string {
    if (in_array($photo, ['demo-ayu.webp', 'demo-raka.webp', 'demo-nisa.webp'], true)) {
        return base_url('/assets/img/kiprah/' . $photo);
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

function spotlightPublishedList(int $limit, int $offset = 0, bool $featuredOnly = false): array {
    if (!spotlightTableAvailable()) {
        return [];
    }
    $featuredFilter = $featuredOnly ? 'AND featured = 1' : '';
    return db()->select("
        SELECT id, slug, name, program, graduation_year, headline, summary, photo, is_demo
        FROM alumni_spotlights
        WHERE status = 'published' $featuredFilter
        ORDER BY featured DESC, created_at DESC, id DESC
        LIMIT $limit OFFSET $offset
    ");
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
