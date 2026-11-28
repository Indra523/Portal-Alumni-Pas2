<?php

function homepageProgramsAvailable(): bool {
    static $available = null;
    return $available ??= (bool) db()->selectOne(
        'SELECT 1 FROM INFORMATION_SCHEMA.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ?',
        ['homepage_programs']
    );
}

function homepageProgramDirectoryOptions(): array {
    $config = require __DIR__ . '/../config/config.php';
    $existing = db()->select("SELECT DISTINCT jurusan FROM alumni WHERE jurusan IS NOT NULL AND jurusan <> '' ORDER BY jurusan");
    $options = array_filter(
        array_merge($config['jurusans'] ?? [], array_column($existing, 'jurusan')),
        static fn($value): bool => is_string($value) && trim($value) !== '' && mb_strlen($value, 'UTF-8') <= 120
    );
    $options = array_values(array_unique($options));
    natcasesort($options);
    return array_values($options);
}
