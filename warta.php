<?php
/**
 * Halaman Warta: daftar warta jemaat dibaca dari database (tabel warta).
 * Warta ditambah, diubah, dan dihapus dari dashboard admin (menu Warta).
 */
declare(strict_types=1);
require __DIR__ . '/inc/helpers.php';
require __DIR__ . '/inc/db.php';
require __DIR__ . '/inc/konten.php';

try {
    $warta = warta_terbaru();
} catch (Throwable $e) {
    error_log('Warta gagal dibaca: ' . $e->getMessage());
    $warta = [];
}

/* Halaman baca satu warta: /warta/5-warta-jemaat-minggu-27-desember-2026 */
$baca = null;
$id = konten_id('warta');
if ($id > 0) {
    foreach ($warta as $w) {
        if ((int) $w['id'] === $id) { $baca = $w; break; }
    }
    if (!$baca) {
        http_response_code(404);
        header('Content-Type: text/html; charset=utf-8');
        readfile(__DIR__ . '/404.html');
        exit;
    }
    if (trim((string) $baca['isi']) === '' && $baca['file_pdf'] !== '') { // hanya PDF
        header('Location: ' . $baca['file_pdf'], true, 302);
        exit;
    }
    $kanonik = konten_url('warta', $baca);
    if (rawurldecode((string) parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH)) !== $kanonik) {
        header('Location: ' . $kanonik, true, 301);
        exit;
    }
}

$judulHalaman = $baca ? $baca['judul'] . ' · GKI Kemang Pratama' : 'Warta Jemaat · GKI Kemang Pratama';
$deskripsi = $baca ? ringkas((string) $baca['isi']) : 'Warta mingguan GKI Kemang Pratama: pengumuman, jadwal pelayanan, dan kabar jemaat.';
$alamat = url_penuh($baca ? konten_url('warta', $baca) : '/warta');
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
  <meta property="og:title" content="<?= e($baca ? $baca['judul'] : 'Warta Jemaat · GKI Kemang Pratama') ?>">
  <meta property="og:description" content="<?= e($deskripsi) ?>">
  <meta property="og:url" content="<?= e($alamat) ?>">
  <meta property="og:image" content="https://www.gkikemangpratama.web.id/assets/img/og.jpg">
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
</head>
<body data-page="warta">
  <a href="<?= $baca ? e(konten_url('warta', $baca)) : '' ?>#main" class="skip label">Langsung ke konten</a>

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
        <a href="./" class="nav__brand">GKI <i>Kemang Pratama</i></a>
        <ul class="nav__links">
          <li><a href="tentang" class="label nav__link">Tentang</a></li>
          <li><a href="ibadah" class="label nav__link">Ibadah</a></li>
          <li><a href="persekutuan" class="label nav__link">Persekutuan</a></li>
          <li><a href="warta" class="label nav__link is-active" aria-current="page">Warta</a></li>
          <li><a href="artikel" class="label nav__link">Artikel</a></li>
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
      <li style="--i:4"><a href="warta" class="is-active" aria-current="page"><span class="label">05</span>Warta</a></li>
      <li style="--i:5"><a href="artikel"><span class="label">06</span>Artikel</a></li>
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
        <a href="warta" class="arrow-link label mute baca__back"><svg class="ico ico--back" viewBox="0 0 24 24" aria-hidden="true"><path d="M19 12H6M11 6l-6 6 6 6" fill="none" stroke="currentColor" stroke-width="1.6"/></svg> Semua warta</a>
        <p class="kicker"><span></span>Warta Jemaat · <?= e(tanggal_panjang((string) $baca['tanggal'])) ?></p>
        <h1 class="baca__title"><?= e($baca['judul']) ?></h1>
      </header>
      <div class="prosa baca__isi">
        <?= $baca['isi'] /* sudah disaring saat disimpan (konten_bersih) */ ?>
      </div>
      <footer class="baca__foot">
        <?php if ($baca['file_pdf'] !== ''): ?>
        <a href="<?= e($baca['file_pdf']) ?>" target="_blank" rel="noreferrer" class="pill pill--ink label">Buka warta (PDF) <svg class="ico" viewBox="0 0 24 24" aria-hidden="true"><path d="M7 17 17 7M8 7h9v9" fill="none" stroke="currentColor" stroke-width="1.6"/></svg></a>
        <?php endif; ?>
        <?= tombol_bagikan($baca['judul'], $alamat) ?>
      </footer>
    </article>
<?php else: ?>
    <header class="page-head wrap">
      <p class="kicker"><span></span>Warta Jemaat</p>
      <div class="page-head__grid">
        <h1 class="lines t-display">
          <span class="line"><span style="--i:0">Warta</span></span>
          <span class="line"><span style="--i:1"><i>Jemaat.</i></span></span>
        </h1>
        <p class="page-head__lede reveal">Warta mingguan berisi pengumuman, jadwal pelayanan, dan kabar jemaat.</p>
      </div>
    </header>

    <section class="wrap warta">
      <div class="warta__a">
        <p class="kicker"><span></span>Warta Jemaat</p>
        <p class="warta__note">Klik judul untuk membaca warta. Warta yang ditandai PDF juga bisa diunduh.</p>
        <a href="artikel" class="arrow-link label red mt-8">Cari renungan? Buka Artikel <svg class="ico" viewBox="0 0 24 24" aria-hidden="true"><path d="M5 12h13M13 6l6 6-6 6" fill="none" stroke="currentColor" stroke-width="1.6"/></svg></a>
      </div>
        <!-- Daftar warta dibaca dari tabel warta; diatur dari dashboard (/admin → Warta) -->
      <div class="warta__b reveal">
        <?php if ($warta): ?>
        <ul class="btable">
          <?php foreach ($warta as $w): ?>
          <?php $lokal = trim((string) $w['isi']) !== ''; ?>
          <li><a href="<?= e($lokal ? konten_url('warta', $w) : $w['file_pdf']) ?>"<?= $lokal ? '' : ' target="_blank" rel="noreferrer"' ?> class="btable__row">
            <span class="label mute tnum"><?= e(date('d.m.y', strtotime($w['tanggal']))) ?></span>
            <span class="btable__title"><?= e($w['judul']) ?><?php if ($w['file_pdf'] !== ''): ?> <small class="label red">PDF</small><?php endif; ?></span>
            <?php if ($lokal): ?><svg class="ico" viewBox="0 0 24 24" aria-hidden="true"><path d="M5 12h13M13 6l6 6-6 6" fill="none" stroke="currentColor" stroke-width="1.6"/></svg><?php else: ?><svg class="ico" viewBox="0 0 24 24" aria-hidden="true"><path d="M7 17 17 7M8 7h9v9" fill="none" stroke="currentColor" stroke-width="1.6"/></svg><?php endif; ?>
          </a></li>
          <?php endforeach; ?>
        </ul>
        <?php else: ?>
        <p class="warta__note">Warta belum tersedia. Silakan cek kembali nanti.</p>
        <?php endif; ?>
      </div>
    </section>
<?php endif; ?>

  </main>

  <footer class="footer">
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
