<?php
require __DIR__ . '/inc/layout.php';
page_start('Artikel · GKI Kemang Pratama', 'Renungan dan tulisan jemaat GKI Kemang Pratama tentang iman, keluarga, dan kehidupan sehari-hari.');

// Filter bekerja tanpa JavaScript (lewat ?kategori=...), dan langsung tanpa muat ulang bila JS aktif.
$cats = array_merge(['Semua'], $articleCategories);
$c = in_array($_GET['kategori'] ?? '', $cats, true) ? $_GET['kategori'] : 'Semua';

page_head('Artikel', ['Renungan', '<i>&amp; Mercusuar.</i>'],);
?>

<section class="wrap artikel">
  <div class="row-between">
    <?= kicker(count($articles) . ' tulisan') ?>
    <div class="filters filters--wrap" data-filter="arow">
      <?php foreach ($cats as $x): ?>
        <a href="?kategori=<?= e($x) ?>" data-value="<?= e($x) ?>" class="label<?= $c === $x ? ' is-active' : '' ?>"><?= e($x) ?></a>
      <?php endforeach; ?>
    </div>
  </div>
  <div class="mt-8 alist reveal" data-filter-target>
    <?php foreach ($articles as $a) article_row($a, $c === 'Semua' || $a['category'] === $c); ?>
  </div>
</section>

<?php
page_end();
