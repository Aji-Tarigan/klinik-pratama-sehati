<?php
// Mengubah status = mengubah data, jadi hanya lewat POST + CSRF.
requirePost('admin/karyawan/index.php');
verifyCsrf();

$db = getDB();
$id = bersihKode($_POST['id'] ?? '');
$stmt = $db->prepare("SELECT kode_karyawan, nama, status_aktif FROM karyawan WHERE kode_karyawan = ?");
$stmt->execute([$id]);
$row = $stmt->fetch();
if (!$row) { flash('danger', 'Data karyawan tidak ditemukan.'); redirect('admin/karyawan/index.php'); }

$statusBaru = $row['status_aktif'] === 'Aktif' ? 'Nonaktif' : 'Aktif';
if ($statusBaru === 'Nonaktif' && strcasecmp($id, (string)$_SESSION['user_id']) === 0) {
    flash('danger', 'Anda tidak dapat menonaktifkan akun Anda sendiri.');
    redirect('admin/karyawan/index.php');
}
$stmt = $db->prepare("UPDATE karyawan SET status_aktif = ? WHERE kode_karyawan = ?");
$stmt->execute([$statusBaru, $id]);

auditLog('Ubah status karyawan menjadi ' . $statusBaru, $row['nama'], 'karyawan', $id);
flash('success', "Status karyawan {$row['nama']} diubah menjadi $statusBaru.");
redirect('admin/karyawan/index.php');
