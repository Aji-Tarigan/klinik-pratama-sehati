<?php
$db = getDB();

$tanggalFilter = $_GET['tanggal'] ?? date('Y-m-d');
$statusFilter  = $_GET['status'] ?? '';
$dokterFilter  = bersihKode($_GET['dokter_id'] ?? '');
$q             = trim($_GET['q'] ?? '');
$page          = max(1, (int)($_GET['page'] ?? 1));
$perPage       = 20;

$where = [];
$params = [];
if ($tanggalFilter !== '' && DateTime::createFromFormat('Y-m-d', $tanggalFilter)) {
    $where[] = "pd.tanggal_daftar = ?";
    $params[] = $tanggalFilter;
} else {
    $tanggalFilter = '';
}
if (in_array($statusFilter, STATUS_PELAYANAN, true)) {
    $where[] = "pd.status_pendaftaran = ?";
    $params[] = $statusFilter;
} else {
    $statusFilter = '';
}
if ($dokterFilter !== '') {
    $where[] = "COALESCE(rm.kode_dokter, pd.kode_dokter) = ?";
    $params[] = $dokterFilter;
}
if ($q !== '') {
    $where[] = "(p.nama_pasien LIKE ? OR p.no_rm LIKE ? OR pd.no_antrean LIKE ?)";
    $like = "%$q%";
    array_push($params, $like, $like, $like);
}
$whereSql = $where ? 'WHERE ' . implode(' AND ', $where) : '';

$stmt = $db->prepare("SELECT COUNT(*) FROM pendaftaran pd JOIN pasien p ON p.no_rm = pd.no_rm LEFT JOIN rekam_medis rm ON rm.id_pendaftaran = pd.id_pendaftaran $whereSql");
$stmt->execute($params);
$total = (int)$stmt->fetchColumn();
$totalPages = max(1, (int)ceil($total / $perPage));
$page = min($page, $totalPages);
$offset = ($page - 1) * $perPage;

$stmt = $db->prepare("
  SELECT pd.id_pendaftaran AS id, pd.no_rm AS pasien_id, pd.tanggal_daftar AS tanggal, pd.no_antrean, pd.jenis_penjamin, pd.jenis_pelayanan,
         pd.status_pendaftaran AS status_pelayanan, p.nama_pasien AS nama_pasien, p.no_rm, pl.nama_terapi AS nama_pelayanan, k.nama AS nama_dokter
  FROM pendaftaran pd
  JOIN pasien p ON p.no_rm = pd.no_rm
  JOIN pelayanan pl ON pl.id_pelayanan = pd.id_pelayanan
  LEFT JOIN rekam_medis rm ON rm.id_pendaftaran = pd.id_pendaftaran
  LEFT JOIN karyawan k ON k.kode_karyawan = COALESCE(rm.kode_dokter, pd.kode_dokter)
  $whereSql
  ORDER BY pd.tanggal_daftar DESC, pd.no_antrean ASC
  LIMIT $perPage OFFSET $offset
");
$stmt->execute($params);
$list = $stmt->fetchAll();

$dokterList = $db->query("SELECT dk.kode_karyawan AS id, k.nama FROM dokter dk JOIN karyawan k ON k.kode_karyawan = dk.kode_karyawan ORDER BY k.nama")->fetchAll();
$qs = http_build_query(['tanggal' => $tanggalFilter, 'status' => $statusFilter, 'dokter_id' => $dokterFilter ?: '', 'q' => $q]);

$pageTitle = 'Pendaftaran';
$activeMenu = 'pendaftaran';
