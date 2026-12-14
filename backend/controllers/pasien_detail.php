<?php
/**
 * Pusat informasi pasien (tab). Tab yang tampil mengikuti role:
 *  admin   : Data, RME (baca saja), Pendaftaran, Resep, Rawat Inap, Pembayaran
 *  dokter  : Data, RME, Pendaftaran, Resep, Rawat Inap
 *  perawat : Data, Pendaftaran
 */

$role = $_SESSION['role'];
$tabsSemua = [
    'data'        => ['Data Pasien', 'bi-person-vcard', ['admin', 'dokter', 'perawat']],
    'rme'         => ['RME', 'bi-file-medical', ['admin', 'dokter']],
    'pendaftaran' => ['Pendaftaran', 'bi-clipboard-plus', ['admin', 'dokter', 'perawat']],
    'resep'       => ['Resep', 'bi-prescription2', ['admin', 'dokter']],
    'rawat_inap'  => ['Rawat Inap', 'bi-hospital', ['admin', 'dokter']],
    'pembayaran'  => ['Pembayaran', 'bi-cash-coin', ['admin']],
];
$tabs = array_filter($tabsSemua, fn($t) => in_array($role, $t[2], true));

$db = getDB();
$id = bersihKode($_GET['id'] ?? '');
$stmt = $db->prepare("SELECT no_rm AS id, no_rm, nik, nama_pasien AS nama, tanggal_lahir, jenis_kelamin, alamat, no_hp AS no_telepon FROM pasien WHERE no_rm = ?");
$stmt->execute([$id]);
$pasien = $stmt->fetch();
if (!$pasien) {
    flash('danger', 'Data pasien tidak ditemukan.');
    redirect($role === 'dokter' ? 'dokter/pasien/index.php' : ($role === 'admin' ? 'admin/pasien/index.php' : dashboardPath($role)));
}

$tab = $_GET['tab'] ?? 'data';
if (!isset($tabs[$tab])) {
    if (isset($tabsSemua[$tab])) {
        auditLog('Akses tab pasien ditolak: ' . $tab, null, 'pasien', $id);
        http_response_code(403);
        require BASE_PATH . '/frontend/layouts/akses_ditolak.php';
        exit;
    }
    $tab = 'data';
}

$dari = $_GET['dari'] ?? '';
$sampai = $_GET['sampai'] ?? '';
if ($dari !== '' && !DateTime::createFromFormat('Y-m-d', $dari)) $dari = '';
if ($sampai !== '' && !DateTime::createFromFormat('Y-m-d', $sampai)) $sampai = '';

$data = [];
switch ($tab) {
    case 'rme':
        $data['rme'] = ambilRiwayatRme($id, $dari ?: null, $sampai ?: null);
        auditLog('Membuka riwayat RME pasien', $pasien['no_rm'], 'pasien', $id);
        break;
    case 'pendaftaran':
        $stmt = $db->prepare("SELECT pd.id_pendaftaran AS id, pd.tanggal_daftar AS tanggal, pd.no_antrean, pd.jenis_penjamin, pd.status_pendaftaran AS status_pelayanan, pl.nama_terapi AS nama_pelayanan, k.nama AS dokter
            FROM pendaftaran pd JOIN pelayanan pl ON pl.id_pelayanan = pd.id_pelayanan
            LEFT JOIN rekam_medis rm ON rm.id_pendaftaran = pd.id_pendaftaran LEFT JOIN dokter dk ON dk.kode_karyawan = rm.kode_dokter LEFT JOIN karyawan k ON k.kode_karyawan = dk.kode_karyawan
            WHERE pd.no_rm = ? ORDER BY pd.tanggal_daftar DESC, pd.id_pendaftaran DESC");
        $stmt->execute([$id]);
        $data['pendaftaran'] = $stmt->fetchAll();
        break;
    case 'resep':
        $stmt = $db->prepare("SELECT r.id_resep AS id, r.tanggal_resep AS tanggal, r.status_resep AS status,
              (SELECT GROUP_CONCAT(CONCAT(o.nama_obat, ' ', rd.jumlah, ' ', COALESCE(o.satuan, ''), IF(rd.aturan_pakai IS NULL OR rd.aturan_pakai='', '', CONCAT(' (', rd.aturan_pakai, ')'))) SEPARATOR '; ')
                 FROM detail_resep rd JOIN obat o ON o.kode_obat = rd.kode_obat WHERE rd.id_resep = r.id_resep) AS obat
            FROM resep r JOIN rekam_medis rm ON rm.id_rme = r.id_rme JOIN pendaftaran pd ON pd.id_pendaftaran = rm.id_pendaftaran
            WHERE pd.no_rm = ? AND r.status_resep <> 'Draft' ORDER BY r.tanggal_resep DESC, r.id_resep DESC");
        $stmt->execute([$id]);
        $data['resep'] = $stmt->fetchAll();
        break;
    case 'rawat_inap':
        $stmt = $db->prepare("SELECT ri.id_rawat_inap AS id, CONCAT(km.nomor_kamar, ' - ', km.nama_ruangan) AS kamar, ri.tanggal_masuk, ri.tanggal_keluar, pd.tanggal_daftar AS tgl_daftar
            FROM rawat_inap ri JOIN kamar km ON km.nomor_kamar = ri.nomor_kamar JOIN pendaftaran pd ON pd.id_pendaftaran = ri.id_pendaftaran
            WHERE pd.no_rm = ? ORDER BY ri.tanggal_masuk DESC, ri.id_rawat_inap DESC");
        $stmt->execute([$id]);
        $data['rawat_inap'] = $stmt->fetchAll();
        break;
    case 'pembayaran':
        $stmt = $db->prepare("SELECT " . SQL_TAGIHAN_KOLOM . ", pd.tanggal_daftar AS tgl_kunjungan
            FROM " . SQL_TAGIHAN_FROM . " JOIN pendaftaran pd ON pd.id_pendaftaran = t.id_pendaftaran
            WHERE pd.no_rm = ? AND t.status_tagihan <> 'Draft' ORDER BY t.id_tagihan DESC");
        $stmt->execute([$id]);
        $data['pembayaran'] = $stmt->fetchAll();
        break;
}

$pageTitle = 'Detail Pasien';
$activeMenu = $role === 'admin' ? 'pasien' : ($role === 'dokter' ? 'pasien' : 'dashboard');
