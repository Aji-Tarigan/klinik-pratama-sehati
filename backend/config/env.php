<?php
/**
 * Pemuat berkas .env sederhana (KEY=VALUE, baris # = komentar, nilai boleh diberi kutip).
 * Variabel lingkungan yang sudah diset oleh server/OS TIDAK ditimpa oleh isi .env.
 */
function loadEnv($file)
{
    if (!is_file($file) || !is_readable($file)) return;
    foreach (file($file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
        $line = trim($line);
        if ($line === '' || $line[0] === '#' || strpos($line, '=') === false) continue;
        [$k, $v] = array_map('trim', explode('=', $line, 2));
        if (strlen($v) >= 2 && ($v[0] === '"' || $v[0] === "'") && substr($v, -1) === $v[0]) $v = substr($v, 1, -1);
        if (getenv($k) === false) { putenv("$k=$v"); $_ENV[$k] = $v; }
    }
}

/** Ambil nilai konfigurasi dari lingkungan, dengan nilai bawaan. */
function env($key, $default = null)
{
    $v = getenv($key);
    return $v === false ? $default : $v;
}
