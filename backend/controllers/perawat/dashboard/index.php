<?php
jalankanPengecekanNotifikasi();

$db = getDB();
$hitung = function ($status) use ($db) {
    $stmt = $db->prepare("SELECT COUNT(*) FROM pendaftaran WHERE tanggal_daftar = CURDATE() AND status_pendaftaran = ?");
    $stmt->execute([$status]);
    return (int)$stmt->fetchColumn();
};
$menunggu = $hitung('Menunggu Pengkajian');
$sedangDikaji = $hitung('Sedang Dikaji');
$menungguDokter = $hitung('Menunggu Dokter');
$selesaiDikaji = (int)$db->query("SELECT COUNT(*) FROM pengkajian pg JOIN pendaftaran pd ON pd.id_pendaftaran = pg.id_pendaftaran
    WHERE pd.tanggal_daftar = CURDATE() AND pd.status_pendaftaran NOT IN ('Menunggu Pengkajian','Sedang Dikaji','Dibatalkan')")->fetchColumn();

$antrean = $db->query("SELECT pd.no_antrean, p.no_rm, p.nama_pasien AS nama, pl.nama_terapi AS nama_pelayanan,
           COALESCE((SELECT kc.nama FROM karyawan kc WHERE kc.kode_karyawan = pd.kode_dokter),
           (SELECT GROUP_CONCAT(k.nama ORDER BY k.nama SEPARATOR ', ') FROM dokter_pelayanan dp JOIN dokter dk ON dk.kode_karyawan = dp.kode_dokter
             JOIN karyawan k ON k.kode_karyawan = dk.kode_karyawan WHERE dp.id_terapi = pd.id_pelayanan AND k.status_aktif = 'Aktif')) AS dokter,
           pd.status_pendaftaran AS status_pelayanan
    FROM pendaftaran pd JOIN pasien p ON p.no_rm=pd.no_rm JOIN pelayanan pl ON pl.id_pelayanan=pd.id_pelayanan
    WHERE pd.tanggal_daftar = CURDATE() AND pd.status_pendaftaran IN ('Menunggu Pengkajian','Sedang Dikaji')
    ORDER BY pd.no_antrean ASC")->fetchAll();

$pageTitle = 'Dashboard Pengkajian';
$activeMenu = 'dashboard';
