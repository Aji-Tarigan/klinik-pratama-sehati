<?php
$db = getDB();
[$awal, $akhir] = laporanTanggal();

$where = ["ri.tanggal_masuk BETWEEN ? AND ?"]; $params = [$awal, $akhir];
laporanSyaratExtra($where, $params);
$stmt = $db->prepare("
  SELECT ri.id_rawat_inap AS id, ri.tanggal_masuk, ri.tanggal_keluar, ri.status_rawat_inap, CONCAT(km.nomor_kamar, ' - ', km.nama_ruangan) AS kamar,
         p.nama_pasien AS nama, p.no_rm, k.nama AS dokter
  FROM rawat_inap ri
  JOIN kamar km ON km.nomor_kamar = ri.nomor_kamar
  JOIN pendaftaran pd ON pd.id_pendaftaran = ri.id_pendaftaran
  JOIN pasien p ON p.no_rm = pd.no_rm
  LEFT JOIN rekam_medis rm ON rm.id_pendaftaran = pd.id_pendaftaran
  LEFT JOIN dokter dk ON dk.kode_karyawan = rm.kode_dokter
  LEFT JOIN karyawan k ON k.kode_karyawan = dk.kode_karyawan
  WHERE " . implode(' AND ', $where) . "
  ORDER BY ri.tanggal_masuk DESC
");
$stmt->execute($params);
$data = $stmt->fetchAll();
if (laporanExportDiminta()) {
    kirimCsv('laporan-rawat-inap', ['Pasien','No RM','Dokter','Kamar','Tanggal Masuk','Tanggal Keluar','Status'],
        array_map(fn($d) => [$d['nama'],$d['no_rm'],$d['dokter'],$d['kamar'],$d['tanggal_masuk'],$d['tanggal_keluar'] ?: '-', $d['tanggal_keluar'] ? 'Sudah keluar' : 'Dirawat'], $data));
}

$pageTitle = 'Laporan Rawat Inap';
$activeMenu = 'lap_rawat_inap';
