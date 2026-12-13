<?php
/**
 * Halaman Warta: daftar warta jemaat dibaca dari database (tabel warta).
 * Warta ditambah, diubah, dan dihapus dari dashboard admin (menu Warta).
 */
declare(strict_types=1);
require __DIR__ . '/inc/helpers.php';
require __DIR__ . '/inc/db.php';

try {
    $warta = warta_terbaru();
} catch (Throwable $e) {
    error_log('Warta gagal dibaca: ' . $e->getMessage());
    $warta = [];
}
header('Content-Type: text/html; charset=utf-8');
?>
<!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Warta Jemaat · GKI Kemang Pratama</title>
  <meta name="description" content="Warta jemaat GKI Kemang Pratama dalam bentuk PDF.">
  <meta name="theme-color" content="#f2ede4">
  <meta property="og:title" content="Warta Jemaat · GKI Kemang Pratama">
  <meta property="og:description" content="Bersekutu sejak 1992 di Bekasi. Kebaktian Minggu pukul 07.00, 10.00, dan 19.00.">
  <link rel="icon" type="image/svg+xml" href="assets/img/favicon.svg">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link rel="preconnect" href="https://images.unsplash.com">
  <link href="https://fonts.googleapis.com/css2?family=Newsreader:ital,opsz,wght@0,6..72,200..700;1,6..72,200..700&family=IBM+Plex+Mono:wght@400;500&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="assets/css/style.css">
</head>
<body data-page="warta">
  <a href="#main" class="skip label">Langsung ke konten</a>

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

    <header class="page-head wrap">
      <p class="kicker"><span></span>Warta Jemaat</p>
      <div class="page-head__grid">
        <h1 class="lines t-display">
          <span class="line">Warta</span>
          <span class="line"><i>Jemaat.</i></span>
        </h1>
        <p class="page-head__lede">Warta mingguan berisi pengumuman, jadwal pelayanan, dan kabar jemaat.</p>
      </div>
    </header>

    <section class="wrap warta">
      <div class="warta__a">
        <p class="kicker"><span></span>Warta Jemaat · PDF</p>
        <p class="warta__note">Klik judul untuk membuka berkas PDF di tab baru.</p>
        <a href="artikel" class="arrow-link label red mt-8">Cari renungan? Buka Artikel <svg class="ico" viewBox="0 0 24 24" aria-hidden="true"><path d="M5 12h13M13 6l6 6-6 6" fill="none" stroke="currentColor" stroke-width="1.6"/></svg></a>
      </div>
        <!-- Daftar warta dibaca dari tabel warta; diatur dari dashboard (/admin → Warta) -->
      <div class="warta__b">
        <?php if ($warta): ?>
        <ul class="btable">
          <?php foreach ($warta as $w): ?>
          <li><a href="<?= e($w['file_pdf']) ?>" target="_blank" rel="noreferrer" class="btable__row">
            <span class="label mute tnum"><?= e(date('d.m.y', strtotime($w['tanggal']))) ?></span>
            <span class="btable__title"><?= e($w['judul']) ?></span>
            <svg class="ico" viewBox="0 0 24 24" aria-hidden="true"><path d="M7 17 17 7M8 7h9v9" fill="none" stroke="currentColor" stroke-width="1.6"/></svg>
          </a></li>
          <?php endforeach; ?>
        </ul>
        <?php else: ?>
        <p class="warta__note">Warta belum tersedia. Silakan cek kembali nanti.</p>
        <?php endif; ?>
      </div>
    </section>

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
