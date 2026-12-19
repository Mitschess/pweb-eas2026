<?php
declare(strict_types=1);
require_once __DIR__ . '/cache.php';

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
