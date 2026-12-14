<?php
$db = getDB();
$tanggalFilter = $_GET['tanggal'] ?? '';

$where = [];
$params = [];
if ($tanggalFilter !== '') {
    $where[] = "ll.tanggal = ?";
    $params[] = $tanggalFilter;
}
$whereSql = $where ? 'WHERE ' . implode(' AND ', $where) : '';

$stmt = $db->prepare("
  SELECT ll.id_login AS id, ll.username_input, ll.tanggal, ll.waktu, ll.status, ll.ip_address, k.nama, LOWER(k.jabatan) AS role
  FROM login_logs ll
  LEFT JOIN karyawan k ON k.kode_karyawan = ll.kode_karyawan
  $whereSql
  ORDER BY ll.id_login DESC
  LIMIT 200
");
$stmt->execute($params);
$list = $stmt->fetchAll();

$pageTitle = 'Riwayat Login';
$activeMenu = 'login_logs';
