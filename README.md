# pweb-eas2026: Website GKI Kemang Pratama

Proyek akhir ER234302 Pemrograman Web (M), Semester Gasal 2026/2027.
Kelompok 02 (PWEB_02). Dosen pengampu: Muhammad Alfian dan Bintang Nuralamsyah.

| Nama | NRP | Peran utama |
|---|---|---|
| Hilmi Taqiyuddin Haq | 5053251012 | Ketua; frontend, UI/UX, dan deployment |
| Matahari Gracio Sinaga | 5053251049 | Fitur dinamis: presensi, rekap laporan, dan PWA |
| Muhammad Zaydan Anugrah Pratama | 5053251040 | Backend dan database |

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

## Fitur yang selesai

**Paket wajib**
- [x] Tampilan rapi di layar HP 360 px tanpa gulir mendatar (sudah dicek di 9 halaman situs live)
- [x] Halaman Kontak dengan tautan WhatsApp dan peta lokasi
- [x] Formulir dengan validasi dan pesan error di halaman (login admin, pemasangan admin pertama,
  input presensi dan akun)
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
- [x] Kelola akun admin (bisa lebih dari satu admin). Daftar kegiatan tetap, tidak diubah dari dashboard
- [x] Data disimpan di Supabase (PostgreSQL) saat di Vercel, atau SQLite saat di XAMPP

**Fitur tambahan**
- [x] Hitung mundur ke ibadah berikutnya (waktu WIB)
- [x] Video pembuka layar penuh di Beranda (salib bercahaya, nama gereja, dan Yohanes 8:12).
  Video ini menggantikan intro salib dan efek jendela salib, supaya situs tidak terlalu banyak efek.
- [x] Filter kategori artikel, tetap jalan walau JavaScript mati

## Fitur yang belum selesai

- CRUD warta mingguan dari dashboard. Daftar warta masih ditulis langsung di `warta.html`, dan berkas PDF-nya
  masih berkas dari situs lama.
- Data petugas dan kehadiran petugas. Dashboard baru mencatat jumlah jemaat yang hadir.
- PWA (manifest dan service worker).
- Gambar pratinjau (`og:image`) untuk SEO.
- Tautan Google Form permohonan. Tombolnya di `permohonan.html` masih bertuliskan
  "Formulir segera tersedia".
- Sebagian foto masih foto contoh dari Unsplash.

Perbedaan isi situs dengan proposal (misalnya Pelayanan menjadi Persekutuan) dijelaskan di
[PROSES.md](PROSES.md#perubahan-dari-proposal). Pemakaian AI dicatat di [AI-LOG.md](AI-LOG.md).

---

# Dokumentasi teknis

Situs ini tidak memakai framework, library, maupun proses build. Situs hampir tanpa animasi: yang
tersisa hanya video pembuka, menu ponsel, filter artikel, dan hitung mundur ibadah, ditulis dengan CSS dan
JavaScript murni.

**Efek dikurangi atas saran dosen (7 Desember).** Intro salib layar penuh, hero jendela salib, partikel
cahaya, tirai antarhalaman, parallax, animasi muncul saat digulir (judul, teks, foto, ayat), angka menghitung naik, garis
kemajuan baca, menu yang bersembunyi saat digulir, dan foto galeri yang membesar juga dihapus. Animasi intro dan jendela salib direkam menjadi video
`assets/video/intro.mp4` (13 detik, 1920 × 1080, tanpa suara, 1,4 MB) yang diputar berulang memenuhi
layar di bagian atas Beranda. Bila pengunjung mengaktifkan "kurangi gerakan" di perangkatnya, video tidak diputar
otomatis.

Sumber video ada di `tools/video-intro/`: `intro.html` berisi animasinya, dan `record.mjs` merekamnya
frame demi frame lewat Chrome tanpa jendela, lalu menggabungkannya dengan ffmpeg. Untuk merekam ulang
(butuh Node.js, Google Chrome, dan ffmpeg):

```bash
node tools/video-intro/record.mjs assets/video
```

## Menjalankan

**Opsi A, server bawaan PHP (paling cepat):**

```bash
php -S localhost:8090 router.php
```

Lalu buka http://localhost:8090. File `router.php` menangani URL rapi (`/tentang`, `/ibadah`, …).

**Opsi B, XAMPP / Apache / hosting biasa:**
salin folder ini ke `htdocs` (boleh di subfolder, misalnya `htdocs/gki`), lalu buka
http://localhost/gki. Pastikan `mod_rewrite` aktif agar `.htaccess` bekerja.

Butuh PHP 8.0 atau lebih baru dengan ekstensi `pdo_sqlite` (sudah aktif di XAMPP).
Untuk memakai Supabase dari XAMPP, aktifkan juga `extension=pdo_pgsql` di `C:\xampp\php\php.ini`.

**Opsi C, Vercel:**
cukup hubungkan repo ini ke project Vercel. `vercel.json` memakai runtime komunitas
[`vercel-php`](https://github.com/vercel-community/php) (sudah diarsipkan pemiliknya pada
29 Okt 2026, jadi tidak ada pembaruan lagi) dan menjalankan PHP di region Singapura (`sin1`).
Semua halaman publik (`/`, `/tentang`, `/ibadah`, `/persekutuan`, `/warta`, `/artikel`, `/permohonan`,
dan `/kontak`) langsung membuka berkas HTML statisnya, dan alamat lama `/pelayanan` serta `/bergabung`
dialihkan di `vercel.json`. URL lain diarahkan ke `api/index.php`, yang meneruskannya ke `/admin` atau halaman 404.
**Catatan:** di Vercel sistem berkas hanya bisa dibaca, jadi dashboard presensi perlu database
Supabase. Lihat [Dashboard presensi di Vercel](#dashboard-presensi-di-vercel-supabase).

Di paket Vercel Hobby, hanya commit dari pemilik project (akun Mitschess) yang di-deploy. Anggota lain
cukup membuka pull request, lalu pemilik project yang menekan tombol merge.

## Halaman

| URL | Isi |
|---|---|
| `/` | Beranda |
| `/tentang` | Visi, misi, sejarah, dan Majelis Jemaat (pendeta, ketua, sekretaris) |
| `/ibadah` | Jadwal kebaktian Minggu, ibadah kategorial, katekisasi, peta |
| `/persekutuan` | Komisi Pemuda (Kebersamaan, Growth), Komisi Dewasa (Persekutuan Wanita, Persekutuan Pria, Bincang Jemaat), Komisi Jemaat Senior, menurut rentang usia |
| `/warta` | Warta jemaat (PDF) |
| `/artikel` | Artikel & renungan dengan filter kategori |
| `/permohonan` | Jenis permohonan dan tautan Google Form untuk mengirim surat permohonan |
| `/kontak` | Instagram gereja, pemuda, remaja, email gereja, YouTube, telepon/WhatsApp, alamat & peta |
| `/admin` | Dashboard presensi (perlu login) |

Alamat lama `/pelayanan` dan `/bergabung` dialihkan otomatis ke `/persekutuan` dan `/permohonan`.

## Mengubah konten

Cukup edit `inc/data.php`. Yang masih perlu diisi atau dicek:

- [ ] Tautan Google Form permohonan: ganti tombol "Formulir segera tersedia" di `permohonan.html`
- [ ] Warta terbaru beserta berkas PDF-nya: di `warta.html` (tiga teratas juga di `index.html`)
- [ ] `$photos`: ganti foto contoh Unsplash dengan foto jemaat di `assets/foto/`
- [ ] `$visi` dan `$misi`: cocokkan dengan rumusan resmi

Selama tautan atau nama masih kosong, situs menampilkan "Tautan menyusul", "Nama menyusul",
"Jadwal menyusul", atau "Formulir segera tersedia".

## Dashboard presensi (`/admin`)

Mencatat **jumlah jemaat yang hadir** di tiap kebaktian dan persekutuan.
Tautan kecil "Admin" ada di bagian bawah footer.

Tempat data disimpan:

- **`DATABASE_URL` diisi** (Supabase / PostgreSQL): di database itu. Wajib di Vercel.
- **`DATABASE_URL` kosong**: di berkas `storage/presensi.sqlite` (XAMPP / hosting PHP biasa;
  dibuat otomatis, tidak bisa diakses dari browser, dan tidak ikut di-commit).

Tabel dibuat otomatis saat `/admin` pertama dibuka. Sesi login juga disimpan di database.

**Pemasangan pertama (XAMPP / hosting biasa):**

1. Buka `/admin`. Situs membuat berkas `storage/kode-pemasangan.txt`.
2. Buka berkas itu di server (XAMPP: di folder situs ini), salin kodenya.
3. Isi kode, nama pengguna, dan kata sandi untuk membuat akun admin pertama.
   Berkas kode terhapus otomatis setelah akun dibuat.

### Dashboard presensi di Vercel (Supabase)

1. Buat project gratis di [supabase.com](https://supabase.com). Pilih region
   **Southeast Asia (Singapore)** agar dekat dengan server Vercel (`sin1`). Catat kata sandi database.
2. Di project Supabase, klik **Connect**, lalu salin URI di bagian **Transaction pooler**
   (port `6543`). Ganti `[YOUR-PASSWORD]` dengan kata sandi database.
   Jangan pakai "Direct connection": Vercel tidak bisa memakainya.
3. Di Vercel: **Project → Settings → Environment Variables**, tambahkan:

   | Nama | Isi |
   |---|---|
   | `DATABASE_URL` | URI dari langkah 2 |
   | `ADMIN_SETUP_CODE` | kode bebas, minimal 8 karakter, untuk membuat akun admin pertama |

4. Deploy ulang (Deployments → ⋯ → Redeploy), buka `/admin`, isi kode dari `ADMIN_SETUP_CODE`,
   lalu buat akun admin. Setelah akun pertama ada, kode itu tidak dipakai lagi.

Untuk mencoba Supabase dari XAMPP: salin `inc/config.example.php` menjadi `inc/config.local.php`
(tidak ikut di-commit) dan isi `DATABASE_URL` di sana.

Tabel di Supabase memakai Row Level Security tanpa aturan, jadi tidak bisa dibaca lewat API publik
Supabase; hanya situs ini yang bisa. Project Supabase gratis **dijeda bila sekitar seminggu tidak
dipakai**; aktifkan lagi lewat tombol **Restore** di dashboard Supabase.

**Fitur:**

- **Ringkasan**: total kehadiran per bulan (dibanding bulan lalu), rata-rata per Minggu,
  dan rekap per kegiatan.
- **Input presensi**: pilih tanggal, isi jumlah hadir untuk semua kegiatan sekaligus.
  Membuka tanggal yang sudah terisi berarti mengubahnya.
- **Riwayat**: filter per bulan/kegiatan, hapus data, dan unduh CSV (bisa dibuka di Excel).
  Kelompok `Kebaktian Minggu` dipakai untuk menghitung rata-rata.
- **Akun**: ganti kata sandi, tambah atau hapus admin lain.

Daftar kegiatan tetap, diisi sekali dari `inc/data.php` (tiga kebaktian Minggu dan semua persekutuan)
saat tabel `kegiatan` masih kosong. Dashboard hanya untuk presensi, jadi kalau daftarnya perlu diubah,
ubah langsung di tabel `kegiatan` (Table Editor Supabase).

Keamanan: kata sandi di-hash, login dibatasi 5 percobaan per 15 menit, semua formulir memakai token CSRF.

**Cadangan data:** unduh CSV dari menu Riwayat secara berkala. Di XAMPP, salin juga berkas
`storage/presensi.sqlite`.

## Struktur

| Lokasi | Isi |
|---|---|
| `index.html`, `tentang.html`, `ibadah.html`, `persekutuan.html`, `warta.html`, `artikel.html`, `permohonan.html`, `kontak.html` | Halaman statis (HTML + CSS, tanpa PHP dan JavaScript). Isinya ditulis langsung di berkas, jadi header, footer, dan jadwal perlu diubah di kedelapannya |
| `404.php` | Halaman 404 (PHP) |
| `admin.php` | Dashboard presensi |
| `inc/data.php` | **Semua konten** |
| `inc/layout.php` | Kepala halaman, navigasi, menu ponsel, footer |
| `inc/blocks.php` | Komponen yang dipakai ulang (jadwal, garis waktu, daftar komisi, media sosial, dll.) |
| `inc/helpers.php` | Fungsi bantu: URL, escape, ibadah berikutnya |
| `inc/db.php` | Database presensi (Supabase/PostgreSQL atau SQLite) & sesi login |
| `inc/config.example.php` | Contoh pengaturan lokal (`DATABASE_URL`, `ADMIN_SETUP_CODE`) |
| `api/index.php`, `vercel.json` | Menjalankan PHP di Vercel |
| `assets/css/style.css`, `assets/js/main.js` | Gaya, animasi & interaksi situs |
| `assets/css/admin.css`, `assets/js/admin.js` | Gaya & interaksi dashboard |
| `assets/foto/` | Foto kegiatan dari mitra |
| `assets/video/` | Video pembuka Beranda dan gambar posternya |
| `tools/video-intro/` | Sumber animasi video pembuka dan skrip perekamnya (tidak dimuat oleh situs) |

Folder `inc/` dan `storage/` tidak bisa diakses dari browser.

Situs tetap berfungsi tanpa JavaScript: filter Artikel memakai `?kategori=`, dan semua teks langsung tampil.
