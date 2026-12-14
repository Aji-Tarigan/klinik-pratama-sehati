<?php
$db = getDB();
$stmt = $db->query("
  SELECT ri.id_rawat_inap AS id, ri.tanggal_masuk, ri.tanggal_keluar, ri.status_rawat_inap, CONCAT(km.nomor_kamar, ' - ', km.nama_ruangan) AS kamar, p.nama_pasien AS nama, p.no_rm
  FROM rawat_inap ri JOIN kamar km ON km.nomor_kamar = ri.nomor_kamar JOIN pendaftaran pd ON pd.id_pendaftaran=ri.id_pendaftaran JOIN pasien p ON p.no_rm=pd.no_rm
  ORDER BY ri.id_rawat_inap DESC
");
$list = $stmt->fetchAll();

$pageTitle = 'Monitoring Rawat Inap';
$activeMenu = 'mon_rawat_inap';
