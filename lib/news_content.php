<?php

function newsBodyUrl(string $value, bool $image): ?string {
    $url = trim($value);
    if ($url === '' || preg_match('/[\x00-\x20\x7f\\\\]/', $url)) {
        return null;
    }
    if (str_starts_with($url, '/') && !str_starts_with($url, '//')) {
        return $url;
    }
    if (!$image && str_starts_with($url, '#')) {
        return $url;
    }

    $parts = parse_url($url);
    if (!$parts || !isset($parts['scheme'])) {
        return null;
    }
    $scheme = strtolower($parts['scheme']);
    if (in_array($scheme, ['http', 'https'], true) && isset($parts['host'])) {
        return $url;
    }
    return !$image && in_array($scheme, ['mailto', 'tel'], true) ? $url : null;
}

function newsRenderElement(DOMNode $node): string {
    if ($node instanceof DOMText) {
        return e($node->nodeValue ?? '');
    }
    if (!$node instanceof DOMElement) {
        return '';
    }

    $tag = strtolower($node->tagName);
    if (in_array($tag, ['script', 'style', 'iframe', 'object', 'embed', 'template', 'svg', 'math'], true)) {
        return '';
    }
    if (in_array($tag, ['br', 'hr'], true)) {
        return '<' . $tag . '>';
    }
    if ($tag === 'img') {
        $src = newsBodyUrl($node->getAttribute('src'), true);
        return $src === null ? '' : '<img src="' . e($src) . '" alt="' . e($node->getAttribute('alt')) . '" loading="lazy" decoding="async">';
    }

    $content = '';
    foreach ($node->childNodes as $child) {
        $content .= newsRenderElement($child);
    }
    if ($tag === 'a') {
        $href = newsBodyUrl($node->getAttribute('href'), false);
        return $href === null ? $content : '<a href="' . e($href) . '">' . $content . '</a>';
    }
    if ($tag === 'h1') {
        $tag = 'h2';
    }

    $allowed = ['p', 'div', 'h2', 'h3', 'h4', 'h5', 'h6', 'ul', 'ol', 'li',
        'strong', 'b', 'em', 'i', 'u', 's', 'blockquote', 'pre', 'code',
        'figure', 'figcaption', 'table', 'caption', 'thead', 'tbody', 'tfoot', 'tr', 'th', 'td'];
    return in_array($tag, $allowed, true) ? '<' . $tag . '>' . $content . '</' . $tag . '>' : $content;
}

function newsBodyHtml(string $body): string {
    $plainBody = static function (string $text): string {
        $parts = preg_split('/\R\s*\R/u', trim($text)) ?: [];
        return implode('', array_map(static fn (string $part): string => '<p>' . nl2br(e($part), false) . '</p>', $parts));
    };

    if (strip_tags($body) === $body) {
        return $plainBody(html_entity_decode($body, ENT_QUOTES | ENT_SUBSTITUTE | ENT_HTML5, 'UTF-8'));
    }

    if (!class_exists(DOMDocument::class)) {
        return $plainBody(newsText($body));
    }

    if (!preg_match('~<(?:p|div|h[1-6]|ul|ol|blockquote|pre|figure|table)\b~i', $body)) {
        $paragraphs = preg_split('/\R\s*\R/u', trim($body)) ?: [];
        $body = implode('', array_map(static fn (string $part): string => '<p>' . nl2br($part, false) . '</p>', $paragraphs));
    }

    $dom = new DOMDocument();
    $dom->loadHTML('<!doctype html><html><head><meta charset="UTF-8"></head><body>' . $body . '</body></html>',
        LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING);
    $html = '';
    foreach ($dom->getElementsByTagName('body')->item(0)?->childNodes ?? [] as $node) {
        $html .= newsRenderElement($node);
    }
    return $html;
}
