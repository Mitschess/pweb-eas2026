<?php
declare(strict_types=1);

/*
 * Video terbaru channel YouTube gereja, dari umpan RSS resmi YouTube (tanpa API key).
 * Hasilnya disimpan sementara di tabel cache_luar (1 jam) agar halaman tetap cepat
 * dan tetap tampil bila YouTube sedang tidak bisa dihubungi.
 */

const YT_CHANNEL_ID = 'UCuLUFMeRo15Ga5z_B-64pYA';
const YT_CHANNEL_URL = 'https://www.youtube.com/@gkikemangpratamabekasi7254';
const YT_CACHE_DETIK = 3600;

/** @return list<array{id:string, judul:string, tanggal:string}> paling baru dulu */
function youtube_terbaru(int $n = 4): array
{
    $kunci = 'youtube:' . YT_CHANNEL_ID;
    $cache = cache_luar_baca($kunci);
    if ($cache && time() - $cache['waktu'] < YT_CACHE_DETIK) {
        return array_slice($cache['data'], 0, $n);
    }

    $baru = youtube_ambil_rss();
    if ($baru) {
        cache_luar_tulis($kunci, $baru);
        return array_slice($baru, 0, $n);
    }
    // YouTube gagal dihubungi: pakai simpanan lama (berapa pun umurnya), dan coba lagi 10 menit kemudian
    if ($cache) {
        cache_luar_tulis($kunci, $cache['data'], time() - YT_CACHE_DETIK + 600);
        return array_slice($cache['data'], 0, $n);
    }
    return [];
}

function youtube_ambil_rss(): array
{
    $url = 'https://www.youtube.com/feeds/videos.xml?channel_id=' . YT_CHANNEL_ID;
    $xml = '';
    if (function_exists('curl_init')) {
        $ch = curl_init($url);
        curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 4, CURLOPT_CONNECTTIMEOUT => 3, CURLOPT_FOLLOWLOCATION => true, CURLOPT_USERAGENT => 'Mozilla/5.0 (GKI Kemang Pratama)']);
        $xml = (string) curl_exec($ch);
        if (curl_getinfo($ch, CURLINFO_HTTP_CODE) !== 200) $xml = '';
    } else {
        $xml = (string) @file_get_contents($url, false, stream_context_create(['http' => ['timeout' => 4]]));
    }
    if ($xml === '' || !function_exists('simplexml_load_string')) return [];

    $prev = libxml_use_internal_errors(true);
    $feed = simplexml_load_string($xml, 'SimpleXMLElement', LIBXML_NONET);
    libxml_use_internal_errors($prev);
    if (!$feed) return [];

    $hasil = [];
    foreach ($feed->entry as $entry) {
        $yt = $entry->children('http://www.youtube.com/xml/schemas/2015');
        $id = (string) $yt->videoId;
        if (!preg_match('/^[\w-]{11}$/', $id)) continue;
        $hasil[] = [
            'id' => $id,
            'judul' => trim((string) $entry->title),
            'tanggal' => substr((string) $entry->published, 0, 10),
        ];
    }
    return $hasil;
}

/* ---------- Simpanan sementara data dari luar (tabel cache_luar) ---------- */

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
