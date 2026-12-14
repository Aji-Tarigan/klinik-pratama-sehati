<?php
/**
 * Model pendaftaran.
 */

/** Nomor antrean harian berurutan (A001, A002, ...). UNIQUE (tanggal_daftar, no_antrean) menjaga dari ganda. */
function nomorAntreanBaru($tanggal)
{
    $stmt = getDB()->prepare("SELECT COALESCE(MAX(CAST(SUBSTRING(no_antrean, 2) AS UNSIGNED)), 0) FROM pendaftaran WHERE tanggal_daftar = ?");
    $stmt->execute([$tanggal]);
    return 'A' . str_pad((int)$stmt->fetchColumn() + 1, 3, '0', STR_PAD_LEFT);
}
