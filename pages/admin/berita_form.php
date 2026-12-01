<?php

require_once __DIR__ . '/../../lib/news.php';
requireRole('admin');

$db = db();
$isEdit = $editExistingNews ?? false;
$id = $isEdit ? (int) filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT) : 0;
$article = $isEdit ? $db->selectOne('SELECT * FROM berita WHERE id = ?', [$id]) : null;
if ($isEdit && !$article) {
    setFlash('error', 'Berita tidak ditemukan.');
    redirect('/admin/berita');
}

$hasCategory = newsHasCategory();
$categories = newsCategories();
$values = [
    'judul' => $article['judul'] ?? '',
    'excerpt' => $article['excerpt'] ?? '',
    'konten' => $article['konten'] ?? '',
    'kategori' => $article['kategori'] ?? 'berita',
    'status' => $article['status'] ?? 'draft',
    'is_demo' => (bool) ($article['is_demo'] ?? false),
    'is_featured' => (bool) ($article['is_featured'] ?? false),
    'remove_cover' => false,
];
$errors = [];
$uploadLimit = round($config['upload_max_size'] / 1048576, 1);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrfVerify();
    $post = static fn (string $key): string => trim((string) filter_input(INPUT_POST, $key));

    foreach (['judul', 'excerpt', 'konten'] as $field) {
        $values[$field] = $post($field);
    }
    $category = $post('kategori');
    $values['kategori'] = isset($categories[$category]) ? $category : 'berita';
    $values['status'] = $post('status') === 'published' ? 'published' : 'draft';
    $values['is_demo'] = $post('is_demo') === '1';
    $values['is_featured'] = $values['status'] === 'published' && $post('is_featured') === '1';
    $values['remove_cover'] = $post('remove_cover') === '1';

    if ($values['judul'] === '' || mb_strlen($values['judul']) > 255) {
        $errors[] = 'Judul wajib diisi dan maksimal 255 karakter.';
    }
    if (newsText($values['konten']) === '' || strlen($values['konten']) > 65535) {
        $errors[] = 'Isi berita wajib diisi dan tidak boleh melebihi 65 KB.';
    }
    if (strlen($values['excerpt']) > 65535) {
        $errors[] = 'Ringkasan tidak boleh melebihi 65 KB.';
    }

    $uploader = null;
    $newCover = null;
    $file = $_FILES['gambar'] ?? null;
    if (!$errors && $file !== null && ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
        $uploader = new FileUploader('image');
        if (!is_int($file['error'] ?? null) || !$uploader->upload($file)) {
            $errors[] = $uploader->getError() ?? 'Foto sampul gagal diunggah.';
        } else {
            $newCover = $uploader->getFilename();
        }
    }

    if (!$errors) {
        try {
            $db->beginTransaction();
            if ($values['is_featured']) {
                $db->update('UPDATE berita SET is_featured = NULL WHERE is_featured = 1 AND id <> ?', [$id]);
            }

            $data = [
                'judul' => $values['judul'],
                'excerpt' => $values['excerpt'],
                'konten' => $values['konten'],
                'status' => $values['status'],
                'is_demo' => (int) $values['is_demo'],
                'is_featured' => $values['is_featured'] ? 1 : null,
            ];
            if ($hasCategory) $data['kategori'] = $values['kategori'];

            if ($isEdit) {
                if (!$db->selectOne('SELECT id FROM berita WHERE id = ? FOR UPDATE', [$id])) {
                    throw new RuntimeException('News was removed while editing');
                }
                if ($newCover !== null || $values['remove_cover']) $data['gambar'] = $newCover;
                $columns = implode(', ', array_map(static fn (string $field): string => "$field = ?", array_keys($data)));
                $db->update("UPDATE berita SET $columns, updated_at = NOW() WHERE id = ?", [...array_values($data), $id]);
            } else {
                $baseSlug = substr(slugify($values['judul']) ?: 'berita', 0, 230);
                $data['slug'] = $baseSlug . '-' . bin2hex(random_bytes(5));
                $data['user_id'] = getUserId();
                $data['gambar'] = $newCover;
                $columns = implode(', ', array_keys($data));
                $placeholders = implode(', ', array_fill(0, count($data), '?'));
                $id = (int) $db->insert("INSERT INTO berita ($columns) VALUES ($placeholders)", array_values($data));
            }

            $db->commit();
        } catch (Throwable $failure) {
            if ($db->getConnection()->inTransaction()) $db->rollback();
            if ($uploader && $newCover) $uploader->delete($newCover);
            error_log('News editor could not save: ' . $failure->getMessage());
            $errors[] = 'Berita gagal disimpan. Coba lagi. Jika memilih foto, pilih ulang berkasnya.';
        }

        if (!$errors) {
            logActivity(getUserId(), $isEdit ? 'Mengedit berita' : 'Membuat berita', "ID: $id");
            setFlash('success', $values['status'] === 'published' ? 'Berita sudah terbit.' : 'Berita disimpan sebagai draf.');
            redirect('/admin/berita/edit?id=' . $id);
        }
    }
}

$pageTitle = $isEdit ? 'Edit Berita' : 'Tambah Berita';
$pageSubtitle = 'Tulis artikel, pilih foto sampul, dan atur penerbitan.';
$csrfToken = generateCSRFToken();
$coverUrl = newsCoverUrl($article['gambar'] ?? null);

require_once __DIR__ . '/../../templates/header.php';
require_once __DIR__ . '/../../templates/sidebar.php';
require __DIR__ . '/../../templates/admin_news_editor.php';
?>
    </div>
</div>
</div>
<?php require_once __DIR__ . '/../../templates/footer.php'; ?>
