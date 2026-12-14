<?php
/**
 * Session aman: cookie HttpOnly + SameSite, strict mode, batas idle.
 * Gunakan startSecureSession() sebagai pengganti session_start().
 */
if (!defined('SESSION_IDLE_SECONDS')) {
    define('SESSION_IDLE_SECONDS', 1800); // 30 menit tanpa aktivitas
}

function startSecureSession()
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }
    $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
    $path = parse_url(BASE_URL, PHP_URL_PATH) ?: '/';

    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    session_name('KLINIKSESSID');
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => $path,
        'secure'   => $https,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();

    $now = time();
    if (!empty($_SESSION['user_id']) && isset($_SESSION['last_activity'])
        && ($now - (int)$_SESSION['last_activity']) > SESSION_IDLE_SECONDS) {
        session_unset();
        session_destroy();
        session_start();
        $_SESSION['login_error'] = 'Sesi berakhir karena tidak ada aktivitas. Silakan login kembali.';
    }
    $_SESSION['last_activity'] = $now;
}
