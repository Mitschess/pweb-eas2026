<?php
/**
 * Seluruh konten situs ada di file ini agar mudah diperbarui pengurus.
 * Sumber: situs lama gkikemangpratama.org (arsip Wayback Machine).
 * Bagian bertanda TODO perlu diisi atau dicek ulang.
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
    'bible'        => un('1778866288139-4303cf75bb9c', 1400),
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
    'persekutuan'        => 'assets/foto/persekutuan.jpeg',
    'komisi_anak'    => 'assets/foto/komisi_anak.jpeg',
    'komisi_remaja'    => 'assets/foto/komisi_remaja.jpeg',
    'komisi_pemuda'    => 'assets/foto/komisi_pemuda.jpeg',
    'komisi_dewasa'    => 'assets/foto/komisi_dewasa.jpeg',
    'komisi_jese'   => 'assets/foto/komisi_jese.jpeg',
    'ps_nafiri'    => 'assets/foto/ps_nafiri.jpg',
    'ps_nafiri2'    => 'assets/foto/ps_nafiri2.jpeg',
    'hut_ri'    => 'assets/foto/hut_ri.jpg',
    'kebersamaan_pemuda' => 'assets/foto/kebersamaan_pemuda.jpeg',
    'retret' => 'assets/foto/retret.jpeg',
    'tampak_depan' => 'assets/foto/tampak_depan.jpeg',
    'mimbar' => 'assets/foto/mimbar_gereja.png',
    'pendeta' => 'assets/foto/pendeta.png',
    'ketua_mj' => 'assets/foto/ketua_mj.png',
    'sekretaris_mj' => 'assets/foto/sekretaris_mj.png',
    'taman_miniatur' => 'assets/foto/taman_miniatur.jpeg',
    'kebersamaan' => 'assets/foto/kebersamaan.jpeg',
    'katekisasi' => 'assets/foto/katekisasi.jpeg',
    'ngopi' => 'assets/foto/ngopi.jpeg',
    'sekolah_minggu' => 'assets/foto/sekolah_minggu.jpeg',
    'saber' => 'assets/foto/saber.jpg',
    'kumpul_remaja' => 'assets/foto/kumpul_remaja.jpeg',
    'doa_pagi' => 'assets/foto/doa_pagi.jpeg',
    'ultah_sm' => 'assets/foto/ultah_sm.jpeg',
];

/* ------------------------------------------------------------------ */
/* Identitas                                                           */
/* ------------------------------------------------------------------ */
$church = [
    'name'         => 'GKI Kemang Pratama',
    'address'      => 'Jl. Duta I Blok MM No. 28-31, Kemang Pratama, Rawalumbu, Kota Bekasi',
    'addressLines' => ['Jl. Duta I Blok MM No. 28-31', 'Kemang Pratama, Bekasi'],
    // TODO: isi nomor telepon & WhatsApp kantor gereja (WhatsApp format 628xxx). Kosongkan bila tidak dipakai.
    'phone'        => '021-82431812',
    'whatsapp'     => '6281211156090',
    'mapsQuery'    => 'GKI Kemang Pratama Bekasi',
    'foundedYear'  => 1992,
    'instituted'   => 2005,
];

/* ------------------------------------------------------------------ */
/* Kontak: media sosial & email (halaman Kontak dan footer)            */
/* ------------------------------------------------------------------ */
// TODO: isi 'url' dan 'handle' (nama akun yang ditampilkan, mis. '@gkikemangpratama').
// Selama 'url' masih kosong, baris tetap tampil dengan tulisan "Tautan menyusul".
// Untuk email, isi 'url' dengan 'mailto:alamat@email' dan 'handle' dengan alamatnya.
$socials = [
    ['label' => 'Instagram Gereja', 'kind' => 'Instagram', 'handle' => 'komdes_gkikp', 'url' => 'https://www.instagram.com/komdes_gkikp?utm_source=ig_web_button_share_sheet&dmpr=ZDNlZDc0MzIxNw=='],
    ['label' => 'Instagram Pemuda', 'kind' => 'Instagram', 'handle' => 'youthgkikp', 'url' => 'https://www.instagram.com/youthgkikp?utm_source=ig_web_button_share_sheet&lqvp=ZDNlZDc0MzIxNw=='],
    ['label' => 'Instagram Remaja', 'kind' => 'Instagram', 'handle' => 'koremgkikempra', 'url' => 'https://www.instagram.com/koremgkikempra?utm_source=ig_web_button_share_sheet&fqnt=ZDNlZDc0MzIxNw=='],
    ['label' => 'Email Gereja',     'kind' => 'Email',     'handle' => 'gkikempra@gmail.com', 'url' => 'mailto:gkikempra@gmail.com'],
    ['label' => 'YouTube',          'kind' => 'YouTube',   'handle' => 'gkikemangpratamabekasi', 'url' => 'https://youtube.com/@gkikemangpratamabekasi7254?si=AcjLP_M2AyNNQaaS'],
];

/* ------------------------------------------------------------------ */
/* Tentang: visi, misi, sejarah, majelis                               */
/* ------------------------------------------------------------------ */
// TODO: cocokkan visi & misi dengan rumusan resmi jemaat
$visi = 'Menjadi Gereja yang SEHAT, memancarkan KASIH dan mengubah KEHIDUPAN dengan berpusat pada KRISTUS.';

$misi = [
    ['title' => 'Bertumbuh',     'body' => 'Menumbuhkan pribadi dan jemaat secara utuh dilandasi Firman Tuhan dan selaras dengan ajaran GKI melalui doa dan pengajaran sehat.'],
    ['title' => 'Peduli',        'body' => 'Menyatakan tindakan saling peduli, berbagi, dan melayani sesama.'],
    ['title' => 'Memberdayakan', 'body' => 'Menjangkau dan memberdayakan setiap pribadi sebagai bagian dalam pelayanan.'],
];

$story = [
    'Tahun 1992, beberapa ibu di Perumahan Bumi Bekasi Baru mengetuk pintu demi pintu mencari keluarga seiman. Lima belas orang lalu berdoa bersama di sebuah ruang tamu.',
    'Persekutuan kecil itu berpindah dari rumah ke hotel, lalu ke sebuah ruko di Kemang Pratama. Pada 26 September 2005, ia menjadi GKI Kemang Pratama.',
];

$timeline = [
    ['year' => '1992', 'title' => 'Lima belas orang berdoa di ruang tamu'],
    ['year' => '1997', 'title' => 'Diinduki GKI Agus Salim'],
    ['year' => '2001', 'title' => 'Pindah ke ruko di Kemang Pratama', 'photo' => $photos['arsipSekolahMinggu'], 'archive' => true],
    ['year' => '2005', 'title' => 'Menjadi jemaat dewasa', 'photo' => $photos['arsipPMJD'], 'archive' => true],
    ['year' => '2006', 'title' => 'Buletin Mercusuar terbit'],
    ['year' => '2010', 'title' => 'Komisi Remaja berdiri', 'photo' => $photos['arsipPemuda'], 'archive' => true],
];

// TODO: isi nama Ketua & Sekretaris Majelis Jemaat (nama pendeta juga mohon dicek ulang).
// Selama 'name' kosong, tertulis "Nama menyusul".
$majelis = [
    ['role' => 'Pendeta Jemaat',            'name' => 'Pdt. Ricardo T. Sitorus', 'photo' => $photos['pendeta']],
    ['role' => 'Ketua Majelis Jemaat',      'name' => 'Pnt. Rully H. Sinaga',    'photo' => $photos['ketua_mj']],
    ['role' => 'Sekretaris Majelis Jemaat', 'name' => 'Pnt. Thio Nyuk Fong',     'photo' => $photos['sekretaris_mj']],
];

/* ------------------------------------------------------------------ */
/* Ibadah                                                              */
/* ------------------------------------------------------------------ */
// TODO: jadwal diambil dari halaman tahun 2013 — mohon dicek ulang
$sundayServices = [
    ['name' => 'Kebaktian Umum 1',  'time' => '07.00', 'hour' => 7,  'minute' => 0],
    ['name' => 'Kebaktian Umum 2', 'time' => '10.00', 'hour' => 10, 'minute' => 0],
    ['name' => 'Kebaktian Umum 3', 'time' => '19.00', 'hour' => 19, 'minute' => 0],
];

$categoricalServices = [
    ['name' => 'Sekolah Minggu', 'when' => 'Setiap Minggu',   'time' => '10.00'],
    ['name' => 'Remaja',         'when' => 'Minggu ke-2 & 4', 'time' => '10.00'],
    ['name' => 'Pemuda',         'when' => 'Minggu ke-1 & 3', 'time' => '16.00'],
];

/* ------------------------------------------------------------------ */
/* Persekutuan (dikelompokkan menurut rentang usia)                    */
/* ------------------------------------------------------------------ */
// TODO: cek rentang usia & isi 'jadwal' tiap persekutuan (contoh: 'Sabtu, minggu ke-2 · 18.00').
// Selama 'jadwal' kosong, tertulis "Jadwal menyusul".
$persekutuan = [
    [
        'slug'   => 'anak',
        'komisi' => 'Komisi Anak',
        'short'  => 'Anak',
        'photo'  => $photos['komisi_anak'],
        'intro'  => 'Mendukung tumbuh kembang anak secara rohani dalam mengenal Tuhan.',
        'groups' => [
            ['name' => 'Sekolah Minggu', 'body' => 'Beribadah dan memuji Tuhan bersama dengan teman seusia dan guru sekolah minggu.'],
        ],
    ],
    [
        'slug'   => 'remaja',
        'komisi' => 'Komisi Remaja',
        'short'  => 'Remaja',
        'photo'  => $photos['komisi_remaja'],
        'intro'  => 'Mengarungi masa remaja bersama Tuhan.',
        'groups' => [
            ['name' => 'Ibadah Remaja', 'body' => 'Bertumbuh dalam iman kepada tuhan melalui pujian, doa, dan pembacaan firman Tuhan bersama teman sebaya.'],
        ],
    ],
    [
        'slug'   => 'pemuda',
        'komisi' => 'Komisi Pemuda',
        'short'  => 'Pemuda',
        'photo'  => $photos['komisi_pemuda'],
        'intro'  => 'Ruang bagi kaum muda untuk bersahabat, bertanya, dan bertumbuh dalam iman.',
        'groups' => [
            ['name' => 'Kebersamaan', 'body' => 'Persekutuan untuk saling mengenal, berbagi cerita, dan menguatkan.'],
            ['name' => 'Growth',      'body' => 'Bertumbuh bersama lewat pendalaman Alkitab dan diskusi.'],
            ['name' => 'Ibadah Pemuda',      'body' => 'Persekutuan untuk bertumbuh dalam iman, kasih, dan pelayanan.'],
        ],
    ],
    [
        'slug'   => 'dewasa',
        'komisi' => 'Komisi Dewasa',
        'short'  => 'Dewasa',
        'photo'  => $photos['komisi_dewasa'],
        'intro'  => 'Persekutuan bagi jemaat dewasa di tengah keluarga, pekerjaan, dan pelayanan.',
        'groups' => [
            ['name' => 'Persekutuan Wanita', 'body' => 'Kaum perempuan bersekutu, berdoa, dan saling menopang.'],
            ['name' => 'Persekutuan Pria',   'body' => 'Kaum pria bersekutu dan bertumbuh sebagai kepala keluarga.'],
            ['name' => 'Bincang Jemaat',     'body' => 'Obrolan santai tentang iman dan kehidupan sehari-hari.'],
            ['name' => 'Sabtu Berbagi',     'body' => 'Berbagi kasih dan kepedulian melalui aksi nyata kepada sesama.'],
        ],
    ],
    [
        'slug'   => 'senior',
        'komisi' => 'Komisi Jemaat Senior',
        'short'  => 'Jemaat Senior',
        'photo'  => $photos['komisi_jese'],
        'intro'  => 'Persekutuan bagi para orang tua jemaat untuk tetap bersekutu dan berbagi hikmat.',
        'groups' => [
            ['name' => 'Persekutuan Jemaat Senior', 'body' => 'Ibadah, pujian, dan kebersamaan bagi jemaat usia lanjut.'],
        ],
    ],
];

/* ------------------------------------------------------------------ */
/* Permohonan                                                          */
/* ------------------------------------------------------------------ */
// TODO: isi dengan tautan Google Form permohonan (mis. 'https://forms.gle/xxxx').
// Selama kosong, tombol tertulis "Formulir segera tersedia".
$permohonanForm = '';

$permohonanTypes = [
    ['title' => 'Baptis Anak',          'body' => 'Bagi anak dari orang tua anggota jemaat.'],
    ['title' => 'Baptis Dewasa & Sidi', 'body' => 'Setelah mengikuti kelas katekisasi.'],
    ['title' => 'Attestasi',             'body' => 'Pindah keanggotaan, masuk atau keluar.'],
    ['title' => 'Pemberkatan Pernikahan',    'body' => 'Peneguhan dan pemberkatan pernikahan.'],
];

$faqs = [
    ['q' => 'Bolehkah saya datang walau belum anggota?', 'a' => 'Tentu. Tidak perlu mendaftar. Datang saja.'],
    ['q' => 'Saya sudah dibaptis di gereja lain.',       'a' => 'Ajukan permohonan atestasi masuk. Surat atestasi dari jemaat lama dikirim ke Majelis Jemaat kami.'],
    ['q' => 'Saya belum dibaptis atau sidi.',            'a' => 'Ikuti kelas katekisasi (±9 bulan, mulai setiap Agustus), lalu ajukan permohonan Baptis atau Sidi.'],
    ['q' => 'Berapa lama permohonan diproses?',          'a' => 'Sekretariat akan menghubungi Anda setelah permohonan diterima dan dibahas Majelis Jemaat.'],
];

/* ------------------------------------------------------------------ */
/* Warta & artikel                                                     */
/* ------------------------------------------------------------------ */
const OLD = 'https://gkikemangpratama.org';

$articleCategories = ['Renungan', 'Mercusuar'];

$articles = [
    ['title' => 'Pemberita yang Rendah Hati',                     'category' => 'Renungan',   'url' => OLD . '/artikel/detail/cat_id/21/id/107.html'],
    ['title' => 'Peka dan Hidup dalam Pembaruan',                 'category' => 'Renungan',   'url' => OLD . '/artikel/detail/cat_id/21/id/106.html'],
    ['title' => 'Ruang untuk Bersekutu',                          'category' => 'Renungan',   'url' => OLD . '/artikel/detail/cat_id/21/id/105.html'],
    ['title' => 'Membangun Gereja yang Beriman kepada Kristus',   'category' => 'Mercusuar', 'url' => OLD . '/artikel/detail/cat_id/11/id/35.html'],
    ['title' => 'Rabu Abu: Mengembalikan Tanda Pertobatan',       'category' => 'Mercusuar', 'url' => OLD . '/artikel/detail/cat_id/11/id/28.html'],
    ['title' => 'Tobat atau Kumat?',                              'category' => 'Mercusuar', 'url' => OLD . '/artikel/detail/cat_id/11/id/32.html'],
    ['title' => 'Masihkah Keluarga Menjadi Tempat Menabur Asa?',  'category' => 'Renungan',   'url' => OLD . '/artikel/detail/cat_id/12/id/27.html'],
    ['title' => '“Tolong, Dengarkan Aku…”',                       'category' => 'Mercusuar',   'url' => OLD . '/artikel/detail/cat_id/12/id/31.html'],
    ['title' => 'Apakah Penyakit Jantung Itu?',                   'category' => 'Renungan',  'url' => OLD . '/artikel/detail/cat_id/13/id/67.html'],
    ['title' => 'Eco Festival',                                   'category' => 'Mercusuar',       'url' => OLD . '/artikel/detail/cat_id/14/id/83.html'],
];

$bulletins = [
    ['title' => 'Warta Jemaat No. 790/XXII/15 Nov 2026',               'date' => '15.11.26', 'url' => OLD . '/warta/warta_220403_1648957972.pdf'],
    ['title' => 'Warta Jemaat No. 789/XXII/08 Nov 2026',           'date' => '08.11.26', 'url' => OLD . '/warta/warta_210820_1629466183.pdf'],
    ['title' => 'Warta Jemaat No. 788/XXII/01 Nov 2026',       'date' => '01.11.26', 'url' => OLD . '/warta/warta_210516_1621121788.pdf'],
    ['title' => 'Warta Jemaat No. 787/XXII/25 Okt 2026', 'date' => '25.10.26', 'url' => OLD . '/warta/warta_210509_1620522287.pdf'],
    ['title' => 'Warta Jemaat No. 786/XXII/18 Okt 2026', 'date' => '18.10.26', 'url' => OLD . '/warta/warta_210509_1620522287.pdf'],
];

/* ------------------------------------------------------------------ */
/* Navigasi                                                            */
/* ------------------------------------------------------------------ */
$navItems = [
    ['href' => 'tentang',     'label' => 'Tentang'],
    ['href' => 'ibadah',      'label' => 'Ibadah'],
    ['href' => 'persekutuan', 'label' => 'Persekutuan'],
    ['href' => 'warta',       'label' => 'Warta'],
    ['href' => 'artikel',     'label' => 'Artikel'],
    ['href' => 'permohonan',  'label' => 'Permohonan'],
    ['href' => 'kontak',      'label' => 'Kontak'],
];
