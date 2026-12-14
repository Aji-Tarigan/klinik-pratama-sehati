<?php
/**
 * Model mutasi_obat (riwayat stok).
 */

/**
 * Catat mutasi stok (tabel mutasi_obat). jumlah positif untuk Masuk/Keluar; Koreksi memakai selisih bertanda.
 * kode_apoteker = kode_karyawan yang sedang login.
 */
function catatStok(PDO $db, $obatId, $jenis, $jumlah, $keterangan)
{
    $stmt = $db->prepare("INSERT INTO mutasi_obat (kode_obat, kode_apoteker, tanggal_mutasi, jenis_mutasi, jumlah, keterangan) VALUES (?,?,NOW(),?,?,?)");
    $stmt->execute([$obatId, ($_SESSION['user_id'] ?? '') ?: idAdminCadangan($db), $jenis, $jumlah, $keterangan !== null ? mb_substr($keterangan, 0, 255) : null]);
}
