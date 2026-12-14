<?php
$db = getDB();
$id = (int)($_GET['id'] ?? 0);

$stmt = $db->prepare("
  SELECT " . SQL_TAGIHAN_KOLOM . ", ur.nama AS nama_penerima, pd.tanggal_daftar AS tanggal_kunjungan,
         p.nama_pasien AS nama_pasien, p.no_rm, pl.nama_terapi AS nama_pelayanan, pd.jenis_penjamin
  FROM " . SQL_TAGIHAN_FROM . "
  JOIN pendaftaran pd ON pd.id_pendaftaran = t.id_pendaftaran
  JOIN pasien p ON p.no_rm = pd.no_rm
  JOIN pelayanan pl ON pl.id_pelayanan = pd.id_pelayanan
  LEFT JOIN karyawan ur ON ur.kode_karyawan = pb.kode_admin
  WHERE t.id_tagihan = ? AND t.status_tagihan <> 'Draft'
");
$stmt->execute([$id]);
$pb = $stmt->fetch();
if (!$pb) { flash('danger', 'Data pembayaran tidak ditemukan.'); redirect('admin/pembayaran/index.php'); }
$pb['tanggal'] = $pb['waktu_bayar'] ?: $pb['tanggal'];

$noStruk = $pb['no_transaksi'];
$bpjs = $pb['jenis_penjamin'] === 'BPJS';
$namaDokter = namaDokterPendaftaran($pb['pendaftaran_id']);
$lunas = $pb['status_pembayaran'] === 'Lunas';
