<?php
/**
 * Pintu masuk untuk Vercel (runtime vercel-php).
 * Vercel hanya menjalankan PHP di folder api/, jadi semua URL halaman
 * diarahkan ke sini (lihat vercel.json), lalu diteruskan ke halaman
 * yang sesuai di folder utama. Di XAMPP/Apache berkas ini tidak dipakai.
 *
 * Catatan: di Vercel sistem berkas hanya-baca, jadi dashboard presensi (/admin)
 * menyimpan datanya di database dari Environment Variable DATABASE_URL (mis. Supabase).
 * Lihat README bagian "Dashboard presensi di Vercel".
 */
$root = dirname(__DIR__);
$path = rawurldecode((string) parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH));
$slug = preg_replace('/\.php$/', '', trim($path, '/'));

// Beranda, Tentang, Ibadah, Persekutuan, Permohonan, dan Kontak adalah HTML statis (index.html, tentang.html, dst.).
// vercel.json sudah mengarahkan alamatnya langsung ke berkas itu; ini hanya cadangan.
$static = ['' => 'index', 'index' => 'index', 'tentang' => 'tentang', 'ibadah' => 'ibadah',
           'persekutuan' => 'persekutuan', 'permohonan' => 'permohonan', 'kontak' => 'kontak'];
if (isset($static[$slug])) {
    header('Content-Type: text/html; charset=utf-8');
    readfile("$root/{$static[$slug]}.html");
    exit;
}

$pages = ['warta', 'artikel', 'admin',
          'pelayanan', 'bergabung']; // dua terakhir: alamat lama, dialihkan
if (!in_array($slug, $pages, true)) $slug = '404';

$_SERVER['DOCUMENT_ROOT'] = $root;
$_SERVER['SCRIPT_NAME'] = "/$slug.php";
chdir($root);
require "$root/$slug.php";
