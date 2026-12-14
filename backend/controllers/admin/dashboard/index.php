<?php
jalankanPengecekanNotifikasi();

$db = getDB();

/* ---------- KPI + tren dibanding kemarin / bulan lalu ---------- */
function trendInfo($now, $prev, $label = 'kemarin')
{
    if ($prev == 0) {
        return $now > 0 ? ['dir' => 'up', 'text' => 'Baru dibanding ' . $label] : ['dir' => 'neutral', 'text' => 'Sama dengan ' . $label];
    }
    $pct = round((($now - $prev) / $prev) * 100);
    if ($pct > 0) return ['dir' => 'up', 'text' => $pct . '% dari ' . $label];
    if ($pct < 0) return ['dir' => 'down', 'text' => abs($pct) . '% dari ' . $label];
    return ['dir' => 'neutral', 'text' => 'Sama dengan ' . $label];
}

$totalPasien = (int)$db->query("SELECT COUNT(*) FROM pasien")->fetchColumn();
$pasienBulanIni = (int)$db->query("SELECT COUNT(*) FROM (SELECT MIN(tanggal_daftar) AS pertama FROM pendaftaran GROUP BY no_rm) x WHERE YEAR(pertama)=YEAR(CURDATE()) AND MONTH(pertama)=MONTH(CURDATE())")->fetchColumn();
$pasienBulanLalu = (int)$db->query("SELECT COUNT(*) FROM (SELECT MIN(tanggal_daftar) AS pertama FROM pendaftaran GROUP BY no_rm) x WHERE YEAR(pertama)=YEAR(CURDATE() - INTERVAL 1 MONTH) AND MONTH(pertama)=MONTH(CURDATE() - INTERVAL 1 MONTH)")->fetchColumn();
$trenPasien = trendInfo($pasienBulanIni, $pasienBulanLalu, 'bulan lalu');

$pasienHariIni = (int)$db->query("SELECT COUNT(*) FROM pendaftaran WHERE tanggal_daftar = CURDATE() AND status_pendaftaran <> 'Dibatalkan'")->fetchColumn();
$pasienKemarin = (int)$db->query("SELECT COUNT(*) FROM pendaftaran WHERE tanggal_daftar = CURDATE() - INTERVAL 1 DAY AND status_pendaftaran <> 'Dibatalkan'")->fetchColumn();
$trenPasienHariIni = trendInfo($pasienHariIni, $pasienKemarin);

$pemeriksaanHariIni = (int)$db->query("SELECT COUNT(*) FROM pendaftaran WHERE tanggal_daftar = CURDATE() AND status_pendaftaran IN " . inList(STATUS_SUDAH_PERIKSA))->fetchColumn();
$pemeriksaanKemarin = (int)$db->query("SELECT COUNT(*) FROM pendaftaran WHERE tanggal_daftar = CURDATE() - INTERVAL 1 DAY AND status_pendaftaran IN " . inList(STATUS_SUDAH_PERIKSA))->fetchColumn();
$trenPemeriksaan = trendInfo($pemeriksaanHariIni, $pemeriksaanKemarin);

$rawatInapAktif = (int)$db->query("SELECT COUNT(*) FROM rawat_inap WHERE status_rawat_inap = 'Dirawat'")->fetchColumn();
$rawatInapMasukHariIni = (int)$db->query("SELECT COUNT(*) FROM rawat_inap WHERE tanggal_masuk = CURDATE()")->fetchColumn();

$pendapatanHariIni = (float)$db->query("SELECT COALESCE(SUM(t.total_tagihan),0) FROM tagihan t JOIN pembayaran pb ON pb.id_tagihan = t.id_tagihan WHERE t.status_tagihan = 'Lunas' AND DATE(pb.tanggal_bayar) = CURDATE()")->fetchColumn();
$pendapatanKemarin = (float)$db->query("SELECT COALESCE(SUM(t.total_tagihan),0) FROM tagihan t JOIN pembayaran pb ON pb.id_tagihan = t.id_tagihan WHERE t.status_tagihan = 'Lunas' AND DATE(pb.tanggal_bayar) = CURDATE() - INTERVAL 1 DAY")->fetchColumn();
$trenPendapatan = trendInfo($pendapatanHariIni, $pendapatanKemarin);

/* ---------- Pasien hari ini (list) ---------- */
$stmt = $db->query("
  SELECT p.nama_pasien AS nama, p.no_rm, pl.nama_terapi AS nama_pelayanan, k.nama AS dokter, pd.status_pendaftaran AS status_pelayanan, pd.jenis_penjamin
  FROM pendaftaran pd
  JOIN pasien p ON p.no_rm = pd.no_rm
  JOIN pelayanan pl ON pl.id_pelayanan = pd.id_pelayanan
  LEFT JOIN rekam_medis rm ON rm.id_pendaftaran = pd.id_pendaftaran
  LEFT JOIN dokter dk ON dk.kode_karyawan = rm.kode_dokter
  LEFT JOIN karyawan k ON k.kode_karyawan = dk.kode_karyawan
  WHERE pd.tanggal_daftar = CURDATE()
  ORDER BY pd.id_pendaftaran ASC
");
$pasienHariIniList = $stmt->fetchAll();

/* ---------- Status pelayanan hari ini (ringkasan pill) ---------- */
$stmt = $db->query("SELECT status_pendaftaran AS status_pelayanan, COUNT(*) jumlah FROM pendaftaran WHERE tanggal_daftar = CURDATE() GROUP BY status_pendaftaran");
$statusRingkasRaw = $stmt->fetchAll();
$statusRingkas = [];
foreach (array_keys($statusMetaAwal = [
    'Menunggu Pengkajian' => 1, 'Sedang Dikaji' => 1, 'Menunggu Dokter' => 1,
    'Sedang Diperiksa' => 1, 'Rawat Inap' => 1, 'Selesai' => 1,
]) as $s) {
    $found = array_filter($statusRingkasRaw, fn($r) => $r['status_pelayanan'] === $s);
    $statusRingkas[$s] = $found ? (int)array_values($found)[0]['jumlah'] : 0;
}
$statusMeta = [
    'Menunggu Pengkajian' => ['icon' => 'bi-hourglass-split',  'color' => '#ffc107'],
    'Sedang Dikaji'       => ['icon' => 'bi-clipboard2-pulse', 'color' => '#0dcaf0'],
    'Menunggu Dokter'     => ['icon' => 'bi-person-badge',     'color' => '#0d6efd'],
    'Sedang Diperiksa'    => ['icon' => 'bi-heart-pulse',      'color' => '#212529'],
    'Rawat Inap'          => ['icon' => 'bi-hospital',         'color' => '#dc3545'],
    'Selesai'             => ['icon' => 'bi-check-circle',     'color' => '#198754'],
];

/* ---------- Rawat inap aktif (list) ---------- */
$stmt = $db->query("
  SELECT p.nama_pasien AS nama, p.no_rm, CONCAT(km.nomor_kamar, ' - ', km.nama_ruangan) AS kamar, ri.tanggal_masuk
  FROM rawat_inap ri
  JOIN kamar km ON km.nomor_kamar = ri.nomor_kamar
  JOIN pendaftaran pd ON pd.id_pendaftaran = ri.id_pendaftaran
  JOIN pasien p ON p.no_rm = pd.no_rm
  WHERE ri.status_rawat_inap = 'Dirawat'
  ORDER BY ri.tanggal_masuk DESC
");
$rawatInapList = $stmt->fetchAll();

/* ---------- Pembayaran hari ini ---------- */
$stmt = $db->query("
  SELECT p.nama_pasien AS nama, p.no_rm, pl.nama_terapi AS nama_pelayanan, t.total_tagihan AS total, t.status_tagihan AS status_pembayaran, pb.metode_pembayaran
  FROM tagihan t
  LEFT JOIN pembayaran pb ON pb.id_tagihan = t.id_tagihan
  JOIN pendaftaran pd ON pd.id_pendaftaran = t.id_pendaftaran
  JOIN pasien p ON p.no_rm = pd.no_rm
  JOIN pelayanan pl ON pl.id_pelayanan = pd.id_pelayanan
  WHERE t.status_tagihan <> 'Draft' AND DATE(COALESCE(pb.tanggal_bayar, t.tanggal_tagihan)) = CURDATE()
  ORDER BY t.id_tagihan ASC
");
$pembayaranHariIniList = $stmt->fetchAll();

/* ---------- Ringkasan kunjungan & pendapatan (grafik, periode bisa dipilih) ---------- */
$rentang = (int)($_GET['rentang'] ?? 7);
if (!in_array($rentang, [7, 14, 30])) $rentang = 7;
$rangeAwal = date('Y-m-d', strtotime('-' . ($rentang - 1) . ' days'));

$stmt = $db->prepare("SELECT tanggal_daftar AS tanggal, COUNT(*) jumlah FROM pendaftaran WHERE tanggal_daftar BETWEEN ? AND CURDATE() AND status_pendaftaran <> 'Dibatalkan' GROUP BY tanggal_daftar");
$stmt->execute([$rangeAwal]);
$pasienPerHari = array_column($stmt->fetchAll(), 'jumlah', 'tanggal');

$stmt = $db->prepare("SELECT DATE(pb.tanggal_bayar) tgl, SUM(t.total_tagihan) total FROM tagihan t JOIN pembayaran pb ON pb.id_tagihan = t.id_tagihan WHERE t.status_tagihan='Lunas' AND DATE(pb.tanggal_bayar) BETWEEN ? AND CURDATE() GROUP BY DATE(pb.tanggal_bayar)");
$stmt->execute([$rangeAwal]);
$pendapatanPerHari = array_column($stmt->fetchAll(), 'total', 'tgl');

$labelHari = []; $dataPasien = []; $dataPendapatan = [];
for ($i = $rentang - 1; $i >= 0; $i--) {
    $tgl = date('Y-m-d', strtotime("-$i days"));
    $labelHari[] = date('d M', strtotime($tgl));
    $dataPasien[] = (int)($pasienPerHari[$tgl] ?? 0);
    $dataPendapatan[] = round((float)($pendapatanPerHari[$tgl] ?? 0) / 1000000, 2);
}

/* ---------- Operasional hari ini (alur klinik) ---------- */
$qHari = function ($status) use ($db) { $st = $db->prepare("SELECT COUNT(*) FROM pendaftaran WHERE tanggal_daftar = CURDATE() AND status_pendaftaran = ?"); $st->execute([$status]); return (int)$st->fetchColumn(); };
$pendaftaranHariIni = $pasienHariIni;
$menungguPengkajian = $qHari('Menunggu Pengkajian');
$menungguDokter = $qHari('Menunggu Dokter');
$resepBelumDiproses = (int)$db->query("SELECT COUNT(*) FROM resep WHERE status_resep = 'Menunggu'")->fetchColumn();
$belumLunasJml = (int)$db->query("SELECT COUNT(*) FROM tagihan WHERE status_tagihan = 'Belum Lunas'")->fetchColumn();
$belumLunasNominal = (float)$db->query("SELECT COALESCE(SUM(total_tagihan),0) FROM tagihan WHERE status_tagihan = 'Belum Lunas'")->fetchColumn();
$pasienBulanIniUnik = (int)$db->query("SELECT COUNT(DISTINCT no_rm) FROM pendaftaran WHERE YEAR(tanggal_daftar)=YEAR(CURDATE()) AND MONTH(tanggal_daftar)=MONTH(CURDATE()) AND status_pendaftaran <> 'Dibatalkan'")->fetchColumn();
$perPelayananBulan = $db->query("SELECT pl.nama_terapi AS nama, COUNT(*) AS jml FROM pendaftaran pd JOIN pelayanan pl ON pl.id_pelayanan = pd.id_pelayanan
    WHERE YEAR(pd.tanggal_daftar)=YEAR(CURDATE()) AND MONTH(pd.tanggal_daftar)=MONTH(CURDATE()) AND pd.status_pendaftaran <> 'Dibatalkan' GROUP BY pl.id_pelayanan, pl.nama_terapi ORDER BY jml DESC")->fetchAll();

$pageTitle = 'Dashboard Admin';
$activeMenu = 'dashboard';
