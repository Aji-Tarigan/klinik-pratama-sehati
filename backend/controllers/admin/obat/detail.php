<?php
$db = getDB();
$id = bersihKode($_GET['id'] ?? '');
$stmt = $db->prepare("SELECT *, kode_obat AS id FROM obat WHERE kode_obat = ?");
$stmt->execute([$id]);
$o = $stmt->fetch();
if (!$o) { flash('danger', 'Data obat tidak ditemukan.'); redirect('admin/obat/index.php'); }
$s = statusStok($o['stok'], $o['stok_minimum']);

$pageTitle = 'Detail Obat';
$activeMenu = 'obat';
