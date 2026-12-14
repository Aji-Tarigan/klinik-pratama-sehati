<?php
/**
 * Layanan rawat inap terintegrasi Perawat <-> Dokter (aturan, validasi, transaksi pencatatan, jadwal obat).
 */

/** Dilempar di dalam dalamEpisodeAktif() bila catatan identik sudah ada (hasil 'duplikat'). */
class DuplikatCatatanException extends RuntimeException {}

const KEPUTUSAN_RI = ['Lanjut Rawat Inap', 'Ubah Rencana Perawatan', 'Boleh Pulang'];

const STATUS_JADWAL_AKHIR = ['Sudah Diberikan', 'Tidak Diberikan'];

// tidak dapat diubah lagi
const MAKS_JADWAL_PER_INSTRUKSI = 480;

/** Apakah dokter menyatakan pasien boleh pulang (keputusan evaluasi terbaru)? */
function bolehPulang($riId)
{
    $k = keputusanTerakhir($riId);
    return $k && $k['keputusan'] === 'Boleh Pulang';
}

/** Dokter yang login berwenang atas episode ini (penanggung jawab)? */
function dokterBerwenang(array $ep)
{
    return petugasLogin() !== '' && (string)$ep['dokter_pj_id'] === petugasLogin();
}

/* ------------------------------------------------------------------
 * Validasi
 * ------------------------------------------------------------------ */

/**
 * Waktu dari input datetime-local ("2026-10-20T14:30") atau "2026-10-20 14:30".
 * Mengembalikan [Y-m-d H:i:00|null, galat|null]. Tidak boleh di masa depan (toleransi 10 menit)
 * dan tidak boleh sebelum tanggal masuk episode.
 */
function validasiWaktu($raw, $label, $tanggalMasuk, $izinMasaDepan = false)
{
    $raw = trim((string)$raw);
    if ($raw === '') return [null, "$label wajib diisi."];
    $t = DateTime::createFromFormat('Y-m-d\TH:i', $raw) ?: DateTime::createFromFormat('Y-m-d H:i', $raw);
    if (!$t || !in_array($t->format('Y-m-d\TH:i'), [$raw, str_replace(' ', 'T', $raw)], true)) {
        return [null, "$label tidak valid. Pilih tanggal dan jam dari kalender."];
    }
    $v = $t->format('Y-m-d H:i:00');
    $now = strtotime(waktuDb());
    if (!$izinMasaDepan && strtotime($v) > $now + 600) return [null, "$label tidak boleh di masa depan."];
    if ($v < $tanggalMasuk . ' 00:00:00') return [null, "$label tidak boleh sebelum tanggal masuk rawat inap (" . formatTanggal($tanggalMasuk) . ').'];
    return [$v, null];
}

/** Angka desimal/bulat dalam rentang; null bila kosong dan opsional. Mengembalikan [nilai|null, galat|null]. */
function vAngka($raw, $label, $min, $max, $wajib, $bulat = false)
{
    $raw = trim(str_replace(',', '.', (string)$raw));
    if ($raw === '') return [null, $wajib ? "$label wajib diisi." : null];
    if (!preg_match($bulat ? '/^\d+$/' : '/^\d+(\.\d{1,2})?$/', $raw)) return [null, "$label harus berupa angka" . ($bulat ? ' bulat positif.' : ' positif.')];
    $n = $bulat ? (int)$raw : (float)$raw;
    if ($n < $min || $n > $max) return [null, "$label harus antara $min dan $max."];
    return [$n, null];
}

/** Validasi tanda vital rawat inap. Rentang sama dengan pengkajian. Mengembalikan [nilai, errors]. */
function validasiVitalRI(array $in, $tanggalMasuk)
{
    $e = []; $n = [];
    [$n['waktu'], $g] = validasiWaktu($in['waktu_periksa'] ?? '', 'Waktu pemeriksaan', $tanggalMasuk); tambahGalat($e, 'waktu_periksa', $g);
    $td = str_replace(' ', '', (string)($in['tekanan_darah'] ?? ''));
    $n['sistolik'] = $n['diastolik'] = $n['tekanan_darah'] = null;
    if ($td === '') $e['tekanan_darah'] = 'Tekanan darah wajib diisi.';
    elseif (!preg_match('/^(\d{2,3})\/(\d{2,3})$/', $td, $m)) $e['tekanan_darah'] = 'Tekanan darah harus berformat sistolik/diastolik, contoh 120/80.';
    elseif ((int)$m[1] < 50 || (int)$m[1] > 300 || (int)$m[2] < 30 || (int)$m[2] > 200 || (int)$m[1] <= (int)$m[2]) $e['tekanan_darah'] = 'Nilai tekanan darah tidak wajar (sistolik 50-300, diastolik 30-200, sistolik harus lebih besar).';
    else { $n['sistolik'] = (int)$m[1]; $n['diastolik'] = (int)$m[2]; $n['tekanan_darah'] = (int)$m[1] . '/' . (int)$m[2]; }
    [$n['suhu'], $g] = vAngka($in['suhu'] ?? '', 'Suhu (°C)', 30, 45, true); tambahGalat($e, 'suhu', $g);
    [$n['nadi'], $g] = vAngka($in['denyut_nadi'] ?? '', 'Denyut nadi (x/menit)', 20, 250, true, true); tambahGalat($e, 'denyut_nadi', $g);
    [$n['napas'], $g] = vAngka($in['frekuensi_napas'] ?? '', 'Frekuensi napas (x/menit)', 5, 80, true, true); tambahGalat($e, 'frekuensi_napas', $g);
    [$n['saturasi'], $g] = vAngka($in['saturasi_oksigen'] ?? '', 'Saturasi oksigen (%)', 50, 100, false, true); tambahGalat($e, 'saturasi_oksigen', $g);
    [$n['bb'], $g] = vAngka($in['berat_badan'] ?? '', 'Berat badan (kg)', 0.5, 400, false); tambahGalat($e, 'berat_badan', $g);
    $n['catatan'] = trim((string)($in['catatan'] ?? ''));
    tambahGalat($e, 'catatan', v_teks($n['catatan'], 'Catatan kondisi pasien', false, 0, 1000));
    return [$n, $e];
}

/** Jam jadwal "06:00, 14:00 22:00" -> [HH:MM,...] terurut & unik; [daftar|null, galat|null]. */
function parseJamJadwal($raw)
{
    $raw = trim((string)$raw);
    if ($raw === '') return [null, 'Jam pemberian wajib diisi, contoh 06:00, 14:00, 22:00.'];
    $out = [];
    foreach (preg_split('/[\s,;]+/', $raw, -1, PREG_SPLIT_NO_EMPTY) as $j) {
        if (!preg_match('/^([01]?\d|2[0-3])[:.]([0-5]\d)$/', $j, $m)) return [null, "Jam \"$j\" tidak valid. Gunakan format HH:MM, contoh 06:00."];
        $out[] = str_pad($m[1], 2, '0', STR_PAD_LEFT) . ':' . $m[2];
    }
    $out = array_values(array_unique($out)); sort($out);
    if (count($out) > 8) return [null, 'Jam pemberian maksimal 8 kali sehari.'];
    return [$out, null];
}

/** Validasi form instruksi dokter. $jenis: 'Medis' atau 'Obat'. Mengembalikan [data, errors]. */
function validasiInstruksi($jenis, array $in)
{
    $e = []; $d = ['jenis' => $jenis, 'isi' => trim((string)($in['isi'] ?? ''))];
    if ($jenis === 'Medis') {
        tambahGalat($e, 'isi', v_teks($d['isi'], 'Isi instruksi', true, 5, 1000));
        return [$d + ['obat_id' => null, 'nama_obat' => null, 'dosis' => null, 'rute' => null, 'frekuensi' => null, 'jam' => [], 'durasi' => null], $e];
    }
    $d['nama_obat'] = trim((string)($in['nama_obat'] ?? ''));
    $d['dosis'] = trim((string)($in['dosis'] ?? '')); $d['rute'] = trim((string)($in['rute'] ?? ''));
    $d['frekuensi'] = trim((string)($in['frekuensi'] ?? ''));
    tambahGalat($e, 'nama_obat', v_teks($d['nama_obat'], 'Nama obat', true, 2, 100));
    tambahGalat($e, 'dosis', v_teks($d['dosis'], 'Dosis', true, 1, 60));
    tambahGalat($e, 'rute', v_teks($d['rute'], 'Rute pemberian', true, 2, 40));
    tambahGalat($e, 'frekuensi', v_teks($d['frekuensi'], 'Frekuensi', true, 2, 60));
    tambahGalat($e, 'isi', v_teks($d['isi'], 'Keterangan klinis', false, 0, 1000));
    [$d['jam'], $g] = parseJamJadwal($in['jam_jadwal'] ?? ''); tambahGalat($e, 'jam_jadwal', $g);
    [$d['durasi'], $g] = vAngka($in['durasi_hari'] ?? '', 'Durasi (hari)', 1, 60, true, true); tambahGalat($e, 'durasi_hari', $g);
    $d['obat_id'] = null;
    if (!isset($e['nama_obat'])) { // hubungkan ke master obat bila namanya persis sama
        $s = getDB()->prepare("SELECT kode_obat AS id, nama_obat FROM obat WHERE LOWER(nama_obat) = LOWER(?) LIMIT 1");
        $s->execute([$d['nama_obat']]);
        if ($o = $s->fetch()) { $d['obat_id'] = (string)$o['id']; $d['nama_obat'] = $o['nama_obat']; }
    }
    if (!$e && $d['durasi'] !== null && count($d['jam']) * $d['durasi'] > MAKS_JADWAL_PER_INSTRUKSI) $e['durasi_hari'] = 'Jumlah jadwal terlalu banyak. Kurangi durasi atau frekuensi.';
    return [$d, $e];
}

/** Daftar waktu jadwal [Y-m-d H:i:00] mulai dari $sekarang selama $durasi hari (jam yang sudah lewat hari ini dilewati). */
function bangunJadwal($sekarang, array $jam, $durasi)
{
    $out = []; $base = new DateTime(substr($sekarang, 0, 10) . ' 00:00:00');
    for ($h = 0; $h < $durasi; $h++) {
        $tgl = (clone $base)->modify("+$h day")->format('Y-m-d');
        foreach ($jam as $j) {
            $dt = "$tgl $j:00";
            if ($dt >= $sekarang) $out[] = $dt;
        }
    }
    return $out;
}

/* ------------------------------------------------------------------
 * Instruksi dokter (versi) & jadwal obat. Panggil DI DALAM transaksi.
 * ------------------------------------------------------------------ */

/** Simpan instruksi baru; bila $menggantikanId diisi, instruksi lama menjadi 'Diganti' dan jadwal mendatangnya dibatalkan. Mengembalikan id baru. */
function simpanInstruksiBaru(PDO $db, array $ep, $dokterKaryawanId, array $d, $menggantikanId = null, $alasan = null)
{
    $now = waktuDb();
    if ($menggantikanId) {
        $u = $db->prepare("UPDATE observasi_rawat_inap SET status_catatan = 'Diganti', waktu_tindak = ?, kode_karyawan_tindak = ?
                           WHERE id_observasi = ? AND id_rawat_inap = ? AND status_catatan = 'Aktif' AND jenis_observasi IN ('Instruksi Medis','Instruksi Obat')");
        $u->execute([$now, $dokterKaryawanId, $menggantikanId, $ep['id']]);
        if ($u->rowCount() !== 1) throw new RuntimeException('Instruksi yang diganti sudah tidak aktif.');
        batalkanJadwalMendatang($db, $menggantikanId, $now, 'Instruksi diganti dokter');
    }
    $obat = $d['jenis'] === 'Obat';
    $ringkas = $obat ? mb_substr(trim($d['nama_obat'] . ' ' . $d['dosis'] . ' ' . $d['rute'] . ' ' . $d['frekuensi']), 0, 255) : null;
    $ins = $db->prepare("INSERT INTO observasi_rawat_inap (id_rawat_inap, kode_karyawan, jenis_observasi, tanggal_waktu_observasi, pemberian_obat, catatan,
                         kode_obat, nama_obat, dosis, rute, frekuensi, jam_jadwal, durasi_hari, status_catatan, id_observasi_induk, alasan_perubahan)
                         VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,'Aktif',?,?)");
    $ins->execute([$ep['id'], $dokterKaryawanId, $obat ? 'Instruksi Obat' : 'Instruksi Medis', $now, $ringkas, $d['isi'] !== '' ? $d['isi'] : null,
                   $d['obat_id'], $d['nama_obat'], $d['dosis'], $d['rute'], $d['frekuensi'],
                   $d['jam'] ? implode(',', $d['jam']) : null, $d['durasi'], $menggantikanId ?: null, $alasan]);
    $id = (int)$db->lastInsertId();
    if ($obat) {
        $slot = $db->prepare("INSERT INTO observasi_rawat_inap (id_rawat_inap, kode_karyawan, jenis_observasi, tanggal_waktu_observasi, pemberian_obat, jadwal, status_catatan, id_observasi_induk)
                              VALUES (?,?,'Jadwal Obat',?,?,?,'Menunggu',?)");
        foreach (bangunJadwal($now, $d['jam'], $d['durasi']) as $w) $slot->execute([$ep['id'], $dokterKaryawanId, $now, $ringkas, $w, $id]);
    }
    return $id;
}

/** Hentikan instruksi aktif (riwayat dipertahankan) dan batalkan jadwal mendatangnya. */
function hentikanInstruksi(PDO $db, $riId, $instruksiId, $dokterKaryawanId, $alasan)
{
    $now = waktuDb();
    $u = $db->prepare("UPDATE observasi_rawat_inap SET status_catatan = 'Dihentikan', waktu_tindak = ?, kode_karyawan_tindak = ?, keterangan_tindak = ?
                       WHERE id_observasi = ? AND id_rawat_inap = ? AND status_catatan = 'Aktif' AND jenis_observasi IN ('Instruksi Medis','Instruksi Obat')");
    $u->execute([$now, $dokterKaryawanId, $alasan, $instruksiId, $riId]);
    if ($u->rowCount() !== 1) return false;
    batalkanJadwalMendatang($db, $instruksiId, $now, 'Instruksi dihentikan dokter');
    return true;
}

/**
 * Jadwal yang BELUM dilaksanakan dan jamnya belum tiba ditandai 'Dibatalkan'. Jadwal yang sudah lewat tetapi belum dicatat
 * dibiarkan 'Menunggu' agar perawat menetapkannya (tidak hilang diam-diam). Catatan yang sudah diberikan tidak disentuh.
 */
function batalkanJadwalMendatang(PDO $db, $instruksiId, $now, $alasan)
{
    $db->prepare("UPDATE observasi_rawat_inap SET status_catatan = 'Dibatalkan', keterangan_tindak = ?, waktu_tindak = ?
                  WHERE id_observasi_induk = ? AND jenis_observasi = 'Jadwal Obat' AND status_catatan IN ('Menunggu','Ditunda') AND jadwal >= ?")
       ->execute([$alasan, $now, $instruksiId, $now]);
}

/* ------------------------------------------------------------------
 * Notifikasi & pembaruan
 * ------------------------------------------------------------------ */

/** Notifikasi ke semua perawat aktif (tidak ada penugasan perawat-per-pasien pada sistem ini). */
function notifPerawatEpisode(array $ep, $judul, $detail)
{
    broadcastNotifikasi($judul, ($ep['nama_pasien'] ?? '') . ' (' . ($ep['no_rm'] ?? '') . '), kamar ' . ($ep['kamar'] ?? '-') . '. ' . $detail, 'perawat');
}

/** Notifikasi ke akun dokter penanggung jawab episode (dokter_pj_id = kode_karyawan dokter). */
function notifDokterEpisode(array $ep, $judul, $detail)
{
    $s = getDB()->prepare("SELECT kode_karyawan FROM karyawan WHERE kode_karyawan = ? AND jabatan = 'Dokter' AND status_aktif = 'Aktif' AND username IS NOT NULL");
    $s->execute([(string)$ep['dokter_pj_id']]);
    foreach ($s->fetchAll(PDO::FETCH_COLUMN) as $uid) {
        buatNotifikasi($uid, $judul, ($ep['nama_pasien'] ?? '') . ' (' . ($ep['no_rm'] ?? '') . '), kamar ' . ($ep['kamar'] ?? '-') . '. ' . $detail);
    }
}

/**
 * Jalankan penulisan catatan di dalam transaksi dengan episode TERKUNCI dan dipastikan masih aktif.
 * $fn(array $episodeTerkunci) melakukan INSERT/UPDATE. Mengembalikan 'ok' | 'ditutup' | 'duplikat' | 'gagal'.
 */
function dalamEpisodeAktif($riId, callable $fn)
{
    $db = getDB();
    try {
        $db->beginTransaction();
        $ep = kunciEpisodeAktif($db, $riId);
        if (!$ep) { $db->rollBack(); return 'ditutup'; }
        $fn($ep);
        $db->commit();
        return 'ok';
    } catch (DuplikatCatatanException $e) {
        if ($db->inTransaction()) $db->rollBack();
        return 'duplikat';
    } catch (PDOException $e) {
        if ($db->inTransaction()) $db->rollBack();
        if ($e->getCode() === '23000') return 'duplikat';
        error_log('rawat inap klinis: ' . $e->getMessage());
        return 'gagal';
    } catch (Throwable $e) {
        if ($db->inTransaction()) $db->rollBack();
        error_log('rawat inap klinis: ' . $e->getMessage());
        return 'gagal';
    }
}

/** Pesan baku untuk hasil dalamEpisodeAktif() selain 'ok'. */
function pesanGagalCatatan($hasil)
{
    return [
        'ditutup'  => 'Episode rawat inap ini sudah ditutup. Catatan baru tidak dapat disimpan.',
        'duplikat' => 'Catatan serupa sudah tersimpan (data ganda ditolak).',
        'gagal'    => 'Data gagal disimpan karena kesalahan sistem. Silakan coba lagi.',
    ][$hasil] ?? 'Data gagal disimpan.';
}
