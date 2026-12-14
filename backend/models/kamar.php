<?php
/**
 * Model kamar (kapasitas & keterisian).
 */

/* ------------------------------------------------------------------
 * Kamar (kapasitas): terisi = jumlah rawat_inap berstatus Dirawat
 * ------------------------------------------------------------------ */

/** Semua kamar + jumlah terisi, sisa kapasitas, dan status (Tersedia / Penuh). */
function daftarKamar()
{
    return getDB()->query("
        SELECT k.nomor_kamar AS id, k.nomor_kamar, k.nama_ruangan, k.kapasitas, k.harga_per_hari, CONCAT(k.nomor_kamar, ' - ', k.nama_ruangan) AS nama,
               (SELECT COUNT(*) FROM rawat_inap ri WHERE ri.nomor_kamar = k.nomor_kamar AND ri.status_rawat_inap = 'Dirawat') AS terisi,
               (SELECT GROUP_CONCAT(CONCAT(p.nama_pasien, ' (', p.no_rm, ')') ORDER BY ri.id_rawat_inap SEPARATOR ', ')
                  FROM rawat_inap ri JOIN pendaftaran pd ON pd.id_pendaftaran = ri.id_pendaftaran JOIN pasien p ON p.no_rm = pd.no_rm
                 WHERE ri.nomor_kamar = k.nomor_kamar AND ri.status_rawat_inap = 'Dirawat') AS pasien
        FROM kamar k ORDER BY k.nomor_kamar")->fetchAll();
}

function statusKamar(array $k)
{
    return (int)$k['terisi'] >= (int)$k['kapasitas'] ? ['Penuh', 'danger'] : ((int)$k['terisi'] > 0 ? ['Terisi Sebagian', 'warning'] : ['Tersedia', 'success']);
}
