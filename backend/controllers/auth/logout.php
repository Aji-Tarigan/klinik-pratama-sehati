<?php
// Logout mengubah state sesi, jadi hanya lewat POST + CSRF.
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect(!empty($_SESSION['user_id']) ? dashboardPath($_SESSION['role'] ?? 'admin') : 'auth/login.php');
}
verifyCsrf();

if (!empty($_SESSION['user_id'])) {
    auditLog('Logout', null, 'karyawan', $_SESSION['user_id']);
}
$_SESSION = [];
if (ini_get('session.use_cookies')) {
    $p = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
}
session_destroy();
redirect('auth/login.php');
