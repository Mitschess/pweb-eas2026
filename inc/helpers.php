<?php
declare(strict_types=1);

date_default_timezone_set('Asia/Jakarta');

/* Fungsi bantu untuk dashboard presensi (admin.php). */

/* Alamat dasar situs, agar tetap jalan bila diletakkan di subfolder */
function base_path(): string
{
    static $base = null;
    if ($base !== null) return $base;
    $root = str_replace('\\', '/', (string) realpath($_SERVER['DOCUMENT_ROOT'] ?? ''));
    $dir  = str_replace('\\', '/', (string) realpath(__DIR__ . '/..'));
    $base = ($root !== '' && str_starts_with(strtolower($dir), strtolower($root))) ? substr($dir, strlen($root)) : '';
    return $base = rtrim($base, '/');
}

/** URL halaman, mis. url('tentang') → /tentang */
function url(string $path = ''): string
{
    return base_path() . '/' . ltrim($path, '/');
}

/** URL aset + versi berdasarkan waktu ubah berkas (cache-busting) */
function asset(string $path): string
{
    $file = __DIR__ . '/../' . $path;
    $v = is_file($file) ? filemtime($file) : 0;
    return url($path) . '?v=' . $v;
}

function e(?string $s): string
{
    return htmlspecialchars((string) $s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}



function utf8_substr(string $text, int $start, int $length): string
{
    if (function_exists('mb_substr')) {
        return mb_substr($text, $start, $length, 'UTF-8');
    }

    $characters = preg_split('//u', $text, -1, PREG_SPLIT_NO_EMPTY);
    if ($characters === false) {
        throw new InvalidArgumentException('Teks harus menggunakan UTF-8 yang valid.');
    }

    return implode('', array_slice($characters, $start, $length));
}

/* ------------------------------------------------------------------ */
/* Tautan berpanah                                                     */
/* ------------------------------------------------------------------ */
function icon_arrow(): string
{
    return '<svg class="ico" viewBox="0 0 24 24" aria-hidden="true"><path d="M5 12h13M13 6l6 6-6 6" fill="none" stroke="currentColor" stroke-width="1.6"/></svg>';
}

function arrow_link(string $href, string $text, string $class = ''): string
{
    return '<a href="' . e($href) . '" class="arrow-link label ' . $class . '">' . e($text) . ' ' . icon_arrow() . '</a>';
}

function is_https(): bool
{
    return (!empty($_SERVER["HTTPS"]) && $_SERVER["HTTPS"] !== "off")
        || ($_SERVER["HTTP_X_FORWARDED_PROTO"] ?? "") === "https";
}
