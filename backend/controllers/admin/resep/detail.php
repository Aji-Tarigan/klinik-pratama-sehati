<?php
$db = getDB();
$id = (int)($_GET['id'] ?? 0);

$stmt = $db->prepare("
  SELECT r.id_resep AS id, r.tanggal_resep AS tanggal, r.status_resep AS status, r.catatan, p.nama_pasien AS nama_pasien, p.no_rm, k.nama AS dokter, rm.id_rme AS rekam_medis_id,
         IF(r.status_resep = 'Dibatalkan', SUBSTRING_INDEX(r.catatan, 'Dibatalkan: ', -1), NULL) AS alasan_batal
  FROM resep r
  JOIN rekam_medis rm ON rm.id_rme = r.id_rme
  JOIN pendaftaran pd ON pd.id_pendaftaran = rm.id_pendaftaran
  JOIN pasien p ON p.no_rm = pd.no_rm
  JOIN dokter dk ON dk.kode_karyawan = r.kode_dokter
  JOIN karyawan k ON k.kode_karyawan = dk.kode_karyawan
  WHERE r.id_resep = ? AND r.status_resep <> 'Draft'
");
$stmt->execute([$id]);
$resep = $stmt->fetch();
if (!$resep) { flash('danger', 'Resep tidak ditemukan.'); redirect('admin/resep/index.php'); }

$stmt = $db->prepare("
  SELECT rd.id_detail_resep AS id, rd.jumlah, rd.aturan_pakai, rd.dosis, rd.durasi, o.nama_obat, o.stok, o.satuan AS satuan, o.satuan AS satuan_stok
  FROM detail_resep rd JOIN obat o ON o.kode_obat = rd.kode_obat
  WHERE rd.id_resep = ?
");
$stmt->execute([$id]);
$detail = $stmt->fetchAll();

$pageTitle = 'Detail Resep';
$activeMenu = 'resep';
