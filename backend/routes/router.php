<?php
/**
 * Resolusi rute: mengubah URL permintaan menjadi entri di routes/web.php.
 * URL bergaya lama (admin/pasien/index.php) tetap berlaku; bentuk tanpa ekstensi
 * (admin/pasien/index, admin/pasien/) juga dikenali.
 */
function requestPath()
{
    $path = rawurldecode((string)parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH));
    $base = (string)parse_url(BASE_URL, PHP_URL_PATH);          // mis. /klinik-pratama-sehati/
    if ($base !== '' && $base !== '/' && strpos($path, $base) === 0) $path = substr($path, strlen($base));
    $path = ltrim($path, '/');
    if (strpos($path, 'public/') === 0) $path = substr($path, 7);   // akses langsung ke folder public
    return $path;
}

/** Mengembalikan [namaRute, definisi] atau null bila tidak ada. */
function resolveRoute($path)
{
    static $routes = null;
    if ($routes === null) $routes = require BASE_PATH . '/backend/routes/web.php';
    $path = ltrim($path, '/');
    if (strpos($path, '..') !== false) return null;
    $cands = [$path];
    if ($path === '') $cands = ['index.php'];
    else {
        if (substr($path, -1) === '/') $cands[] = $path . 'index.php';
        if (substr($path, -4) !== '.php') { $cands[] = $path . '.php'; $cands[] = $path . '/index.php'; }
    }
    foreach ($cands as $c) if (isset($routes[$c])) return [$c, $routes[$c]];
    return null;
}
