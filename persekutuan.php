<?php
require __DIR__ . '/inc/layout.php';
page_start('Persekutuan · GKI Kemang Pratama', 'Persekutuan jemaat GKI Kemang Pratama menurut rentang usia: Komisi Pemuda, Komisi Dewasa, dan Komisi Jemaat Senior.');

$anchors = [];
foreach ($persekutuan as $k) $anchors['#' . $k['slug']] = $k['short'];

page_head('Persekutuan', ['Bertumbuh bersama', '<i>di setiap usia.</i>'], 'Persekutuan jemaat dikelompokkan menurut rentang usia. Silakan bergabung.', $photos['hands'], anchor_nav($anchors));
?>

<?php foreach ($persekutuan as $i => $k): ?>
  <section class="komisi<?= $i % 2 ? ' bg-paper2' : '' ?>" id="<?= e($k['slug']) ?>">
    <div class="wrap komisi__inner">
      <div class="komisi__top<?= $i % 2 ? ' komisi__top--flip' : '' ?>">
        <div class="komisi__head">
          <p class="label mute tnum"><?= str_pad((string) ($i + 1), 2, '0', STR_PAD_LEFT) ?> / <?= str_pad((string) count($persekutuan), 2, '0', STR_PAD_LEFT) ?></p>
          <?= kicker(e($k['usia']), false, 'mt-8') ?>
          <?= lines(['Komisi', '<i class="red">' . e($k['short']) . '.</i>'], 'h-lg mt-6') ?>
          <p class="lead mt-8 reveal"><?= e($k['intro']) ?></p>
        </div>
        <?= photo($k['photo'], $k['komisi'], 'komisi__photo') ?>
      </div>

      <ul class="glist">
        <?php foreach ($k['groups'] as $j => $g): ?>
          <li class="glist__row reveal" style="--d:<?= $j * 0.08 ?>s">
            <h3 class="glist__name"><?= e($g['name']) ?></h3>
            <p class="glist__body"><?= e($g['body']) ?></p>
            <p class="label glist__when<?= $g['jadwal'] === '' ? ' mute' : ' red' ?>"><?= $g['jadwal'] !== '' ? e($g['jadwal']) : 'Jadwal menyusul' ?></p>
          </li>
        <?php endforeach; ?>
      </ul>
    </div>
  </section>
<?php endforeach; ?>

<section class="wrap sec-b komisi-cta">
  <p class="komisi-cta__text">Ingin ikut? Datang saja, atau tanyakan jadwalnya ke kantor gereja.</p>
  <?= pill(url('kontak'), 'Hubungi kami', 'ink') ?>
</section>

<?php
closing($photos['crossDusk']);
page_end();
