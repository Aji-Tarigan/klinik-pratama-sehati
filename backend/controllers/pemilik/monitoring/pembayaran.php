<?php
$db = getDB();
$statusFilter = $_GET['status'] ?? '';
$where = ["t.status_tagihan <> 'Draft'"];
$params = [];
if ($statusFilter !== '' && in_array($statusFilter, ['Lunas','Belum Lunas'])) { $where[] = "t.status_tagihan = ?"; $params[] = $statusFilter; }
$whereSql = $where ? 'WHERE ' . implode(' AND ', $where) : '';

$stmt = $db->prepare("
  SELECT " . SQL_TAGIHAN_KOLOM . ", p.nama_pasien AS nama, p.no_rm
  FROM " . SQL_TAGIHAN_FROM . " JOIN pendaftaran pd ON pd.id_pendaftaran=t.id_pendaftaran JOIN pasien p ON p.no_rm=pd.no_rm
  $whereSql ORDER BY t.id_tagihan DESC
");
$stmt->execute($params);
$list = $stmt->fetchAll();

$pageTitle = 'Monitoring Pembayaran';
$activeMenu = 'mon_pembayaran';
