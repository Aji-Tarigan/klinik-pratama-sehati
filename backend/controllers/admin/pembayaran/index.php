<?php
$db = getDB();
$status = $_GET['status'] ?? ''; $q = trim($_GET['q'] ?? '');
$dari = $_GET['dari'] ?? ''; $sampai = $_GET['sampai'] ?? '';
$page = max(1, (int)($_GET['page'] ?? 1)); $perPage = 20;
foreach (['dari', 'sampai'] as $v) if ($$v !== '' && !DateTime::createFromFormat('Y-m-d', $$v)) $$v = '';

$where = ["t.status_tagihan <> 'Draft'"]; $params = [];
if (in_array($status, ['Lunas', 'Belum Lunas'], true)) { $where[] = "t.status_tagihan = ?"; $params[] = $status; } else $status = '';
if ($q !== '') { $where[] = "(CONCAT('INV-', DATE_FORMAT(t.tanggal_tagihan, '%Y%m%d'), '-', LPAD(t.id_tagihan, 4, '0')) LIKE ? OR p.nama_pasien LIKE ? OR p.no_rm LIKE ?)"; $like = "%$q%"; array_push($params, $like, $like, $like); }
if ($dari !== '')   { $where[] = "DATE(COALESCE(pb.tanggal_bayar, t.tanggal_tagihan)) >= ?"; $params[] = $dari; }
if ($sampai !== '') { $where[] = "DATE(COALESCE(pb.tanggal_bayar, t.tanggal_tagihan)) <= ?"; $params[] = $sampai; }
$whereSql = $where ? 'WHERE ' . implode(' AND ', $where) : '';
$from = "FROM " . SQL_TAGIHAN_FROM . " JOIN pendaftaran pd ON pd.id_pendaftaran = t.id_pendaftaran JOIN pasien p ON p.no_rm = pd.no_rm";
$stmt = $db->prepare("SELECT COUNT(*) $from $whereSql"); $stmt->execute($params);
$total = (int)$stmt->fetchColumn(); $totalPages = max(1, (int)ceil($total / $perPage)); $page = min($page, $totalPages); $offset = ($page - 1) * $perPage;
$stmt = $db->prepare("SELECT " . SQL_TAGIHAN_KOLOM . ", p.nama_pasien AS nama_pasien, p.no_rm, pd.status_pendaftaran AS status_pelayanan $from $whereSql ORDER BY (t.status_tagihan = 'Belum Lunas') DESC, t.id_tagihan DESC LIMIT $perPage OFFSET $offset");
$stmt->execute($params);
$list = $stmt->fetchAll();

// Jaring pengaman: pasien menunggu pembayaran / selesai yang belum punya tagihan
$belumBayar = $db->query("SELECT pd.id_pendaftaran AS id, p.nama_pasien AS nama, p.no_rm FROM pendaftaran pd JOIN pasien p ON p.no_rm = pd.no_rm
    WHERE pd.status_pendaftaran IN ('Menunggu Pembayaran','Selesai') AND pd.id_pendaftaran NOT IN (SELECT id_pendaftaran FROM tagihan WHERE status_tagihan <> 'Draft')")->fetchAll();
$totalBelumLunas = (int)$db->query("SELECT COUNT(*) FROM tagihan WHERE status_tagihan='Belum Lunas'")->fetchColumn();
$nominalBelumLunas = (float)$db->query("SELECT COALESCE(SUM(total_tagihan),0) FROM tagihan WHERE status_tagihan='Belum Lunas'")->fetchColumn();
$lunasHariIni = (float)$db->query("SELECT COALESCE(SUM(t.total_tagihan),0) FROM tagihan t JOIN pembayaran pb ON pb.id_tagihan = t.id_tagihan WHERE t.status_tagihan='Lunas' AND DATE(pb.tanggal_bayar)=CURDATE()")->fetchColumn();
$qs = http_build_query(['status' => $status, 'q' => $q, 'dari' => $dari, 'sampai' => $sampai]);

$pageTitle = 'Pembayaran'; $activeMenu = 'pembayaran';
