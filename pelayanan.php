<?php
// Halaman lama. Isinya kini ada di Persekutuan; tautan lama dialihkan ke sana.
require __DIR__ . '/inc/helpers.php';
header('Location: ' . url('persekutuan'), true, 301);
exit;
