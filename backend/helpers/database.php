<?php
/**
 * Pembantu umum yang terkait database: percobaan ulang kunci unik, format waktu.
 */

/**
 * Jalankan $fn(int $percobaan) hingga $maks kali selama gagal karena kunci unik (SQLSTATE 23000).
 * Dipakai untuk nomor berurutan (No RM, antrean) tanpa tabel counter. Galat lain dilempar ulang.
 */
function simpanDenganRetry(callable $fn, $maks = 5)
{
    for ($i = 1; $i <= $maks; $i++) {
        try {
            return $fn($i);
        } catch (PDOException $e) {
            if ($e->getCode() !== '23000' || $i === $maks) throw $e;
        }
    }
}

/** Waktu sekarang menurut server database (Y-m-d H:i:s). */
function waktuDb()
{
    return (string)getDB()->query("SELECT DATE_FORMAT(NOW(), '%Y-%m-%d %H:%i:%s')")->fetchColumn();
}
