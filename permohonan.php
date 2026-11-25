<?php
require __DIR__ . '/inc/layout.php';
page_start('Permohonan · GKI Kemang Pratama', 'Ajukan surat permohonan gerejawi GKI Kemang Pratama secara daring lewat Google Form.');

$steps = [
    ['Isi formulir', 'Lengkapi Google Form dan unggah dokumen pendukung bila diminta.'],
    ['Diverifikasi', 'Sekretariat memeriksa data dan meneruskannya ke Majelis Jemaat.'],
    ['Dihubungi', 'Kami menghubungi Anda untuk langkah selanjutnya.'],
];

$formBtn = $permohonanForm !== ''
    ? pill($permohonanForm, 'Isi Google Form', 'ink', true)
    : '<span class="pill pill--off label" aria-disabled="true">Formulir segera tersedia</span>';

page_head('Permohonan', ['Ajukan surat', '<i>permohonan.</i>'], 'Semua permohonan surat gerejawi dikirim lewat Google Form. Pengisian sekitar 5–10 menit.', '', $formBtn);
?>

<section class="wrap sec">
  <div class="row-between">
    <?= kicker('Jenis permohonan') ?>
    <p class="label mute">Satu formulir untuk semua jenis</p>
  </div>
  <ul class="ptypes">
    <?php foreach ($permohonanTypes as $i => $t): ?>
      <li class="ptypes__item reveal" style="--d:<?= ($i % 3) * 0.08 ?>s">
        <span class="label mute tnum"><?= str_pad((string) ($i + 1), 2, '0', STR_PAD_LEFT) ?></span>
        <h3 class="ptypes__title"><?= e($t['title']) ?></h3>
        <p class="ptypes__body"><?= e($t['body']) ?></p>
      </li>
    <?php endforeach; ?>
  </ul>
</section>

<section class="bg-paper2">
  <div class="wrap sec two-col">
    <div class="two-col__a">
      <?= kicker('Alur') ?>
      <?= lines(['Persyaratan', '<i>Attestasi Masuk.</i>'], 'h-md mt-8') ?>
      <ol class="steps mt-10">
        <?php foreach ($steps as $i => [$t, $b]): ?>
          <li class="reveal" style="--d:<?= $i * 0.08 ?>s">
            <span class="steps__no"><?= $i + 1 ?></span>
            <span><span class="steps__title"><?= e($t) ?></span><span class="steps__body"><?= e($b) ?></span></span>
          </li>
        <?php endforeach; ?>
      </ol>
      <div class="mt-10"><?= $formBtn ?></div>
    </div>
  </div>

    <div class="wrap sec two-col">
    <div class="two-col__a">
      <?= kicker('Alur') ?>
      <?= lines(['Pendaftaran', '<i>Baptis Anak.</i>'], 'h-md mt-8') ?>
      <ol class="steps mt-10">
        <?php foreach ($steps as $i => [$t, $b]): ?>
          <li class="reveal" style="--d:<?= $i * 0.08 ?>s">
            <span class="steps__no"><?= $i + 1 ?></span>
            <span><span class="steps__title"><?= e($t) ?></span><span class="steps__body"><?= e($b) ?></span></span>
          </li>
        <?php endforeach; ?>
      </ol>
      <div class="mt-10"><?= $formBtn ?></div>
    </div>
  </div>

    <div class="wrap sec two-col">
    <div class="two-col__a">
      <?= kicker('Alur') ?>
      <?= lines(['Pendaftaran', '<i>Katekisasi.</i>'], 'h-md mt-8') ?>
      <ol class="steps mt-10">
        <?php foreach ($steps as $i => [$t, $b]): ?>
          <li class="reveal" style="--d:<?= $i * 0.08 ?>s">
            <span class="steps__no"><?= $i + 1 ?></span>
            <span><span class="steps__title"><?= e($t) ?></span><span class="steps__body"><?= e($b) ?></span></span>
          </li>
        <?php endforeach; ?>
      </ol>
      <div class="mt-10"><?= $formBtn ?></div>
    </div>
  </div>

    <div class="wrap sec two-col">
    <div class="two-col__a">
      <?= kicker('Alur') ?>
      <?= lines(['Persyaratan', '<i>Pemberkatan Pernikahan.</i>'], 'h-md mt-8') ?>
      <ol class="steps mt-10">
        <?php foreach ($steps as $i => [$t, $b]): ?>
          <li class="reveal" style="--d:<?= $i * 0.08 ?>s">
            <span class="steps__no"><?= $i + 1 ?></span>
            <span><span class="steps__title"><?= e($t) ?></span><span class="steps__body"><?= e($b) ?></span></span>
          </li>
        <?php endforeach; ?>
      </ol>
      <div class="mt-10"><?= $formBtn ?></div>
    </div>
  </div>
</section>

<section class="bg-paper2">

</section>

<section class="bg-paper2">

</section>

<section class="bg-paper2">

</section>


<?php
closing($photos['crossWall']);
page_end();
