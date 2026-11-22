<?php
require __DIR__ . '/inc/layout.php';

$years = (int) date('Y') - $church['foundedYear'];
$groupCount = array_sum(array_map(fn($k) => count($k['groups']), $persekutuan));

$gallery = [
    [['src' => $photos['kids']], ['src' => $photos['arsipSekolahMinggu'], 'archive' => true], ['src' => $photos['piano']], ['src' => $photos['prayer']]],
    [['src' => $photos['youth']], ['src' => $photos['arsipPMJD'], 'archive' => true], ['src' => $photos['hands']], ['src' => $photos['bible']]],
    [['src' => $photos['songbook']], ['src' => $photos['arsipPemuda'], 'archive' => true], ['src' => $photos['reading']], ['src' => $photos['seedling']]],
];

page_start();

/* ---------- Hero: jendela salib ---------- */
$before = '
  <div class="hero" data-hero>
    <h1 class="hero__name">' . chars('Kemang', '', 0.5) . ' ' . chars('Pratama', 'it', 0.8) . '</h1>
    <div class="hero__meta label">
      <span>Gereja Kristen Indonesia</span>
      <span class="hero__scroll"><span class="hero__line"><span></span></span>Gulir</span>
      <span class="ta-r">Bekasi · ' . $church['foundedYear'] . '</span>
    </div>
  </div>';
$after = '
  <div>
    <p class="xwin__verse">“Akulah terang dunia.”</p>
    <p class="label xwin__ref">Yohanes 8:12</p>
  </div>';
cross_window($photos['sanctuary'], $before, $after);
?>

<!-- Marquee -->
<section class="marquee-band" aria-label="Kasih, iman, pengharapan">
  <?= marquee(['Kasih', 'Iman', 'Pengharapan'], 2.2, 'mq-xl', 'it') ?>
  <?= marquee(['Bersekutu', 'Beribadah', 'Melayani', 'Bersaksi'], -1.6, 'mq-xl mt-1', 'outline-text', 'faint') ?>
</section>

<!-- Ibadah -->
<section class="wrap sec">
  <div class="row-between">
    <?= kicker('Ibadah Minggu') ?>
    <?= arrow_link(url('ibadah'), 'Jadwal lengkap', 'red') ?>
  </div>
  <div class="mt-10"><?php service_times(); ?></div>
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
