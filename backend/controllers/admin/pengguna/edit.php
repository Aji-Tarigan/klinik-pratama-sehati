<?php
$db = getDB();
$id = bersihKode($_GET['id'] ?? '');
$stmt = $db->prepare("SELECT kode_karyawan AS id, nama, username, jabatan, LOWER(jabatan) AS role, status_aktif FROM karyawan WHERE kode_karyawan = ? AND username IS NOT NULL");
$stmt->execute([$id]);
$u = $stmt->fetch();
if (!$u) { flash('danger', 'Pengguna tidak ditemukan.'); redirect('admin/pengguna/index.php'); }

$errors = [];
$data = $u;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();
    $newPassword = $_POST['password'] ?? '';
    if ($newPassword !== '' && strlen($newPassword) < 6) $errors['password'] = 'Password baru minimal 6 karakter.';
    if (strlen($newPassword) > 72) $errors['password'] = 'Password baru maksimal 72 karakter.';

    if (empty($errors)) {
        if ($newPassword !== '') {
            $db->prepare("UPDATE karyawan SET password_hash = ? WHERE kode_karyawan = ?")->execute([password_hash($newPassword, PASSWORD_DEFAULT), $id]);
            auditLog('Reset password pengguna', 'username: ' . $u['username'], 'karyawan', $id);
            flash('success', 'Password pengguna berhasil diperbarui.');
        } else {
            flash('info', 'Tidak ada perubahan. Nama dan jabatan diubah di menu Data Karyawan.');
        }
        redirect('admin/pengguna/index.php');
    }
}

$pageTitle = 'Edit Pengguna';
$activeMenu = 'pengguna';
