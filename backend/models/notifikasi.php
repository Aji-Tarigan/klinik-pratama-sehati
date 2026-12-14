<?php
/**
 * Model notifikasi.
 */

function buatNotifikasi($karyawanId, $judul, $pesan)
{
    $db = getDB();
    $stmt = $db->prepare("INSERT INTO notifikasi (kode_karyawan, judul, pesan, status_baca, created_at) VALUES (?,?,?,'Belum Dibaca', NOW())");
    $stmt->execute([$karyawanId, $judul, $pesan]);
}

/**
 * Kirim notifikasi ke seluruh karyawan aktif ber-akun dengan role tertentu (atau semua).
 * Role = jabatan huruf kecil (admin, dokter, perawat, apoteker, pemilik).
 */
function broadcastNotifikasi($judul, $pesan, $role = null)
{
    $db = getDB();
    $sql = "SELECT kode_karyawan FROM karyawan WHERE status_aktif = 'Aktif' AND username IS NOT NULL";
    $params = [];
    if ($role) {
        $roles = array_values((array)$role);
        $sql .= ' AND LOWER(jabatan) IN (' . implode(',', array_fill(0, count($roles), '?')) . ')';
        $params = $roles;
    }
    $stmt = $db->prepare($sql);
    $stmt->execute($params);
    foreach ($stmt->fetchAll(PDO::FETCH_COLUMN) as $id) {
        buatNotifikasi($id, $judul, $pesan);
    }
}

/** Notifikasi terbaru milik karyawan (untuk dropdown di header). */
function notifikasiTerbaru($karyawanId, $limit = 5)
{
    $stmt = getDB()->prepare("SELECT id_notifikasi AS id, judul, pesan, status_baca, created_at FROM notifikasi WHERE kode_karyawan = ? ORDER BY created_at DESC, id_notifikasi DESC LIMIT " . (int)$limit);
    $stmt->execute([$karyawanId]);
    return $stmt->fetchAll();
}

function jumlahNotifikasiBelumDibaca($karyawanId)
{
    $db = getDB();
    $stmt = $db->prepare("SELECT COUNT(*) FROM notifikasi WHERE kode_karyawan = ? AND status_baca = 'Belum Dibaca'");
    $stmt->execute([$karyawanId]);
    return (int)$stmt->fetchColumn();
}
