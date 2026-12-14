<?php
/**
 * Middleware otorisasi role. Dijalankan front controller bila rute punya daftar 'roles'
 * (variabel $requiredRole diisi dari routes/web.php), atau panggil requireRole(...) langsung.
 */
function requireRole($roles)
{
    $roles = (array)$roles;
    if (empty($_SESSION['role']) || !in_array($_SESSION['role'], $roles, true)) {
        auditLog('Akses ditolak ke halaman role lain', null, null, null);
        http_response_code(403);
        require BASE_PATH . '/frontend/layouts/akses_ditolak.php';
        exit;
    }
}

if (!empty($requiredRole)) {
    requireRole($requiredRole);
}
