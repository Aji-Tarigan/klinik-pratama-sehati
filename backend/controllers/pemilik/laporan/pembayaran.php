<?php
$db = getDB();
[$awal, $akhir] = laporanTanggal();

$where = ["t.status_tagihan <> 'Draft'", "DATE(COALESCE(pb.tanggal_bayar, t.tanggal_tagihan)) BETWEEN ? AND ?"]; $params = [$awal, $akhir];
laporanSyaratExtra($where, $params);
$stmt = $db->prepare("
  SELECT " . SQL_TAGIHAN_KOLOM . ", p.nama_pasien AS nama, p.no_rm, pl.nama_terapi AS nama_pelayanan
  FROM " . SQL_TAGIHAN_FROM . "
  JOIN pendaftaran pd ON pd.id_pendaftaran = t.id_pendaftaran
  JOIN pasien p ON p.no_rm = pd.no_rm
  JOIN pelayanan pl ON pl.id_pelayanan = pd.id_pelayanan
  WHERE " . implode(' AND ', $where) . "
  ORDER BY COALESCE(pb.tanggal_bayar, t.tanggal_tagihan) DESC
");
$stmt->execute($params);
$data = $stmt->fetchAll();
if (laporanExportDiminta()) {
    kirimCsv('laporan-pembayaran', ['No Transaksi','Tanggal','No RM','Pasien','Pelayanan','Total','Metode','Status'],
        array_map(fn($d) => [$d['no_transaksi'],$d['tanggal'],$d['no_rm'],$d['nama'],$d['nama_pelayanan'],$d['total'],$d['status_pembayaran']==='Lunas'?$d['metode_pembayaran']:'-',$d['status_pembayaran']], $data));
}

$pageTitle = 'Laporan Pembayaran / Pendapatan';
$activeMenu = 'lap_pembayaran';
