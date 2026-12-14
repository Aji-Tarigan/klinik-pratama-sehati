<?php
requirePost('apoteker/resep/index.php');
verifyCsrf();

$resepId = (int)($_POST['resep_id'] ?? 0);
$aksi = $_POST['aksi'] ?? '';
$apotekerId = (string)($_SESSION['karyawan_id'] ?? '');
if ($apotekerId === '') {
    flash('danger', 'Akun Anda belum terhubung ke data karyawan apoteker. Hubungi administrator.');
    redirect('apoteker/resep/index.php');
}

switch ($aksi) {
    case 'proses':   [$ok, $pesan] = prosesResep($resepId, $apotekerId); break;
    case 'serahkan': [$ok, $pesan] = serahkanResep($resepId, $apotekerId); break;
    case 'batal':    [$ok, $pesan] = batalkanResep($resepId, $_POST['alasan'] ?? ''); break;
    default:         [$ok, $pesan] = [false, 'Aksi tidak dikenal.'];
}
flash($ok ? 'success' : 'danger', $pesan);
redirect('apoteker/resep/detail.php?id=' . $resepId);
