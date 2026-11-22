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

**Opsi C, Vercel:**
cukup hubungkan repo ini ke project Vercel. `vercel.json` memakai runtime komunitas
[`vercel-php`](https://github.com/vercel-community/php). Semua URL halaman diarahkan ke
`api/index.php`, yang meneruskannya ke halaman PHP di folder utama.
**Catatan:** di Vercel sistem berkas hanya bisa dibaca, jadi **dashboard presensi tidak bisa
menyimpan data** di sana (halaman `/admin` akan menampilkan pemberitahuan). Pakai XAMPP atau
hosting PHP biasa untuk dashboard.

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

Mencatat **jumlah jemaat yang hadir** di tiap kebaktian dan persekutuan. Data disimpan di
`storage/presensi.sqlite` (dibuat otomatis, tidak bisa diakses dari browser, dan tidak ikut di-commit).
Tautan kecil "Admin" ada di bagian bawah footer.

**Pemasangan pertama:**

1. Buka `/admin`. Situs membuat berkas `storage/kode-pemasangan.txt`.
2. Buka berkas itu di server (XAMPP: di folder situs ini), salin kodenya.
3. Isi kode, nama pengguna, dan kata sandi untuk membuat akun admin pertama.
   Berkas kode terhapus otomatis setelah akun dibuat.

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

**Cadangan data:** salin berkas `storage/presensi.sqlite` secara berkala.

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
| `inc/db.php` | Database presensi (SQLite) |
| `assets/css/style.css`, `assets/js/main.js` | Gaya, animasi & interaksi situs |
| `assets/css/admin.css`, `assets/js/admin.js` | Gaya & interaksi dashboard |

Folder `inc/` dan `storage/` tidak bisa diakses dari browser.

Situs tetap berfungsi tanpa JavaScript: filter Artikel memakai `?kategori=`, dan semua teks langsung tampil.
