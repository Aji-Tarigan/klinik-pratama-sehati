<?php
$db = getDB();
$status = $_GET['status'] ?? 'aktif';
$dari = $_GET['dari'] ?? ''; $sampai = $_GET['sampai'] ?? '';
$q = trim($_GET['q'] ?? '');
$page = max(1, (int)($_GET['page'] ?? 1)); $perPage = 20;
foreach (['dari','sampai'] as $v) if ($$v !== '' && !DateTime::createFromFormat('Y-m-d', $$v)) $$v = '';

$where = ["r.status_resep <> 'Draft'"]; $params = [];
if ($status === 'aktif') $where[] = "r.status_resep IN ('Menunggu','Diproses')";
elseif (in_array($status, ['Menunggu','Diproses','Selesai','Dibatalkan'], true)) { $where[] = "r.status_resep = ?"; $params[] = $status; }
else $status = 'semua';
if ($dari !== '')   { $where[] = "r.tanggal_resep >= ?"; $params[] = $dari; }
if ($sampai !== '') { $where[] = "r.tanggal_resep <= ?"; $params[] = $sampai; }
if ($q !== '') { $where[] = "(p.nama_pasien LIKE ? OR p.no_rm LIKE ? OR pd.no_antrean LIKE ?)"; $like = "%$q%"; array_push($params, $like, $like, $like); }
$whereSql = 'WHERE ' . implode(' AND ', $where);
$from = "FROM resep r JOIN rekam_medis rm ON rm.id_rme = r.id_rme JOIN pendaftaran pd ON pd.id_pendaftaran = rm.id_pendaftaran
         JOIN pasien p ON p.no_rm = pd.no_rm JOIN dokter dk ON dk.kode_karyawan = r.kode_dokter JOIN karyawan k ON k.kode_karyawan = dk.kode_karyawan";

$stmt = $db->prepare("SELECT COUNT(*) $from $whereSql"); $stmt->execute($params);
$total = (int)$stmt->fetchColumn(); $totalPages = max(1, (int)ceil($total / $perPage)); $page = min($page, $totalPages); $offset = ($page - 1) * $perPage;

$stmt = $db->prepare("SELECT r.id_resep AS id, r.tanggal_resep AS tanggal, r.status_resep AS status, pd.no_antrean, p.no_rm, p.nama_pasien AS nama_pasien, k.nama AS nama_dokter,
    (SELECT COUNT(*) FROM detail_resep rd WHERE rd.id_resep = r.id_resep) AS jml_item
    $from $whereSql ORDER BY FIELD(r.status_resep,'Menunggu','Diproses','Selesai','Dibatalkan'), r.id_resep ASC LIMIT $perPage OFFSET $offset");
$stmt->execute($params);
$list = $stmt->fetchAll();
$qs = http_build_query(['status' => $status, 'dari' => $dari, 'sampai' => $sampai, 'q' => $q]);

$pageTitle = 'Antrean Resep'; $activeMenu = 'resep';
