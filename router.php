<?php
/**
 * Router untuk server bawaan PHP (hanya untuk uji coba lokal):
 *   php -S localhost:8090 router.php
 * Di Vercel, aturan yang sama ada di vercel.json (dan api/index.php).
 */
$path = rawurldecode((string) parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH));

if (preg_match('#^/(inc|storage|router\.php)(/|$)#i', $path)) {
    http_response_code(403);
    exit('Forbidden');
}

// Berkas PWA: perlu header khusus (sama seperti di vercel.json)
if ($path === '/sw.js') {
    header('Content-Type: application/javascript; charset=utf-8');
    header('Cache-Control: no-cache');
    header('Service-Worker-Allowed: /');
    readfile(__DIR__ . '/sw.js');
    return true;
}
if ($path === '/manifest.webmanifest' || $path === '/presensi.webmanifest') {
    header('Content-Type: application/manifest+json; charset=utf-8');
    header('Cache-Control: public, max-age=0, must-revalidate');
    readfile(__DIR__ . $path);
    return true;
}

// Halaman baca warta/artikel (/artikel/12-judul) dan berkas unggahan (/media/12.jpg)
if (preg_match('#^/(artikel|warta|media)/\d+[a-z0-9.-]*$#i', $path, $m)) {
    $_SERVER['SCRIPT_NAME'] = '/' . strtolower($m[1]) . '.php';
    require __DIR__ . '/' . strtolower($m[1]) . '.php';
    return true;
}

$file = realpath(__DIR__ . $path);
$inside = $file !== false && str_starts_with($file, __DIR__);

// berkas statis & skrip .php yang ada: layani langsung
if ($inside && is_file($file)) return false;
if ($path === '/' || $path === '') return false; // index.html

// URL rapi: /tentang -> tentang.html (halaman statis), /admin -> admin.php
$slug = preg_replace('/\.php$/', '', trim($path, '/'));

// Alamat lama, dialihkan permanen
$moved = ['pelayanan' => 'persekutuan', 'bergabung' => 'permohonan'];
if (isset($moved[$slug])) {
    header("Location: /{$moved[$slug]}", true, 301);
    return true;
}
if ($slug !== '404' && preg_match('/^[a-z0-9-]+$/', $slug) && is_file(__DIR__ . "/$slug.html")) {
    // /tentang/ -> /tentang, agar tautan relatif di halaman statis tetap benar
    if (str_ends_with($path, '/')) {
        header("Location: /$slug", true, 301);
        return true;
    }
    header('Content-Type: text/html; charset=utf-8');
    readfile(__DIR__ . "/$slug.html");
    return true;
}
if (preg_match('/^[a-z0-9-]+$/', $slug) && is_file(__DIR__ . "/$slug.php")) {
    if (str_ends_with($path, '/')) { // /warta/ -> /warta, agar tautan relatif tetap benar
        header("Location: /$slug", true, 301);
        return true;
    }
    $_SERVER['SCRIPT_NAME'] = "/$slug.php";
    require __DIR__ . "/$slug.php";
    return true;
}

http_response_code(404);
header('Content-Type: text/html; charset=utf-8');
readfile(__DIR__ . '/404.html');
return true;
