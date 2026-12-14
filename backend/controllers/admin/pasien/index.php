<?php
$db = getDB();

$search = trim($_GET['search'] ?? '');

$where = [];
$params = [];
if ($search !== '') {
    $where[] = "(nama_pasien LIKE ? OR nik LIKE ? OR no_rm LIKE ? OR no_hp LIKE ?)";
    $params[] = "%$search%"; $params[] = "%$search%"; $params[] = "%$search%"; $params[] = "%$search%";
}
$whereSql = $where ? 'WHERE ' . implode(' AND ', $where) : '';

$stmt = $db->prepare("SELECT no_rm AS id, no_rm, nik, nama_pasien AS nama, tanggal_lahir, jenis_kelamin, alamat, no_hp AS no_telepon FROM pasien $whereSql ORDER BY no_rm DESC");
$stmt->execute($params);
$pasienList = $stmt->fetchAll();

$pageTitle = 'Data Pasien';
$activeMenu = 'pasien';
