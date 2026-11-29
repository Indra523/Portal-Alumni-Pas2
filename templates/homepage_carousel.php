<?php
$schoolPhotos = [
    ['carou1.webp', 'Siswa berbaris di halaman SMK Pasundan 2 Bandung', 1280, 960],
    ['carou2.webp', 'Sekelompok siswi berpose bersama di koridor sekolah', 1024, 576],
    ['carou3.webp', 'Siswa dan guru berfoto di laboratorium komputer', 1024, 454],
    ['carou4.webp', 'Gedung dan lapangan SMK Pasundan 2 Bandung', 1600, 763],
];
?>
<div class="portal-carousel" role="region" aria-roledescription="karusel" aria-label="Dokumentasi sekolah">
    <div class="portal-carousel-stage" id="portal-carousel-photos">
        <?php foreach ($schoolPhotos as $index => [$filename, $description, $width, $height]): ?>
            <?php $position = match ($index) {
                0 => 'current',
                1 => 'next',
                count($schoolPhotos) - 1 => 'previous',
                default => 'hidden',
            }; ?>
            <div class="portal-carousel-photo" data-position="<?= $position ?>" <?= $index > 0 ? 'aria-hidden="true"' : '' ?>>
                <img src="<?= e(base_url('/assets/img/carousel/' . $filename)) ?>" alt="<?= e($description) ?>"
                     width="<?= $width ?>" height="<?= $height ?>" <?= $index === 0 ? 'fetchpriority="high"' : 'decoding="async"' ?>>
                <span class="portal-carousel-fallback" hidden>Foto tidak tersedia</span>
            </div>
        <?php endforeach; ?>
        <button class="portal-carousel-arrow portal-carousel-previous" type="button" data-step="-1" aria-label="Foto sebelumnya" aria-controls="portal-carousel-photos">
            <svg aria-hidden="true" width="24" height="24" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="m15 5-7 7 7 7"/></svg>
        </button>
        <button class="portal-carousel-arrow portal-carousel-next" type="button" data-step="1" aria-label="Foto berikutnya" aria-controls="portal-carousel-photos">
            <svg aria-hidden="true" width="24" height="24" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="m9 5 7 7-7 7"/></svg>
        </button>
    </div>
    <div class="portal-carousel-pagination" role="group" aria-label="Pilih foto">
        <?php foreach ($schoolPhotos as $index => $photo): ?>
            <button type="button" data-index="<?= $index ?>" aria-label="Foto <?= $index + 1 ?> dari <?= count($schoolPhotos) ?>"
                    aria-controls="portal-carousel-photos" <?= $index === 0 ? 'aria-current="true"' : '' ?>></button>
        <?php endforeach; ?>
    </div>
    <p class="sr-only" role="status" aria-atomic="true"></p>
</div>
