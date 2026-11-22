# GKI Kemang Pratama — versi HTML · CSS · JS · PHP

Situs GKI Kemang Pratama tanpa framework, library, maupun proses build.
Semua efek (intro salib, jendela salib, marquee, partikel cahaya, transisi tirai,
hitung mundur ibadah) ditulis dengan CSS dan JavaScript murni.

**Gerak di laptop dikurangi** (lebar layar ≥ 1024 px): tanpa parallax, kursor kustom,
tombol magnet, gulir halus, tirai antarhalaman, dan scroll horizontal di halaman Tentang.
Marquee bergeser pelan tanpa ikut kecepatan scroll, partikel cahaya setengahnya, dan
hero jendela salib lebih pendek. Di ponsel tampilan tetap seperti semula. Batasnya diatur
di `@media (min-width: 1024px)` di `style.css` dan `calm` di `main.js`.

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
Semua URL halaman diarahkan ke `api/index.php`, yang meneruskannya ke halaman PHP di folder utama.
**Catatan:** di Vercel sistem berkas hanya bisa dibaca, jadi dashboard presensi perlu database
Supabase. Lihat [Dashboard presensi di Vercel](#dashboard-presensi-di-vercel-supabase).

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
| `/kontak` | Instagram gereja, pemuda, remaja, email gereja, YouTube, alamat & peta |
| `/admin` | Dashboard presensi (perlu login) |

Alamat lama `/pelayanan` dan `/bergabung` dialihkan otomatis ke `/persekutuan` dan `/permohonan`.

## Mengubah konten

Cukup edit `inc/data.php`. Yang masih perlu diisi (bertanda `TODO`):

- [ ] `$socials`: tautan Instagram Gereja, Instagram Pemuda, Instagram Remaja, Email Gereja, YouTube
- [ ] `$permohonanForm`: tautan Google Form permohonan
- [ ] `$majelis`: nama Ketua & Sekretaris Majelis Jemaat (nama pendeta juga mohon dicek ulang)
- [ ] `$visi` dan `$misi`: cocokkan dengan rumusan resmi
- [ ] `$persekutuan`: rentang usia dan jadwal tiap persekutuan
- [ ] `$church`: telepon & WhatsApp kantor gereja (opsional)
- [ ] `$sundayServices`: jadwal kebaktian (diambil dari situs lama tahun 2013)
- [ ] Foto: sebagian masih foto contoh dari Unsplash. Taruh foto jemaat di `assets/foto/` lalu ubah `$photos`

Selama tautan/nama masih kosong, situs menampilkan "Tautan menyusul", "Nama menyusul",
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
  grafik 12 Minggu terakhir per kebaktian, dan rekap per kegiatan.
- **Input presensi**: pilih tanggal, isi jumlah hadir untuk semua kegiatan sekaligus.
  Membuka tanggal yang sudah terisi berarti mengubahnya.
- **Riwayat**: filter per bulan/kegiatan, hapus data, dan unduh CSV (bisa dibuka di Excel).
- **Kegiatan**: tambah, ubah nama/kelompok, nonaktifkan, atau hapus kegiatan.
  Kelompok `Kebaktian Minggu` dipakai untuk grafik dan rata-rata.
- **Akun**: ganti kata sandi, tambah atau hapus admin lain.

Daftar kegiatan awal diambil sekali dari `inc/data.php` (kebaktian Minggu, ibadah kategorial,
dan semua persekutuan). Setelah itu diatur dari menu Kegiatan.

Keamanan: kata sandi di-hash, login dibatasi 5 percobaan per 15 menit, semua formulir memakai token CSRF.

**Cadangan data:** unduh CSV dari menu Riwayat secara berkala. Di XAMPP, salin juga berkas
`storage/presensi.sqlite`.

## Struktur

| Lokasi | Isi |
|---|---|
| `index.php`, `tentang.php`, `ibadah.php`, `persekutuan.php`, `warta.php`, `artikel.php`, `permohonan.php`, `kontak.php`, `404.php` | Halaman |
| `pelayanan.php`, `bergabung.php` | Pengalihan dari alamat lama |
| `admin.php` | Dashboard presensi |
| `inc/data.php` | **Semua konten** |
| `inc/layout.php` | Kepala halaman, navigasi, menu ponsel, footer |
| `inc/blocks.php` | Komponen yang dipakai ulang (jadwal, garis waktu, daftar komisi, media sosial, dll.) |
| `inc/helpers.php` | Fungsi bantu: URL, escape, ibadah berikutnya |
| `inc/db.php` | Database presensi (Supabase/PostgreSQL atau SQLite) & sesi login |
| `inc/config.example.php` | Contoh pengaturan lokal (`DATABASE_URL`, `ADMIN_SETUP_CODE`) |
| `assets/css/style.css`, `assets/js/main.js` | Gaya, animasi & interaksi situs |
| `assets/css/admin.css`, `assets/js/admin.js` | Gaya & interaksi dashboard |

Folder `inc/` dan `storage/` tidak bisa diakses dari browser.

Situs tetap berfungsi tanpa JavaScript: filter Artikel memakai `?kategori=`, dan semua teks langsung tampil.
