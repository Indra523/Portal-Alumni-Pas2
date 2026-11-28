<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/session.php';
require_once __DIR__ . '/../../lib/functions.php';
require_once __DIR__ . '/../../lib/auth.php';

require_once __DIR__ . '/../../lib/news.php';
requireRole('admin');

$db = db();
$csrfToken = generateCSRFToken();

// Handle POST actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrfVerify();

    $action = $_POST['action'] ?? '';

    if ($action === 'create') {
        $judul = $_POST['judul'] ?? '';
        $excerpt = $_POST['excerpt'] ?? '';
        $konten = $_POST['konten'] ?? '';
        $status = isset($_POST['is_published']) ? 'published' : 'draft';
        $slug = slugify($judul);

        // Make slug unique
        $slugExists = $db->selectOne("SELECT id FROM berita WHERE slug = ?", [$slug]);
        if ($slugExists) {
            $slug .= '-' . time();
        }

        if (trim($judul) === '' || trim($konten) === '') {
            setFlash('error', 'Judul dan isi berita harus diisi.');
            redirect('/admin/berita');
        }
        $gambar = uploadNewsImage('/admin/berita');
        $categoryColumn = newsHasCategory() ? ', kategori' : '';
        $categoryValue = $categoryColumn ? ', ?' : '';
        $params = [$judul, $slug, $excerpt, $konten, $gambar, $status, getUserId()];
        if ($categoryColumn) $params[] = selectedNewsCategory();
        $db->insert("INSERT INTO berita (judul, slug, excerpt, konten, gambar, status, user_id{$categoryColumn}, created_at)
            VALUES (?, ?, ?, ?, ?, ?, ?{$categoryValue}, NOW())", $params);
        logActivity(getUserId(), 'Create News', "News Title: {$judul}");
        setFlash('success', 'Berita berhasil dibuat');
        redirect('/admin/berita');
    }

    if ($action === 'update') {
        $id = (int)($_POST['id'] ?? 0);
        $judul = $_POST['judul'] ?? '';
        $excerpt = $_POST['excerpt'] ?? '';
        $konten = $_POST['konten'] ?? '';
        $status = isset($_POST['is_published']) ? 'published' : 'draft';

        if (!$id || trim($judul) === '' || trim($konten) === '') {
            setFlash('error', 'Judul dan isi berita harus diisi.');
            redirect('/admin/berita');
        }
        $image = uploadNewsImage('/admin/berita');
        $changes = ['judul = ?', 'excerpt = ?', 'konten = ?', 'status = ?'];
        $params = [$judul, $excerpt, $konten, $status];
        if (newsHasCategory()) {
            $changes[] = 'kategori = ?';
            $params[] = selectedNewsCategory();
        }
        if ($image !== null) {
            $changes[] = 'gambar = ?';
            $params[] = $image;
        }
        $params[] = $id;
        $db->update('UPDATE berita SET ' . implode(', ', $changes) . ', updated_at = NOW() WHERE id = ?', $params);
        logActivity(getUserId(), 'Update News', "News ID: {$id}");
        setFlash('success', 'Berita berhasil diupdate');
        redirect('/admin/berita');
    }

    if ($action === 'publish') {
        $id = (int)($_POST['id'] ?? 0);
        $db->update("UPDATE berita SET status = 'published', updated_at = NOW() WHERE id = ?", [$id]);
        logActivity(getUserId(), 'Publish News', "News ID: {$id}");
        setFlash('success', 'Berita berhasil dipublish');
        redirect('/admin/berita');
    }

    if ($action === 'unpublish') {
        $id = (int)($_POST['id'] ?? 0);
        $db->update("UPDATE berita SET status = 'draft', updated_at = NOW() WHERE id = ?", [$id]);
        logActivity(getUserId(), 'Unpublish News', "News ID: {$id}");
        setFlash('success', 'Berita berhasil di-unpublish');
        redirect('/admin/berita');
    }

    if ($action === 'delete') {
        $id = (int)($_POST['id'] ?? 0);
        $db->delete("DELETE FROM berita WHERE id = ?", [$id]);
        logActivity(getUserId(), 'Delete News', "News ID: {$id}");
        setFlash('success', 'Berita berhasil dihapus');
        redirect('/admin/berita');
    }
}

// Get filter
$statusFilter = $_GET['status'] ?? 'all';
$search = $_GET['search'] ?? '';
$page = max(1, (int)($_GET['page'] ?? 1));
$perPage = 20;

// Build query
$where = "WHERE 1=1";
$params = [];

if ($statusFilter === 'published') {
    $where .= " AND b.status = 'published'";
} elseif ($statusFilter === 'draft') {
    $where .= " AND b.status = 'draft'";
}

if ($search) {
    $where .= " AND (b.judul LIKE ? OR b.excerpt LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

// Count total
$total = $db->count("SELECT COUNT(*) FROM berita b $where", $params);
$totalPages = ceil($total / $perPage);
$offset = ($page - 1) * $perPage;

// Get berita
$berita = $db->select("SELECT b.*, u.email as author_nama
    FROM berita b
    LEFT JOIN users u ON u.id = b.user_id
    $where
    ORDER BY b.created_at DESC
    LIMIT $perPage OFFSET $offset", $params);

// Counts
$countAll = $db->count("SELECT COUNT(*) FROM berita b", []);
$countPublished = $db->count("SELECT COUNT(*) FROM berita b WHERE b.status = 'published'", []);
$countDraft = $db->count("SELECT COUNT(*) FROM berita b WHERE b.status = 'draft'", []);

// Categories
$categories = newsCategories();

$pageTitle = 'Kelola Berita';
$pageSubtitle = 'Kelola berita dan artikel portal.';
$pageActions = '<button onclick="openCreateModal()" class="px-4 py-2 bg-indigo-600 text-white rounded-lg hover:bg-indigo-700 font-medium text-sm flex items-center gap-2"><i class="fas fa-plus"></i> Tambah Berita</button>';
$isDashboard = true;

require_once __DIR__ . '/../../templates/header.php';
require_once __DIR__ . '/../../templates/sidebar.php';
?>

                <!-- Tabs -->
                <div class="bg-white rounded-xl shadow-sm border border-gray-100 mb-6">
                    <div class="flex border-b border-gray-200">
                        <a href="?status=all&search=<?= e($search) ?>"
                           class="px-6 py-4 text-sm font-medium border-b-2 <?= $statusFilter === 'all' ? 'border-indigo-600 text-indigo-600' : 'border-transparent text-gray-500 hover:text-gray-700' ?>">
                            Semua <span class="ml-1 bg-gray-100 px-2 py-0.5 rounded-full text-xs"><?= $countAll ?></span>
                        </a>
                        <a href="?status=published&search=<?= e($search) ?>"
                           class="px-6 py-4 text-sm font-medium border-b-2 <?= $statusFilter === 'published' ? 'border-indigo-600 text-indigo-600' : 'border-transparent text-gray-500 hover:text-gray-700' ?>">
                            Published <span class="ml-1 bg-green-100 text-green-700 px-2 py-0.5 rounded-full text-xs"><?= $countPublished ?></span>
                        </a>
                        <a href="?status=draft&search=<?= e($search) ?>"
                           class="px-6 py-4 text-sm font-medium border-b-2 <?= $statusFilter === 'draft' ? 'border-indigo-600 text-indigo-600' : 'border-transparent text-gray-500 hover:text-gray-700' ?>">
                            Draft <span class="ml-1 bg-gray-100 text-gray-700 px-2 py-0.5 rounded-full text-xs"><?= $countDraft ?></span>
                        </a>
                    </div>

                    <!-- Toolbar -->
                    <div class="p-4">
                        <form method="GET" class="max-w-md">
                            <input type="hidden" name="status" value="<?= e($statusFilter) ?>">
                            <div class="relative">
                                <input type="text" name="search" value="<?= e($search) ?>"
                                       placeholder="Cari judul berita..."
                                       class="w-full pl-10 pr-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500">
                                <i class="fas fa-search absolute left-3 top-1/2 transform -translate-y-1/2 text-gray-400"></i>
                            </div>
                        </form>
                    </div>

                    <!-- Table -->
                    <div class="overflow-x-auto">
                        <table class="w-full">
                            <thead class="bg-gray-50">
                                <tr>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Judul</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Kategori</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Excerpt</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Views</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Status</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Tanggal</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Aksi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-200">
                                <?php if (empty($berita)): ?>
                                    <tr>
                                        <td colspan="7" class="px-6 py-12 text-center text-gray-500">
                                            <i class="fas fa-newspaper text-4xl text-gray-300 mb-3"></i>
                                            <p>Tidak ada berita</p>
                                        </td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($berita as $b): ?>
                                        <tr class="hover:bg-gray-50">
                                            <td class="px-6 py-4">
                                                <div class="flex items-center">
                                                    <?php if ($b['gambar']): ?>
                                                        <img src="<?= base_url('uploads/berita/' . $b['gambar']) ?>"
                                                             alt="" class="h-12 w-12 object-cover rounded-lg mr-3">
                                                    <?php else: ?>
                                                        <div class="h-12 w-12 bg-indigo-100 rounded-lg flex items-center justify-center mr-3">
                                                            <i class="fas fa-newspaper text-indigo-600"></i>
                                                        </div>
                                                    <?php endif; ?>
                                                    <div>
                                                        <p class="font-medium text-gray-800"><?= e($b['judul']) ?></p>
                                                        <p class="text-xs text-gray-500"><?= e($b['author_nama']) ?></p>
                                                    </div>
                                                </div>
                                            </td>
                                            <td class="px-6 py-4">
                                                <span class="px-2 py-1 text-xs font-medium bg-gray-100 text-gray-700 rounded-full">
                                                    <?= e($categories[$b['kategori'] ?? ''] ?? '—') ?>
                                                </span>
                                            </td>
                                            <td class="px-6 py-4 text-gray-600 max-w-xs truncate"><?= e(truncate($b['excerpt'] ?? '', 80)) ?></td>
                                            <td class="px-6 py-4 text-gray-600"><?= number_format($b['views'] ?? 0) ?></td>
                                            <td class="px-6 py-4">
                                                <?= statusBadge($b['status']) ?>
                                            </td>
                                            <td class="px-6 py-4 text-gray-600"><?= format_date($b['created_at']) ?></td>
                                            <td class="px-6 py-4">
                                                <div class="flex items-center space-x-1">
                                                    <a href="<?= base_url('pages/berita_detail.php?id=' . $b['id']) ?>"
                                                       target="_blank"
                                                       class="p-2 text-blue-600 hover:bg-blue-100 rounded-lg" title="Lihat">
                                                        <i class="fas fa-eye"></i>
                                                    </a>
                                                    <button onclick="openEditModal(<?= htmlspecialchars(json_encode($b)) ?>)"
                                                            class="p-2 text-indigo-600 hover:bg-indigo-100 rounded-lg" title="Edit">
                                                        <i class="fas fa-edit"></i>
                                                    </button>
                                                    <?php if ($b['status'] === 'published'): ?>
                                                        <form method="POST" class="inline">
                                                            <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                                                            <input type="hidden" name="action" value="unpublish">
                                                            <input type="hidden" name="id" value="<?= $b['id'] ?>">
                                                            <button type="submit" class="p-2 text-amber-600 hover:bg-amber-100 rounded-lg" title="Unpublish">
                                                                <i class="fas fa-eye-slash"></i>
                                                            </button>
                                                        </form>
                                                    <?php else: ?>
                                                        <form method="POST" class="inline">
                                                            <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                                                            <input type="hidden" name="action" value="publish">
                                                            <input type="hidden" name="id" value="<?= $b['id'] ?>">
                                                            <button type="submit" class="p-2 text-green-600 hover:bg-green-100 rounded-lg" title="Publish">
                                                                <i class="fas fa-check"></i>
                                                            </button>
                                                        </form>
                                                    <?php endif; ?>
                                                    <form method="POST" class="inline" onsubmit="return confirm('Yakin ingin menghapus berita ini?')">
                                                        <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                                                        <input type="hidden" name="action" value="delete">
                                                        <input type="hidden" name="id" value="<?= $b['id'] ?>">
                                                        <button type="submit" class="p-2 text-red-600 hover:bg-red-100 rounded-lg" title="Hapus">
                                                            <i class="fas fa-trash"></i>
                                                        </button>
                                                    </form>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>

                    <!-- Pagination -->
                    <?php if ($totalPages > 1): ?>
                        <div class="px-6 py-4 border-t border-gray-200 flex items-center justify-between">
                            <div class="text-sm text-gray-500">
                                Menampilkan <?= $offset + 1 ?> - <?= min($offset + $perPage, $total) ?> dari <?= $total ?>
                            </div>
                            <div class="flex items-center space-x-2">
                                <?php if ($page > 1): ?>
                                    <a href="?page=<?= $page - 1 ?>&status=<?= e($statusFilter) ?>&search=<?= e($search) ?>"
                                       class="px-3 py-2 border border-gray-300 rounded-lg hover:bg-gray-50">
                                        <i class="fas fa-chevron-left"></i>
                                    </a>
                                <?php endif; ?>

                                <?php for ($i = max(1, $page - 2); $i <= min($totalPages, $page + 2); $i++): ?>
                                    <a href="?page=<?= $i ?>&status=<?= e($statusFilter) ?>&search=<?= e($search) ?>"
                                       class="px-3 py-2 border rounded-lg <?= $i === $page ? 'bg-indigo-600 text-white border-indigo-600' : 'border-gray-300 hover:bg-gray-50' ?>">
                                        <?= $i ?>
                                    </a>
                                <?php endfor; ?>

                                <?php if ($page < $totalPages): ?>
                                    <a href="?page=<?= $page + 1 ?>&status=<?= e($statusFilter) ?>&search=<?= e($search) ?>"
                                       class="px-3 py-2 border border-gray-300 rounded-lg hover:bg-gray-50">
                                        <i class="fas fa-chevron-right"></i>
                                    </a>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>
<?php
require_once __DIR__ . '/../../templates/footer_sidebar.php';
?>

    <!-- Create/Edit Modal -->
    <div id="formModal" class="fixed inset-0 bg-black bg-opacity-50 hidden z-50 flex items-center justify-center">
        <div class="bg-white rounded-xl shadow-xl max-w-3xl w-full mx-4 max-h-[90vh] overflow-y-auto">
            <div class="p-6 border-b border-gray-200 sticky top-0 bg-white flex items-center justify-between">
                <h3 id="modalTitle" class="text-lg font-semibold text-gray-800">Tambah Berita</h3>
                <button onclick="closeFormModal()" class="text-gray-400 hover:text-gray-600">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            <form method="POST" enctype="multipart/form-data" id="formContent">
                <div class="p-6 space-y-4">
                    <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                    <input type="hidden" name="action" value="create" id="formAction">
                    <input type="hidden" name="id" id="formId">

                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Judul *</label>
                        <input type="text" name="judul" id="formJudul" required
                               class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500">
                    </div>

                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Kategori</label>
                            <select name="kategori" id="formKategori"
                                    class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500">
                                <?php foreach ($categories as $key => $label): ?>
                                    <option value="<?= $key ?>"><?= $label ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Gambar</label>
                            <input type="file" name="gambar" id="formGambar" accept="image/*"
                                   class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500">
                        </div>
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Excerpt (Ringkasan)</label>
                        <textarea name="excerpt" id="formExcerpt" rows="2"
                                  class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500"></textarea>
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Konten *</label>
                        <textarea name="konten" id="formKonten" rows="10" required
                                  class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500"></textarea>
                    </div>

                    <div class="flex items-center">
                        <input type="checkbox" name="is_published" id="formPublished" class="rounded border-gray-300 text-indigo-600">
                        <label for="formPublished" class="ml-2 text-sm text-gray-600">Publish langsung</label>
                    </div>
                </div>
                <div class="p-6 border-t border-gray-200 flex justify-end space-x-3 sticky bottom-0 bg-white">
                    <button type="button" onclick="closeFormModal()"
                            class="px-4 py-2 border border-gray-300 rounded-lg hover:bg-gray-50">
                        Batal
                    </button>
                    <button type="submit" class="px-4 py-2 bg-indigo-600 text-white rounded-lg hover:bg-indigo-700">
                        Simpan
                    </button>
                </div>
            </form>
        </div>
    </div>

    <script>
        function openCreateModal() {
            document.getElementById('modalTitle').textContent = 'Tambah Berita';
            document.getElementById('formAction').value = 'create';
            document.getElementById('formId').value = '';
            document.getElementById('formContent').reset();
            document.getElementById('formModal').classList.remove('hidden');
        }

        function openEditModal(data) {
            document.getElementById('modalTitle').textContent = 'Edit Berita';
            document.getElementById('formAction').value = 'update';
            document.getElementById('formId').value = data.id;
            document.getElementById('formJudul').value = data.judul || '';
            document.getElementById('formKategori').value = data.kategori || 'berita';
            document.getElementById('formExcerpt').value = data.excerpt || '';
            document.getElementById('formKonten').value = data.konten || '';
            if (data.status === 'published') {
                document.getElementById('formPublished').checked = true;
            }
            document.getElementById('formModal').classList.remove('hidden');
        }

        function closeFormModal() {
            document.getElementById('formModal').classList.add('hidden');
        }

        document.getElementById('formModal').addEventListener('click', function(e) {
            if (e.target === this) {
                closeFormModal();
            }
        });
    </script>

<?php
require_once __DIR__ . '/../../templates/footer.php';
?>
