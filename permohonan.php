<?php
require __DIR__ . '/inc/layout.php';
page_start('Permohonan · GKI Kemang Pratama', 'Ajukan surat permohonan gerejawi GKI Kemang Pratama secara daring lewat Google Form.');

$formBtn = $permohonanForm !== ''
    ? pill($permohonanForm, 'Isi Google Form', 'ink', true)
    : '<span class="pill pill--off label" aria-disabled="true">Formulir segera tersedia</span>';

$requirements = [
    [
        'kicker'   => 'Anggota Jemaat GKI Kemang Pratama',
        'title'    => ['Persyaratan', '<i>Attestasi Masuk.</i>'],
        'subtitle' => '',
        'note'     => '',
        'numbered' => true,
        'items'    => [
            ['text' => 'Menyerahkan surat attestasi keluar dari jemaat asal'],
            ['text' => 'Mengisi formulir data jemaat'],
            [
                'text'     => 'Percakapan dengan MJ GKI KP',
                'subLabel' => 'Melengkapi:',
                'sub'      => [
                    'F/C surat baptis',
                    'F/C surat sidi',
                    'F/C surat nikah (pemberkatan & catatan sipil)',
                    'F/C Kartu Tanda Penduduk (KTP)',
                    'F/C Kartu Keluarga (KK)',
                    'Pas foto 2 lembar ukuran 3x4',
                    'Mencantumkan No. Telepon.',
                ],
            ],
        ],
    ],
    [
        'kicker'   => 'Persyaratan',
        'title'    => ['Pendaftaran', '<i>Baptis Anak.</i>'],
        'subtitle' => '',
        'note'     => '',
        'numbered' => false,
        'items'    => [
            ['text' => 'Mengisi formulir pendaftaran'],
            ['text' => 'Fotokopi akte kelahiran'],
            ['text' => 'Surat pengantar dari gereja asal (bagi yang bukan anggota jemaat GKI KP)'],
            ['text' => 'Mengikuti percakapan dengan Majelis Jemaat'],
            ['text' => 'Pewartaan calon baptis'],
        ],
    ],
    [
        'kicker'   => 'Syarat Pendaftaran',
        'title'    => ['Pendaftaran', '<i>Baptis Dewasa & Sidi.</i>'],
        'subtitle' => '',
        'note'     => '',
        'numbered' => false,
        'items'    => [
            ['text' => 'Mengisi formulir pendaftaran'],
            ['text' => 'Surat pengantar dari gereja asal bagi yang bukan anggota dan sudah baptis'],
            ['text' => 'Minimal calon katekisasi sudah kelas 11 atau 2 SMA di bulan Agustus'],
            ['text' => 'Sebelum kelas dimulai, akan diadakan percakapan antara orang tua calon katekisan dengan Majelis Jemaat.'],
        ],
    ],
    [
        'kicker'   => 'Persyaratan',
        'title'    => ['Persyaratan', '<i>Pemberkatan Pernikahan.</i>'],
        'subtitle' => '',
        'note'     => '',
        'numbered' => true,
        'items'    => [
            ['text' => 'Mengisi dan menyampaikan formulir permohonan peneguhan dan pemberkatan nikah kepada Majelis Jemaat, selambat-lambatnya 3 bulan sebelum hari pernikahan.'],
            [
                'text' => 'Pada formulir permohonan perlu dilampirkan dokumen - dokumen sebagai berikut:',
                'sub'  => [
                    'Surat pernyataan tidak terikat pernikahan',
                    'Fotokopi piagam / sertifikat bina pra nikah kedua calon pengantin',
                    'Surat sidi',
                    'Dokumen lainnya sesuai cek list kelengkapan dokumen.',
                ],
            ],
        ],
    ],
];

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

<?php foreach ($requirements as $idx => $req): ?>
  <section class="<?= $idx % 2 === 0 ? 'bg-paper2' : '' ?>">
    <div class="wrap sec two-col">
      <div class="two-col__a">
        <?= kicker($req['kicker']) ?>
        <?= lines($req['title'], 'h-md mt-8') ?>
        <?php if ($req['note'] !== ''): ?>
          <p class="lead mt-6 reveal"><?= e($req['note']) ?></p>
        <?php endif; ?>
        <div class="mt-10"><?= $formBtn ?></div>
      </div>

      <div class="two-col__b">
        <ol class="steps">
          <?php foreach ($req['items'] as $i => $item): ?>
            <li class="reveal" style="--d:<?= $i * 0.06 ?>s">
              <span class="steps__no"><?= $req['numbered'] ? ($i + 1) : '•' ?></span>
              <div>
                <span class="steps__title"><?= e($item['text']) ?></span>
                <?php if (!empty($item['subLabel'])): ?>
                  <span class="steps__body"><?= e($item['subLabel']) ?></span>
                <?php endif; ?>
                <?php if (!empty($item['sub'])): ?>
                  <ul class="steps__sub">
                    <?php foreach ($item['sub'] as $subItem): ?>
                      <li><?= e($subItem) ?></li>
                    <?php endforeach; ?>
                  </ul>
                <?php endif; ?>
              </div>
            </li>
          <?php endforeach; ?>
        </ol>
      </div>
    </div>
  </section>
<?php endforeach; ?>

<?php
closing($photos['crossWall']);
page_end();
