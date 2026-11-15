<?php
require __DIR__ . '/inc/layout.php';
page_start('Tentang Kami · GKI Kemang Pratama');

page_head('Tentang kami', ['Penyertaan', '<i>Tuhan nyata.</i>'], 'Dari persekutuan doa kecil di Bekasi, menjadi jemaat yang terus bertumbuh.', $photos['window']);
?>

<section class="wrap sec">
  <div class="story">
    <div>
      <?= kicker('Kisah') ?>
      <?= lines(['Bermula dari', '<i class="red">obrolan para ibu.</i>'], 'h-md mt-8') ?>
    </div>
    <div class="story__text reveal">
      <?php foreach ($story as $i => $p): ?>
        <p<?= $i === 0 ? ' class="dropcap"' : '' ?>><?= e($p) ?></p>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<?php history_scroller(); ?>

<section class="wrap sec">
  <?= kicker('Yang kami pegang') ?>
  <div class="tenets">
    <?php foreach ($tenets as $i => $t): ?>
      <div class="tenets__item reveal" style="--d:<?= $i * 0.1 ?>s">
        <p class="tenets__title"><?= e($t['title']) ?><span class="red">.</span></p>
        <p class="tenets__body"><?= e($t['body']) ?></p>
      </div>
    <?php endforeach; ?>
  </div>

  <div class="pastor">
    <?= kicker('Pendeta jemaat') ?>
    <p class="pastor__name"><?= e($church['pastor']) ?></p>
  </div>
</section>

<?php
verse_band($photos['crossWall'], 'Tidak ada seorang pun yang dapat meletakkan dasar lain, yaitu Yesus Kristus.', '1 Korintus 3:11');
closing($photos['crossDusk']);
page_end();
