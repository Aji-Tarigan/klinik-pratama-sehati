<?php
/**
 * Middleware autentikasi (dijalankan front controller untuk rute dengan 'auth' => true).
 * Memastikan user sudah login, akun karyawan masih aktif, dan password bawaan sudah diganti.
 * Menyediakan $currentUser (dan memperbarui data sesi) untuk controller & view.
 */
if (empty($_SESSION['user_id'])) {
    redirect('auth/login.php');
}

// Cek setiap request: akun bisa dinonaktifkan admin saat sedang login.
// Akun login berada di tabel karyawan (username + password_hash).
$db = getDB();
$stmt = $db->prepare("
    SELECT k.kode_karyawan AS id, k.nama, k.username, k.jabatan, k.status_aktif, k.password_hash,
           d.kode_karyawan AS kode_dokter
    FROM karyawan k
    LEFT JOIN dokter d ON d.kode_karyawan = k.kode_karyawan
    WHERE k.kode_karyawan = ?
");
$stmt->execute([$_SESSION['user_id']]);
$currentUser = $stmt->fetch();

if (!$currentUser || $currentUser['status_aktif'] !== 'Aktif' || empty($currentUser['username'])) {
    session_unset();
    session_destroy();
    redirect('auth/login.php?nonaktif=1');
}

$currentUser['role'] = roleDariJabatan($currentUser['jabatan']);
$currentUser['status'] = 'aktif';
$currentUser['wajib_ganti_password'] = masihPasswordBawaan($currentUser['password_hash']) ? 1 : 0;
$_SESSION['nama'] = $currentUser['nama'];
$_SESSION['username'] = $currentUser['username'];
$_SESSION['role'] = $currentUser['role'];
$_SESSION['karyawan_id'] = (string)$currentUser['id'];
$_SESSION['dokter_id'] = $currentUser['kode_dokter'] ? (string)$currentUser['kode_dokter'] : '';

// Password bawaan wajib diganti sebelum memakai fitur lain
if ((int)$currentUser['wajib_ganti_password'] === 1 && !in_array(ROUTE_NAME, ['profile.php', 'auth/logout.php'], true)) {
    redirect('profile.php?wajib=1');
}
