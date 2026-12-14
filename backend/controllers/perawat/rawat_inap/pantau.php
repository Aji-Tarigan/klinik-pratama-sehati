<?php
$db = getDB();
$id = (int)($_GET['id'] ?? $_POST['rawat_inap_id'] ?? 0);
$ep = ambilEpisode($id);
if (!$ep) { flash('danger', 'Data rawat inap tidak ditemukan.'); redirect('perawat/rawat_inap/index.php'); }
if ($ep['tanggal_keluar']) {
    flash('warning', 'Episode rawat inap ini sudah ditutup. Pencatatan baru tidak tersedia.');
    redirect('perawat/rawat_inap/index.php');
}
$petugas = petugasLogin();
$self = 'perawat/rawat_inap/pantau.php?id=' . $id;
$tabValid = ['instruksi', 'vital', 'asupan', 'obat', 'perkembangan'];
$tab = in_array($_GET['tab'] ?? '', $tabValid, true) ? $_GET['tab'] : 'instruksi';
$errors = [];
$in = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();
    $aksi = $_POST['aksi'] ?? '';
    $peta = ['vital' => 'vital', 'asupan' => 'asupan', 'perkembangan' => 'perkembangan', 'jadwal' => 'obat', 'lapor' => 'obat'];
    if (!isset($peta[$aksi])) { flash('danger', 'Aksi tidak dikenal.'); redirect($self); }
    $tab = $peta[$aksi];
    $in = $_POST;
    $tujuan = $self . '&tab=' . $tab;
    if ($petugas === '') { flash('danger', 'Akun Anda belum terhubung dengan data karyawan, sehingga tidak dapat mencatat.'); redirect($tujuan); }

    $hasil = null; $sukses = null; $audit = null;

    if ($aksi === 'vital') {
        [$n, $errors] = validasiVitalRI($_POST, $ep['tanggal_masuk']);
        if (!$errors) {
            if (!formTokenPakai($_POST['form_token'] ?? '')) { flash('info', 'Catatan ini sudah disimpan sebelumnya. Permintaan ganda diabaikan.'); redirect($tujuan); }
            $hasil = dalamEpisodeAktif($id, function ($e) use ($db, $n, $petugas) {
                $dup = $db->prepare("SELECT COUNT(*) FROM observasi_rawat_inap WHERE id_rawat_inap = ? AND jenis_observasi = 'Tanda Vital' AND tanggal_waktu_observasi = ?");
                $dup->execute([$e['id'], $n['waktu']]);
                if ((int)$dup->fetchColumn() > 0) throw new DuplikatCatatanException('Tanda vital ganda');
                $db->prepare("INSERT INTO observasi_rawat_inap (id_rawat_inap, kode_karyawan, jenis_observasi, tanggal_waktu_observasi, tekanan_darah, suhu, nadi, frekuensi_napas, saturasi_oksigen, berat_badan, catatan)
                              VALUES (?,?,'Tanda Vital',?,?,?,?,?,?,?,?)")
                   ->execute([$e['id'], $petugas, $n['waktu'], $n['tekanan_darah'], $n['suhu'], $n['nadi'], $n['napas'], $n['saturasi'], $n['bb'], $n['catatan'] !== '' ? $n['catatan'] : null]);
            });
            $sukses = 'Catatan tanda vital berhasil disimpan.'; $audit = 'Mencatat tanda vital rawat inap';
            if ($hasil === 'duplikat') { $errors['waktu_periksa'] = 'Sudah ada catatan tanda vital pada waktu tersebut. Ubah waktu pemeriksaan bila ini pemeriksaan yang berbeda.'; $hasil = 'ditangani'; }
        }
    } elseif ($aksi === 'asupan') {
        [$waktu, $g] = validasiWaktu($_POST['waktu'] ?? '', 'Waktu', $ep['tanggal_masuk']); tambahGalat($errors, 'waktu', $g);
        $jenis = $_POST['jenis'] ?? ''; tambahGalat($errors, 'jenis', v_pilihan($jenis, 'Jenis', ['Makanan', 'Minuman']));
        $item = trim((string)($_POST['nama_item'] ?? '')); tambahGalat($errors, 'nama_item', v_teks($item, 'Jenis makanan/minuman', true, 2, 150));
        $jumlah = trim((string)($_POST['jumlah'] ?? '')); tambahGalat($errors, 'jumlah', v_teks($jumlah, 'Jumlah/porsi', true, 1, 100));
        $ket = trim((string)($_POST['keterangan'] ?? '')); tambahGalat($errors, 'keterangan', v_teks($ket, 'Keterangan', false, 0, 500));
        if (!$errors) {
            if (!formTokenPakai($_POST['form_token'] ?? '')) { flash('info', 'Catatan ini sudah disimpan sebelumnya. Permintaan ganda diabaikan.'); redirect($tujuan); }
            $hasil = dalamEpisodeAktif($id, function ($e) use ($db, $waktu, $jenis, $item, $jumlah, $ket, $petugas) {
                $db->prepare("INSERT INTO observasi_rawat_inap (id_rawat_inap, kode_karyawan, jenis_observasi, tanggal_waktu_observasi, jenis_asupan, nama_asupan, jumlah_asupan, catatan) VALUES (?,?,'Asupan',?,?,?,?,?)")
                   ->execute([$e['id'], $petugas, $waktu, $jenis, $item, $jumlah, $ket !== '' ? $ket : null]);
            });
            $sukses = 'Catatan asupan berhasil disimpan.'; $audit = 'Mencatat asupan rawat inap';
        }
    } elseif ($aksi === 'perkembangan') {
        [$waktu, $g] = validasiWaktu($_POST['waktu'] ?? '', 'Waktu', $ep['tanggal_masuk']); tambahGalat($errors, 'waktu', $g);
        $f = [];
        foreach (['keluhan' => ['Kondisi/keluhan pasien', true], 'perkembangan' => ['Perkembangan kondisi', true], 'tindakan_keperawatan' => ['Tindakan keperawatan', true], 'respons_pasien' => ['Respons pasien', false], 'catatan' => ['Catatan tambahan', false]] as $k => [$lbl, $wajib]) {
            $f[$k] = trim((string)($_POST[$k] ?? '')); tambahGalat($errors, $k, v_teks($f[$k], $lbl, $wajib, $wajib ? 3 : 0, 1000));
        }
        if (!$errors) {
            if (!formTokenPakai($_POST['form_token'] ?? '')) { flash('info', 'Catatan ini sudah disimpan sebelumnya. Permintaan ganda diabaikan.'); redirect($tujuan); }
            $hasil = dalamEpisodeAktif($id, function ($e) use ($db, $waktu, $f, $petugas) {
                $db->prepare("INSERT INTO observasi_rawat_inap (id_rawat_inap, kode_karyawan, jenis_observasi, tanggal_waktu_observasi, keluhan, perkembangan, tindakan_keperawatan, respons_pasien, catatan) VALUES (?,?,'Perkembangan',?,?,?,?,?,?)")
                   ->execute([$e['id'], $petugas, $waktu, $f['keluhan'], $f['perkembangan'], $f['tindakan_keperawatan'], $f['respons_pasien'] !== '' ? $f['respons_pasien'] : null, $f['catatan'] !== '' ? $f['catatan'] : null]);
            });
            $sukses = 'Catatan perkembangan berhasil disimpan.'; $audit = 'Mencatat perkembangan rawat inap';
        }
    } elseif ($aksi === 'jadwal') {
        // Perawat HANYA mencatat pelaksanaan; resep/dosis tidak dapat diubah di sini.
        $jid = (int)($_POST['jadwal_id'] ?? 0); $status = $_POST['status'] ?? ''; $alasan = trim((string)($_POST['alasan'] ?? ''));
        $pesan = null; $waktuBeri = null;
        $jd = ambilJadwal($id, $jid);
        if (!$jd) $pesan = 'Jadwal obat tidak ditemukan pada episode ini.';
        elseif (!in_array($jd['status'], ['Menunggu', 'Ditunda'], true)) $pesan = 'Jadwal ini sudah dicatat (' . $jd['status'] . ') dan tidak dapat diubah lagi.';
        elseif (!in_array($status, ['Sudah Diberikan', 'Ditunda', 'Tidak Diberikan'], true)) $pesan = 'Pilih status pemberian yang valid.';
        elseif ($status === 'Sudah Diberikan') {
            if ($jd['status_instruksi'] !== 'Aktif') $pesan = 'Instruksi obat ini sudah tidak aktif; tidak dapat dicatat sebagai diberikan. Catat sebagai Tidak Diberikan atau hubungi dokter.';
            else { [$waktuBeri, $g] = validasiWaktu($_POST['waktu_diberikan'] ?? '', 'Waktu pemberian', $ep['tanggal_masuk']); $pesan = $g; }
            if (!$pesan && mb_strlen($alasan) > 255) $pesan = 'Keterangan maksimal 255 karakter.';
        } else {
            $pesan = v_teks($alasan, 'Alasan', true, 3, 255);
            if ($pesan) $pesan = 'Alasan wajib diisi (minimal 3 karakter) bila obat ditunda atau tidak diberikan.';
        }
        if ($pesan) { flash('danger', $pesan); redirect($tujuan); }
        if (!formTokenPakai($_POST['form_token'] ?? '')) { flash('info', 'Pencatatan ini sudah diproses sebelumnya. Permintaan ganda diabaikan.'); redirect($tujuan); }
        $hasil = dalamEpisodeAktif($id, function ($e) use ($db, $jid, $status, $waktuBeri, $alasan, $petugas) {
            // Guard status: hanya jadwal yang belum final dapat diubah -> mencegah pencatatan ganda untuk jadwal yang sama
            $u = $db->prepare("UPDATE observasi_rawat_inap SET status_catatan = ?, waktu_diberikan = ?, keterangan_tindak = ?, kode_karyawan_tindak = ?, waktu_tindak = NOW()
                               WHERE id_observasi = ? AND id_rawat_inap = ? AND jenis_observasi = 'Jadwal Obat' AND status_catatan IN ('Menunggu','Ditunda')");
            $u->execute([$status, $status === 'Sudah Diberikan' ? $waktuBeri : null, $alasan !== '' ? $alasan : null, $petugas, $jid, $e['id']]);
            if ($u->rowCount() !== 1) throw new RuntimeException('Jadwal sudah dicatat.');
        });
        if ($hasil === 'gagal') { flash('warning', 'Jadwal ini baru saja dicatat. Muat ulang halaman untuk melihat status terbaru.'); redirect($tujuan); }
        $sukses = 'Pencatatan pemberian obat "' . $jd['nama_obat'] . '" berhasil disimpan: ' . $status . '.'; $audit = 'Mencatat pemberian obat rawat inap';
    } elseif ($aksi === 'lapor') {
        $isi = trim((string)($_POST['isi'] ?? '')); tambahGalat($errors, 'isi', v_teks($isi, 'Isi laporan', true, 5, 1000));
        $iid = (int)($_POST['instruksi_id'] ?? 0);
        if ($iid > 0) {
            $ci = $db->prepare("SELECT COUNT(*) FROM observasi_rawat_inap WHERE id_observasi = ? AND id_rawat_inap = ? AND jenis_observasi IN ('Instruksi Medis','Instruksi Obat')"); $ci->execute([$iid, $id]);
            if (!(int)$ci->fetchColumn()) $errors['instruksi_id'] = 'Instruksi tidak valid untuk pasien ini.';
        }
        if (!$errors) {
            if (!formTokenPakai($_POST['form_token'] ?? '')) { flash('info', 'Laporan ini sudah terkirim sebelumnya. Permintaan ganda diabaikan.'); redirect($tujuan); }
            $hasil = dalamEpisodeAktif($id, function ($e) use ($db, $isi, $iid, $petugas, $ep) {
                $db->prepare("INSERT INTO observasi_rawat_inap (id_rawat_inap, kode_karyawan, jenis_observasi, tanggal_waktu_observasi, catatan, status_catatan, id_observasi_induk) VALUES (?,?,'Laporan',NOW(),?,'Baru',?)")
                   ->execute([$e['id'], $petugas, $isi, $iid ?: null]);
                notifDokterEpisode($ep, 'Laporan perawat rawat inap', 'Perawat melaporkan: ' . mb_substr($isi, 0, 150));
            });
            $sukses = 'Laporan berhasil dikirim kepada dokter penanggung jawab.'; $audit = 'Melaporkan masalah rawat inap ke dokter';
        }
    }

    if ($hasil === 'ok') {
        auditLog($audit, $ep['nama_pasien'] . ' (' . $ep['no_rm'] . ')', 'rawat_inap', $id);
        flash('success', $sukses);
        redirect($tujuan);
    } elseif ($hasil === 'ditutup') {
        flash('danger', pesanGagalCatatan('ditutup'));
        redirect('perawat/rawat_inap/index.php');
    } elseif ($hasil !== null && $hasil !== 'ditangani') {
        $errors[] = pesanGagalCatatan($hasil);
    }
}

/* ---------- data tampilan ---------- */
$sekarang = waktuDb();
$defWaktu = date('Y-m-d\TH:i', strtotime($sekarang));
$val = fn($k, $def = '') => isset($in[$k]) ? (string)$in[$k] : $def;
$instruksiAktif = ambilInstruksiAktif($id);
$instruksiRiwayat = ambilInstruksiRiwayat($id, 50);
$instruksiObatAktif = array_values(array_filter($instruksiAktif, fn($i) => $i['jenis'] === 'Obat'));
$keputusan = keputusanTerakhir($id);
$vitals = ambilTandaVital($id);
$asupan = ambilAsupan($id);
$perk = ambilPerkembangan($id);
$jadwalBerjalan = ambilJadwalBerjalan($id);
$jadwalRiwayat = ambilJadwalRiwayat($id);
$laporan = ambilLaporan($id, 20);
[$stTeks, $stKelas] = statusPerawatan($ep);
$warnaJadwal = ['Menunggu' => 'warning', 'Ditunda' => 'info', 'Sudah Diberikan' => 'success', 'Tidak Diberikan' => 'danger', 'Dibatalkan' => 'secondary'];

$pageTitle = 'Pemantauan Pasien Rawat Inap';
$activeMenu = 'ri_perawat';
