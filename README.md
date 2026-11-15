# GKI Kemang Pratama — versi HTML · CSS · JS · PHP

Duplikat situs GKI Kemang Pratama tanpa framework, library, maupun proses build.
Semua efek (intro salib, jendela salib, marquee, partikel cahaya, kursor, parallax,
transisi tirai, hitung mundur ibadah) ditulis dengan CSS dan JavaScript murni.

## Menjalankan

**Opsi A, server bawaan PHP (paling cepat):**

```bash
php -S localhost:8090 router.php
```

Lalu buka http://localhost:8090. File `router.php` menangani URL rapi (`/tentang`, `/ibadah`, …).

**Opsi B, XAMPP / Apache / hosting biasa:**
salin folder ini ke `htdocs` (boleh di subfolder, misalnya `htdocs/gki`), lalu buka
http://localhost/gki. Pastikan `mod_rewrite` aktif agar `.htaccess` bekerja.

Butuh PHP 8.0 atau lebih baru.

**Opsi C, Vercel:**
cukup hubungkan repo ini ke project Vercel. `vercel.json` memakai runtime komunitas
[`vercel-php`](https://github.com/vercel-community/php). Semua URL halaman diarahkan ke
`api/index.php`, yang meneruskannya ke halaman PHP di folder utama. Folder `assets/`
dilayani sebagai file statis.
Catatan: di Vercel, sistem berkas hanya bisa dibaca, jadi pesan formulir tidak tersimpan
ke `storage/pesan.csv`. Isi `whatsapp` atau `email` di `inc/data.php` agar pesan tetap diteruskan.

## Struktur

| Lokasi | Isi |
|---|---|
| `index.php`, `tentang.php`, `ibadah.php`, `pelayanan.php`, `warta.php`, `bergabung.php`, `kontak.php`, `404.php` | Halaman |
| `inc/data.php` | **Semua konten**: jadwal, pelayanan, warta, FAQ, kontak, foto |
| `inc/layout.php` | Kepala halaman, navigasi, menu ponsel, footer |
| `inc/blocks.php` | Komponen yang dipakai ulang (jadwal, galeri, jendela salib, dll.) |
| `inc/helpers.php` | Fungsi bantu: URL, escape, ibadah berikutnya, CSRF |
| `assets/css/style.css` | Seluruh gaya |
| `assets/js/main.js` | Seluruh animasi & interaksi |
| `storage/pesan.csv` | Pesan dari formulir kontak (dibuat otomatis) |

Folder `inc/` dan `storage/` tidak bisa diakses dari browser.

## Mengubah konten

Cukup edit `inc/data.php`. Contoh: menambah warta baru berarti menambah satu baris
di `$bulletins`, dan mengganti jadwal berarti mengubah `$sundayServices`.

Situs tetap berfungsi tanpa JavaScript: filter Pelayanan dan Warta memakai
`?kelompok=` atau `?kategori=`, dan semua teks langsung tampil.

## Formulir kontak

Setiap pesan **selalu** disimpan ke `storage/pesan.csv`. Setelah itu:

- jika `whatsapp` di `inc/data.php` diisi (format `628xxx`), pengunjung diarahkan ke WhatsApp gereja dengan pesan yang sudah terisi;
- jika tidak ada WhatsApp tetapi `email` diisi, pesan dikirim lewat `mail()` (server harus mendukung pengiriman email).

Formulir dilindungi token CSRF dan jebakan bot (*honeypot*).

## Yang masih perlu diisi / dicek (TODO)

- [ ] Nomor telepon, WhatsApp, dan email kantor gereja (`$church` di `inc/data.php`)
- [ ] Jadwal ibadah (diambil dari halaman situs lama tahun 2013, mohon dicek ulang)
- [ ] Foto: sebagian masih foto contoh dari Unsplash. Ganti dengan foto jemaat
      (taruh di `assets/foto/` lalu ubah path di `$photos`)
