<?php
declare(strict_types=1);

/*
 * Lampiran warta langsung ke folder Google Drive gereja.
 *
 * Sambungan memakai OAuth akun Google pemilik folder (sekali saja): situs menyimpan refresh token di tabel
 * pengaturan (kunci 'gdrive'). Saat admin mengunggah, server hanya membuat "sesi unggah" Drive; isi berkas
 * dikirim browser langsung ke Google, jadi tidak terkena batas kiriman Vercel 4,5 MB. Setelah selesai,
 * berkas dibuat bisa dibuka siapa saja yang memiliki tautannya.
 */

require_once __DIR__ . '/cache.php';

const GD_SCOPE = 'https://www.googleapis.com/auth/drive';
const GD_MAKS = 100 * 1024 * 1024; // batas wajar satu lampiran

/** Data sambungan (client_id, client_secret, folder, folder_nama, refresh, email, akses, akses_sampai); [] bila belum ada */
function gd_data(): array
{
    $d = json_decode((string) pengaturan('gdrive'), true);
    $d = is_array($d) ? $d : [];
    // kredensial aplikasi Google juga boleh dari Environment Variable Vercel
    if (empty($d['client_id']) && getenv('GOOGLE_CLIENT_ID')) $d['client_id'] = (string) getenv('GOOGLE_CLIENT_ID');
    if (empty($d['client_secret']) && getenv('GOOGLE_CLIENT_SECRET')) $d['client_secret'] = (string) getenv('GOOGLE_CLIENT_SECRET');
    return $d;
}

function gd_simpan(array $d): void
{
    pengaturan_simpan('gdrive', json_encode($d, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
}

/** Siap dipakai untuk unggah: akun tersambung dan folder dipilih */
function gd_siap(): bool
{
    $d = gd_data();
    return !empty($d['refresh']) && !empty($d['folder']) && !empty($d['client_id']) && !empty($d['client_secret']);
}

/** Asal situs untuk alamat kembali OAuth dan izin CORS, mis. https://www.gkikemangpratama.web.id */
function gd_asal(): string
{
    $host = (string) ($_SERVER['HTTP_HOST'] ?? 'www.gkikemangpratama.web.id');
    if (!preg_match('/^[a-z0-9.-]+(:\d+)?$/i', $host)) $host = 'www.gkikemangpratama.web.id';
    $https = (($_SERVER['HTTPS'] ?? '') !== '' && $_SERVER['HTTPS'] !== 'off')
        || strtolower((string) ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '')) === 'https';
    $lokal = (bool) preg_match('/^(localhost|127\.0\.0\.1)(:\d+)?$/', $host);
    return ($https || !$lokal ? 'https' : 'http') . '://' . $host;
}

/** Alamat kembali OAuth yang harus didaftarkan di Google Cloud */
function gd_redirect(): string
{
    return gd_asal() . url('admin');
}

/** ID folder dari tautan folder Drive (atau ID itu sendiri) */
function gd_folder_id(string $s): string
{
    $s = trim($s);
    if (preg_match('#/folders/([A-Za-z0-9_-]{10,})#', $s, $m)) return $m[1];
    if (preg_match('#[?&]id=([A-Za-z0-9_-]{10,})#', $s, $m)) return $m[1];
    return preg_match('/^[A-Za-z0-9_-]{10,}$/', $s) ? $s : '';
}

/**
 * Permintaan HTTP ke Google. Kembalian: [kode, isi (array JSON atau null), header (huruf kecil)].
 */
function gd_http(string $method, string $url, array $headers = [], ?string $body = null, int $timeout = 15): array
{
    $hdr = [];
    $kode = 0;
    $isi = '';
    if (function_exists('curl_init')) {
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_CUSTOMREQUEST => $method, CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => $timeout,
            CURLOPT_CONNECTTIMEOUT => 5, CURLOPT_HTTPHEADER => $headers,
            CURLOPT_HEADERFUNCTION => function ($c, $line) use (&$hdr) {
                $p = explode(':', $line, 2);
                if (count($p) === 2) $hdr[strtolower(trim($p[0]))] = trim($p[1]);
                return strlen($line);
            },
        ]);
        if ($body !== null) curl_setopt($ch, CURLOPT_POSTFIELDS, $body);
        $isi = (string) curl_exec($ch);
        $kode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    } else {
        $ctx = stream_context_create(['http' => [
            'method' => $method, 'header' => implode("\r\n", $headers), 'content' => $body ?? '',
            'timeout' => $timeout, 'ignore_errors' => true,
        ]]);
        $isi = (string) @file_get_contents($url, false, $ctx);
        foreach ($http_response_header ?? [] as $i => $line) {
            if ($i === 0 && preg_match('/\s(\d{3})\s?/', $line, $m)) { $kode = (int) $m[1]; continue; }
            $p = explode(':', $line, 2);
            if (count($p) === 2) $hdr[strtolower(trim($p[0]))] = trim($p[1]);
        }
    }
    $j = json_decode($isi, true);
    return [$kode, is_array($j) ? $j : null, $hdr];
}

/** Pesan galat Google yang ramah dibaca */
function gd_pesan(?array $j, string $bawaan): string
{
    $m = $j['error_description'] ?? ($j['error']['message'] ?? (is_string($j['error'] ?? null) ? $j['error'] : ''));
    return $bawaan . ($m !== '' ? ' (' . $m . ')' : '');
}

/** Alamat persetujuan Google untuk menyambungkan akun */
function gd_url_izin(string $state): string
{
    $d = gd_data();
    return 'https://accounts.google.com/o/oauth2/v2/auth?' . http_build_query([
        'client_id' => (string) ($d['client_id'] ?? ''), 'redirect_uri' => gd_redirect(), 'response_type' => 'code',
        'scope' => GD_SCOPE, 'access_type' => 'offline', 'prompt' => 'consent', 'include_granted_scopes' => 'true',
        'state' => $state,
    ]);
}

/** Tukar kode persetujuan menjadi refresh token; null bila berhasil, atau pesan galat */
function gd_tukar_kode(string $code): ?string
{
    $d = gd_data();
    [$kode, $j] = gd_http('POST', 'https://oauth2.googleapis.com/token', ['Content-Type: application/x-www-form-urlencoded'], http_build_query([
        'code' => $code, 'client_id' => (string) ($d['client_id'] ?? ''), 'client_secret' => (string) ($d['client_secret'] ?? ''),
        'redirect_uri' => gd_redirect(), 'grant_type' => 'authorization_code',
    ]));
    if ($kode !== 200 || empty($j['access_token'])) return gd_pesan($j, 'Google menolak sambungan.');
    if (empty($j['refresh_token'])) return 'Google tidak memberi izin jangka panjang. Cabut akses situs ini di myaccount.google.com/permissions lalu sambungkan lagi.';
    $d['refresh'] = (string) $j['refresh_token'];
    $d['akses'] = (string) $j['access_token'];
    $d['akses_sampai'] = time() + (int) ($j['expires_in'] ?? 3600) - 120;
    [, $me] = gd_http('GET', 'https://www.googleapis.com/drive/v3/about?fields=user(emailAddress,displayName)', ['Authorization: Bearer ' . $d['akses']]);
    $d['email'] = (string) ($me['user']['emailAddress'] ?? '');
    gd_simpan($d);
    return null;
}

/** Token akses yang masih berlaku (diperbarui otomatis dari refresh token); string diawali '!' bila gagal */
function gd_akses(): string
{
    $d = gd_data();
    if (empty($d['refresh'])) return '!Google Drive belum tersambung.';
    if (!empty($d['akses']) && (int) ($d['akses_sampai'] ?? 0) > time()) return (string) $d['akses'];
    [$kode, $j] = gd_http('POST', 'https://oauth2.googleapis.com/token', ['Content-Type: application/x-www-form-urlencoded'], http_build_query([
        'client_id' => (string) ($d['client_id'] ?? ''), 'client_secret' => (string) ($d['client_secret'] ?? ''),
        'refresh_token' => (string) $d['refresh'], 'grant_type' => 'refresh_token',
    ]));
    if ($kode !== 200 || empty($j['access_token'])) {
        return '!' . gd_pesan($j, 'Sambungan Google Drive terputus; sambungkan ulang di menu Google Drive.');
    }
    $d['akses'] = (string) $j['access_token'];
    $d['akses_sampai'] = time() + (int) ($j['expires_in'] ?? 3600) - 120;
    gd_simpan($d);
    return $d['akses'];
}

/** Periksa folder tujuan; [nama] bila bisa ditulisi, atau string pesan galat */
function gd_cek_folder(string $folder): array|string
{
    $t = gd_akses();
    if ($t[0] === '!') return substr($t, 1);
    [$kode, $j] = gd_http('GET', 'https://www.googleapis.com/drive/v3/files/' . rawurlencode($folder)
        . '?supportsAllDrives=true&fields=id,name,mimeType,capabilities(canAddChildren)', ['Authorization: Bearer ' . $t]);
    if ($kode !== 200 || !$j) return gd_pesan($j, 'Folder tidak ditemukan atau akun ini tidak punya akses ke sana.');
    if (($j['mimeType'] ?? '') !== 'application/vnd.google-apps.folder') return 'Tautan itu bukan folder Google Drive.';
    if (empty($j['capabilities']['canAddChildren'])) return 'Akun ini hanya bisa melihat folder itu, tidak bisa menambah berkas. Minta akses Editor.';
    return [(string) ($j['name'] ?? 'Folder')];
}

/** Mulai sesi unggah langsung dari browser; ['sesi' => url] atau string pesan galat */
function gd_mulai_unggah(string $nama, string $mime, int $ukuran): array|string
{
    $d = gd_data();
    if (!gd_siap()) return 'Google Drive belum tersambung.';
    if ($ukuran <= 0 || $ukuran > GD_MAKS) return 'Berkas terlalu besar (maks. ' . (GD_MAKS / 1024 / 1024) . ' MB).';
    $t = gd_akses();
    if ($t[0] === '!') return substr($t, 1);
    $nama = trim(preg_replace('/[\x00-\x1f\/\\\\]+/', ' ', $nama)) ?: 'lampiran.pdf';
    $mime = preg_match('#^[a-z0-9.+-]+/[a-z0-9.+-]+$#i', $mime) ? $mime : 'application/octet-stream';
    [$kode, $j, $hdr] = gd_http('POST', 'https://www.googleapis.com/upload/drive/v3/files?uploadType=resumable&supportsAllDrives=true&fields=id', [
        'Authorization: Bearer ' . $t,
        'Content-Type: application/json; charset=UTF-8',
        'X-Upload-Content-Type: ' . $mime,
        'X-Upload-Content-Length: ' . $ukuran,
        'Origin: ' . gd_asal(), // agar browser boleh mengirim isi berkas ke sesi ini (CORS)
    ], json_encode(['name' => mb_substr($nama, 0, 200), 'parents' => [(string) $d['folder']]], JSON_UNESCAPED_UNICODE));
    if ($kode !== 200 || empty($hdr['location'])) return gd_pesan($j, 'Google Drive menolak unggahan.');
    return ['sesi' => $hdr['location']];
}

/** Selesaikan unggahan: pastikan berkas ada di folder, buka aksesnya lewat tautan; ['url' => ...] atau pesan galat */
function gd_selesai(string $id): array|string
{
    if (!preg_match('/^[A-Za-z0-9_-]{10,}$/', $id)) return 'ID berkas tidak sah.';
    $d = gd_data();
    $t = gd_akses();
    if ($t[0] === '!') return substr($t, 1);
    $auth = ['Authorization: Bearer ' . $t];
    [$kode, $j] = gd_http('GET', 'https://www.googleapis.com/drive/v3/files/' . $id . '?supportsAllDrives=true&fields=id,parents', $auth);
    if ($kode !== 200 || !in_array((string) ($d['folder'] ?? ''), (array) ($j['parents'] ?? []), true)) {
        return 'Berkas tidak ditemukan di folder Google Drive.';
    }
    [$kode, $j] = gd_http('POST', 'https://www.googleapis.com/drive/v3/files/' . $id . '/permissions?supportsAllDrives=true',
        array_merge($auth, ['Content-Type: application/json']), json_encode(['role' => 'reader', 'type' => 'anyone']));
    if ($kode !== 200) return gd_pesan($j, 'Berkas terunggah, tetapi aksesnya belum bisa dibuka untuk umum.');
    return ['url' => 'https://drive.google.com/file/d/' . $id . '/view'];
}
