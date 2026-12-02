<?php

requireRole('admin');

$db = db();
$tracerPath = '/admin/tracer-study';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrfVerify();
    $action = $_POST['action'] ?? '';
    $formId = filter_var($_POST['id'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);

    if ($action === 'deactivate' && $formId) {
        if ($db->update("UPDATE tracer_study_forms SET status = 'closed' WHERE id = ? AND status = 'active'", [$formId])) {
            logActivity(getUserId(), 'deactivate_form', "Form tracer study ID: $formId");
            setFlash('success', 'Periode Tracer Study ditutup.');
        }
    } elseif ($action === 'activate' || $action === 'create_form') {
        $year = filter_var($_POST['tahun'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1901, 'max_range' => 2154]]);
        if ($action === 'create_form' && !$year) {
            setFlash('error', 'Masukkan tahun awal periode yang valid.');
        } elseif ($action === 'activate' && (!$formId || !$db->selectOne('SELECT id FROM tracer_study_forms WHERE id = ?', [$formId]))) {
            setFlash('error', 'Periode Tracer Study tidak ditemukan.');
        } else {
            $db->beginTransaction();
            try {
                if ($action === 'create_form') {
                    $period = $year . '/' . ($year + 1);
                    $formId = $db->insert(
                        "INSERT INTO tracer_study_forms (tahun_ajaran, judul, status) VALUES (?, ?, 'draft')",
                        [$period, "Tracer Study $period"]
                    );
                }

                $activate = $action === 'activate' || isset($_POST['is_active']);
                if ($activate) {
                    $db->update("UPDATE tracer_study_forms SET status = 'closed' WHERE status = 'active' AND id <> ?", [$formId]);
                    $db->update("UPDATE tracer_study_forms SET status = 'active' WHERE id = ?", [$formId]);
                }
                $db->commit();
            } catch (Throwable $error) {
                $db->rollback();
                throw $error;
            }

            if ($formId) {
                logActivity(getUserId(), $action === 'activate' ? 'activate_form' : 'create_form', "Form tracer study ID: $formId");
                setFlash('success', $action === 'create_form' ? 'Periode Tracer Study dibuat.' : 'Periode Tracer Study diaktifkan.');
            }
        }
    }
    header('Location: ' . base_url($tracerPath . ($formId ? '?form=' . (int) $formId : '')), true, 303);
    exit;
}

$forms = $db->select("SELECT id, tahun_ajaran, status FROM tracer_study_forms ORDER BY id DESC");
$activeForm = null;
$selectedForm = null;
$selectedId = filter_var($_GET['form'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
foreach ($forms as $form) {
    if ($form['status'] === 'active') {
        $activeForm ??= $form;
    }
    if ($selectedId === (int) $form['id']) {
        $selectedForm = $form;
    }
}
$selectedForm ??= $activeForm ?? ($forms[0] ?? null);

$responseStatuses = [
    'bekerja' => 'Bekerja',
    'kuliah' => 'Melanjutkan studi',
    'wirausaha' => 'Berwirausaha',
    'mencari_kerja' => 'Mencari kerja',
    'lainnya' => 'Lainnya',
];

$responses = [];
$totalResponses = 0;
$statsByStatus = [];
if ($selectedForm) {
    $responseParams = [$selectedForm['id']];
    $statusSql = "JSON_UNQUOTE(JSON_EXTRACT(response_data, '$.status_utama'))";
    $statsByStatus = $db->select("SELECT $statusSql AS outcome, COUNT(*) AS total
        FROM tracer_study_responses WHERE form_id = ? GROUP BY outcome", $responseParams);
    $totalResponses = array_sum(array_column($statsByStatus, 'total'));
    $pagination = paginate($totalResponses, 20, base_url($tracerPath . '?form=' . (int) $selectedForm['id']));
    $responses = $db->select("
        SELECT r.response_data, r.submitted_at, a.nama_lengkap, a.jurusan, a.tahun_lulus
        FROM tracer_study_responses r
        JOIN alumni a ON a.id = r.alumni_id
        WHERE r.form_id = ?
        ORDER BY r.submitted_at DESC, r.id DESC
        LIMIT {$pagination->per_page} OFFSET {$pagination->offset}", $responseParams);
}

$pageTitle = 'Tracer Study';
$pageSubtitle = 'Kelola formulir dan tinjau respons per tahun ajaran.';
?>
<?php require __DIR__ . '/../../templates/header.php'; ?>
<?php require __DIR__ . '/../../templates/sidebar.php'; ?>

<div class="space-y-6">
    <section class="rounded-2xl border border-slate-200 bg-white p-5 sm:p-6" aria-labelledby="tracer-periods">
        <h2 id="tracer-periods" class="text-lg font-extrabold text-slate-900">Periode Tracer Study</h2>
        <p class="mt-1 text-sm text-slate-600"><?= $activeForm ? 'Periode aktif ' . e($activeForm['tahun_ajaran']) : 'Belum ada periode aktif.' ?></p>
        <?php if ($forms): ?>
            <form class="mt-4 flex flex-wrap items-center gap-2" method="get" action="<?= e(base_url($tracerPath)) ?>">
                <label for="form" class="text-sm font-semibold">Tahun ajaran</label>
                <select id="form" name="form" class="rounded-lg border border-slate-400 px-3 py-2">
                    <?php foreach ($forms as $form): ?>
                        <option value="<?= (int) $form['id'] ?>" <?= $form['id'] === $selectedForm['id'] ? 'selected' : '' ?>>
                            <?= e($form['tahun_ajaran']) ?><?= $form['status'] === 'active' ? ' (Aktif)' : '' ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <button class="rounded-lg bg-blue-700 px-4 py-2 text-sm font-bold text-white" type="submit">Tampilkan</button>
            </form>

            <form class="mt-3" method="post" action="<?= e(base_url($tracerPath)) ?>">
                <?= csrfField() ?>
                <input type="hidden" name="id" value="<?= (int) $selectedForm['id'] ?>">
                <input type="hidden" name="action" value="<?= $selectedForm['status'] === 'active' ? 'deactivate' : 'activate' ?>">
                <button class="rounded-lg border border-slate-300 px-3 py-2 text-sm font-bold text-blue-700" type="submit">
                    <?= $selectedForm['status'] === 'active' ? 'Tutup periode ini' : 'Aktifkan periode ini' ?>
                </button>
            </form>
        <?php endif; ?>

        <details class="mt-4 border-t border-slate-200 pt-4">
            <summary class="cursor-pointer text-sm font-bold text-blue-700">Buat periode baru</summary>
            <form class="mt-3 flex flex-wrap items-center gap-3" method="post" action="<?= e(base_url($tracerPath)) ?>">
                <?= csrfField() ?>
                <input type="hidden" name="action" value="create_form">
                <label class="text-sm font-semibold" for="tracer-year">Tahun awal</label>
                <input type="number" name="tahun" id="tracer-year" value="<?= date('Y') ?>" min="1901" max="2154" required
                       class="w-28 rounded-lg border border-slate-400 px-3 py-2">
                <label class="text-sm"><input type="checkbox" name="is_active"> Aktifkan langsung</label>
                <button class="rounded-lg bg-blue-700 px-4 py-2 text-sm font-bold text-white" type="submit">Buat Periode</button>
            </form>
        </details>
    </section>

    <?php if ($selectedForm): ?>
        <section class="space-y-4 rounded-2xl border border-slate-200 bg-white p-5 sm:p-6" aria-labelledby="tracer-responses">
            <div>
                <h2 id="tracer-responses" class="text-lg font-extrabold">Respons Tahun Ajaran <?= e($selectedForm['tahun_ajaran']) ?></h2>
                <p class="mt-1 text-sm text-slate-600"><?= number_format($totalResponses, 0, ',', '.') ?> respons masuk</p>
            </div>

            <?php if ($responses): ?>
                <dl class="flex flex-wrap gap-x-6 gap-y-2 text-sm">
                    <?php foreach ($statsByStatus as $item): ?>
                        <div class="flex gap-2">
                            <dt class="text-slate-600"><?= e($responseStatuses[$item['outcome']] ?? 'Belum tercantum') ?></dt>
                            <dd class="font-bold"><?= (int) $item['total'] ?></dd>
                        </div>
                    <?php endforeach; ?>
                </dl>
                <ul class="divide-y divide-slate-200" role="list">
                    <?php foreach ($responses as $response): ?>
                        <?php
                        $answers = json_decode($response['response_data'], true) ?: [];
                        $outcome = $answers['status_utama'] ?? '';
                        $outcomeLabel = is_string($outcome) ? ($responseStatuses[$outcome] ?? null) : null;
                        ?>
                        <li class="py-3">
                            <details>
                                <summary class="cursor-pointer">
                                    <strong><?= e($response['nama_lengkap']) ?></strong>
                                    <span class="block pl-4 text-sm text-slate-600">
                                        <?= e($outcomeLabel ?? 'Status belum tercantum') ?>
                                        <?php if ($response['submitted_at']): ?> · <?= e(format_date($response['submitted_at'], 'j M Y')) ?><?php endif; ?>
                                    </span>
                                </summary>
                                <dl class="mt-3 grid gap-2 pl-4 text-sm sm:grid-cols-2">
                                    <?php foreach ([
                                        'Jurusan' => $response['jurusan'], 'Tahun lulus' => $response['tahun_lulus'],
                                        'Perusahaan' => $answers['nama_perusahaan'] ?? '', 'Posisi' => $answers['posisi'] ?? '',
                                        'Perguruan tinggi' => $answers['nama_pt'] ?? '', 'Program studi' => $answers['jurusan_pt'] ?? '',
                                        'Usaha' => $answers['nama_usaha'] ?? '',
                                    ] as $label => $value): ?>
                                        <?php if (is_scalar($value) && (string) $value !== ''): ?>
                                            <div><dt class="text-slate-600"><?= e($label) ?></dt><dd class="break-words font-semibold"><?= e((string) $value) ?></dd></div>
                                        <?php endif; ?>
                                    <?php endforeach; ?>
                                </dl>
                            </details>
                        </li>
                    <?php endforeach; ?>
                </ul>
                <?= $pagination->render() ?>
            <?php else: ?>
                <p class="text-sm text-slate-600">Belum ada respons untuk periode ini.</p>
            <?php endif; ?>
        </section>
    <?php endif; ?>
</div>

<?php require __DIR__ . '/../../templates/footer_sidebar.php'; ?>
</main>
</body>
</html>
