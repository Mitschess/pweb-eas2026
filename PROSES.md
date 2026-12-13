# PROSES

## Mitra dan masalahnya

Mitra kami adalah **GKI Kemang Pratama**, Bekasi. Kami terhubung lewat kenalan salah satu anggota dengan pengurus
gereja, lalu diteruskan ke Majelis Jemaat Bidang Penelitian dan Pengembangan (narahubung: Bapak Philips Hutagalung
dan Ibu Yolga Octavianti).

Situs lama gereja dibuat tahun 2013, dan warta terakhirnya bertanggal 3 April 2022. Dari wawancara 10 November 2026:

- informasi di situs tidak diperbarui sejak beberapa tahun lalu,
- melihat hasil pendataan kehadiran jemaat butuh waktu lama,
- TU gereja ingin membuat laporan kehadiran.

Yang tidak boleh ditampilkan: nilai persembahan dan laporan keuangan gereja.

## Pembagian tugas

| Anggota                         | Peran di proposal                  | Yang dikerjakan                                                                                                                                                                                                     |
| ------------------------------- | ---------------------------------- | ------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| Hilmi Taqiyuddin Haq            | Ketua; frontend, UI/UX, deployment | Wireframe; semua halaman (PHP, CSS, JS); dashboard presensi, kelola warta (CRUD), dan koneksi Supabase; deploy Vercel dan domain; merge pull request ke `main`                                                                            |
| Matahari Gracio Sinaga          | Presensi dan rekap laporan         | Pertemuan dengan mitra 10 dan 13 November; isi konten dari mitra (pendeta dan majelis, kontak, jadwal), foto kegiatan, dan perbaikan tampilan beberapa halaman (commit `86ebdc4`, `0ab4de9`, `8c35a05`); _lengkapi_ |
| Muhammad Zaydan Anugrah Pratama | Backend dan database               | Pertemuan dengan mitra 10 dan 13 November; _lengkapi_                                                                                                                                                               |

## Perubahan dari proposal

Pada 22 November mitra mengirim 8 poin revisi (lengkapnya di AI-LOG.md bagian 5). Karena itu isi situs berbeda
dari rencana di proposal:

| Di proposal                                                                                    | Sekarang                                                                     | Alasan                                                             |
| ---------------------------------------------------------------------------------------------- | ---------------------------------------------------------------------------- | ------------------------------------------------------------------ |
| Halaman Pelayanan (daftar komisi dan tim)                                                      | Halaman Persekutuan, dikelompokkan menurut rentang usia                      | Revisi mitra poin 1                                                |
| Halaman Bergabung dengan formulir yang disimpan ke tabel `pendaftaran`                         | Halaman Permohonan dengan tautan Google Form                                 | Revisi mitra poin 5                                                |
| Formulir kontak                                                                                | Dihapus. Kontak berisi Instagram, email, YouTube, telepon/WhatsApp, dan peta | Revisi mitra poin 6 dan 7                                          |
| Artikel menjadi bagian dari Warta                                                              | Menu Artikel terpisah                                                        | Revisi mitra poin 4                                                |
| Admin: CRUD warta, kehadiran jemaat, kehadiran petugas | CRUD warta (judul, tanggal, tautan PDF) dan presensi jumlah jemaat | Revisi poin 8 hanya meminta presensi; CRUD warta tetap dibuat karena termasuk indikator keberhasilan di proposal. Data petugas belum dibuat |
| 7 tabel (`admin`, `warta`, `kegiatan`, `petugas`, `kehadiran`, `tugas_petugas`, `pendaftaran`) | 6 tabel (di bawah) | Menyesuaikan fitur yang dibuat |

## Rancangan struktur data

Konten halaman publik (jadwal, persekutuan, majelis, artikel, media sosial) ditulis langsung di berkas
HTML statisnya. Database dipakai dashboard presensi dan daftar warta. Tabelnya dibuat otomatis oleh `db_migrate()`
(dan `db_migrate_warta()` untuk tabel `warta`) saat `/admin` atau `/warta` pertama kali dibuka.

```sql
users          (id, username, password_hash, created_at)
               -- username unik tanpa membedakan huruf besar-kecil
kegiatan       (id, nama, kelompok, urutan, aktif)
               -- kelompok: "Kebaktian Minggu", "Ibadah Kategorial", atau nama komisi
presensi       (id, tanggal, kegiatan_id → kegiatan, jumlah, catatan, dicatat_oleh, updated_at)
               -- UNIQUE (tanggal, kegiatan_id); jumlah >= 0
login_attempts (ip, waktu)          -- untuk membatasi percobaan login
sesi           (id, data, diubah)   -- sesi login PHP
warta          (id, tanggal, judul, file_pdf, dibuat_oleh, updated_at)
               -- file_pdf: tautan PDF (mis. Google Drive); tanggal: hari Minggu terbitnya warta
```

Gambar skemanya ada di `database/db_schema.jpeg`, dan definisinya di `database/database_schema.sql`.

Contoh satu baris `presensi`:

```js
{ id: 12, tanggal: "2026-11-22", kegiatan_id: 2, jumlah: 214,
  catatan: "", dicatat_oleh: "admin", updated_at: "2026-11-22 13:05:41" }
```

Daftar kegiatan tetap, ditulis di `KEGIATAN_TETAP` dalam `inc/db.php` (tiga kebaktian Minggu dan semua persekutuan)
dan diisi sekali saat tabel `kegiatan` masih kosong.
Dashboard hanya dipakai untuk presensi; menu Kegiatan dihapus pada 13 Desember karena daftarnya tidak berubah.

## Keputusan desain

**Database punya dua mode: PostgreSQL (Supabase) bila `DATABASE_URL` diisi, SQLite bila kosong.**

- Di Vercel sistem berkas hanya bisa dibaca, jadi SQLite tidak bisa menyimpan data di sana.
- Saat dijalankan di komputer sendiri (`php -S localhost:8090 router.php`), SQLite langsung jalan tanpa perlu membuat akun database.
- SQL yang dipakai sengaja yang didukung keduanya, misalnya `INSERT … ON CONFLICT … DO UPDATE`.

**Satu kegiatan hanya punya satu angka per tanggal** (`UNIQUE (tanggal, kegiatan_id)`).

- Menyimpan presensi memakai upsert, jadi membuka tanggal yang sudah terisi berarti mengubahnya.
- Mengosongkan isian berarti menghapus data kegiatan itu pada tanggal tersebut.
- Semua kegiatan untuk satu tanggal disimpan dalam satu transaksi.

Keputusan lain:

- **Sesi login disimpan di database**, bukan berkas. Di Vercel tiap permintaan bisa dilayani server yang berbeda,
  jadi berkas sesi dari permintaan sebelumnya belum tentu ada.
- **Akun admin pertama butuh kode pemasangan.** Halaman `/admin` bisa dibuka siapa saja, jadi tanpa kode itu orang
  lain bisa membuat akun admin lebih dulu. Di Vercel kodenya diambil dari `ADMIN_SETUP_CODE`, di komputer sendiri dari berkas
  `storage/kode-pemasangan.txt`.
- **Kegiatan yang sudah punya data presensi tidak bisa dihapus** (`ON DELETE RESTRICT`), supaya riwayatnya tetap ada.
- **Warta disimpan sebagai tautan PDF, bukan unggahan berkas.** Sistem berkas Vercel hanya bisa dibaca, jadi PDF
  tidak bisa disimpan di server. Admin mengunggah PDF ke Google Drive lalu menempel tautannya; tautan harus diawali
  `https://`. Saat tabel `warta` pertama kali dibuat, lima warta lama ikut dimasukkan (`WARTA_AWAL` di `inc/db.php`).
- **Beranda hanya menautkan ke halaman Warta.** Beranda tetap HTML statis, jadi daftar warta tidak ditulis di sana
  supaya tidak basi saat admin menambah warta baru.
- **CSV memakai BOM dan pemisah `;`**, supaya langsung terbuka rapi di Excel berbahasa Indonesia.
- **Tabel di Supabase memakai Row Level Security tanpa aturan.** Tabel tidak bisa dibaca lewat API publik Supabase,
  hanya lewat koneksi database milik situs ini.
- **Server Vercel diatur di Singapura (`sin1`)**, sama dengan lokasi database Supabase, supaya kueri cepat.
- **Semua teks ditampilkan lewat `e()`** (`htmlspecialchars`), supaya isian seperti `<b>` tampil sebagai teks biasa.
- **Filter artikel memakai `?kategori=`**, jadi tetap jalan walaupun JavaScript mati. JS hanya membuatnya tanpa reload.
- **Efek animasi dikurangi atas saran dosen (7 Desember).** Sebelumnya gerak hanya dikurangi di laptop, sesuai
  permintaan mitra. Kini intro salib, hero jendela salib, partikel cahaya, tirai antarhalaman, parallax, serta animasi muncul saat digulir dihapus
  di semua ukuran layar. Animasi intro direkam menjadi video yang diputar layar penuh di Beranda, karena video
  cukup diputar oleh browser, tanpa JavaScript yang menghitung gerak setiap frame.

## Bug dan kendala

### 1. Di Vercel, browser mengunduh file PHP

- **Gejala:** membuka situs malah mengunduh file 4 kB, dan halaman lain 404.
- **Penyebab:** Vercel tidak menjalankan PHP tanpa runtime tambahan, jadi file `.php` dikirim apa adanya.
- **Solusi:** `vercel.json` memakai runtime komunitas `vercel-php`, dan `api/index.php` meneruskan URL seperti
  `/tentang` ke `tentang.php`.

### 2. Domain berstatus "Invalid Configuration"

- **Gejala:** domain `gkikemangpratama.web.id` merah di Vercel dan situs tidak bisa dibuka.
- **Penyebab:** nameserver sudah diarahkan ke Vercel, padahal record DNS diisi di panel IDwebhost. Selama nameserver
  menunjuk ke Vercel, isian di IDwebhost diabaikan.
- **Solusi:** nameserver dikembalikan ke bawaan IDwebhost, lalu diisi record A `@` → `216.198.79.1` dan CNAME `www`
  sesuai nilai dari Vercel.

### 3. Dashboard tidak bisa menyimpan data di Vercel

- **Penyebab:** SQLite menyimpan data di berkas, sedangkan sistem berkas Vercel hanya bisa dibaca.
- **Solusi:** dashboard bisa memakai Supabase (lihat Keputusan desain).

### 4. Koneksi ke Supabase gagal dari Vercel

- **Gejala:** connection string pertama berbentuk `db.….supabase.co:5432`.
- **Penyebab:** alamat "Direct connection" itu hanya punya IPv6, sedangkan Vercel hanya bisa tersambung lewat IPv4.
- **Solusi:** memakai URI **Transaction pooler** (`….pooler.supabase.com:6543`).

### 5. Deploy kiriman Matahari ditolak Vercel

- **Gejala:** setelah Matahari push dan merge PR, Vercel menolak deploy dengan pesan
  "Git author mthrigrc must have access to the project on Vercel to create deployments."
- **Penyebab:** di paket Hobby, Vercel hanya men-deploy commit dari pemilik project (akun Mitschess).
- **Solusi:** Matahari cukup membuka pull request, lalu Hilmi yang menekan tombol merge, sehingga merge commit-nya
  atas nama pemilik project.

### 6. Judul "Penyertaan-Nya" terpotong

- **Gejala:** di halaman Tentang, judulnya pecah menjadi "Penyertaan-" dan "Nya" di dua baris.
- **Solusi:** kata itu dibungkus `<span class="nowrap">`, dan ukuran font judulnya disesuaikan.

### 7. Foto berukuran besar (belum diperbaiki)

- `hut_ri.jpg` (4,4 MB), `tampak_depan.jpeg` (4,3 MB), `mimbar_gereja.png` (2,3 MB), dan `kebersamaan_pemuda.jpeg`
  (2,1 MB) membuat halaman lambat dibuka di HP. Rencananya diperkecil tanpa mengubah tampilan.

## Alur kode (untuk ditelusuri)

**Saat halaman publik dibuka (misalnya `/tentang`):**

1. `vercel.json` (Vercel) atau `router.php` (`php -S` di komputer sendiri) membuka `tentang.html` secara langsung.
2. Semua halaman publik adalah HTML statis tanpa PHP dan JavaScript; isinya ditulis langsung di berkasnya.

**Saat alamat lain dibuka (misalnya `/admin` atau alamat yang tidak ada):**

1. `vercel.json` meneruskannya ke `api/index.php`, yang menjalankan `admin.php` atau `warta.php`, atau menampilkan `404.html`
   dengan status 404 (di komputer sendiri, `router.php` yang melakukannya).
2. `admin.php` dan `warta.php` memuat `inc/helpers.php` (fungsi bantu) dan `inc/db.php` (database dan sesi login).

**Saat admin login:**

1. Formulir mengirim `aksi=login`, lalu `token_ok()` mengecek token CSRF.
2. `too_many_attempts()` menolak bila IP itu sudah salah 5 kali dalam 15 menit.
3. `password_verify()` mencocokkan kata sandi dengan `password_hash` di tabel `users`.
   Kalau salah, `record_attempt()` mencatat percobaan itu.
4. Kalau benar, `session_regenerate_id()` membuat ID sesi baru, dan `$_SESSION['uid']` diisi.

**Saat presensi disimpan:**

1. Formulir mengirim `aksi=simpan` beserta tanggal dan `jumlah[id_kegiatan]` untuk tiap kegiatan.
2. `valid_date()` menolak tanggal yang tidak valid atau di masa depan.
3. Dalam satu transaksi, setiap isian diperiksa: kosong berarti `DELETE`, bilangan bulat 0–100.000 berarti upsert,
   selain itu dilewati dan dilaporkan.
4. `flash()` menyimpan pesan berhasil atau error, lalu halaman dialihkan kembali (pola Post/Redirect/Get), jadi
   menekan refresh tidak mengirim ulang data.

**Saat warta ditambah atau diubah (menu Warta di `/admin`):**

1. Formulir mengirim `aksi=warta_simpan` beserta `id` (kosong berarti tambah), `tanggal`, `judul`, dan `file_pdf`.
2. Judul wajib diisi, `valid_warta_date()` menolak tanggal tidak valid atau lebih dari 60 hari ke depan, dan
   `valid_pdf_url()` menolak tautan yang bukan alamat `http(s)://` lengkap. Kalau ada yang salah, isian disimpan
   di sesi supaya tidak hilang, lalu pesan error ditampilkan.
3. Kalau valid, data disimpan dengan `INSERT` atau `UPDATE`; hapus memakai `aksi=warta_hapus` setelah konfirmasi.
4. Halaman `/warta` (`warta.php`) memanggil `warta_terbaru()`, yang mengambil semua warta urut dari tanggal terbaru.

## Langkah pengerjaan

1. 9 November: membuat prototipe redesign situs gereja (React), lalu deploy ke Vercel untuk dicoba
2. 10 November: pertemuan pertama dengan mitra (daring), presentasi rencana awal
3. 12 November: membuat ulang situs dengan HTML, CSS, JS, dan PHP saja
4. 13 November: pertemuan kedua dengan mitra, membahas hosting, domain, dan panel admin
5. 15 November: memasukkan situs ke repo GitHub, menjalankan PHP di Vercel, dan memasang domain `gkikemangpratama.web.id`
6. 20 November: membuat wireframe 7 halaman dan menyusun proposal
7. 22 November: menerapkan 8 poin revisi dari mitra (Persekutuan, Tentang, Artikel, Permohonan, Kontak,
   gerak dikurangi di laptop) dan membuat dashboard presensi
8. 22 November: menyambungkan dashboard ke Supabase supaya jalan di Vercel
9. 23 November: mengganti data konten dari mitra (PR #3) dan menghapus pita teks berjalan di beranda
10. 25 dan 27 November: menambah foto kegiatan, foto pendeta dan majelis, serta merapikan tampilan beberapa halaman (PR #7 dan #8)
11. 5 Desember: melengkapi README, AI-LOG, dan PROSES
12. 7 Desember: mengurangi efek animasi atas saran dosen; intro diganti video layar penuh di Beranda
13. 11–13 Desember: semua halaman publik dijadikan HTML statis, admin dikhususkan untuk presensi, dan berkas yang
    tidak dipakai lagi dihapus (PR #10, #12–#16)
14. 13 Desember: menambah kelola warta (CRUD) di dashboard, halaman Warta membaca dari database, dan merapikan
    tampilan admin di layar 360 px (PR #17)
