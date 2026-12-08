<?php

require __DIR__ . '/inc/db.php';

try {
    $pdo = db();

    echo "Koneksi Supabase berhasil!" . PHP_EOL;
    echo "Driver: " . $pdo->getAttribute(PDO::ATTR_DRIVER_NAME) . PHP_EOL;
    echo PHP_EOL;

    $tables = [
        'users',
        'presensi',
        'login_attempts',
        'sesi'
    ];

    foreach ($tables as $table) {
        $count = $pdo->query("SELECT COUNT(*) FROM {$table}")->fetchColumn();

        echo "{$table}: {$count} baris" . PHP_EOL;
    }

} catch (Throwable $e) {
    echo "Pengujian gagal: " . $e->getMessage() . PHP_EOL;
}