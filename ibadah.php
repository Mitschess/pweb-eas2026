<?php
require __DIR__ . '/inc/layout.php';
page_start('Jadwal Ibadah · GKI Kemang Pratama');

$tips = [
    ['Datang lebih awal', '10–15 menit sebelum ibadah.'],
    ['Pakaian sopan', 'Rapi dan nyaman, tanpa aturan khusus.'],
    ['Bawa anak', 'Ada Sekolah Minggu untuk mereka.'],
];

page_head('Ibadah', ['Mari', '<i>beribadah bersama.</i>'], 'Terbuka untuk siapa saja. Tidak perlu mendaftar.');
?>

<section class="dark-band" data-nav-dark>
  <?= light_dust(0.8, 'dark-band__dust') ?>
  <div class="wrap dark-band__inner">
    <?= kicker('Kebaktian Minggu · WIB', true) ?>
    <div class="mt-10"><?php service_times(true); ?></div>
  </div>
</section>

<section class="wrap sec two-col">
  <div class="two-col__a">
    <?= kicker('Kategorial') ?>
    <div class="mt-10"><?php categorical_table(); ?></div>
  </div>
  <div class="two-col__b">
    <?= kicker('Pertama kali?') ?>
    <ol class="steps mt-10">
      <?php foreach ($tips as $i => [$t, $b]): ?>
        <li class="reveal" style="--d:<?= $i * 0.08 ?>s">
          <span class="steps__no"><?= $i + 1 ?></span>
          <span><span class="steps__title"><?= e($t) ?></span><span class="steps__body"><?= e($b) ?></span></span>
        </li>
      <?php endforeach; ?>
    </ol>
  </div>
</section>

<?php
closing($photos['ps_nafiri']);
page_end();
