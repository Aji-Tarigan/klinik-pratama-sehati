<?php
/**
 * Front controller: SATU-SATUNYA pintu masuk aplikasi (document root = folder public/).
 * Alur: bootstrap -> resolve rute -> middleware (auth, role) -> controller (logika) -> view (HTML).
 */
define('BASE_PATH', dirname(__DIR__));

// Server bawaan PHP (php -S): biarkan berkas statis (css/js/gambar) dilayani langsung
if (PHP_SAPI === 'cli-server') {
    $file = __DIR__ . rawurldecode((string)parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH));
    if (is_file($file) && basename($file) !== 'index.php') return false;
}

require BASE_PATH . '/backend/bootstrap.php';

$resolved = resolveRoute(requestPath());
if ($resolved === null) {
    http_response_code(404);
    require BASE_PATH . '/frontend/layouts/404.php';
    exit;
}
[$routeName, $route] = $resolved;
define('ROUTE_NAME', $routeName);

if (isset($route['redirect'])) {
    if (!empty($route['auth'])) require BASE_PATH . '/backend/middleware/auth.php';
    redirect($route['redirect']);
}

// Middleware (dijalankan di cakupan global agar $currentUser tersedia bagi controller & view)
$requiredRole = $route['roles'] ?? null;
if (!empty($route['auth'])) {
    require BASE_PATH . '/backend/middleware/auth.php';
    require BASE_PATH . '/backend/middleware/role.php';
}

require BASE_PATH . '/backend/controllers/' . $route['controller'] . '.php';
if (!empty($route['view'])) {
    require BASE_PATH . '/frontend/views/' . $route['view'] . '.php';
}
