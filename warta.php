<?php
require __DIR__ . '/inc/layout.php';
page_start('Warta Jemaat · GKI Kemang Pratama', 'Warta jemaat GKI Kemang Pratama dalam bentuk PDF.');

page_head('Warta Jemaat', ['Warta', '<i>Jemaat.</i>'], 'Warta mingguan berisi pengumuman, jadwal pelayanan, dan kabar jemaat.');
?>

<section class="wrap warta">
  <div class="warta__a">
    <?= kicker('Warta Jemaat · PDF') ?>
    <p class="warta__note">Klik judul untuk membuka berkas PDF di tab baru.</p>
    <?= arrow_link(url('artikel'), 'Cari renungan? Buka Artikel', 'red mt-8') ?>
  </div>
  <div class="warta__b reveal"><?php bulletin_table(); ?></div>
</section>

<?php
page_end();
