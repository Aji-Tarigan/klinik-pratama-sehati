<?php
$db = getDB();
$search = trim($_GET['search'] ?? '');
$statusStokFilter = $_GET['status_stok'] ?? '';

$where = [];
$params = [];
if ($search !== '') {
    $where[] = "(nama_obat LIKE ? OR kode_obat LIKE ?)";
    $params[] = "%$search%"; $params[] = "%$search%";
}
$whereSql = $where ? 'WHERE ' . implode(' AND ', $where) : '';
$stmt = $db->prepare("SELECT *, kode_obat AS id FROM obat $whereSql ORDER BY kode_obat DESC");
$stmt->execute($params);
$obatList = $stmt->fetchAll();

if ($statusStokFilter !== '') {
    $obatList = array_filter($obatList, function ($o) use ($statusStokFilter) {
        $s = statusStok($o['stok'], $o['stok_minimum']);
        return $s['label'] === $statusStokFilter;
    });
}

$pageTitle = 'Data Obat';
$activeMenu = 'obat';
