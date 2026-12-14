<?php
/** Riwayat perubahan stok obat (admin & apoteker, hanya baca). */

$db = getDB();
$obatId = bersihKode($_GET['obat_id'] ?? '');
$jenis = $_GET['jenis'] ?? '';
$dari = $_GET['dari'] ?? date('Y-m-d', strtotime('-30 days')); $sampai = $_GET['sampai'] ?? date('Y-m-d');
if (!DateTime::createFromFormat('Y-m-d', $dari)) $dari = date('Y-m-d', strtotime('-30 days'));
if (!DateTime::createFromFormat('Y-m-d', $sampai)) $sampai = date('Y-m-d');
$page = max(1, (int)($_GET['page'] ?? 1)); $perPage = 25;

$where = ["DATE(l.tanggal_mutasi) BETWEEN ? AND ?"]; $params = [$dari, $sampai];
if ($obatId !== '') { $where[] = "l.kode_obat = ?"; $params[] = $obatId; }
if (in_array($jenis, ['Keluar', 'Masuk', 'Koreksi'], true)) { $where[] = "l.jenis_mutasi = ?"; $params[] = $jenis; } else $jenis = '';
$whereSql = implode(' AND ', $where);
$stmt = $db->prepare("SELECT COUNT(*) FROM mutasi_obat l WHERE $whereSql"); $stmt->execute($params);
$total = (int)$stmt->fetchColumn(); $totalPages = max(1, (int)ceil($total / $perPage)); $page = min($page, $totalPages); $offset = ($page - 1) * $perPage;
// Stok sebelum/sesudah dihitung mundur dari stok saat ini: sesudah = stok sekarang - total perubahan setelah baris ini.
// Delta: Masuk = +jumlah, Keluar = -jumlah, Koreksi = jumlah bertanda.
$delta = "CASE %s.jenis_mutasi WHEN 'Masuk' THEN %s.jumlah WHEN 'Keluar' THEN -%s.jumlah ELSE %s.jumlah END";
$deltaL = sprintf($delta, 'l', 'l', 'l', 'l'); $deltaX = sprintf($delta, 'x', 'x', 'x', 'x');
$stmt = $db->prepare("SELECT l.id_mutasi AS id, l.tanggal_mutasi AS created_at, l.jenis_mutasi AS jenis, l.jumlah, l.keterangan, o.nama_obat, o.satuan AS satuan_tampil, k.username,
        (o.stok - COALESCE((SELECT SUM($deltaX) FROM mutasi_obat x WHERE x.kode_obat = l.kode_obat AND (x.tanggal_mutasi > l.tanggal_mutasi OR (x.tanggal_mutasi = l.tanggal_mutasi AND x.id_mutasi > l.id_mutasi))), 0)) AS stok_sesudah,
        (o.stok - COALESCE((SELECT SUM($deltaX) FROM mutasi_obat x WHERE x.kode_obat = l.kode_obat AND (x.tanggal_mutasi > l.tanggal_mutasi OR (x.tanggal_mutasi = l.tanggal_mutasi AND x.id_mutasi > l.id_mutasi))), 0)) - $deltaL AS stok_sebelum
    FROM mutasi_obat l JOIN obat o ON o.kode_obat = l.kode_obat LEFT JOIN karyawan k ON k.kode_karyawan = l.kode_apoteker
    WHERE $whereSql ORDER BY l.tanggal_mutasi DESC, l.id_mutasi DESC LIMIT $perPage OFFSET $offset"); $stmt->execute($params);
$list = $stmt->fetchAll();
$obatList = $db->query("SELECT kode_obat AS id, nama_obat FROM obat ORDER BY nama_obat")->fetchAll();
$qs = http_build_query(['obat_id' => $obatId ?: '', 'jenis' => $jenis, 'dari' => $dari, 'sampai' => $sampai]);

$pageTitle = 'Riwayat Stok'; $activeMenu = $_SESSION['role'] === 'apoteker' ? 'stok' : 'obat_log';
