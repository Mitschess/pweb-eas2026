<?php
require __DIR__ . '/inc/layout.php';

$years = (int) date('Y') - $church['instituted'];
$groupCount = array_sum(array_map(fn($k) => count($k['groups']), $persekutuan));

$gallery = [
    [['src' => $photos['kebersamaan']], ['src' => $photos['taman_miniatur']], ['src' => $photos['retret']], ['src' => $photos['sekolah_minggu']]],
    [['src' => $photos['hut_ri']], ['src' => $photos['saber']], ['src' => $photos['kebersamaan_pemuda']], ['src' => $photos['ngopi']]],
    [['src' => $photos['katekisasi']], ['src' => $photos['ultah_sm']], ['src' => $photos['kumpul_remaja']], ['src' => $photos['doa_pagi']]],
];

$times = array_column($sundayServices, 'time');
$timesText = implode(', ', array_slice($times, 0, -1)) . ', dan ' . end($times);

page_start();
?>

<!-- Pembuka: video intro dalam bingkai (sumber animasinya di luar repo, lihat README) -->
<section class="vhero wrap">
  <div class="vhero__text">
    <?= kicker('Gereja Kristen Indonesia') ?>
    <?= lines(['Kemang', '<i class="red">Pratama.</i>'], 'vhero__title mt-8', 'h1', false) ?>
    <p class="vhero__lede">Bersekutu sejak <?= e((string) $church['foundedYear']) ?> di Bekasi. Kebaktian Minggu pukul <?= e($timesText) ?> WIB.</p>
    <div class="vhero__btns">
      <?= pill(url('ibadah'), 'Jadwal ibadah', 'ink') ?>
      <?= arrow_link(url('tentang'), 'Tentang kami', 'red') ?>
    </div>
  </div>
  <figure class="vhero__frame">
    <div class="vhero__screen">
      <video class="vhero__video" autoplay muted loop playsinline preload="auto" poster="<?= e(asset('assets/video/intro-poster.jpg')) ?>" aria-label="Video pembuka: salib bercahaya, nama Kemang Pratama, dan ayat Yohanes 8:12" data-intro-video>
        <source src="<?= e(asset('assets/video/intro.mp4')) ?>" type="video/mp4">
      </video>
    </div>
    <figcaption class="vhero__cap label">
      <span>Video pembuka · 0:13</span>
      <button type="button" class="vhero__toggle label" data-video-toggle>Jeda</button>
    </figcaption>
  </figure>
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
    <?= photo($photos['arsipSekolahMinggu'], 'Sekolah Minggu GKI Kemang Pratama, 2013', 'split__photo', ['archive' => true, 'caption' => '<span>Arsip jemaat · 2013</span>']) ?>
    <div class="split__text">
      <?= kicker('Sejak ' . $church['foundedYear']) ?>
      <?= lines(['Sejarah', '<i class="red">GKI Kemang Pratama.</i>'], 'h-lg mt-8') ?>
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
    <?php photo_gallery($gallery, 'wrap'); ?>
    <div class="life__fade life__fade--top"></div>
    <div class="life__fade life__fade--bottom"></div>
  </div>
</section>

<!-- Warta -->
<section class="bg-paper2">
  <div class="wrap sec news">
    <div>
      <?= kicker('Warta jemaat') ?>
      <?= lines(['Warta', '<i>Jemaat.</i>'], 'h-lg mt-8') ?>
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
