<?php
$db = getDB();
$id = (int)($_GET['pendaftaran_id'] ?? $_POST['pendaftaran_id'] ?? 0);
$dokterId = idDokterLogin();     // kode_dokter
$karyawanId = petugasLogin();    // kode_karyawan

$stmt = $db->prepare("
  SELECT pd.id_pendaftaran AS id, pd.no_rm AS pasien_id, pd.id_pelayanan AS pelayanan_id, pd.no_antrean, pd.tanggal_daftar AS tanggal, pd.jenis_penjamin,
         pd.status_pendaftaran AS status_pelayanan, p.no_rm, p.nama_pasien AS nama_pasien, p.jenis_kelamin, p.tanggal_lahir, p.alamat, p.no_hp AS no_telepon,
         pl.nama_terapi AS nama_pelayanan, rm.id_rme AS rm_id, rm.kode_dokter AS rm_dokter
  FROM pendaftaran pd
  JOIN pasien p ON p.no_rm = pd.no_rm
  JOIN pelayanan pl ON pl.id_pelayanan = pd.id_pelayanan
  LEFT JOIN rekam_medis rm ON rm.id_pendaftaran = pd.id_pendaftaran
  WHERE pd.id_pendaftaran = ?");
$stmt->execute([$id]);
$pd = $stmt->fetch();
if (!$pd) { flash('danger', 'Data pendaftaran tidak ditemukan.'); redirect('dokter/antrean/index.php'); }

if ($pd['status_pelayanan'] === 'Menunggu Dokter') {
    flash('warning', 'Klik "Periksa" pada antrean untuk memulai pemeriksaan.');
    redirect('dokter/antrean/index.php');
}
// Hanya dokter pemeriksa (rekam_medis.kode_dokter) yang boleh membuka/mengubah RME ini
if ($dokterId === '' || (string)$pd['rm_dokter'] !== $dokterId) {
    auditLog('Dokter mencoba membuka pemeriksaan pasien dokter lain', null, 'pendaftaran', $id);
    flash('danger', 'Pasien ini bukan pasien Anda.');
    redirect('dokter/antrean/index.php');
}

$bolehEdit = ($pd['status_pelayanan'] === 'Sedang Diperiksa');

$stmt = $db->prepare("SELECT * FROM pengkajian WHERE id_pendaftaran = ?");
$stmt->execute([$id]);
$pg = $stmt->fetch() ?: null;

$stmt = $db->prepare("SELECT *, id_rme AS id FROM rekam_medis WHERE id_pendaftaran = ?");
$stmt->execute([$id]);
$rm = $stmt->fetch() ?: null;
if ($rm) $rm['status'] = $bolehEdit ? 'Draft' : 'Final';

// Tindakan (layanan tambahan): pilihan di form = tindakan tersimpan pada tagihan pendaftaran ini
$subOpsi = daftarLayananTambahan();
$tindakanDipilih = tindakanTerpilihIds($id);
$tindakanTersimpan = array_flip($tindakanDipilih);

[$rencanaTeks, $alasanRI] = pecahRencanaTerapi($rm['rencana_terapi'] ?? '');
$f = [
    'riwayat_alergi'    => $rm['riwayat_alergi'] ?? '',
    'keluhan_utama'     => $rm['keluhan_utama'] ?? ($pg['keluhan_utama'] ?? ''),
    'diagnosis_banding' => $rm['diagnosis_banding'] ?? '',
    'diagnosis'         => $rm['diagnosis'] ?? '',
    'tindakan'          => $rm['tindakan'] ?? '',
    'rencana_terapi'    => $rencanaTeks,
    'catatan'           => $rm['catatan'] ?? '',
    'rekomendasi_rawat_inap' => $alasanRI !== '' ? 1 : 0,
    'alasan_rawat_inap'      => $alasanRI,
];
$errors = [];

// Obat untuk dipilih (stok ditampilkan sebagai informasi; pengecekan final dilakukan farmasi)
$obatList = $db->query("SELECT kode_obat AS id, kode_obat, nama_obat, satuan, stok, tanggal_kedaluwarsa FROM obat ORDER BY nama_obat")->fetchAll();
$obatById = [];
foreach ($obatList as $o) $obatById[(string)$o['id']] = $o;

// Resep yang sudah ada (draft atau terkirim) untuk kunjungan ini
$resepAda = null; $resepItems = [];
if ($rm) {
    $stmt = $db->prepare("SELECT r.*, r.id_resep AS id, r.status_resep AS status, r.catatan AS alasan_batal FROM resep r WHERE r.id_rme = ? ORDER BY r.id_resep DESC LIMIT 1");
    $stmt->execute([$rm['id']]);
    $resepAda = $stmt->fetch() ?: null;
    if ($resepAda && $resepAda['status'] !== 'Dibatalkan') {
        $stmt = $db->prepare("SELECT dr.kode_obat AS obat_id, dr.jumlah, dr.aturan_pakai, dr.dosis, dr.durasi, o.nama_obat AS nama_obat_snapshot
                              FROM detail_resep dr JOIN obat o ON o.kode_obat = dr.kode_obat WHERE dr.id_resep = ? ORDER BY dr.id_detail_resep");
        $stmt->execute([$resepAda['id']]);
        $resepItems = $stmt->fetchAll();
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();
    if (!$bolehEdit) {
        flash('danger', 'Pemeriksaan sudah selesai dan rekam medis tidak dapat diubah.');
        redirect('dokter/pemeriksaan/form.php?pendaftaran_id=' . $id);
    }
    $aksi = ($_POST['aksi'] ?? '') === 'selesai' ? 'selesai' : 'simpan';
    foreach (['riwayat_alergi','keluhan_utama','diagnosis_banding','diagnosis','tindakan','rencana_terapi','catatan','alasan_rawat_inap'] as $k) {
        $f[$k] = trim($_POST[$k] ?? '');
        if (mb_strlen($f[$k]) > 5000) $errors[$k] = 'Isian ini terlalu panjang (maksimal 5000 karakter).';
    }
    $f['rekomendasi_rawat_inap'] = !empty($_POST['rekomendasi_rawat_inap']) ? 1 : 0;

    if ($aksi === 'selesai') {
        if ($f['keluhan_utama'] === '') $errors['keluhan_utama'] = 'Keluhan wajib diisi untuk menyelesaikan pemeriksaan.';
        if ($f['diagnosis'] === '')     $errors['diagnosis'] = 'Diagnosis wajib diisi untuk menyelesaikan pemeriksaan.';
        if ($f['rekomendasi_rawat_inap'] && $f['alasan_rawat_inap'] === '') $errors['alasan_rawat_inap'] = 'Alasan rekomendasi rawat inap wajib diisi.';
    }
    if ($f['rekomendasi_rawat_inap'] && $f['alasan_rawat_inap'] === '' && $aksi !== 'selesai') {
        $errors['alasan_rawat_inap'] = 'Alasan rekomendasi rawat inap wajib diisi bila rawat inap direkomendasikan.';
    }
    if (!$f['rekomendasi_rawat_inap']) $f['alasan_rawat_inap'] = '';

    // --- tindakan yang dikonfirmasi dokter: harus ada di master layanan tambahan ---
    $tindakanDipilih = array_values(array_unique(array_filter(array_map('intval', (array)($_POST['sublayanan_tindakan'] ?? [])), fn($v) => $v > 0)));
    $idMaster = array_map(fn($x) => (int)$x['id'], $subOpsi);
    foreach ($tindakanDipilih as $tid) {
        if (!in_array($tid, $idMaster, true)) { $errors['sublayanan_tindakan'] = 'Tindakan yang dipilih tidak ditemukan. Pilih dari daftar.'; break; }
    }

    // --- baris resep ---
    $oids = (array)($_POST['obat_id'] ?? []); $jmls = (array)($_POST['jumlah'] ?? []); $atrs = (array)($_POST['aturan_pakai'] ?? []);
    $items = bacaBarisResep($obatById, $oids, $jmls, $atrs, $errors, (array)($_POST['dosis'] ?? []), (array)($_POST['durasi'] ?? []));
    $resepItems = [];
    foreach ($items as $it) $resepItems[] = ['obat_id' => $it['obat_id'], 'jumlah' => $it['jumlah'], 'aturan_pakai' => $it['aturan_pakai'], 'dosis' => $it['dosis'], 'durasi' => $it['durasi'], 'nama_obat_snapshot' => $obatById[$it['obat_id']]['nama_obat']];

    // Kiriman ganda (tombol ditekan berulang): token hanya berlaku sekali
    if (empty($errors) && !formTokenPakai($_POST['form_token'] ?? '')) {
        flash('info', 'Formulir ini sudah dikirim sebelumnya. Permintaan ganda diabaikan.');
        redirect('dokter/pemeriksaan/form.php?pendaftaran_id=' . $id);
    }

    if (empty($errors)) {
        try {
            $db->beginTransaction();
            $kunci = $db->prepare("SELECT status_pendaftaran FROM pendaftaran WHERE id_pendaftaran = ? FOR UPDATE");
            $kunci->execute([$id]);
            if ($kunci->fetchColumn() !== 'Sedang Diperiksa') {
                $db->rollBack();
                flash('danger', 'Status pasien sudah berubah. Rekam medis tidak dapat disimpan.');
                redirect('dokter/pemeriksaan/form.php?pendaftaran_id=' . $id);
            }

            $db->prepare("UPDATE rekam_medis SET keluhan_utama = ?, diagnosis = ?, diagnosis_banding = ?, riwayat_alergi = ?, rencana_terapi = ?, tindakan = ?, catatan = ? WHERE id_rme = ?")
               ->execute([$f['keluhan_utama'] ?: null, $f['diagnosis'] ?: null, $f['diagnosis_banding'] ?: null, $f['riwayat_alergi'] ?: null,
                          gabungRencanaTerapi($f['rencana_terapi'], $f['alasan_rawat_inap']) ?: null, $f['tindakan'] ?: null, $f['catatan'] ?: null, $pd['rm_id']]);

            $galatTindakan = simpanTindakanDokter($db, $id, $tindakanDipilih, $karyawanId);
            if ($galatTindakan) throw new RuntimeException($galatTindakan);
            $resepId = simpanResepDokter($db, (int)$pd['rm_id'], $dokterId, array_values($items), $aksi === 'selesai');

            $statusBaru = null;
            if ($aksi === 'selesai') {
                // rekomendasi rawat inap -> admin pilih kamar; ada resep -> farmasi; selainnya -> langsung tagihan
                $statusBaru = $f['rekomendasi_rawat_inap'] ? 'Rawat Inap' : ($resepId ? 'Menunggu Obat' : 'Menunggu Pembayaran');
                $upd = $db->prepare("UPDATE pendaftaran SET status_pendaftaran = ?, jenis_pelayanan = ? WHERE id_pendaftaran = ? AND status_pendaftaran = 'Sedang Diperiksa'");
                $upd->execute([$statusBaru, $f['rekomendasi_rawat_inap'] ? 'Rawat Inap' : 'Rawat Jalan', $id]);
                if ($upd->rowCount() === 0) throw new RuntimeException('status berubah');
                if ($statusBaru === 'Menunggu Pembayaran') buatTagihan($id);
            }
            $db->commit();
        } catch (Throwable $e) {
            if ($db->inTransaction()) $db->rollBack();
            error_log('pemeriksaan dokter gagal: ' . $e->getMessage());
            flash('danger', 'Rekam medis gagal disimpan. Silakan coba lagi.');
            redirect('dokter/pemeriksaan/form.php?pendaftaran_id=' . $id);
        }

        auditLog($aksi === 'selesai' ? 'Menyelesaikan pemeriksaan dokter (RME final)' : 'Menyimpan draft RME',
                 ($statusBaru ? "status: $statusBaru, " : '') . 'antrean ' . $pd['no_antrean'], 'rekam_medis', $pd['rm_id']);

        if ($aksi === 'selesai') {
            if (!empty($resepId)) {
                $nmDok = $db->prepare("SELECT nama FROM karyawan WHERE kode_karyawan = ?"); $nmDok->execute([$karyawanId]);
                broadcastNotifikasi('Resep Baru', 'Resep baru dari ' . $nmDok->fetchColumn() . " untuk pasien {$pd['nama_pasien']} ({$pd['no_antrean']}).", ['apoteker']);
            }
            broadcastNotifikasi('Pemeriksaan Selesai', "Pasien {$pd['nama_pasien']} ({$pd['no_antrean']}) sudah selesai diperiksa." . ($statusBaru === 'Rawat Inap' ? ' Dokter merekomendasikan rawat inap.' : ''), ['admin']);
            flash('success', $statusBaru === 'Rawat Inap'
                ? 'Pemeriksaan selesai. Rekomendasi rawat inap diteruskan ke administrasi.' . (!empty($resepId) ? ' Resep dikirim ke farmasi.' : '')
                : ($statusBaru === 'Menunggu Obat' ? 'Pemeriksaan selesai. Resep dikirim ke farmasi.' : 'Pemeriksaan selesai. Pasien diteruskan ke pembayaran.'));
            redirect('dokter/antrean/index.php');
        }
        flash('success', 'Draft rekam medis tersimpan.');
        redirect('dokter/pemeriksaan/form.php?pendaftaran_id=' . $id);
    }
}

// Resep pengganti hanya ditawarkan bila resep terakhir dibatalkan dan tagihan belum lunas
$bolehPengganti = false;
if (!$bolehEdit && $rm && in_array($pd['status_pelayanan'], ['Menunggu Pembayaran', 'Rawat Inap'], true)) {
    $q1 = $db->prepare("SELECT COUNT(*) FROM resep WHERE id_rme = ? AND status_resep IN ('Draft','Menunggu','Diproses','Selesai')"); $q1->execute([$rm['id']]);
    $q2 = $db->prepare("SELECT COUNT(*) FROM tagihan WHERE id_pendaftaran = ? AND status_tagihan = 'Lunas'"); $q2->execute([$id]);
    $bolehPengganti = ((int)$q1->fetchColumn() === 0 && (int)$q2->fetchColumn() === 0 && $resepAda && $resepAda['status'] === 'Dibatalkan');
}

$riwayat = ambilRiwayatRme($pd['pasien_id'], null, null, $id, 5);
auditLog('Membuka pemeriksaan & riwayat RME pasien', $pd['no_rm'], 'pasien', $pd['pasien_id']);

$pageTitle = 'Pemeriksaan Dokter';
$activeMenu = 'antrean';
