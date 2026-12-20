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
    db_migrasi_sekali($conn, 'kategori-artikel-lama', 'db_migrate_kategori_artikel'); // kategori seperti situs lama (20 Desember 2026)
    if (!db_has_table($conn, 'media')) { // dibuat dalam satu transaksi bersama kolom isi, jadi satu pengecekan cukup
        db_migrate_konten($conn); // warta & artikel ditulis langsung di situs, dengan gambar/PDF unggahan (20 Desember 2026)
    }
    db_migrasi_sekali($conn, 'gambar-artikel-webp', 'db_migrate_gambar_webp'); // foto artikel lama kini .webp (20 Desember 2026)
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

/**
 * Warta awal: [tanggal Minggu, judul, tautan PDF]. Diisi hanya saat tabel warta baru dibuat;
 * setelah itu warta diatur dari menu Warta di dashboard.
 */
const WARTA_AWAL = [
    ['2026-10-18', 'Warta Jemaat No. 786/XXII/18 Okt 2026', 'https://gkikemangpratama.org/warta/warta_210509_1620522287.pdf'],
    ['2026-10-25', 'Warta Jemaat No. 787/XXII/25 Okt 2026', 'https://gkikemangpratama.org/warta/warta_210509_1620522287.pdf'],
    ['2026-11-01', 'Warta Jemaat No. 788/XXII/01 Nov 2026', 'https://gkikemangpratama.org/warta/warta_210516_1621121788.pdf'],
    ['2026-11-08', 'Warta Jemaat No. 789/XXII/08 Nov 2026', 'https://gkikemangpratama.org/warta/warta_210820_1629466183.pdf'],
    ['2026-11-15', 'Warta Jemaat No. 790/XXII/15 Nov 2026', 'https://gkikemangpratama.org/warta/warta_220403_1648957972.pdf'],
];

/** Membuat tabel warta (judul, tanggal Minggu, tautan PDF) dan mengisi warta awal. */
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
        if ((int) $pdo->query('SELECT COUNT(*) FROM warta')->fetchColumn() === 0) {
            $ins = $pdo->prepare('INSERT INTO warta (tanggal, judul, file_pdf, updated_at) VALUES (?, ?, ?, ?)');
            foreach (WARTA_AWAL as [$tgl, $judul, $pdf]) {
                $ins->execute([$tgl, $judul, $pdf, db_now()]);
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

/** Kategori artikel. Filter di halaman Artikel memakai daftar ini. */
/** Kategori artikel, sama seperti di situs lama (menu Renungan + Artikel: Kerohanian, Keluarga, Kesehatan, Umum) */
const ARTIKEL_KATEGORI = ['Renungan', 'Kerohanian', 'Keluarga', 'Kesehatan', 'Umum'];
/** cat_id di alamat situs lama → kategori */
const ARTIKEL_KATEGORI_LAMA = [21 => 'Renungan', 11 => 'Kerohanian', 12 => 'Keluarga', 13 => 'Kesehatan', 14 => 'Umum'];

/**
 * Artikel awal: [kategori, judul, tautan], urut seperti di halaman (paling atas dulu).
 * Diisi hanya saat tabel artikel baru dibuat; setelah itu diatur dari menu Artikel di dashboard.
 */
const ARTIKEL_AWAL = [
    ['Renungan', 'Pemberita yang Rendah Hati', 'https://gkikemangpratama.org/artikel/detail/cat_id/21/id/107.html'],
    ['Renungan', 'Peka dan Hidup dalam Pembaruan', 'https://gkikemangpratama.org/artikel/detail/cat_id/21/id/106.html'],
    ['Renungan', 'Ruang untuk Bersekutu', 'https://gkikemangpratama.org/artikel/detail/cat_id/21/id/105.html'],
    ['Kerohanian', 'Membangun Gereja yang Beriman kepada Kristus', 'https://gkikemangpratama.org/artikel/detail/cat_id/11/id/35.html'],
    ['Kerohanian', 'Rabu Abu: Mengembalikan Tanda Pertobatan', 'https://gkikemangpratama.org/artikel/detail/cat_id/11/id/28.html'],
    ['Kerohanian', 'Tobat atau Kumat?', 'https://gkikemangpratama.org/artikel/detail/cat_id/11/id/32.html'],
    ['Keluarga', 'Masihkah Keluarga Menjadi Tempat Menabur Asa?', 'https://gkikemangpratama.org/artikel/detail/cat_id/12/id/27.html'],
    ['Keluarga', '“Tolong, Dengarkan Aku…”', 'https://gkikemangpratama.org/artikel/detail/cat_id/12/id/31.html'],
    ['Kesehatan', 'Apakah Penyakit Jantung Itu?', 'https://gkikemangpratama.org/artikel/detail/cat_id/13/id/67.html'],
    ['Umum', 'Eco Festival', 'https://gkikemangpratama.org/artikel/detail/cat_id/14/id/83.html'],
];

/** Membuat tabel artikel (kategori, judul, tautan) dan mengisi artikel awal. */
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
        if ((int) $pdo->query('SELECT COUNT(*) FROM artikel')->fetchColumn() === 0) {
            $ins = $pdo->prepare('INSERT INTO artikel (kategori, judul, tautan, urutan, updated_at) VALUES (?, ?, ?, ?, ?)');
            foreach (ARTIKEL_AWAL as $i => [$kat, $judul, $url]) {
                $ins->execute([$kat, $judul, $url, ($i + 1) * 10, db_now()]);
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

/**
 * Warta dan artikel ditulis di situs ini (editor di dashboard), bukan lagi tautan ke situs lama
 * yang sudah mati. Menambah kolom isi (HTML yang sudah disaring), penulis, tanggal, gambar sampul,
 * tabel media (gambar & PDF unggahan, disimpan base64 karena Vercel tidak punya penyimpanan berkas),
 * lalu mengisi artikel lama dari arsipnya (database/arsip-artikel.json).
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

        // Artikel lama: isi dari arsip situs lama, dicocokkan lewat tautannya
        $file = __DIR__ . '/../database/arsip-artikel.json';
        $arsip = is_file($file) ? json_decode((string) file_get_contents($file), true) : null;
        if (is_array($arsip)) {
            $upd = $pdo->prepare("UPDATE artikel SET isi = ?, penulis = ?, tanggal = ?, gambar = ? WHERE tautan = ? AND isi = ''");
            foreach ($arsip as $a) {
                if (!is_array($a) || empty($a['tautan']) || empty($a['isi'])) continue;
                $upd->execute([(string) $a['isi'], (string) ($a['penulis'] ?? ''), (string) ($a['tanggal'] ?? ''), (string) ($a['gambar'] ?? ''), (string) $a['tautan']]);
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

/** Artikel dari situs lama mendapat kategorinya semula (dari cat_id di tautannya); kategori lain yang tidak dikenal menjadi Umum */
function db_migrate_kategori_artikel(PDO $pdo): void
{
    $upd = $pdo->prepare('UPDATE artikel SET kategori = ? WHERE tautan LIKE ?');
    foreach (ARTIKEL_KATEGORI_LAMA as $cat => $kat) {
        $upd->execute([$kat, '%/cat_id/' . $cat . '/%']);
    }
    $in = implode(', ', array_fill(0, count(ARTIKEL_KATEGORI), '?'));
    $pdo->prepare("UPDATE artikel SET kategori = 'Umum' WHERE kategori NOT IN ($in)")->execute(ARTIKEL_KATEGORI);
}

/** Gambar artikel lama dipindah dari .jpg ke .webp (berkasnya diganti di assets/artikel/) */
function db_migrate_gambar_webp(PDO $pdo): void
{
    $st = $pdo->query("SELECT id, gambar FROM artikel WHERE gambar LIKE '%assets/artikel/%.jpg'");
    $upd = $pdo->prepare('UPDATE artikel SET gambar = ? WHERE id = ?');
    foreach ($st->fetchAll() as $r) {
        $upd->execute([preg_replace('/\.jpg$/', '.webp', (string) $r['gambar']), $r['id']]);
    }
}

/** Semua artikel untuk halaman publik dan dashboard, urut seperti di halaman */
function artikel_semua(): array
{
    return db()->query('SELECT id, kategori, judul, tautan, urutan, penulis, tanggal, gambar, isi, dibuat_oleh, updated_at FROM artikel ORDER BY urutan, id')->fetchAll();
}

/** Warta terbaru untuk halaman publik, urut dari tanggal terbaru */
function warta_terbaru(int $limit = 0): array
{
    $sql = 'SELECT id, tanggal, judul, file_pdf, isi FROM warta ORDER BY tanggal DESC, id DESC' . ($limit > 0 ? ' LIMIT ' . $limit : '');
    return db()->query($sql)->fetchAll();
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
