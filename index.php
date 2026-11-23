<?php
require __DIR__ . '/inc/layout.php';

$years = (int) date('Y') - $church['foundedYear'];
$groupCount = array_sum(array_map(fn($k) => count($k['groups']), $persekutuan));
$dir = 'https://www.google.com/maps/dir/?api=1&destination=' . rawurlencode($church['mapsQuery']);
$sm = $categoricalServices[0] ?? null;

$gallery = [
    [['src' => $photos['kids']], ['src' => $photos['arsipSekolahMinggu'], 'archive' => true], ['src' => $photos['piano']], ['src' => $photos['prayer']]],
    [['src' => $photos['youth']], ['src' => $photos['arsipPMJD'], 'archive' => true], ['src' => $photos['hands']], ['src' => $photos['bible']]],
    [['src' => $photos['songbook']], ['src' => $photos['arsipPemuda'], 'archive' => true], ['src' => $photos['reading']], ['src' => $photos['seedling']]],
];

page_start();
?>

<section class="door wrap">
  <div class="door__top">
    <div class="door__copy">
      <?= kicker('Gereja Kristen Indonesia · Bekasi') ?>
      <?= lines(['Selamat datang', 'di <i class="red">Kemang Pratama.</i>'], 'door__title mt-8', 'h1', false) ?>
      <p class="door__lead reveal" style="--d:.25s">Jemaat sejak <?= (int) $church['foundedYear'] ?>. Terbuka bagi siapa saja — datang apa adanya, tidak perlu mendaftar.</p>
      <div class="door__cta reveal" style="--d:.35s">
        <?= pill('#jadwal', 'Jadwal ibadah', 'ink') ?>
        <?= pill($dir, 'Arah ke gereja', 'line', true) ?>
      </div>
    </div>
    <?= photo($photos['sanctuary'], 'Ruang ibadah GKI Kemang Pratama', 'door__photo', ['eager' => true, 'parallax' => 0, 'caption' => '<span>Minggu · Bekasi</span>']) ?>
  </div>

  <div id="jadwal" class="door__times">
    <div class="row-between">
      <?= kicker('Ibadah Minggu · WIB') ?>
      <?= arrow_link(url('ibadah'), 'Jadwal lengkap', 'red') ?>
    </div>
    <div class="mt-8"><?php service_times(); ?></div>
  </div>

  <div class="door__arrive">
    <address class="door__addr">
      <?php foreach ($church['addressLines'] as $i => $l): ?>
        <span<?= $i === 1 ? ' class="it"' : '' ?>><?= e($l) ?></span>
      <?php endforeach; ?>
    </address>
    <?php if ($sm): ?>
      <p class="door__note">
        <span class="label mute"><?= e($sm['name']) ?></span>
        <span><?= e($sm['time']) ?> WIB · <?= e($sm['when']) ?></span>
      </p>
    <?php endif; ?>
    <p class="door__note">
      <span class="label mute">Pertama kali</span>
      <span>Datang 10–15 menit lebih awal. Pakaian sopan, anak-anak diterima.</span>
    </p>
  </div>
</section>

<!-- Kisah -->
<section class="wrap sec-b">
  <div class="split">
    <?= photo($photos['arsipSekolahMinggu'], 'Sekolah Minggu GKI Kemang Pratama, 2013', 'split__photo', ['archive' => true, 'parallax' => 4, 'caption' => '<span>Arsip jemaat · 2013</span>']) ?>
    <div class="split__text">
      <?= kicker('Sejak ' . $church['foundedYear']) ?>
      <?= lines(['Berawal dari', '<i class="red">sebuah ruang tamu.</i>'], 'h-lg mt-8') ?>
      <div class="reveal" style="--d:.2s">
        <p class="lead mt-8"><?= e($story[0]) ?></p>
        <?= arrow_link(url('tentang'), 'Kisah kami', 'red mt-8') ?>
      </div>
    </div>
  </div>

  <div class="stats">
    <?php foreach ([[$years, 'tahun penyertaan'], [15, 'jemaat mula-mula'], [$groupCount, 'kelompok persekutuan']] as [$n, $k]): ?>
      <div class="stats__col">
        <?= count_up($n, 'stats__n') ?>
        <p class="label mute mt-4"><?= e($k) ?></p>
      </div>
    <?php endforeach; ?>
  </div>
</section>

<?php verse_band($photos['candle'], 'Firman-Mu itu pelita bagi kakiku dan terang bagi jalanku.', 'Mazmur 119:105'); ?>

<!-- Persekutuan -->
<section class="wrap sec-lg">
  <?= kicker('Persekutuan') ?>
  <?= lines(['Bertumbuh bersama', '<i>di setiap usia.</i>'], 'h-xl mt-8') ?>
  <div class="mt-16"><?php komisi_index(); ?></div>
  <div class="mt-10"><?= pill(url('persekutuan'), 'Lihat persekutuan', 'ink') ?></div>
</section>

<!-- Kehidupan jemaat -->
<section class="life on-dark" data-nav-dark>
  <div class="wrap life__head">
    <div>
      <?= kicker('Kehidupan jemaat', true) ?>
      <?= lines(['Hidup', '<i class="red2">bersama.</i>'], 'h-life mt-8') ?>
    </div>
    <p class="life__sub">Satu tubuh, banyak anggota.</p>
  </div>
  <div class="life__gallery">
    <?php parallax_gallery($gallery, 'wrap'); ?>
    <div class="life__fade life__fade--top"></div>
    <div class="life__fade life__fade--bottom"></div>
  </div>
</section>

<!-- Warta -->
<section class="bg-paper2">
  <div class="wrap sec news">
    <div>
      <?= kicker('Warta jemaat') ?>
      <?= lines(['Kabar', '<i>minggu ini.</i>'], 'h-lg mt-8') ?>
    </div>
    <div class="news__list">
      <?php bulletin_table(3); ?>
      <div class="news__links">
        <?= arrow_link(url('warta'), 'Semua warta', 'red') ?>
        <?= arrow_link(url('artikel'), 'Artikel & renungan') ?>
      </div>
    </div>
  </div>
</section>

<?php
closing();
page_end();
