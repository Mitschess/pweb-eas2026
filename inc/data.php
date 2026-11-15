<?php
/**
 * Seluruh konten situs ada di file ini agar mudah diperbarui pengurus.
 * Sumber: situs lama gkikemangpratama.org (arsip Wayback Machine).
 * Bagian bertanda TODO perlu dicek ulang.
 */

/* ------------------------------------------------------------------ */
/* Foto                                                                */
/* ------------------------------------------------------------------ */
// Foto Unsplash dipakai sebagai MOCKUP. Ganti dengan foto jemaat sendiri:
// taruh di folder assets/foto/ lalu ubah nilainya menjadi 'assets/foto/nama-file.jpg'.
function un(string $id, int $w = 1600): string
{
    return "https://images.unsplash.com/photo-{$id}?auto=format&fit=crop&w={$w}&q=80";
}

// Foto asli kegiatan jemaat dari arsip situs lama (2013–2014)
function arsip(string $path): string
{
    $url = 'http://gkikemangpratama.org/assets/images/userdata/public/' . $path;
    // setara encodeURI() di JavaScript: karakter cadangan URL tidak ikut di-encode
    $keep = ['%3A' => ':', '%2F' => '/', '%3F' => '?', '%23' => '#', '%26' => '&', '%3D' => '=', '%2B' => '+', '%24' => '$', '%2C' => ',', '%3B' => ';', '%40' => '@', '%21' => '!', '%27' => "'", '%28' => '(', '%29' => ')', '%2A' => '*'];
    return 'https://web.archive.org/web/2025im_/' . strtr(rawurlencode($url), $keep);
}

$photos = [
    'candle'       => un('1561212856-44e9bae482aa', 2000),
    'crossSunrise' => un('1592818868295-f527dbac420d', 2400),
    'crossDusk'    => un('1533000759938-aa0ba70beceb', 2200),
    'crossWall'    => un('1542223533-bfa1cbd335b4', 1800),
    'hero'         => un('1779903672590-7a5debe8acd1', 2200),
    'sanctuary'    => un('1776365412152-bf853de94a53', 1800),
    'window'       => un('1748391898044-1b7bf45697e1', 1400),
    'bible'        => un('1778866288139-4303cf75bb9c', 1400),
    'hands'        => un('1582213782179-e0d53f98f2ca', 1600),
    'kids'         => un('1588075592405-d3d4f0846961', 1200),
    'youth'        => un('1517486808906-6ca8b3f04846', 1200),
    'prayer'       => un('1437603568260-1950d3ca6eab', 1200),
    'piano'        => un('1520523839897-bd0b52f945a0', 1200),
    'donation'     => un('1593113616828-6f22bca04804', 1200),
    'seedling'     => un('1611843467160-25afb8df1074', 1200),
    'reading'      => un('1509021436665-8f07dbf5bf1d', 1200),
    'songbook'     => un('1482627988233-7c68311232ea', 1200),
    'arsipSekolahMinggu' => arsip('ACARA KEBERSAMAAN BULAN KELUARGA  ANAK SEKOLAH MINGGU - ORANG TUA - GURU SEKOLAH MINGGU_2013-10-28/picture4.jpg'),
    'arsipPranikah'      => arsip('LIPUTAN BINA PRANIKAH_2013-12-02/BinaPranikah.jpg'),
    'arsipNatal'         => arsip('Liputan Kegiatan Natal di Panti Asuhan KAMI_2013-12-12/DSC_6739.JPG'),
    'arsipPMJD'          => arsip('LIPUTAN PMJD 17 NOVEMBER 2013/picture5.jpg'),
    'arsipPemuda'        => arsip('BINA PENGURUS INTERNAL KOMISI PEMUDA & REMAJA GKI KEMANG PRATAMA_2014-04-22/BinaRP5.jpg'),
];

/* ------------------------------------------------------------------ */
/* Identitas                                                           */
/* ------------------------------------------------------------------ */
$church = [
    'name'         => 'GKI Kemang Pratama',
    'motto'        => 'Beriman kepada Kristus, tekun bekerja sama melayani segenap ciptaan-Nya',
    'address'      => 'Jl. Duta Blok MM No. 28, Kemang Pratama, Rawalumbu, Kota Bekasi',
    'addressLines' => ['Jl. Duta Blok MM No. 28', 'Kemang Pratama, Bekasi'],
    // TODO: isi nomor telepon, WhatsApp (format 628xxx) & email resmi kantor gereja
    'phone'        => '',
    'whatsapp'     => '',
    'email'        => '',
    'mapsQuery'    => 'GKI Kemang Pratama Bekasi',
    'foundedYear'  => 1992,
    'instituted'   => 2005,
    'pastor'       => 'Pdt. Evangeline Pua',
];

/* ------------------------------------------------------------------ */
/* Ibadah                                                              */
/* ------------------------------------------------------------------ */
// TODO: jadwal diambil dari halaman tahun 2013 — mohon dicek ulang
$sundayServices = [
    ['name' => 'Pagi',  'time' => '07.00', 'hour' => 7,  'minute' => 0],
    ['name' => 'Siang', 'time' => '10.00', 'hour' => 10, 'minute' => 0],
    ['name' => 'Malam', 'time' => '19.00', 'hour' => 19, 'minute' => 0],
];

$categoricalServices = [
    ['name' => 'Sekolah Minggu', 'when' => 'Setiap Minggu',   'time' => '09.15'],
    ['name' => 'Remaja',         'when' => 'Minggu ke-1 & 3', 'time' => '16.00'],
    ['name' => 'Pemuda',         'when' => 'Minggu ke-2 & 4', 'time' => '16.00'],
];

/* ------------------------------------------------------------------ */
/* Kisah                                                               */
/* ------------------------------------------------------------------ */
$story = [
    'Tahun 1992, beberapa ibu di Perumahan Bumi Bekasi Baru mengetuk pintu demi pintu mencari keluarga seiman. Lima belas orang lalu berdoa bersama di sebuah ruang tamu.',
    'Persekutuan kecil itu berpindah dari rumah ke hotel, lalu ke sebuah ruko di Kemang Pratama. Pada 26 September 2005, ia menjadi GKI Kemang Pratama.',
];

$tenets = [
    ['title' => 'Dewasa',   'body' => 'Bermegah bukan karena gedung, tetapi karena sikap.'],
    ['title' => 'Bersama',  'body' => 'Bekerja bersama bagi Tuhan, bukan sendiri-sendiri.'],
    ['title' => 'Melayani', 'body' => 'Memberi diri, bukan menuntut dilayani.'],
    ['title' => 'Utuh',     'body' => 'Bersaksi bagi segenap ciptaan, termasuk alam.'],
];

$timeline = [
    ['year' => '1992', 'title' => 'Lima belas orang berdoa di ruang tamu'],
    ['year' => '1997', 'title' => 'Diinduki GKI Agus Salim'],
    ['year' => '2001', 'title' => 'Pindah ke ruko di Kemang Pratama', 'photo' => $photos['arsipSekolahMinggu'], 'archive' => true],
    ['year' => '2005', 'title' => 'Menjadi jemaat dewasa', 'photo' => $photos['arsipPMJD'], 'archive' => true],
    ['year' => '2006', 'title' => 'Buletin Mercusuar terbit'],
    ['year' => '2010', 'title' => 'Komisi Remaja berdiri', 'photo' => $photos['arsipPemuda'], 'archive' => true],
];

/* ------------------------------------------------------------------ */
/* Pelayanan                                                           */
/* ------------------------------------------------------------------ */
$ministries = [
    ['slug' => 'anak',         'name' => 'Anak',            'group' => 'Komisi', 'photo' => $photos['kids'],          'blurb' => 'Sekolah Minggu, batita hingga praremaja.'],
    ['slug' => 'remaja',       'name' => 'Remaja',          'group' => 'Komisi', 'photo' => $photos['hands'],         'blurb' => 'Bersekutu dan bertumbuh di usia remaja.'],
    ['slug' => 'pemuda',       'name' => 'Pemuda',          'group' => 'Komisi', 'photo' => $photos['youth'],         'blurb' => 'Iman di kampus, kantor, dan kota.'],
    ['slug' => 'dewasa',       'name' => 'Dewasa',          'group' => 'Komisi', 'photo' => $photos['prayer'],        'blurb' => 'Persekutuan dan Pemahaman Alkitab.'],
    ['slug' => 'musik',        'name' => 'Musik',           'group' => 'Komisi', 'photo' => $photos['piano'],         'blurb' => 'Memandu jemaat bermadah.'],
    ['slug' => 'pelawatan',    'name' => 'Pelawatan',       'group' => 'Komisi', 'photo' => $photos['candle'],        'blurb' => 'Mengunjungi yang sakit dan berduka.'],
    ['slug' => 'diakonia',     'name' => 'Diakonia',        'group' => 'Tim',    'photo' => $photos['donation'],      'blurb' => 'Kasih bagi sesama yang membutuhkan.'],
    ['slug' => 'ekologi',      'name' => 'Ekologi',         'group' => 'Pokja',  'photo' => $photos['seedling'],      'blurb' => 'Merawat bumi ciptaan Tuhan.'],
    ['slug' => 'mercusuar',    'name' => 'Mercusuar',       'group' => 'Tim',    'photo' => $photos['bible'],         'blurb' => 'Buletin jemaat sejak 2006.'],
    ['slug' => 'lektor',       'name' => 'Lektor',          'group' => 'Tim',    'photo' => $photos['reading'],       'blurb' => 'Membacakan Firman dalam ibadah.'],
    ['slug' => 'multimedia',   'name' => 'Multimedia',      'group' => 'Tim',    'photo' => $photos['arsipPMJD'],     'blurb' => 'Tayangan, suara, dan siaran.'],
    ['slug' => 'perpustakaan', 'name' => 'Perpustakaan',    'group' => 'Tim',    'photo' => $photos['songbook'],      'blurb' => 'Bacaan rohani untuk jemaat.'],
    ['slug' => 'ppti',         'name' => 'PPTI',            'group' => 'Tim',    'photo' => null,                     'blurb' => 'Teknologi informasi gereja.'],
    ['slug' => 'bpj',          'name' => 'Badan Pelayanan', 'group' => 'Komisi', 'photo' => $photos['arsipPranikah'], 'blurb' => 'Mengoordinasikan seluruh pelayanan.'],
];

/* ------------------------------------------------------------------ */
/* Warta & artikel                                                     */
/* ------------------------------------------------------------------ */
const OLD = 'https://gkikemangpratama.org';

$articles = [
    ['title' => 'Pemberita yang Rendah Hati',                     'category' => 'Renungan',   'url' => OLD . '/artikel/detail/cat_id/21/id/107.html'],
    ['title' => 'Peka dan Hidup dalam Pembaruan',                 'category' => 'Renungan',   'url' => OLD . '/artikel/detail/cat_id/21/id/106.html'],
    ['title' => 'Ruang untuk Bersekutu',                          'category' => 'Renungan',   'url' => OLD . '/artikel/detail/cat_id/21/id/105.html'],
    ['title' => 'Membangun Gereja yang Beriman kepada Kristus',   'category' => 'Kerohanian', 'url' => OLD . '/artikel/detail/cat_id/11/id/35.html'],
    ['title' => 'Rabu Abu: Mengembalikan Tanda Pertobatan',       'category' => 'Kerohanian', 'url' => OLD . '/artikel/detail/cat_id/11/id/28.html'],
    ['title' => 'Tobat atau Kumat?',                              'category' => 'Kerohanian', 'url' => OLD . '/artikel/detail/cat_id/11/id/32.html'],
    ['title' => 'Masihkah Keluarga Menjadi Tempat Menabur Asa?',  'category' => 'Keluarga',   'url' => OLD . '/artikel/detail/cat_id/12/id/27.html'],
    ['title' => '“Tolong, Dengarkan Aku…”',                       'category' => 'Keluarga',   'url' => OLD . '/artikel/detail/cat_id/12/id/31.html'],
    ['title' => 'Apakah Penyakit Jantung Itu?',                   'category' => 'Kesehatan',  'url' => OLD . '/artikel/detail/cat_id/13/id/67.html'],
    ['title' => 'Eco Festival',                                   'category' => 'Umum',       'url' => OLD . '/artikel/detail/cat_id/14/id/83.html'],
];

$bulletins = [
    ['title' => 'Makna Pengurapan Yesus',               'date' => '03.04.22', 'url' => OLD . '/warta/warta_220403_1648957972.pdf'],
    ['title' => 'Makanan dan Minuman Sejati',           'date' => '15.08.21', 'url' => OLD . '/warta/warta_210820_1629466183.pdf'],
    ['title' => 'Bersaksi dalam Keutuhan Relasi',       'date' => '16.05.21', 'url' => OLD . '/warta/warta_210516_1621121788.pdf'],
    ['title' => 'Dipersatukan dalam Sang Pokok Anggur', 'date' => '09.05.21', 'url' => OLD . '/warta/warta_210509_1620522287.pdf'],
];

$faqs = [
    ['q' => 'Bolehkah saya datang walau belum anggota?', 'a' => 'Tentu. Tidak perlu mendaftar. Datang saja.'],
    ['q' => 'Saya sudah dibaptis di gereja lain.',       'a' => 'Minta jemaat lama mengirim surat atestasi ke Majelis Jemaat kami. Kantor gereja siap membantu.'],
    ['q' => 'Saya belum dibaptis atau sidi.',            'a' => 'Ikuti kelas katekisasi (±9 bulan, mulai setiap Agustus), lalu terima Baptis atau Sidi.'],
];

$navItems = [
    ['href' => 'tentang',   'label' => 'Tentang'],
    ['href' => 'ibadah',    'label' => 'Ibadah'],
    ['href' => 'pelayanan', 'label' => 'Pelayanan'],
    ['href' => 'warta',     'label' => 'Warta'],
    ['href' => 'bergabung', 'label' => 'Bergabung'],
    ['href' => 'kontak',    'label' => 'Kontak'],
];
