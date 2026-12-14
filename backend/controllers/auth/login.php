<?php
if (!empty($_SESSION['user_id'])) {
    redirect(dashboardPath($_SESSION['role'] ?? 'admin'));
}

$error = '';
if (!empty($_GET['nonaktif'])) {
    $error = 'Akun Anda telah dinonaktifkan. Silakan hubungi administrator.';
} elseif (!empty($_GET['denied'])) {
    $error = 'Anda tidak memiliki akses ke halaman tersebut.';
} elseif (!empty($_SESSION['login_error'])) {
    $error = $_SESSION['login_error'];
    unset($_SESSION['login_error']);
}
