<?php
jalankanPengecekanNotifikasi();

$db = getDB();

$periode = $_GET['periode'] ?? 'bulanan';
$pelayananFilter = (int)($_GET['pelayanan'] ?? 0);
$customAwal = $_GET['awal'] ?? '';
$customAkhir = $_GET['akhir'] ?? '';

switch ($periode) {
    case 'harian':
        $awal = date('Y-m-d'); $akhir = date('Y-m-d'); break;
    case 'mingguan':
        $awal = date('Y-m-d', strtotime('-6 days')); $akhir = date('Y-m-d'); break;
    case 'tahunan':
        $awal = date('Y-01-01'); $akhir = date('Y-m-d'); break;
    case 'custom':
        $awal = $customAwal ?: date('Y-m-01'); $akhir = $customAkhir ?: date('Y-m-d'); break;
    case 'bulanan':
    default:
        $awal = date('Y-m-01'); $akhir = date('Y-m-d'); break;
}

$pelayananList = $db->query("SELECT id_pelayanan AS id, nama_terapi AS nama_pelayanan FROM pelayanan ORDER BY nama_terapi ASC")->fetchAll();

$pelayananClause = '';
$pelayananParam = [];
if ($pelayananFilter > 0) {
    $pelayananClause = ' AND pd.id_pelayanan = ?';
    $pelayananParam = [$pelayananFilter];
}

// KPI
$stmt = $db->prepare("SELECT COUNT(DISTINCT p.no_rm) FROM pendaftaran pd JOIN pasien p ON p.no_rm=pd.no_rm WHERE pd.tanggal_daftar BETWEEN ? AND ? AND pd.status_pendaftaran <> 'Dibatalkan'$pelayananClause");
$stmt->execute(array_merge([$awal, $akhir], $pelayananParam));
$kpiPasien = (int)$stmt->fetchColumn();

$stmt = $db->prepare("SELECT COUNT(*) FROM pendaftaran pd WHERE pd.tanggal_daftar BETWEEN ? AND ? AND pd.status_pendaftaran IN " . inList(STATUS_SUDAH_PERIKSA) . "$pelayananClause");
$stmt->execute(array_merge([$awal, $akhir], $pelayananParam));
$kpiPemeriksaan = (int)$stmt->fetchColumn();

$stmt = $db->prepare("
  SELECT COUNT(*) FROM rawat_inap ri JOIN pendaftaran pd ON pd.id_pendaftaran=ri.id_pendaftaran
  WHERE ri.tanggal_masuk BETWEEN ? AND ?$pelayananClause
");
$stmt->execute(array_merge([$awal, $akhir], $pelayananParam));
$kpiRawatInap = (int)$stmt->fetchColumn();

$stmt = $db->prepare("
  SELECT COALESCE(SUM(t.total_tagihan),0) FROM tagihan t JOIN pembayaran pb ON pb.id_tagihan = t.id_tagihan JOIN pendaftaran pd ON pd.id_pendaftaran=t.id_pendaftaran
  WHERE t.status_tagihan='Lunas' AND DATE(pb.tanggal_bayar) BETWEEN ? AND ?$pelayananClause
");
$stmt->execute(array_merge([$awal, $akhir], $pelayananParam));
$kpiPendapatan = (float)$stmt->fetchColumn();

// Chart 1: Tren jumlah pasien (per hari dalam rentang)
$stmt = $db->prepare("
  SELECT pd.tanggal_daftar AS tanggal, COUNT(*) jumlah FROM pendaftaran pd WHERE pd.tanggal_daftar BETWEEN ? AND ? AND pd.status_pendaftaran <> 'Dibatalkan'$pelayananClause
  GROUP BY pd.tanggal_daftar ORDER BY pd.tanggal_daftar ASC
");
$stmt->execute(array_merge([$awal, $akhir], $pelayananParam));
$trenPasienRaw = $stmt->fetchAll();
$trenLabel = array_map(fn($r) => date('d/m', strtotime($r['tanggal'])), $trenPasienRaw);
$trenData = array_map(fn($r) => (int)$r['jumlah'], $trenPasienRaw);

// Chart 2: Pasien per pelayanan
$stmt = $db->prepare("
  SELECT pl.nama_terapi AS nama_pelayanan, COUNT(*) jumlah FROM pendaftaran pd JOIN pelayanan pl ON pl.id_pelayanan=pd.id_pelayanan
  WHERE pd.tanggal_daftar BETWEEN ? AND ? AND pd.status_pendaftaran <> 'Dibatalkan'$pelayananClause GROUP BY pl.id_pelayanan, pl.nama_terapi
");
$stmt->execute(array_merge([$awal, $akhir], $pelayananParam));
$perPelayananRaw = $stmt->fetchAll();
$perPelayananLabel = array_column($perPelayananRaw, 'nama_pelayanan');
$perPelayananData = array_map('intval', array_column($perPelayananRaw, 'jumlah'));

// Chart 3: Status pelayanan (doughnut)
$stmt = $db->prepare("
  SELECT pd.status_pendaftaran AS status_pelayanan, COUNT(*) jumlah FROM pendaftaran pd WHERE pd.tanggal_daftar BETWEEN ? AND ?$pelayananClause
  GROUP BY pd.status_pendaftaran
");
$stmt->execute(array_merge([$awal, $akhir], $pelayananParam));
$statusRaw = $stmt->fetchAll();
$statusLabel = array_column($statusRaw, 'status_pelayanan');
$statusData = array_map('intval', array_column($statusRaw, 'jumlah'));

// Chart 4: Tren pendapatan
$stmt = $db->prepare("
  SELECT DATE(pb.tanggal_bayar) tgl, SUM(t.total_tagihan) total FROM tagihan t JOIN pembayaran pb ON pb.id_tagihan = t.id_tagihan JOIN pendaftaran pd ON pd.id_pendaftaran=t.id_pendaftaran
  WHERE t.status_tagihan='Lunas' AND DATE(pb.tanggal_bayar) BETWEEN ? AND ?$pelayananClause
  GROUP BY DATE(pb.tanggal_bayar) ORDER BY tgl ASC
");
$stmt->execute(array_merge([$awal, $akhir], $pelayananParam));
$trenPendapatanRaw = $stmt->fetchAll();
$trenPendapatanLabel = array_map(fn($r) => date('d/m', strtotime($r['tgl'])), $trenPendapatanRaw);
$trenPendapatanData = array_map(fn($r) => (float)$r['total'], $trenPendapatanRaw);

// Chart 5: Kondisi stok
$obatAll = $db->query("SELECT stok, stok_minimum FROM obat")->fetchAll();
$stokAman = $stokHampir = $stokHabis = 0;
foreach ($obatAll as $o) {
    $s = statusStok($o['stok'], $o['stok_minimum']);
    if ($s['label'] === 'Aman') $stokAman++;
    elseif ($s['label'] === 'Hampir Habis') $stokHampir++;
    else $stokHabis++;
}

/* ---------- Ringkasan tambahan (periode terpilih) ---------- */
$stmt = $db->prepare("SELECT COUNT(*) FROM pendaftaran pd WHERE pd.tanggal_daftar BETWEEN ? AND ? AND pd.status_pendaftaran <> 'Dibatalkan'$pelayananClause");
$stmt->execute(array_merge([$awal, $akhir], $pelayananParam));
$totalKunjunganP = (int)$stmt->fetchColumn();
$stmt = $db->prepare("SELECT COUNT(DISTINCT r.id_resep), COALESCE(SUM(rd.jumlah),0) FROM resep r JOIN detail_resep rd ON rd.id_resep = r.id_resep
    JOIN rekam_medis rm ON rm.id_rme = r.id_rme JOIN pendaftaran pd ON pd.id_pendaftaran = rm.id_pendaftaran
    WHERE r.status_resep IN ('Diproses','Selesai') AND r.tanggal_resep BETWEEN ? AND ?$pelayananClause");
$stmt->execute(array_merge([$awal, $akhir], $pelayananParam));
[$jumlahResepP, $obatKeluarP] = array_map('intval', $stmt->fetch(PDO::FETCH_NUM));
$belumLunasJmlP = (int)$db->query("SELECT COUNT(*) FROM tagihan WHERE status_tagihan='Belum Lunas'")->fetchColumn();
$belumLunasNomP = (float)$db->query("SELECT COALESCE(SUM(total_tagihan),0) FROM tagihan WHERE status_tagihan='Belum Lunas'")->fetchColumn();
$obatMenipisP = (int)$db->query("SELECT COUNT(*) FROM obat WHERE stok <= stok_minimum")->fetchColumn();

$pageTitle = 'Dashboard Pemilik';
$activeMenu = 'dashboard';
