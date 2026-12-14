<?php
$q = trim($_GET['q'] ?? '');
$dari = trim($_GET['dari'] ?? ''); $sampai = trim($_GET['sampai'] ?? '');
$st = $_GET['status'] ?? ''; if (!in_array($st, ['dirawat', 'siap'], true)) $st = '';
// Perawat hanya melihat episode AKTIF untuk pencatatan baru
$list = daftarEpisode($q, 'aktif', null, $dari, $sampai, $st);

$pageTitle = 'Pemantauan Rawat Inap';
$activeMenu = 'ri_perawat';
