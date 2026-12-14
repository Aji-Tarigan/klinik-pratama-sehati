<?php
$db = getDB();
$q = trim($_GET['q'] ?? ''); $st = $_GET['status'] ?? '';
$page = max(1, (int)($_GET['page'] ?? 1)); $perPage = 20;

$where = []; $params = [];
if ($q !== '') { $where[] = "(p.nama_pasien LIKE ? OR p.no_rm LIKE ? OR km.nomor_kamar LIKE ? OR km.nama_ruangan LIKE ?)"; $like = "%$q%"; array_push($params, $like, $like, $like, $like); }
if ($st === 'dirawat') $where[] = "ri.status_rawat_inap = 'Dirawat'"; elseif ($st === 'selesai') $where[] = "ri.status_rawat_inap = 'Selesai'"; else $st = '';
$whereSql = $where ? 'WHERE ' . implode(' AND ', $where) : '';
$from = "FROM rawat_inap ri JOIN kamar km ON km.nomor_kamar = ri.nomor_kamar JOIN pendaftaran pd ON pd.id_pendaftaran = ri.id_pendaftaran JOIN pasien p ON p.no_rm = pd.no_rm
         LEFT JOIN rekam_medis rm ON rm.id_pendaftaran = pd.id_pendaftaran LEFT JOIN dokter dk ON dk.kode_karyawan = rm.kode_dokter LEFT JOIN karyawan k ON k.kode_karyawan = dk.kode_karyawan";
$stmt = $db->prepare("SELECT COUNT(*) $from $whereSql"); $stmt->execute($params);
$total = (int)$stmt->fetchColumn(); $totalPages = max(1, (int)ceil($total / $perPage)); $page = min($page, $totalPages); $offset = ($page - 1) * $perPage;
$stmt = $db->prepare("SELECT ri.id_rawat_inap AS id, CONCAT(km.nomor_kamar, ' - ', km.nama_ruangan) AS kamar, ri.tanggal_masuk, ri.tanggal_keluar, ri.status_rawat_inap, ri.kondisi_keluar,
    p.nama_pasien AS nama_pasien, p.no_rm, k.nama AS nama_dokter,
    (SELECT ev.keputusan FROM observasi_rawat_inap ev WHERE ev.id_rawat_inap = ri.id_rawat_inap AND ev.jenis_observasi = 'Evaluasi' ORDER BY ev.id_observasi DESC LIMIT 1) AS keputusan_terakhir
    $from $whereSql ORDER BY (ri.status_rawat_inap = 'Dirawat') DESC, ri.id_rawat_inap DESC LIMIT $perPage OFFSET $offset");
$stmt->execute($params);
$list = $stmt->fetchAll();

$menungguKamar = $db->query("SELECT pd.id_pendaftaran AS id, p.nama_pasien AS nama, p.no_rm, rm.rencana_terapi FROM pendaftaran pd JOIN pasien p ON p.no_rm = pd.no_rm
    LEFT JOIN rekam_medis rm ON rm.id_pendaftaran = pd.id_pendaftaran
    WHERE pd.status_pendaftaran = 'Rawat Inap' AND pd.id_pendaftaran NOT IN (SELECT id_pendaftaran FROM rawat_inap)")->fetchAll();
foreach ($menungguKamar as &$mk) $mk['alasan_rawat_inap'] = pecahRencanaTerapi($mk['rencana_terapi'])[1];
unset($mk);
$kamarAll = daftarKamar();
foreach ($kamarAll as &$kx) { [$kx['status'], $kx['warna']] = statusKamar($kx); $kx['sisa'] = max(0, (int)$kx['kapasitas'] - (int)$kx['terisi']); }
unset($kx);
$sedangDirawat = (int)$db->query("SELECT COUNT(*) FROM rawat_inap WHERE status_rawat_inap = 'Dirawat'")->fetchColumn();
$tersedia = count(array_filter($kamarAll, fn($k) => $k['sisa'] > 0));
$qs = http_build_query(['q' => $q, 'status' => $st]);

$pageTitle = 'Rawat Inap'; $activeMenu = 'rawat_inap';
