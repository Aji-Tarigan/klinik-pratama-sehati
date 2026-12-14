<?php
/**
 * Model karyawan (akun login menyatu di sini) & kode berurutan.
 */

/** Kode berurutan berawalan $prefix (mis. K001, OB003) dari nilai tertinggi pada kolom $column. */
function generateKode($prefix, $table, $column)
{
    $db = getDB();
    $stmt = $db->prepare("SELECT MAX(CAST(SUBSTRING($column, ?) AS UNSIGNED)) FROM $table WHERE $column LIKE ?");
    $stmt->execute([strlen($prefix) + 1, $prefix . '%']);
    return $prefix . str_pad((int)$stmt->fetchColumn() + 1, 3, '0', STR_PAD_LEFT);
}



/** Karyawan aktif yang belum punya akun login (username kosong), atau karyawan $exceptKaryawanId (kode_karyawan). */
function karyawanUntukAkun($exceptKaryawanId = '')
{
    $db = getDB();
    $stmt = $db->prepare("
        SELECT kode_karyawan AS id, kode_karyawan, nama, jabatan
        FROM karyawan
        WHERE status_aktif = 'Aktif' AND (username IS NULL OR kode_karyawan = ?)
        ORDER BY jabatan, nama");
    $stmt->execute([(string)$exceptKaryawanId]);
    return $stmt->fetchAll();
}

/** kode_karyawan admin aktif pertama (cadangan bila tagihan dibuat tanpa sesi login). */
function idAdminCadangan(PDO $db)
{
    return (string)$db->query("SELECT kode_karyawan FROM karyawan WHERE jabatan = 'Admin' AND status_aktif = 'Aktif' ORDER BY LENGTH(kode_karyawan), kode_karyawan LIMIT 1")->fetchColumn();
}
