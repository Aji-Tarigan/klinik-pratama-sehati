<?php
/**
 * Model rawat_inap & observasi_rawat_inap (pembacaan catatan; nama kolom disesuaikan dengan tampilan).
 */

/** Episode rawat inap + identitas pasien, kamar, dokter penanggung jawab (dokter pemeriksa RME). */
function ambilEpisode($riId)
{
    $s = getDB()->prepare("
        SELECT ri.id_rawat_inap AS id, ri.id_pendaftaran AS pendaftaran_id, ri.tanggal_masuk, ri.tanggal_keluar, ri.alasan_rawat_inap,
               ri.status_rawat_inap, ri.kondisi_keluar, ri.nomor_kamar,
               CONCAT(km.nomor_kamar, ' - ', km.nama_ruangan) AS kamar,
               pd.no_rm AS pasien_id, pd.tanggal_daftar AS tanggal_kunjungan, pd.status_pendaftaran AS status_pelayanan,
               p.no_rm, p.nama_pasien AS nama_pasien, p.tanggal_lahir, p.jenis_kelamin,
               dk.kode_karyawan AS dokter_pj_id, k.nama AS nama_dokter,
               DATEDIFF(COALESCE(ri.tanggal_keluar, CURDATE()), ri.tanggal_masuk) + 1 AS lama_rawat
        FROM rawat_inap ri
        JOIN kamar km ON km.nomor_kamar = ri.nomor_kamar
        JOIN pendaftaran pd ON pd.id_pendaftaran = ri.id_pendaftaran
        JOIN pasien p ON p.no_rm = pd.no_rm
        LEFT JOIN rekam_medis rm ON rm.id_pendaftaran = pd.id_pendaftaran
        LEFT JOIN dokter dk ON dk.kode_karyawan = rm.kode_dokter
        LEFT JOIN karyawan k ON k.kode_karyawan = dk.kode_karyawan
        WHERE ri.id_rawat_inap = ?");
    $s->execute([(int)$riId]);
    return $s->fetch() ?: null;
}

/** Kunci baris episode di dalam transaksi; null bila tidak ada atau sudah ditutup. */
function kunciEpisodeAktif(PDO $db, $riId)
{
    $s = $db->prepare("SELECT ri.id_rawat_inap AS id, ri.id_pendaftaran AS pendaftaran_id, ri.tanggal_masuk, pd.no_rm AS pasien_id,
                              dk.kode_karyawan AS dokter_pj_id
                       FROM rawat_inap ri JOIN pendaftaran pd ON pd.id_pendaftaran = ri.id_pendaftaran
                       LEFT JOIN rekam_medis rm ON rm.id_pendaftaran = pd.id_pendaftaran
                       LEFT JOIN dokter dk ON dk.kode_karyawan = rm.kode_dokter
                       WHERE ri.id_rawat_inap = ? AND ri.status_rawat_inap = 'Dirawat' FOR UPDATE");
    $s->execute([(int)$riId]);
    return $s->fetch() ?: null;
}

/** Evaluasi/keputusan dokter terbaru untuk episode, atau null. */
function keputusanTerakhir($riId)
{
    $r = ambilEvaluasi($riId, 1);
    return $r[0] ?? null;
}

/** Sidik jari perubahan data episode; dipakai browser untuk mengetahui ada catatan/instruksi baru. */
function tokenPembaruan($riId)
{
    $s = getDB()->prepare("SELECT CONCAT_WS('|',
        (SELECT COALESCE(MAX(id_observasi),0) FROM observasi_rawat_inap WHERE id_rawat_inap = :r),
        (SELECT COUNT(*) FROM observasi_rawat_inap WHERE id_rawat_inap = :r2),
        (SELECT CONCAT(COALESCE(SUM(status_catatan IN ('Aktif','Baru')),0),'-',COALESCE(SUM(status_catatan <> 'Menunggu'),0),'-',COALESCE(MAX(waktu_tindak),''))
           FROM observasi_rawat_inap WHERE id_rawat_inap = :r3),
        (SELECT COALESCE(tanggal_keluar,'') FROM rawat_inap WHERE id_rawat_inap = :r4)) AS t");
    $s->execute([':r' => $riId, ':r2' => $riId, ':r3' => $riId, ':r4' => $riId]);
    return md5((string)$s->fetchColumn());
}

/** Daftar episode rawat inap untuk tabel (perawat/dokter/admin). $dokterKaryawanId = kode_karyawan dokter penanggung jawab. */
function daftarEpisode($q, $status, $dokterKaryawanId = null, $dari = '', $sampai = '', $keputusan = '')
{
    $where = []; $p = [];
    if ($status === 'selesai') $where[] = "ri.status_rawat_inap = 'Selesai'"; elseif ($status === 'semua') {} else $where[] = "ri.status_rawat_inap = 'Dirawat'";
    if ($q !== '') { $where[] = '(p.nama_pasien LIKE ? OR p.no_rm LIKE ?)'; $p[] = "%$q%"; $p[] = "%$q%"; }
    if ($dari !== '' && v_tanggal($dari, 'x') === null) { $where[] = 'ri.tanggal_masuk >= ?'; $p[] = $dari; }
    if ($sampai !== '' && v_tanggal($sampai, 'x') === null) { $where[] = 'ri.tanggal_masuk <= ?'; $p[] = $sampai; }
    $evTerakhir = "(SELECT ev.keputusan FROM observasi_rawat_inap ev WHERE ev.id_rawat_inap = ri.id_rawat_inap AND ev.jenis_observasi = 'Evaluasi' ORDER BY ev.id_observasi DESC LIMIT 1)";
    if ($keputusan === 'siap') $where[] = "$evTerakhir = 'Boleh Pulang'";
    elseif ($keputusan === 'dirawat') $where[] = "COALESCE($evTerakhir, '') <> 'Boleh Pulang'";
    if ($dokterKaryawanId !== null) { $where[] = 'dk.kode_karyawan = ?'; $p[] = (string)$dokterKaryawanId; }
    $s = getDB()->prepare("
        SELECT ri.id_rawat_inap AS id, CONCAT(km.nomor_kamar, ' - ', km.nama_ruangan) AS kamar, ri.tanggal_masuk, ri.tanggal_keluar, p.no_rm, p.nama_pasien AS nama_pasien, k.nama AS nama_dokter,
               DATEDIFF(COALESCE(ri.tanggal_keluar, CURDATE()), ri.tanggal_masuk) + 1 AS lama_rawat,
               $evTerakhir AS keputusan_terakhir,
               (SELECT COUNT(*) FROM observasi_rawat_inap lp WHERE lp.id_rawat_inap = ri.id_rawat_inap AND lp.jenis_observasi = 'Laporan' AND lp.status_catatan = 'Baru') AS laporan_baru,
               (SELECT COUNT(*) FROM observasi_rawat_inap jo WHERE jo.id_rawat_inap = ri.id_rawat_inap AND jo.jenis_observasi = 'Jadwal Obat' AND jo.status_catatan = 'Menunggu' AND jo.jadwal <= NOW()) AS obat_terlambat
        FROM rawat_inap ri JOIN kamar km ON km.nomor_kamar = ri.nomor_kamar
        JOIN pendaftaran pd ON pd.id_pendaftaran = ri.id_pendaftaran JOIN pasien p ON p.no_rm = pd.no_rm
        LEFT JOIN rekam_medis rm ON rm.id_pendaftaran = pd.id_pendaftaran
        LEFT JOIN dokter dk ON dk.kode_karyawan = rm.kode_dokter
        LEFT JOIN karyawan k ON k.kode_karyawan = dk.kode_karyawan
        " . ($where ? 'WHERE ' . implode(' AND ', $where) : '') . " ORDER BY (ri.status_rawat_inap = 'Dirawat') DESC, ri.tanggal_masuk DESC, ri.id_rawat_inap DESC LIMIT 100");
    $s->execute($p);
    return $s->fetchAll();
}

/* ------------------------------------------------------------------
 * Pembacaan catatan observasi (nama kolom disesuaikan dengan tampilan)
 * ------------------------------------------------------------------ */

function obsAmbil($sql, array $p)
{
    $s = getDB()->prepare($sql);
    $s->execute($p);
    return $s->fetchAll();
}

function ambilTandaVital($riId, $limit = 100)
{
    $limit = (int)$limit;
    return obsAmbil("SELECT o.id_observasi AS id, o.tanggal_waktu_observasi AS waktu_periksa, o.tekanan_darah,
                            CAST(SUBSTRING_INDEX(o.tekanan_darah, '/', 1) AS UNSIGNED) AS sistolik, CAST(SUBSTRING_INDEX(o.tekanan_darah, '/', -1) AS UNSIGNED) AS diastolik,
                            o.suhu, o.nadi AS denyut_nadi, o.frekuensi_napas, o.saturasi_oksigen, o.berat_badan, o.tinggi_badan, o.catatan, k.nama AS petugas
                     FROM observasi_rawat_inap o JOIN karyawan k ON k.kode_karyawan = o.kode_karyawan
                     WHERE o.id_rawat_inap = ? AND o.jenis_observasi = 'Tanda Vital' ORDER BY o.tanggal_waktu_observasi DESC, o.id_observasi DESC LIMIT $limit", [$riId]);
}

function ambilAsupan($riId, $limit = 100)
{
    $limit = (int)$limit;
    return obsAmbil("SELECT o.id_observasi AS id, o.tanggal_waktu_observasi AS waktu, o.jenis_asupan AS jenis, o.nama_asupan AS nama_item, o.jumlah_asupan AS jumlah,
                            o.catatan AS keterangan, k.nama AS petugas
                     FROM observasi_rawat_inap o JOIN karyawan k ON k.kode_karyawan = o.kode_karyawan
                     WHERE o.id_rawat_inap = ? AND o.jenis_observasi = 'Asupan' ORDER BY o.tanggal_waktu_observasi DESC, o.id_observasi DESC LIMIT $limit", [$riId]);
}

function ambilPerkembangan($riId, $limit = 100)
{
    $limit = (int)$limit;
    return obsAmbil("SELECT o.id_observasi AS id, o.tanggal_waktu_observasi AS waktu, o.keluhan, o.perkembangan, o.tindakan_keperawatan, o.respons_pasien, o.catatan, k.nama AS petugas
                     FROM observasi_rawat_inap o JOIN karyawan k ON k.kode_karyawan = o.kode_karyawan
                     WHERE o.id_rawat_inap = ? AND o.jenis_observasi = 'Perkembangan' ORDER BY o.tanggal_waktu_observasi DESC, o.id_observasi DESC LIMIT $limit", [$riId]);
}

function ambilEvaluasi($riId, $limit = 100)
{
    $limit = (int)$limit;
    return obsAmbil("SELECT o.id_observasi AS id, o.tanggal_waktu_observasi AS waktu, o.hasil_evaluasi, o.diagnosis, o.rencana, o.keputusan, k.nama AS dokter, k.nama AS nama_dokter
                     FROM observasi_rawat_inap o JOIN karyawan k ON k.kode_karyawan = o.kode_karyawan
                     WHERE o.id_rawat_inap = ? AND o.jenis_observasi = 'Evaluasi' ORDER BY o.id_observasi DESC LIMIT $limit", [$riId]);
}

const OBS_INSTRUKSI_KOLOM = "o.id_observasi AS id, IF(o.jenis_observasi = 'Instruksi Obat', 'Obat', 'Medis') AS jenis, o.catatan AS isi, o.kode_obat AS obat_id,
        o.nama_obat, o.dosis, o.rute, o.frekuensi, o.jam_jadwal, o.durasi_hari, o.status_catatan AS status, o.id_observasi_induk AS menggantikan_id,
        o.alasan_perubahan, o.keterangan_tindak AS alasan_henti, o.tanggal_waktu_observasi AS dibuat_pada, IF(o.status_catatan = 'Aktif', NULL, o.waktu_tindak) AS diakhiri_pada,
        k.nama AS dokter, kk.nama AS pengakhir";

const OBS_INSTRUKSI_DARI = "observasi_rawat_inap o JOIN karyawan k ON k.kode_karyawan = o.kode_karyawan LEFT JOIN karyawan kk ON kk.kode_karyawan = o.kode_karyawan_tindak";

function ambilInstruksiAktif($riId)
{
    return obsAmbil("SELECT " . OBS_INSTRUKSI_KOLOM . " FROM " . OBS_INSTRUKSI_DARI . "
                     WHERE o.id_rawat_inap = ? AND o.jenis_observasi IN ('Instruksi Medis','Instruksi Obat') AND o.status_catatan = 'Aktif'
                     ORDER BY o.tanggal_waktu_observasi DESC, o.id_observasi DESC", [$riId]);
}

function ambilInstruksiRiwayat($riId, $limit = 100)
{
    $limit = (int)$limit;
    return obsAmbil("SELECT " . OBS_INSTRUKSI_KOLOM . " FROM " . OBS_INSTRUKSI_DARI . "
                     WHERE o.id_rawat_inap = ? AND o.jenis_observasi IN ('Instruksi Medis','Instruksi Obat') AND o.status_catatan <> 'Aktif'
                     ORDER BY o.id_observasi DESC LIMIT $limit", [$riId]);
}

function ambilInstruksi($riId, $instruksiId)
{
    $r = obsAmbil("SELECT " . OBS_INSTRUKSI_KOLOM . " FROM " . OBS_INSTRUKSI_DARI . "
                   WHERE o.id_observasi = ? AND o.id_rawat_inap = ? AND o.jenis_observasi IN ('Instruksi Medis','Instruksi Obat') AND o.status_catatan = 'Aktif'", [$instruksiId, $riId]);
    return $r[0] ?? null;
}

const OBS_JADWAL_KOLOM = "j.id_observasi AS id, j.id_observasi_induk AS instruksi_id, j.jadwal, j.status_catatan AS status, j.waktu_diberikan, j.keterangan_tindak AS keterangan,
        j.waktu_tindak AS dicatat_pada, i.nama_obat, i.dosis, i.rute, i.frekuensi, i.status_catatan AS status_instruksi, kp.nama AS petugas";

const OBS_JADWAL_DARI = "observasi_rawat_inap j JOIN observasi_rawat_inap i ON i.id_observasi = j.id_observasi_induk LEFT JOIN karyawan kp ON kp.kode_karyawan = j.kode_karyawan_tindak";

function ambilJadwalBerjalan($riId, $limit = 100)
{
    $limit = (int)$limit;
    return obsAmbil("SELECT " . OBS_JADWAL_KOLOM . " FROM " . OBS_JADWAL_DARI . "
                     WHERE j.id_rawat_inap = ? AND j.jenis_observasi = 'Jadwal Obat' AND j.status_catatan IN ('Menunggu','Ditunda') ORDER BY j.jadwal ASC LIMIT $limit", [$riId]);
}

function ambilJadwalRiwayat($riId, $limit = 100)
{
    $limit = (int)$limit;
    return obsAmbil("SELECT " . OBS_JADWAL_KOLOM . " FROM " . OBS_JADWAL_DARI . "
                     WHERE j.id_rawat_inap = ? AND j.jenis_observasi = 'Jadwal Obat' AND j.status_catatan NOT IN ('Menunggu','Ditunda')
                     ORDER BY COALESCE(j.waktu_tindak, j.jadwal) DESC, j.id_observasi DESC LIMIT $limit", [$riId]);
}

function ambilJadwalSemua($riId, $limit = 200)
{
    $limit = (int)$limit;
    return obsAmbil("SELECT " . OBS_JADWAL_KOLOM . " FROM " . OBS_JADWAL_DARI . "
                     WHERE j.id_rawat_inap = ? AND j.jenis_observasi = 'Jadwal Obat' ORDER BY j.jadwal DESC, j.id_observasi DESC LIMIT $limit", [$riId]);
}

/** Satu jadwal obat pada episode (untuk validasi pencatatan pemberian). */
function ambilJadwal($riId, $jadwalId)
{
    $r = obsAmbil("SELECT " . OBS_JADWAL_KOLOM . " FROM " . OBS_JADWAL_DARI . " WHERE j.id_observasi = ? AND j.id_rawat_inap = ? AND j.jenis_observasi = 'Jadwal Obat'", [$jadwalId, $riId]);
    return $r[0] ?? null;
}

function ambilLaporan($riId, $limit = 30)
{
    $limit = (int)$limit;
    return obsAmbil("SELECT l.id_observasi AS id, l.id_observasi_induk AS instruksi_id, l.catatan AS isi, l.status_catatan AS status, l.tanggal_waktu_observasi AS created_at,
                            k.nama AS petugas, i.nama_obat
                     FROM observasi_rawat_inap l JOIN karyawan k ON k.kode_karyawan = l.kode_karyawan
                     LEFT JOIN observasi_rawat_inap i ON i.id_observasi = l.id_observasi_induk
                     WHERE l.id_rawat_inap = ? AND l.jenis_observasi = 'Laporan' ORDER BY (l.status_catatan = 'Baru') DESC, l.id_observasi DESC LIMIT $limit", [$riId]);
}

/** Nama obat untuk saran isian instruksi obat. */
function daftarNamaObat()
{
    return getDB()->query("SELECT nama_obat FROM obat ORDER BY nama_obat")->fetchAll(PDO::FETCH_COLUMN);
}
