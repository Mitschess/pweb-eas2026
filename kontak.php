<?php
require __DIR__ . '/inc/layout.php';
page_start('Kontak · GKI Kemang Pratama', 'Alamat, Instagram, YouTube, dan email GKI Kemang Pratama, Bekasi.');

$contacts = array_values(array_filter([
    $church['phone'] ? ['k' => 'Telepon', 'v' => $church['phone'], 'href' => 'tel:' . $church['phone']] : null,
    $church['whatsapp'] ? ['k' => 'WhatsApp', 'v' => '+' . $church['whatsapp'], 'href' => 'https://wa.me/' . $church['whatsapp']] : null,
]));

page_head('Kontak', ['Kami ingin', '<i>mendengar Anda.</i>'], 'Ikuti kabar jemaat lewat media sosial, atau kirim email ke kantor gereja.');
?>

<section class="wrap contact">
  <div class="contact__a">
    <?= kicker('Media sosial &amp; email') ?>
    <div class="mt-8 reveal"><?php social_list(); ?></div>
  </div>

  <div class="contact__b">
    <?= kicker('Alamat') ?>
    <address class="contact__addr">
      <?php foreach ($church['addressLines'] as $i => $l): ?><span<?= $i === 1 ? ' class="it"' : '' ?>><?= e($l) ?></span><?php endforeach; ?>
    </address>
    <?php if ($contacts): ?>
      <dl class="contact__list">
        <?php foreach ($contacts as $c): ?>
          <div><dt class="label mute"><?= e($c['k']) ?></dt><dd><a href="<?= e($c['href']) ?>"><?= e($c['v']) ?></a></dd></div>
        <?php endforeach; ?>
      </dl>
    <?php endif; ?>
    <div class="mt-10 reveal"><?php map_frame('map--md'); ?></div>
  </div>
</section>

<?php
page_end();
