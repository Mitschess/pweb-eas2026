<?php
require __DIR__ . '/inc/layout.php';
page_start('Pelayanan · GKI Kemang Pratama');

// Filter bekerja tanpa JavaScript (lewat ?kelompok=...), dan langsung tanpa muat ulang bila JS aktif.
$filters = ['Semua', 'Komisi', 'Tim', 'Pokja'];
$f = in_array($_GET['kelompok'] ?? '', $filters, true) ? $_GET['kelompok'] : 'Semua';

page_head('Pelayanan', ['Ada tempat', '<i>untuk tangan Anda.</i>'], 'Tidak harus sudah siap. Mulailah dari salah satu.', $photos['hands']);

echo marquee(array_column($ministries, 'name'), 1.6, 'mq-md marquee--rule mt-20', 'it');
?>

<section class="wrap sec">
  <div class="row-between">
    <?= kicker(count($ministries) . ' komisi &amp; tim') ?>
    <div class="filters" data-filter="mindex">
      <?php foreach ($filters as $x): ?>
        <a href="?kelompok=<?= e($x) ?>" data-value="<?= e($x) ?>" class="label<?= $f === $x ? ' is-active' : '' ?>"><?= e($x) ?></a>
      <?php endforeach; ?>
    </div>
  </div>
  <div class="mt-10 reveal" data-filter-target><?php ministry_index($ministries, true, $f); ?></div>
</section>

<?php
closing();
page_end();
