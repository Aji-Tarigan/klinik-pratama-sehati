<?php
$q = trim($_GET['q'] ?? '');
$dari = trim($_GET['dari'] ?? ''); $sampai = trim($_GET['sampai'] ?? '');
$sf = $_GET['status'] ?? ''; if (!in_array($sf, ['dirawat', 'siap', 'selesai'], true)) $sf = '';
$kar = petugasLogin();
// Dokter hanya melihat episode yang ia tanggung jawabi
$list = $kar !== '' ? daftarEpisode($q, $sf === 'selesai' ? 'selesai' : 'aktif', $kar, $dari, $sampai, in_array($sf, ['dirawat', 'siap'], true) ? $sf : '') : [];

$pageTitle = 'Rawat Inap';
$activeMenu = 'ri_dokter';
