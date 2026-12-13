# AI-LOG

AI yang dipakai: **Claude (Claude Code, aplikasi desktop)**, dipakai oleh Hilmi dari 9 November sampai
13 Desember 2026 dalam beberapa sesi percakapan. Prompt dikutip apa adanya; bagian yang panjang disingkat
dengan "…".

Situs sempat dibuat dua kali. Versi pertama memakai React + Vite dan tidak dipakai lagi (ada di luar repo).
Versi kedua dibuat ulang hanya dengan HTML, CSS, JS, dan PHP, dan itulah isi repo ini. Entri di bawah
dikelompokkan per tahap, sesuai urutan commit.

Bagian 1–11 adalah pemakaian AI oleh Hilmi. Pemakaian AI oleh Matahari dan Zaydan dicatat di bagian akhir.

### 1. Versi pertama (React), tidak dipakai (9 November)

- **Prompt:**
  - "nah disini saya mau meredesign total dan memberi penyegaran terhadap web gereja, yaitu https://gkikemangpratama.org/ …"
  - "apakah anda bisa membuat yang wow dan jangan terlalu terlihat ai"
  - "anda boleh pakai foto apapun jg boleh kok untuk jadi mockupnya, misal kayak orang fasilitas gereja atau apa gitu"
  - "jangan terlalu banyak tulisan, … kasih kesan yang merohani gitu"
  - "oke, apakah anda bisa bikin lebih sigma keren gacor gitu, dinamis, tetapi tetap nuansa rohani"
  - "coba deploy vercel"
- **Dipakai:** rancangan tampilan dan efeknya (intro salib, jendela salib, partikel cahaya, tirai antarhalaman)
  menjadi dasar versi PHP. Kode React-nya tidak dipakai.
- **Diubah:** foto bernuansa Ortodoks/Katolik diganti foto gedung dan jendela gereja, karena GKI gereja Protestan.
  Foto galeri yang tanpa sengaja memperlihatkan kardus merek rokok juga diganti.

### 2. Kerangka situs PHP (12 November, commit `81df27d`)

- **Prompt:** "coba sekarang buat duplicate web ini di folder C:\Users\Asus\Downloads\web-gki-html, tapi anda hanya bisa menggunakan html css js dan php saja"
- **Dipakai:**
  - `inc/data.php` (semua konten), `inc/helpers.php` (`url()`, `asset()`, `e()`, `next_service()`)
  - `inc/layout.php` (`page_start()`, `page_end()`) dan komponen di `inc/blocks.php`
  - 8 halaman PHP, `assets/css/style.css`, `assets/js/main.js` (JavaScript murni tanpa library)
  - `.htaccess` dan `router.php` untuk URL rapi seperti `/tentang`
- **Diubah:**
  - Salib di pita teks berjalan terlalu kecil, karena ukuran font dipasang di tiap item → ukuran dipindah ke wadahnya
  - Filter awalnya hanya jalan dengan JS → semua item dirender, yang tidak cocok diberi atribut `hidden`,
    jadi `?kategori=` tetap jalan tanpa JS

### 3. GitHub, Vercel, dan domain (15 November, commit `d79556f`)

- **Prompt:**
  - "https://github.com/Mitschess/pweb-eas2026.git, nah ini folder gki html masukin kesitu"
  - "hapus trail commit claude"
  - "bentar gini aja saya hapus semua, tolong tuntun saya dari mulai add di vercel hingga kelola dns"
  - "oke sudah hijau tapi ketika saya akses ke webnya itu malah downlaod file gini"
- **Dipakai:** `vercel.json` (runtime `vercel-php`) dan `api/index.php` (meneruskan semua URL ke halaman PHP yang sesuai)
- **Diubah:**
  - Bug: di Vercel browser mengunduh kode PHP mentah (detail di PROSES.md)
  - Pengaturan domain di IDwebhost dan Vercel saya kerjakan sendiri. AI hanya memandu langkahnya dan mengecek DNS.

### 4. Wireframe dan proposal (12 dan 20 November, bukan kode)

- **Prompt:**
  - "nah dari web ini apakah anda bisa desain wireframe di figma saya"
  - "ini rollback ke yang awal sebelum saya chat malam ini … dan kemdian baru buat wireframenya"
  - "@Proposal_02 (1).docx apakah sudah oke?"
  - "tolong buat docx terus kasih yang baru yang sebaiknya dilengkapi kasih highlight hijau, termasuk gamabran proyek"
- **Dipakai:** 7 wireframe abu-abu (PNG dan SVG) untuk proposal, dan saran isian proposal yang ditandai hijau.
  Isian itu kami periksa dan sesuaikan sendiri. Semua informasi tentang mitra berasal dari pertemuan dengan mitra.

### 5. Revisi dari mitra (20 dan 22 November, commit `4d8e308`)

- **Prompt:** "dari web ini toong perbaiki" + daftar revisi dari mitra:
  1. menu pelayanan isinya diganti dengan informasi persekutuan dan namanya diganti persekutuan (sesuai rentang umur) …
  2. bisa dikurangi pergerakan di websitenya (khusus laptop)
  3. nama pendeta, ketua majelis jemaat, dan nama sekretaris dipindah ke menu tentang (visi, misi, dan sejarah)
  4. menambahkan menu artikel (dipisah dari warta)
  5. menu bergabung diganti nama permohonan yang berisi link gform untuk submit surat permohonan
  6. di menu kontak, masukan link ig gereja, ig pemuda, ig remaja, email gereja, dan youtube
  7. di menu kontak, hapus yang kirim pesan
  8. dan dashboard admin untuk presensi
- **Dipakai:**
  - `persekutuan.php`, `artikel.php`, `permohonan.php`, `tentang.php` (visi, misi, sejarah, majelis), `kontak.php`
  - `komisi_index()`, `timeline()`, `social_list()` di `inc/blocks.php`
  - konstanta `calm` di `main.js` dan blok `@media (min-width: 1024px)` di `style.css` (gerak dikurangi di laptop)
  - pengalihan 301 di `pelayanan.php` dan `bergabung.php`
  - dashboard: `admin.php`, `inc/db.php` (SQLite), `assets/css/admin.css`, `assets/js/admin.js`
- **Diubah:**
  - Daftar yang sama pertama kali dikirim 20 November bersama permintaan desain baru ("nah efek awa itu gpp yg salib itu
    biarin, dan ini logonya", "loh saya ingin salib waktu opening…"). Hasilnya bertema biru, dan saya batalkan:
    "ini rollback ke yang awal sebelum saya chat malam ini…". Pada 22 November revisi diterapkan ulang di desain asli.
    Kode dashboard diambil dari versi yang dibatalkan, lalu disesuaikan dengan warna situs.
  - Judul "Penyertaan-Nya" terpotong di tanda hubung → dibungkus `<span class="nowrap">`
  - `<title>` dashboard menampilkan tag HTML mentah → `strip_tags()` + `html_entity_decode()`

### 6. Dashboard dengan Supabase (22 November, commit `907c40a`)

- **Prompt:**
  - "berarti perlu connect ke supabase>"
  - "Ya, kerjakan"
  - "apakah gitu, dan untuk yang admin setup code itu gmn"
  - "kode pemasangan ini apa"
  - "oh ini adminnya cuman satu akun kah?"
- **Dipakai:**
  - `db()` memakai PostgreSQL bila `DATABASE_URL` diisi, dan SQLite bila kosong
  - `db_migrate()` (tabel dibuat otomatis, Row Level Security aktif di PostgreSQL)
  - class `DbSession` (sesi login disimpan di database)
  - kode pemasangan dari environment variable `ADMIN_SETUP_CODE`
  - `"regions": ["sin1"]` di `vercel.json`
- **Diubah:**
  - Connection string "Direct connection" yang saya ambil pertama kali tidak bisa dipakai dari Vercel →
    diganti Transaction pooler (detail di PROSES.md)
  - Environment variable di Vercel saya isi sendiri, tidak ditulis di kode

### 7. Beranda dan pita teks berjalan (23 November, commit `710a660` dan `d675365`)

- **Prompt:** "hapus bagian ini" (dengan tangkapan layar pita "Iman · Pengharapan"), "Ya, commit & push", "push",
  "tolong kembali ke commit sebelumnya yang ada salibnya"
- **Dipakai:** pita teks berjalan dihapus beserta sisa kodenya (`marquee()`, aturan `.marquee…`, `marquees()`)
- **Diubah:** beranda versi "Selamat datang di Kemang Pratama" (perubahan lokal yang tidak dibuat di sesi AI ini)
  sempat ikut dirilis. Saya tidak cocok, jadi beranda dikembalikan ke hero jendela salib.

### 8. Deploy perubahan dari Matahari (25 dan 27 November, merge `f393d81` dan `ac94d67`)

- **Prompt:** "ini tema saya ada yang commit dan push tapi masih gagal di vercel, tolong fix", "oke skrang sudah di push", "Ya, merge PR #8"
- **Dipakai:** tidak ada kode baru. AI mengecek kode kiriman Matahari (cek sintaks PHP dan nama file foto),
  lalu membuat merge commit atas nama saya supaya Vercel mau men-deploy.
- **Diubah:** —

### 9. Dokumentasi dan nama commit (5 Desember)

- **Prompt:**
  - "apakah bisa commit commit itu bisa diganti namanya ? kalau diganti apakah waktuntya juga ikut berubah?"
  - "dan tolong tambahkan 3 file seperti itu juga, oh iya jadi kami bertiga"
  - "dan tolong commit nya itu yg standar, misal pake feat, refactor atau add gitu lah semacam itu"
  - "apakah kalau ganti semua waktunya akan berbeda, atau hanya namanyta aja?"
  - "Ya, ganti semua"
- **Dipakai:**
  - README.md, AI-LOG.md, dan PROSES.md disusun AI dari proposal, riwayat commit, dan riwayat percakapan.
    Isinya kami periksa ulang.
  - Nama commit lama diganti ke format Conventional Commits (`feat:`, `fix:`, `docs:`, `chore:`, `revert:`)
    dengan `git filter-branch --msg-filter`. Isi file, pembuat commit, dan tanggalnya tetap sama; yang berubah
    hanya nama dan ID commit. Merge commit tetap memakai nama bawaan Git ("Merge pull request #…").
- **Diubah:** —

### 10. Efek dikurangi, intro menjadi video (7 Desember)

- **Prompt:** "nah jadi ini kan untuk proyek tugas akhir saya, nah jadi kata dosen saya jangan terlalu banyak efeknya,
  contohnya yang di intro itu jadiin video aja jadi kayak frame gitu, apakah bisa?". Lalu saya memilih: layar pembuka
  dan hero jendela salib sama-sama diganti, videonya rekaman animasi yang sudah ada, dan partikel cahaya, tirai
  antarhalaman, serta parallax ikut dihapus.
- **Dipakai:**
  - `tools/video-intro/intro.html`: animasi intro salib dan jendela salib yang digerakkan oleh waktu, bukan oleh
    scroll, dan `record.mjs` yang merekamnya per frame lewat Chrome lalu menyatukannya dengan ffmpeg
  - `assets/video/intro.mp4` dan posternya, ditampilkan layar penuh di Beranda (awalnya dalam bingkai dengan tombol jeda; atas permintaan saya, "itu videonya buat full screen aja" dan "g usah pake jeda", dibuat layar penuh tanpa tombol)
  - Kode efek yang tidak dipakai lagi dihapus dari `main.js`, `style.css`, `layout.php`, dan `blocks.php`
  - Atas permintaan saya ("g usah pake jeda", "apa lagi effect yang bisa dikurangi"), tombol jeda video juga dihapus,
    begitu pula judul yang naik dari garis, teks dan foto yang muncul saat digulir, ayat yang muncul dari kabut,
    angka yang menghitung naik, garis kemajuan baca, menu yang bersembunyi saat digulir, dan foto galeri yang membesar
- **Diubah:** —

### 11. Kelola warta (CRUD) dan tampilan 360 px (13 Desember)

- **Prompt:**
  - "oh iya dan cek apakah semua ui nya itu sudah bagus ketika berjalan di 360px?"
  - "wait ini kan di proposal itu warta termasuk keberjhasilan, jadi apakah anda bisa tambahkan warta crud?"
  - Lalu saya memilih: PDF warta disimpan sebagai tautan (bukan unggahan), dan daftar warta di Beranda diganti
    tautan ke halaman Warta ("Ganti jadi tautan saja").
- **Dipakai:**
  - Pengecekan 360 px di semua halaman publik dan admin; perbaikan `admin.css` untuk menu admin, kolom Ringkasan,
    filter Riwayat, dan tabel yang melebar
  - Tabel `warta` yang dibuat otomatis di `inc/db.php`, menu Warta di `admin.php` (tambah, ubah, hapus, validasi),
    dan `warta.html` diganti `warta.php` yang membaca dari database
- **Diubah:** gambar skema database (`database/db_schema.jpeg`) diambil ulang dari Supabase setelah tabel `warta` ada.

### Pemakaian AI oleh Matahari Gracio Sinaga

_Diisi oleh Matahari: AI yang dipakai (Antigravity dan Claude), tanggal, prompt, bagian kode yang dipakai, dan yang diubah.
Commit Matahari: `86ebdc4` (23 Nov), `0ab4de9` (25 Nov), `8c35a05` (27 Nov). Tulis "Tidak memakai AI" bila tidak ada._

### 1. Menambahkan foto pendeta, ketua MJ, dan sekretaris MJ (27 November)

- **Prompt:**
  - "Buatkan tempat untuk memasukan foto di menu tentang untuk Pendeta Jemaat, Ketua Majelis Jemaat, dan Sekretaris Majelis Jemaat. Masukan fotonya sesuai nama yang ada di assets/foto. Samakan semua ukuran framenya"
    **Dipakai:**
  - Menambahkan foto pendeta, ketua MJ, dan sekretaris MJ di `index.html`
- **Diubah:**

### 2. Mengubah permohonan.php dan persekutuan.php menjadi statis HTML (11 Desember)

- **Prompt:**
  - "Tolong refaktor file permohonan.php dan persekutuan.php menjadi statis html"
  - "Tolong ubah kontak.php menjadi statis html juga"
- **Diubah:**
  - file `permohonan.php`, `persekutuan.php`, dan `kontak.php` diubah menjadi `permohonan.html`, `persekutuan.html`, `kontak.html`

### Pemakaian AI oleh Muhammad Zaydan Anugrah Pratama

\_Diisi oleh Zaydan: AI yang dipakai, tanggal, prompt.
Commit: `6b79f57` (7 Desember), `1b5b37a` (8 Desember), `2ad2e5e` (8 Desember) `cf73bd4` (13 Desember)

 

## AI LOG DATABASE

AI yang digunakan adalah ChatGPT. digunakan oleh Zaydan dari 8 November hingga 6 Desember dalam proses pembuatan database.
Hasil AI Log ini telah diringkas dimana hanya mengutip percakapan yang sangat penting dan dibutuhkan.

## Database Planning (8 November)

Zaydan: aku lagi buat database untuk website GKI Kemang Pratama. Kebutuhan sistemnya harus ada login admin, pengelolaan Warta Mingguan, pencatatan kehadiran jemaat dan petugas, rekap kehadiran bulanan, serta pendaftaran atestasi dan baptis. apa rancangan database yang sesuai dengan kebutuhan tersebut?
AI: Database perlu dirancang berdasarkan setiap fitur utama. Struktur dapat mencakup tabel admin, warta, kegiatan, petugas, kehadiran, tugas petugas, dan pendaftaran. Setiap tabel perlu memiliki primary key, sedangkan hubungan antartabel menggunakan foreign key agar integritas data terjaga.
Zaydan: gimana nentuin hubungan antar tabel dan constraint yang sesuai agar databasenya konsisten?
AI: Gunakan foreign key untuk menghubungkan data yang saling berkaitan, unique constraint untuk mencegah duplikasi, serta check constraint untuk membatasi nilai yang diperbolehkan. Aturan penghapusan juga perlu ditentukan agar data yang masih memiliki relasi tidak terhapus secara tidak sengaja.

## Persiapan PostgreSQL (29 November)

Zaydan: dbms apa yang cocok untuk database website ini dan gimana cara setting di Windows?
AI: PostgreSQL merupakan pilihan yang sesuai karena mendukung relasi, constraint, transaksi, dan berbagai kebutuhan pengelolaan database. PostgreSQL dapat dipasang bersama pgAdmin 4 untuk pengelolaan visual, serta menyediakan CLI untuk menjalankan perintah SQL.
Zaydan: gimana buat database baru dan cara aksesnya lewat terminal?
AI: Buat database menggunakan PostgreSQL, kemudian hubungkan menggunakan psql dengan menentukan username, host, port, dan nama database.

## Pembuatan Struktur Database (29 November)

Zaydan: gimana membuat tabel, primary key, foreign key, dan constraint berdasarkan konsep database yang udah dibuat?
AI: Struktur dapat dibuat menggunakan perintah SQL CREATE TABLE. Setiap tabel perlu memiliki primary key, sedangkan foreign key digunakan untuk menghubungkan tabel. Constraint seperti NOT NULL, UNIQUE, dan CHECK digunakan untuk menjaga validitas data.
Zaydan: gimana cara mastiin struktur database yang dibuat sudah sesuai dengan kebutuhan sistem?
AI: Lakukan pemeriksaan terhadap daftar tabel, kolom, tipe data, primary key, foreign key, constraint, dan index. Pemeriksaan dapat dilakukan menggunakan perintah PostgreSQL maupun query pada katalog sistem.
Zaydan: gimana kalo struktur database perlu dirancang ulang dari awal?
AI: Struktur dapat dibuat ulang dengan menghapus objek database yang tidak lagi diperlukan, kemudian membangun kembali tabel dan relasinya berdasarkan rancangan terbaru. Sebelum melakukan penghapusan, pastikan data yang masih diperlukan sudah diamankan melalui backup.

## Migrasi PostgreSQL ke Supabase (5 Desember)

Zaydan: db lokal udah ready, gimana cara memindahkannya ke Supabase agar nantinya dapat digunakan oleh website?
AI: Gunakan Supabase sebagai layanan PostgreSQL terkelola. Buat project baru, ambil connection string PostgreSQL, kemudian gunakan pg_dump untuk membuat backup database lokal dan pg_restore untuk memulihkannya ke database Supabase.
Zaydan: gimana buat backup database PostgreSQL agar struktur tabel dan datanya ikut kesimpan?
AI: Gunakan pg_dump dengan format custom (-Fc). Format ini memungkinkan proses pemulihan yang lebih fleksibel menggunakan pg_restore.
Zaydan: gimana cara restore ke supabase menggunakan terminal windows?
AI: Hubungkan pg_restore ke host, port, username, dan database Supabase. Gunakan opsi --no-owner dan --no-privileges agar kepemilikan serta hak akses dari database lokal tidak dipaksakan ke lingkungan Supabase.

## Troubleshooting Koneksi dan Restore (6 Desember)

Zaydan: waktu aku coba restore ke Supabase, muncul pesan password authentication failed. Bagaimana mengatasinya?
AI: Periksa kembali password database Supabase, username, host, port, dan jenis koneksi yang digunakan. Pastikan menggunakan kredensial database yang benar, bukan password akun Supabase.
Zaydan: gimana pastiin koneksi PostgreSQL ke Supabase sudah berhasil?
AI: Gunakan psql dengan parameter koneksi Supabase. Jika berhasil, terminal akan menampilkan prompt PostgreSQL dan informasi versi server. Selanjutnya, periksa daftar tabel menggunakan \dt public.\*.

## Pemeriksaan Hasil Migrasi (6 Desember)

Zaydan: habis proses restore selesai, gimana mastiin semua tabel udah masuk ke Supabase?
AI: Hubungkan ke database Supabase, kemudian gunakan \dt public._ untuk memeriksa tabel yang tersedia. Periksa juga jumlah data menggunakan query SELECT COUNT(_) pada setiap tabel.
Zaydan: semua tabel udah ada di Supabase, tapi hasil COUNT(\*) menunjukkan nol, apakah proses migrasi gagal?
AI: Belum tentu. Jumlah data nol bisa disebabkan database sumber memang belum memiliki data. Untuk memastikannya, periksa isi file backup menggunakan pg_restore --list dan bandingkan jumlah data pada database lokal dengan database Supabase.
Zaydan: gimana cara mengetahui apakah file backup beneran memuat data?
AI: Gunakan pg_restore --list untuk melihat daftar objek dalam backup. Entri TABLE DATA menunjukkan bahwa backup menyimpan bagian data untuk tabel terkait. Namun, jumlah baris sebenarnya tetap perlu dibandingkan dengan database sumber.
Zaydan: hasil nunjukkin bahwa seluruh tabel di db lokal juga memiliki jumlah data nol, apakah ini berarti migrasi berhasil?
AI: Ya. Jika database sumber memang kosong dan struktur serta objek database sudah berhasil dipulihkan, kondisi tabel kosong di Supabase merupakan hasil yang sesuai. Tidak ada data yang hilang dari proses migrasi berdasarkan pemeriksaan tersebut.

## Verifikasi dan Penyelesaian (6 Desember)

Zaydan: db supabase udah bisa diakses dan seluruh tabel sudah ada, apakah database ini udah siap untuk digunakan?
AI: Database dapat dinyatakan siap untuk tahap integrasi aplikasi berdasarkan keberhasilan koneksi dan pemeriksaan struktur tabel, relasi, serta index. Namun, pengujian operasi CRUD melalui website tetap perlu dilakukan setelah integrasi.
