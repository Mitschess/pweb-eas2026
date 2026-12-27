<?php
/**
 * Dashboard admin presensi: mencatat jumlah kehadiran per ibadah/persekutuan.
 * Buka di /admin. Data disimpan di database dari DATABASE_URL (mis. Supabase),
 * atau di storage/presensi.sqlite bila DATABASE_URL kosong (lihat inc/db.php).
 */
declare(strict_types=1);

require __DIR__ . '/inc/helpers.php';
require __DIR__ . '/inc/db.php';
require __DIR__ . '/inc/konten.php';
require __DIR__ . '/inc/drive.php';

header('X-Frame-Options: DENY');
header('Cache-Control: no-store');
header('Referrer-Policy: same-origin');
header('X-Robots-Tag: noindex');

const SETUP_FILE = __DIR__ . '/storage/kode-pemasangan.txt';
const SESSION_TTL = 7200; // keluar otomatis setelah 2 jam tidak aktif
const SESSION_INGAT = 30 * 86400; // "Ingat saya": tetap masuk 30 hari di perangkat itu (mis. aplikasi Presensi di HP PIC)
const MAX_JUMLAH = 100000;
const BULAN = ['', 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
const HARI  = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];

function admin_url(string $p = '', array $q = []): string
{
    if ($p !== '') $q = ['p' => $p] + $q;
    return url('admin') . ($q ? '?' . http_build_query($q) : '');
}

function redirect(string $to): void
{
    header('Location: ' . $to, true, 303);
    exit;
}

function flash(string $msg, string $type = 'ok'): void
{
    $_SESSION['flash'] = [$type, $msg];
}

function token(): string
{
    return $_SESSION['csrf'] ??= bin2hex(random_bytes(16));
}

function token_field(): string
{
    return '<input type="hidden" name="csrf" value="' . e(token()) . '">';
}

function token_ok(): bool
{
    $t = $_POST['csrf'] ?? null;
    return is_string($t) && hash_equals(token(), $t);
}

function me(): ?array
{
    if (empty($_SESSION['uid'])) return null;
    $st = db()->prepare('SELECT id, username, role, password_hash FROM users WHERE id = ?');
    $st->execute([$_SESSION['uid']]);
    $u = $st->fetch();
    // Sesi terikat pada kata sandi saat login: begitu kata sandi diganti, perangkat lain otomatis keluar
    if (!$u || !hash_equals(sidik_sandi($u['password_hash']), (string) ($_SESSION['sandi'] ?? ''))) return null;
    unset($u['password_hash']);
    return $u;
}

/** Sidik jari hash kata sandi untuk disimpan di sesi (bukan kata sandi atau hash aslinya) */
function sidik_sandi(string $hash): string
{
    return hash('sha256', 'sesi|' . $hash);
}

/**
 * Kode untuk membuat akun admin pertama.
 * Dari ADMIN_SETUP_CODE (wajib di Vercel), atau dibuat otomatis di storage/kode-pemasangan.txt.
 * String kosong = belum ada kode, pemasangan ditolak.
 */
function setup_code(): string
{
    if (setup_source() === 'env') {
        $code = strtoupper(config('ADMIN_SETUP_CODE'));
        return strlen($code) >= 8 ? $code : '';
    }
    if (!is_file(SETUP_FILE)) {
        if (on_vercel() || !is_writable(dirname(SETUP_FILE))) return '';
        $code = strtoupper(substr(bin2hex(random_bytes(4)), 0, 4) . '-' . substr(bin2hex(random_bytes(4)), 0, 4));
        if (@file_put_contents(SETUP_FILE, $code . PHP_EOL) === false) return '';
    }
    return strtoupper(trim((string) @file_get_contents(SETUP_FILE)));
}

/** 'env' bila ADMIN_SETUP_CODE diisi, selain itu 'file' */
function setup_source(): string
{
    return config('ADMIN_SETUP_CODE') !== '' ? 'env' : 'file';
}

/** IP pengunjung. Di Vercel alamat asli ada di header x-real-ip (ditulis ulang oleh Vercel, tidak bisa dipalsukan). */
function client_ip(): string
{
    if (on_vercel()) {
        $ip = trim(explode(',', (string) ($_SERVER['HTTP_X_REAL_IP'] ?? $_SERVER['HTTP_X_FORWARDED_FOR'] ?? ''))[0]);
        if (filter_var($ip, FILTER_VALIDATE_IP)) return $ip;
    }
    return (string) ($_SERVER['REMOTE_ADDR'] ?? '');
}

/** Batas 5 percobaan gagal per 15 menit per IP (login & kode pemasangan) */
function too_many_attempts(PDO $pdo, string $ip): bool
{
    $pdo->prepare('DELETE FROM login_attempts WHERE waktu < ?')->execute([time() - 900]);
    $st = $pdo->prepare('SELECT COUNT(*) FROM login_attempts WHERE ip = ?');
    $st->execute([$ip]);
    return (int) $st->fetchColumn() >= 5;
}

function record_attempt(PDO $pdo, string $ip): void
{
    $pdo->prepare('INSERT INTO login_attempts (ip, waktu) VALUES (?, ?)')->execute([$ip, time()]);
}

function user_id_by_name(PDO $pdo, string $username): ?int
{
    $st = $pdo->prepare('SELECT id FROM users WHERE lower(username) = lower(?)');
    $st->execute([$username]);
    $id = $st->fetchColumn();
    return $id === false ? null : (int) $id;
}

function post(string $k): string
{
    $v = $_POST[$k] ?? '';
    return is_string($v) ? trim($v) : '';
}

/* ================================================================== */
/* Tanggal & angka                                                     */
/* ================================================================== */
function today(): string
{
    return date('Y-m-d');
}

function last_sunday(): string
{
    return (int) date('w') === 0 ? today() : date('Y-m-d', strtotime('last sunday'));
}

function valid_date(string $s): bool
{
    return (bool) preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $s, $m) && checkdate((int) $m[2], (int) $m[3], (int) $m[1]) && $s <= today();
}

function valid_month(string $s): bool
{
    return (bool) preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $s);
}

/**
 * Penanda isi satu baris presensi ('' = belum ada data). Formulir input membawa penanda saat dibuka,
 * sehingga saat disimpan terlihat kegiatan mana yang benar-benar diubah, dan apakah petugas lain sudah mengubahnya.
 */
function presensi_sidik(int $jumlah, array $rincian, string $catatan): string
{
    $isi = [];
    foreach (PERAN as $k => $_) {
        $pair = $rincian[$k] ?? [0, 0];
        if ($pair[0] || $pair[1]) $isi[$k] = [(int) $pair[0], (int) $pair[1]];
    }
    return substr(hash('sha256', (string) json_encode([$jumlah, $isi, $catatan])), 0, 20);
}

function presensi_sidik_baris(?array $r): string
{
    return $r ? presensi_sidik((int) $r['jumlah'], rincian_parse($r['rincian']), (string) $r['catatan']) : '';
}

/** '2026-11-22' → '22 November 2026', $short → '22 Nov 2026', $day → 'Minggu, 22 November 2026' */
/** Tanggal warta: format YYYY-MM-DD, paling jauh 60 hari ke depan (warta bisa disiapkan lebih dulu) */
function valid_warta_date(string $s): bool
{
    return (bool) preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $s, $m) && checkdate((int) $m[2], (int) $m[3], (int) $m[1])
        && $s >= '2000-01-01' && $s <= date('Y-m-d', strtotime('+60 days'));
}

/** Tautan PDF warta / tautan luar artikel: alamat http(s) lengkap */
function valid_pdf_url(string $s): bool
{
    return strlen($s) <= 500 && filter_var($s, FILTER_VALIDATE_URL) !== false && (bool) preg_match('#^https?://#i', $s);
}

/** Lampiran warta: kosong, berkas unggahan (/media/12.pdf), atau tautan http(s) */
function valid_lampiran(string $s): bool
{
    return $s === '' || (bool) preg_match('#^/media/\d+(\.[a-z0-9]+)?$#', $s) || valid_pdf_url($s);
}

/** Tanggal tulisan: kosong atau YYYY-MM-DD, paling jauh 60 hari ke depan */
function valid_tanggal_opsional(string $s): bool
{
    return $s === '' || valid_warta_date($s);
}

function tanggal(string $ymd, bool $short = false, bool $day = false): string
{
    $t = strtotime($ymd);
    if ($t === false) return $ymd;
    $m = BULAN[(int) date('n', $t)];
    $s = date('j', $t) . ' ' . ($short ? utf8_substr($m, 0, 3) : $m) . ' ' . date('Y', $t);
    return $day ? HARI[(int) date('w', $t)] . ', ' . $s : $s;
}

function month_label(string $ym): string
{
    return BULAN[(int) substr($ym, 5, 2)] . ' ' . substr($ym, 0, 4);
}

function prev_month(string $ym): string
{
    return date('Y-m', strtotime($ym . '-01 -1 month'));
}

function next_month(string $ym): string
{
    return date('Y-m', strtotime($ym . '-01 +1 month'));
}

/** '2026-11-22' → '22 Nov' (label sumbu grafik) */
function short_date(string $ymd): string
{
    $t = strtotime($ymd);
    return date('j', $t) . ' ' . utf8_substr(BULAN[(int) date('n', $t)], 0, 3);
}

function num(int|float $n): string
{
    return number_format((float) $n, 0, ',', '.');
}

/* ================================================================== */
/* Ikon & tombol                                                       */
/* ================================================================== */
const ICONS = [
    'chart'    => '<path d="M3 3v18h18"/><path d="M7 16v-4M12 16V8M17 16v-7"/>',
    'plus'     => '<path d="M12 5v14M5 12h14"/>',
    'list'     => '<path d="M8 6h13M8 12h13M8 18h13M3 6h.01M3 12h.01M3 18h.01"/>',
    'tag'      => '<path d="M12.6 2.6A2 2 0 0 0 11.2 2H4a2 2 0 0 0-2 2v7.2a2 2 0 0 0 .6 1.4l8.7 8.7a2.4 2.4 0 0 0 3.4 0l6.6-6.6a2.4 2.4 0 0 0 0-3.4Z"/><circle cx="7.5" cy="7.5" r=".5"/>',
    'key'      => '<circle cx="7.5" cy="15.5" r="5.5"/><path d="m21 2-9.6 9.6M15.5 7.5l3 3L22 7l-3-3"/>',
    'home'     => '<path d="m3 10 9-7 9 7v10a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2Z"/><path d="M9 22V12h6v10"/>',
    'logout'   => '<path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4M16 17l5-5-5-5M21 12H9"/>',
    'check'    => '<path d="M20 6 9 17l-5-5"/>',
    'cloud'    => '<path d="M17.5 19H8a6 6 0 1 1 5.7-7.9A4.5 4.5 0 1 1 17.5 19Z"/>',
    'close'    => '<path d="M18 6 6 18M6 6l12 12"/>',
    'edit'     => '<path d="M12 20h9M16.5 3.5a2.1 2.1 0 0 1 3 3L7 19l-4 1 1-4Z"/>',
    'trash'    => '<path d="M3 6h18M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6M8 6V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/>',
    'download' => '<path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4M7 10l5 5 5-5M12 15V3"/>',
    'file'     => '<path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8Z"/><path d="M14 2v6h6M8 13h8M8 17h5"/>',
    'calendar' => '<rect x="3" y="4" width="18" height="18" rx="2"/><path d="M16 2v4M8 2v4M3 10h18"/>',
    'up'       => '<path d="m18 15-6-6-6 6"/>',
    'down'     => '<path d="m6 9 6 6 6-6"/>',
    'left'     => '<path d="m15 18-6-6 6-6"/>',
    'right'    => '<path d="m9 18 6-6-6-6"/>',
];

function icon(string $name): string
{
    return '<svg class="ic" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . (ICONS[$name] ?? '') . '</svg>';
}

function btn(string $href, string $text, string $variant = 'primary', string $ic = ''): string
{
    return '<a href="' . e($href) . '" class="btn btn--' . $variant . '">' . ($ic ? icon($ic) : '') . e($text) . '</a>';
}

/* ================================================================== */
/* Data                                                                */
/* ================================================================== */
function kegiatan_all(bool $onlyActive = false): array
{
    return db()->query('SELECT * FROM kegiatan' . ($onlyActive ? ' WHERE aktif = 1' : '') . ' ORDER BY urutan, id')->fetchAll();
}

/**
 * Data grafik batang bertumpuk: 12 tanggal terakhir (s.d. $end) untuk satu kategori,
 * tiap batang dibagi per kegiatan.
 */
function stack_data(string $kelompok, string $end): array
{
    $pdo = db();
    $st = $pdo->prepare('SELECT DISTINCT p.tanggal FROM presensi p JOIN kegiatan k ON k.id = p.kegiatan_id
                         WHERE k.kelompok = ? AND p.tanggal <= ? ORDER BY p.tanggal DESC LIMIT 12');
    $st->execute([$kelompok, $end]);
    $dates = array_reverse($st->fetchAll(PDO::FETCH_COLUMN));
    $cells = [];
    if ($dates) {
        $in = implode(',', array_fill(0, count($dates), '?'));
        $st = $pdo->prepare("SELECT p.tanggal, p.kegiatan_id, p.jumlah FROM presensi p JOIN kegiatan k ON k.id = p.kegiatan_id
                             WHERE k.kelompok = ? AND p.tanggal IN ($in)");
        $st->execute(array_merge([$kelompok], $dates));
        foreach ($st as $r) $cells[$r['tanggal']][$r['kegiatan_id']] = (int) $r['jumlah'];
    }
    $series = array_values(array_filter(kegiatan_all(), fn($k) => $k['kelompok'] === $kelompok
        && ($k['aktif'] || array_filter($cells, fn($c) => isset($c[$k['id']])))));
    $maxCol = max(array_merge([1], array_values(array_map('array_sum', $cells))));
    $scale = (int) (ceil($maxCol / 50) * 50) ?: 50;
    return ['dates' => $dates, 'series' => $series, 'cells' => $cells, 'scale' => $scale];
}

/**
 * Data grafik per minggu: 4 minggu terakhir (Senin–Minggu) s.d. $endDay untuk satu kategori,
 * tiap batang = jumlah kehadiran seminggu, dibagi per kegiatan. Minggu tanpa data tetap tampil.
 */
function week_data(string $kelompok, string $endDay, int $weeks = 4): array
{
    $monday = fn(int $t): int => strtotime('-' . (((int) date('N', $t)) - 1) . ' days', $t);
    $lastMon = $monday(strtotime($endDay));
    $dates = $labels = $titles = $links = [];
    for ($w = $weeks - 1; $w >= 0; $w--) {
        $mon = strtotime("-$w week", $lastMon);
        $sun = strtotime('+6 days', $mon);
        $k = date('Y-m-d', $mon);
        $dates[] = $k;
        $labels[$k] = (date('n', $mon) === date('n', $sun) ? date('j', $mon) : short_date($k)) . '–' . short_date(date('Y-m-d', $sun));
        $titles[$k] = 'Minggu ' . (count($dates)) . ' (' . $labels[$k] . ' ' . date('Y', $sun) . ')';
        $labels[$k] = 'Minggu ' . count($dates);
        $links[$k] = admin_url('riwayat', ['bulan' => date('Y-m', $sun), 'kelompok' => $kelompok]);
    }
    $st = db()->prepare('SELECT p.tanggal, p.kegiatan_id, p.jumlah FROM presensi p JOIN kegiatan k ON k.id = p.kegiatan_id
                         WHERE k.kelompok = ? AND p.tanggal BETWEEN ? AND ?');
    $st->execute([$kelompok, $dates[0], date('Y-m-d', strtotime('+6 days', $lastMon))]);
    $cells = [];
    foreach ($st as $r) {
        $k = date('Y-m-d', $monday(strtotime($r['tanggal'])));
        $cells[$k][$r['kegiatan_id']] = ($cells[$k][$r['kegiatan_id']] ?? 0) + (int) $r['jumlah'];
    }
    $series = array_values(array_filter(kegiatan_all(), fn($k) => $k['kelompok'] === $kelompok
        && ($k['aktif'] || array_filter($cells, fn($c) => isset($c[$k['id']])))));
    $maxCol = max(array_merge([1], array_values(array_map('array_sum', $cells))));
    $scale = (int) (ceil($maxCol / 50) * 50) ?: 50;
    return ['dates' => $dates, 'series' => $series, 'cells' => $cells, 'scale' => $scale,
            'labels' => $labels, 'titles' => $titles, 'links' => $links, 'empty' => !$cells];
}

/** Nama untuk legenda/tooltip grafik: kata yang tertulis dobel ("Kebaktian Kebaktian Umum 1") dirapikan */
function chart_name(string $nama): string
{
    return trim(preg_replace('/\b(\p{L}+)(\s+\1\b)+/iu', '$1', $nama));
}

function stack_legend(array $series, string $class = 'legend label'): string
{
    $h = '<ul class="' . e($class) . '">';
    foreach ($series as $i => $s) $h .= '<li><span class="sw s' . ($i % 6) . '"></span>' . e(chart_name($s['nama'])) . '</li>';
    return $h . '</ul>';
}

function stack_chart(array $d): string
{
    ['dates' => $dates, 'series' => $series, 'cells' => $cells, 'scale' => $scale] = $d;
    $h = '<div class="chart" style="--cols:' . count($dates) . '">'
       . '<div class="chart__axis tnum" aria-hidden="true"><span>' . num($scale) . '</span><span>' . num($scale / 2) . '</span><span>0</span></div>'
       . '<div class="chart__plot">';
    foreach ($dates as $dt) {
        $col = $cells[$dt] ?? [];
        $t = array_sum($col);
        $parts = [];
        foreach ($series as $s) if (!empty($col[$s['id']])) $parts[] = chart_name($s['nama']) . ' ' . num($col[$s['id']]);
        $h .= '<a class="chart__col" href="' . e($d['links'][$dt] ?? admin_url('input', ['tanggal' => $dt])) . '" title="' . e(($d['titles'][$dt] ?? tanggal($dt)) . ': ' . num($t) . ' orang' . ($parts ? ' (' . implode(', ', $parts) . ')' : '')) . '">'
            . '<span class="chart__bar" style="height:' . round($t / $scale * 100, 2) . '%">'
            . '<span class="chart__total tnum">' . num($t) . '</span>';
        foreach (array_reverse($series, true) as $i => $s) {
            if (empty($col[$s['id']])) continue;
            $v = $col[$s['id']];
            // angka tiap kegiatan di dalam potongannya, hanya bila potongan cukup tinggi untuk dibaca
            $h .= '<span class="seg s' . ($i % 6) . '" style="flex:' . $v . '">'
                . ($v / $scale >= 0.07 ? '<span class="seg__v tnum" aria-hidden="true">' . num($v) . '</span>' : '')
                . '</span>';
        }
        $h .= '</span><span class="chart__x label">' . e($d['labels'][$dt] ?? short_date($dt)) . '</span></a>';
    }
    return $h . '</div></div>';
}

/** Daftar kelompok (kategori) kegiatan, urut seperti daftar kegiatan */
function kelompok_list(): array
{
    return db()->query('SELECT kelompok FROM kegiatan GROUP BY kelompok ORDER BY MIN(urutan), kelompok')->fetchAll(PDO::FETCH_COLUMN);
}

/**
 * Filter halaman riwayat & ekspor: ?bulan=YYYY-MM (atau 'semua'), ?kelompok=NAMA (kategori)
 * & ?kegiatan=ID. Kegiatan yang bukan anggota kategori terpilih diabaikan.
 */
function riwayat_filter(): array
{
    $bulan = is_string($_GET['bulan'] ?? null) ? $_GET['bulan'] : date('Y-m');
    if ($bulan !== 'semua' && !valid_month($bulan)) $bulan = date('Y-m');
    $kel = is_string($_GET['kelompok'] ?? null) ? trim($_GET['kelompok']) : '';
    if ($kel !== '' && !in_array($kel, kelompok_list(), true)) $kel = '';
    $kid = (int) ($_GET['kegiatan'] ?? 0);
    if ($kid && $kel !== '') {
        $st = db()->prepare('SELECT COUNT(*) FROM kegiatan WHERE id = ? AND kelompok = ?');
        $st->execute([$kid, $kel]);
        if (!(int) $st->fetchColumn()) $kid = 0;
    }
    $w = [];
    $a = [];
    if ($bulan !== 'semua') { $w[] = 'substr(p.tanggal, 1, 7) = ?'; $a[] = $bulan; }
    if ($kel !== '') { $w[] = 'k.kelompok = ?'; $a[] = $kel; }
    if ($kid) { $w[] = 'p.kegiatan_id = ?'; $a[] = $kid; }
    return [$w ? 'WHERE ' . implode(' AND ', $w) : '', $a, $bulan === 'semua' ? '' : $bulan, $kid, $kel];
}

/** Grafik garis kecil (inline SVG) dari deret angka, untuk tabel kegiatan */
function sparkline(array $vals): string
{
    $n = count($vals);
    if ($n < 2) return '<span class="spark spark--none label mute">' . ($n ? num((int) $vals[0]) : '–') . '</span>';
    $max = max(1, max($vals));
    $pts = [];
    foreach (array_values($vals) as $i => $v) {
        $pts[] = round($i / ($n - 1) * 96 + 2, 1) . ',' . round(22 - $v / $max * 20, 1);
    }
    $last = end($pts);
    [$lx, $ly] = explode(',', $last);
    return '<svg class="spark" viewBox="0 0 100 24" preserveAspectRatio="none" role="img" aria-label="Tren ' . $n . ' data terakhir: ' . e(implode(', ', array_map('num', $vals))) . '">'
        . '<polyline points="' . implode(' ', $pts) . '" vector-effect="non-scaling-stroke"/>'
        . '<circle cx="' . $lx . '" cy="' . $ly . '" r="1.8"/></svg>';
}

/* ================================================================== */
/* Kerangka tampilan                                                   */
/* ================================================================== */
function admin_head(string $title): void
{
    ?>
<!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="robots" content="noindex">
  <title><?= e($title) ?></title>
  <link rel="icon" type="image/svg+xml" href="<?= e(url('assets/img/favicon.svg')) ?>">
  <!-- Aplikasi "Presensi GKI" (terpisah dari aplikasi situs): dipasang dari halaman ini, langsung membuka dashboard -->
  <link rel="manifest" href="<?= e(url('presensi.webmanifest')) ?>">
  <meta name="theme-color" content="#15120f">
  <link rel="apple-touch-icon" href="<?= e(url('assets/img/icons/apple-touch-icon.png')) ?>">
  <meta name="apple-mobile-web-app-capable" content="yes">
  <meta name="mobile-web-app-capable" content="yes">
  <meta name="apple-mobile-web-app-title" content="Presensi GKI">
  <meta name="apple-mobile-web-app-status-bar-style" content="black">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Newsreader:ital,opsz,wght@0,6..72,200..700;1,6..72,200..700&family=IBM+Plex+Mono:wght@400;500&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="<?= e(asset('assets/css/admin.css')) ?>">
  <script src="<?= e(asset('assets/js/admin.js')) ?>" defer></script>
</head>
<?php
}

function flash_html(): string
{
    $f = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    if (!$f) return '';
    [$type, $msg] = $f;
    return '<div class="alert alert--' . e($type) . '" role="status">' . icon($type === 'ok' ? 'check' : 'close') . '<span>' . e($msg) . '</span></div>';
}

function brand(): string
{
    return '<a href="' . e(url()) . '" class="brand"><span class="logo" aria-hidden="true"></span><span>GKI <i>Kemang Pratama</i></span></a>';
}

function auth_page(string $title, callable $body): void
{
    admin_head($title . ' · Admin GKI Kemang Pratama');
    ?>
<body class="auth">
  <main class="auth__card">
    <?= brand() ?>
    <p class="label mute">GKI Kemang Pratama</p>
    <?= flash_html() ?>
    <?php $body(); ?>
  </main>
</body>
</html>
<?php
}

function admin_page(string $title, string $active, callable $body, string $actions = ''): void
{
    global $user, $isPic;
    $nav = [
        'ringkasan' => ['Ringkasan', 'chart'],
        'input'     => ['Input<span class="side__more"> presensi</span>', 'plus'],
        'riwayat'   => ['Riwayat', 'list'],
        'kegiatan'  => ['Kegiatan', 'tag'],
        'warta'     => ['Warta', 'file'],
        'artikel'   => ['Artikel', 'list'],
        'drive'     => ['Google Drive', 'cloud'],
        'akun'      => ['Akun', 'key'],
    ];
    if ($isPic) $nav = array_intersect_key($nav, array_flip(PIC_PAGES));
    admin_head(html_entity_decode(strip_tags($title), ENT_QUOTES, 'UTF-8') . ' · Admin Presensi');
    ?>
<body class="admin">
  <aside class="side">
    <div class="side__brand"><?= brand() ?><p class="label">Presensi jemaat</p></div>
    <nav class="side__nav" aria-label="Menu admin">
      <?php foreach ($nav as $k => [$label, $ic]): ?>
        <a href="<?= e(admin_url($k === 'ringkasan' ? '' : $k)) ?>" class="label<?= $active === $k ? ' is-active' : '' ?>"<?= $active === $k ? ' aria-current="page"' : '' ?>><?= icon($ic) ?><?= $label /* teks tetap, bukan masukan pengguna */ ?></a>
      <?php endforeach; ?>
    </nav>
    <div class="side__foot">
      <a href="<?= e(url()) ?>" class="label"><?= icon('home') ?>Lihat situs</a>
      <form method="post" action="<?= e(admin_url()) ?>">
        <?= token_field() ?><input type="hidden" name="aksi" value="logout">
        <button type="submit" class="label"><?= icon('logout') ?>Keluar <span class="side__user">· <?= e($user['username']) ?></span></button>
      </form>
    </div>
  </aside>
  <main class="panel">
    <header class="panel__head">
      <div>
        <p class="kicker"><span></span><?= $isPic ? 'PIC presensi' : 'Admin presensi' ?></p>
        <h1 class="panel__title"><?= $title ?></h1>
      </div>
      <?php if ($actions): ?><div class="panel__actions"><?= $actions ?></div><?php endif; ?>
    </header>
    <?= flash_html() ?>
    <?php $body(); ?>
  </main>
</body>
</html>
<?php
}

/* ================================================================== */
/* Database belum bisa dipakai                                         */
/* ================================================================== */
try {
    $pdo = db();
} catch (Throwable $err) {
    error_log('Dashboard presensi: ' . $err->getMessage());
    http_response_code(503);
    $configured = database_url() !== '';
    // Hanya pesan buatan sendiri yang ditampilkan; pesan PDO bisa memuat nama host/pengguna
    $reason = $err instanceof RuntimeException && !$err instanceof PDOException ? $err->getMessage() : '';
    auth_page('Belum tersedia', function () use ($configured, $reason) {
        ?>
        <?php if ($configured): ?>
          <h1 class="auth__title">Tidak bisa terhubung ke database.</h1>
          <p class="mute">Periksa <code>DATABASE_URL</code> dan pastikan project Supabase aktif (project gratis dijeda bila lama tidak dipakai; aktifkan lagi lewat tombol <b>Restore</b> di dashboard Supabase).<?= $reason ? ' ' . e($reason) : '' ?></p>
        <?php else: ?>
          <h1 class="auth__title">Dashboard belum terhubung ke database.</h1>
          <p class="mute">Server ini tidak bisa menyimpan berkas (misalnya Vercel), jadi data presensi perlu disimpan di database seperti Supabase. Isi Environment Variable <code>DATABASE_URL</code>, lalu deploy ulang. Panduannya ada di README.</p>
        <?php endif; ?>
        <a href="<?= e(url()) ?>" class="btn btn--outline">Kembali ke situs</a>
        <?php
    });
    exit;
}

/* ================================================================== */
/* Sesi login (disimpan di database, lihat DbSession di inc/db.php)    */
/* ================================================================== */
ini_set('session.use_strict_mode', '1');
ini_set('session.gc_maxlifetime', (string) SESSION_INGAT);
ini_set('session.gc_probability', '1');
ini_set('session.gc_divisor', '100');
session_name('gki_admin');
session_set_cookie_params(['lifetime' => 0, 'path' => '/', 'httponly' => true, 'samesite' => 'Lax', 'secure' => is_https()]);
session_set_save_handler(new DbSession($pdo, SESSION_INGAT), true); // batas 2 jam untuk sesi biasa dicek di bawah
session_start();

/** Kirim ulang cookie sesi: bertahan SESSION_INGAT bila "Ingat saya", atau hilang saat browser ditutup */
function sesi_cookie(): void
{
    $ingat = !empty($_SESSION['ingat']);
    setcookie(session_name(), session_id(), [
        'expires' => $ingat ? time() + SESSION_INGAT : 0,
        'path' => '/', 'httponly' => true, 'samesite' => 'Lax', 'secure' => is_https(),
    ]);
}
if (!empty($_SESSION['uid'])) {
    $diam = time() - (int) ($_SESSION['aktif'] ?? 0);
    if (empty($_SESSION['ingat']) && $diam > SESSION_TTL) { // sesi biasa: keluar setelah 2 jam tidak aktif
        $_SESSION = [];
        session_regenerate_id(true);
    } else {
        $_SESSION['aktif'] = time();
        if (!empty($_SESSION['ingat']) && $diam > 86400) sesi_cookie(); // perpanjang 30 hari, paling sering sehari sekali
    }
}

/* ================================================================== */
/* Aksi (POST)                                                         */
/* ================================================================== */
$hasUsers = (int) $pdo->query('SELECT COUNT(*) FROM users')->fetchColumn() > 0;
$user = me();
// Akun PIC (petugas) hanya boleh menginput presensi dan mengganti kata sandinya sendiri.
// Batasan ini dicek di server untuk setiap halaman dan aksi, bukan hanya menyembunyikan menu.
$isPic = $user && ($user['role'] ?? 'admin') === 'pic';
const PIC_PAGES = ['input', 'akun'];
const PIC_ACTIONS = ['logout', 'simpan', 'password'];
const ROLES = ['admin' => 'Admin', 'pic' => 'PIC presensi'];
$p = is_string($_GET['p'] ?? null) ? $_GET['p'] : 'ringkasan';

/* Kembali dari halaman persetujuan Google (menyambungkan Google Drive): /admin?code=…&state=… */
if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['state']) && (isset($_GET['code']) || isset($_GET['error']))) {
    $harap = (string) ($_SESSION['gd_state'] ?? '');
    unset($_SESSION['gd_state']);
    if (!$user || $isPic || $harap === '' || !hash_equals($harap, (string) $_GET['state'])) {
        flash('Sambungan Google Drive dibatalkan (sesi tidak cocok). Coba lagi.', 'err');
    } elseif (isset($_GET['error'])) {
        flash('Izin Google Drive tidak diberikan.', 'err');
    } else {
        $galat = gd_tukar_kode((string) $_GET['code']);
        $d = gd_data();
        if ($galat === null && !empty($d['folder'])) {
            $f = gd_cek_folder((string) $d['folder']);
            if (is_array($f)) { $d = gd_data(); $d['folder_nama'] = $f[0]; gd_simpan($d); }
            else $galat = 'Akun tersambung, tetapi: ' . $f;
        }
        flash($galat ?? 'Google Drive tersambung. Tombol Unggah lampiran warta kini menyimpan ke folder itu.', $galat ? 'err' : 'ok');
    }
    redirect(admin_url('drive'));
}

$mediaMentah = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_GET['aksi'] ?? '') === 'media_unggah'
    && str_starts_with((string) ($_SERVER['CONTENT_TYPE'] ?? ''), 'application/octet-stream')) {
    // unggahan editor: isi berkas dikirim mentah (tanpa base64 yang membengkak 33%), token lewat header
    $_POST = ['aksi' => 'media_unggah', 'csrf' => (string) ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? ''), 'nama' => is_string($_GET['nama'] ?? null) ? $_GET['nama'] : ''];
    $mediaMentah = (string) file_get_contents('php://input');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $aksi = post('aksi');
    $back = post('kembali');
    $back = str_starts_with($back, url('admin')) ? $back : admin_url();

    if (!token_ok()) {
        flash('Sesi formulir kedaluwarsa. Silakan coba lagi.', 'err');
        redirect($back);
    }

    /* ---------- Tanpa login: pemasangan & masuk ---------- */
    if (!$user) {
        if ($aksi === 'setup' && !$hasUsers) {
            $ip = client_ip();
            if (too_many_attempts($pdo, $ip)) {
                flash('Terlalu banyak percobaan. Coba lagi dalam 15 menit.', 'err');
                redirect(admin_url());
            }
            $code = setup_code();
            if ($code === '' || !hash_equals($code, strtoupper(post('kode')))) {
                record_attempt($pdo, $ip);
                flash($code === '' ? 'Kode pemasangan belum diatur di server.' : 'Kode pemasangan salah.', 'err');
                redirect(admin_url());
            }
            $u = post('username');
            $pw = $_POST['password'] ?? '';
            $err = match (true) {
                !preg_match('/^[a-zA-Z0-9._-]{3,40}$/', $u) => 'Nama pengguna 3–40 karakter (huruf, angka, titik, garis).',
                !is_string($pw) || strlen($pw) < 8 => 'Kata sandi minimal 8 karakter.',
                $pw !== ($_POST['password2'] ?? '') => 'Konfirmasi kata sandi tidak sama.',
                default => '',
            };
            if ($err) {
                flash($err, 'err');
                redirect(admin_url());
            }
            $hash = password_hash($pw, PASSWORD_DEFAULT);
            $pdo->prepare('INSERT INTO users (username, password_hash, created_at) VALUES (?, ?, ?)')
                ->execute([$u, $hash, db_now()]);
            if (setup_source() === 'file') @unlink(SETUP_FILE);
            session_regenerate_id(true);
            $_SESSION['uid'] = user_id_by_name($pdo, $u);
            $_SESSION['sandi'] = sidik_sandi($hash);
            $_SESSION['aktif'] = time();
            flash('Akun admin dibuat. Selamat datang!');
            redirect(admin_url());
        }

        if ($aksi === 'login' && $hasUsers) {
            $ip = client_ip();
            if (too_many_attempts($pdo, $ip)) {
                flash('Terlalu banyak percobaan. Coba lagi dalam 15 menit.', 'err');
                redirect(admin_url());
            }
            $st = $pdo->prepare('SELECT * FROM users WHERE lower(username) = lower(?)');
            $st->execute([post('username')]);
            $row = $st->fetch();
            $pw = $_POST['password'] ?? '';
            if (!$row || !is_string($pw) || !password_verify($pw, $row['password_hash'])) {
                record_attempt($pdo, $ip);
                flash('Nama pengguna atau kata sandi salah.', 'err');
                redirect(admin_url());
            }
            $pdo->prepare('DELETE FROM login_attempts WHERE ip = ?')->execute([$ip]);
            session_regenerate_id(true);
            $_SESSION['uid'] = (int) $row['id'];
            $_SESSION['sandi'] = sidik_sandi($row['password_hash']);
            $_SESSION['aktif'] = time();
            $_SESSION['ingat'] = post('ingat') === '1';
            sesi_cookie();
            redirect(admin_url());
        }

        redirect(admin_url());
    }

    /* ---------- Sudah login ---------- */
    if ($isPic && !in_array($aksi, PIC_ACTIONS, true)) {
        flash('Akun PIC hanya bisa menginput presensi.', 'err');
        redirect(admin_url('input'));
    }
    switch ($aksi) {
        case 'logout':
            $_SESSION = [];
            session_destroy();
            setcookie(session_name(), '', ['expires' => time() - 3600, 'path' => '/', 'httponly' => true, 'samesite' => 'Lax', 'secure' => is_https()]);
            redirect(admin_url());

        case 'simpan': // simpan presensi satu tanggal untuk banyak kegiatan
            $tgl = post('tanggal');
            if (!valid_date($tgl)) {
                flash('Tanggal tidak valid (tidak boleh di masa depan).', 'err');
                redirect(admin_url('input'));
            }
            $namaKeg = array_column(kegiatan_all(), 'nama', 'id');
            $ids = array_map('intval', array_keys($namaKeg));
            $awal = is_array($_POST['awal'] ?? null) ? $_POST['awal'] : []; // penanda isi saat formulir dibuka
            // rincian[id][peran][0|1] = pria|wanita
            $rincian = is_array($_POST['rincian'] ?? null) ? $_POST['rincian'] : [];
            $catatan = is_array($_POST['catatan'] ?? null) ? $_POST['catatan'] : [];
            $legacy = is_array($_POST['lama'] ?? null) ? array_map('intval', array_keys($_POST['lama'])) : [];
            $saved = $removed = 0;
            $bad = $bentrok = $catatanSaja = [];
            $up = $pdo->prepare("INSERT INTO presensi (tanggal, kegiatan_id, jumlah, catatan, dicatat_oleh, updated_at, rincian)
                                 VALUES (?, ?, ?, ?, ?, ?, ?)
                                 ON CONFLICT (tanggal, kegiatan_id) DO UPDATE SET
                                   jumlah = excluded.jumlah, catatan = excluded.catatan, rincian = excluded.rincian,
                                   dicatat_oleh = excluded.dicatat_oleh, updated_at = excluded.updated_at");
            $del = $pdo->prepare('DELETE FROM presensi WHERE tanggal = ? AND kegiatan_id = ?');
            $pdo->beginTransaction();
            if (db_is_pg($pdo)) { // simpanan lain untuk tanggal yang sama menunggu giliran
                $pdo->prepare('SELECT pg_advisory_xact_lock(471103, ?)')->execute([(int) str_replace('-', '', $tgl)]);
            }
            $st = $pdo->prepare('SELECT kegiatan_id, jumlah, catatan, rincian, dicatat_oleh FROM presensi WHERE tanggal = ?');
            $st->execute([$tgl]);
            $kini = [];
            foreach ($st as $r) $kini[(int) $r['kegiatan_id']] = $r;
            foreach ($rincian as $id => $peran) {
                $id = (int) $id;
                if (!in_array($id, $ids, true) || !is_array($peran)) continue;
                $note = is_string($catatan[$id] ?? null) ? utf8_substr(trim($catatan[$id]), 0, 200) : '';
                $data = [];
                $filled = false;
                $ok = true;
                foreach (PERAN as $key => $_) {
                    $pair = [0, 0];
                    foreach ([0, 1] as $g) {
                        $v = $peran[$key][$g] ?? '';
                        $v = is_string($v) ? trim(str_replace('.', '', $v)) : '';
                        if ($v === '') continue;
                        if (!ctype_digit($v) || (int) $v > MAX_JUMLAH) { $ok = false; continue; }
                        $pair[$g] = (int) $v;
                        $filled = true;
                    }
                    if ($pair[0] || $pair[1]) $data[$key] = $pair;
                }
                if (!$ok) { $bad[] = $id; continue; }
                $total = array_sum(array_map('array_sum', $data));
                if ($total > MAX_JUMLAH) { $bad[] = $id; continue; }
                $dibuka = is_string($awal[$id] ?? null) ? $awal[$id] : '';
                $baru = $filled ? presensi_sidik($total, $data, $note) : '';
                // data lama (hanya total) dibiarkan bila rinciannya tidak diisi
                if (!$filled && in_array($id, $legacy, true)) continue;
                if (!$filled && $note !== '') $catatanSaja[] = $namaKeg[$id];
                if ($baru === $dibuka) continue; // tidak diubah di formulir ini: jangan sentuh simpanan petugas lain
                $sekarang = presensi_sidik_baris($kini[$id] ?? null);
                if ($sekarang === $baru) continue; // petugas lain sudah menyimpan isi yang sama
                if ($sekarang !== $dibuka) { // sudah diubah petugas lain sejak formulir ini dibuka
                    $k = $kini[$id] ?? null;
                    $bentrok[] = $namaKeg[$id] . ' (' . ($k ? 'tersimpan ' . num((int) $k['jumlah']) . ' oleh ' . $k['dicatat_oleh'] : 'sudah dihapus')
                        . '; isian Anda ' . ($filled ? num($total) : 'kosong') . ')';
                    continue;
                }
                if (!$filled) { // semua angka dikosongkan = hapus
                    $del->execute([$tgl, $id]);
                    $removed += $del->rowCount();
                    continue;
                }
                $up->execute([$tgl, $id, $total, $note, $user['username'], db_now(), json_encode($data ?: new stdClass())]);
                $saved++;
            }
            $pdo->commit();
            $pesan = [];
            if ($saved || $removed) $pesan[] = 'Presensi ' . tanggal($tgl, false, true) . ' tersimpan: ' . $saved . ' kegiatan' . ($removed ? ", $removed dihapus" : '') . '.';
            if ($bentrok) $pesan[] = 'Belum disimpan karena baru saja diubah petugas lain: ' . implode(', ', $bentrok) . '. Periksa angkanya di bawah, lalu ubah lagi bila perlu.';
            if ($bad) $pesan[] = 'Sebagian angka tidak valid dan dilewati. Isi dengan bilangan bulat 0–' . num(MAX_JUMLAH) . '.';
            if ($catatanSaja) $pesan[] = 'Catatan tanpa angka kehadiran tidak disimpan: ' . implode(', ', $catatanSaja) . '. Isi juga angkanya (0 bila memang tidak ada yang hadir).';
            flash($pesan ? implode(' ', $pesan) : 'Tidak ada perubahan untuk disimpan.', $bentrok || $bad || $catatanSaja || !$pesan ? 'err' : 'ok');
            redirect(admin_url('input', ['tanggal' => $tgl]));

        case 'hapus':
            $pdo->prepare('DELETE FROM presensi WHERE id = ?')->execute([(int) post('id')]);
            flash('Data presensi dihapus.');
            redirect($back);

        case 'kegiatan_tambah':
            $nama = utf8_substr(post('nama'), 0, 80);
            $kel = utf8_substr(post('kelompok'), 0, 60);
            if ($nama === '' || $kel === '') {
                flash('Isi nama kegiatan dan kelompoknya.', 'err');
                redirect(admin_url('kegiatan'));
            }
            $max = (int) $pdo->query('SELECT COALESCE(MAX(urutan), 0) FROM kegiatan')->fetchColumn();
            $pdo->prepare('INSERT INTO kegiatan (nama, kelompok, urutan, aktif) VALUES (?, ?, ?, 1)')->execute([$nama, $kel, $max + 1]);
            flash("Kegiatan \"$nama\" ditambahkan.");
            redirect(admin_url('kegiatan'));

        case 'kegiatan_ubah':
            $nama = utf8_substr(post('nama'), 0, 80);
            $kel = utf8_substr(post('kelompok'), 0, 60);
            if ($nama === '' || $kel === '') {
                flash('Nama dan kelompok tidak boleh kosong.', 'err');
                redirect(admin_url('kegiatan'));
            }
            $pdo->prepare('UPDATE kegiatan SET nama = ?, kelompok = ?, aktif = ? WHERE id = ?')
                ->execute([$nama, $kel, post('aktif') === '1' ? 1 : 0, (int) post('id')]);
            flash("Kegiatan \"$nama\" diperbarui.");
            redirect(admin_url('kegiatan'));

        case 'kegiatan_geser': // pindah satu posisi ke atas/bawah; urutan ditulis ulang 1..n
            $id = (int) post('id');
            $ids = array_map('intval', array_column(kegiatan_all(), 'id'));
            $i = array_search($id, $ids, true);
            $j = $i === false ? false : $i + (post('arah') === 'naik' ? -1 : 1);
            if ($i !== false && isset($ids[$j])) {
                [$ids[$i], $ids[$j]] = [$ids[$j], $ids[$i]];
                $upd = $pdo->prepare('UPDATE kegiatan SET urutan = ? WHERE id = ?');
                $pdo->beginTransaction();
                foreach ($ids as $n => $kid) $upd->execute([$n + 1, $kid]);
                $pdo->commit();
            }
            redirect(admin_url('kegiatan') . '#k' . $id);

        case 'kegiatan_hapus':
            $id = (int) post('id');
            $st = $pdo->prepare('SELECT COUNT(*) FROM presensi WHERE kegiatan_id = ?');
            $st->execute([$id]);
            if ((int) $st->fetchColumn() > 0) {
                flash('Kegiatan ini sudah punya data presensi. Nonaktifkan saja agar riwayatnya tetap ada.', 'err');
            } else {
                $pdo->prepare('DELETE FROM kegiatan WHERE id = ?')->execute([$id]);
                flash('Kegiatan dihapus.');
            }
            redirect(admin_url('kegiatan'));

        case 'warta_simpan': // tambah (id kosong) atau ubah warta
            $wid = (int) post('id');
            $judul = utf8_substr(post('judul'), 0, 150);
            $tgl = post('tanggal');
            $pdf = post('file_pdf');
            $terbit = post('terbit');
            $isi = konten_bersih(is_string($_POST['isi'] ?? null) ? $_POST['isi'] : '');
            $err = [];
            if ($judul === '') $err[] = 'Judul warta wajib diisi.';
            if (!valid_warta_date($tgl)) $err[] = 'Tanggal tidak valid (paling jauh 60 hari ke depan).';
            if (!valid_tanggal_opsional($terbit)) $err[] = 'Tanggal "Tampil mulai" tidak valid (paling jauh 60 hari ke depan).';
            if (!valid_lampiran($pdf)) $err[] = 'Lampiran harus berkas unggahan atau alamat lengkap yang diawali https://';
            if ($isi === '' && $pdf === '') $err[] = 'Tulis isi warta atau lampirkan PDF.';
            if ($err) {
                $_SESSION['warta_form'] = ['id' => $wid, 'judul' => $judul, 'tanggal' => $tgl, 'file_pdf' => $pdf, 'isi' => $isi, 'terbit' => $terbit];
                flash(implode(' ', $err), 'err');
                redirect(admin_url('warta', $wid ? ['ubah' => $wid] : []));
            }
            if ($wid) {
                $pdo->prepare('UPDATE warta SET tanggal = ?, judul = ?, file_pdf = ?, isi = ?, terbit = ?, dibuat_oleh = ?, updated_at = ? WHERE id = ?')
                    ->execute([$tgl, $judul, $pdf, $isi, $terbit, $user['username'], db_now(), $wid]);
                flash('Warta "' . $judul . '" diperbarui.');
            } else {
                $pdo->prepare('INSERT INTO warta (tanggal, judul, file_pdf, isi, terbit, dibuat_oleh, updated_at) VALUES (?, ?, ?, ?, ?, ?, ?)')
                    ->execute([$tgl, $judul, $pdf, $isi, $terbit, $user['username'], db_now()]);
                flash('Warta "' . $judul . '" ditambahkan.' . ($terbit > today() ? ' Tampil di situs mulai ' . tanggal($terbit) . '.' : ''));
            }
            redirect(admin_url('warta'));

        case 'warta_hapus':
            $pdo->prepare('DELETE FROM warta WHERE id = ?')->execute([(int) post('id')]);
            flash('Warta dihapus.');
            redirect(admin_url('warta'));

        case 'artikel_simpan': // tambah (id kosong) atau ubah artikel
            $aid = (int) post('id');
            $judul = utf8_substr(post('judul'), 0, 150);
            $kat = post('kategori');
            $url = post('tautan');
            $penulis = utf8_substr(post('penulis'), 0, 80);
            $tgl = post('tanggal');
            $gambar = post('gambar');
            $terbit = post('terbit');
            $isi = konten_bersih(is_string($_POST['isi'] ?? null) ? $_POST['isi'] : '');
            $err = [];
            if ($judul === '') $err[] = 'Judul artikel wajib diisi.';
            if (!in_array($kat, ARTIKEL_KATEGORI, true)) $err[] = 'Pilih kategori artikel.';
            if ($url !== '' && !valid_pdf_url($url)) $err[] = 'Tautan luar harus alamat lengkap yang diawali https://';
            if ($isi === '' && $url === '') $err[] = 'Tulis isi artikel (atau isi tautan ke tulisan di situs lain).';
            if (!valid_tanggal_opsional($tgl)) $err[] = 'Tanggal tidak valid.';
            if (!valid_tanggal_opsional($terbit)) $err[] = 'Tanggal "Tampil mulai" tidak valid (paling jauh 60 hari ke depan).';
            if ($gambar !== '' && !konten_url_aman($gambar, true)) $err[] = 'Gambar sampul tidak valid.';
            if ($err) {
                $_SESSION['artikel_form'] = ['id' => $aid, 'judul' => $judul, 'kategori' => $kat, 'tautan' => $url, 'penulis' => $penulis, 'tanggal' => $tgl, 'gambar' => $gambar, 'isi' => $isi, 'terbit' => $terbit];
                flash(implode(' ', $err), 'err');
                redirect(admin_url('artikel', $aid ? ['ubah' => $aid] : []));
            }
            if ($aid) {
                $pdo->prepare('UPDATE artikel SET kategori = ?, judul = ?, tautan = ?, penulis = ?, tanggal = ?, gambar = ?, isi = ?, terbit = ?, dibuat_oleh = ?, updated_at = ? WHERE id = ?')
                    ->execute([$kat, $judul, $url, $penulis, $tgl, $gambar, $isi, $terbit, $user['username'], db_now(), $aid]);
                flash('Artikel "' . $judul . '" diperbarui.');
            } else { // artikel baru tampil paling atas
                $min = (int) $pdo->query('SELECT COALESCE(MIN(urutan), 0) FROM artikel')->fetchColumn();
                $pdo->prepare('INSERT INTO artikel (kategori, judul, tautan, penulis, tanggal, gambar, isi, terbit, urutan, dibuat_oleh, updated_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)')
                    ->execute([$kat, $judul, $url, $penulis, $tgl, $gambar, $isi, $terbit, $min - 1, $user['username'], db_now()]);
                flash('Artikel "' . $judul . '" ditambahkan di urutan teratas.' . ($terbit > today() ? ' Tampil di situs mulai ' . tanggal($terbit) . '.' : ''));
            }
            redirect(admin_url('artikel'));

        case 'gd_simpan': // kredensial aplikasi Google + folder tujuan
            $d = gd_data();
            $folder = gd_folder_id(post('folder'));
            if ($folder === '') { flash('Tautan folder Google Drive tidak dikenali.', 'err'); redirect(admin_url('drive')); }
            $cid = post('client_id');
            $sec = post('client_secret');
            if ($cid !== '' && !preg_match('/^[0-9]+-[a-z0-9]+\.apps\.googleusercontent\.com$/i', $cid)) {
                flash('Client ID tidak dikenali (biasanya diakhiri .apps.googleusercontent.com).', 'err'); redirect(admin_url('drive'));
            }
            if ($cid !== '' && $cid !== ($d['client_id'] ?? '')) { unset($d['refresh'], $d['akses'], $d['akses_sampai'], $d['email']); }
            if ($cid !== '') $d['client_id'] = $cid;
            if ($sec !== '') $d['client_secret'] = $sec;
            $d['folder'] = $folder;
            $d['folder_nama'] = '';
            gd_simpan($d);
            if (!empty($d['refresh'])) {
                $f = gd_cek_folder($folder);
                if (is_array($f)) { $d = gd_data(); $d['folder_nama'] = $f[0]; gd_simpan($d); flash('Tersimpan. Folder tujuan: ' . $f[0] . '.'); }
                else flash($f, 'err');
            } else {
                flash('Tersimpan. Sekarang klik Sambungkan dengan Google.');
            }
            redirect(admin_url('drive'));

        case 'gd_sambung': // ke halaman persetujuan Google
            $d = gd_data();
            if (empty($d['client_id']) || empty($d['client_secret']) || empty($d['folder'])) {
                flash('Isi Client ID, Client Secret, dan folder terlebih dahulu.', 'err'); redirect(admin_url('drive'));
            }
            $_SESSION['gd_state'] = bin2hex(random_bytes(16));
            header('Location: ' . gd_url_izin($_SESSION['gd_state']), true, 303);
            exit;

        case 'gd_putus':
            $d = gd_data();
            unset($d['refresh'], $d['akses'], $d['akses_sampai'], $d['email']);
            gd_simpan($d);
            flash('Google Drive diputuskan. Lampiran kembali disimpan di situs (maks. 4 MB).');
            redirect(admin_url('drive'));

        case 'gd_mulai': // JSON: buat sesi unggah Drive untuk browser
        case 'gd_selesai': // JSON: berkas sudah terunggah, buka aksesnya
            $h = $aksi === 'gd_mulai' ? gd_mulai_unggah(post('nama'), post('mime'), (int) post('ukuran')) : gd_selesai(post('id'));
            header('Content-Type: application/json; charset=utf-8');
            header('Cache-Control: no-store');
            echo json_encode(is_array($h) ? ['ok' => true] + $h : ['ok' => false, 'pesan' => $h], JSON_UNESCAPED_SLASHES);
            exit;

        case 'media_unggah': // dari editor (fetch): isi berkas mentah, atau data base64 (cara lama); jawaban JSON
            if ($mediaMentah !== null) {
                $bytes = $mediaMentah;
            } else {
                $raw = is_string($_POST['data'] ?? null) ? $_POST['data'] : '';
                $bytes = base64_decode((string) preg_replace('#^data:[^,]*,#', '', $raw), true);
            }
            $hasil = $bytes === false ? 'Berkas rusak.' : media_simpan($pdo, $bytes, post('nama'), $user['username']);
            header('Content-Type: application/json; charset=utf-8');
            header('Cache-Control: no-store');
            echo json_encode(is_array($hasil) ? ['ok' => true, 'id' => $hasil[0], 'url' => $hasil[1], 'mime' => $hasil[2]] : ['ok' => false, 'pesan' => $hasil]);
            exit;

        case 'artikel_geser': // pindah satu posisi ke atas/bawah; urutan ditulis ulang 1..n
            $id = (int) post('id');
            $ids = array_map('intval', array_column(artikel_semua(), 'id'));
            $i = array_search($id, $ids, true);
            $j = $i === false ? false : $i + (post('arah') === 'naik' ? -1 : 1);
            if ($i !== false && isset($ids[$j])) {
                [$ids[$i], $ids[$j]] = [$ids[$j], $ids[$i]];
                $upd = $pdo->prepare('UPDATE artikel SET urutan = ? WHERE id = ?');
                $pdo->beginTransaction();
                foreach ($ids as $n => $aid) $upd->execute([$n + 1, $aid]);
                $pdo->commit();
            }
            redirect(admin_url('artikel') . '#a' . $id);

        case 'artikel_hapus':
            $pdo->prepare('DELETE FROM artikel WHERE id = ?')->execute([(int) post('id')]);
            flash('Artikel dihapus.');
            redirect(admin_url('artikel'));

        case 'password':
            $st = $pdo->prepare('SELECT password_hash FROM users WHERE id = ?');
            $st->execute([$user['id']]);
            $pw = $_POST['baru'] ?? '';
            $err = match (true) {
                !password_verify((string) ($_POST['lama'] ?? ''), (string) $st->fetchColumn()) => 'Kata sandi lama salah.',
                !is_string($pw) || strlen($pw) < 8 => 'Kata sandi baru minimal 8 karakter.',
                $pw !== ($_POST['baru2'] ?? '') => 'Konfirmasi kata sandi tidak sama.',
                default => '',
            };
            if ($err) {
                flash($err, 'err');
            } else {
                $hash = password_hash($pw, PASSWORD_DEFAULT);
                $pdo->prepare('UPDATE users SET password_hash = ? WHERE id = ?')->execute([$hash, $user['id']]);
                session_regenerate_id(true);
                $_SESSION['sandi'] = sidik_sandi($hash);
                sesi_cookie(); // tetap ingat perangkat ini dengan ID sesi baru
                flash('Kata sandi diganti. Perangkat lain yang masuk dengan akun ini otomatis keluar.');
            }
            redirect(admin_url('akun'));

        case 'user_tambah':
            $u = post('username');
            $pw = $_POST['password'] ?? '';
            $role = post('role');
            $err = match (true) {
                !preg_match('/^[a-zA-Z0-9._-]{3,40}$/', $u) => 'Nama pengguna 3–40 karakter (huruf, angka, titik, garis).',
                !isset(ROLES[$role]) => 'Pilih peran akun.',
                user_id_by_name($pdo, $u) !== null => 'Nama pengguna sudah dipakai.',
                !is_string($pw) || strlen($pw) < 8 => 'Kata sandi minimal 8 karakter.',
                default => '',
            };
            if ($err) {
                flash($err, 'err');
            } else {
                $pdo->prepare('INSERT INTO users (username, password_hash, created_at, role) VALUES (?, ?, ?, ?)')
                    ->execute([$u, password_hash($pw, PASSWORD_DEFAULT), db_now(), $role]);
                flash(ROLES[$role] . " \"$u\" ditambahkan.");
            }
            redirect(admin_url('akun'));

        case 'user_hapus':
            $id = (int) post('id');
            if ($id === (int) $user['id']) {
                flash('Tidak bisa menghapus akun yang sedang dipakai.', 'err');
            } else {
                $pdo->prepare('DELETE FROM users WHERE id = ?')->execute([$id]);
                flash('Akun dihapus.');
            }
            redirect(admin_url('akun'));
    }
    redirect($back);
}

/* Akun PIC: halaman selain input presensi dan akun dialihkan ke input presensi */
if ($isPic && !in_array($p, PIC_PAGES, true)) {
    redirect(admin_url('input'));
}

/* ================================================================== */
/* Ekspor CSV                                                          */
/* ================================================================== */
if ($user && $p === 'export') {
    [$where, $args, $bulan] = riwayat_filter();
    $st = $pdo->prepare("SELECT p.tanggal, k.nama, k.kelompok, p.jumlah, p.catatan, p.dicatat_oleh, p.rincian
                         FROM presensi p JOIN kegiatan k ON k.id = p.kegiatan_id $where ORDER BY p.tanggal, k.urutan");
    $st->execute($args);
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="presensi-' . ($bulan ?: 'semua') . '.csv"');
    $out = fopen('php://output', 'w');
    fwrite($out, "\xEF\xBB\xBF"); // BOM agar Excel membaca UTF-8
    $safe = fn($v) => is_string($v) && preg_match('/^[=+\-@]/', $v) ? "'" . $v : $v; // cegah formula CSV
    // $escape = '' (format CSV standar). Wajib ditulis sejak PHP 8.4, kalau tidak muncul peringatan "Deprecated".
    $head = ['Tanggal', 'Kegiatan', 'Kelompok', 'Jumlah hadir', 'Catatan', 'Dicatat oleh'];
    foreach (PERAN as $label) { $head[] = "$label (pria)"; $head[] = "$label (wanita)"; }
    fputcsv($out, $head, ';', '"', '');
    foreach ($st as $r) {
        $rin = rincian_parse($r['rincian']);
        unset($r['rincian']);
        $row = array_values($r);
        // data lama tanpa rincian: kolom rincian dikosongkan
        foreach (PERAN as $key => $_) { $row[] = $rin ? ($rin[$key][0] ?? 0) : ''; $row[] = $rin ? ($rin[$key][1] ?? 0) : ''; }
        fputcsv($out, array_map($safe, $row), ';', '"', '');
    }
    exit;
}

/* ---------- Belum ada akun: pemasangan pertama ---------- */
if (!$hasUsers) {
    $ready = setup_code() !== ''; // sekaligus membuat berkas kode bila perlu
    $source = setup_source();
    auth_page('Pemasangan', function () use ($ready, $source) {
        ?>
        <h1 class="auth__title">Buat akun admin pertama.</h1>
        <?php if (!$ready): ?>
          <p class="mute">Kode pemasangan belum diatur. Tambahkan Environment Variable <code>ADMIN_SETUP_CODE</code> (minimal 8 karakter) di Vercel → Settings → Environment Variables, lalu deploy ulang.</p>
          <a href="<?= e(url()) ?>" class="label mute back">← Kembali ke situs</a>
        <?php return; endif; ?>
        <?php if ($source === 'env'): ?>
          <p class="mute">Untuk keamanan, masukkan <b>kode pemasangan</b>, yaitu isi <code>ADMIN_SETUP_CODE</code> yang Anda atur di server (Vercel: Settings → Environment Variables).</p>
        <?php else: ?>
          <p class="mute">Untuk keamanan, masukkan <b>kode pemasangan</b> dari berkas <code>storage/kode-pemasangan.txt</code> di server (saat dijalankan di komputer sendiri: di folder situs ini).</p>
        <?php endif; ?>
        <form method="post" class="stack">
          <?= token_field() ?><input type="hidden" name="aksi" value="setup">
          <label class="fld"><span class="label">Kode pemasangan</span><input name="kode" required autocomplete="off"<?= $source === 'file' ? ' placeholder="XXXX-XXXX"' : '' ?>></label>
          <label class="fld"><span class="label">Nama pengguna</span><input name="username" required autocomplete="username" pattern="[a-zA-Z0-9._\-]{3,40}"></label>
          <label class="fld"><span class="label">Kata sandi (min. 8 karakter)</span><input name="password" type="password" required minlength="8" autocomplete="new-password"></label>
          <label class="fld"><span class="label">Ulangi kata sandi</span><input name="password2" type="password" required minlength="8" autocomplete="new-password"></label>
          <button class="btn btn--primary" type="submit">Buat akun</button>
        </form>
        <?php
    });
    exit;
}

/* ---------- Belum login ---------- */
if (!$user) {
    auth_page('Masuk', function () {
        ?>
        <h1 class="auth__title">Masuk ke dashboard.</h1>
        <form method="post" class="stack">
          <?= token_field() ?><input type="hidden" name="aksi" value="login">
          <label class="fld"><span class="label">Nama pengguna</span><input name="username" required autocomplete="username" autofocus></label>
          <label class="fld"><span class="label">Kata sandi</span><input name="password" type="password" required autocomplete="current-password"></label>
          <label class="ingat"><input type="checkbox" name="ingat" value="1" data-ingat> <span>Ingat saya</span></label>
          <button class="btn btn--primary" type="submit">Masuk</button>
        </form>
        <a href="<?= e(url()) ?>" class="label mute back">← Kembali ke situs</a>
        <?php
    });
    exit;
}

/* ================================================================== */
/* Halaman: Ringkasan                                                  */
/* ================================================================== */
if ($p === 'ringkasan' || !in_array($p, ['input', 'riwayat', 'kegiatan', 'warta', 'artikel', 'drive', 'akun'], true)) {
    $bulan = is_string($_GET['bulan'] ?? null) && valid_month($_GET['bulan']) ? $_GET['bulan'] : date('Y-m');
    $prev = prev_month($bulan);

    // Rata-rata kehadiran Kebaktian Umum per hari Minggu dalam sebulan (total semua kebaktian di satu Minggu, dirata-rata)
    $avgSt = $pdo->prepare('SELECT COALESCE(AVG(t), 0), COUNT(*) FROM (SELECT SUM(p.jumlah) t FROM presensi p JOIN kegiatan k ON k.id = p.kegiatan_id
                            WHERE k.kelompok = ? AND substr(p.tanggal, 1, 7) = ? GROUP BY p.tanggal) x');
    $avgSt->execute([KELOMPOK_MINGGU, $bulan]); [$avgKu, $nKu] = $avgSt->fetch(PDO::FETCH_NUM);
    $avgSt->execute([KELOMPOK_MINGGU, $prev]);  [$avgKuPrev, $nKuPrev] = $avgSt->fetch(PDO::FETCH_NUM);
    $avgKu = (float) $avgKu; $nKu = (int) $nKu; $avgKuPrev = (float) $avgKuPrev;

    $st = $pdo->prepare('SELECT p.tanggal, SUM(p.jumlah) t FROM presensi p JOIN kegiatan k ON k.id = p.kegiatan_id
                         WHERE k.kelompok = ? GROUP BY p.tanggal ORDER BY p.tanggal DESC LIMIT 1');
    $st->execute([KELOMPOK_MINGGU]);
    $last = $st->fetch();

    // Grafik: 12 tanggal terakhir (s.d. akhir bulan terpilih), bertumpuk per kegiatan dalam satu kategori
    $end = date('Y-m-t', strtotime($bulan . '-01'));
    $minggu = stack_data(KELOMPOK_MINGGU, $end);

    // Kehadiran per kegiatan: kategori dipilih lewat ?kategori=
    $katList = kelompok_list();
    $kat = is_string($_GET['kategori'] ?? null) && in_array($_GET['kategori'], $katList, true) ? $_GET['kategori'] : '';
    if ($kat === '') {
        $lain = array_values(array_filter($katList, fn($g) => $g !== KELOMPOK_MINGGU));
        $kat = $lain[0] ?? ($katList[0] ?? '');
    }
    // 4 minggu terakhir s.d. akhir bulan terpilih (atau hari ini bila bulan berjalan)
    $katEnd = min($end, date('Y-m-d'));
    $katData = $kat !== '' ? week_data($kat, $katEnd) : null;

    // Input terakhir
    $recent = $pdo->query('SELECT tanggal, SUM(jumlah) total, COUNT(*) n FROM presensi GROUP BY tanggal ORDER BY tanggal DESC LIMIT 6')->fetchAll();

    $diff = $nKu && (int) $nKuPrev && $avgKuPrev > 0 ? ($avgKu - $avgKuPrev) / $avgKuPrev * 100 : null;

    $keep = isset($_GET['kategori']) && $kat !== '' ? ['kategori' => $kat] : [];
    $next = next_month($bulan);
    $hasNext = $next <= date('Y-m');
    $monthForm = '<form method="get" class="inline-form month-nav">'
               . '<a class="month-nav__btn" href="' . e(admin_url('', ['bulan' => $prev] + $keep)) . '" title="' . e(month_label($prev)) . '" aria-label="Bulan sebelumnya: ' . e(month_label($prev)) . '">' . icon('left') . '</a>'
               . '<input type="month" name="bulan" value="' . e($bulan) . '" max="' . date('Y-m') . '" aria-label="Pilih bulan" data-autosubmit>'
               . ($hasNext
                   ? '<a class="month-nav__btn" href="' . e(admin_url('', ['bulan' => $next] + $keep)) . '" title="' . e(month_label($next)) . '" aria-label="Bulan berikutnya: ' . e(month_label($next)) . '">' . icon('right') . '</a>'
                   : '<span class="month-nav__btn is-off" aria-hidden="true">' . icon('right') . '</span>')
               . ($keep ? '<input type="hidden" name="kategori" value="' . e($kat) . '">' : '')
               . '<noscript><button class="btn btn--outline">Tampilkan</button></noscript></form>'
               . btn(admin_url('input'), 'Input presensi', 'primary', 'plus');

    admin_page('Ringkasan <i>' . e(month_label($bulan)) . '</i>', 'ringkasan', function () use ($bulan, $avgKu, $nKu, $diff, $last, $minggu, $recent, $katList, $kat, $katData, $katEnd) {
        ?>
        <div class="tiles">
          <div class="tile">
            <p class="label mute">Rata-rata kehadiran Kebaktian Umum</p>
            <p class="tile__v tnum red"><?= $nKu ? num(round($avgKu)) : '–' ?></p>
            <p class="tile__d"><?php if (!$nKu): ?>Belum ada data di <?= e(month_label($bulan)) ?><?php elseif ($diff === null): ?>per Minggu · <?= $nKu ?> Minggu di <?= e(month_label($bulan)) ?><?php else: ?><span class="<?= $diff >= 0 ? 'up' : 'down' ?>"><?= $diff >= 0 ? '▲' : '▼' ?> <?= num(abs($diff)) ?>%</span> dari bulan lalu · <?= $nKu ?> Minggu<?php endif; ?></p>
          </div>
          <div class="tile">
            <p class="label mute">Total kehadiran minggu terakhir</p>
            <p class="tile__v tnum"><?= $last ? num((int) $last['t']) : '–' ?></p>
            <p class="tile__d"><?= $last ? e(tanggal($last['tanggal'])) : 'Belum ada data' ?></p>
          </div>
        </div>

        <section class="box">
          <div class="box__head">
            <div><h2 class="box__title">Kehadiran Kebaktian Umum</h2><p class="label mute">12 Minggu terakhir yang tercatat</p></div>
            <?= stack_legend($minggu['series']) ?>
          </div>
          <?php if (!$minggu['dates']): ?>
            <p class="empty">Belum ada data Kebaktian Umum. <a href="<?= e(admin_url('input')) ?>">Input presensi pertama</a>.</p>
          <?php else: ?>
            <?= stack_chart($minggu) ?>
          <?php endif; ?>
          <p class="box__foot"><?= arrow_link(admin_url('riwayat', ['bulan' => 'semua', 'kelompok' => KELOMPOK_MINGGU]), 'Riwayat', 'red') ?></p>
        </section>

        <section class="box">
          <div class="box__head">
            <div><h2 class="box__title">Kehadiran per Kategori</h2><p class="label mute">4 minggu terakhir s.d. <?= e(tanggal($katEnd)) ?><?= $kat !== '' ? ' · ' . e($kat) : '' ?></p></div>
            <?php if ($katList): ?>
              <form method="get" class="inline-form">
                <input type="hidden" name="bulan" value="<?= e($bulan) ?>">
                <select name="kategori" aria-label="Pilih kategori" data-autosubmit>
                  <?php foreach ($katList as $g): ?><option value="<?= e($g) ?>"<?= $g === $kat ? ' selected' : '' ?>><?= e($g) ?></option><?php endforeach; ?>
                </select>
                <noscript><button class="btn btn--outline">Tampilkan</button></noscript>
              </form>
            <?php endif; ?>
          </div>
          <?php if (!$katData || $katData['empty']): ?>
            <p class="empty">Belum ada data <?= e($kat ?: 'kategori ini') ?> dalam 4 minggu terakhir.</p>
          <?php else: ?>
            <?= stack_legend($katData['series'], 'legend label mb') ?>
            <?= stack_chart($katData) ?>
          <?php endif; ?>
          <?php if ($kat !== ''): ?><p class="box__foot"><?= arrow_link(admin_url('riwayat', ['bulan' => 'semua', 'kelompok' => $kat]), 'Riwayat', 'red') ?></p><?php endif; ?>
        </section>

        <section class="box">
            <div class="box__head"><div><h2 class="box__title">Input Terakhir</h2><p class="label mute">Klik untuk mengubah</p></div><?= arrow_link(admin_url('riwayat'), 'Riwayat', 'red') ?></div>
            <?php if (!$recent): ?>
              <p class="empty">Belum ada data.</p>
            <?php else: ?>
              <ul class="recent">
                <?php foreach ($recent as $r): ?>
                  <li><a href="<?= e(admin_url('input', ['tanggal' => $r['tanggal']])) ?>">
                    <span class="recent__date"><?= icon('calendar') ?><?= e(tanggal($r['tanggal'], true, true)) ?></span>
                    <span class="recent__v tnum"><?= num((int) $r['total']) ?> <small class="label">orang · <?= (int) $r['n'] ?> kegiatan</small></span>
                  </a></li>
                <?php endforeach; ?>
              </ul>
            <?php endif; ?>
          </section>
        <?php
    }, $monthForm);
    exit;
}

/* ================================================================== */
/* Halaman: Input presensi                                             */
/* ================================================================== */
if ($p === 'input') {
    $tgl = is_string($_GET['tanggal'] ?? null) && valid_date($_GET['tanggal']) ? $_GET['tanggal'] : last_sunday();
    $st = $pdo->prepare('SELECT kegiatan_id, jumlah, catatan, rincian FROM presensi WHERE tanggal = ?');
    $st->execute([$tgl]);
    $existing = [];
    foreach ($st as $r) $existing[$r['kegiatan_id']] = $r;
    $groups = [];
    foreach (kegiatan_all() as $k) {
        if ($k['aktif'] || isset($existing[$k['id']])) $groups[$k['kelompok']][] = $k;
    }


    admin_page('Input <i>presensi</i>', 'input', function () use ($tgl, $existing, $groups) {
        ?>
        <form method="get" class="box datebar">
          <input type="hidden" name="p" value="input">
          <label class="fld fld--inline"><span class="label">Tanggal kegiatan</span>
            <input type="date" name="tanggal" value="<?= e($tgl) ?>" max="<?= e(today()) ?>" required data-autosubmit>
          </label>
          <noscript><button class="btn btn--outline">Buka</button></noscript>
          <p class="datebar__info"><?= e(tanggal($tgl, false, true)) ?> <span class="label mute">· <?= $existing ? count($existing) . ' kegiatan sudah tercatat' : 'belum ada data' ?></span></p>
        </form>

        <form method="post" class="box" data-sum>
          <?= token_field() ?>
          <input type="hidden" name="aksi" value="simpan">
          <input type="hidden" name="tanggal" value="<?= e($tgl) ?>">
          <p class="mute mb">Isi jumlah yang hadir per peran, pria dan wanita. Jumlah dihitung otomatis. Kosongkan kegiatan yang tidak berlangsung; mengosongkan semua angka yang sudah ada akan menghapusnya.</p>
          <?php foreach ($groups as $kel => $list): ?>
            <fieldset class="igroup">
              <legend class="label"><?= e($kel) ?></legend>
              <?php foreach ($list as $k):
                $id = (int) $k['id'];
                $ex = $existing[$id] ?? null;
                $rin = rincian_parse($ex['rincian'] ?? null);
                $isLegacy = $ex && !$rin; // data lama: hanya total, belum dirinci
              ?>
                <details class="ikeg" data-keg<?= $ex ? ' open' : '' ?>>
                  <summary class="ikeg__head">
                    <span class="ikeg__name"><?= e($k['nama']) ?><?= $k['aktif'] ? '' : ' <small class="label mute">(nonaktif)</small>' ?></span>
                    <span class="ikeg__total tnum"><b data-keg-total><?= $ex ? num((int) $ex['jumlah']) : '–' ?></b> <small class="label">orang</small></span>
                  </summary>
                  <input type="hidden" name="awal[<?= $id ?>]" value="<?= e(presensi_sidik_baris($ex)) ?>">
                  <?php if ($isLegacy): ?>
                    <input type="hidden" name="lama[<?= $id ?>]" value="1">
                    <p class="ikeg__legacy label" data-legacy="<?= (int) $ex['jumlah'] ?>">Data lama: total <?= num((int) $ex['jumlah']) ?> orang, belum dirinci. Isi tabel di bawah untuk menggantinya.</p>
                  <?php endif; ?>
                  <div class="table-wrap">
                    <table class="itable">
                      <thead><tr><th class="label">Kehadiran</th><th class="label num">Pria</th><th class="label num">Wanita</th><th class="label num">Jumlah</th></tr></thead>
                      <tbody>
                        <?php foreach (peran_list($k['nama']) as $key => $label): $pair = $rin[$key] ?? null; ?>
                          <tr data-row>
                            <th scope="row"><?= e($label) ?></th>
                            <?php foreach ([0 => 'Pria', 1 => 'Wanita'] as $g => $gl): ?>
                              <td><input class="cell-input tnum" name="rincian[<?= $id ?>][<?= $key ?>][<?= $g ?>]" type="number" min="0" max="<?= MAX_JUMLAH ?>" step="1" inputmode="numeric" placeholder="–" value="<?= $pair && $pair[$g] ? $pair[$g] : '' ?>" data-g="<?= $g ?>" aria-label="<?= e("$label $gl · {$k['nama']}") ?>"></td>
                            <?php endforeach; ?>
                            <td class="num tnum" data-row-total>–</td>
                          </tr>
                        <?php endforeach; ?>
                      </tbody>
                      <tfoot><tr><th scope="row">Jumlah</th><td class="num tnum" data-col-total="0">–</td><td class="num tnum" data-col-total="1">–</td><td class="num tnum"><b data-grand-total>–</b></td></tr></tfoot>
                    </table>
                  </div>
                  <input class="cell-input irow__note" name="catatan[<?= $id ?>]" maxlength="200" placeholder="Catatan (opsional)" value="<?= e($ex['catatan'] ?? '') ?>" aria-label="Catatan <?= e($k['nama']) ?>">
                </details>
              <?php endforeach; ?>
            </fieldset>
          <?php endforeach; ?>
          <div class="savebar">
            <p>Total <b class="tnum" data-sum-total>0</b> <span class="label">orang</span></p>
            <button class="btn btn--paper" type="submit"><?= icon('check') ?>Simpan presensi</button>
          </div>
        </form>
        <?php
    });
    exit;
}

/* ================================================================== */
/* Halaman: Riwayat                                                    */
/* ================================================================== */
if ($p === 'riwayat') {
    [$where, $args, $bulan, $kid, $kel] = riwayat_filter();
    $st = $pdo->prepare("SELECT p.*, k.nama, k.kelompok FROM presensi p JOIN kegiatan k ON k.id = p.kegiatan_id $where ORDER BY p.tanggal DESC, k.urutan LIMIT 1000");
    $st->execute($args);
    $rows = $st->fetchAll();
    $months = $pdo->query('SELECT DISTINCT substr(tanggal, 1, 7) FROM presensi ORDER BY 1 DESC')->fetchAll(PDO::FETCH_COLUMN);
    if (!in_array(date('Y-m'), $months, true)) array_unshift($months, date('Y-m'));
    $q = ['bulan' => $bulan ?: 'semua'] + ($kel !== '' ? ['kelompok' => $kel] : []) + ($kid ? ['kegiatan' => $kid] : []);
    $kelompok = kelompok_list();
    // pilihan kegiatan mengikuti kategori yang dipilih
    $kegOpts = array_values(array_filter(kegiatan_all(), fn($k) => $kel === '' || $k['kelompok'] === $kel));

    admin_page('Riwayat <i>presensi</i>', 'riwayat', function () use ($rows, $months, $bulan, $kid, $kel, $kelompok, $kegOpts, $q) {
        ?>
        <form method="get" class="box filterbar">
          <input type="hidden" name="p" value="riwayat">
          <label class="fld fld--inline"><span class="label">Bulan</span>
            <select name="bulan" data-autosubmit>
              <option value="semua"<?= $bulan === '' ? ' selected' : '' ?>>Semua bulan</option>
              <?php foreach ($months as $m): ?><option value="<?= e($m) ?>"<?= $m === $bulan ? ' selected' : '' ?>><?= e(month_label($m)) ?></option><?php endforeach; ?>
            </select>
          </label>
          <label class="fld fld--inline"><span class="label">Kategori</span>
            <select name="kelompok" data-autosubmit>
              <option value="">Semua kategori</option>
              <?php foreach ($kelompok as $g): ?><option value="<?= e($g) ?>"<?= $g === $kel ? ' selected' : '' ?>><?= e($g) ?></option><?php endforeach; ?>
            </select>
          </label>
          <label class="fld fld--inline"><span class="label">Kegiatan</span>
            <select name="kegiatan" data-autosubmit>
              <option value="0">Semua kegiatan</option>
              <?php foreach ($kegOpts as $k): ?><option value="<?= (int) $k['id'] ?>"<?= (int) $k['id'] === $kid ? ' selected' : '' ?>><?= e($k['nama']) ?></option><?php endforeach; ?>
            </select>
          </label>
          <noscript><button class="btn btn--outline">Terapkan</button></noscript>
        </form>

        <section class="box box--flush">
          <?php if (!$rows): ?>
            <p class="empty">Tidak ada data untuk filter ini.</p>
          <?php else: ?>
            <div class="table-wrap">
              <table class="table">
                <thead><tr><th class="label">Tanggal</th><th class="label">Kegiatan</th><th class="label num">Hadir</th><th class="label">Catatan</th><th><span class="sr">Aksi</span></th></tr></thead>
                <tbody>
                  <?php foreach ($rows as $r): ?>
                    <tr>
                      <td class="nowrap"><?= e(tanggal($r['tanggal'], true, true)) ?></td>
                      <td><?= e($r['nama']) ?><small class="label mute"><?= e($r['kelompok']) ?></small></td>
                      <td class="num tnum"><b><?= num((int) $r['jumlah']) ?></b><?php $rin = rincian_parse($r['rincian'] ?? null); if ($rin): ?><small class="label mute" title="<?= e(implode(', ', array_map(fn($k, $v) => peran_list($r['nama'])[$k] . ': ' . $v[0] . ' P / ' . $v[1] . ' W', array_keys($rin), $rin))) ?>">P <?= num(array_sum(array_column($rin, 0))) ?> · W <?= num(array_sum(array_column($rin, 1))) ?></small><?php endif; ?></td>
                      <td class="mute"><?= e($r['catatan']) ?></td>
                      <td class="acts">
                        <a href="<?= e(admin_url('input', ['tanggal' => $r['tanggal']])) ?>" class="iconbtn" title="Ubah" aria-label="Ubah"><?= icon('edit') ?></a>
                        <form method="post" data-confirm="Hapus data <?= e($r['nama']) ?> tanggal <?= e(tanggal($r['tanggal'])) ?>?">
                          <?= token_field() ?><input type="hidden" name="aksi" value="hapus"><input type="hidden" name="id" value="<?= (int) $r['id'] ?>">
                          <input type="hidden" name="kembali" value="<?= e(admin_url('riwayat', $q)) ?>">
                          <button class="iconbtn iconbtn--danger" title="Hapus" aria-label="Hapus"><?= icon('trash') ?></button>
                        </form>
                      </td>
                    </tr>
                  <?php endforeach; ?>
                </tbody>
                <tfoot><tr><td colspan="2" class="label">Total · <?= count($rows) ?> entri</td><td class="num tnum"><b><?= num(array_sum(array_column($rows, 'jumlah'))) ?></b></td><td colspan="2"></td></tr></tfoot>
              </table>
            </div>
          <?php endif; ?>
        </section>
        <?php
    }, btn(admin_url('export', $q), 'Unduh CSV', 'outline', 'download') . btn(admin_url('input'), 'Input presensi', 'primary', 'plus'));
    exit;
}

/* ================================================================== */
/* Halaman: Kegiatan                                                   */
/* ================================================================== */
if ($p === 'kegiatan') {
    $list = $pdo->query('SELECT k.*, (SELECT COUNT(*) FROM presensi p WHERE p.kegiatan_id = k.id) n FROM kegiatan k ORDER BY k.urutan, k.id')->fetchAll();
    $kels = kelompok_list();
    // Tren kecil: 8 data terakhir tiap kegiatan dalam setahun terakhir
    $st = $pdo->prepare('SELECT kegiatan_id, jumlah FROM presensi WHERE tanggal >= ? ORDER BY tanggal');
    $st->execute([date('Y-m-d', strtotime('-1 year'))]);
    $spark = [];
    foreach ($st as $r) $spark[(int) $r['kegiatan_id']][] = (int) $r['jumlah'];
    $spark = array_map(fn($v) => array_slice($v, -8), $spark);

    admin_page('Daftar <i>kegiatan</i>', 'kegiatan', function () use ($list, $kels, $spark) {
        ?>
        <datalist id="kelompok"><?php foreach ($kels as $k): ?><option value="<?= e($k) ?>"><?php endforeach; ?></datalist>
        <form method="post" class="box addbar">
          <?= token_field() ?><input type="hidden" name="aksi" value="kegiatan_tambah">
          <label class="fld"><span class="label">Nama kegiatan baru</span><input name="nama" required maxlength="80" placeholder="mis. Kebaktian Natal"></label>
          <label class="fld"><span class="label">Kelompok</span><input name="kelompok" required maxlength="60" list="kelompok" placeholder="Pilih atau ketik baru"></label>
          <button class="btn btn--primary" type="submit"><?= icon('plus') ?>Tambah</button>
        </form>
        <p class="mute mb">Kelompok <b><?= e(KELOMPOK_MINGGU) ?></b> dipakai untuk grafik dan rata-rata di Ringkasan. Kegiatan nonaktif tidak muncul di form input, tetapi riwayatnya tetap tersimpan. Kegiatan yang sudah punya data tidak bisa dihapus.</p>

        <section class="box box--flush">
          <?php if (!$list): ?>
            <p class="empty">Belum ada kegiatan.</p>
          <?php else: ?>
          <div class="table-wrap">
            <table class="table ktable">
              <thead><tr><th class="label">Nama</th><th class="label">Kelompok</th><th class="label">Aktif</th><th class="label num">Data</th><th class="label">Tren</th><th><span class="sr">Aksi</span></th></tr></thead>
              <tbody>
                <?php foreach ($list as $i => $k): $f = 'k' . $k['id']; ?>
                  <tr id="<?= $f ?>"<?= $k['aktif'] ? '' : ' class="is-off"' ?>>
                    <td class="ktable__nama"><input form="f<?= $f ?>" name="nama" value="<?= e($k['nama']) ?>" maxlength="80" required class="cell-input" aria-label="Nama kegiatan"></td>
                    <td class="ktable__kel"><input form="f<?= $f ?>" name="kelompok" value="<?= e($k['kelompok']) ?>" maxlength="60" list="kelompok" required class="cell-input" aria-label="Kelompok <?= e($k['nama']) ?>"></td>
                    <td><label class="switch"><input form="f<?= $f ?>" type="checkbox" name="aktif" value="1"<?= $k['aktif'] ? ' checked' : '' ?>><span class="label">Aktif</span></label></td>
                    <td class="num tnum"><?= num((int) $k['n']) ?><small class="label mute ktable__unit">data</small></td>
                    <td class="ktable__spark"><?= sparkline($spark[(int) $k['id']] ?? []) ?></td>
                    <td class="acts">
                      <form method="post"><?= token_field() ?><input type="hidden" name="aksi" value="kegiatan_geser"><input type="hidden" name="arah" value="naik"><input type="hidden" name="id" value="<?= (int) $k['id'] ?>">
                        <button class="iconbtn" title="Naikkan" aria-label="Naikkan <?= e($k['nama']) ?>"<?= $i === 0 ? ' disabled' : '' ?>><?= icon('up') ?></button>
                      </form>
                      <form method="post"><?= token_field() ?><input type="hidden" name="aksi" value="kegiatan_geser"><input type="hidden" name="arah" value="turun"><input type="hidden" name="id" value="<?= (int) $k['id'] ?>">
                        <button class="iconbtn" title="Turunkan" aria-label="Turunkan <?= e($k['nama']) ?>"<?= $i === count($list) - 1 ? ' disabled' : '' ?>><?= icon('down') ?></button>
                      </form>
                      <form method="post" id="f<?= $f ?>"><?= token_field() ?><input type="hidden" name="aksi" value="kegiatan_ubah"><input type="hidden" name="id" value="<?= (int) $k['id'] ?>">
                        <button class="iconbtn" title="Simpan" aria-label="Simpan perubahan <?= e($k['nama']) ?>"><?= icon('check') ?></button>
                      </form>
                      <?php if (!(int) $k['n']): ?>
                        <form method="post" data-confirm="Hapus kegiatan <?= e($k['nama']) ?>?"><?= token_field() ?><input type="hidden" name="aksi" value="kegiatan_hapus"><input type="hidden" name="id" value="<?= (int) $k['id'] ?>">
                          <button class="iconbtn iconbtn--danger" title="Hapus" aria-label="Hapus <?= e($k['nama']) ?>"><?= icon('trash') ?></button>
                        </form>
                      <?php endif; ?>
                    </td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
          <?php endif; ?>
        </section>
        <?php
    }, btn(admin_url('input'), 'Input presensi', 'primary', 'plus'));
    exit;
}

/* ================================================================== */
/* Editor isi (dipakai form Artikel & Warta)                          */
/* ================================================================== */
/** Kolom isi dengan editor ala blog; tanpa JavaScript tetap berupa textarea HTML */
function editor_field(string $isi, string $placeholder): string
{
    return '<div class="fld fld--isi"><span class="label">Isi</span>'
        . '<textarea name="isi" rows="14" data-editor data-upload="' . e(admin_url()) . '" data-csrf="' . e(token()) . '" placeholder="' . e($placeholder) . '">' . e($isi) . '</textarea>'
        . '<small class="mute fld__hint">Tebal, miring, judul, kutipan, daftar, tautan, dan gambar. Gambar otomatis diperkecil sebelum diunggah.</small></div>';
}

/** Tombol unggah berkas yang mengisi kolom alamat (gambar sampul / lampiran PDF) */
function upload_field(string $name, string $label, string $value, string $accept, string $hint): string
{
    $isImg = str_starts_with($accept, 'image');
    $drive = !$isImg && gd_siap(); // lampiran langsung ke folder Google Drive bila sudah tersambung
    return '<div class="fld fld--file" data-upload-field data-accept="' . e($accept) . '" data-upload="' . e(admin_url()) . '" data-csrf="' . e(token()) . '"' . ($drive ? ' data-drive="1"' : '') . '>'
        . '<span class="label">' . e($label) . '</span>'
        . '<div class="upl">'
        . ($isImg ? '<img class="upl__preview" alt="" src="' . e($value) . '"' . ($value === '' ? ' hidden' : '') . '>' : '')
        . '<input name="' . e($name) . '" value="' . e($value) . '" maxlength="500" class="upl__url" placeholder="' . ($isImg ? 'Belum ada gambar' : 'Unggah PDF atau tempel tautan https://…') . '"' . ($isImg ? ' readonly' : '') . '>'
        . '<button type="button" class="btn btn--outline upl__btn" hidden>' . icon('plus') . 'Unggah</button>'
        . '<button type="button" class="btn btn--ghost upl__hapus"' . ($value === '' ? ' hidden' : '') . '>' . icon('close') . 'Hapus</button>'
        . '</div><small class="mute fld__hint">' . e($hint) . '</small></div>';
}

/* ================================================================== */
/* Halaman: Artikel                                                    */
/* ================================================================== */
if ($p === 'artikel') {
    $list = artikel_semua();
    $ubah = (int) ($_GET['ubah'] ?? 0);
    $form = ['id' => 0, 'judul' => '', 'kategori' => ARTIKEL_KATEGORI[0], 'tautan' => '', 'penulis' => '', 'tanggal' => date('Y-m-d'), 'gambar' => '', 'isi' => '', 'terbit' => ''];
    if ($ubah) {
        $st = $pdo->prepare('SELECT id, kategori, judul, tautan, penulis, tanggal, gambar, isi, terbit FROM artikel WHERE id = ?');
        $st->execute([$ubah]);
        $row = $st->fetch();
        if ($row) $form = $row; else $ubah = 0;
    }
    if (isset($_SESSION['artikel_form']) && is_array($_SESSION['artikel_form'])) { // isian terakhir yang gagal divalidasi
        $form = $_SESSION['artikel_form'] + $form;
        unset($_SESSION['artikel_form']);
    }

    admin_page('Artikel <i>&amp; renungan</i>', 'artikel', function () use ($list, $form, $ubah) {
        ?>
        <section class="box" id="form">
          <div class="box__head"><div>
            <h2 class="box__title"><?= $ubah ? 'Ubah artikel' : 'Tulis artikel' ?></h2>
            <p class="label mute">Tulis langsung di sini; artikel tampil sebagai halaman sendiri di situs. Artikel baru tampil paling atas</p>
          </div><?= $ubah ? arrow_link(admin_url('artikel'), 'Batal', 'mute') : '' ?></div>
          <form method="post" class="wform wform--tulis">
            <?= token_field() ?><input type="hidden" name="aksi" value="artikel_simpan"><input type="hidden" name="id" value="<?= (int) $form['id'] ?>">
            <label class="fld wform__judul"><span class="label">Judul</span><input name="judul" required maxlength="150" value="<?= e($form['judul']) ?>" placeholder="Judul renungan"></label>
            <div class="wform__meta">
              <label class="fld"><span class="label">Kategori</span>
                <select name="kategori" required>
                  <?php foreach (ARTIKEL_KATEGORI as $k): ?><option<?= $form['kategori'] === $k ? ' selected' : '' ?>><?= e($k) ?></option><?php endforeach; ?>
                </select></label>
              <label class="fld"><span class="label">Penulis</span><input name="penulis" maxlength="80" value="<?= e($form['penulis']) ?>" placeholder="mis. Pdt. Ricardo T. Sitorus"></label>
              <label class="fld"><span class="label">Tanggal</span><input name="tanggal" type="date" value="<?= e($form['tanggal']) ?>"></label>
              <label class="fld"><span class="label">Tampil mulai (kosong = sekarang)</span><input name="terbit" type="date" value="<?= e($form['terbit']) ?>"></label>
            </div>
            <?= upload_field('gambar', 'Gambar sampul (opsional)', (string) $form['gambar'], 'image/*', 'Tampil di atas artikel dan saat tautan dibagikan.') ?>
            <?= editor_field((string) $form['isi'], 'Mulai menulis…') ?>
            <details class="wform__more"<?= $form['tautan'] !== '' && $form['isi'] === '' ? ' open' : '' ?>>
              <summary class="label">Tulisan ada di situs lain?</summary>
              <label class="fld"><span class="label">Tautan luar (dipakai hanya bila isi kosong)</span><input name="tautan" type="url" maxlength="500" value="<?= e($form['tautan']) ?>" placeholder="https://…"></label>
            </details>
            <button class="btn btn--primary" type="submit"><?= icon($ubah ? 'check' : 'plus') ?><?= $ubah ? 'Simpan perubahan' : 'Terbitkan artikel' ?></button>
          </form>
        </section>

        <section class="box box--flush">
          <?php if (!$list): ?>
            <p class="empty mute">Belum ada artikel.</p>
          <?php else: ?>
            <div class="table-wrap">
              <table class="table">
                <thead><tr><th class="label col-wide">Kategori</th><th class="label">Judul</th><th class="label col-wide">Diubah</th><th><span class="sr">Aksi</span></th></tr></thead>
                <tbody>
                  <?php foreach ($list as $i => $a): $lokal = trim((string) $a['isi']) !== ''; ?>
                    <tr id="a<?= (int) $a['id'] ?>"<?= (int) $a['id'] === $ubah ? ' class="is-editing"' : '' ?>>
                      <td class="nowrap col-wide"><span class="label"><?= e($a['kategori']) ?></span></td>
                      <td><small class="label mute col-narrow"><?= e($a['kategori']) ?></small><a href="<?= e($a['terbit'] > today() ? admin_url('artikel', ['ubah' => $a['id']]) . '#form' : ($lokal ? konten_url('artikel', $a) : $a['tautan'])) ?>"<?= $a['terbit'] > today() ? '' : ' target="_blank" rel="noreferrer"' ?> class="link-pdf"><?= e($a['judul']) ?></a><?php if ($a['terbit'] > today()): ?> <small class="label red">· Tampil mulai <?= e(tanggal($a['terbit'], true)) ?></small><?php endif; ?><?php if (!$lokal): ?> <small class="label mute">· tautan luar</small><?php endif; ?></td>
                      <td class="mute nowrap col-wide"><small class="label"><?= e($a['dibuat_oleh'] ?: '—') ?></small><?= e($a['updated_at'] ? tanggal(substr($a['updated_at'], 0, 10), true) : '') ?></td>
                      <td class="acts">
                        <form method="post"><?= token_field() ?><input type="hidden" name="aksi" value="artikel_geser"><input type="hidden" name="arah" value="naik"><input type="hidden" name="id" value="<?= (int) $a['id'] ?>">
                          <button class="iconbtn" title="Naikkan" aria-label="Naikkan <?= e($a['judul']) ?>"<?= $i === 0 ? ' disabled' : '' ?>><?= icon('up') ?></button>
                        </form>
                        <form method="post"><?= token_field() ?><input type="hidden" name="aksi" value="artikel_geser"><input type="hidden" name="arah" value="turun"><input type="hidden" name="id" value="<?= (int) $a['id'] ?>">
                          <button class="iconbtn" title="Turunkan" aria-label="Turunkan <?= e($a['judul']) ?>"<?= $i === count($list) - 1 ? ' disabled' : '' ?>><?= icon('down') ?></button>
                        </form>
                        <a href="<?= e(admin_url('artikel', ['ubah' => $a['id']])) ?>#form" class="iconbtn" title="Ubah" aria-label="Ubah artikel"><?= icon('edit') ?></a>
                        <form method="post" data-confirm="Hapus <?= e($a['judul']) ?>?"><?= token_field() ?><input type="hidden" name="aksi" value="artikel_hapus"><input type="hidden" name="id" value="<?= (int) $a['id'] ?>">
                          <button class="iconbtn iconbtn--danger" title="Hapus" aria-label="Hapus artikel"><?= icon('trash') ?></button>
                        </form>
                      </td>
                    </tr>
                  <?php endforeach; ?>
                </tbody>
              </table>
            </div>
          <?php endif; ?>
        </section>
        <?php
    }, btn(url('artikel'), 'Lihat halaman Artikel', 'outline', 'home'));
    exit;
}

/* ================================================================== */
/* Halaman: Warta                                                      */
/* ================================================================== */
if ($p === 'warta') {
    $list = $pdo->query('SELECT id, tanggal, judul, file_pdf, isi, terbit, dibuat_oleh, updated_at FROM warta ORDER BY tanggal DESC, id DESC')->fetchAll();
    $ubah = (int) ($_GET['ubah'] ?? 0);
    $form = ['id' => 0, 'judul' => '', 'tanggal' => date('Y-m-d', strtotime('next sunday')), 'file_pdf' => '', 'isi' => '', 'terbit' => ''];
    if ($ubah) {
        $st = $pdo->prepare('SELECT id, tanggal, judul, file_pdf, isi, terbit FROM warta WHERE id = ?');
        $st->execute([$ubah]);
        $row = $st->fetch();
        if ($row) $form = $row; else $ubah = 0;
    }
    if (isset($_SESSION['warta_form']) && is_array($_SESSION['warta_form'])) { // isian terakhir yang gagal divalidasi
        $form = $_SESSION['warta_form'] + $form;
        unset($_SESSION['warta_form']);
    }

    admin_page('Warta <i>jemaat</i>', 'warta', function () use ($list, $form, $ubah) {
        ?>
        <section class="box" id="form">
          <div class="box__head"><div>
            <h2 class="box__title"><?= $ubah ? 'Ubah warta' : 'Tulis warta' ?></h2>
            <p class="label mute">Tulis pengumuman langsung di sini, dan/atau lampirkan berkas PDF warta</p>
          </div><?= $ubah ? arrow_link(admin_url('warta'), 'Batal', 'mute') : '' ?></div>
          <form method="post" class="wform wform--tulis">
            <?= token_field() ?><input type="hidden" name="aksi" value="warta_simpan"><input type="hidden" name="id" value="<?= (int) $form['id'] ?>">
            <label class="fld wform__judul"><span class="label">Judul</span><input name="judul" required maxlength="150" value="<?= e($form['judul']) ?>" placeholder="Warta Jemaat Minggu, 27 Desember 2026"></label>
            <div class="wform__meta">
              <label class="fld"><span class="label">Tanggal (Minggu)</span><input name="tanggal" type="date" required value="<?= e($form['tanggal']) ?>"></label>
              <label class="fld"><span class="label">Tampil mulai (kosong = sekarang)</span><input name="terbit" type="date" value="<?= e($form['terbit']) ?>"></label>
            </div>
            <?= editor_field((string) $form['isi'], 'Pengumuman, jadwal pelayanan, kabar jemaat…') ?>
            <?= upload_field('file_pdf', 'Lampiran PDF (opsional)', (string) $form['file_pdf'], 'application/pdf', gd_siap() ? 'Unggah langsung ke folder Google Drive gereja (maks. 100 MB), atau tempel tautan.' : 'Maks. 4 MB. Bisa juga tempel tautan Google Drive.') ?>
            <button class="btn btn--primary" type="submit"><?= icon($ubah ? 'check' : 'plus') ?><?= $ubah ? 'Simpan perubahan' : 'Terbitkan warta' ?></button>
          </form>
        </section>

        <section class="box box--flush">
          <?php if (!$list): ?>
            <p class="empty mute">Belum ada warta.</p>
          <?php else: ?>
            <div class="table-wrap">
              <table class="table">
                <thead><tr><th class="label">Tanggal</th><th class="label">Judul</th><th class="label col-wide">Diubah</th><th><span class="sr">Aksi</span></th></tr></thead>
                <tbody>
                  <?php foreach ($list as $w): $lokal = trim((string) $w['isi']) !== ''; ?>
                    <tr<?= (int) $w['id'] === $ubah ? ' class="is-editing"' : '' ?>>
                      <td class="nowrap"><?= e(tanggal($w['tanggal'], true)) ?></td>
                      <td><a href="<?= e($w['terbit'] > today() ? admin_url('warta', ['ubah' => $w['id']]) . '#form' : ($lokal ? konten_url('warta', $w) : $w['file_pdf'])) ?>"<?= $w['terbit'] > today() ? '' : ' target="_blank" rel="noreferrer"' ?> class="link-pdf"><?= e($w['judul']) ?></a><?php if ($w['terbit'] > today()): ?> <small class="label red">· Tampil mulai <?= e(tanggal($w['terbit'], true)) ?></small><?php endif; ?><?php if ($w['file_pdf'] !== ''): ?> <small class="label mute">· PDF</small><?php endif; ?></td>
                      <td class="mute nowrap col-wide"><small class="label"><?= e($w['dibuat_oleh'] ?: '—') ?></small><?= e($w['updated_at'] ? tanggal(substr($w['updated_at'], 0, 10), true) : '') ?></td>
                      <td class="acts">
                        <a href="<?= e(admin_url('warta', ['ubah' => $w['id']])) ?>#form" class="iconbtn" title="Ubah" aria-label="Ubah warta"><?= icon('edit') ?></a>
                        <form method="post" data-confirm="Hapus <?= e($w['judul']) ?>?"><?= token_field() ?><input type="hidden" name="aksi" value="warta_hapus"><input type="hidden" name="id" value="<?= (int) $w['id'] ?>">
                          <button class="iconbtn iconbtn--danger" title="Hapus" aria-label="Hapus warta"><?= icon('trash') ?></button>
                        </form>
                      </td>
                    </tr>
                  <?php endforeach; ?>
                </tbody>
              </table>
            </div>
          <?php endif; ?>
        </section>
        <?php
    }, btn(url('warta'), 'Lihat halaman Warta', 'outline', 'home'));
    exit;
}

/* ================================================================== */
/* Halaman: Google Drive (lampiran warta langsung ke folder Drive)     */
/* ================================================================== */
if ($p === 'drive') {
    $d = gd_data();
    admin_page('Google <i>Drive</i>', 'drive', function () use ($d) {
        $sambung = !empty($d['refresh']);
        $folderUrl = !empty($d['folder']) ? 'https://drive.google.com/drive/folders/' . $d['folder'] : '';
        ?>
        <section class="box">
          <div class="box__head"><div>
            <h2 class="box__title"><?= $sambung ? 'Tersambung' . (!empty($d['email']) ? ' sebagai ' . e($d['email']) : '') : 'Belum tersambung' ?></h2>
            <p class="label mute"><?php if ($sambung && $folderUrl): ?>Lampiran warta yang diunggah masuk ke folder <a href="<?= e($folderUrl) ?>" target="_blank" rel="noreferrer"><?= e(($d['folder_nama'] ?? '') !== '' ? $d['folder_nama'] : 'Google Drive') ?></a><?php else: ?>Selama belum tersambung, lampiran disimpan di situs (maks. 4 MB)<?php endif; ?></p>
          </div></div>

          <form method="post" class="wform wform--tulis mt-form">
            <?= token_field() ?><input type="hidden" name="aksi" value="gd_simpan">
            <label class="fld"><span class="label">Tautan folder Google Drive</span><input name="folder" required value="<?= e($folderUrl) ?>" placeholder="https://drive.google.com/drive/folders/…" autocomplete="off" spellcheck="false"></label>
            <label class="fld"><span class="label">Client ID</span><input name="client_id" value="<?= e((string) ($d['client_id'] ?? '')) ?>" placeholder="123…apps.googleusercontent.com" autocomplete="off" spellcheck="false"></label>
            <label class="fld"><span class="label">Client Secret<?= !empty($d['client_secret']) ? ' (tersimpan; isi hanya untuk mengganti)' : '' ?></span><input name="client_secret" type="password" autocomplete="new-password" spellcheck="false" placeholder="<?= !empty($d['client_secret']) ? '••••••••' : 'GOCSPX-…' ?>"></label>
            <button class="btn btn--outline" type="submit"><?= icon('check') ?>Simpan</button>
          </form>

          <?php if (!empty($d['client_id']) && !empty($d['client_secret']) && !empty($d['folder'])): ?>
          <form method="post" class="mt-form"><?= token_field() ?><input type="hidden" name="aksi" value="gd_sambung">
            <button class="btn btn--primary" type="submit"><?= icon('cloud') ?><?= $sambung ? 'Sambungkan ulang dengan Google' : 'Sambungkan dengan Google' ?></button>
          </form>
          <?php endif; ?>
          <?php if ($sambung): ?>
          <form method="post" data-confirm="Putuskan Google Drive? Lampiran baru akan kembali disimpan di situs. Berkas yang sudah ada di Drive tidak terhapus." class="mt-form"><?= token_field() ?><input type="hidden" name="aksi" value="gd_putus">
            <button class="btn btn--ghost" type="submit"><?= icon('close') ?>Putuskan</button>
          </form>
          <?php endif; ?>
        </section>

        <section class="box">
          <div class="box__head"><div>
            <h2 class="box__title">Cara menyambungkan</h2>
            <p class="label mute">Dilakukan sekali oleh pemilik folder Drive, ±10 menit</p>
          </div></div>
          <ol class="langkah">
            <li><b>Buat proyek Google Cloud.</b> Buka <a href="https://console.cloud.google.com/projectcreate" target="_blank" rel="noreferrer">console.cloud.google.com</a> dengan akun Google pemilik folder, buat proyek baru (nama bebas, mis. "Situs GKI KP"). Gratis, tidak perlu kartu kredit.</li>
            <li><b>Nyalakan Google Drive API.</b> Buka <a href="https://console.cloud.google.com/apis/library/drive.googleapis.com" target="_blank" rel="noreferrer">halaman Google Drive API</a> lalu klik <i>Enable</i>.</li>
            <li><b>Atur layar izin.</b> Buka <a href="https://console.cloud.google.com/auth/overview" target="_blank" rel="noreferrer">Google Auth Platform</a> → <i>Get started</i>: isi nama aplikasi dan email, pilih <i>External</i>. Lalu di <i>Audience</i> klik <i>Publish app</i> agar sambungan tidak putus setiap 7 hari.</li>
            <li><b>Buat Client ID.</b> Di <i>Clients</i> → <i>Create client</i> → jenis <i>Web application</i>. Pada <i>Authorized redirect URIs</i> tambahkan persis alamat ini:<br><code><?= e(gd_redirect()) ?></code><br>Simpan, lalu salin <i>Client ID</i> dan <i>Client Secret</i>.</li>
            <li><b>Isi formulir di atas</b> (tautan folder, Client ID, Client Secret), klik <i>Simpan</i>, lalu <i>Sambungkan dengan Google</i>. Masuk dengan akun pemilik folder. Bila muncul "Google belum memverifikasi aplikasi ini", klik <i>Lanjutan</i> → <i>Buka … (tidak aman)</i>; itu aplikasi milik Anda sendiri.</li>
          </ol>
          <p class="mute fld__hint">Setelah tersambung, tombol Unggah lampiran di form warta langsung menyimpan PDF ke folder itu dan membuatnya bisa dibuka siapa saja yang memiliki tautannya. Gambar artikel tetap disimpan di situs.</p>
        </section>
        <?php
    });
    exit;
}

/* ================================================================== */
/* Halaman: Akun                                                       */
/* ================================================================== */
if ($p === 'akun') {
    $users = $isPic ? [] : $pdo->query('SELECT id, username, created_at, role FROM users ORDER BY id')->fetchAll();

    admin_page($isPic ? 'Akun <i>PIC</i>' : 'Akun <i>admin</i>', 'akun', function () use ($users, $user, $isPic) {
        ?>
        <div class="cols">
          <section class="box">
            <h2 class="box__title">Ganti kata sandi</h2>
            <form method="post" class="stack mt">
              <?= token_field() ?><input type="hidden" name="aksi" value="password">
              <input type="text" name="username" value="<?= e($user['username']) ?>" autocomplete="username" hidden>
              <label class="fld"><span class="label">Kata sandi lama</span><input name="lama" type="password" required autocomplete="current-password"></label>
              <label class="fld"><span class="label">Kata sandi baru (min. 8 karakter)</span><input name="baru" type="password" required minlength="8" autocomplete="new-password"></label>
              <label class="fld"><span class="label">Ulangi kata sandi baru</span><input name="baru2" type="password" required minlength="8" autocomplete="new-password"></label>
              <button class="btn btn--primary" type="submit">Simpan kata sandi</button>
            </form>
          </section>

          <?php if (!$isPic): ?>
          <section class="box">
            <h2 class="box__title">Admin &amp; PIC</h2>
            <p class="label mute">PIC hanya bisa membuka menu Input presensi dan mengganti kata sandinya</p>
            <ul class="users">
              <?php foreach ($users as $u): ?>
                <li>
                  <span class="users__avatar"><?= e(strtoupper(utf8_substr($u['username'], 0, 1))) ?></span>
                  <span><?= e($u['username']) ?><?= (int) $u['id'] === (int) $user['id'] ? ' <i class="mute">(Anda)</i>' : '' ?><small class="label mute"><?= e(ROLES[$u['role']] ?? 'Admin') ?> · Sejak <?= e(tanggal(substr($u['created_at'], 0, 10), true)) ?></small></span>
                  <?php if ((int) $u['id'] !== (int) $user['id']): ?>
                    <form method="post" data-confirm="Hapus akun <?= e($u['username']) ?>?"><?= token_field() ?><input type="hidden" name="aksi" value="user_hapus"><input type="hidden" name="id" value="<?= (int) $u['id'] ?>">
                      <button class="iconbtn iconbtn--danger" title="Hapus" aria-label="Hapus akun <?= e($u['username']) ?>"><?= icon('trash') ?></button>
                    </form>
                  <?php endif; ?>
                </li>
              <?php endforeach; ?>
            </ul>
            <form method="post" class="stack mt">
              <?= token_field() ?><input type="hidden" name="aksi" value="user_tambah">
              <label class="fld"><span class="label">Nama pengguna baru</span><input name="username" required pattern="[a-zA-Z0-9._\-]{3,40}" autocomplete="off"></label>
              <label class="fld"><span class="label">Kata sandi awal (min. 8 karakter)</span><input name="password" type="password" required minlength="8" autocomplete="new-password"></label>
              <label class="fld"><span class="label">Peran</span>
                <select name="role" required>
                  <?php foreach (ROLES as $k => $v): ?><option value="<?= e($k) ?>"<?= $k === 'pic' ? ' selected' : '' ?>><?= e($v) ?></option><?php endforeach; ?>
                </select></label>
              <button class="btn btn--outline" type="submit"><?= icon('plus') ?>Tambah akun</button>
            </form>
          </section>
          <?php endif; ?>
        </div>
        <?php
    });
    exit;
}
