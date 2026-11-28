<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/session.php';
require_once __DIR__ . '/../../lib/functions.php';
require_once __DIR__ . '/../../lib/auth.php';

require_once __DIR__ . '/../../lib/news.php';
requireRole('admin');

$db = db();
$csrfToken = generateCSRFToken();
$pageTitle = 'Tambah Berita';
$pageSubtitle = 'Buat berita baru untuk portal alumni';

$categories = newsCategories();

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrfVerify();

    $judul = trim($_POST['judul'] ?? '');
    $excerpt = trim($_POST['excerpt'] ?? '');
    $konten = $_POST['konten'] ?? '';
    $status = isset($_POST['is_published']) ? 'published' : 'draft';
    $gambar = '';

    // Validate
    if (empty($judul)) {
        setFlash('error', 'Judul berita harus diisi.');
        redirect(base_url('/admin/berita/tambah'));
    }

    if (empty($konten)) {
        setFlash('error', 'Konten berita harus diisi.');
        redirect(base_url('/admin/berita/tambah'));
    }

    $gambar = uploadNewsImage('/admin/berita/tambah');
    $categoryColumn = newsHasCategory() ? ', kategori' : '';
    $categoryValue = $categoryColumn ? ', ?' : '';
    $params = [$judul, slugify($judul) . '-' . bin2hex(random_bytes(4)), $excerpt, $konten, $gambar, $status, getUserId()];
    if ($categoryColumn) $params[] = selectedNewsCategory();

    // Insert to database
    $db->insert("
        INSERT INTO berita (judul, slug, excerpt, konten, gambar, status, user_id{$categoryColumn}, created_at, updated_at)
        VALUES (?, ?, ?, ?, ?, ?, ?{$categoryValue}, NOW(), NOW())
    ", $params);

    // Log activity
    logActivity(getUserId(), 'Membuat berita baru', "Judul: {$judul}");

    $publication = $status === 'published' ? 'dipublikasikan' : 'disimpan sebagai draft';

    // Create notification for admin
    createNotification(
        getUserId(),
        'Berita berhasil dibuat',
        "Berita '{$judul}' berhasil {$publication}.",
        'success',
        base_url('/admin/berita')
    );

    setFlash('success', 'Berita berhasil dibuat!' . ($status === 'draft' ? ' Berita disimpan sebagai draft.' : ''));
    redirect(base_url('/admin/berita'));
}

// Page actions
$pageActions = '<a href="' . base_url('/admin/berita') . '" class="inline-flex items-center gap-2 px-4 py-2 bg-gray-100 hover:bg-gray-200 text-gray-700 rounded-lg transition-colors text-sm font-medium">
    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/>
    </svg>
    Kembali
</a>';
$isDashboard = true;
require_once __DIR__ . '/../../templates/header.php';
require_once __DIR__ . '/../../templates/sidebar.php';
?>
<style>
    .editor-toolbar { display: flex; gap: 0.5rem; padding: 0.5rem; background: #f9fafb; border-bottom: 1px solid #e5e7eb; }
    .editor-toolbar button { padding: 0.5rem 0.75rem; border: none; background: white; border-radius: 0.375rem; cursor: pointer; }
    .editor-toolbar button:hover { background: #e5e7eb; }
</style>
                <!-- Flash Messages -->
                <?php if ($flash = getFlash()): ?>
                    <div class="mb-6 p-4 rounded-lg flex items-center gap-3 alert-<?= e($flash['type']) ?>">
                        <?php if ($flash['type'] === 'success'): ?>
                            <svg class="w-5 h-5 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/></svg>
                        <?php else: ?>
                            <svg class="w-5 h-5 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 102 0V6a1 1 0 00-1-1z" clip-rule="evenodd"/></svg>
                        <?php endif; ?>
                        <span class="text-sm"><?= e($flash['message']) ?></span>
                    </div>
                <?php endif; ?>

                <!-- Form -->
                <form action="" method="POST" enctype="multipart/form-data" class="space-y-6">
                    <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">

                    <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
                        <div class="px-6 py-4 border-b border-gray-100">
                            <h3 class="font-semibold text-gray-900">Informasi Berita</h3>
                        </div>
                        <div class="p-6 space-y-6">
                            <!-- Judul -->
                            <div>
                                <label for="judul" class="block text-sm font-medium text-gray-700 mb-2">
                                    Judul Berita <span class="text-red-500">*</span>
                                </label>
                                <input type="text" id="judul" name="judul" required
                                       placeholder="Masukkan judul berita"
                                       class="w-full px-4 py-2.5 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary focus:border-primary transition-colors">
                            </div>

                            <!-- Kategori & Gambar -->
                            <div class="grid md:grid-cols-2 gap-6">
                                <div>
                                    <label for="kategori" class="block text-sm font-medium text-gray-700 mb-2">
                                        Kategori
                                    </label>
                                    <select id="kategori" name="kategori" aria-describedby="kategori-panduan"
                                            class="w-full px-4 py-2.5 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary focus:border-primary transition-colors">
                                        <?php foreach ($categories as $key => $label): ?>
                                            <option value="<?= $key ?>"><?= $label ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                    <p id="kategori-panduan" class="mt-2 text-xs text-gray-600">
                                        Untuk Acara, tulis tanggal, lokasi, dan cara ikut di isi berita. Cantumkan ringkasannya untuk ditampilkan di beranda.
                                    </p>
                                </div>

                                <div>
                                    <label for="gambar" class="block text-sm font-medium text-gray-700 mb-2">
                                        Gambar Utama
                                    </label>
                                    <div class="relative">
                                        <input type="file" id="gambar" name="gambar" accept="image/*"
                                               class="hidden"
                                               onchange="document.getElementById('gambar-preview').textContent = this.files[0]?.name || 'Pilih file...'">
                                        <label for="gambar"
                                               class="flex items-center justify-center gap-2 w-full px-4 py-2.5 border border-gray-300 rounded-lg cursor-pointer hover:bg-gray-50 transition-colors">
                                            <svg class="w-5 h-5 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                                            </svg>
                                            <span id="gambar-preview" class="text-sm text-gray-500">Pilih file...</span>
                                        </label>
                                    </div>
                                    <p class="mt-1 text-xs text-gray-500">Format: JPG, PNG, GIF, WebP. Maksimal 2 MB.</p>
                                </div>
                            </div>

                            <!-- Excerpt -->
                            <div>
                                <label for="excerpt" class="block text-sm font-medium text-gray-700 mb-2">
                                    Ringkasan (Excerpt)
                                </label>
                                <textarea id="excerpt" name="excerpt" rows="2"
                                          placeholder="Ringkasan singkat berita (opsional)"
                                          class="w-full px-4 py-2.5 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary focus:border-primary transition-colors"></textarea>
                                <p class="mt-1 text-xs text-gray-500">Ringkasan akan ditampilkan di halaman daftar berita.</p>
                            </div>

                            <!-- Konten -->
                            <div>
                                <label for="konten" class="block text-sm font-medium text-gray-700 mb-2">
                                    Konten Berita <span class="text-red-500">*</span>
                                </label>
                                <div class="border border-gray-300 rounded-lg overflow-hidden focus-within:ring-2 focus-within:ring-primary focus-within:border-primary">
                                    <!-- Simple Toolbar -->
                                    <div class="editor-toolbar bg-gray-50 border-b border-gray-300">
                                        <button type="button" onclick="insertTag('konten', '<strong>', '</strong>')" title="Bold">
                                            <i class="fas fa-bold"></i>
                                        </button>
                                        <button type="button" onclick="insertTag('konten', '<em>', '</em>')" title="Italic">
                                            <i class="fas fa-italic"></i>
                                        </button>
                                        <button type="button" onclick="insertTag('konten', '<h3>', '</h3>')" title="Heading">
                                            <i class="fas fa-heading"></i>
                                        </button>
                                        <button type="button" onclick="insertTag('konten', '<p>', '</p>')" title="Paragraph">
                                            <i class="fas fa-paragraph"></i>
                                        </button>
                                        <button type="button" onclick="insertTag('konten', '<ul>', '</ul>')" title="List">
                                            <i class="fas fa-list-ul"></i>
                                        </button>
                                        <button type="button" onclick="insertTag('konten', '<ol>', '</ol>')" title="Numbered List">
                                            <i class="fas fa-list-ol"></i>
                                        </button>
                                        <button type="button" onclick="insertTag('konten', '<a href=&quot;&quot;>', '</a>')" title="Link">
                                            <i class="fas fa-link"></i>
                                        </button>
                                        <button type="button" onclick="insertTag('konten', '<blockquote>', '</blockquote>')" title="Quote">
                                            <i class="fas fa-quote-right"></i>
                                        </button>
                                        <button type="button" onclick="insertTag('konten', '<img src=&quot;&quot; alt=&quot;&quot;>', '') " title="Image" class="hidden md:inline-flex">
                                            <i class="fas fa-image"></i>
                                        </button>
                                    </div>
                                    <textarea id="konten" name="konten" rows="15" required
                                              placeholder="Tulis konten berita di sini... (HTML diperbolehkan)"
                                              class="w-full px-4 py-3 border-0 focus:ring-0 resize-y font-mono text-sm"
                                              style="min-height: 400px;"><?= isset($_POST['konten']) ? e($_POST['konten']) : '' ?></textarea>
                                </div>
                                <p class="mt-1 text-xs text-gray-500">Gunakan HTML tags untuk formatting: &lt;strong&gt;, &lt;em&gt;, &lt;h3&gt;, &lt;p&gt;, &lt;ul&gt;, &lt;li&gt;, dll.</p>
                            </div>

                            <!-- Publish Option -->
                            <div class="bg-gray-50 rounded-lg p-4">
                                <label class="flex items-center gap-3 cursor-pointer">
                                    <input type="checkbox" name="is_published" id="is_published" value="1"
                                           class="w-5 h-5 text-primary border-gray-300 rounded focus:ring-primary">
                                    <div>
                                        <span class="font-medium text-gray-900">Publikasikan langsung</span>
                                        <p class="text-sm text-gray-500">Jika dicentang, berita akan langsung terlihat di halaman publik.</p>
                                    </div>
                                </label>
                            </div>
                        </div>

                        <!-- Form Actions -->
                        <div class="px-6 py-4 border-t border-gray-100 flex items-center justify-end gap-3 bg-gray-50">
                            <a href="<?= base_url('/admin/berita') ?>"
                               class="px-6 py-2.5 border border-gray-300 text-gray-700 rounded-lg hover:bg-gray-100 transition-colors font-medium">
                                Batal
                            </a>
                            <button type="submit"
                                    class="px-6 py-2.5 bg-primary text-white rounded-lg hover:bg-primary/90 transition-colors font-medium flex items-center gap-2">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                                </svg>
                                Simpan Berita
                            </button>
                        </div>
                    </div>
                </form>
<?php
require_once __DIR__ . '/../../templates/footer_sidebar.php';
?>

    <script>
        function insertTag(textareaId, openTag, closeTag) {
            const textarea = document.getElementById(textareaId);
            const start = textarea.selectionStart;
            const end = textarea.selectionEnd;
            const text = textarea.value;
            const selectedText = text.substring(start, end);

            const newText = text.substring(0, start) + openTag + selectedText + closeTag + text.substring(end);
            textarea.value = newText;

            // Set cursor position
            textarea.focus();
            const newPos = start + openTag.length + selectedText.length;
            textarea.setSelectionRange(newPos, newPos);
        }
    </script>

<?php
require_once __DIR__ . '/../../templates/footer.php';
?>
