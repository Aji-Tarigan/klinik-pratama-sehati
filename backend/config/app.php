<?php
/**
 * Konfigurasi aplikasi (nilai dibaca dari .env; lihat .env.example).
 * PENTING saat deploy: ubah APP_URL ke domain production (HTTPS) dan APP_DEBUG=false.
 */
define('APP_NAME', env('APP_NAME', 'Klinik Pratama Sehati'));
define('BASE_URL', rtrim(env('APP_URL', 'http://localhost/klinik-pratama-sehati/'), '/') . '/');
define('ASSET_URL', BASE_URL . 'assets/');
define('APP_DEBUG', in_array(strtolower((string)env('APP_DEBUG', 'false')), ['1', 'true', 'yes', 'on'], true));

date_default_timezone_set(env('APP_TIMEZONE', 'Asia/Jakarta'));
error_reporting(E_ALL);
// Galat tidak ditampilkan ke pengguna; dicatat ke storage/logs/app.log (tampilkan hanya saat APP_DEBUG=true).
ini_set('display_errors', APP_DEBUG ? '1' : '0');
ini_set('log_errors', '1');
$logDir = BASE_PATH . '/storage/logs';
if (is_dir($logDir) && is_writable($logDir)) ini_set('error_log', $logDir . '/app.log');
