<?php
$db = getDB();
$id = (int)($_GET['id'] ?? 0);

$stmt = $db->prepare("
  SELECT " . SQL_TAGIHAN_KOLOM . ", pd.tanggal_daftar AS tanggal_kunjungan, pd.status_pendaftaran AS status_pelayanan, pd.jenis_penjamin,
         p.nama_pasien AS nama_pasien, p.no_rm, p.jenis_kelamin, pl.nama_terapi AS nama_pelayanan,
         (SELECT k.nama FROM karyawan k WHERE k.kode_karyawan = COALESCE((SELECT rm.kode_dokter FROM rekam_medis rm WHERE rm.id_pendaftaran = pd.id_pendaftaran), pd.kode_dokter)) AS nama_dokter
  FROM " . SQL_TAGIHAN_FROM . "
  JOIN pendaftaran pd ON pd.id_pendaftaran = t.id_pendaftaran
  JOIN pasien p ON p.no_rm = pd.no_rm
  JOIN pelayanan pl ON pl.id_pelayanan = pd.id_pelayanan
  WHERE t.id_tagihan = ? AND t.status_tagihan <> 'Draft'
");
$stmt->execute([$id]);
$pb = $stmt->fetch();
if (!$pb) { flash('danger', 'Data pembayaran tidak ditemukan.'); redirect('admin/pembayaran/index.php'); }
$pb['tanggal'] = $pb['waktu_bayar'] ?: $pb['tanggal'];

$stmtRi = $db->prepare("SELECT ri.id_rawat_inap AS id, CONCAT(km.nomor_kamar, ' - ', km.nama_ruangan) AS kamar, ri.tanggal_masuk, ri.tanggal_keluar
                        FROM rawat_inap ri JOIN kamar km ON km.nomor_kamar = ri.nomor_kamar WHERE ri.id_pendaftaran = ?");
$stmtRi->execute([$pb['pendaftaran_id']]);
$riwayatRawatInap = $stmtRi->fetchAll();

// Rincian invoice = baris detil_tagihan (satu baris per komponen biaya; layanan memuat nama dokter yang menangani)
$invoiceItems = ambilRincianTagihan($id, $pb['pendaftaran_id']);

$pageTitle = 'Detail Pembayaran';
$activeMenu = 'pembayaran';
