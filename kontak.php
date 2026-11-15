<?php
require __DIR__ . '/inc/layout.php';

/* ------------------------------------------------------------------ */
/* Pemrosesan formulir                                                 */
/* ------------------------------------------------------------------ */
$errors = [];
$old = ['nama' => '', 'kota' => '', 'email' => '', 'pesan' => ''];
$sent = isset($_GET['terkirim']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach ($old as $k => $_) $old[$k] = trim((string) ($_POST[$k] ?? ''));

    if (!csrf_check($_POST['csrf'] ?? null)) $errors['form'] = 'Sesi formulir kedaluwarsa. Silakan kirim ulang.';
    if (($_POST['website'] ?? '') !== '') $errors['form'] = 'Pesan tidak dapat dikirim.'; // jebakan bot
    if ($old['nama'] === '' || mb_strlen($old['nama']) > 100) $errors['nama'] = 'Isi nama Anda.';
    if ($old['kota'] === '' || mb_strlen($old['kota']) > 80) $errors['kota'] = 'Isi kota Anda.';
    if (!filter_var($old['email'], FILTER_VALIDATE_EMAIL)) $errors['email'] = 'Alamat email belum benar.';
    if ($old['pesan'] === '' || mb_strlen($old['pesan']) > 3000) $errors['pesan'] = 'Tulis pesan Anda (maks. 3000 karakter).';

    if (!$errors) {
        $text = "Halo GKI Kemang Pratama,\n\n{$old['pesan']}\n\n— {$old['nama']} ({$old['kota']}, {$old['email']})";

        // 1) Simpan ke berkas (selalu), agar pesan tidak hilang
        $dir = __DIR__ . '/storage';
        if (!is_dir($dir)) @mkdir($dir, 0750, true);
        $safe = fn(string $v) => preg_match('/^[=+\-@]/', $v) ? "'" . $v : $v; // cegah formula CSV
        if ($fh = @fopen($dir . '/pesan.csv', 'a')) {
            flock($fh, LOCK_EX);
            fputcsv($fh, [date('Y-m-d H:i:s'), $safe($old['nama']), $safe($old['kota']), $safe($old['email']), $safe($old['pesan'])]);
            flock($fh, LOCK_UN);
            fclose($fh);
        }

        // 2) Teruskan ke WhatsApp atau email kantor gereja bila sudah diisi di inc/data.php
        if ($church['whatsapp']) {
            header('Location: https://wa.me/' . rawurlencode($church['whatsapp']) . '?text=' . rawurlencode($text), true, 303);
            exit;
        }
        if ($church['email']) {
            $headers = 'Reply-To: ' . str_replace(["\r", "\n"], '', $old['email']) . "\r\nContent-Type: text/plain; charset=UTF-8";
            @mail($church['email'], 'Pesan dari situs web', $text, $headers);
        }

        header('Location: ' . url('kontak') . '?terkirim=1#form', true, 303);
        exit;
    }
}

$token = csrf_token();
page_start('Kontak · GKI Kemang Pratama');

$contacts = array_values(array_filter([
    $church['phone'] ? ['k' => 'Telepon', 'v' => $church['phone'], 'href' => 'tel:' . $church['phone']] : null,
    $church['whatsapp'] ? ['k' => 'WhatsApp', 'v' => '+' . $church['whatsapp'], 'href' => 'https://wa.me/' . $church['whatsapp']] : null,
    $church['email'] ? ['k' => 'Email', 'v' => $church['email'], 'href' => 'mailto:' . $church['email']] : null,
]));

page_head('Kontak', ['Kami ingin', '<i>mendengar Anda.</i>'], 'Pertanyaan, permohonan doa, atau rencana berkunjung.');

$field = function (string $name, string $label, string $type = 'text', string $auto = '', bool $wide = false) use ($old, $errors) {
    $err = $errors[$name] ?? '';
    ?>
    <div class="field<?= $wide ? ' field--wide' : '' ?><?= $err ? ' has-error' : '' ?>">
      <?php if ($type === 'textarea'): ?>
        <textarea id="<?= $name ?>" name="<?= $name ?>" rows="5" required maxlength="3000" placeholder="<?= e($label) ?>"><?= e($old[$name]) ?></textarea>
      <?php else: ?>
        <input id="<?= $name ?>" name="<?= $name ?>" type="<?= $type ?>" required placeholder="<?= e($label) ?>" value="<?= e($old[$name]) ?>"<?= $auto ? ' autocomplete="' . $auto . '"' : '' ?>>
      <?php endif; ?>
      <label for="<?= $name ?>" class="label"><?= e($label) ?></label>
      <?php if ($err): ?><p class="field__err"><?= e($err) ?></p><?php endif; ?>
    </div>
    <?php
};
?>

<section class="wrap contact">
  <div class="contact__a">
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

  <div class="contact__b" id="form">
    <?= kicker('Kirim pesan') ?>
    <?php if ($sent): ?>
      <div class="contact__ok">
        <p class="contact__ok-title">Terima kasih.</p>
        <p>Pesan Anda sudah kami terima. Tuhan memberkati.</p>
        <?= arrow_link(url('kontak'), 'Kirim pesan lain', 'red mt-8') ?>
      </div>
    <?php else: ?>
      <form method="post" action="<?= e(url('kontak')) ?>#form" class="form" novalidate>
        <?php if (!empty($errors['form'])): ?><p class="field__err form__err"><?= e($errors['form']) ?></p><?php endif; ?>
        <input type="hidden" name="csrf" value="<?= e($token) ?>">
        <div class="hp" aria-hidden="true"><label>Website <input type="text" name="website" tabindex="-1" autocomplete="off"></label></div>
        <?php
        $field('nama', 'Nama lengkap', 'text', 'name');
        $field('kota', 'Kota', 'text', 'address-level2');
        $field('email', 'Email', 'email', 'email', true);
        $field('pesan', 'Pesan atau permohonan doa', 'textarea', '', true);
        ?>
        <div class="field--wide">
          <span class="magnetic"><button type="submit" class="pill pill--ink label">Kirim pesan <?= icon_arrow() ?></button></span>
        </div>
      </form>
    <?php endif; ?>
  </div>
</section>

<?php
page_end();
