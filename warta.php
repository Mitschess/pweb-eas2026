<?php
require __DIR__ . '/inc/layout.php';
page_start('Warta & Renungan · GKI Kemang Pratama');

$cats = ['Semua', 'Renungan', 'Kerohanian', 'Keluarga', 'Kesehatan', 'Umum'];
$c = in_array($_GET['kategori'] ?? '', $cats, true) ? $_GET['kategori'] : 'Semua';

page_head('Warta & renungan', ['Kabar jemaat,', '<i>santapan rohani.</i>']);
?>

<section class="wrap warta">
  <div class="warta__a">
    <?= kicker('Warta Jemaat · PDF') ?>
    <div class="mt-8 reveal"><?php bulletin_table(); ?></div>
  </div>

  <div class="warta__b">
    <div class="row-between">
      <?= kicker('Tulisan') ?>
      <div class="filters filters--wrap" data-filter="arow">
        <?php foreach ($cats as $x): ?>
          <a href="?kategori=<?= e($x) ?>" data-value="<?= e($x) ?>" class="label<?= $c === $x ? ' is-active' : '' ?>"><?= e($x) ?></a>
        <?php endforeach; ?>
      </div>
    </div>
    <div class="mt-8 alist reveal" data-filter-target>
      <?php foreach ($articles as $a) article_row($a, $c === 'Semua' || $a['category'] === $c); ?>
    </div>
  </div>
</section>

<?php
page_end();
