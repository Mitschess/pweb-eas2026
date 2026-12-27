<?php
/**
 * Halaman Artikel: daftar artikel dibaca dari database (tabel artikel).
 * Artikel ditambah, diubah, diurutkan, dan dihapus dari dashboard admin (menu Artikel).
 * Filter kategori tetap tanpa JavaScript (tombol radio + CSS).
 */
declare(strict_types=1);
require __DIR__ . '/inc/helpers.php';
require __DIR__ . '/inc/db.php';
require __DIR__ . '/inc/konten.php';

try {
    $artikel = artikel_publik();
} catch (Throwable $e) {
    error_log('Artikel gagal dibaca: ' . $e->getMessage());
    $artikel = [];
}

/* Halaman baca satu artikel: /artikel/12-judul-artikel */
$baca = null;
$id = konten_id('artikel');
if ($id > 0) {
    foreach ($artikel as $i => $a) {
        if ((int) $a['id'] === $id) { $baca = $a; $posisi = $i; break; }
    }
    if (!$baca) {
        http_response_code(404);
        header('Content-Type: text/html; charset=utf-8');
        readfile(__DIR__ . '/404.html');
        exit;
    }
    if (trim((string) $baca['isi']) === '' && $baca['tautan'] !== '') { // hanya tautan luar
        header('Location: ' . $baca['tautan'], true, 302);
        exit;
    }
    $kanonik = konten_url('artikel', $baca);
    if (rawurldecode((string) parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH)) !== $kanonik) { // judul berubah → alamat baru
        header('Location: ' . $kanonik, true, 301);
        exit;
    }
    // tulisan lain untuk "Baca juga": sesudahnya dalam urutan, berputar
    $lain = [];
    for ($k = 1; $k < count($artikel) && count($lain) < 3; $k++) {
        $b = $artikel[($posisi + $k) % count($artikel)];
        if (trim((string) $b['isi']) !== '') $lain[] = $b;
    }
}

$judulHalaman = $baca ? $baca['judul'] . ' · GKI Kemang Pratama' : 'Artikel · GKI Kemang Pratama';
$deskripsi = $baca ? ringkas((string) $baca['isi']) : 'Renungan dan tulisan jemaat GKI Kemang Pratama tentang iman, keluarga, dan kehidupan sehari-hari.';
$alamat = url_penuh($baca ? konten_url('artikel', $baca) : '/artikel');
$gambarOg = url_penuh($baca && $baca['gambar'] !== '' ? $baca['gambar'] : '/assets/img/og.jpg');
header('Content-Type: text/html; charset=utf-8');
?>
<!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <?php if ($baca): ?><base href="<?= e(url('')) ?>"><?php endif; ?>
  <title><?= e($judulHalaman) ?></title>
  <meta name="description" content="<?= e($deskripsi) ?>">
  <meta name="theme-color" content="#b8361f">
  <link rel="manifest" href="/manifest.webmanifest">
  <link rel="apple-touch-icon" href="/assets/img/icons/apple-touch-icon.png">
  <link rel="canonical" href="<?= e($alamat) ?>">
  <meta property="og:type" content="<?= $baca ? 'article' : 'website' ?>">
  <meta property="og:site_name" content="GKI Kemang Pratama">
  <meta property="og:title" content="<?= e($baca ? $baca['judul'] : 'Artikel · GKI Kemang Pratama') ?>">
  <meta property="og:description" content="<?= e($deskripsi) ?>">
  <meta property="og:url" content="<?= e($alamat) ?>">
  <meta property="og:image" content="<?= e($gambarOg) ?>">
  <meta property="og:locale" content="id_ID">
  <meta name="twitter:card" content="summary_large_image">
  <link rel="icon" type="image/svg+xml" href="assets/img/favicon.svg">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link rel="preconnect" href="https://images.unsplash.com">
  <link href="https://fonts.googleapis.com/css2?family=Newsreader:ital,opsz,wght@0,6..72,200..700;1,6..72,200..700&family=IBM+Plex+Mono:wght@400;500&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="assets/css/style.css">
  <script>
    // Di <head> agar keadaan awal animasi, intro, dan tirai tidak berkedip saat halaman dimuat.
    // Tanpa JavaScript kelas "js" tidak ada, jadi semua konten langsung tampil.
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
  <script src="assets/js/main.js" defer></script>
  <!-- Vercel Web Analytics & Speed Insights (aktif setelah dinyalakan di dasbor Vercel) -->
  <script>
    window.va = window.va || function () { (window.vaq = window.vaq || []).push(arguments); };
    window.si = window.si || function () { (window.siq = window.siq || []).push(arguments); };
  </script>
  <script defer src="/_vercel/insights/script.js"></script>
  <script defer src="/_vercel/speed-insights/script.js"></script>
</head>
<body data-page="artikel">
  <a href="<?= $baca ? e(konten_url('artikel', $baca)) : '' ?>#main" class="skip label">Langsung ke konten</a>

  <!-- Intro: salib digambar cahaya (sekali per sesi), tirai antarhalaman, garis kemajuan baca -->
  <div class="intro" aria-hidden="true">
    <div class="intro__glow"></div>
    <svg class="intro__cross" viewBox="0 0 100 100">
      <path class="intro__stroke" d="M43 4h14v24h20v13H57v55H43V41H23V28h20z" pathLength="1"/>
      <path class="intro__fill" d="M43 4h14v24h20v13H57v55H43V41H23V28h20z"/>
    </svg>
    <p class="intro__text">Soli Deo Gloria</p>
  </div>
  <div class="curtain" aria-hidden="true"></div>
  <div class="progress" aria-hidden="true"></div>

  <!-- Menu HP tanpa JavaScript: kotak centang ini dibuka-tutup oleh label "Menu" -->
  <input type="checkbox" id="menu-toggle" class="menu-check sr-only" aria-label="Buka atau tutup menu" aria-controls="menu">

  <header class="nav nav--static">
    <div class="nav__bar">
      <nav class="nav__inner wrap" aria-label="Utama">
        <a href="./" class="nav__brand"><span class="logo" aria-hidden="true"></span><span>GKI <i>Kemang Pratama</i></span></a>
        <ul class="nav__links">
          <li><a href="tentang" class="label nav__link">Tentang</a></li>
          <li><a href="ibadah" class="label nav__link">Ibadah</a></li>
          <li><a href="persekutuan" class="label nav__link">Persekutuan</a></li>
          <li><a href="warta" class="label nav__link">Warta</a></li>
          <li><a href="artikel" class="label nav__link is-active" aria-current="page">Artikel</a></li>
          <li><a href="permohonan" class="label nav__link">Permohonan</a></li>
          <li><a href="kontak" class="label nav__link">Kontak</a></li>
        </ul>
        <label for="menu-toggle" class="nav__toggle label" aria-hidden="true">
          <span class="nav__toggle-open">Menu</span>
          <span class="nav__toggle-close">Tutup</span>
          <span class="burger"><span></span><span></span></span>
        </label>
      </nav>
    </div>
  </header>

  <div class="menu menu--static" id="menu">
    <ul class="menu__list">
      <li style="--i:0"><a href="./"><span class="label">01</span>Beranda</a></li>
      <li style="--i:1"><a href="tentang"><span class="label">02</span>Tentang</a></li>
      <li style="--i:2"><a href="ibadah"><span class="label">03</span>Ibadah</a></li>
      <li style="--i:3"><a href="persekutuan"><span class="label">04</span>Persekutuan</a></li>
      <li style="--i:4"><a href="warta"><span class="label">05</span>Warta</a></li>
      <li style="--i:5"><a href="artikel" class="is-active" aria-current="page"><span class="label">06</span>Artikel</a></li>
      <li style="--i:6"><a href="permohonan"><span class="label">07</span>Permohonan</a></li>
      <li style="--i:7"><a href="kontak"><span class="label">08</span>Kontak</a></li>
    </ul>
    <div class="menu__info label">
      <p>Minggu<br>07.00 · 10.00 · 19.00</p>
      <p class="menu__addr">Jl. Duta I Blok MM No. 28-31, Kemang Pratama, Rawalumbu, Kota Bekasi</p>
    </div>
  </div>

  <main id="main">

<?php if ($baca): ?>
    <article class="baca wrap">
      <header class="baca__head">
        <a href="artikel" class="arrow-link label mute baca__back"><svg class="ico ico--back" viewBox="0 0 24 24" aria-hidden="true"><path d="M19 12H6M11 6l-6 6 6 6" fill="none" stroke="currentColor" stroke-width="1.6"/></svg> Semua artikel</a>
        <p class="kicker"><span></span><?= e($baca['kategori']) ?></p>
        <h1 class="baca__title"><?= e($baca['judul']) ?></h1>
        <p class="baca__meta label mute"><?= e(implode(' · ', array_filter([$baca['penulis'] !== '' ? 'Oleh ' . $baca['penulis'] : '', tanggal_panjang((string) $baca['tanggal']), lama_baca((string) $baca['isi']) . ' menit baca']))) ?></p>
      </header>
      <?php if ($baca['gambar'] !== ''): ?>
      <figure class="baca__cover"><img src="<?= e($baca['gambar']) ?>" alt="" decoding="async" fetchpriority="high"></figure>
      <?php endif; ?>
      <div class="prosa baca__isi">
        <?= $baca['isi'] /* sudah disaring saat disimpan (konten_bersih) */ ?>
      </div>
      <footer class="baca__foot">
        <?= tombol_bagikan($baca['judul'], $alamat) ?>
      </footer>
    </article>
    <?php if ($lain): ?>
    <section class="wrap baca__lain">
      <p class="kicker"><span></span>Baca juga</p>
      <div class="mt-8 alist">
        <?php foreach ($lain as $b): ?>
        <a href="<?= e(konten_url('artikel', $b)) ?>" class="arow">
          <span class="label red arow__cat"><?= e($b['kategori']) ?></span>
          <span class="arow__title"><?= e($b['judul']) ?></span>
          <svg class="ico" viewBox="0 0 24 24" aria-hidden="true"><path d="M5 12h13M13 6l6 6-6 6" fill="none" stroke="currentColor" stroke-width="1.6"/></svg>
        </a>
        <?php endforeach; ?>
      </div>
    </section>
    <?php endif; ?>
<?php else: ?>
    <header class="page-head wrap">
      <p class="kicker"><span></span>Artikel</p>
      <div class="page-head__grid">
        <h1 class="lines t-display">
          <span class="line"><span style="--i:0">Renungan</span></span>
          <span class="line"><span style="--i:1"><i>&amp; artikel.</i></span></span>
        </h1>
      </div>
    </header>

    <section class="wrap artikel">
      <?php
      // Filter kategori tanpa JavaScript: tombol radio dipilih lewat label; hanya kategori yang punya artikel
      $adaKat = array_values(array_intersect(ARTIKEL_KATEGORI, array_column($artikel, 'kategori')));
      $katId = fn (string $k): string => 'kat-' . slug($k);
      ?>
      <style>
        <?php foreach ($adaKat as $k): $i = $katId($k); ?>
        #<?= $i ?>:checked ~ .row-between [for="<?= $i ?>"] { color: var(--red); text-decoration: underline; text-underline-offset: 4px; }
        #<?= $i ?>:focus-visible ~ .row-between [for="<?= $i ?>"] { outline: 2px solid var(--red); outline-offset: 2px; }
        #<?= $i ?>:checked ~ .alist .arow:not([data-group="<?= e($k) ?>"]) { display: none; }
        <?php endforeach; ?>
      </style>
      <input type="radio" name="kategori" id="kat-semua" class="kat sr-only" checked>
      <?php foreach ($adaKat as $k): ?>
      <input type="radio" name="kategori" id="<?= $katId($k) ?>" class="kat sr-only">
      <?php endforeach; ?>

      <div class="row-between">
        <p class="kicker"><span></span><?= count($artikel) ?> tulisan</p>
        <div class="filters filters--wrap" role="group" aria-label="Kategori artikel">
          <label for="kat-semua" class="label">Semua</label>
          <?php foreach ($adaKat as $k): ?>
          <label for="<?= $katId($k) ?>" class="label"><?= e($k) ?></label>
          <?php endforeach; ?>
        </div>
      </div>

      <!-- Daftar artikel dari database: tautan ke halaman bacanya (atau ke situs lain bila hanya tautan) -->
      <div class="mt-8 alist reveal">
        <?php if (!$artikel): ?>
          <p class="mute">Belum ada artikel.</p>
        <?php endif; ?>
        <?php foreach ($artikel as $a): ?>
        <?php $lokal = trim((string) $a['isi']) !== ''; ?>
        <a href="<?= e($lokal ? konten_url('artikel', $a) : $a['tautan']) ?>"<?= $lokal ? '' : ' target="_blank" rel="noreferrer"' ?> class="arow" data-group="<?= e($a['kategori']) ?>">
          <span class="label red arow__cat"><?= e($a['kategori']) ?></span>
          <span class="arow__title"><?= e($a['judul']) ?><?php if ($a['penulis'] !== '' || $a['tanggal'] !== ''): ?><small class="arow__meta label mute"><?= e(implode(' · ', array_filter([$a['penulis'], tanggal_panjang((string) $a['tanggal'])]))) ?></small><?php endif; ?></span>
          <?php if ($lokal): ?><svg class="ico" viewBox="0 0 24 24" aria-hidden="true"><path d="M5 12h13M13 6l6 6-6 6" fill="none" stroke="currentColor" stroke-width="1.6"/></svg><?php else: ?><svg class="ico" viewBox="0 0 24 24" aria-hidden="true"><path d="M7 17 17 7M8 7h9v9" fill="none" stroke="currentColor" stroke-width="1.6"/></svg><?php endif; ?>
        </a>
        <?php endforeach; ?>
      </div>
    </section>
<?php endif; ?>

  </main>

  <footer class="footer">
    <div class="wrap">
      <div class="footer__grid">
        <div class="footer__verse">
          <a href="./" class="footer__brand"><span class="logo" aria-hidden="true"></span><span>GKI <i>Kemang Pratama</i></span></a>
          <p class="label dim">Ayat jemaat</p>
          <p class="footer__quote">“Tidak ada seorang pun yang dapat meletakkan dasar lain daripada dasar yang telah diletakkan, yaitu Yesus Kristus.”</p>
          <p class="label red2 mt-3">1 Korintus 3:11</p>
        </div>
        <div>
          <p class="label dim">Halaman</p>
          <ul class="footer__list">
            <li><a href="tentang">Tentang</a></li>
            <li><a href="ibadah">Ibadah</a></li>
            <li><a href="persekutuan">Persekutuan</a></li>
            <li><a href="warta">Warta</a></li>
            <li><a href="artikel">Artikel</a></li>
            <li><a href="permohonan">Permohonan</a></li>
            <li><a href="kontak">Kontak</a></li>
          </ul>
        </div>
        <div>
          <p class="label dim">Minggu</p>
          <ul class="footer__list tnum">
            <li>07.00 <span class="dim2">WIB</span></li>
            <li>10.00 <span class="dim2">WIB</span></li>
            <li>19.00 <span class="dim2">WIB</span></li>
          </ul>
        </div>
        <div>
          <p class="label dim">Alamat</p>
          <address class="footer__addr">
            <span>Jl. Duta I Blok MM No. 28-31</span>
            <span>Kemang Pratama, Bekasi</span>
          </address>
          <a href="https://www.google.com/maps/search/?api=1&amp;query=GKI%20Kemang%20Pratama%20Bekasi" target="_blank" rel="noreferrer" class="label red2 link-u mt-4">Buka di Google Maps <svg class="ico" viewBox="0 0 24 24" aria-hidden="true"><path d="M7 17 17 7M8 7h9v9" fill="none" stroke="currentColor" stroke-width="1.6"/></svg></a>
          <ul class="footer__social label">
            <li><a href="https://www.instagram.com/komdes_gkikp?utm_source=ig_web_button_share_sheet&amp;dmpr=ZDNlZDc0MzIxNw==" target="_blank" rel="noreferrer">Instagram Gereja</a></li>
            <li><a href="https://www.instagram.com/youthgkikp?utm_source=ig_web_button_share_sheet&amp;lqvp=ZDNlZDc0MzIxNw==" target="_blank" rel="noreferrer">Instagram Pemuda</a></li>
            <li><a href="https://www.instagram.com/koremgkikempra?utm_source=ig_web_button_share_sheet&amp;fqnt=ZDNlZDc0MzIxNw==" target="_blank" rel="noreferrer">Instagram Remaja</a></li>
            <li><a href="mailto:gkikempra@gmail.com">Email Gereja</a></li>
            <li><a href="https://youtube.com/@gkikemangpratamabekasi7254?si=AcjLP_M2AyNNQaaS" target="_blank" rel="noreferrer">YouTube</a></li>
          </ul>
        </div>
      </div>

      <p class="footer__mark" aria-hidden="true">Kemang <i>Pratama</i></p>

      <div class="footer__bottom label">
        <p>© 2026 Gereja Kristen Indonesia Kemang Pratama</p>
        <p>Bersekutu sejak 15·08·1992 — Bekasi · <a href="admin" class="footer__admin">Admin</a></p>
      </div>
    </div>
  </footer>
</body>
</html>
