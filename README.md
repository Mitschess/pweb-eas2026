# pweb-eas2026: Website GKI Kemang Pratama

Proyek akhir Pemrograman Web (M), Semester Gasal 2026/2027.
Kelompok 02 (PWEB_02). Dosen pengampu: Muhammad Alfian dan Bintang Nuralamsyah.

| Nama | NRP | Peran utama |
|---|---|---|
| Hilmi Taqiyuddin Haq | 5053251012 | Ketua; Frontend, database dan deployment |
| Matahari Gracio Sinaga | 5053251049 | Fitur dinamis: FE Admin, UI/UX, rekap laporan |
| Muhammad Zaydan Anugrah Pratama | 5053251040 | Backend admin dan database |

## Mitra dan masalahnya

Mitra kami adalah **GKI Kemang Pratama**, Bojong Rawalumbu, Bekasi. Situs lamanya
(gkikemangpratama.org) dibuat tahun 2013, dan warta terakhirnya bertanggal 3 April 2022.

Dari wawancara dengan mitra pada 10 November 2026, ada tiga masalah:
1. Informasi gereja di situs tidak diperbarui sejak beberapa tahun lalu.
2. Melihat hasil pendataan kehadiran jemaat butuh waktu lama.
3. TU gereja ingin membuat laporan kehadiran.

Karena itu kami membuat situs informasi gereja yang baru, ditambah dashboard admin untuk
mencatat dan merekap kehadiran jemaat.

## Link

- Situs: https://www.gkikemangpratama.web.id
- Dashboard admin: https://www.gkikemangpratama.web.id/admin (perlu login)
- Repo GitHub: https://github.com/Mitschess/pweb-eas2026

## Fitur 

**Paket wajib**
- [x] Tampilan rapi di layar HP 360 px tanpa gulir mendatar (sudah dicek di 9 halaman situs live)
- [x] Halaman Kontak dengan tautan WhatsApp dan peta lokasi
- [x] Formulir dengan validasi dan pesan error di halaman (login admin, pemasangan admin pertama,
  input presensi, warta, dan akun)
- [x] Konten dari mitra: pendeta dan majelis, jadwal ibadah, persekutuan, kontak, media sosial, foto kegiatan
- [x] Sudah dideploy di Vercel dengan HTTPS dan domain sendiri
- [x] SEO dasar: judul halaman, deskripsi meta, dan teks alternatif gambar (gambar pratinjau belum, lihat di bawah)

**Halaman publik**
- [x] Beranda, Tentang (visi, misi, sejarah, majelis), Ibadah, Persekutuan, Warta, Artikel, Permohonan, Kontak
- [x] Alamat lama `/pelayanan` dan `/bergabung` dialihkan otomatis ke halaman penggantinya

**Fitur khas: dashboard presensi (`/admin`)**
- [x] Login admin: kata sandi di-hash, maksimal 5 percobaan per 15 menit, semua formulir memakai token CSRF
- [x] Input jumlah jemaat yang hadir untuk semua kegiatan pada satu tanggal sekaligus (tambah, ubah, hapus)
- [x] Ringkasan: total kehadiran per bulan dibanding bulan lalu, rata-rata per Minggu,
  dan rekap per kegiatan
- [x] Riwayat dengan filter bulan dan kegiatan, serta unduh CSV yang bisa dibuka di Excel
- [x] Tulis warta & artikel langsung di dashboard dengan editor ala blog (tebal, miring, judul, kutipan, daftar, tautan, gambar). Gambar diperkecil otomatis sebelum diunggah; PDF warta bisa dilampirkan. Setiap tulisan punya halaman baca sendiri (`/warta/5-judul`, `/artikel/12-judul`)
- [x] Beranda menampilkan postingan terbaru Instagram gereja lewat API resmi Instagram (`inc/instagram.php`, JSON di `/instagram-terbaru`). Token ditempel admin di /admin → Instagram (ada petunjuk langkahnya), disimpan di tabel `pengaturan`, dan diperpanjang otomatis; bagian ini tersembunyi selama belum tersambung
- [x] Halaman Warta menampilkan video terbaru channel YouTube gereja (umpan RSS resmi, tanpa API key, disimpan sementara 1 jam di tabel `cache_luar`; `inc/youtube.php`). Pemutar baru dimuat saat video diklik
- [x] Aplikasi **Presensi GKI** untuk PIC: dari halaman /admin di HP, pilih "Tambahkan ke layar utama" / "Instal aplikasi". Terpasang terpisah dari aplikasi situs (`presensi.webmanifest`) dan langsung membuka Input presensi. Centang "Ingat saya" agar tetap masuk 30 hari; tanpa itu sesi berakhir setelah 2 jam tidak aktif
- [x] 10 artikel dari situs lama (gkikemangpratama.org, sudah mati) dipindahkan ke situs ini dari arsipnya (`database/arsip-artikel.json`, gambar di `assets/artikel/`)
- [x] Kelola akun admin (bisa lebih dari satu admin). Daftar kegiatan tetap, tidak diubah dari dashboard
- [x] Data disimpan di Supabase (PostgreSQL) saat di Vercel, atau SQLite saat dijalankan di komputer sendiri

## Menjalankan di Local
```bash
php -S localhost:8090 router.php
```

Lalu buka http://localhost:8090.

## Halaman

| URL | Isi |
|---|---|
| `/` | Beranda |
| `/tentang` | Visi, misi, sejarah, dan Majelis Jemaat (pendeta, ketua, sekretaris) |
| `/ibadah` | Jadwal kebaktian Minggu, ibadah kategorial, katekisasi, peta |
| `/persekutuan` | Komisi Pemuda (Kebersamaan, Growth), Komisi Dewasa (Persekutuan Wanita, Persekutuan Pria, Bincang Jemaat), Komisi Jemaat Senior, menurut rentang usia |
| `/warta`, `/warta/{id}-{judul}` | Daftar warta jemaat dan halaman bacanya (isi + lampiran PDF), dibaca dari database dan ditulis dari dashboard |
| `/artikel`, `/artikel/{id}-{judul}` | Artikel & renungan dengan filter kategori (Renungan, Kerohanian, Keluarga, Kesehatan, Umum seperti situs lama) dan halaman bacanya, dibaca dari database dan ditulis dari dashboard |
| `/media/{id}.jpg` | Gambar/PDF yang diunggah lewat editor (disimpan di tabel `media`) |
| `/permohonan` | Jenis permohonan dan tautan Google Form untuk mengirim surat permohonan |
| `/kontak` | Instagram gereja, pemuda, remaja, email gereja, YouTube, telepon/WhatsApp, alamat & peta |
| `/admin` | Dashboard presensi, kegiatan, warta, dan artikel (perlu login). Akun PIC hanya bisa input presensi dan mengganti kata sandinya; akun PIC dibuat admin dari menu Akun |

Alamat lama `/pelayanan` dan `/bergabung` dialihkan otomatis ke `/persekutuan` dan `/permohonan`.

## Struktur

| Lokasi | Isi |
|---|---|
| `index.html`, `tentang.html`, `ibadah.html`, `persekutuan.html`, `permohonan.html`, `kontak.html` | Halaman statis (HTML + CSS, tanpa PHP dan JavaScript). Isinya ditulis langsung di berkas, jadi header, footer, dan jadwal perlu diubah di semuanya (termasuk `warta.php`) |
| `warta.php` | Halaman Warta: tampilannya sama dengan halaman statis, tetapi daftar wartanya dibaca dari tabel `warta` |
| `artikel.php` | Halaman Artikel: daftar dan halaman baca artikel dari tabel `artikel` (kategori, judul, isi, penulis, tanggal, gambar, urutan) |
| `media.php` | Menyajikan gambar/PDF unggahan dari tabel `media` |
| `inc/konten.php` | Penyaring HTML editor (hanya tag aman), alamat halaman baca, ringkasan, dan penyimpanan media |
| `404.html` | Halaman 404 (statis, alamatnya absolut karena bisa tampil di alamat mana saja) |
| `admin.php` | Dashboard presensi, warta, dan artikel (dengan editor) |
| `inc/helpers.php` | Fungsi bantu dashboard: URL, escape HTML, potong teks UTF-8, tautan berpanah |
| `inc/db.php` | Database presensi dan warta (Supabase/PostgreSQL atau SQLite), daftar kegiatan tetap, dan sesi login. Tabel dibuat otomatis saat pertama kali dibuka |
| `inc/config.example.php` | Contoh pengaturan lokal (`DATABASE_URL`, `ADMIN_SETUP_CODE`) |
| `api/index.php`, `vercel.json` | Menjalankan PHP di Vercel |
| `assets/css/style.css` | Gaya halaman publik |
| `assets/css/admin.css`, `assets/js/admin.js` | Gaya & interaksi dashboard |
| `assets/foto/` | Foto kegiatan dari mitra |
| `assets/js/main.js` | Animasi: intro salib, hero jendela salib, debu cahaya, tirai, parallax, reveal, hitung mundur kebaktian |
| `manifest.webmanifest`, `sw.js`, `offline.html` | PWA: bisa dipasang di HP dan tetap terbuka saat luring |

Folder `inc/` dan `storage/` tidak bisa diakses dari browser.

Situs tetap berfungsi tanpa JavaScript: filter Artikel memakai `?kategori=`, dan semua teks langsung tampil.
