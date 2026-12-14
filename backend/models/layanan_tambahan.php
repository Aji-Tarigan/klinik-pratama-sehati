<?php
/**
 * Model layanan_tambahan & tindakan pada tagihan.
 */

/** Semua layanan tambahan: [id, nama, tarif]. */
function daftarLayananTambahan()
{
    return getDB()->query("SELECT id_layanan_tambahan AS id, nama_layanan AS nama, tarif FROM layanan_tambahan ORDER BY nama_layanan")->fetchAll();
}

/** Id layanan tambahan yang sudah dikonfirmasi untuk satu pendaftaran. */
function tindakanTerpilihIds($pendaftaranId)
{
    $s = getDB()->prepare("SELECT d.id_layanan_tambahan FROM detil_tagihan d JOIN tagihan t ON t.id_tagihan = d.id_tagihan
                           WHERE t.id_pendaftaran = ? AND d.id_layanan_tambahan IS NOT NULL");
    $s->execute([(int)$pendaftaranId]);
    return array_map('intval', $s->fetchAll(PDO::FETCH_COLUMN));
}

/** Tindakan terkonfirmasi satu pendaftaran: [nama_snapshot, tarif_snapshot]. */
function tindakanTerkonfirmasi($pendaftaranId)
{
    $s = getDB()->prepare("SELECT d.deskripsi AS nama_snapshot, d.harga_satuan AS tarif_snapshot
                           FROM detil_tagihan d JOIN tagihan t ON t.id_tagihan = d.id_tagihan
                           WHERE t.id_pendaftaran = ? AND d.id_layanan_tambahan IS NOT NULL ORDER BY d.deskripsi");
    $s->execute([(int)$pendaftaranId]);
    return $s->fetchAll();
}
