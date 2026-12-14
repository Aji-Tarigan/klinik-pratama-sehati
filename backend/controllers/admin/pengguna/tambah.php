<?php
$errors = [];
$karyawanList = karyawanUntukAkun();   // karyawan aktif yang belum memiliki akun
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    $karyawanId = bersihKode($_POST['karyawan_id'] ?? '');

    $db = getDB();
    $stmt = $db->prepare("SELECT kode_karyawan, nama, jabatan, username FROM karyawan WHERE kode_karyawan = ? AND status_aktif = 'Aktif'");
    $stmt->execute([$karyawanId]);
    $kar = $stmt->fetch();
    if (!$kar) $errors['karyawan_id'] = 'Pilih karyawan aktif dari daftar.';
    elseif ($kar['username'] !== null) $errors['karyawan_id'] = 'Karyawan ini sudah memiliki akun.';
    tambahGalat($errors, 'username', v_username($username));
    if ($password === '') $errors['password'] = 'Password wajib diisi.';
    elseif (strlen($password) < 6) $errors['password'] = 'Password minimal 6 karakter.';
    elseif (strlen($password) > 72) $errors['password'] = 'Password maksimal 72 karakter.';

    if (empty($errors)) {
        $cek = $db->prepare("SELECT COUNT(*) FROM karyawan WHERE username = ?");
        $cek->execute([$username]);
        if ((int)$cek->fetchColumn() > 0) {
            $errors['username'] = 'Username sudah digunakan. Pilih username lain.';
        } else {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            // Password awal dibuat admin -> pengguna diminta mengganti saat login pertama bila memakai password bawaan sistem
            $db->prepare("UPDATE karyawan SET username = ?, password_hash = ? WHERE kode_karyawan = ? AND username IS NULL")->execute([$username, $hash, $karyawanId]);
            auditLog('Membuat akun pengguna', "username: $username, jabatan: {$kar['jabatan']}", 'karyawan', $karyawanId);
            flash('success', 'Pengguna berhasil ditambahkan.');
            redirect('admin/pengguna/index.php');
        }
    }
}

$pageTitle = 'Tambah Pengguna';
$activeMenu = 'pengguna';
