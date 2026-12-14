<?php
$db = getDB();
$stmt = $db->query("
  SELECT r.id_resep AS id, r.tanggal_resep AS tanggal, r.status_resep AS status, p.nama_pasien AS nama_pasien, p.no_rm, k.nama AS dokter
  FROM resep r
  JOIN rekam_medis rm ON rm.id_rme = r.id_rme
  JOIN pendaftaran pd ON pd.id_pendaftaran = rm.id_pendaftaran
  JOIN pasien p ON p.no_rm = pd.no_rm
  JOIN dokter dk ON dk.kode_karyawan = r.kode_dokter
  JOIN karyawan k ON k.kode_karyawan = dk.kode_karyawan
  WHERE r.status_resep <> 'Draft'
  ORDER BY r.id_resep DESC
");
$list = $stmt->fetchAll();

$pageTitle = 'Resep';
$activeMenu = 'resep';
