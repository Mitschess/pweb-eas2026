<?php
declare(strict_types=1);

/* Simpanan data dari luar (mis. daftar video YouTube) di tabel cache_luar, dibuat otomatis saat pertama kali ditulis. */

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
