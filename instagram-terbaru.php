<?php
/**
 * Postingan terbaru Instagram gereja dalam bentuk JSON, dibaca oleh Beranda (assets/js/main.js).
 * Beranda tetap HTML statis; bagian Instagram hanya tampil bila ada postingan.
 */
declare(strict_types=1);
require __DIR__ . '/inc/helpers.php';
require __DIR__ . '/inc/db.php';
require __DIR__ . '/inc/instagram.php';

$posts = [];
$akun = '';
try {
    $posts = ig_terbaru(6);
    $akun = (string) (ig_token()['username'] ?? '');
} catch (Throwable $e) {
    error_log('Instagram gagal dibaca: ' . $e->getMessage());
}
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: public, max-age=300, s-maxage=600, stale-while-revalidate=3600');
header('X-Content-Type-Options: nosniff');
echo json_encode(['akun' => $akun, 'posts' => $posts], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
