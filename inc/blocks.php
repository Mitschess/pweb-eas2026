<?php
declare(strict_types=1);

/* ================================================================== */
/* Teks & efek dasar                                                   */
/* ================================================================== */

function kicker(string $text, bool $dark = false, string $class = ''): string
{
    return '<p class="kicker' . ($dark ? ' kicker--dark' : '') . ($class ? " $class" : '') . '"><span></span>' . $text . '</p>';
}

/**
 * Judul bertingkat: setiap baris jadi satu blok.
 * $lines berisi HTML tepercaya (ditulis sendiri, boleh berisi <i> atau <span>).
 */
function lines(array $lines, string $class = '', string $tag = 'h2', bool $inView = true, float $delay = 0): string
{
    $h = '<' . $tag . ' class="lines ' . $class . '"' . ($inView ? ' data-inview' : ' data-onload') . ' style="--d:' . $delay . 's">';
    foreach ($lines as $i => $l) {
        $h .= '<span class="line"><span style="--i:' . $i . '">' . $l . '</span></span>';
    }
    return $h . '</' . $tag . '>';
}

function arrow_link(string $href, string $text, string $class = ''): string
{
    return '<a href="' . e($href) . '" class="arrow-link label ' . $class . '">' . e($text) . ' ' . icon_arrow() . '</a>';
}

/** Foto berbingkai, bisa diberi keterangan */
function photo(string $src, string $alt = '', string $class = '', array $o = []): string
{
    $archive  = $o['archive'] ?? false;
    $eager    = $o['eager'] ?? false;
    $caption  = $o['caption'] ?? '';
    $h  = '<figure class="photo ' . $class . ($eager ? ' photo--eager' : '') . '">';
    $h .= '<div class="photo__frame' . ($archive ? ' photo__frame--archive' : '') . '">';
    $h .= '<img src="' . e($src) . '" alt="' . e($alt) . '" loading="' . ($eager ? 'eager' : 'lazy') . '" decoding="async" class="photo__img ' . ($archive ? 'is-archive' : 'is-warm') . '">';
    $h .= '</div>';
    if ($caption) $h .= '<figcaption class="label photo__cap">' . $caption . '</figcaption>';
    return $h . '</figure>';
}

/* ================================================================== */
/* Header halaman dalam                                                */
/* ================================================================== */
/** $extra: HTML tepercaya di bawah judul, mis. tautan bagian halaman atau tombol */
function page_head(string $kicker, array $title, string $lede = '', string $photo = '', string $extra = ''): void
{
    ?>
    <header class="page-head wrap">
      <?= kicker(e($kicker)) ?>
      <div class="page-head__grid">
        <?= lines($title, 't-display', 'h1', false) ?>
        <?php if ($lede): ?><p class="page-head__lede reveal" style="--d:.4s"><?= e($lede) ?></p><?php endif; ?>
      </div>
      <?php if ($extra): ?><div class="page-head__extra reveal" style="--d:.5s"><?= $extra ?></div><?php endif; ?>
      <?php if ($photo): ?><?= photo($photo, '', 'page-head__photo', ['eager' => true]) ?><?php endif; ?>
    </header>
    <?php
}

/* ================================================================== */
/* Tanya jawab                                                         */
/* ================================================================== */
function faq(): void
{
    global $faqs;
    ?>
    <div class="faq" data-faq>
      <?php foreach ($faqs as $i => $f): ?>
        <div class="faq__item<?= $i === 0 ? ' is-open' : '' ?>">
          <button type="button" class="faq__q" aria-expanded="<?= $i === 0 ? 'true' : 'false' ?>" aria-controls="faq-<?= $i ?>">
            <span><?= e($f['q']) ?></span><span class="label mute faq__sign"><?= $i === 0 ? '—' : '+' ?></span>
          </button>
          <div class="faq__a" id="faq-<?= $i ?>"><div><p><?= e($f['a']) ?></p></div></div>
        </div>
      <?php endforeach; ?>
    </div>
    <?php
}
