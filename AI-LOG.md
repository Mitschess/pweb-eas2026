# AI-LOG

AI yang dipakai: **Claude (Claude Code, aplikasi desktop)**, dipakai oleh Hilmi dari 9 November sampai
7 Desember 2026 dalam beberapa sesi percakapan. Prompt dikutip apa adanya; bagian yang panjang disingkat
dengan "…".

Situs sempat dibuat dua kali. Versi pertama memakai React + Vite dan tidak dipakai lagi (ada di luar repo).
Versi kedua dibuat ulang hanya dengan HTML, CSS, JS, dan PHP, dan itulah isi repo ini. Entri di bawah
dikelompokkan per tahap, sesuai urutan commit.

Bagian 1–10 adalah pemakaian AI oleh Hilmi. Pemakaian AI oleh Matahari dan Zaydan dicatat di bagian akhir.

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

### Pemakaian AI oleh Matahari Gracio Sinaga
_Diisi oleh Matahari: AI yang dipakai, tanggal, prompt, bagian kode yang dipakai, dan yang diubah.
Commit Matahari: `86ebdc4` (23 Nov), `0ab4de9` (25 Nov), `8c35a05` (27 Nov). Tulis "Tidak memakai AI" bila tidak ada._

### Pemakaian AI oleh Muhammad Zaydan Anugrah Pratama
_Diisi oleh Zaydan, dengan format yang sama. Tulis "Tidak memakai AI" bila tidak ada._
