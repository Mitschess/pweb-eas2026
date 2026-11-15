<?php
require_once __DIR__ . '/inc/layout.php';
http_response_code(404);
page_start('Halaman tidak ditemukan · GKI Kemang Pratama');
page_head('404', ['Halaman ini', '<i>tidak ada.</i>'], 'Mungkin tautannya sudah berubah.');
?>
<div class="wrap" style="padding-block:4rem 10rem"><?= arrow_link(url(), 'Kembali ke beranda', 'red') ?></div>
<?php
page_end();
