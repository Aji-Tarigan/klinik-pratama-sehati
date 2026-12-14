<?php
$db = getDB();
$q = trim($_GET['q'] ?? '');
$list = [];
if ($q !== '') {
    $like = "%$q%";
    $stmt = $db->prepare("SELECT p.no_rm AS id, p.no_rm, p.nama_pasien AS nama, p.nik, p.jenis_kelamin, p.tanggal_lahir,
        (SELECT MAX(pd.tanggal_daftar) FROM pendaftaran pd WHERE pd.no_rm = p.no_rm AND pd.status_pendaftaran <> 'Dibatalkan') AS kunjungan_terakhir
        FROM pasien p WHERE p.no_rm LIKE ? OR p.nik LIKE ? OR p.nama_pasien LIKE ?
        ORDER BY (p.no_rm = ?) DESC, p.nama_pasien LIMIT 30");
    $stmt->execute([$like, $like, $like, $q]);
    $list = $stmt->fetchAll();
}
$pageTitle = 'Cari Pasien';
$activeMenu = 'pasien';
