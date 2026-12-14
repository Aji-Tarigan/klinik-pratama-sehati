<?php
/**
 * Model resep & detail_resep.
 */

function selesaikanResepPendaftaran($pendaftaranId)
{
    $db = getDB();
    $stmt = $db->prepare("
        UPDATE resep r
        JOIN rekam_medis rm ON rm.id_rme = r.id_rme
        SET r.status_resep = 'Selesai'
        WHERE rm.id_pendaftaran = ? AND r.status_resep = 'Diproses'
    ");
    $stmt->execute([$pendaftaranId]);
}

/** Baris resep dengan kolom bernama lama (obat_id, jumlah, aturan_pakai, dosis, durasi, nama_obat, satuan). */
function ambilItemResep(PDO $db, $resepId)
{
    $stmt = $db->prepare("SELECT dr.id_detail_resep AS id, dr.id_resep AS resep_id, dr.kode_obat AS obat_id, dr.jumlah, dr.aturan_pakai, dr.dosis, dr.durasi,
                                 o.nama_obat, o.nama_obat AS nama_obat_snapshot, o.satuan
                          FROM detail_resep dr JOIN obat o ON o.kode_obat = dr.kode_obat WHERE dr.id_resep = ? ORDER BY dr.kode_obat");
    $stmt->execute([$resepId]);
    return $stmt->fetchAll();
}

/** pendaftaran terkait resep. */
function pendaftaranDariResep(PDO $db, $rmeId)
{
    $stmt = $db->prepare("SELECT id_pendaftaran FROM rekam_medis WHERE id_rme = ?");
    $stmt->execute([$rmeId]);
    return (int)$stmt->fetchColumn();
}
