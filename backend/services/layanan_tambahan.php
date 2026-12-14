<?php
/**
 * Layanan tindakan dokter -> baris detil_tagihan.
 */

/**
 * Simpan tindakan yang dikonfirmasi dokter untuk satu pendaftaran (mengganti set sebelumnya).
 * Tarif dikunci (snapshot) saat tindakan pertama dipilih agar tidak berubah diam-diam.
 * Dipanggil di dalam transaksi. Mengembalikan galat atau null.
 */
function simpanTindakanDokter(PDO $db, $pendaftaranId, array $ids, $karyawanId)
{
    $ids = array_values(array_unique(array_filter(array_map('intval', $ids), fn($v) => $v > 0)));
    $tagihanId = pastikanTagihan($db, $pendaftaranId, $karyawanId);
    $kunci = $db->prepare("SELECT id_tagihan, status_tagihan FROM tagihan WHERE id_tagihan = ? FOR UPDATE");
    $kunci->execute([$tagihanId]);
    if ($kunci->fetch()['status_tagihan'] === 'Lunas') return 'Tagihan pasien ini sudah lunas; tindakan tidak dapat diubah.';

    $lama = $db->prepare("SELECT id_detail_tagihan, id_layanan_tambahan FROM detil_tagihan WHERE id_tagihan = ? AND id_layanan_tambahan IS NOT NULL");
    $lama->execute([$tagihanId]);
    $ada = [];
    foreach ($lama->fetchAll() as $r) $ada[(int)$r['id_layanan_tambahan']] = (int)$r['id_detail_tagihan'];

    $sel = $db->prepare("SELECT nama_layanan, tarif FROM layanan_tambahan WHERE id_layanan_tambahan = ?");
    $nama = [];
    foreach ($ids as $id) {
        $sel->execute([$id]);
        $l = $sel->fetch();
        if (!$l) return 'Tindakan yang dipilih tidak ditemukan.';
        $nama[] = $l['nama_layanan'];
        if (!isset($ada[$id])) {
            $db->prepare("INSERT INTO detil_tagihan (id_tagihan, id_layanan_tambahan, deskripsi, jumlah, harga_satuan, subtotal, keterangan) VALUES (?,?,?,?,?,?,?)")
               ->execute([$tagihanId, $id, $l['nama_layanan'], 1, $l['tarif'], $l['tarif'], 'Tindakan']);
        }
    }
    foreach ($ada as $lid => $detailId) {
        if (!in_array($lid, $ids, true)) $db->prepare("DELETE FROM detil_tagihan WHERE id_detail_tagihan = ?")->execute([$detailId]);
    }
    hitungUlangTotalTagihan($db, $tagihanId);
    return null;
}
