<?php
jalankanPengecekanNotifikasi();

$db = getDB();
$dokterId = idDokterLogin();   // kode_dokter

function hitung($db, $sql, $params)
{
    $stmt = $db->prepare($sql);
    $stmt->execute($params);
    return (int)$stmt->fetchColumn();
}

// Menunggu = pasien "Menunggu Dokter" yang memilih dokter ini saat pendaftaran (data lama tanpa pilihan: pelayanan yang ditangani dokter ini); selainnya = pasien dengan RME milik dokter ini.
$menunggu = hitung($db, "SELECT COUNT(*) FROM pendaftaran pd WHERE pd.tanggal_daftar = CURDATE() AND pd.status_pendaftaran = 'Menunggu Dokter'
    AND (pd.kode_dokter = ? OR (pd.kode_dokter IS NULL AND EXISTS (SELECT 1 FROM dokter_pelayanan dp WHERE dp.id_terapi = pd.id_pelayanan AND dp.kode_dokter = ?)))", [$dokterId, $dokterId]);
$diperiksa = hitung($db, "SELECT COUNT(*) FROM pendaftaran pd JOIN rekam_medis rm ON rm.id_pendaftaran = pd.id_pendaftaran WHERE rm.kode_dokter = ? AND pd.tanggal_daftar = CURDATE() AND pd.status_pendaftaran = 'Sedang Diperiksa'", [$dokterId]);
$selesai = hitung($db, "SELECT COUNT(*) FROM pendaftaran pd JOIN rekam_medis rm ON rm.id_pendaftaran = pd.id_pendaftaran WHERE rm.kode_dokter = ? AND pd.tanggal_daftar = CURDATE() AND pd.status_pendaftaran IN ('Selesai Pemeriksaan','Menunggu Obat','Obat Diproses','Menunggu Pembayaran','Rawat Inap','Selesai')", [$dokterId]);
$rawatInap = hitung($db, "SELECT COUNT(*) FROM rawat_inap ri JOIN rekam_medis rm ON rm.id_pendaftaran = ri.id_pendaftaran WHERE rm.kode_dokter = ? AND ri.status_rawat_inap = 'Dirawat'", [$dokterId]);
$resepHariIni = hitung($db, "SELECT COUNT(*) FROM resep r WHERE r.kode_dokter = ? AND r.tanggal_resep = CURDATE() AND r.status_resep NOT IN ('Draft','Dibatalkan')", [$dokterId]);

$stmt = $db->prepare("SELECT pd.id_pendaftaran AS id, pd.no_antrean, p.no_rm, p.nama_pasien AS nama, p.jenis_kelamin, p.tanggal_lahir, pl.nama_terapi AS nama_pelayanan, pd.status_pendaftaran AS status_pelayanan
    FROM pendaftaran pd JOIN pasien p ON p.no_rm=pd.no_rm JOIN pelayanan pl ON pl.id_pelayanan=pd.id_pelayanan
    LEFT JOIN rekam_medis rm ON rm.id_pendaftaran = pd.id_pendaftaran
    WHERE pd.tanggal_daftar = CURDATE() AND (
        (pd.status_pendaftaran = 'Menunggu Dokter' AND (pd.kode_dokter = ? OR (pd.kode_dokter IS NULL AND EXISTS (SELECT 1 FROM dokter_pelayanan dp WHERE dp.id_terapi = pd.id_pelayanan AND dp.kode_dokter = ?))))
        OR (pd.status_pendaftaran = 'Sedang Diperiksa' AND rm.kode_dokter = ?))
    ORDER BY pd.no_antrean ASC");
$stmt->execute([$dokterId, $dokterId, $dokterId]);
$antrean = $stmt->fetchAll();

$pageTitle = 'Dashboard Dokter';
$activeMenu = 'dashboard';
