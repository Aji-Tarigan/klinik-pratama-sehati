<?php
$db = getDB();
[$awal, $akhir] = laporanTanggal();
$search = trim($_GET['search'] ?? '');
$statusF = in_array($_GET['status'] ?? '', STATUS_PELAYANAN, true) ? $_GET['status'] : '';

$where = ["pd.tanggal_daftar BETWEEN ? AND ?"];
$params = [$awal, $akhir];
if ($search !== '') {
    $where[] = "(p.nama_pasien LIKE ? OR p.no_rm LIKE ?)";
    $params[] = "%$search%"; $params[] = "%$search%";
}
laporanSyaratExtra($where, $params);
if ($statusF !== '') { $where[] = "pd.status_pendaftaran = ?"; $params[] = $statusF; }
$whereSql = 'WHERE ' . implode(' AND ', $where);

$stmt = $db->prepare("
  SELECT pd.tanggal_daftar AS tanggal, p.no_rm, p.nama_pasien AS nama, p.nik, p.jenis_kelamin, pl.nama_terapi AS nama_pelayanan, k.nama AS dokter,
         rm.keluhan_utama AS keluhan, rm.diagnosis AS diagnosa, pd.status_pendaftaran AS status_pelayanan,
         IF(EXISTS (SELECT 1 FROM pendaftaran x WHERE x.no_rm = pd.no_rm AND (x.tanggal_daftar < pd.tanggal_daftar
              OR (x.tanggal_daftar = pd.tanggal_daftar AND x.id_pendaftaran < pd.id_pendaftaran))), 'Lama', 'Baru') AS jenis_kunjungan
  FROM pendaftaran pd
  JOIN pasien p ON p.no_rm = pd.no_rm
  JOIN pelayanan pl ON pl.id_pelayanan = pd.id_pelayanan
  LEFT JOIN rekam_medis rm ON rm.id_pendaftaran = pd.id_pendaftaran AND pd.status_pendaftaran NOT IN ('Sedang Diperiksa','Dibatalkan')
  LEFT JOIN dokter dk ON dk.kode_karyawan = rm.kode_dokter
  LEFT JOIN karyawan k ON k.kode_karyawan = dk.kode_karyawan
  $whereSql
  ORDER BY pd.tanggal_daftar DESC
");
$stmt->execute($params);
$data = $stmt->fetchAll();
if (laporanExportDiminta()) {
    kirimCsv('laporan-pasien-kunjungan', ['Tanggal','No RM','Nama','NIK','JK','Pelayanan','Dokter','Jenis Kunjungan','Keluhan','Diagnosa','Status'],
        array_map(fn($d) => [$d['tanggal'],$d['no_rm'],$d['nama'],"'" . $d['nik'],$d['jenis_kelamin'],$d['nama_pelayanan'],$d['dokter'],$d['jenis_kunjungan'],$d['keluhan'],$d['diagnosa'],$d['status_pelayanan']], $data));
}

$totalKunjungan = count($data);
$pasienBaru = count(array_filter($data, fn($d) => $d['jenis_kunjungan'] === 'Baru'));
$pasienLama = $totalKunjungan - $pasienBaru;
$jumlahPasienUnik = count(array_unique(array_column($data, 'no_rm')));

$pageTitle = 'Laporan Pasien / Kunjungan';
$activeMenu = 'lap_pasien';
