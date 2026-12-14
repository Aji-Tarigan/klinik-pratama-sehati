<?php
/**
 * Bootstrap: dipanggil oleh public/index.php (front controller) pada setiap permintaan.
 * Urutan: konfigurasi -> helpers -> models -> services -> middleware -> router -> komponen tampilan -> session.
 */
if (!defined('BASE_PATH')) define('BASE_PATH', dirname(__DIR__));

require_once BASE_PATH . '/backend/config/env.php';
loadEnv(BASE_PATH . '/.env');
require_once BASE_PATH . '/backend/config/app.php';
require_once BASE_PATH . '/backend/config/database.php';

foreach (['helpers', 'models', 'services'] as $dir) {
    $files = glob(BASE_PATH . "/backend/$dir/*.php");
    sort($files);
    foreach ($files as $f) require_once $f;
}
require_once BASE_PATH . '/backend/middleware/session.php';
require_once BASE_PATH . '/backend/routes/router.php';

// Pembangun HTML (komponen tampilan) tersedia bagi controller maupun view
foreach (['ui', 'rme_timeline', 'laporan_filter'] as $c) require_once BASE_PATH . "/frontend/components/$c.php";

startSecureSession();
