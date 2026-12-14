<?php
$db = getDB();
$q = trim($_GET['q'] ?? ''); $jenis = trim($_GET['jenis'] ?? ''); $stokF = $_GET['stok'] ?? '';
$page = max(1, (int)($_GET['page'] ?? 1)); $perPage = 20;

$where = []; $params = [];
if ($q !== '') { $where[] = "(nama_obat LIKE ? OR kode_obat LIKE ?)"; $params[] = "%$q%"; $params[] = "%$q%"; }
if ($jenis !== '') { $where[] = "jenis = ?"; $params[] = $jenis; }
switch ($stokF) {
    case 'menipis':    $where[] = "stok > 0 AND stok <= stok_minimum"; break;
    case 'habis':      $where[] = "stok <= 0"; break;
    case 'kedaluwarsa': $where[] = "tanggal_kedaluwarsa IS NOT NULL AND tanggal_kedaluwarsa < CURDATE()"; break;
    case 'segera':     $where[] = "tanggal_kedaluwarsa IS NOT NULL AND tanggal_kedaluwarsa >= CURDATE() AND tanggal_kedaluwarsa <= DATE_ADD(CURDATE(), INTERVAL 30 DAY)"; break;
    default: $stokF = '';
}
$whereSql = $where ? 'WHERE ' . implode(' AND ', $where) : '';
$stmt = $db->prepare("SELECT COUNT(*) FROM obat $whereSql"); $stmt->execute($params);
$total = (int)$stmt->fetchColumn(); $totalPages = max(1, (int)ceil($total / $perPage)); $page = min($page, $totalPages); $offset = ($page - 1) * $perPage;
$stmt = $db->prepare("SELECT *, kode_obat AS id, tanggal_kedaluwarsa AS tanggal_kadaluarsa FROM obat $whereSql ORDER BY nama_obat LIMIT $perPage OFFSET $offset"); $stmt->execute($params);
$list = $stmt->fetchAll();
$jenisList = $db->query("SELECT DISTINCT jenis FROM obat WHERE jenis IS NOT NULL AND jenis <> '' ORDER BY jenis")->fetchAll(PDO::FETCH_COLUMN);
$qs = http_build_query(['q' => $q, 'jenis' => $jenis, 'stok' => $stokF]);

$pageTitle = 'Stok Obat'; $activeMenu = 'stok';
