<?php
declare(strict_types=1);

/* Simpanan data dari luar (YouTube, Instagram) di tabel cache_luar, dan pengaturan situs di tabel pengaturan.
   Kedua tabel dibuat otomatis saat pertama kali ditulis. */

function cache_luar_baca(string $kunci): ?array
{
    try {
        $st = db()->prepare('SELECT isi, waktu FROM cache_luar WHERE kunci = ?');
        $st->execute([$kunci]);
        $row = $st->fetch();
    } catch (Throwable $e) {
        return null; // tabel belum ada: dibuat saat menulis
    }
    if (!$row) return null;
    $data = json_decode((string) $row['isi'], true);
    return is_array($data) ? ['data' => $data, 'waktu' => (int) $row['waktu']] : null;
}

function cache_luar_tulis(string $kunci, array $data, ?int $waktu = null): void
{
    $pdo = db();
    $sql = 'INSERT INTO cache_luar (kunci, isi, waktu) VALUES (?, ?, ?) ON CONFLICT (kunci) DO UPDATE SET isi = excluded.isi, waktu = excluded.waktu';
    $arg = [$kunci, json_encode($data, JSON_UNESCAPED_UNICODE), $waktu ?? time()];
    try {
        $pdo->prepare($sql)->execute($arg);
    } catch (Throwable $e) {
        try {
            $pdo->exec('CREATE TABLE IF NOT EXISTS cache_luar (kunci TEXT PRIMARY KEY, isi TEXT NOT NULL, waktu INTEGER NOT NULL DEFAULT 0)');
            if (db_is_pg($pdo)) $pdo->exec('ALTER TABLE cache_luar ENABLE ROW LEVEL SECURITY');
            $pdo->prepare($sql)->execute($arg);
        } catch (Throwable $e2) {
            error_log('Cache gagal disimpan: ' . $e2->getMessage());
        }
    }
}

/** Pengaturan situs (mis. token Instagram); null bila belum ada */
function pengaturan(string $kunci): ?string
{
    try {
        $st = db()->prepare('SELECT nilai FROM pengaturan WHERE kunci = ?');
        $st->execute([$kunci]);
        $v = $st->fetchColumn();
        return $v === false ? null : (string) $v;
    } catch (Throwable $e) {
        return null;
    }
}

function pengaturan_simpan(string $kunci, ?string $nilai): void
{
    $pdo = db();
    if ($nilai === null) {
        try { $pdo->prepare('DELETE FROM pengaturan WHERE kunci = ?')->execute([$kunci]); } catch (Throwable $e) { /* belum ada */ }
        return;
    }
    $sql = 'INSERT INTO pengaturan (kunci, nilai, diubah) VALUES (?, ?, ?) ON CONFLICT (kunci) DO UPDATE SET nilai = excluded.nilai, diubah = excluded.diubah';
    $arg = [$kunci, $nilai, date('Y-m-d H:i:s')];
    try {
        $pdo->prepare($sql)->execute($arg);
    } catch (Throwable $e) {
        $pdo->exec("CREATE TABLE IF NOT EXISTS pengaturan (kunci TEXT PRIMARY KEY, nilai TEXT NOT NULL, diubah TEXT NOT NULL DEFAULT '')");
        if (db_is_pg($pdo)) $pdo->exec('ALTER TABLE pengaturan ENABLE ROW LEVEL SECURITY');
        $pdo->prepare($sql)->execute($arg);
    }
}

/** GET JSON dari layanan luar; null bila gagal. $kode menerima kode HTTP. */
function ambil_json(string $url, ?int &$kode = null, int $timeout = 5): ?array
{
    $kode = 0;
    $isi = '';
    if (function_exists('curl_init')) {
        $ch = curl_init($url);
        curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => $timeout, CURLOPT_CONNECTTIMEOUT => 3]);
        $isi = (string) curl_exec($ch);
        $kode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    } else {
        $isi = (string) @file_get_contents($url, false, stream_context_create(['http' => ['timeout' => $timeout, 'ignore_errors' => true]]));
        $kode = isset($http_response_header[0]) && preg_match('/\s(\d{3})\s/', $http_response_header[0], $m) ? (int) $m[1] : 0;
    }
    $j = json_decode($isi, true);
    return is_array($j) ? $j : null;
}
