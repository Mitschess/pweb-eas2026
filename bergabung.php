<?php
// Halaman lama. Isinya kini ada di Permohonan; tautan lama dialihkan ke sana.
require __DIR__ . '/inc/helpers.php';
header('Location: ' . url('permohonan'), true, 301);
exit;
