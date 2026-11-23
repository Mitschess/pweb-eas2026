<?php
declare(strict_types=1);

require_once __DIR__ . '/data.php';
require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/blocks.php';

function page_start(string $title = 'GKI Kemang Pratama · Bekasi', string $description = ''): void
{
    global $navItems, $church, $sundayServices;
    $page = current_page();
    $next = next_service();
    $description = $description ?: 'GKI Kemang Pratama, Bekasi. Jadwal ibadah, persekutuan, warta jemaat, artikel, dan permohonan surat gerejawi.';
    ?>
<!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e($title) ?></title>
  <meta name="description" content="<?= e($description) ?>">
  <meta name="theme-color" content="#f2ede4">
  <meta property="og:title" content="<?= e($title) ?>">
  <meta property="og:description" content="Bersekutu sejak 1992 di Bekasi. Kebaktian Minggu pukul 07.00, 10.00, dan 19.00.">
  <link rel="icon" type="image/svg+xml" href="<?= e(url('assets/img/favicon.svg')) ?>">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link rel="preconnect" href="https://images.unsplash.com">
  <link href="https://fonts.googleapis.com/css2?family=Newsreader:ital,opsz,wght@0,6..72,200..700;1,6..72,200..700&family=IBM+Plex+Mono:wght@400;500&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="<?= e(asset('assets/css/style.css')) ?>">
  <script>
    // Ditaruh di <head> supaya intro & tirai tidak berkedip saat halaman dimuat.
    (function () {
      var h = document.documentElement, reduce = matchMedia('(prefers-reduced-motion: reduce)').matches;
      h.classList.add('js');
      try {
        if (!reduce && !sessionStorage.getItem('gki-intro-seen')) h.classList.add('intro-on');
        else if (!reduce && sessionStorage.getItem('gki-nav')) h.classList.add('curtain-in');
        sessionStorage.removeItem('gki-nav');
      } catch (e) {}
    })();
  </script>
  <script src="<?= e(asset('assets/js/main.js')) ?>" defer></script>
</head>
<body data-page="<?= e($page ?: 'home') ?>">
  <a href="#main" class="skip label">Langsung ke konten</a>

  <!-- Intro: salib digambar cahaya (sekali per sesi) -->
  <div class="intro" aria-hidden="true">
    <div class="intro__glow"></div>
    <svg class="intro__cross" viewBox="0 0 100 100">
      <path class="intro__stroke" d="<?= CROSS_PATH ?>" pathLength="1"/>
      <path class="intro__fill" d="<?= CROSS_PATH ?>"/>
    </svg>
    <p class="intro__text">Soli Deo Gloria</p>
  </div>

  <div class="curtain" aria-hidden="true"></div>
  <div class="progress" aria-hidden="true"></div>

  <header class="nav" data-nav>
    <div class="nav__bar">
      <nav class="nav__inner wrap" aria-label="Utama">
        <a href="<?= e(url()) ?>" class="nav__brand">GKI <i>Kemang Pratama</i></a>
        <ul class="nav__links">
          <?php foreach ($navItems as $n): ?>
            <li><a href="<?= e(url($n['href'])) ?>" class="label nav__link<?= $page === $n['href'] ? ' is-active' : '' ?>"<?= $page === $n['href'] ? ' aria-current="page"' : '' ?>><?= e($n['label']) ?></a></li>
          <?php endforeach; ?>
        </ul>
        <button class="nav__toggle label" type="button" aria-expanded="false" aria-controls="menu" aria-label="Buka menu">
          <span data-toggle-label>Menu</span>
          <span class="burger"><span></span><span></span></span>
        </button>
      </nav>
    </div>
  </header>

  <div class="menu" id="menu" hidden>
    <ul class="menu__list">
      <?php foreach (array_merge([['href' => '', 'label' => 'Beranda']], $navItems) as $i => $n): ?>
        <li style="--i:<?= $i ?>"><a href="<?= e(url($n['href'])) ?>" class="<?= $page === $n['href'] ? 'is-active' : '' ?>"><span class="label">0<?= $i + 1 ?></span><?= e($n['label']) ?></a></li>
      <?php endforeach; ?>
    </ul>
    <div class="menu__info label">
      <p>Minggu<br><?= e(implode(' · ', array_column($sundayServices, 'time'))) ?></p>
      <p class="ta-r" data-next-short><?= $next['live'] ? 'Sedang berlangsung<br>' . e($next['service']['name']) : 'Berikutnya ' . e($next['service']['time']) . '<br>' . e(relative_time($next['secondsUntil'])) ?></p>
      <p class="menu__addr"><?= e($church['address']) ?></p>
    </div>
  </div>

  <main id="main">
<?php
}

function page_end(): void
{
    global $navItems, $church, $sundayServices, $socials;
    $linked = array_filter($socials, fn($s) => $s["url"] !== "");
    $maps = 'https://www.google.com/maps/search/?api=1&query=' . rawurlencode($church['mapsQuery']);
    ?>
  </main>

  <footer class="footer" data-nav-dark>
    <div class="wrap">
      <div class="footer__grid">
        <div class="footer__verse">
          <p class="label dim">Ayat jemaat</p>
          <p class="footer__quote">“Tidak ada seorang pun yang dapat meletakkan dasar lain daripada dasar yang telah diletakkan, yaitu Yesus Kristus.”</p>
          <p class="label red2 mt-3">1 Korintus 3:11</p>
        </div>
        <div>
          <p class="label dim">Halaman</p>
          <ul class="footer__list">
            <?php foreach ($navItems as $n): ?>
              <li><a href="<?= e(url($n['href'])) ?>"><?= e($n['label']) ?></a></li>
            <?php endforeach; ?>
          </ul>
        </div>
        <div>
          <p class="label dim">Minggu</p>
          <ul class="footer__list tnum">
            <?php foreach ($sundayServices as $s): ?>
              <li><?= e($s['time']) ?> <span class="dim2">WIB</span></li>
            <?php endforeach; ?>
          </ul>
        </div>
        <div>
          <p class="label dim">Alamat</p>
          <address class="footer__addr">
            <?php foreach ($church['addressLines'] as $l): ?><span><?= e($l) ?></span><?php endforeach; ?>
          </address>
          <a href="<?= e($maps) ?>" target="_blank" rel="noreferrer" class="label red2 link-u mt-4">Buka di Google Maps <?= icon_arrow_up() ?></a>
          <?php if ($linked): ?>
            <ul class="footer__social label">
              <?php foreach ($linked as $s): ?>
                <li><a href="<?= e($s["url"]) ?>"<?= str_starts_with($s["url"], "mailto:") ? "" : " target=\"_blank\" rel=\"noreferrer\"" ?>><?= e($s["label"]) ?></a></li>
              <?php endforeach; ?>
            </ul>
          <?php endif; ?>
        </div>
      </div>

      <p class="footer__mark" aria-hidden="true">Kemang <i>Pratama</i></p>

      <div class="footer__bottom label">
        <p>© <?= date('Y') ?> Gereja Kristen Indonesia Kemang Pratama</p>
        <p>Bersekutu sejak 15·08·1992 — Bekasi · <a href="<?= e(url("admin")) ?>" class="footer__admin">Admin</a></p>
      </div>
    </div>
  </footer>

  <script type="application/json" id="services"><?= json_encode(array_map(fn($s) => ['name' => $s['name'], 'time' => $s['time'], 'h' => $s['hour'], 'm' => $s['minute']], $sundayServices)) ?></script>
</body>
</html>
<?php
}
