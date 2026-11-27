<?php
require __DIR__ . '/inc/layout.php';
page_start('Tentang Kami · GKI Kemang Pratama', 'Visi, misi, sejarah, dan Majelis Jemaat GKI Kemang Pratama, Bekasi.');

$anchors = ['#visi' => 'Visi', '#misi' => 'Misi', '#sejarah' => 'Sejarah', '#majelis' => 'Majelis Jemaat'];

page_head('Tentang kami', ['Penyertaan', '<i>Tuhan nyata.</i>'], 'Dari persekutuan doa kecil di Bekasi, menjadi jemaat yang terus bertumbuh.', $photos['tampak_depan'], anchor_nav($anchors));
?>

<!-- Visi -->
<section class="wrap sec visi" id="visi">
  <?= kicker('Visi') ?>
  <p class="visi__text reveal"><?= e($visi) ?></p>
</section>

<!-- Misi -->
<section class="wrap sec-b" id="misi">
  <?= kicker('Misi') ?>
  <div class="tenets">
    <?php foreach ($misi as $i => $t): ?>
      <div class="tenets__item reveal" style="--d:<?= $i * 0.1 ?>s">
        <p class="label mute tnum"><?= str_pad((string) ($i + 1), 2, '0', STR_PAD_LEFT) ?></p>
        <p class="tenets__title mt-4"><?= e($t['title']) ?><span class="red">.</span></p>
        <p class="tenets__body"><?= e($t['body']) ?></p>
      </div>
    <?php endforeach; ?>
  </div>
</section>

<!-- Sejarah -->
<section class="bg-paper2" id="sejarah">
  <div class="wrap sec story">
    <div>
      <?= lines(['Sejarah gereja', '<i class="red">GKI Kemang Pratama.</i>'], 'h-md mt-8') ?>
    </div>
    <div class="story__text reveal">
      <?php foreach ($story as $i => $p): ?>
        <p<?= $i === 0 ? ' class="dropcap"' : '' ?>><?= e($p) ?></p>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<?php timeline(); ?>

<!-- Majelis Jemaat -->
<section class="wrap sec" id="majelis">
  <?= kicker('Majelis Jemaat') ?>
  <?= lines(['Melayani', '<i>bersama jemaat.</i>'], 'h-md mt-8') ?>
  <div class="majelis">
    <?php foreach ($majelis as $i => $m): ?>
      <div class="majelis__item reveal" style="--d:<?= $i * 0.1 ?>s">
        <?php if (!empty($m['photo'])): ?>
          <?= photo($m['photo'], $m['name'] !== '' ? $m['name'] : $m['role'], 'majelis__photo', ['parallax' => 0]) ?>
        <?php else: ?>
          <div class="photo majelis__photo"><div class="photo__frame"></div></div>
        <?php endif; ?>
        <p class="label red"><?= e($m['role']) ?></p>
        <p class="majelis__name<?= $m['name'] === '' ? ' is-empty' : '' ?>"><?= $m['name'] !== '' ? e($m['name']) : 'Nama menyusul' ?></p>
      </div>
    <?php endforeach; ?>
  </div>
</section>

<?php
verse_band($photos['crossWall'], 'Tidak ada seorang pun yang dapat meletakkan dasar lain, yaitu Yesus Kristus.', '1 Korintus 3:11');
closing($photos['ps_nafiri2']);
page_end();
