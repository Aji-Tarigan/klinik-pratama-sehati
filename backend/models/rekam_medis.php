<?php
/**
 * Model rekam_medis (riwayat).
 */

/**
 * Komponen RME bersama: pengambilan riwayat & tampilan timeline kronologis.
 * RME dianggap selesai (tampil sebagai riwayat) bila pendaftarannya sudah lewat status Sedang Diperiksa / Dibatalkan.
 */

/** Riwayat RME (selesai) satu pasien, terbaru dulu. Tanggal filter opsional (Y-m-d). */
function ambilRiwayatRme($pasienId, $dari = null, $sampai = null, $kecualiPendaftaranId = 0, $limit = 200)
{
    $db = getDB();
    $where = ["pd.no_rm = ?", "pd.status_pendaftaran NOT IN ('Sedang Diperiksa','Dibatalkan')", "pd.id_pendaftaran <> ?"];
    $params = [(string)$pasienId, (int)$kecualiPendaftaranId];
    if ($dari)   { $where[] = "pd.tanggal_daftar >= ?"; $params[] = $dari; }
    if ($sampai) { $where[] = "pd.tanggal_daftar <= ?"; $params[] = $sampai; }
    $limit = (int)$limit;

    $stmt = $db->prepare("
      SELECT rm.id_rme AS id, rm.keluhan_utama, rm.diagnosis, rm.diagnosis_banding, rm.riwayat_alergi, rm.rencana_terapi, rm.catatan,
             CONCAT_WS(', ', NULLIF(rm.tindakan, ''),
                (SELECT GROUP_CONCAT(dt.deskripsi SEPARATOR ', ') FROM tagihan tg JOIN detil_tagihan dt ON dt.id_tagihan = tg.id_tagihan
                  WHERE tg.id_pendaftaran = pd.id_pendaftaran AND dt.id_layanan_tambahan IS NOT NULL)) AS tindakan,
             pd.tanggal_daftar AS tanggal, pd.no_antrean, pl.nama_terapi AS nama_pelayanan, k.nama AS nama_dokter,
             pg.anamnesis, pg.pemeriksaan_fisik, pg.pemeriksaan_penunjang, pg.tekanan_darah, pg.suhu, pg.nadi, pg.frekuensi_napas, pg.spo2,
             pg.gcs_e, pg.gcs_v, pg.gcs_m, pg.skala_nyeri,
             (SELECT GROUP_CONCAT(CONCAT(o.nama_obat, ' ', rd.jumlah, ' ', COALESCE(o.satuan, '')) SEPARATOR ', ')
                FROM resep r JOIN detail_resep rd ON rd.id_resep = r.id_resep JOIN obat o ON o.kode_obat = rd.kode_obat
               WHERE r.id_rme = rm.id_rme AND r.status_resep NOT IN ('Dibatalkan','Draft')) AS obat
      FROM rekam_medis rm
      JOIN pendaftaran pd ON pd.id_pendaftaran = rm.id_pendaftaran
      JOIN pelayanan pl ON pl.id_pelayanan = pd.id_pelayanan
      LEFT JOIN dokter dk ON dk.kode_karyawan = rm.kode_dokter
      LEFT JOIN karyawan k ON k.kode_karyawan = dk.kode_karyawan
      LEFT JOIN pengkajian pg ON pg.id_pendaftaran = pd.id_pendaftaran
      WHERE " . implode(' AND ', $where) . "
      ORDER BY pd.tanggal_daftar DESC, rm.id_rme DESC
      LIMIT $limit");
    $stmt->execute($params);
    return $stmt->fetchAll();
}
