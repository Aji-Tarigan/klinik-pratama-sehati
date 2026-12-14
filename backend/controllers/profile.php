<?php
$db = getDB();
$errors = [];
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();
    $passwordLama = $_POST['password_lama'] ?? '';
    $passwordBaru = $_POST['password_baru'] ?? '';
    $passwordKonfirmasi = $_POST['password_konfirmasi'] ?? '';

    $stmtPw = $db->prepare("SELECT password_hash FROM karyawan WHERE kode_karyawan = ?");
    $stmtPw->execute([$_SESSION['user_id']]);
    $hashSaatIni = $stmtPw->fetchColumn();

    if (!$hashSaatIni || !password_verify($passwordLama, $hashSaatIni)) {
        $errors[] = 'Password lama tidak sesuai.';
    }
    if ($hashSaatIni && $passwordBaru !== '' && password_verify($passwordBaru, $hashSaatIni)) {
        $errors[] = 'Password baru tidak boleh sama dengan password lama.';
    }
    if (strlen($passwordBaru) < 6) {
        $errors[] = 'Password baru minimal 6 karakter.';
    }
    if ($passwordBaru !== $passwordKonfirmasi) {
        $errors[] = 'Konfirmasi password baru tidak cocok.';
    }

    if (empty($errors)) {
        $hash = password_hash($passwordBaru, PASSWORD_DEFAULT);
        $stmt = $db->prepare("UPDATE karyawan SET password_hash = ? WHERE kode_karyawan = ?");
        $stmt->execute([$hash, $_SESSION['user_id']]);
        session_regenerate_id(true);
        auditLog('Mengubah password sendiri', null, 'karyawan', $_SESSION['user_id']);
        flash('success', 'Password berhasil diubah. Silakan gunakan password baru pada login berikutnya.');
        redirect('profile.php');
    }
}

// Statistik ringan aktivitas login
$stmt = $db->prepare("SELECT COUNT(*) FROM login_logs WHERE kode_karyawan = ? AND status = 'berhasil'");
$stmt->execute([$_SESSION['user_id']]);
$totalLogin = (int)$stmt->fetchColumn();

$stmt = $db->prepare("SELECT tanggal, waktu FROM login_logs WHERE kode_karyawan = ? AND status = 'berhasil' ORDER BY tanggal DESC, waktu DESC LIMIT 1 OFFSET 1");
$stmt->execute([$_SESSION['user_id']]);
$loginSebelumnyaRow = $stmt->fetch();
$loginSebelumnya = $loginSebelumnyaRow ? $loginSebelumnyaRow['tanggal'] . ' ' . $loginSebelumnyaRow['waktu'] : null;

$pageTitle = 'Profile';
$activeMenu = '';
