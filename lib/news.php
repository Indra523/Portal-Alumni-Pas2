<?php

function newsCategories(): array {
    return [
        'berita' => 'Berita',
        'pengumuman' => 'Pengumuman',
        'acara' => 'Acara',
        'kisah' => 'Kisah Alumni',
        'tips' => 'Tips',
        'karir' => 'Karier',
    ];
}

function newsHasCategory(): bool {
    static $available = null;
    return $available ??= (bool) db()->selectOne("SHOW COLUMNS FROM berita LIKE 'kategori'");
}

function newsArticleUrl(string $slug): string {
    return base_url('/berita/detail?slug=' . rawurlencode($slug));
}

function newsCoverUrl(?string $name): ?string {
    if (preg_match('/\Ademo:(carou[123]\.webp)\z/', $name ?? '', $demo)) {
        return base_url('/assets/img/carousel/' . $demo[1]);
    }

    if (preg_match('/\A[a-zA-Z0-9][a-zA-Z0-9._-]*\.(?:png|jpe?g|webp|gif)\z/i', $name ?? '')
        && is_file(__DIR__ . '/../uploads/berita/' . $name)) {
        return base_url('/uploads/berita/' . rawurlencode($name));
    }

    return null;
}

function newsText(string $body): string {
    $withSpaces = preg_replace('~</(?:p|div|h[1-6]|li|blockquote)>|<br\s*/?>~i', ' ', $body);
    $text = html_entity_decode(strip_tags($withSpaces), ENT_QUOTES | ENT_SUBSTITUTE | ENT_HTML5, 'UTF-8');
    return trim(preg_replace('/\s+/u', ' ', $text) ?? $text);
}

function newsSummary(array $article, int $length = 165): string {
    $summary = newsText((string) ($article['excerpt'] ?? ''));
    return truncate($summary !== '' ? $summary : newsText((string) ($article['konten'] ?? '')), $length, '…');
}
