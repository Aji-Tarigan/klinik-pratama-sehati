<?php
$db = getDB();
$search = trim($_GET['search'] ?? '');
$jabatanFilter = $_GET['jabatan'] ?? '';

$where = [];
$params = [];
if ($search !== '') {
    $where[] = "(k.nama LIKE ? OR k.kode_karyawan LIKE ?)";
    $params[] = "%$search%"; $params[] = "%$search%";
}
if ($jabatanFilter !== '' && in_array($jabatanFilter, ['Dokter','Perawat','Admin','Apoteker','Pemilik'])) {
    $where[] = "k.jabatan = ?";
    $params[] = $jabatanFilter;
}
$whereSql = $where ? 'WHERE ' . implode(' AND ', $where) : '';

$stmt = $db->prepare("SELECT k.*, k.kode_karyawan AS id, k.status_aktif AS status, d.kategori_dokter FROM karyawan k LEFT JOIN dokter d ON d.kode_karyawan = k.kode_karyawan $whereSql ORDER BY k.kode_karyawan DESC");
$stmt->execute($params);
$karyawanList = $stmt->fetchAll();

$pageTitle = 'Data Karyawan';
$activeMenu = 'karyawan';
