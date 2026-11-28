<?php

$viewerRole = getUserRole();

$services = [
    [
        'id' => 'profil',
        'title' => 'Perbarui Profil',
        'description' => 'Perbarui biodata dan status karier supaya informasi alumni tetap akurat.',
        'prepare' => 'Siapkan biodata terbaru serta informasi pekerjaan, studi lanjut, atau usaha sesuai kondisi Anda.',
        'step' => 'Buka Profil Saya, pilih Biodata atau Karier, lalu simpan. Di bagian Biodata, Anda juga bisa mengatur apakah profil tampil di direktori alumni.',
        'path' => '/alumni/profil',
        'action' => 'Buka Profil Saya',
        'guestAction' => 'Masuk untuk memperbarui profil',
    ],
    [
        'id' => 'tracer-study',
        'title' => 'Isi Tracer Study',
        'description' => 'Ceritakan kegiatan setelah lulus untuk membantu sekolah mengevaluasi pendidikan dan kompetensi keahlian.',
        'prepare' => 'Siapkan informasi kegiatan saat ini. Jika bekerja, siapkan juga detail pekerjaan dan waktu tunggu setelah lulus.',
        'step' => 'Buka kuesioner, isi bagian yang sesuai dengan kegiatan Anda, lalu kirim jawaban.',
        'path' => '/alumni/tracer-study',
        'action' => 'Buka Kuesioner',
        'guestAction' => 'Masuk untuk mengisi tracer study',
    ],
    [
        'id' => 'dokumen',
        'title' => 'Ajukan Dokumen',
        'description' => 'Ajukan legalisir ijazah atau transkrip, surat keterangan lulus, atau duplikat dokumen.',
        'prepare' => 'Tentukan jenis dokumen, keperluan, dan jumlah salinan. Siapkan berkas PDF, JPG, atau PNG bila ingin menambahkan lampiran.',
        'step' => 'Kirim formulir pengajuan, lalu cek status, catatan admin, dan jadwal pengambilan jika tersedia di Riwayat Pengajuan.',
        'path' => '/alumni/dokumen',
        'action' => 'Buka Pengajuan Dokumen',
        'guestAction' => 'Masuk untuk mengajukan dokumen',
    ],
];

require_once __DIR__ . '/../../templates/header.php';
?>

<section class="border-b border-slate-800 bg-slate-900 py-12 text-white sm:py-16" aria-labelledby="layanan-title">
    <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
        <h1 id="layanan-title" class="text-3xl font-extrabold tracking-tight sm:text-5xl">Layanan Alumni</h1>
        <p class="mt-4 max-w-2xl text-base leading-relaxed text-slate-200 sm:text-lg">
            Gunakan akun alumni SMK Pasundan 2 Bandung yang aktif untuk memperbarui profil, mengisi tracer study, dan mengajukan dokumen.
        </p>
    </div>
</section>

<div class="mx-auto max-w-7xl px-4 py-10 sm:px-6 sm:py-14 lg:px-8">
    <div class="grid gap-5 md:grid-cols-3">
        <?php foreach ($services as $service): ?>
            <section id="<?= e($service['id']) ?>" aria-labelledby="<?= e($service['id'] . '-title') ?>"
                     class="flex scroll-mt-24 flex-col rounded-2xl border border-slate-200 bg-white p-5 shadow-soft sm:p-6">
                <h2 id="<?= e($service['id'] . '-title') ?>" class="text-xl font-extrabold tracking-tight text-slate-900">
                    <?= e($service['title']) ?>
                </h2>
                <p class="mt-2 text-sm leading-relaxed text-slate-600"><?= e($service['description']) ?></p>
                <dl class="mb-7 mt-5 space-y-4 border-t border-slate-200 pt-5 text-sm leading-relaxed">
                    <div>
                        <dt class="font-bold text-slate-900">Yang perlu disiapkan</dt>
                        <dd class="mt-1 text-slate-600"><?= e($service['prepare']) ?></dd>
                    </div>
                    <div>
                        <dt class="font-bold text-slate-900">Cara menggunakan</dt>
                        <dd class="mt-1 text-slate-600"><?= e($service['step']) ?></dd>
                    </div>
                </dl>
                <?php if ($viewerRole === 'alumni' || $viewerRole === null): ?>
                    <a href="<?= e(base_url($viewerRole === 'alumni' ? $service['path'] : '/login')) ?>"
                       class="mt-auto inline-flex min-h-11 w-fit items-center rounded-xl bg-primary-700 px-4 py-2.5 text-sm font-bold text-white hover:bg-primary-800 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-primary-700">
                        <?= e($viewerRole === 'alumni' ? $service['action'] : $service['guestAction']) ?>
                    </a>
                <?php endif; ?>
            </section>
        <?php endforeach; ?>
    </div>

    <?php if ($viewerRole === null): ?>
        <p class="mt-6 text-sm text-slate-600">
            Belum memiliki akun alumni?
            <a href="<?= e(base_url('/register')) ?>" class="font-bold text-primary-700 underline underline-offset-4">Daftar sebagai alumni</a>
        </p>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/../../templates/footer.php'; ?>
