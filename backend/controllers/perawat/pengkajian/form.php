<?php
$db = getDB();
$id = (int)($_GET['pendaftaran_id'] ?? $_POST['pendaftaran_id'] ?? 0);

$stmt = $db->prepare("
  SELECT pd.id_pendaftaran AS id, pd.no_rm AS pasien_id, pd.no_antrean, pd.tanggal_daftar AS tanggal, pd.jenis_penjamin, pd.status_pendaftaran AS status_pelayanan,
         p.no_rm, p.nama_pasien AS nama_pasien, p.jenis_kelamin, p.tanggal_lahir, p.alamat, pl.nama_terapi AS nama_pelayanan,
         COALESCE((SELECT kc.nama FROM karyawan kc WHERE kc.kode_karyawan = pd.kode_dokter),
           (SELECT GROUP_CONCAT(k.nama ORDER BY k.nama SEPARATOR ', ') FROM dokter_pelayanan dp JOIN dokter dk ON dk.kode_karyawan = dp.kode_dokter
           JOIN karyawan k ON k.kode_karyawan = dk.kode_karyawan WHERE dp.id_terapi = pd.id_pelayanan AND k.status_aktif = 'Aktif')) AS nama_dokter
  FROM pendaftaran pd
  JOIN pasien p ON p.no_rm = pd.no_rm
  JOIN pelayanan pl ON pl.id_pelayanan = pd.id_pelayanan
  WHERE pd.id_pendaftaran = ?");
$stmt->execute([$id]);
$pd = $stmt->fetch();
if (!$pd) { flash('danger', 'Data pendaftaran tidak ditemukan.'); redirect('perawat/pengkajian/index.php'); }

if ($pd['status_pelayanan'] === 'Menunggu Pengkajian') {
    flash('warning', 'Panggil pasien terlebih dahulu sebelum mengisi pengkajian.');
    redirect('perawat/pengkajian/index.php');
}

// Pengkajian hanya boleh diubah sebelum dokter mulai memeriksa
$bolehEdit = in_array($pd['status_pelayanan'], ['Sedang Dikaji', 'Menunggu Dokter'], true);

$stmt = $db->prepare("SELECT * FROM pengkajian WHERE id_pendaftaran = ?");
$stmt->execute([$id]);
$pg = $stmt->fetch() ?: null;

$jenisAnamnesisList = ['Autoanamnesis', 'Alloanamnesis'];
$errors = [];

$nilai = [
    'tekanan_darah'        => $pg['tekanan_darah'] ?? '',
    'suhu'                 => $pg['suhu'] ?? '',
    'nadi'                 => $pg['nadi'] ?? '',
    'frekuensi_napas'      => $pg['frekuensi_napas'] ?? '',
    'spo2'                 => $pg['spo2'] ?? '',
    'gcs_e'                => $pg['gcs_e'] ?? '',
    'gcs_v'                => $pg['gcs_v'] ?? '',
    'gcs_m'                => $pg['gcs_m'] ?? '',
    'skala_nyeri'          => $pg['skala_nyeri'] ?? '',
    'jenis_anamnesis'      => $pg['jenis_anamnesis'] ?? '',
    'anamnesis'            => $pg['anamnesis'] ?? '',
    'keluhan_utama'        => $pg['keluhan_utama'] ?? '',
    'telaah'               => $pg['telaah'] ?? '',
    'obat_yang_sedang_dikonsumsi' => $pg['obat_yang_sedang_dikonsumsi'] ?? '',
    'pemeriksaan_fisik'    => $pg['pemeriksaan_fisik'] ?? '',
    'pemeriksaan_penunjang' => $pg['pemeriksaan_penunjang'] ?? '',
    'catatan'              => $pg['catatan'] ?? '',
];
$teksPanjang = ['anamnesis' => 'Anamnesis', 'telaah' => 'Telaah', 'obat_yang_sedang_dikonsumsi' => 'Obat yang sedang dikonsumsi',
                'pemeriksaan_fisik' => 'Pemeriksaan fisik', 'pemeriksaan_penunjang' => 'Pemeriksaan penunjang'];

/** Angka dengan koma/titik desimal -> string angka atau null bila kosong. */
function bersihAngka($v)
{
    $v = trim(str_replace(',', '.', (string)$v));
    return $v === '' ? null : $v;
}

/** Validasi angka dalam rentang; menambah error bila tidak valid. */
function cekRentang(&$errors, $kunci, $label, $v, $min, $max, $bulat = false)
{
    if ($v === null) return;
    if (!preg_match('/^\d+(\.\d{1,2})?$/', $v)) {
        $errors[$kunci] = "$label harus berupa angka positif (tanpa tanda minus).";
        return;
    }
    if (!is_numeric($v) || ($bulat && (string)(int)$v !== (string)$v && floor((float)$v) != (float)$v)) {
        $errors[$kunci] = "$label harus berupa angka" . ($bulat ? ' bulat.' : '.');
        return;
    }
    if ((float)$v < $min || (float)$v > $max) {
        $errors[$kunci] = "$label harus antara $min dan $max.";
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();
    if (!$bolehEdit) {
        flash('danger', 'Pengkajian tidak dapat diubah karena dokter sudah memulai pemeriksaan.');
        redirect('perawat/pengkajian/form.php?pendaftaran_id=' . $id);
    }
    $petugasId = (string)($_SESSION['karyawan_id'] ?? '');
    if ($petugasId === '') {
        $errors[] = 'Akun Anda belum terhubung ke data karyawan. Hubungi administrator.';
    }

    $aksi = ($_POST['aksi'] ?? '') === 'selesai' ? 'selesai' : 'simpan';
    foreach (['suhu','nadi','frekuensi_napas','spo2','gcs_e','gcs_v','gcs_m','skala_nyeri'] as $f) {
        $nilai[$f] = bersihAngka($_POST[$f] ?? '');
    }
    $nilai['tekanan_darah'] = str_replace(' ', '', trim((string)($_POST['tekanan_darah'] ?? '')));
    if ($nilai['tekanan_darah'] === '') $nilai['tekanan_darah'] = null;
    $nilai['jenis_anamnesis'] = $_POST['jenis_anamnesis'] ?? '';
    $nilai['keluhan_utama'] = trim($_POST['keluhan_utama'] ?? '');
    $nilai['catatan']       = trim($_POST['catatan'] ?? '');
    foreach ($teksPanjang as $k => $lbl) {
        $nilai[$k] = trim((string)($_POST[$k] ?? ''));
        if (mb_strlen($nilai[$k]) > 2000) $errors[$k] = "$lbl maksimal 2000 karakter.";
    }

    // --- validasi nilai (berlaku untuk simpan sementara maupun selesai) ---
    if ($nilai['tekanan_darah'] !== null) {
        if (!preg_match('/^(\d{2,3})\/(\d{2,3})$/', $nilai['tekanan_darah'], $m)) {
            $errors['tekanan_darah'] = 'Tekanan darah harus berformat sistolik/diastolik, contoh 120/80.';
        } elseif ((int)$m[1] < 50 || (int)$m[1] > 300 || (int)$m[2] < 30 || (int)$m[2] > 200 || (int)$m[1] <= (int)$m[2]) {
            $errors['tekanan_darah'] = 'Nilai tekanan darah tidak wajar (sistolik 50-300, diastolik 30-200, sistolik harus lebih besar).';
        }
    }
    cekRentang($errors, 'suhu', 'Suhu (°C)', $nilai['suhu'], 30, 45);
    cekRentang($errors, 'nadi', 'Denyut nadi (x/menit)', $nilai['nadi'], 20, 250, true);
    cekRentang($errors, 'frekuensi_napas', 'Frekuensi napas (x/menit)', $nilai['frekuensi_napas'], 5, 80, true);
    cekRentang($errors, 'spo2', 'Saturasi oksigen (%)', $nilai['spo2'], 50, 100, true);
    cekRentang($errors, 'gcs_e', 'GCS E', $nilai['gcs_e'], 1, 4, true);
    cekRentang($errors, 'gcs_v', 'GCS V', $nilai['gcs_v'], 1, 5, true);
    cekRentang($errors, 'gcs_m', 'GCS M', $nilai['gcs_m'], 1, 6, true);
    cekRentang($errors, 'skala_nyeri', 'Skala nyeri', $nilai['skala_nyeri'], 0, 10, true);

    if ($nilai['keluhan_utama'] === '') $errors['keluhan_utama'] = 'Keluhan utama wajib diisi.';
    if (mb_strlen($nilai['keluhan_utama']) > 1000) $errors['keluhan_utama'] = 'Keluhan utama maksimal 1000 karakter.';
    if (mb_strlen($nilai['catatan']) > 2000) $errors['catatan'] = 'Catatan pengkajian maksimal 2000 karakter.';
    if ($nilai['jenis_anamnesis'] !== '' && !in_array($nilai['jenis_anamnesis'], $jenisAnamnesisList, true)) $errors['jenis_anamnesis'] = 'Jenis anamnesis tidak valid. Pilih salah satu dari daftar.';

    // --- kelengkapan untuk menyelesaikan pengkajian ---
    if ($aksi === 'selesai') {
        foreach ([
            'tekanan_darah' => 'Tekanan darah', 'suhu' => 'Suhu',
            'nadi' => 'Denyut nadi', 'frekuensi_napas' => 'Frekuensi napas',
        ] as $f => $label) {
            if ($nilai[$f] === null || $nilai[$f] === '') $errors[$f] = "$label wajib diisi untuk menyimpan pengkajian dan meneruskan ke dokter.";
        }
        if ($nilai['jenis_anamnesis'] === '') $errors['jenis_anamnesis'] = 'Jenis anamnesis wajib dipilih untuk menyimpan pengkajian dan meneruskan ke dokter.';
    }

    if (empty($errors) && !formTokenPakai($_POST['form_token'] ?? '')) {
        // Tombol ditekan lebih dari sekali / halaman dikirim ulang: data sudah tersimpan oleh permintaan pertama.
        flash('info', 'Pengkajian ini sudah disimpan sebelumnya. Permintaan ganda diabaikan, data tidak tersimpan dua kali.');
        redirect('perawat/pengkajian/form.php?pendaftaran_id=' . $id);
    }

    if (empty($errors)) {
        try {
            $db->beginTransaction();
            // Kunci baris pendaftaran lalu pastikan status belum berubah oleh proses lain
            $kunci = $db->prepare("SELECT status_pendaftaran FROM pendaftaran WHERE id_pendaftaran = ? FOR UPDATE");
            $kunci->execute([$id]);
            $statusSekarang = $kunci->fetchColumn();
            if (!in_array($statusSekarang, ['Sedang Dikaji', 'Menunggu Dokter'], true)) {
                $db->rollBack();
                flash('danger', 'Status pasien sudah berubah. Pengkajian tidak dapat disimpan.');
                redirect('perawat/pengkajian/form.php?pendaftaran_id=' . $id);
            }

            $stmt = $db->prepare("
              INSERT INTO pengkajian (id_pendaftaran, kode_karyawan, tanggal_pengkajian, anamnesis, jenis_anamnesis, keluhan_utama, telaah, obat_yang_sedang_dikonsumsi,
                                      tekanan_darah, nadi, frekuensi_napas, suhu, gcs_e, gcs_v, gcs_m, spo2, skala_nyeri, pemeriksaan_fisik, pemeriksaan_penunjang, catatan)
              VALUES (?,?,NOW(),?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)
              ON DUPLICATE KEY UPDATE kode_karyawan = VALUES(kode_karyawan), tanggal_pengkajian = VALUES(tanggal_pengkajian), anamnesis = VALUES(anamnesis),
                jenis_anamnesis = VALUES(jenis_anamnesis), keluhan_utama = VALUES(keluhan_utama), telaah = VALUES(telaah),
                obat_yang_sedang_dikonsumsi = VALUES(obat_yang_sedang_dikonsumsi), tekanan_darah = VALUES(tekanan_darah), nadi = VALUES(nadi),
                frekuensi_napas = VALUES(frekuensi_napas), suhu = VALUES(suhu), gcs_e = VALUES(gcs_e), gcs_v = VALUES(gcs_v), gcs_m = VALUES(gcs_m),
                spo2 = VALUES(spo2), skala_nyeri = VALUES(skala_nyeri), pemeriksaan_fisik = VALUES(pemeriksaan_fisik),
                pemeriksaan_penunjang = VALUES(pemeriksaan_penunjang), catatan = VALUES(catatan)");
            $kosongNull = fn($v) => ($v === null || $v === '') ? null : $v;
            $stmt->execute([
                $id, $petugasId, $kosongNull($nilai['anamnesis']), $kosongNull($nilai['jenis_anamnesis']), $nilai['keluhan_utama'], $kosongNull($nilai['telaah']),
                $kosongNull($nilai['obat_yang_sedang_dikonsumsi']), $nilai['tekanan_darah'], $nilai['nadi'], $nilai['frekuensi_napas'], $nilai['suhu'],
                $nilai['gcs_e'], $nilai['gcs_v'], $nilai['gcs_m'], $nilai['spo2'], $nilai['skala_nyeri'],
                $kosongNull($nilai['pemeriksaan_fisik']), $kosongNull($nilai['pemeriksaan_penunjang']), $kosongNull($nilai['catatan']),
            ]);
            // Bila rekam medis sudah ada (mis. dibuat lebih dulu), hubungkan pengkajian ke RME (pengkajian.id_rme)
            $db->prepare("UPDATE pengkajian pg JOIN rekam_medis rm ON rm.id_pendaftaran = pg.id_pendaftaran SET pg.id_rme = rm.id_rme WHERE pg.id_pendaftaran = ? AND pg.id_rme IS NULL")->execute([$id]);

            $keDokter = false;
            if ($aksi === 'selesai' && $statusSekarang === 'Sedang Dikaji') {
                $upd = $db->prepare("UPDATE pendaftaran SET status_pendaftaran = 'Menunggu Dokter' WHERE id_pendaftaran = ? AND status_pendaftaran = 'Sedang Dikaji'");
                $upd->execute([$id]);
                $keDokter = $upd->rowCount() > 0;
            }
            $db->commit();
        } catch (Throwable $e) {
            if ($db->inTransaction()) $db->rollBack();
            error_log('pengkajian gagal: ' . $e->getMessage());
            flash('danger', 'Pengkajian gagal disimpan karena kesalahan sistem. Data belum tersimpan, silakan coba lagi.');
            redirect('perawat/pengkajian/form.php?pendaftaran_id=' . $id);
        }

        auditLog($aksi === 'selesai' ? 'Menyelesaikan pengkajian' : 'Menyimpan pengkajian', 'antrean ' . $pd['no_antrean'], 'pengkajian', $id);

        if ($keDokter) {
            // Beri tahu dokter yang dipilih saat pendaftaran (data lama tanpa pilihan: semua dokter aktif yang melayani pelayanan ini)
            $dk = $db->prepare("SELECT k.kode_karyawan FROM pendaftaran pd JOIN dokter_pelayanan dp ON dp.id_terapi = pd.id_pelayanan
                                JOIN dokter d ON d.kode_karyawan = dp.kode_dokter JOIN karyawan k ON k.kode_karyawan = d.kode_karyawan
                                WHERE pd.id_pendaftaran = ? AND k.status_aktif = 'Aktif' AND k.username IS NOT NULL
                                  AND (pd.kode_dokter IS NULL OR pd.kode_dokter = k.kode_karyawan)");
            $dk->execute([$id]);
            foreach ($dk->fetchAll(PDO::FETCH_COLUMN) as $uid) {
                buatNotifikasi($uid, 'Pasien Menunggu Pemeriksaan', "Pasien {$pd['no_antrean']} ({$pd['nama_pasien']}) menunggu pemeriksaan.");
            }
            flash('success', "Pengkajian telah disimpan. Pasien {$pd['no_antrean']} masuk antrean dokter.");
            redirect('perawat/pengkajian/index.php');
        }
        flash('success', $aksi === 'selesai' ? 'Pengkajian telah disimpan (perubahan diperbarui).' : 'Pengkajian telah disimpan sebagai draft. Pasien belum diteruskan ke dokter.');
        redirect('perawat/pengkajian/form.php?pendaftaran_id=' . $id);
    }
}

// Riwayat penting: 3 kunjungan terakhir dengan rekam medis selesai
$stmt = $db->prepare("
  SELECT pd2.tanggal_daftar AS tanggal, rm.keluhan_utama AS keluhan, rm.diagnosis AS diagnosa
  FROM rekam_medis rm JOIN pendaftaran pd2 ON pd2.id_pendaftaran = rm.id_pendaftaran
  WHERE pd2.no_rm = ? AND pd2.id_pendaftaran <> ? AND pd2.status_pendaftaran NOT IN ('Sedang Diperiksa','Dibatalkan')
  ORDER BY pd2.tanggal_daftar DESC, rm.id_rme DESC LIMIT 3");
$stmt->execute([$pd['pasien_id'], $id]);
$riwayat = $stmt->fetchAll();

$pageTitle = 'Pengkajian Pasien';
$activeMenu = 'pengkajian';
