<?php
declare(strict_types=1);

/**
 * Database presensi.
 *
 * - DATABASE_URL diisi (PostgreSQL, mis. Supabase): data disimpan di sana. Wajib di Vercel,
 *   karena sistem berkas Vercel hanya bisa dibaca.
 * - DATABASE_URL kosong: SQLite di storage/presensi.sqlite (komputer sendiri).
 *
 * Pengaturan dibaca dari Environment Variables, atau dari inc/config.local.php
 * (salin dari inc/config.example.php). Tabel dibuat otomatis saat pertama dipakai.
 */

const DB_FILE = __DIR__ . '/../storage/presensi.sqlite';

/** Kelompok kegiatan yang dipakai untuk grafik & rata-rata kebaktian Minggu */
const KELOMPOK_MINGGU = 'Kebaktian Umum';

/**
 * Rincian kehadiran tiap kegiatan: peran × pria/wanita (mengikuti formulir presensi kertas).
 * Disimpan sebagai JSON di presensi.rincian, mis. {"penatua":[2,1],"jemaat":[40,52]}.
 * presensi.jumlah tetap berisi totalnya, jadi grafik dan rekap tidak berubah.
 */
const PERAN = [
    'penatua'    => 'Penatua',
    'pemusik'    => 'Pemusik',
    'pemandu'    => 'Pemandu Pujian',
    'jemaat'     => 'Jemaat',
    'simpatisan' => 'Simpatisan',
];

/** Label peran untuk satu kegiatan: di Sekolah Minggu, "Penatua" diganti "Guru Sekolah Minggu" */
function peran_list(string $namaKegiatan): array
{
    $list = PERAN;
    if (stripos($namaKegiatan, 'sekolah minggu') !== false) $list['penatua'] = 'Guru Sekolah Minggu';
    return $list;
}

/** JSON rincian → [peran => [pria, wanita]] (kosong untuk data lama yang hanya punya total) */
function rincian_parse(?string $json): array
{
    $d = $json ? json_decode($json, true) : null;
    if (!is_array($d)) return [];
    $out = [];
    foreach (PERAN as $k => $_) {
        if (isset($d[$k]) && is_array($d[$k])) $out[$k] = [(int) ($d[$k][0] ?? 0), (int) ($d[$k][1] ?? 0)];
    }
    return $out;
}

/**
 * Daftar kegiatan awal: [nama, kelompok]. Diisi ke tabel kegiatan hanya saat tabelnya
 * masih kosong. Setelah itu kegiatan diatur dari menu Kegiatan di dashboard
 * (tambah, ubah, nonaktifkan, urutkan, hapus bila belum punya data).
 */
const KEGIATAN_TETAP = [
    ['Kebaktian 1', KELOMPOK_MINGGU],
    ['Kebaktian 2', KELOMPOK_MINGGU],
    ['Kebaktian 3', KELOMPOK_MINGGU],
    ['Sekolah Minggu', 'Komisi Anak'],
    ['Ibadah Remaja', 'Komisi Remaja'],
    ['Kebersamaan', 'Komisi Pemuda'],
    ['Growth', 'Komisi Pemuda'],
    ['Ibadah Pemuda', 'Komisi Pemuda'],
    ['Persekutuan Wanita', 'Komisi Dewasa'],
    ['Persekutuan Pria', 'Komisi Dewasa'],
    ['Bincang Jemaat', 'Komisi Dewasa'],
    ['Sabtu Berbagi', 'Komisi Dewasa'],
    ['Persekutuan Jemaat Senior', 'Komisi Jemaat Senior'],
];

/** Pengaturan: Environment Variable dulu, lalu inc/config.local.php */
function config(string $key): string
{
    $v = getenv($key);
    if (is_string($v) && trim($v) !== '') return trim($v);

    static $local = null;
    if ($local === null) {
        $file = __DIR__ . '/config.local.php';
        $local = is_file($file) ? (array) (require $file) : [];
    }
    return trim((string) ($local[$key] ?? ''));
}

/** DATABASE_URL, atau POSTGRES_URL (nama yang dipakai integrasi Supabase di Vercel) */
function database_url(): string
{
    return config('DATABASE_URL') ?: config('POSTGRES_URL');
}

function on_vercel(): bool
{
    return (bool) getenv('VERCEL');
}

function db(): PDO
{
    static $pdo = null;
    if ($pdo) return $pdo;

    $url = database_url();
    $conn = $url !== '' ? db_connect_pg($url) : db_connect_sqlite();

    if (!db_ready($conn)) {
        db_migrate($conn);
    }
    if (!db_has_table($conn, 'warta')) {
        db_migrate_warta($conn); // tabel warta ditambahkan belakangan (13 Desember 2026)
    }
    if (!db_has_column($conn, 'users', 'role')) {
        // peran akun ditambahkan belakangan (20 Desember 2026): 'admin' (semua menu) atau 'pic' (hanya input presensi)
        $conn->exec("ALTER TABLE users ADD COLUMN role TEXT NOT NULL DEFAULT 'admin'");
    }
    if (!db_has_table($conn, 'artikel')) {
        db_migrate_artikel($conn); // tabel artikel ditambahkan belakangan (20 Desember 2026)
    }
    if (!db_has_table($conn, 'media')) { // dibuat dalam satu transaksi bersama kolom isi, jadi satu pengecekan cukup
        db_migrate_konten($conn); // warta & artikel ditulis langsung di situs, dengan gambar/PDF unggahan (20 Desember 2026)
    }
    if (!db_has_column($conn, 'warta', 'terbit')) {
        db_migrate_terbit($conn); // tulisan bisa dijadwalkan tampil (24 Desember 2026)
    }
    db_migrasi_sekali($conn, 'hapus-konten-situs-lama', 'db_hapus_konten_lama'); // warta & artikel bawaan situs lama dibuang
    if (!db_has_column($conn, 'presensi', 'rincian')) {
        db_migrate_rincian($conn); // rincian peran × pria/wanita (Desember 2026)
    }
    // kategori "Kebaktian Minggu" berganti nama menjadi "Kebaktian Umum" (20 Desember 2026)
    db_migrasi_sekali($conn, 'kategori-kebaktian-umum', fn(PDO $pdo) => $pdo
        ->prepare('UPDATE kegiatan SET kelompok = ? WHERE kelompok = ?')->execute([KELOMPOK_MINGGU, 'Kebaktian Minggu']));

    return $pdo = $conn;
}

function db_is_pg(PDO $pdo): bool
{
    return $pdo->getAttribute(PDO::ATTR_DRIVER_NAME) === 'pgsql';
}

function db_connect_pg(string $url): PDO
{
    if (!extension_loaded('pdo_pgsql')) {
        throw new RuntimeException('Ekstensi PHP pdo_pgsql belum aktif.');
    }
    $u = parse_url($url);
    if (!$u || !in_array($u['scheme'] ?? '', ['postgres', 'postgresql'], true) || empty($u['host'])) {
        throw new RuntimeException('DATABASE_URL tidak valid (harus diawali postgresql://).');
    }
    parse_str($u['query'] ?? '', $q);
    $ssl = in_array($q['sslmode'] ?? '', ['disable', 'allow', 'prefer', 'require', 'verify-ca', 'verify-full'], true) ? $q['sslmode'] : 'require';
    $name = ltrim(rawurldecode($u['path'] ?? ''), '/') ?: 'postgres';
    $dsn = 'pgsql:host=' . $u['host'] . ';port=' . ($u['port'] ?? 5432) . ';dbname=' . $name . ';sslmode=' . $ssl . ';connect_timeout=10';

    return new PDO($dsn, rawurldecode($u['user'] ?? ''), rawurldecode($u['pass'] ?? ''), [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        // Tanpa prepared statement di server: aman untuk connection pooler Supabase (mode transaksi)
        PDO::ATTR_EMULATE_PREPARES => true,
    ]);
}

function db_connect_sqlite(): PDO
{
    if (on_vercel()) {
        throw new RuntimeException('DATABASE_URL belum diatur. Di Vercel data tidak bisa disimpan sebagai berkas.');
    }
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
    return $pdo;
}

/** Tabel terakhir yang dibuat migrasi sudah ada? (satu kueri ringan per permintaan) */
function db_has_table(PDO $pdo, string $table): bool
{
    try {
        $pdo->query("SELECT 1 FROM $table LIMIT 1");
        return true;
    } catch (PDOException) {
        return false;
    }
}

function db_has_column(PDO $pdo, string $table, string $column): bool
{
    try {
        $pdo->query("SELECT $column FROM $table LIMIT 1");
        return true;
    } catch (PDOException) {
        return false;
    }
}

/**
 * Sekali jalan per database (penandanya kolom presensi.rincian):
 * - menambah kolom rincian (JSON peran × pria/wanita);
 * - merapikan nama kebaktian Minggu: "Kebaktian Umum 1" / "Kebaktian Kebaktian Umum 1" → "Kebaktian 1";
 * - menghapus kategori "Ibadah Kategorial" beserta kegiatan dan data presensinya.
 */
function db_migrate_rincian(PDO $pdo): void
{
    $pg = db_is_pg($pdo);
    $pdo->beginTransaction();
    try {
        if ($pg) {
            $pdo->query('SELECT pg_advisory_xact_lock(471100)');
        }
        // Cek tanpa memicu error: di PostgreSQL satu error membatalkan seluruh transaksi (25P02),
        // jadi db_has_column() (SELECT yang gagal) tidak boleh dipakai di dalam transaksi.
        if (!db_column_exists($pdo, 'presensi', 'rincian')) { // bisa saja sudah dibuat permintaan lain
            $pdo->exec('ALTER TABLE presensi ADD COLUMN rincian TEXT');

            $st = $pdo->prepare('SELECT id, nama FROM kegiatan WHERE kelompok IN (?, ?)');
            $st->execute([KELOMPOK_MINGGU, 'Kebaktian Minggu']);
            $upd = $pdo->prepare('UPDATE kegiatan SET nama = ? WHERE id = ?');
            foreach ($st->fetchAll() as $k) {
                if (preg_match('/^\s*(?:kebaktian\s+)+umum\s+(\d+)\s*$/i', $k['nama'], $m)) {
                    $upd->execute(['Kebaktian ' . $m[1], $k['id']]);
                }
            }

            $kat = 'Ibadah Kategorial';
            $pdo->prepare('DELETE FROM presensi WHERE kegiatan_id IN (SELECT id FROM kegiatan WHERE kelompok = ?)')->execute([$kat]);
            $pdo->prepare('DELETE FROM kegiatan WHERE kelompok = ?')->execute([$kat]);
        }
        $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    }
}

function db_ready(PDO $pdo): bool
{
    try {
        $pdo->query('SELECT 1 FROM sesi LIMIT 1');
        $pdo->query('SELECT 1 FROM kegiatan LIMIT 1');
        return true;
    } catch (PDOException) {
        return false;
    }
}

function db_migrate(PDO $pdo): void
{
    $pg = db_is_pg($pdo);
    $id = $pg ? 'INTEGER GENERATED BY DEFAULT AS IDENTITY PRIMARY KEY' : 'INTEGER PRIMARY KEY AUTOINCREMENT';
    $big = $pg ? 'BIGINT' : 'INTEGER';
    $tables = ['users', 'kegiatan', 'presensi', 'login_attempts', 'sesi'];

    $sql = [
        "CREATE TABLE IF NOT EXISTS users (
            id            $id,
            username      TEXT NOT NULL,
            password_hash TEXT NOT NULL,
            created_at    TEXT NOT NULL DEFAULT '',
            role          TEXT NOT NULL DEFAULT 'admin'
        )",
        'CREATE UNIQUE INDEX IF NOT EXISTS users_username ON users (lower(username))',
        "CREATE TABLE IF NOT EXISTS kegiatan (
            id       $id,
            nama     TEXT NOT NULL,
            kelompok TEXT NOT NULL,
            urutan   INTEGER NOT NULL DEFAULT 0,
            aktif    INTEGER NOT NULL DEFAULT 1
        )",
        "CREATE TABLE IF NOT EXISTS presensi (
            id           $id,
            tanggal      TEXT NOT NULL,
            kegiatan_id  INTEGER NOT NULL,
            jumlah       INTEGER NOT NULL CHECK (jumlah >= 0),
            catatan      TEXT NOT NULL DEFAULT '',
            dicatat_oleh TEXT NOT NULL DEFAULT '',
            updated_at   TEXT NOT NULL DEFAULT '',
            rincian      TEXT,
            UNIQUE (tanggal, kegiatan_id)
        )",
        'CREATE INDEX IF NOT EXISTS presensi_tanggal ON presensi (tanggal)',
        "CREATE TABLE IF NOT EXISTS login_attempts (
            ip    TEXT NOT NULL,
            waktu $big NOT NULL
        )",
        'CREATE INDEX IF NOT EXISTS login_attempts_ip ON login_attempts (ip)',
        "CREATE TABLE IF NOT EXISTS sesi (
            id     TEXT PRIMARY KEY,
            data   TEXT NOT NULL,
            diubah $big NOT NULL
        )",
    ];

    if ($pg) {
        // Supabase membuka tabel di skema public lewat API-nya. Row Level Security tanpa aturan
        // menutup akses itu; situs ini tetap bisa membaca karena tersambung sebagai pemilik tabel.
        foreach ($tables as $t) $sql[] = "ALTER TABLE $t ENABLE ROW LEVEL SECURITY";
    }

    $pdo->beginTransaction();
    try {
        if ($pg) {
            $pdo->query('SELECT pg_advisory_xact_lock(471100)');
        }

        foreach ($sql as $s) {
            $pdo->exec($s);
        }

        if ((int) $pdo->query('SELECT COUNT(*) FROM kegiatan')->fetchColumn() === 0) {
            $ins = $pdo->prepare('INSERT INTO kegiatan (nama, kelompok, urutan) VALUES (?, ?, ?)');
            foreach (KEGIATAN_TETAP as $i => [$nama, $kelompok]) {
                $ins->execute([$nama, $kelompok, $i + 1]);
            }
        }

        $pdo->commit();

    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }

        throw $e;
    }
}

/** Membuat tabel warta (judul, tanggal Minggu, tautan PDF). */
function db_migrate_warta(PDO $pdo): void
{
    $pg = db_is_pg($pdo);
    $id = $pg ? 'INTEGER GENERATED BY DEFAULT AS IDENTITY PRIMARY KEY' : 'INTEGER PRIMARY KEY AUTOINCREMENT';

    $pdo->beginTransaction();
    try {
        if ($pg) {
            $pdo->query('SELECT pg_advisory_xact_lock(471100)');
        }
        $pdo->exec("CREATE TABLE IF NOT EXISTS warta (
            id          $id,
            tanggal     TEXT NOT NULL,
            judul       TEXT NOT NULL,
            file_pdf    TEXT NOT NULL,
            dibuat_oleh TEXT NOT NULL DEFAULT '',
            updated_at  TEXT NOT NULL DEFAULT ''
        )");
        $pdo->exec('CREATE INDEX IF NOT EXISTS warta_tanggal ON warta (tanggal)');
        if ($pg) {
            $pdo->exec('ALTER TABLE warta ENABLE ROW LEVEL SECURITY');
        }
        $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    }
}

/** Kategori artikel. Filter di halaman Artikel memakai daftar ini. */
const ARTIKEL_KATEGORI = ['Renungan', 'Kerohanian', 'Keluarga', 'Kesehatan', 'Umum'];

/** Membuat tabel artikel (kategori, judul, tautan). */
function db_migrate_artikel(PDO $pdo): void
{
    $pg = db_is_pg($pdo);
    $id = $pg ? 'INTEGER GENERATED BY DEFAULT AS IDENTITY PRIMARY KEY' : 'INTEGER PRIMARY KEY AUTOINCREMENT';

    $pdo->beginTransaction();
    try {
        if ($pg) {
            $pdo->query('SELECT pg_advisory_xact_lock(471101)');
        }
        $pdo->exec("CREATE TABLE IF NOT EXISTS artikel (
            id          $id,
            kategori    TEXT NOT NULL,
            judul       TEXT NOT NULL,
            tautan      TEXT NOT NULL,
            urutan      INTEGER NOT NULL DEFAULT 0,
            dibuat_oleh TEXT NOT NULL DEFAULT '',
            updated_at  TEXT NOT NULL DEFAULT ''
        )");
        if ($pg) {
            $pdo->exec('ALTER TABLE artikel ENABLE ROW LEVEL SECURITY');
        }
        $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    }
}

/**
 * Warta dan artikel ditulis di situs ini (editor di dashboard). Menambah kolom isi (HTML yang sudah
 * disaring), penulis, tanggal, gambar sampul, dan tabel media (gambar & PDF unggahan, disimpan base64
 * karena Vercel tidak punya penyimpanan berkas).
 */
function db_migrate_konten(PDO $pdo): void
{
    $pg = db_is_pg($pdo);
    $id = $pg ? 'INTEGER GENERATED BY DEFAULT AS IDENTITY PRIMARY KEY' : 'INTEGER PRIMARY KEY AUTOINCREMENT';

    $pdo->beginTransaction();
    try {
        if ($pg) {
            $pdo->query('SELECT pg_advisory_xact_lock(471102)');
        }
        $cols = [
            ['warta', 'isi'], ['artikel', 'isi'], ['artikel', 'penulis'], ['artikel', 'tanggal'], ['artikel', 'gambar'],
        ];
        foreach ($cols as [$t, $c]) {
            if (!db_column_exists($pdo, $t, $c)) {
                $pdo->exec("ALTER TABLE $t ADD COLUMN $c TEXT NOT NULL DEFAULT ''");
            }
        }
        $pdo->exec("CREATE TABLE IF NOT EXISTS media (
            id          $id,
            nama        TEXT NOT NULL DEFAULT '',
            mime        TEXT NOT NULL,
            ukuran      INTEGER NOT NULL DEFAULT 0,
            data        TEXT NOT NULL,
            dibuat_oleh TEXT NOT NULL DEFAULT '',
            created_at  TEXT NOT NULL DEFAULT ''
        )");
        if ($pg) {
            $pdo->exec('ALTER TABLE media ENABLE ROW LEVEL SECURITY');
        }
        $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    }
}

/** Kolom terbit di warta & artikel: tanggal mulai tampil di situs ('' = langsung tampil) */
function db_migrate_terbit(PDO $pdo): void
{
    $pdo->beginTransaction();
    try {
        if (db_is_pg($pdo)) {
            $pdo->query('SELECT pg_advisory_xact_lock(471102)');
        }
        foreach (['artikel', 'warta'] as $t) {
            if (!db_column_exists($pdo, $t, 'terbit')) {
                $pdo->exec("ALTER TABLE $t ADD COLUMN terbit TEXT NOT NULL DEFAULT ''");
            }
        }
        $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    }
}

/** Seperti db_has_column, tetapi aman dipakai di dalam transaksi PostgreSQL (query gagal membatalkan transaksi) */
function db_column_exists(PDO $pdo, string $table, string $column): bool
{
    if (db_is_pg($pdo)) {
        $st = $pdo->prepare('SELECT 1 FROM information_schema.columns WHERE table_schema = current_schema() AND table_name = ? AND column_name = ?');
        $st->execute([$table, $column]);
        return (bool) $st->fetchColumn();
    }
    foreach ($pdo->query("PRAGMA table_info($table)")->fetchAll() as $c) {
        if (($c['name'] ?? '') === $column) return true;
    }
    return false;
}

/**
 * Menjalankan perubahan data satu kali saja, dicatat di tabel migrasi.
 * Perubahan itu harus aman bila (jarang) berjalan dua kali bersamaan.
 */
function db_migrasi_sekali(PDO $pdo, string $nama, callable $fn): void
{
    try {
        $st = $pdo->prepare('SELECT 1 FROM migrasi WHERE nama = ?');
        $st->execute([$nama]);
        if ($st->fetchColumn()) return;
    } catch (Throwable $e) {
        $pdo->exec("CREATE TABLE IF NOT EXISTS migrasi (nama TEXT PRIMARY KEY, waktu TEXT NOT NULL DEFAULT '')");
        if (db_is_pg($pdo)) $pdo->exec('ALTER TABLE migrasi ENABLE ROW LEVEL SECURITY');
    }
    $fn($pdo);
    $pdo->prepare('INSERT INTO migrasi (nama, waktu) VALUES (?, ?) ON CONFLICT (nama) DO NOTHING')->execute([$nama, date('Y-m-d H:i:s')]);
}

/**
 * Menghapus warta dan artikel yang berasal dari situs lama (gkikemangpratama.org), dikenali dari
 * tautannya. Tulisan yang dibuat di dashboard tidak memakai alamat itu, jadi tidak tersentuh.
 */
function db_hapus_konten_lama(PDO $pdo): void
{
    $lama = ['https://gkikemangpratama.org/%', 'http://gkikemangpratama.org/%'];
    if (db_column_exists($pdo, 'warta', 'file_pdf')) { // database lokal lama belum punya kolom ini
        $pdo->prepare('DELETE FROM warta WHERE file_pdf LIKE ? OR file_pdf LIKE ?')->execute($lama);
    }
    $pdo->prepare('DELETE FROM artikel WHERE tautan LIKE ? OR tautan LIKE ?')->execute($lama);
}

/** Semua artikel untuk dashboard (termasuk yang masih dijadwalkan), urut seperti di halaman */
function artikel_semua(): array
{
    return db()->query('SELECT id, kategori, judul, tautan, urutan, penulis, tanggal, gambar, isi, terbit, dibuat_oleh, updated_at FROM artikel ORDER BY urutan, id')->fetchAll();
}

/** Artikel untuk halaman publik: yang dijadwalkan belum ikut */
function artikel_publik(): array
{
    return array_values(array_filter(artikel_semua(), fn($a) => $a['terbit'] <= date('Y-m-d')));
}

/** Warta terbaru untuk halaman publik (yang dijadwalkan belum ikut), urut dari tanggal terbaru */
function warta_terbaru(int $limit = 0): array
{
    $st = db()->prepare('SELECT id, tanggal, judul, file_pdf, isi FROM warta WHERE terbit <= ? ORDER BY tanggal DESC, id DESC' . ($limit > 0 ? ' LIMIT ' . $limit : ''));
    $st->execute([date('Y-m-d')]);
    return $st->fetchAll();
}

/** Waktu sekarang untuk kolom teks created_at / updated_at */
function db_now(): string
{
    return date('Y-m-d H:i:s');
}

/**
 * Sesi login disimpan di database, bukan berkas: di Vercel setiap permintaan bisa dilayani
 * server yang berbeda, jadi berkas sesi tidak bisa diandalkan.
 */
final class DbSession implements SessionHandlerInterface, SessionUpdateTimestampHandlerInterface
{
    public function __construct(private PDO $pdo, private int $ttl)
    {
    }

    public function open(string $path, string $name): bool
    {
        return true;
    }

    public function close(): bool
    {
        return true;
    }

    public function create_sid(): string
    {
        $id = session_create_id();
        if ($id === false) {
            throw new RuntimeException('Gagal membuat ID sesi.');
        }

        return $id;
    }

    public function read(string $id): string|false
    {
        $st = $this->pdo->prepare('SELECT data FROM sesi WHERE id = ? AND diubah >= ?');
        $st->execute([$id, time() - $this->ttl]);
        $data = $st->fetchColumn();
        return is_string($data) ? (string) base64_decode($data) : '';
    }

    public function write(string $id, string $data): bool
    {
        try {
            $this->pdo->prepare('INSERT INTO sesi (id, data, diubah) VALUES (?, ?, ?)
                                 ON CONFLICT (id) DO UPDATE SET data = excluded.data, diubah = excluded.diubah')
                ->execute([$id, base64_encode($data), time()]);
            return true;
        } catch (Throwable $e) {
            error_log('Sesi gagal disimpan: ' . $e->getMessage());
            return false;
        }
    }

    public function destroy(string $id): bool
    {
        $this->pdo->prepare('DELETE FROM sesi WHERE id = ?')->execute([$id]);
        return true;
    }

    public function gc(int $max_lifetime): int|false
    {
        $st = $this->pdo->prepare('DELETE FROM sesi WHERE diubah < ?');
        $st->execute([time() - $max_lifetime]);
        return $st->rowCount();
    }

    public function validateId(string $id): bool
    {
        $st = $this->pdo->prepare('SELECT 1 FROM sesi WHERE id = ? AND diubah >= ?');
        $st->execute([$id, time() - $this->ttl]);
        return (bool) $st->fetchColumn();
    }

    public function updateTimestamp(string $id, string $data): bool
    {
        try {
            $this->pdo->prepare('UPDATE sesi SET diubah = ? WHERE id = ?')->execute([time(), $id]);
            return true;
        } catch (Throwable $e) {
            error_log('Sesi gagal diperbarui: ' . $e->getMessage());
            return false;
        }
    }
}
