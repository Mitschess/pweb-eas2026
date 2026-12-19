<?php
/**
 * Menyajikan gambar & PDF yang diunggah lewat dashboard (tabel media).
 * Alamat: /media/12.jpg, /media/7.pdf (angka = id; ekstensi hanya hiasan).
 * Isi satu id tidak pernah berubah, jadi boleh disimpan lama oleh browser & CDN.
 */
declare(strict_types=1);
require __DIR__ . '/inc/helpers.php';
require __DIR__ . '/inc/db.php';

$path = (string) parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH);
$id = preg_match('#/media/(\d+)#', $path, $m) ? (int) $m[1] : (int) ($_GET['id'] ?? 0);

$row = null;
if ($id > 0) {
    try {
        $st = db()->prepare('SELECT nama, mime, data FROM media WHERE id = ?');
        $st->execute([$id]);
        $row = $st->fetch() ?: null;
    } catch (Throwable $e) {
        error_log('Media gagal dibaca: ' . $e->getMessage());
        http_response_code(503);
        exit;
    }
}
if (!$row) {
    http_response_code(404);
    header('Content-Type: text/plain; charset=utf-8');
    echo 'Berkas tidak ditemukan.';
    exit;
}

$bytes = base64_decode((string) $row['data'], true);
if ($bytes === false) {
    http_response_code(500);
    exit;
}
$etag = '"m' . $id . '"';
header('Cache-Control: public, max-age=31536000, s-maxage=31536000, immutable');
header('ETag: ' . $etag);
header('X-Content-Type-Options: nosniff');
if (($_SERVER['HTTP_IF_NONE_MATCH'] ?? '') === $etag) {
    http_response_code(304);
    exit;
}
header('Content-Type: ' . $row['mime']);
header('Content-Length: ' . strlen($bytes));
$nama = preg_replace('/[^A-Za-z0-9 ._()-]+/', '', (string) $row['nama']) ?: "berkas-$id";
header('Content-Disposition: inline; filename="' . $nama . '"');
echo $bytes;
