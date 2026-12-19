<?php
declare(strict_types=1);
require_once __DIR__ . '/cache.php';
require_once __DIR__ . '/konten.php'; // ringkas()

/*
 * Postingan terbaru akun Instagram gereja lewat API resmi (Instagram API with Instagram Login).
 * Token akses jangka panjang (berlaku 60 hari) ditempel admin di /admin → Instagram, disimpan di
 * tabel pengaturan, dan diperpanjang otomatis setiap ±7 hari selama situs dikunjungi.
 * Hasil disimpan 1 jam di cache_luar; bila Instagram gagal dihubungi, simpanan lama tetap tampil.
 */

const IG_API = 'https://graph.instagram.com/v21.0';
const IG_CACHE_DETIK = 3600;
const IG_PERPANJANG_HARI = 7;

/** Token tersimpan: ['token' => …, 'username' => …, 'dibuat' => unix, 'kedaluwarsa' => unix] atau null */
function ig_token(): ?array
{
    $j = json_decode((string) pengaturan('instagram'), true);
    if (is_array($j) && !empty($j['token'])) return $j;
    $env = trim((string) getenv('INSTAGRAM_TOKEN')); // cadangan: Environment Variable di Vercel
    return $env !== '' ? ['token' => $env, 'username' => '', 'dibuat' => 0, 'kedaluwarsa' => 0] : null;
}

/** Cek token ke Instagram lalu simpan; mengembalikan username atau pesan galat (diawali "!") */
function ig_simpan_token(string $token): string
{
    $token = trim($token);
    if (!preg_match('/^[A-Za-z0-9_\-|.]{40,600}$/', $token)) return '!Token tidak valid. Salin ulang token dari Meta for Developers.';
    $me = ambil_json(IG_API . '/me?fields=user_id,username,account_type&access_token=' . rawurlencode($token), $kode);
    if (!$me || empty($me['username'])) {
        $pesan = $me['error']['message'] ?? 'Instagram tidak menjawab.';
        return '!Token ditolak Instagram: ' . $pesan;
    }
    // Token pendek (1 jam) dari Graph API Explorer tidak bisa disimpan; token dari dasbor aplikasi sudah jangka panjang
    pengaturan_simpan('instagram', json_encode([
        'token' => $token, 'username' => (string) $me['username'], 'tipe' => (string) ($me['account_type'] ?? ''),
        'dibuat' => time(), 'kedaluwarsa' => time() + 60 * 86400,
    ]));
    cache_luar_tulis('instagram', [], 0); // ambil ulang segera
    return (string) $me['username'];
}

/** Perpanjang token (Instagram mengizinkan bila token ≥ 24 jam dan belum kedaluwarsa) */
function ig_perpanjang(array $t): array
{
    if (empty($t['dibuat']) || time() - (int) $t['dibuat'] < IG_PERPANJANG_HARI * 86400) return $t;
    $r = ambil_json('https://graph.instagram.com/refresh_access_token?grant_type=ig_refresh_token&access_token=' . rawurlencode($t['token']));
    if (!empty($r['access_token'])) {
        $t['token'] = (string) $r['access_token'];
        $t['dibuat'] = time();
        $t['kedaluwarsa'] = time() + (int) ($r['expires_in'] ?? 60 * 86400);
        pengaturan_simpan('instagram', json_encode($t));
    } else {
        error_log('Token Instagram gagal diperpanjang: ' . json_encode($r));
    }
    return $t;
}

/** @return list<array{url:string, gambar:string, video:bool, teks:string, tanggal:string}> */
function ig_terbaru(int $n = 6): array
{
    $cache = cache_luar_baca('instagram');
    if ($cache && time() - $cache['waktu'] < IG_CACHE_DETIK) return array_slice($cache['data'], 0, $n);

    $t = ig_token();
    if (!$t) return [];
    $t = ig_perpanjang($t);
    $j = ambil_json(IG_API . '/me/media?fields=id,caption,media_type,media_url,thumbnail_url,permalink,timestamp&limit=12&access_token=' . rawurlencode($t['token']), $kode);

    $hasil = [];
    foreach (($j['data'] ?? []) as $m) {
        $gambar = ($m['media_type'] ?? '') === 'VIDEO' ? ($m['thumbnail_url'] ?? '') : ($m['media_url'] ?? '');
        if (!$gambar || empty($m['permalink']) || !preg_match('#^https://#', $gambar) || !preg_match('#^https://(www\.)?instagram\.com/#', $m['permalink'])) continue;
        $hasil[] = [
            'url' => (string) $m['permalink'],
            'gambar' => (string) $gambar,
            'video' => ($m['media_type'] ?? '') === 'VIDEO',
            'teks' => ringkas(str_replace('<', '‹', (string) ($m['caption'] ?? '')), 140),
            'tanggal' => substr((string) ($m['timestamp'] ?? ''), 0, 10),
        ];
    }
    if ($hasil) {
        cache_luar_tulis('instagram', $hasil);
        return array_slice($hasil, 0, $n);
    }
    if ($j === null || isset($j['error'])) error_log('Instagram gagal dibaca: ' . json_encode($j['error'] ?? $kode));
    if ($cache && $cache['data']) { // pakai simpanan lama; coba lagi 10 menit kemudian
        cache_luar_tulis('instagram', $cache['data'], time() - IG_CACHE_DETIK + 600);
        return array_slice($cache['data'], 0, $n);
    }
    return [];
}
