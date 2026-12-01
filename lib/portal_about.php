<?php

const PORTAL_ABOUT_DEFAULT_PHOTO_ALT = 'Siswa berbaris di halaman SMK Pasundan 2 Bandung';

function portalAboutState(): ?array {
    static $loaded = false;
    static $state = null;
    if (!$loaded) {
        $loaded = true;
        try {
            $state = db()->selectOne('SELECT draft_content, published_content, revision FROM portal_about_settings WHERE id = 1');
        } catch (PDOException $error) {
            if ($error->getCode() !== '42S02') throw $error;
        }
    }
    return $state;
}

function portalAboutContent(array $config, bool $draft = false): array {
    $defaults = [
        'heading' => 'Tentang Portal Alumni',
        'intro' => 'Ruang bagi lulusan SMK Pasundan 2 Bandung untuk tetap terhubung dengan sekolah, sesama alumni, dan dunia kerja.',
        'school_profile' => 'SMK Pasundan 2 Bandung adalah sekolah menengah kejuruan swasta di Maleber, Kecamatan Andir, Kota Bandung. Sekolah menyelenggarakan pendidikan vokasi dan tercatat dengan NPSN 20219148.',
        'purpose' => "Portal membantu alumni menemukan teman seangkatan, melihat lowongan kerja dan magang dari Bursa Kerja Khusus (BKK), serta mengajukan dokumen sekolah.\n\nAlumni juga dapat mengisi tracer study untuk membantu sekolah memahami perjalanan lulusan setelah lulus.",
        'photo' => '',
        'photo_alt' => PORTAL_ABOUT_DEFAULT_PHOTO_ALT,
        'address' => $config['school_address'],
        'phone' => '022-6034059',
        'email' => 'info@smkpasundan2bdg.org',
        'website' => 'https://smkpasundan2bdg.org/',
    ];
    $state = portalAboutState();
    $published = $state['published_content'] ?? null;
    $json = $draft ? ($state['draft_content'] ?? $published) : $published;
    $data = $json === null ? [] : json_decode($json, true);
    if (!is_array($data)) return $defaults;

    foreach ($defaults as $key => $value) {
        if (is_string($data[$key] ?? null)) {
            $defaults[$key] = $data[$key];
        }
    }
    return $defaults;
}

function portalAboutContact(array $content): array {
    return [
        'address' => $content['address'],
        'phone' => $content['phone'],
        'tel' => 'tel:' . preg_replace('/[^+0-9]/', '', $content['phone']),
        'email' => $content['email'],
        'mailto' => 'mailto:' . $content['email'],
        'map' => 'https://www.google.com/maps/search/?api=1&query=' . rawurlencode($content['address']),
        'website' => $content['website'],
    ];
}

function portalAboutPhotoMime(string $name): ?string {
    $mime = ['jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'png' => 'image/png', 'webp' => 'image/webp'];
    return preg_match('/\A[a-f0-9]{32}\.(jpg|jpeg|png|webp)\z/', $name, $matches) ? $mime[$matches[1]] : null;
}

function portalAboutPhotoDirectory(array $config): string {
    return dirname(rtrim($config['upload_cv_dir'], '/\\')) . '/tentang';
}

function portalAboutPhotoUrl(array $content, bool $preview = false): string {
    if (portalAboutPhotoMime($content['photo']) === null) {
        return base_url('/assets/img/carousel/carou1.webp');
    }

    $version = substr(hash('sha256', $content['photo']), 0, 16);
    return base_url('/tentang/foto?v=' . $version . ($preview ? '&preview=1' : ''));
}
