<?php
require_once __DIR__ . '/../../lib/functions.php';

header('Cache-Control: no-store');
$pageTitle = 'Bantuan Akses Akun';
require __DIR__ . '/../../templates/header.php';
?>
<section class="min-h-[55vh] flex items-center justify-center px-4 py-12">
    <div class="max-w-md w-full rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
        <h1 class="text-2xl font-bold text-slate-900">Lupa kata sandi?</h1>
        <p class="mt-3 text-slate-600">Hubungi BKK atau Admin Sekolah untuk verifikasi identitas dan bantuan memulihkan akun.</p>
        <a href="<?= e(base_url('/login')) ?>" class="mt-6 inline-flex rounded-xl bg-primary-600 px-4 py-2 font-semibold text-white">Kembali ke halaman masuk</a>
    </div>
</section>
<?php require __DIR__ . '/../../templates/footer.php'; ?>
