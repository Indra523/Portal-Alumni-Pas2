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

function selectedNewsCategory(): string {
    $category = $_POST['kategori'] ?? '';
    return is_string($category) && isset(newsCategories()[$category]) ? $category : 'berita';
}

function uploadNewsImage(string $returnPath): ?string {
    if (!isset($_FILES['gambar']) || $_FILES['gambar']['error'] === UPLOAD_ERR_NO_FILE) return null;
    require_once __DIR__ . '/upload.php';
    $upload = new FileUploader('image');
    if (!$upload->upload($_FILES['gambar'])) {
        setFlash('error', $upload->getError() ?? 'Gambar gagal diunggah.');
        redirect($returnPath);
    }
    return $upload->getFilename();
}
