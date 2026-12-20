<?php
declare(strict_types=1);

/*
 * Konten yang ditulis di dashboard (warta & artikel): penyaring HTML dari editor,
 * alamat halaman, ringkasan, dan media unggahan (gambar & PDF).
 * Dipakai oleh admin.php, artikel.php, warta.php, dan media.php.
 */

/** Tag yang boleh ada di isi warta/artikel, beserta atribut yang dipertahankan */
const KONTEN_TAG = [
    'p' => [], 'br' => [], 'hr' => [],
    'h2' => [], 'h3' => [],
    'strong' => [], 'b' => [], 'em' => [], 'i' => [], 'u' => [], 's' => [],
    'blockquote' => [], 'ul' => [], 'ol' => [], 'li' => [],
    'a' => ['href'],
    'figure' => [], 'figcaption' => [], 'img' => ['src', 'alt'],
];
/** Tag yang dibuang beserta seluruh isinya */
const KONTEN_BUANG = ['script', 'style', 'iframe', 'object', 'embed', 'form', 'input', 'button', 'select', 'textarea', 'svg', 'math', 'noscript', 'template', 'head', 'title', 'meta', 'link'];

/** Batas ukuran unggahan (byte). Vercel menolak permintaan di atas ±4,5 MB, dan berkas dikirim sebagai base64 (+33%). */
const MEDIA_MAKS = 4 * 1024 * 1024; // di bawah batas kiriman Vercel 4,5 MB; berkas dikirim mentah, bukan base64

/**
 * Menyaring HTML dari editor: hanya tag & atribut di KONTEN_TAG yang tersisa, tautan hanya http(s)/mailto/alamat situs,
 * gambar hanya dari /media/ (unggahan) /assets/ atau https. Tag lain dibuka (isinya tetap), tag berbahaya dibuang.
 */
function konten_bersih(string $html): string
{
    $html = trim($html);
    if ($html === '') return '';
    if (!class_exists('DOMDocument')) { // cadangan bila ekstensi dom tidak ada
        $allowed = '<' . implode('><', array_keys(KONTEN_TAG)) . '>';
        return trim(preg_replace('/\s(on\w+|style|class|id)\s*=\s*("[^"]*"|\'[^\']*\'|[^\s>]+)/i', '', strip_tags($html, $allowed)));
    }

    $doc = new DOMDocument('1.0', 'UTF-8');
    $prev = libxml_use_internal_errors(true);
    $doc->loadHTML('<?xml encoding="UTF-8"><div id="akar">' . $html . '</div>', LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD | LIBXML_NONET);
    libxml_clear_errors();
    libxml_use_internal_errors($prev);
    $root = $doc->getElementById('akar') ?? $doc->documentElement;
    if (!$root) return '';

    konten_saring_node($root);

    $out = '';
    foreach (iterator_to_array($root->childNodes) as $child) {
        $out .= $doc->saveHTML($child);
    }
    // paragraf kosong (sisa editor) dibuang
    $out = preg_replace('#<p>(\s|&nbsp;|<br>)*</p>#u', '', $out);
    return trim((string) $out);
}

function konten_saring_node(DOMNode $node): void
{
    foreach (iterator_to_array($node->childNodes) as $child) {
        if ($child instanceof DOMComment || $child instanceof DOMProcessingInstruction) {
            $node->removeChild($child);
            continue;
        }
        if (!$child instanceof DOMElement) continue;

        $tag = strtolower($child->tagName);
        if (in_array($tag, KONTEN_BUANG, true)) {
            $node->removeChild($child);
            continue;
        }
        konten_saring_node($child);

        // h1/h4–h6 dari tempelan diseragamkan; div berisi teks jadi paragraf, div berisi blok dibuka; span dll. dibuka
        $ganti = ['h1' => 'h2', 'h4' => 'h3', 'h5' => 'h3', 'h6' => 'h3'][$tag] ?? null;
        if ($tag === 'div' && !konten_punya_blok($child)) $ganti = 'p';
        if ($ganti !== null) {
            $baru = $child->ownerDocument->createElement($ganti);
            while ($child->firstChild) $baru->appendChild($child->firstChild);
            $node->replaceChild($baru, $child);
            $child = $baru;
            $tag = $ganti;
        }
        if (!isset(KONTEN_TAG[$tag])) {
            while ($child->firstChild) $node->insertBefore($child->firstChild, $child);
            $node->removeChild($child);
            continue;
        }

        foreach (iterator_to_array($child->attributes) as $attr) {
            if (!in_array(strtolower($attr->name), KONTEN_TAG[$tag], true)) {
                $child->removeAttribute($attr->name);
            }
        }
        if ($tag === 'a') {
            $href = trim($child->getAttribute('href'));
            if (!konten_url_aman($href, false)) {
                while ($child->firstChild) $node->insertBefore($child->firstChild, $child);
                $node->removeChild($child);
                continue;
            }
            $child->setAttribute('href', $href);
            if (preg_match('#^https?://#i', $href)) {
                $child->setAttribute('target', '_blank');
                $child->setAttribute('rel', 'noopener noreferrer');
            }
        }
        if ($tag === 'img') {
            $src = trim($child->getAttribute('src'));
            if (!konten_url_aman($src, true)) {
                $node->removeChild($child);
                continue;
            }
            $child->setAttribute('src', $src);
            $child->setAttribute('alt', trim($child->getAttribute('alt')));
            $child->setAttribute('loading', 'lazy');
            $child->setAttribute('decoding', 'async');
        }
    }
}

function konten_punya_blok(DOMElement $el): bool
{
    foreach ($el->childNodes as $c) {
        if ($c instanceof DOMElement && in_array(strtolower($c->tagName), ['p', 'div', 'h1', 'h2', 'h3', 'h4', 'h5', 'h6', 'ul', 'ol', 'blockquote', 'figure', 'hr'], true)) return true;
    }
    return false;
}

/** Alamat yang boleh dipakai di tautan/gambar isi */
function konten_url_aman(string $u, bool $gambar): bool
{
    if ($u === '' || strlen($u) > 1000 || preg_match('/[\x00-\x20"\'<>`]/', $u)) return false;
    if (preg_match('#^/media/\d+([.-][a-z0-9-]+)?$#i', $u)) return true;
    if (preg_match('#^/assets/[a-z0-9/_.-]+$#i', $u)) return true;
    if (preg_match('#^https://#i', $u)) return filter_var($u, FILTER_VALIDATE_URL) !== false;
    if ($gambar) return false;
    if (preg_match('#^http://#i', $u)) return filter_var($u, FILTER_VALIDATE_URL) !== false;
    if (preg_match('#^mailto:[^\s@]+@[^\s@]+$#i', $u)) return true;
    return (bool) preg_match('#^/[a-z0-9/_.\-]*(\#[a-z0-9_-]+)?$#i', $u); // halaman situs ini
}

/** 'Rabu Abu: Mengembalikan…' → 'rabu-abu-mengembalikan' */
function slug(string $s): string
{
    if (function_exists('iconv')) {
        $t = @iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $s);
        if ($t !== false) $s = $t;
    }
    $s = strtolower(preg_replace('/[^A-Za-z0-9]+/', '-', $s));
    return trim(substr(trim($s, '-'), 0, 70), '-') ?: 'tulisan';
}

/** Alamat halaman baca: /artikel/12-judul-artikel, /warta/5-warta-jemaat-no-791 */
function konten_url(string $jenis, array $row): string
{
    return url($jenis . '/' . (int) $row['id'] . '-' . slug((string) $row['judul']));
}

/** Teks polos dari isi HTML, dipotong ±$n karakter (untuk deskripsi & cuplikan) */
function ringkas(string $html, int $n = 160): string
{
    $t = trim(preg_replace('/\s+/u', ' ', html_entity_decode(strip_tags(str_replace(['</p>', '<br>', '</li>', '</h2>', '</h3>'], ' ', $html)), ENT_QUOTES | ENT_HTML5, 'UTF-8')));
    if (function_exists('mb_strlen') ? mb_strlen($t) <= $n : strlen($t) <= $n) return $t;
    $cut = utf8_substr($t, 0, $n);
    $sp = strrpos($cut, ' ');
    return rtrim($sp !== false && $sp > $n * 0.6 ? substr($cut, 0, $sp) : $cut, " ,.;:-") . '…';
}

/** Perkiraan lama baca (menit) */
function lama_baca(string $html): int
{
    return max(1, (int) round(str_word_count(strip_tags($html)) / 200));
}

/* ------------------------------------------------------------------ */
/* Media unggahan                                                      */
/* ------------------------------------------------------------------ */

/** Jenis berkas dari isinya (bukan dari nama/klaim browser): mime atau '' bila tidak diizinkan */
function media_jenis(string $bytes): string
{
    $h = substr($bytes, 0, 12);
    return match (true) {
        str_starts_with($h, "\xFF\xD8\xFF") => 'image/jpeg',
        str_starts_with($h, "\x89PNG\r\n\x1A\n") => 'image/png',
        str_starts_with($h, 'GIF87a'), str_starts_with($h, 'GIF89a') => 'image/gif',
        str_starts_with($h, 'RIFF') && substr($h, 8, 4) === 'WEBP' => 'image/webp',
        str_starts_with($h, '%PDF-') => 'application/pdf',
        default => '',
    };
}

/** Simpan berkas ke tabel media; mengembalikan [id, alamat] atau pesan galat (string) */
function media_simpan(PDO $pdo, string $bytes, string $nama, string $oleh): array|string
{
    if ($bytes === '') return 'Berkas kosong.';
    if (strlen($bytes) > MEDIA_MAKS) return 'Berkas terlalu besar (maks. ' . (MEDIA_MAKS / 1024 / 1024) . ' MB).';
    $mime = media_jenis($bytes);
    if ($mime === '') return 'Jenis berkas tidak didukung. Gunakan JPG, PNG, WebP, GIF, atau PDF.';
    $nama = utf8_substr(preg_replace('/[^\pL\pN ._()-]+/u', '', $nama) ?: 'berkas', 0, 120);
    $pdo->prepare('INSERT INTO media (nama, mime, ukuran, data, dibuat_oleh, created_at) VALUES (?, ?, ?, ?, ?, ?)')
        ->execute([$nama, $mime, strlen($bytes), base64_encode($bytes), $oleh, date('Y-m-d H:i:s')]);
    $id = (int) $pdo->lastInsertId();
    if ($id <= 0) { // PostgreSQL tanpa nama sequence
        $id = (int) $pdo->query('SELECT MAX(id) FROM media')->fetchColumn();
    }
    $ext = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/gif' => 'gif', 'image/webp' => 'webp', 'application/pdf' => 'pdf'][$mime];
    return [$id, url("media/$id.$ext"), $mime];
}

/** Id tulisan dari alamat /{jenis}/12-judul, atau 0 bila halaman daftar */
function konten_id(string $jenis): int
{
    $path = (string) parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH);
    return preg_match('#/' . preg_quote($jenis, '#') . '/(\d+)#', $path, $m) ? (int) $m[1] : 0;
}

/** '2014-12-14' → '14 Desember 2014' */
function tanggal_panjang(string $ymd): string
{
    $t = strtotime($ymd);
    if (!$t) return '';
    $bulan = ['', 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
    return (int) date('j', $t) . ' ' . $bulan[(int) date('n', $t)] . ' ' . date('Y', $t);
}

/** Alamat lengkap (untuk og:image/canonical) */
function url_penuh(string $path): string
{
    if (preg_match('#^https?://#i', $path)) return $path;
    return 'https://www.gkikemangpratama.web.id' . (str_starts_with($path, '/') ? '' : '/') . $path;
}

/** Tombol bagikan ke WhatsApp + salin tautan */
function tombol_bagikan(string $judul, string $alamat): string
{
    $wa = 'https://wa.me/?text=' . rawurlencode($judul . ' ' . $alamat);
    return '<div class="bagikan"><span class="label mute">Bagikan</span>'
        . '<a class="label link-u" href="' . e($wa) . '" target="_blank" rel="noopener noreferrer">WhatsApp</a>'
        . '<button type="button" class="label link-u bagikan__salin" data-salin="' . e($alamat) . '">Salin tautan</button></div>';
}
