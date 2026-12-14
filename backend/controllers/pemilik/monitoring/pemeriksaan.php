<?php
$db = getDB();
$tanggalFilter = $_GET['tanggal'] ?? '';
$where = [];
$params = [];
if ($tanggalFilter !== '') { $where[] = "pd.tanggal_daftar = ?"; $params[] = $tanggalFilter; }
$whereSql = $where ? 'WHERE ' . implode(' AND ', $where) : '';

$stmt = $db->prepare("
  SELECT rm.id_rme AS id, pd.tanggal_daftar AS tanggal, p.nama_pasien AS nama, p.no_rm, k.nama AS dokter, pl.nama_terapi AS nama_pelayanan, rm.diagnosis AS diagnosa, pd.status_pendaftaran AS status_pelayanan
  FROM rekam_medis rm
  JOIN pendaftaran pd ON pd.id_pendaftaran = rm.id_pendaftaran AND pd.status_pendaftaran NOT IN ('Sedang Diperiksa','Dibatalkan')
  JOIN pasien p ON p.no_rm = pd.no_rm
  JOIN dokter dk ON dk.kode_karyawan = rm.kode_dokter
  JOIN karyawan k ON k.kode_karyawan = dk.kode_karyawan
  JOIN pelayanan pl ON pl.id_pelayanan = pd.id_pelayanan
  $whereSql ORDER BY rm.id_rme DESC
");
$stmt->execute($params);
$list = $stmt->fetchAll();

$pageTitle = 'Monitoring Pemeriksaan';
$activeMenu = 'mon_pemeriksaan';
