<?php
/**
 * Contoh pengaturan lokal (komputer sendiri, php -S).
 * Salin berkas ini menjadi inc/config.local.php, lalu isi. Berkas itu tidak ikut di-commit.
 *
 * Di Vercel JANGAN pakai berkas ini: isi nilai yang sama di
 * Project → Settings → Environment Variables.
 */
return [
    // Kosong = pakai SQLite (storage/presensi.sqlite).
    // Supabase: tombol "Connect" → bagian "Transaction pooler", salin URI-nya,
    // lalu ganti [YOUR-PASSWORD] dengan kata sandi database.
    // Contoh: postgresql://postgres.abcdefgh:KATASANDI@aws-0-ap-southeast-1.pooler.supabase.com:6543/postgres
    'DATABASE_URL' => '',

    // Kode untuk membuat akun admin pertama (minimal 8 karakter).
    // Kosong = kode dibuat otomatis di storage/kode-pemasangan.txt (hanya bisa di komputer sendiri, tidak di Vercel).
    'ADMIN_SETUP_CODE' => '',
];
