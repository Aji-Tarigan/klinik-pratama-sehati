<?php
$db = getDB();
[$awal, $akhir] = laporanTanggal();

$where = ["pd.tanggal_daftar BETWEEN ? AND ?"]; $params = [$awal, $akhir];
laporanSyaratExtra($where, $params);
$stmt = $db->prepare("
  SELECT pd.tanggal_daftar AS tanggal, p.no_rm, p.nama_pasien AS nama, k.nama AS dokter, pl.nama_terapi AS nama_pelayanan,
         rm.keluhan_utama AS keluhan, pg.pemeriksaan_fisik AS pemeriksaan, rm.diagnosis AS diagnosa,
         CONCAT_WS(', ', NULLIF(rm.tindakan, ''), (SELECT GROUP_CONCAT(dt.deskripsi SEPARATOR ', ') FROM tagihan tg JOIN detil_tagihan dt ON dt.id_tagihan = tg.id_tagihan
            WHERE tg.id_pendaftaran = pd.id_pendaftaran AND dt.id_layanan_tambahan IS NOT NULL)) AS tindakan,
         rm.catatan, pd.status_pendaftaran AS status_pelayanan
  FROM pendaftaran pd
  JOIN pasien p ON p.no_rm = pd.no_rm
  JOIN pelayanan pl ON pl.id_pelayanan = pd.id_pelayanan
  JOIN rekam_medis rm ON rm.id_pendaftaran = pd.id_pendaftaran
  JOIN dokter dk ON dk.kode_karyawan = rm.kode_dokter
  JOIN karyawan k ON k.kode_karyawan = dk.kode_karyawan
  LEFT JOIN pengkajian pg ON pg.id_pendaftaran = pd.id_pendaftaran
  WHERE pd.status_pendaftaran NOT IN ('Sedang Diperiksa','Dibatalkan') AND " . implode(' AND ', $where) . "
  ORDER BY pd.tanggal_daftar DESC
");
$stmt->execute($params);
$data = $stmt->fetchAll();
if (laporanExportDiminta()) {
    kirimCsv('laporan-rme', ['Tanggal','No RM','Pasien','Dokter','Pelayanan','Keluhan','Pemeriksaan','Diagnosa','Tindakan','Catatan','Status'],
        array_map(fn($d) => [$d['tanggal'],$d['no_rm'],$d['nama'],$d['dokter'],$d['nama_pelayanan'],$d['keluhan'],$d['pemeriksaan'],$d['diagnosa'],$d['tindakan'],$d['catatan'],$d['status_pelayanan']], $data));
}

$pageTitle = 'Laporan Pemeriksaan / RME';
$activeMenu = 'lap_pemeriksaan';
