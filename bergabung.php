<?php
require __DIR__ . '/inc/layout.php';
page_start('Bergabung · GKI Kemang Pratama');

$paths = [
    ['title' => 'Atestasi', 'who' => 'Sudah dibaptis/sidi di gereja lain', 'steps' => ['Minta surat atestasi dari jemaat lama.', 'Tercatat sebagai anggota GKI Kemang Pratama.']],
    ['title' => 'Baptis &amp; Sidi', 'who' => 'Belum dibaptis atau sidi', 'steps' => ['Ikuti katekisasi, mulai setiap Agustus.', 'Terima Baptis Kudus atau Sidi.']],
];

page_head('Bergabung', ['Menjadi bagian', '<i>dari keluarga ini.</i>'], 'Dua jalan menjadi anggota jemaat.');
?>

<section class="wrap paths">
  <?php foreach ($paths as $i => $p): ?>
    <div class="paths__col reveal" style="--d:<?= $i * 0.1 ?>s">
      <?= kicker(e($p['who'])) ?>
      <?= lines([$i === 0 ? $p['title'] : '<i>' . $p['title'] . '</i>'], 'h-path mt-8') ?>
      <ol class="steps mt-10">
        <?php foreach ($p['steps'] as $j => $s): ?>
          <li><span class="steps__no"><?= $j + 1 ?></span><span class="steps__text"><?= e($s) ?></span></li>
        <?php endforeach; ?>
      </ol>
    </div>
  <?php endforeach; ?>
</section>

<section class="wrap sec-faq">
  <div><?= kicker('Tanya jawab') ?></div>
  <div>
    <?php faq(); ?>
    <?= arrow_link(url('kontak'), 'Hubungi kantor gereja', 'red mt-10') ?>
  </div>
</section>

<?php
closing($photos['crossWall']);
page_end();
