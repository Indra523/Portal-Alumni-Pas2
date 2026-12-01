<?php

require_once __DIR__ . '/../../lib/portal_about.php';
requireRole('admin');

$pageTitle = 'Kelola Halaman Tentang';
$pageSubtitle = 'Perbarui profil sekolah, tujuan portal, dan kontak yang ditampilkan ke publik.';
$state = portalAboutState();
$about = portalAboutContent($config, true);
$revision = (int) ($state['revision'] ?? 0);
$formRevision = $revision;
$conflict = false;
$hasDraft = $about !== portalAboutContent($config);
$resetPhoto = false;
$errors = [];

$fields = [
    'heading' => ['Judul halaman', 120, true, 'text'],
    'intro' => ['Pengantar', 420, true, 'textarea'],
    'school_profile' => ['Profil sekolah', 1800, true, 'textarea'],
    'purpose' => ['Tujuan portal', 1800, true, 'textarea'],
    'photo_alt' => ['Deskripsi foto', 180, true, 'text'],
    'address' => ['Alamat sekolah', 350, true, 'textarea'],
    'phone' => ['Telepon publik', 32, true, 'tel'],
    'email' => ['Email publik', 254, true, 'email'],
    'website' => ['Situs sekolah', 500, false, 'url'],
];
$uploadLimit = (int) $config['upload_max_size'];

if (!$state) {
    http_response_code(503);
}

if ($state && $_SERVER['REQUEST_METHOD'] === 'POST') {
    csrfVerify();
    $post = static fn (string $key): string => trim((string) filter_input(INPUT_POST, $key));
    $submittedRevision = filter_input(INPUT_POST, 'revision', FILTER_VALIDATE_INT, ['options' => ['min_range' => 0]]);
    $action = $post('action');
    $resetPhoto = $post('reset_photo') === '1';

    foreach ($fields as $key => [$label, $max, $required, $type]) {
        $about[$key] = $post($key);
        if ($required && $about[$key] === '') {
            $errors[] = $label . ' wajib diisi.';
        } elseif (mb_strlen($about[$key]) > $max) {
            $errors[] = $label . " maksimal $max karakter.";
        }
    }

    if (!in_array($action, ['draft', 'publish'], true)) {
        $errors[] = 'Pilih Simpan draf atau Terbitkan.';
    }
    if ($submittedRevision !== $revision) {
        $conflict = true;
        $formRevision = is_int($submittedRevision) ? $submittedRevision : -1;
        $errors[] = 'Halaman sudah diperbarui. Muat ulang draf terbaru sebelum menyimpan.';
    }
    $phoneDigits = preg_replace('/\D/', '', $about['phone']);
    if ($about['phone'] !== '' && (!preg_match('/\A\+?[0-9(). -]+\z/', $about['phone']) || strlen($phoneDigits) < 7 || strlen($phoneDigits) > 18)) {
        $errors[] = 'Masukkan nomor telepon dengan 7–18 angka.';
    }
    if ($about['email'] !== '' && (!filter_var($about['email'], FILTER_VALIDATE_EMAIL) || strpbrk($about['email'], '?#&') !== false)) {
        $errors[] = 'Masukkan alamat email publik yang valid.';
    }
    if ($about['website'] !== '' && (!filter_var($about['website'], FILTER_VALIDATE_URL) || !preg_match('~\Ahttps?://~i', $about['website']))) {
        $errors[] = 'Gunakan tautan situs sekolah yang dimulai dengan https:// atau http://.';
    }

    $file = $_FILES['photo'] ?? null;
    $upload = null;
    $newPhoto = null;
    if (!$errors && $file !== null && ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
        $extension = is_string($file['name'] ?? null) ? strtolower(pathinfo($file['name'], PATHINFO_EXTENSION)) : '';
        if (!is_int($file['error'] ?? null) || !in_array($extension, ['jpg', 'jpeg', 'png', 'webp'], true)) {
            $errors[] = 'Gunakan foto JPG, PNG, atau WebP.';
        } else {
            $upload = new FileUploader('image', portalAboutPhotoDirectory($config), private: true);
            if ($upload->upload($file)) {
                $newPhoto = $upload->getFilename();
            } else {
                $errors[] = $upload->getError() ?? 'Foto gagal diunggah.';
            }
        }
    }

    if (!$errors) {
        $about['photo'] = $newPhoto ?? ($resetPhoto ? '' : $about['photo']);
        if ($resetPhoto && $newPhoto === null) {
            $about['photo_alt'] = PORTAL_ABOUT_DEFAULT_PHOTO_ALT;
        }
        try {
            $json = json_encode($about, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);
            $updated = $action === 'publish'
                ? db()->update('UPDATE portal_about_settings SET draft_content = ?, published_content = ?, revision = revision + 1 WHERE id = 1 AND revision = ?',
                    [$json, $json, $revision])
                : db()->update('UPDATE portal_about_settings SET draft_content = ?, revision = revision + 1 WHERE id = 1 AND revision = ?',
                    [$json, $revision]);

            if (!$updated) {
                $conflict = true;
                $errors[] = 'Halaman sudah diperbarui. Muat ulang draf terbaru sebelum menyimpan.';
            }
        } catch (Throwable $error) {
            error_log('Unable to save About page: ' . $error->getMessage());
            $errors[] = 'Perubahan gagal disimpan. Coba lagi dan pilih ulang foto jika perlu.';
        }

        if ($errors && $upload && $newPhoto) {
            $upload->delete($newPhoto);
            $about['photo'] = portalAboutContent($config, true)['photo'];
        }

        if (!$errors) {
            logActivity(getUserId(), $action === 'publish' ? 'Terbitkan halaman Tentang' : 'Simpan draf halaman Tentang');
            setFlash('success', $action === 'publish'
                ? 'Halaman Tentang dan kontak publik sudah diperbarui.'
                : 'Draf tersimpan. Buka pratinjau untuk memeriksanya.');
            redirect('/admin/tentang');
        }
    }
}

$csrfToken = generateCSRFToken();
$inputClass = 'mt-1.5 block min-h-11 w-full rounded-xl border border-slate-300 px-3 py-2 text-base focus:border-primary-600 focus:ring-2 focus:ring-blue-200';
require_once __DIR__ . '/../../templates/header.php';
require_once __DIR__ . '/../../templates/sidebar.php';
require __DIR__ . '/../../templates/admin_about_editor.php';
?>
    </div>
</div>
</div>
<?php require_once __DIR__ . '/../../templates/footer.php'; ?>
