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

function count_up(int $to, string $class = ''): string
{
    return '<span class="count tnum ' . $class . '" data-count="' . $to . '">' . $to . '</span>';
}

function arrow_link(string $href, string $text, string $class = ''): string
{
    return '<a href="' . e($href) . '" class="arrow-link label ' . $class . '">' . e($text) . ' ' . icon_arrow() . '</a>';
}

function pill(string $href, string $text, string $variant = 'ink', bool $external = false): string
{
    $ext = $external ? ' target="_blank" rel="noreferrer"' : '';
    return '<a href="' . e($href) . '" class="pill pill--' . $variant . ' label"' . $ext . '>' . e($text) . ' ' . ($external ? icon_arrow_up() : icon_arrow()) . '</a>';
}

/** Tautan lompat ke bagian di halaman yang sama, mis. Visi · Misi · Sejarah */
function anchor_nav(array $items, string $class = ''): string
{
    $h = '<nav class="anchors label ' . $class . '" aria-label="Bagian halaman">';
    foreach ($items as $href => $text) {
        $h .= '<a href="' . e($href) . '">' . e($text) . '</a>';
    }
    return $h . '</nav>';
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
/** $extra: HTML tepercaya di bawah judul, mis. anchor_nav() atau tombol */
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
/* Ibadah                                                              */
/* ================================================================== */
function service_times(bool $dark = false): void
{
    global $sundayServices;
    $next = next_service();
    ?>
    <div class="times<?= $dark ? ' times--dark' : '' ?>" data-times>
      <?php foreach ($sundayServices as $i => $s): $isNext = $i === $next['index']; ?>
        <div class="times__col reveal<?= $isNext ? ' is-next' : '' ?>" style="--d:<?= $i * 0.12 ?>s" data-svc="<?= $i ?>">
          <p class="label times__name"><?= e($s['name']) ?></p>
          <p class="times__time tnum"><?= e($s['time']) ?></p>
          <p class="label times__rel" data-rel><?= $isNext ? ($next['live'] ? '● Berlangsung' : e(relative_time($next['secondsUntil']))) : '&nbsp;' ?></p>
        </div>
      <?php endforeach; ?>
    </div>
    <?php
}

function categorical_table(): void
{
    global $categoricalServices;
    ?>
    <div class="ctable">
      <?php foreach ($categoricalServices as $c): ?>
        <div class="ctable__row">
          <p class="ctable__name"><?= e($c['name']) ?></p>
          <p class="label mute"><?= e($c['when']) ?></p>
          <p class="ctable__time tnum"><?= e($c['time']) ?></p>
        </div>
      <?php endforeach; ?>
    </div>
    <?php
}

/* ================================================================== */
/* Sejarah: garis waktu (statis, tanpa scroll horizontal)              */
/* ================================================================== */
function timeline(): void
{
    global $timeline;
    ?>
    <section class="history on-dark" data-nav-dark>
      <div class="wrap history__inner">
        <div class="history__head">
          <?= kicker('Perjalanan', true) ?>
          <p class="history__title"><span class="nowrap">Penyertaan-Nya</span> <i class="red2">nyata.</i></p>
        </div>
        <ol class="history__list">
          <?php foreach ($timeline as $i => $t): ?>
            <li class="history__row reveal" style="--d:<?= $i * 0.05 ?>s">
              <p class="history__year tnum<?= $i % 2 ? ' outline-text outline-light' : '' ?>"><?= e($t['year']) ?></p>
              <h3 class="history__text"><?= e($t['title']) ?></h3>
              <?php if (!empty($t['photo'])): ?>
                <div class="history__thumb"><img src="<?= e($t['photo']) ?>" alt="<?= e($t['title']) ?>" loading="lazy" class="<?= !empty($t['archive']) ? 'is-archive' : 'is-warm' ?>"></div>
              <?php endif; ?>
            </li>
          <?php endforeach; ?>
          <li class="history__row history__row--now reveal">
            <p class="history__year red2"><i>Kini</i></p>
            <h3 class="history__text">Masih terus bertumbuh, bersama Anda.</h3>
          </li>
        </ol>
      </div>
    </section>
    <?php
}

/* ================================================================== */
/* Persekutuan: daftar komisi (beranda)                                */
/* ================================================================== */
function komisi_index(): void
{
    global $persekutuan;
    ?>
    <ul class="kindex">
      <?php foreach ($persekutuan as $i => $k): ?>
        <li><a href="<?= e(url('persekutuan#' . $k['slug'])) ?>" class="kindex__link">
          <span class="label kindex__no"><?= str_pad((string) ($i + 1), 2, '0', STR_PAD_LEFT) ?></span>
          <span class="kindex__name">Komisi <i><?= e($k['short']) ?></i></span>
          <span class="kindex__meta">
            <?php if (!empty($k['usia'])): ?><span class="label red"><?= e($k['usia']) ?></span><?php endif; ?>
            <span><?= e(implode(' · ', array_column($k['groups'], 'name'))) ?></span>
          </span>
        </a></li>
      <?php endforeach; ?>
    </ul>
    <?php
}

/* ================================================================== */
/* Kontak: media sosial & email                                        */
/* ================================================================== */
function social_list(): void
{
    global $socials;
    ?>
    <ul class="slist">
      <?php foreach ($socials as $s): $has = $s['url'] !== ''; $mail = str_starts_with($s['url'], 'mailto:'); ?>
        <li>
          <?php if ($has): ?>
            <a href="<?= e($s['url']) ?>" class="slist__row"<?= $mail ? '' : ' target="_blank" rel="noreferrer"' ?>>
          <?php else: ?>
            <div class="slist__row is-empty">
          <?php endif; ?>
              <span class="label mute slist__kind"><?= e($s['kind']) ?></span>
              <span class="slist__name"><?= e($s['label']) ?></span>
              <span class="slist__handle"><?= $has ? e($s['handle'] ?: preg_replace('#^(mailto:|https?://(www\.)?)#', '', $s['url'])) : 'Tautan menyusul' ?></span>
              <?= $has ? icon_arrow_up() : '<span></span>' ?>
          <?= $has ? '</a>' : '</div>' ?>
        </li>
      <?php endforeach; ?>
    </ul>
    <?php
}

/* ================================================================== */
/* Warta & artikel                                                     */
/* ================================================================== */
function bulletin_table(?int $limit = null): void
{
    global $bulletins;
    $list = [];
    try {
        require_once __DIR__ . '/db.php';
        $rows = warta_all($limit);
        foreach ($rows as $r) {
            $ts = strtotime((string) $r['tanggal']);
            $list[] = [
                'date'  => $ts !== false ? date('d.m.y', $ts) : (string) $r['tanggal'],
                'title' => (string) $r['judul'],
                'url'   => warta_url((string) $r['file_path']),
            ];
        }
    } catch (Throwable) {
        $list = $limit ? array_slice($bulletins, 0, $limit) : $bulletins;
    }
    ?>
    <ul class="btable">
      <?php if (!$list): ?>
        <li class="btable__row"><span class="label mute">—</span><span class="btable__title mute">Belum ada warta jemaat.</span></li>
      <?php endif; ?>
      <?php foreach ($list as $b): ?>
        <li><a href="<?= e($b['url']) ?>" target="_blank" rel="noreferrer" class="btable__row">
          <span class="label mute tnum"><?= e($b['date']) ?></span>
          <span class="btable__title"><?= e($b['title']) ?></span>
          <?= icon_arrow_up() ?>
        </a></li>
      <?php endforeach; ?>
    </ul>
    <?php
}

function article_row(array $a, bool $show = true): void
{
    ?>
    <a href="<?= e($a['url']) ?>" target="_blank" rel="noreferrer" class="arow" data-group="<?= e($a['category']) ?>"<?= $show ? '' : ' hidden' ?>>
      <span class="label red arow__cat"><?= e($a['category']) ?></span>
      <span class="arow__title"><?= e($a['title']) ?></span>
      <?= icon_arrow_up() ?>
    </a>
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

/* ================================================================== */
/* Peta                                                                */
/* ================================================================== */
function map_frame(string $class = ''): void
{
    global $church;
    ?>
    <div class="map <?= $class ?>">
      <iframe title="Peta lokasi GKI Kemang Pratama" src="https://www.google.com/maps?q=<?= rawurlencode($church['mapsQuery']) ?>&amp;output=embed" loading="lazy" referrerpolicy="no-referrer-when-downgrade"></iframe>
    </div>
    <?php
}

/* ================================================================== */
/* Penutup                                                             */
/* ================================================================== */
function closing(?string $photo = null): void
{
    global $church, $photos;
    $photo = $photo ?? $photos['crossSunrise'];
    $next = next_service();
    $dir = 'https://www.google.com/maps/dir/?api=1&destination=' . rawurlencode($church['mapsQuery']);
    ?>
    <section class="closing" data-nav-dark>
      <?= photo($photo, '', 'closing__photo') ?>
      <div class="closing__shade"></div>
      <div class="closing__inner wrap">
        <p class="label closing__next" data-next-label><?= $next['live'] ? 'Sedang berlangsung' : 'Minggu ' . e($next['service']['time']) . ' WIB · ' . e(relative_time($next['secondsUntil'])) ?></p>
        <?= lines(['Sampai jumpa', '<i class="red2">hari Minggu.</i>'], 'closing__title') ?>
        <div class="closing__bar">
          <a href="<?= e($dir) ?>" target="_blank" rel="noreferrer" class="closing__addr"><?= e($church['address']) ?></a>
          <div class="closing__btns">
            <?= pill(url('ibadah'), 'Ibadah', 'paper') ?>
            <?= pill(url('persekutuan'), 'Persekutuan', 'ghost') ?>
          </div>
        </div>
      </div>
    </section>
    <?php
}

/* ================================================================== */
/* Nuansa rohani                                                       */
/* ================================================================== */

/** Jeda ayat: foto penuh, ayat di tengahnya. */
function verse_band(string $photo, string $verse, string $reference): void
{
    ?>
    <section class="verse" data-nav-dark>
      <img src="<?= e($photo) ?>" alt="" loading="lazy" class="verse__img">
      <div class="verse__vignette"></div>
      <figure class="verse__fig" data-inview>
        <blockquote><?= e($verse) ?></blockquote>
        <figcaption class="label"><?= e($reference) ?></figcaption>
      </figure>
    </section>
    <?php
}

/** Galeri foto tiga kolom (diam, kolom digeser sedikit agar berirama) */
function photo_gallery(array $columns, string $class = ''): void
{
    $offsets = [-7, -3, -8]; // persen, posisi tengah dari geseran galeri lama
    ?>
    <div class="gallery <?= $class ?>">
      <?php foreach ($columns as $c => $col): ?>
        <div class="gallery__col<?= $c === 2 ? ' gallery__col--lg' : '' ?>" style="--gy:<?= $offsets[$c % 3] ?>%">
          <?php foreach ($col as $p): ?>
            <div class="gallery__cell"><img src="<?= e($p['src']) ?>" alt="" loading="lazy" class="<?= !empty($p['archive']) ? 'is-archive' : 'is-warm' ?>"></div>
          <?php endforeach; ?>
        </div>
      <?php endforeach; ?>
    </div>
    <?php
}
