<?php
$db = getDB();
[$awal, $akhir] = laporanTanggal();
$filterObat = $_GET['filter'] ?? '';
$tab = ($_GET['tab'] ?? 'resep') === 'obat' ? 'obat' : 'resep';

$statusR = in_array($_GET['status'] ?? '', ['Menunggu','Diproses','Selesai','Dibatalkan'], true) ? $_GET['status'] : '';
$where = ["r.tanggal_resep BETWEEN ? AND ?", "r.status_resep <> 'Draft'"]; $params = [$awal, $akhir];
laporanSyaratExtra($where, $params);
if ($statusR !== '') { $where[] = "r.status_resep = ?"; $params[] = $statusR; }
$stmt = $db->prepare("
  SELECT r.id_resep AS resep_id, r.tanggal_resep AS tanggal, p.nama_pasien AS nama, p.no_rm, k.nama AS dokter, o.nama_obat, rd.jumlah, o.satuan AS satuan_resep,
         rd.aturan_pakai, rd.dosis, rd.durasi, r.status_resep AS status
  FROM resep r
  JOIN rekam_medis rm ON rm.id_rme = r.id_rme
  JOIN pendaftaran pd ON pd.id_pendaftaran = rm.id_pendaftaran
  JOIN pasien p ON p.no_rm = pd.no_rm
  JOIN dokter dk ON dk.kode_karyawan = r.kode_dokter
  JOIN karyawan k ON k.kode_karyawan = dk.kode_karyawan
  JOIN detail_resep rd ON rd.id_resep = r.id_resep
  JOIN obat o ON o.kode_obat = rd.kode_obat
  WHERE " . implode(' AND ', $where) . "
  ORDER BY r.tanggal_resep DESC, r.id_resep DESC
");
$stmt->execute($params);
$dataResep = $stmt->fetchAll();

$dataObat = $db->query("SELECT *, kode_obat AS id FROM obat ORDER BY nama_obat ASC")->fetchAll();
if (laporanExportDiminta()) {
    if ($tab === 'obat') {
        kirimCsv('laporan-stok-obat', ['Kode','Nama Obat','Kategori','Satuan','Stok','Stok Minimum','Kedaluwarsa','Kondisi'],
            array_map(fn($o) => [$o['kode_obat'],$o['nama_obat'],$o['jenis'],$o['satuan'],labelStok($o),$o['stok_minimum'],$o['tanggal_kedaluwarsa'],statusStok($o['stok'],$o['stok_minimum'])['label']], $dataObat));
    }
    kirimCsv('laporan-resep', ['No Resep','Tanggal','No RM','Pasien','Dokter','Obat','Jumlah','Satuan','Dosis','Aturan Pakai','Durasi','Status'],
        array_map(fn($d) => ['#'.$d['resep_id'],$d['tanggal'],$d['no_rm'],$d['nama'],$d['dokter'],$d['nama_obat'],$d['jumlah'],$d['satuan_resep'],$d['dosis'],$d['aturan_pakai'],$d['durasi'],$d['status']], $dataResep));
}
if ($filterObat !== '') {
    $dataObat = array_filter($dataObat, function ($o) use ($filterObat) {
        if ($filterObat === 'Kadaluarsa') {
            return !empty($o['tanggal_kedaluwarsa']) && strtotime($o['tanggal_kedaluwarsa']) < time();
        }
        $s = statusStok($o['stok'], $o['stok_minimum']);
        return $s['label'] === $filterObat;
    });
}

$badgeResep = ['Dibuat'=>'warning','Diproses'=>'info','Selesai'=>'success','Dibatalkan'=>'secondary'];

$pageTitle = 'Laporan Resep / Obat';
$activeMenu = 'lap_resep';
