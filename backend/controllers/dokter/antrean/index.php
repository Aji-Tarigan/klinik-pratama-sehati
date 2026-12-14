<?php
$db = getDB();
$dokterId = idDokterLogin();
$tanggal = $_GET['tanggal'] ?? date('Y-m-d');
if (!DateTime::createFromFormat('Y-m-d', $tanggal)) $tanggal = date('Y-m-d');
$q = trim($_GET['q'] ?? '');

// Antrean dokter: pasien "Menunggu Dokter" yang memilih dirinya saat pendaftaran (data lama tanpa pilihan: pelayanan yang ia tangani) + pasien yang sedang ia periksa.
$where = ["pd.tanggal_daftar = ?", "(
    (pd.status_pendaftaran = 'Menunggu Dokter' AND (pd.kode_dokter = ? OR (pd.kode_dokter IS NULL AND EXISTS (SELECT 1 FROM dokter_pelayanan dp WHERE dp.id_terapi = pd.id_pelayanan AND dp.kode_dokter = ?))))
    OR (pd.status_pendaftaran = 'Sedang Diperiksa' AND rm.kode_dokter = ?)
)"];
$params = [$tanggal, $dokterId, $dokterId, $dokterId];
if ($q !== '') {
    $where[] = "(p.nama_pasien LIKE ? OR p.no_rm LIKE ? OR pd.no_antrean LIKE ?)";
    $like = "%$q%";
    array_push($params, $like, $like, $like);
}
$stmt = $db->prepare("
  SELECT pd.id_pendaftaran AS id, pd.no_antrean, pd.status_pendaftaran AS status_pelayanan, p.no_rm, p.nama_pasien AS nama, p.jenis_kelamin, p.tanggal_lahir,
         pg.keluhan_utama, pl.nama_terapi AS nama_pelayanan, (pg.gcs_e + pg.gcs_v + pg.gcs_m) AS gcs_total
  FROM pendaftaran pd
  JOIN pasien p ON p.no_rm = pd.no_rm
  JOIN pelayanan pl ON pl.id_pelayanan = pd.id_pelayanan
  LEFT JOIN rekam_medis rm ON rm.id_pendaftaran = pd.id_pendaftaran
  LEFT JOIN pengkajian pg ON pg.id_pendaftaran = pd.id_pendaftaran
  WHERE " . implode(' AND ', $where) . "
  ORDER BY FIELD(pd.status_pendaftaran,'Sedang Diperiksa','Menunggu Dokter'), pd.no_antrean ASC");
$stmt->execute($params);
$list = $stmt->fetchAll();

$pageTitle = 'Antrean Pasien';
$activeMenu = 'antrean';
