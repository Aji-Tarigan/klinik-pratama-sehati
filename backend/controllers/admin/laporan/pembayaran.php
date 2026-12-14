<?php
$db = getDB();
[$awal, $akhir] = laporanTanggal();
$statusFilter = $_GET['status'] ?? '';

$where = ["t.status_tagihan <> 'Draft'", "DATE(COALESCE(pb.tanggal_bayar, t.tanggal_tagihan)) BETWEEN ? AND ?"];
$params = [$awal, $akhir];
if ($statusFilter !== '' && in_array($statusFilter, ['Lunas', 'Belum Lunas'])) {
    $where[] = "t.status_tagihan = ?";
    $params[] = $statusFilter;
}
laporanSyaratExtra($where, $params);
$whereSql = implode(' AND ', $where);

$stmt = $db->prepare("
  SELECT " . SQL_TAGIHAN_KOLOM . ", p.nama_pasien AS nama, p.no_rm, pl.nama_terapi AS nama_pelayanan
  FROM " . SQL_TAGIHAN_FROM . "
  JOIN pendaftaran pd ON pd.id_pendaftaran = t.id_pendaftaran
  JOIN pasien p ON p.no_rm = pd.no_rm
  JOIN pelayanan pl ON pl.id_pelayanan = pd.id_pelayanan
  WHERE $whereSql
  ORDER BY COALESCE(pb.tanggal_bayar, t.tanggal_tagihan) ASC
");
$stmt->execute($params);
$data = $stmt->fetchAll();
if (laporanExportDiminta()) {
    kirimCsv('laporan-pembayaran', ['No Transaksi','Tanggal','No RM','Pasien','Pelayanan','Biaya Pelayanan','Tindakan','Obat','Rawat Inap','Lainnya','Total','Metode','Status'],
        array_map(fn($d) => [$d['no_transaksi'],$d['tanggal'],$d['no_rm'],$d['nama'],$d['nama_pelayanan'],$d['biaya_pemeriksaan'],$d['biaya_tindakan'],$d['biaya_obat'],$d['biaya_rawat_inap'],$d['biaya_lainnya'],$d['total'],$d['status_pembayaran']==='Lunas'?$d['metode_pembayaran']:'-',$d['status_pembayaran']], $data));
}

// Total keseluruhan untuk periode yang dipilih (tidak terpengaruh berapa pun
// rentang tanggalnya) - dihitung langsung dari data yang sama supaya selalu akurat.
$totalKeseluruhan = 0;
$totalLunas = 0;
$totalBelumLunas = 0;
$jumlahLunas = 0;
$jumlahBelumLunas = 0;
foreach ($data as $d) {
    $totalKeseluruhan += (float)$d['total'];
    if ($d['status_pembayaran'] === 'Lunas') {
        $totalLunas += (float)$d['total'];
        $jumlahLunas++;
    } else {
        $totalBelumLunas += (float)$d['total'];
        $jumlahBelumLunas++;
    }
}

$pageTitle = 'Laporan Pembayaran / Pendapatan';
$activeMenu = 'lap_pembayaran';
