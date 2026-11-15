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
 * Judul yang barisnya naik dari balik garis.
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

/** Huruf demi huruf muncul dari kabut */
function chars(string $text, string $class = '', float $delay = 0, int $offset = 0): string
{
    $h = '<span class="chars ' . $class . '" aria-label="' . e($text) . '" style="--d:' . $delay . 's">';
    $n = $offset;
    $words = explode(' ', $text);
    foreach ($words as $wi => $w) {
        $h .= '<span class="chars__w" aria-hidden="true">';
        foreach (mb_str_split($w) as $ch) {
            $h .= '<span class="ch" style="--i:' . $n++ . '">' . e($ch) . '</span>';
        }
        $h .= '</span>' . ($wi < count($words) - 1 ? ' ' : '');
    }
    return $h . '</span>';
}

function count_up(int $to, string $class = ''): string
{
    return '<span class="count tnum ' . $class . '" data-count="' . $to . '">' . $to . '</span>';
}

function light_dust(float $density = 1, string $class = ''): string
{
    return '<canvas class="dust ' . $class . '" data-dust="' . $density . '" aria-hidden="true"></canvas>';
}

function arrow_link(string $href, string $text, string $class = ''): string
{
    return '<a href="' . e($href) . '" class="arrow-link label ' . $class . '">' . e($text) . ' ' . icon_arrow() . '</a>';
}

function pill(string $href, string $text, string $variant = 'ink'): string
{
    return '<span class="magnetic"><a href="' . e($href) . '" class="pill pill--' . $variant . ' label">' . e($text) . ' ' . icon_arrow() . '</a></span>';
}

/** Foto: terbuka seperti tirai + parallax */
function photo(string $src, string $alt = '', string $class = '', array $o = []): string
{
    $archive  = $o['archive'] ?? false;
    $parallax = $o['parallax'] ?? 8;
    $eager    = $o['eager'] ?? false;
    $caption  = $o['caption'] ?? '';
    $h  = '<figure class="photo ' . $class . ($eager ? ' photo--eager' : '') . '" data-photo data-parallax="' . $parallax . '">';
    $h .= '<div class="photo__frame' . ($archive ? ' photo__frame--archive' : '') . '">';
    $h .= '<img src="' . e($src) . '" alt="' . e($alt) . '" loading="' . ($eager ? 'eager' : 'lazy') . '" decoding="async" class="photo__img ' . ($archive ? 'is-archive' : 'is-warm') . '" style="--s:' . (1 + $parallax / 50) . '">';
    $h .= '</div>';
    if ($caption) $h .= '<figcaption class="label photo__cap">' . $caption . '</figcaption>';
    return $h . '</figure>';
}

/* ================================================================== */
/* Header halaman dalam                                                */
/* ================================================================== */
function page_head(string $kicker, array $title, string $lede = '', string $photo = ''): void
{
    ?>
    <header class="page-head wrap">
      <?= kicker(e($kicker)) ?>
      <div class="page-head__grid">
        <?= lines($title, 't-display', 'h1', false) ?>
        <?php if ($lede): ?><p class="page-head__lede reveal" style="--d:.4s"><?= e($lede) ?></p><?php endif; ?>
      </div>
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
/* Sejarah: scroll horizontal (desktop) / daftar (mobile)              */
/* ================================================================== */
function history_scroller(): void
{
    global $timeline;
    ?>
    <div class="history on-dark" data-nav-dark data-history>
      <div class="history__sticky">
        <div class="history__track" data-track>
          <div class="history__intro">
            <?= kicker('Perjalanan', true) ?>
            <p class="history__title">Penyertaan-Nya <i class="red2">nyata.</i></p>
          </div>
          <?php foreach ($timeline as $i => $t): ?>
            <article class="history__item">
              <p class="history__year<?= $i % 2 ? ' outline-text outline-light' : '' ?>"><?= e($t['year']) ?></p>
              <div class="history__body">
                <?php if (!empty($t['photo'])): ?><?= photo($t['photo'], $t['title'], 'history__photo', ['archive' => $t['archive'] ?? false, 'parallax' => 0]) ?><?php endif; ?>
                <h3><?= e($t['title']) ?></h3>
              </div>
            </article>
          <?php endforeach; ?>
          <div class="history__item history__item--now">
            <p class="history__year red2"><i>Kini</i></p>
            <h3 class="history__body">Masih terus bertumbuh, bersama Anda.</h3>
          </div>
          <div class="history__spacer"></div>
        </div>
        <div class="history__bar"><div data-bar></div></div>
      </div>
    </div>

    <section class="history-m on-dark" data-nav-dark>
      <?= kicker('Perjalanan', true) ?>
      <p class="history-m__title">Penyertaan-Nya <i class="red2">nyata.</i></p>
      <ol>
        <?php foreach ($timeline as $t): ?>
          <li><p class="history-m__year"><?= e($t['year']) ?></p><h3><?= e($t['title']) ?></h3></li>
        <?php endforeach; ?>
      </ol>
    </section>
    <?php
}

/* ================================================================== */
/* Indeks pelayanan dengan foto yang mengikuti kursor                  */
/* ================================================================== */
function ministry_index(array $items, bool $withGroups = false, string $filter = 'Semua'): void
{
    $n = 0;
    ?>
    <div class="mindex" data-mindex>
      <ul class="mindex__list">
        <?php foreach ($items as $m): $show = $filter === 'Semua' || $m['group'] === $filter; ?>
          <li class="mindex__item" data-group="<?= e($m['group']) ?>"<?= $show ? '' : ' hidden' ?><?= $m['photo'] ? ' data-photo="' . e($m['photo']) . '"' : '' ?>>
            <a href="<?= e(url('pelayanan#' . $m['slug'])) ?>"<?= $withGroups ? ' id="' . e($m['slug']) . '"' : '' ?> class="mindex__link">
              <span class="label mindex__no"><?= $show ? str_pad((string) ++$n, 2, '0', STR_PAD_LEFT) : '' ?></span>
              <span class="mindex__name"><?= e($m['name']) ?></span>
              <span class="mindex__blurb"><?= e($m['blurb']) ?></span>
            </a>
          </li>
        <?php endforeach; ?>
      </ul>
      <div class="mindex__preview" aria-hidden="true"><div class="mindex__card"><img alt=""></div></div>
    </div>
    <?php
}

/* ================================================================== */
/* Warta & artikel                                                     */
/* ================================================================== */
function bulletin_table(?int $limit = null): void
{
    global $bulletins;
    $list = $limit ? array_slice($bulletins, 0, $limit) : $bulletins;
    ?>
    <ul class="btable">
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
      <?= photo($photo, '', 'closing__photo', ['parallax' => 10]) ?>
      <div class="closing__shade"></div>
      <?= light_dust(0.6, 'closing__dust') ?>
      <div class="closing__inner wrap">
        <p class="label closing__next" data-next-label><?= $next['live'] ? 'Sedang berlangsung' : 'Minggu ' . e($next['service']['time']) . ' WIB · ' . e(relative_time($next['secondsUntil'])) ?></p>
        <?= lines(['Sampai jumpa', '<i class="red2">hari Minggu.</i>'], 'closing__title') ?>
        <div class="closing__bar">
          <a href="<?= e($dir) ?>" target="_blank" rel="noreferrer" class="closing__addr"><?= e($church['address']) ?></a>
          <div class="closing__btns">
            <?= pill(url('ibadah'), 'Ibadah', 'paper') ?>
            <?= pill(url('bergabung'), 'Bergabung', 'ghost') ?>
          </div>
        </div>
      </div>
    </section>
    <?php
}

/* ================================================================== */
/* Nuansa rohani                                                       */
/* ================================================================== */

/** Jendela salib: foto terlihat lewat celah salib, lalu membesar memenuhi layar saat digulir. */
function cross_window(string $photo, string $before, string $after): void
{
    ?>
    <section class="xwin" data-nav-dark data-xwin>
      <div class="xwin__sticky">
        <div class="xwin__glow" data-x="glow"><div></div></div>
        <div class="xwin__mask" data-x="mask">
          <img src="<?= e($photo) ?>" alt="" fetchpriority="high" data-x="img">
          <div class="xwin__shade" data-x="shade"></div>
        </div>
        <?= light_dust(0.9, 'xwin__dust') ?>
        <div class="xwin__before" data-x="before"><?= $before ?></div>
        <div class="xwin__after" data-x="after"><?= $after ?></div>
      </div>
    </section>
    <?php
}

/** Jeda ayat: foto penuh, ayat muncul perlahan dari kabut. */
function verse_band(string $photo, string $verse, string $reference): void
{
    ?>
    <section class="verse" data-nav-dark data-verse>
      <img src="<?= e($photo) ?>" alt="" loading="lazy" class="verse__img" data-verse-img>
      <div class="verse__vignette"></div>
      <?= light_dust(0.7, 'verse__dust') ?>
      <figure class="verse__fig" data-inview>
        <blockquote><?= e($verse) ?></blockquote>
        <figcaption class="label"><?= e($reference) ?></figcaption>
      </figure>
    </section>
    <?php
}

/** Marquee besar yang ikut kecepatan & arah scroll */
function marquee(array $items, float $speed = 2.2, string $class = '', string $itemClass = '', string $glyphClass = 'red'): string
{
    $group = '';
    foreach ($items as $it) {
        $group .= '<span class="marquee__item ' . $itemClass . '">' . e($it) . '</span>' . icon_cross('marquee__glyph ' . $glyphClass);
    }
    $h = '<div class="marquee ' . $class . '" data-marquee data-speed="' . $speed . '"><div class="marquee__track">';
    for ($k = 0; $k < 4; $k++) {
        $h .= '<span class="marquee__group"' . ($k > 0 ? ' aria-hidden="true"' : '') . '>' . $group . '</span>';
    }
    return $h . '</div></div>';
}

/** Galeri kolom parallax */
function parallax_gallery(array $columns, string $class = ''): void
{
    $ranges = [[8, -22], [-18, 12], [14, -30]];
    ?>
    <div class="gallery <?= $class ?>" data-gallery>
      <?php foreach ($columns as $c => $col): [$a, $b] = $ranges[$c % 3]; ?>
        <div class="gallery__col<?= $c === 2 ? ' gallery__col--lg' : '' ?>" data-from="<?= $a ?>" data-to="<?= $b ?>">
          <?php foreach ($col as $p): ?>
            <div class="gallery__cell"><img src="<?= e($p['src']) ?>" alt="" loading="lazy" class="<?= !empty($p['archive']) ? 'is-archive' : 'is-warm' ?>"></div>
          <?php endforeach; ?>
        </div>
      <?php endforeach; ?>
    </div>
    <?php
}
