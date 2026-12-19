<?php
/**
 * Pintu masuk untuk Vercel (runtime vercel-php).
 * Vercel hanya menjalankan PHP di folder api/, jadi semua URL halaman
 * yang bukan halaman statis diarahkan ke sini (lihat vercel.json): /admin dan /warta
 * menjalankan admin.php dan warta.php, alamat lain menampilkan 404.html. Di komputer sendiri (php -S) perannya digantikan router.php.
 *
 * Catatan: di Vercel sistem berkas hanya-baca, jadi dashboard presensi (/admin)
 * menyimpan datanya di database dari Environment Variable DATABASE_URL (mis. Supabase).
 * Lihat README bagian "Dashboard presensi di Vercel".
 */
// Di situs live, pesan error/peringatan PHP dicatat di log Vercel, tidak dicetak ke halaman
// (bisa merusak unduhan CSV dan membocorkan lokasi berkas).
ini_set('display_errors', '0');
ini_set('log_errors', '1');

$root = dirname(__DIR__);
$path = rawurldecode((string) parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH));
$slug = preg_replace('/\.php$/', '', trim($path, '/'));

// Semua halaman publik adalah HTML statis (index.html, tentang.html, dst.).
// vercel.json sudah mengarahkan alamatnya langsung ke berkas itu; ini hanya cadangan.
$static = ['' => 'index', 'index' => 'index', 'tentang' => 'tentang', 'ibadah' => 'ibadah',
           'persekutuan' => 'persekutuan',
           'permohonan' => 'permohonan', 'kontak' => 'kontak'];
if (isset($static[$slug])) {
    header('Content-Type: text/html; charset=utf-8');
    readfile("$root/{$static[$slug]}.html");
    exit;
}

// Berkas PWA (vercel.json sudah melayaninya langsung; ini hanya cadangan).
$pwa = [
    'sw.js' => ['application/javascript; charset=utf-8', 'no-cache'],
    'manifest.webmanifest' => ['application/manifest+json; charset=utf-8', 'public, max-age=0, must-revalidate'],
    'presensi.webmanifest' => ['application/manifest+json; charset=utf-8', 'public, max-age=0, must-revalidate'],
    'offline.html' => ['text/html; charset=utf-8', 'public, max-age=0, must-revalidate'],
];
$name = trim($path, '/');
if (isset($pwa[$name]) && is_file("$root/$name")) {
    header('Content-Type: ' . $pwa[$name][0]);
    header('Cache-Control: ' . $pwa[$name][1]);
    if ($name === 'sw.js') header('Service-Worker-Allowed: /');
    readfile("$root/$name");
    exit;
}

// Alamat lama, dialihkan permanen (vercel.json juga sudah menanganinya).
$moved = ['pelayanan' => 'persekutuan', 'bergabung' => 'permohonan'];
if (isset($moved[$slug])) {
    header('Location: /' . $moved[$slug], true, 301);
    exit;
}

// Halaman baca warta/artikel (/artikel/12-judul) dan berkas unggahan (/media/12.jpg)
if (preg_match('#^(artikel|warta|media)/\d+[a-z0-9.-]*$#i', $slug, $m)) {
    $slug = strtolower($m[1]);
}

// Halaman PHP: dashboard (admin), Warta, dan Artikel (dibaca dari database)
if (in_array($slug, ['admin', 'warta', 'artikel', 'media', 'instagram-terbaru'], true)) {
    $_SERVER['DOCUMENT_ROOT'] = $root;
    $_SERVER['SCRIPT_NAME'] = "/$slug.php";
    chdir($root);
    require "$root/$slug.php";
    exit;
}

// Selain itu: halaman 404 statis
http_response_code(404);
header('Content-Type: text/html; charset=utf-8');
readfile("$root/404.html");
