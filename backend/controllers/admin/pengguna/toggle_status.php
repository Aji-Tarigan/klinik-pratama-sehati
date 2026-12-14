<?php
requirePost('admin/pengguna/index.php');
verifyCsrf();

$db = getDB();
$id = bersihKode($_POST['id'] ?? '');

if (strcasecmp($id, (string)$_SESSION['user_id']) === 0) {
    flash('danger', 'Anda tidak dapat menonaktifkan akun Anda sendiri.');
    redirect('admin/pengguna/index.php');
}

$stmt = $db->prepare("SELECT kode_karyawan AS id, nama, username, jabatan, status_aktif FROM karyawan WHERE kode_karyawan = ? AND username IS NOT NULL");
$stmt->execute([$id]);
$u = $stmt->fetch();
if (!$u) { flash('danger', 'Pengguna tidak ditemukan.'); redirect('admin/pengguna/index.php'); }

$statusBaru = $u['status_aktif'] === 'Aktif' ? 'Nonaktif' : 'Aktif';

// Jangan sampai sistem tidak punya admin aktif sama sekali
if ($statusBaru === 'Nonaktif' && $u['jabatan'] === 'Admin') {
    $sisa = $db->prepare("SELECT COUNT(*) FROM karyawan WHERE jabatan = 'Admin' AND status_aktif = 'Aktif' AND username IS NOT NULL AND kode_karyawan <> ?");
    $sisa->execute([$id]);
    if ((int)$sisa->fetchColumn() === 0) {
        flash('danger', 'Tidak dapat menonaktifkan admin aktif terakhir.');
        redirect('admin/pengguna/index.php');
    }
}

$db->prepare("UPDATE karyawan SET status_aktif = ? WHERE kode_karyawan = ?")->execute([$statusBaru, $id]);
auditLog('Ubah status pengguna menjadi ' . $statusBaru, $u['username'], 'karyawan', $id);
flash('success', "Status pengguna {$u['nama']} diubah menjadi " . strtolower($statusBaru) . ".");
redirect('admin/pengguna/index.php');
