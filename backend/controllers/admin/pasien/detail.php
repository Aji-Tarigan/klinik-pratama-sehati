<?php
// Detail pasien kini satu halaman bertab bersama: /pasien_detail.php
header('Location: ' . BASE_URL . 'pasien_detail.php?id=' . rawurlencode(bersihKode($_GET['id'] ?? '')));
exit;
