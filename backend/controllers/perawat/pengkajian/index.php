<?php
$db = getDB();
$tanggal = $_GET['tanggal'] ?? date('Y-m-d');
if (!DateTime::createFromFormat('Y-m-d', $tanggal)) $tanggal = date('Y-m-d');
$q = trim($_GET['q'] ?? '');

$where = ["pd.tanggal_daftar = ?", "pd.status_pendaftaran IN ('Menunggu Pengkajian','Sedang Dikaji','Menunggu Dokter')"];
$params = [$tanggal];
if ($q !== '') {
    $where[] = "(p.nama_pasien LIKE ? OR p.no_rm LIKE ? OR pd.no_antrean LIKE ?)";
    $like = "%$q%";
    array_push($params, $like, $like, $like);
}
$stmt = $db->prepare("
  SELECT pd.id_pendaftaran AS id, pd.no_antrean, pd.status_pendaftaran AS status_pelayanan,
         p.no_rm, p.nama_pasien AS nama, p.jenis_kelamin, p.tanggal_lahir,
         pl.nama_terapi AS nama_pelayanan,
         COALESCE((SELECT kc.nama FROM karyawan kc WHERE kc.kode_karyawan = pd.kode_dokter),
           (SELECT GROUP_CONCAT(k.nama ORDER BY k.nama SEPARATOR ', ') FROM dokter_pelayanan dp JOIN dokter dk ON dk.kode_karyawan = dp.kode_dokter
           JOIN karyawan k ON k.kode_karyawan = dk.kode_karyawan WHERE dp.id_terapi = pd.id_pelayanan AND k.status_aktif = 'Aktif')) AS nama_dokter,
         IF(pg.id_pengkajian IS NULL, NULL, 'Ada') AS status_pengkajian
  FROM pendaftaran pd
  JOIN pasien p ON p.no_rm = pd.no_rm
  JOIN pelayanan pl ON pl.id_pelayanan = pd.id_pelayanan
  LEFT JOIN pengkajian pg ON pg.id_pendaftaran = pd.id_pendaftaran
  WHERE " . implode(' AND ', $where) . "
  ORDER BY FIELD(pd.status_pendaftaran,'Sedang Dikaji','Menunggu Pengkajian','Menunggu Dokter'), pd.no_antrean ASC");
$stmt->execute($params);
$list = $stmt->fetchAll();

$pageTitle = 'Antrean Pengkajian';
$activeMenu = 'pengkajian';
