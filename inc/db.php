<?php
declare(strict_types=1);

/**
 * Database presensi (SQLite).
 * Berkas database: storage/presensi.sqlite, dibuat otomatis saat pertama dipakai.
 * Folder storage/ tidak bisa diakses dari browser (lihat .htaccess & router.php).
 */

const DB_FILE = __DIR__ . '/../storage/presensi.sqlite';

/** Kelompok kegiatan yang dipakai untuk grafik & rata-rata kebaktian Minggu */
const KELOMPOK_MINGGU = 'Kebaktian Minggu';

function db(): PDO
{
    static $pdo = null;
    if ($pdo) return $pdo;

    $dir = dirname(DB_FILE);
    if (!is_dir($dir) && !@mkdir($dir, 0750, true)) {
        throw new RuntimeException('Folder storage/ tidak bisa dibuat.');
    }
    if (!is_writable($dir)) {
        throw new RuntimeException('Folder storage/ tidak bisa ditulisi.');
    }

    $pdo = new PDO('sqlite:' . DB_FILE, null, null, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
    $pdo->exec('PRAGMA foreign_keys = ON');
    $pdo->exec('PRAGMA busy_timeout = 5000');
    db_migrate($pdo);
    return $pdo;
}

function db_migrate(PDO $pdo): void
{
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS users (
            id            INTEGER PRIMARY KEY AUTOINCREMENT,
            username      TEXT NOT NULL UNIQUE COLLATE NOCASE,
            password_hash TEXT NOT NULL,
            created_at    TEXT NOT NULL DEFAULT (datetime('now', 'localtime'))
        );
        CREATE TABLE IF NOT EXISTS kegiatan (
            id       INTEGER PRIMARY KEY AUTOINCREMENT,
            nama     TEXT NOT NULL,
            kelompok TEXT NOT NULL,
            urutan   INTEGER NOT NULL DEFAULT 0,
            aktif    INTEGER NOT NULL DEFAULT 1
        );
        CREATE TABLE IF NOT EXISTS presensi (
            id           INTEGER PRIMARY KEY AUTOINCREMENT,
            tanggal      TEXT NOT NULL,
            kegiatan_id  INTEGER NOT NULL REFERENCES kegiatan(id) ON DELETE RESTRICT,
            jumlah       INTEGER NOT NULL CHECK (jumlah >= 0),
            catatan      TEXT NOT NULL DEFAULT '',
            dicatat_oleh TEXT NOT NULL DEFAULT '',
            updated_at   TEXT NOT NULL DEFAULT (datetime('now', 'localtime')),
            UNIQUE (tanggal, kegiatan_id)
        );
        CREATE INDEX IF NOT EXISTS presensi_tanggal ON presensi (tanggal);
        CREATE TABLE IF NOT EXISTS login_attempts (
            ip TEXT NOT NULL,
            at INTEGER NOT NULL
        );
    ");

    // Daftar kegiatan awal diambil dari inc/data.php (hanya sekali, saat tabel masih kosong).
    // Setelah itu kegiatan diatur dari menu Kegiatan di dashboard.
    if ((int) $pdo->query('SELECT COUNT(*) FROM kegiatan')->fetchColumn() === 0) {
        global $sundayServices, $categoricalServices, $persekutuan;
        $ins = $pdo->prepare('INSERT INTO kegiatan (nama, kelompok, urutan) VALUES (?, ?, ?)');
        $n = 0;
        foreach ($sundayServices as $s) $ins->execute(['Kebaktian ' . $s['name'], KELOMPOK_MINGGU, ++$n]);
        foreach ($categoricalServices as $c) $ins->execute([$c['name'], 'Ibadah Kategorial', ++$n]);
        foreach ($persekutuan as $k) {
            foreach ($k['groups'] as $g) $ins->execute([$g['name'], $k['komisi'], ++$n]);
        }
    }
}
