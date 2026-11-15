<?php
declare(strict_types=1);

date_default_timezone_set('Asia/Jakarta');

/* Alamat dasar situs, agar tetap jalan bila diletakkan di subfolder (mis. htdocs/web-gki-html) */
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

function current_page(): string
{
    $p = basename($_SERVER['SCRIPT_NAME'] ?? 'index.php', '.php');
    return $p === 'index' ? '' : $p;
}

/* ------------------------------------------------------------------ */
/* Waktu kebaktian (WIB). Dihitung di server, lalu diperbarui JS.       */
/* ------------------------------------------------------------------ */
function next_service(?DateTimeImmutable $now = null): array
{
    global $sundayServices;
    $now  = $now ?? new DateTimeImmutable('now', new DateTimeZone('Asia/Jakarta'));
    $day  = (int) $now->format('w');
    $sec  = (int) $now->format('G') * 3600 + (int) $now->format('i') * 60 + (int) $now->format('s');
    $live = 90 * 60;
    if ($day === 0) {
        foreach ($sundayServices as $i => $s) {
            $start = $s['hour'] * 3600 + $s['minute'] * 60;
            if ($sec >= $start && $sec < $start + $live) return ['service' => $s, 'index' => $i, 'secondsUntil' => 0, 'live' => true];
            if ($sec < $start) return ['service' => $s, 'index' => $i, 'secondsUntil' => $start - $sec, 'live' => false];
        }
    }
    $first = $sundayServices[0];
    $daysAhead = ((7 - $day) % 7) ?: 7;
    return [
        'service' => $first,
        'index' => 0,
        'secondsUntil' => $daysAhead * 86400 - $sec + $first['hour'] * 3600 + $first['minute'] * 60,
        'live' => false,
    ];
}

function relative_time(int $sec): string
{
    $d = intdiv($sec, 86400);
    $h = intdiv($sec % 86400, 3600);
    $m = intdiv($sec % 3600, 60);
    if ($d > 0) return "$d hari $h jam lagi";
    if ($h > 0) return "$h jam $m menit lagi";
    return max($m, 1) . ' menit lagi';
}

/* ------------------------------------------------------------------ */
/* Ikon kecil                                                          */
/* ------------------------------------------------------------------ */
const CROSS_PATH = 'M43 4h14v24h20v13H57v55H43V41H23V28h20z';

function icon_arrow(): string
{
    return '<svg class="ico" viewBox="0 0 24 24" aria-hidden="true"><path d="M5 12h13M13 6l6 6-6 6" fill="none" stroke="currentColor" stroke-width="1.6"/></svg>';
}

function icon_arrow_up(): string
{
    return '<svg class="ico" viewBox="0 0 24 24" aria-hidden="true"><path d="M7 17 17 7M8 7h9v9" fill="none" stroke="currentColor" stroke-width="1.6"/></svg>';
}

function icon_cross(string $class = ''): string
{
    return '<svg class="' . e($class) . '" viewBox="0 0 100 100" aria-hidden="true"><path d="' . CROSS_PATH . '" fill="currentColor"/></svg>';
}

/* ------------------------------------------------------------------ */
/* CSRF untuk formulir (pola "double submit cookie")                    */
/* Token disimpan di cookie & di kolom tersembunyi, lalu dicocokkan.    */
/* Tidak butuh sesi server, jadi aman juga di Vercel (serverless).      */
/* ------------------------------------------------------------------ */
const CSRF_COOKIE = 'gki_csrf';

function csrf_token(): string
{
    static $token = null;
    if ($token !== null) return $token;
    $token = $_COOKIE[CSRF_COOKIE] ?? '';
    if (!is_string($token) || !preg_match('/^[a-f0-9]{32}$/', $token)) {
        $token = bin2hex(random_bytes(16));
        $https = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off'
            || ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https';
        setcookie(CSRF_COOKIE, $token, ['path' => '/', 'httponly' => true, 'samesite' => 'Strict', 'secure' => $https]);
    }
    return $token;
}

function csrf_check(?string $token): bool
{
    $cookie = $_COOKIE[CSRF_COOKIE] ?? '';
    return is_string($token) && is_string($cookie) && $cookie !== '' && hash_equals($cookie, $token);
}
