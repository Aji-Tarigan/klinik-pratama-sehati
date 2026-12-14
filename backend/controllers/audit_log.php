<?php
/** Log aktivitas penting (admin & pemilik, hanya baca). */

$db = getDB();

$dari  = $_GET['dari']  ?? date('Y-m-d', strtotime('-7 days'));
$sampai = $_GET['sampai'] ?? date('Y-m-d');
$q     = trim($_GET['q'] ?? '');
$roleF = $_GET['role'] ?? '';
$page  = max(1, (int)($_GET['page'] ?? 1));
$perPage = 25;

if (!DateTime::createFromFormat('Y-m-d', $dari))   $dari = date('Y-m-d', strtotime('-7 days'));
if (!DateTime::createFromFormat('Y-m-d', $sampai)) $sampai = date('Y-m-d');

$where = ["DATE(created_at) BETWEEN ? AND ?"];
$params = [$dari, $sampai];
if ($q !== '') {
    $where[] = "(aktivitas LIKE ? OR username LIKE ? OR detail LIKE ?)";
    $like = '%' . $q . '%';
    array_push($params, $like, $like, $like);
}
if (in_array($roleF, ['admin','perawat','dokter','apoteker','pemilik'], true)) {
    $where[] = "role = ?";
    $params[] = $roleF;
}
$whereSql = implode(' AND ', $where);

$stmt = $db->prepare("SELECT COUNT(*) FROM audit_log WHERE $whereSql");
$stmt->execute($params);
$total = (int)$stmt->fetchColumn();
$totalPages = max(1, (int)ceil($total / $perPage));
$page = min($page, $totalPages);
$offset = ($page - 1) * $perPage;

$stmt = $db->prepare("SELECT *, id_audit AS id FROM audit_log WHERE $whereSql ORDER BY created_at DESC, id_audit DESC LIMIT $perPage OFFSET $offset");
$stmt->execute($params);
$list = $stmt->fetchAll();

$qs = http_build_query(['dari' => $dari, 'sampai' => $sampai, 'q' => $q, 'role' => $roleF]);

$pageTitle = 'Log Aktivitas';
$activeMenu = 'audit_log';
