<?php
/** Slip nomor antrean untuk pasien (hanya baca). */

$db = getDB();
$id = (int)($_GET['id'] ?? 0);
$stmt = $db->prepare("SELECT pd.id_pendaftaran AS id, pd.tanggal_daftar AS tanggal, pd.no_antrean, pd.jenis_penjamin, p.nama_pasien AS nama_pasien, p.no_rm, pl.nama_terapi AS nama_pelayanan,
           COALESCE((SELECT kc.nama FROM karyawan kc WHERE kc.kode_karyawan = pd.kode_dokter),
           (SELECT GROUP_CONCAT(k.nama ORDER BY k.nama SEPARATOR ', ') FROM dokter_pelayanan dp JOIN dokter dk ON dk.kode_karyawan = dp.kode_dokter
             JOIN karyawan k ON k.kode_karyawan = dk.kode_karyawan WHERE dp.id_terapi = pd.id_pelayanan AND k.status_aktif = 'Aktif')) AS nama_dokter
    FROM pendaftaran pd
    JOIN pasien p ON p.no_rm = pd.no_rm
    JOIN pelayanan pl ON pl.id_pelayanan = pd.id_pelayanan
    WHERE pd.id_pendaftaran = ?");
$stmt->execute([$id]);
$pd = $stmt->fetch();
if (!$pd) { flash('danger', 'Data pendaftaran tidak ditemukan.'); redirect('admin/pendaftaran/index.php'); }

$pageTitle = 'Nomor Antrean';
$activeMenu = 'pendaftaran';
