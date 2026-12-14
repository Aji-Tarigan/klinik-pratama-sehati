<?php
$db = getDB();
$id = (int)($_GET['id'] ?? 0);

$stmt = $db->prepare("
  SELECT rm.id_rme AS id, rm.keluhan_utama AS keluhan, rm.diagnosis AS diagnosa, rm.diagnosis_banding, rm.riwayat_alergi, rm.rencana_terapi, rm.catatan,
         CONCAT_WS(', ', NULLIF(rm.tindakan, ''), (SELECT GROUP_CONCAT(dt.deskripsi SEPARATOR ', ') FROM tagihan tg JOIN detil_tagihan dt ON dt.id_tagihan = tg.id_tagihan
            WHERE tg.id_pendaftaran = pd.id_pendaftaran AND dt.id_layanan_tambahan IS NOT NULL)) AS tindakan,
         pg.pemeriksaan_fisik AS pemeriksaan,
         pd.tanggal_daftar AS tanggal, pd.status_pendaftaran AS status_pelayanan, pd.id_pendaftaran AS pendaftaran_id,
         p.no_rm AS pasien_id, p.nama_pasien AS nama_pasien, p.no_rm,
         pl.nama_terapi AS nama_pelayanan, k.nama AS dokter
  FROM rekam_medis rm
  JOIN pendaftaran pd ON pd.id_pendaftaran = rm.id_pendaftaran
  JOIN pasien p ON p.no_rm = pd.no_rm
  JOIN pelayanan pl ON pl.id_pelayanan = pd.id_pelayanan
  JOIN dokter dk ON dk.kode_karyawan = rm.kode_dokter
  JOIN karyawan k ON k.kode_karyawan = dk.kode_karyawan
  LEFT JOIN pengkajian pg ON pg.id_pendaftaran = pd.id_pendaftaran
  WHERE rm.id_rme = ? AND pd.status_pendaftaran NOT IN ('Sedang Diperiksa','Dibatalkan')
");
$stmt->execute([$id]);
$rm = $stmt->fetch();
if (!$rm) { flash('danger', 'Data rekam medis tidak ditemukan.'); redirect('admin/pemeriksaan/index.php'); }

// Riwayat pemeriksaan pasien lain
$stmt = $db->prepare("
  SELECT rm2.id_rme AS id, pd2.tanggal_daftar AS tanggal, rm2.diagnosis AS diagnosa
  FROM rekam_medis rm2
  JOIN pendaftaran pd2 ON pd2.id_pendaftaran = rm2.id_pendaftaran
  WHERE pd2.no_rm = ? AND rm2.id_rme != ? AND pd2.status_pendaftaran NOT IN ('Sedang Diperiksa','Dibatalkan')
  ORDER BY pd2.tanggal_daftar DESC LIMIT 5
");
$stmt->execute([$rm['pasien_id'], $id]);
$riwayat = $stmt->fetchAll();

// Resep terkait (ambil yang terbaru; jika resep terakhir dibatalkan, tetap bisa buat resep pengganti)
$stmt = $db->prepare("SELECT id_resep AS id, status_resep AS status FROM resep WHERE id_rme = ? AND status_resep <> 'Draft' ORDER BY id_resep DESC LIMIT 1");
$stmt->execute([$id]);
$resep = $stmt->fetch();
$bisaBuatResepBaru = !$resep || $resep['status'] === 'Dibatalkan';

$pageTitle = 'Detail Pemeriksaan';
$activeMenu = 'pemeriksaan';
