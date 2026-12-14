<?php
$db = getDB();
$id = (int)($_GET['id'] ?? $_POST['rawat_inap_id'] ?? 0);
$ep = ambilEpisode($id);
if (!$ep) { flash('danger', 'Data rawat inap tidak ditemukan.'); redirect('dokter/rawat_inap/index.php'); }
// Dokter hanya boleh melihat/mengubah episode yang ia tanggung jawabi (akses langsung via URL ditolak)
if (!dokterBerwenang($ep)) {
    auditLog('Akses ditolak: episode rawat inap bukan tanggung jawab dokter', 'rawat_inap ' . $id, 'rawat_inap', $id);
    http_response_code(403);
    require BASE_PATH . '/frontend/layouts/akses_ditolak.php';
    exit;
}
$kar = petugasLogin();
$aktifEpisode = empty($ep['tanggal_keluar']);
$self = 'dokter/rawat_inap/detail.php?id=' . $id;
$tabValid = ['ringkasan', 'instruksi', 'evaluasi', 'pemantauan', 'obat'];
$tab = in_array($_GET['tab'] ?? '', $tabValid, true) ? $_GET['tab'] : 'ringkasan';
$errors = []; $in = []; $gantiId = 0;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();
    $aksi = $_POST['aksi'] ?? '';
    $peta = ['evaluasi' => 'evaluasi', 'instruksi_medis' => 'instruksi', 'instruksi_obat' => 'instruksi', 'ganti' => 'instruksi', 'henti' => 'instruksi', 'tanggapi' => 'ringkasan'];
    if (!isset($peta[$aksi])) { flash('danger', 'Aksi tidak dikenal.'); redirect($self); }
    $tab = $peta[$aksi]; $in = $_POST; $tujuan = $self . '&tab=' . $tab;
    if (!$aktifEpisode) { flash('danger', pesanGagalCatatan('ditutup')); redirect($tujuan); }
    $hasil = null; $sukses = null; $audit = null;

    if ($aksi === 'evaluasi') {
        $hasilEv = trim((string)($_POST['hasil_evaluasi'] ?? '')); tambahGalat($errors, 'hasil_evaluasi', v_teks($hasilEv, 'Hasil evaluasi', true, 5, 2000));
        $diag = trim((string)($_POST['diagnosis'] ?? '')); tambahGalat($errors, 'diagnosis', v_teks($diag, 'Diagnosis', false, 0, 500));
        $rencana = trim((string)($_POST['rencana'] ?? '')); tambahGalat($errors, 'rencana', v_teks($rencana, 'Rencana perawatan', true, 5, 2000));
        $kep = $_POST['keputusan'] ?? ''; tambahGalat($errors, 'keputusan', v_pilihan($kep, 'Keputusan', KEPUTUSAN_RI));
        if (!$errors) {
            if (!formTokenPakai($_POST['form_token'] ?? '')) { flash('info', 'Evaluasi ini sudah disimpan sebelumnya. Permintaan ganda diabaikan.'); redirect($tujuan); }
            $hasil = dalamEpisodeAktif($id, function ($e) use ($db, $hasilEv, $diag, $rencana, $kep, $kar, $ep) {
                if ((string)$e['dokter_pj_id'] !== $kar) throw new RuntimeException('Bukan dokter penanggung jawab.');
                $db->prepare("INSERT INTO observasi_rawat_inap (id_rawat_inap, kode_karyawan, jenis_observasi, tanggal_waktu_observasi, hasil_evaluasi, diagnosis, rencana, keputusan) VALUES (?,?,'Evaluasi',NOW(),?,?,?,?)")
                   ->execute([$e['id'], $kar, $hasilEv, $diag !== '' ? $diag : null, $rencana, $kep]);
                if ($kep !== 'Lanjut Rawat Inap') notifPerawatEpisode($ep, 'Keputusan dokter rawat inap', 'Keputusan: ' . $kep . '. ' . mb_substr($rencana, 0, 120));
            });
            $sukses = 'Evaluasi berhasil disimpan sebagai catatan baru. Keputusan: ' . $kep . '.'; $audit = 'Evaluasi dokter rawat inap: ' . $kep;
        }
    } elseif ($aksi === 'instruksi_medis' || $aksi === 'instruksi_obat') {
        $jenis = $aksi === 'instruksi_medis' ? 'Medis' : 'Obat';
        [$d, $errors] = validasiInstruksi($jenis, $_POST);
        if (!$errors) {
            if (!formTokenPakai($_POST['form_token'] ?? '')) { flash('info', 'Instruksi ini sudah disimpan sebelumnya. Permintaan ganda diabaikan.'); redirect($tujuan); }
            $hasil = dalamEpisodeAktif($id, function ($e) use ($db, $kar, $d, $ep) {
                if ((string)$e['dokter_pj_id'] !== $kar) throw new RuntimeException('Bukan dokter penanggung jawab.');
                $e['nama_pasien'] = $ep['nama_pasien']; $e['no_rm'] = $ep['no_rm'];
                simpanInstruksiBaru($db, $e, $kar, $d);
                notifPerawatEpisode($ep, 'Instruksi baru rawat inap', $d['jenis'] === 'Obat' ? "Obat {$d['nama_obat']} {$d['dosis']}, {$d['frekuensi']}." : mb_substr($d['isi'], 0, 150));
            });
            $sukses = 'Instruksi ' . ($jenis === 'Obat' ? 'obat' : 'medis') . ' berhasil disimpan dan perawat telah diberi notifikasi.'; $audit = 'Membuat instruksi rawat inap (' . $jenis . ')';
        }
    } elseif ($aksi === 'ganti') {
        $iid = (int)($_POST['instruksi_id'] ?? 0); $gantiId = $iid;
        $old = ambilInstruksi($id, $iid);
        if (!$old) { flash('warning', 'Instruksi tidak ditemukan atau sudah tidak aktif. Muat ulang halaman.'); redirect($tujuan); }
        [$d, $errors] = validasiInstruksi($old['jenis'], $_POST);
        $alasan = trim((string)($_POST['alasan_perubahan'] ?? '')); tambahGalat($errors, 'alasan_perubahan', v_teks($alasan, 'Alasan perubahan', true, 3, 255));
        if (!$errors) {
            if (!formTokenPakai($_POST['form_token'] ?? '')) { flash('info', 'Perubahan ini sudah disimpan sebelumnya. Permintaan ganda diabaikan.'); redirect($tujuan); }
            $hasil = dalamEpisodeAktif($id, function ($e) use ($db, $kar, $d, $ep, $iid, $alasan) {
                if ((string)$e['dokter_pj_id'] !== $kar) throw new RuntimeException('Bukan dokter penanggung jawab.');
                $e['nama_pasien'] = $ep['nama_pasien']; $e['no_rm'] = $ep['no_rm'];
                simpanInstruksiBaru($db, $e, $kar, $d, $iid, $alasan);
                notifPerawatEpisode($ep, 'Instruksi rawat inap diubah', ($d['jenis'] === 'Obat' ? "Obat {$d['nama_obat']} {$d['dosis']}, {$d['frekuensi']}. " : 'Instruksi medis. ') . 'Alasan: ' . $alasan);
            });
            if ($hasil === 'gagal') { flash('warning', 'Instruksi ini baru saja berubah. Muat ulang halaman untuk melihat versi terbaru.'); redirect($tujuan); }
            $sukses = 'Instruksi berhasil diperbarui. Versi lama tersimpan di riwayat dan jadwal yang terdampak ditandai.'; $audit = 'Mengubah instruksi rawat inap';
        }
    } elseif ($aksi === 'henti') {
        $iid = (int)($_POST['instruksi_id'] ?? 0);
        $alasan = trim((string)($_POST['alasan_henti'] ?? ''));
        $gErr = v_teks($alasan, 'Alasan penghentian', true, 3, 255);
        if ($gErr) { flash('danger', $gErr); redirect($tujuan); }
        if (!formTokenPakai($_POST['form_token'] ?? '')) { flash('info', 'Penghentian ini sudah diproses sebelumnya. Permintaan ganda diabaikan.'); redirect($tujuan); }
        $hasil = dalamEpisodeAktif($id, function ($e) use ($db, $kar, $iid, $alasan, $ep) {
            if ((string)$e['dokter_pj_id'] !== $kar) throw new RuntimeException('Bukan dokter penanggung jawab.');
            if (!hentikanInstruksi($db, $e['id'], $iid, $kar, $alasan)) throw new RuntimeException('Instruksi sudah tidak aktif.');
            notifPerawatEpisode($ep, 'Instruksi rawat inap dihentikan', 'Alasan: ' . $alasan);
        });
        if ($hasil === 'gagal') { flash('warning', 'Instruksi tidak ditemukan atau sudah tidak aktif. Muat ulang halaman.'); redirect($tujuan); }
        $sukses = 'Instruksi dihentikan. Riwayatnya tetap tersimpan dan perawat telah diberi notifikasi.'; $audit = 'Menghentikan instruksi rawat inap';
    } elseif ($aksi === 'tanggapi') {
        $lid = (int)($_POST['laporan_id'] ?? 0);
        $u = $db->prepare("UPDATE observasi_rawat_inap SET status_catatan = 'Ditanggapi', kode_karyawan_tindak = ?, waktu_tindak = NOW() WHERE id_observasi = ? AND id_rawat_inap = ? AND jenis_observasi = 'Laporan' AND status_catatan = 'Baru'");
        $u->execute([$kar, $lid, $id]);
        flash($u->rowCount() ? 'success' : 'info', $u->rowCount() ? 'Laporan perawat ditandai sudah ditanggapi.' : 'Laporan ini sudah ditanggapi sebelumnya.');
        redirect($tujuan);
    }

    if ($hasil === 'ok') {
        auditLog($audit, $ep['nama_pasien'] . ' (' . $ep['no_rm'] . ')', 'rawat_inap', $id);
        flash('success', $sukses);
        redirect($tujuan);
    } elseif ($hasil === 'ditutup') {
        flash('danger', pesanGagalCatatan('ditutup')); redirect($tujuan);
    } elseif ($hasil !== null) {
        $errors[] = pesanGagalCatatan($hasil);
    }
}

/* ---------- data tampilan ---------- */
$sekarang = waktuDb();
$val = fn($k, $def = '') => isset($in[$k]) ? (string)$in[$k] : $def;
$instruksiAktif = ambilInstruksiAktif($id);
$instruksiRiwayat = ambilInstruksiRiwayat($id, 100);
$evaluasi = ambilEvaluasi($id);
$vitals = ambilTandaVital($id);
$asupan = ambilAsupan($id);
$perk = ambilPerkembangan($id);
$jadwal = ambilJadwalSemua($id);
$laporan = ambilLaporan($id, 30);
$obatSaran = daftarNamaObat();
$keputusan = $evaluasi[0] ?? null;
[$stTeks, $stKelas] = statusPerawatan($ep);
$warnaJadwal = ['Menunggu' => 'warning', 'Ditunda' => 'info', 'Sudah Diberikan' => 'success', 'Tidak Diberikan' => 'danger', 'Dibatalkan' => 'secondary'];

$pageTitle = 'Detail Rawat Inap';
$activeMenu = 'ri_dokter';
