<?php
requirePost('dokter/antrean/index.php');
verifyCsrf();

$db = getDB();
$id = (int)($_POST['id'] ?? 0);
$dokterId = idDokterLogin();   // kode_dokter

$stmt = $db->prepare("SELECT id_pendaftaran, id_pelayanan, kode_dokter, no_antrean FROM pendaftaran WHERE id_pendaftaran = ?");
$stmt->execute([$id]);
$pd = $stmt->fetch();
if (!$pd) { flash('danger', 'Data pendaftaran tidak ditemukan.'); redirect('dokter/antrean/index.php'); }
// Dokter hanya boleh memulai pasien dari pelayanan yang ia tangani (tabel dokter_pelayanan)
// Bila pasien memilih dokter tertentu saat pendaftaran, hanya dokter itu yang boleh memulai pemeriksaan
if ($dokterId === '' || !dokterMelayani($dokterId, $pd['id_pelayanan']) || ($pd['kode_dokter'] !== null && strcasecmp((string)$pd['kode_dokter'], $dokterId) !== 0)) {
    auditLog('Dokter mencoba memeriksa pasien di luar pelayanannya', null, 'pendaftaran', $id);
    flash('danger', 'Pasien ini bukan pasien Anda.');
    redirect('dokter/antrean/index.php');
}

try {
    $db->beginTransaction();
    // Hanya pasien yang pengkajiannya selesai (Menunggu Dokter); dokter pertama yang menekan "Periksa" menjadi dokter pemeriksa.
    $upd = $db->prepare("UPDATE pendaftaran SET status_pendaftaran = 'Sedang Diperiksa' WHERE id_pendaftaran = ? AND status_pendaftaran = 'Menunggu Dokter'");
    $upd->execute([$id]);
    if ($upd->rowCount() === 0) {
        $db->rollBack();
        flash('warning', 'Pasien ini tidak dalam status menunggu dokter (mungkin sudah diambil dokter lain).');
        redirect('dokter/antrean/index.php');
    }
    // Buat rekam medis (satu per pendaftaran) dengan dokter pemeriksa, lalu hubungkan ke pendaftaran & pengkajian.
    $db->prepare("INSERT INTO rekam_medis (id_pendaftaran, kode_dokter, tanggal_rme, keluhan_utama)
                  SELECT ?, ?, NOW(), (SELECT keluhan_utama FROM pengkajian WHERE id_pendaftaran = ?)")->execute([$id, $dokterId, $id]);
    $rmeId = (int)$db->lastInsertId();
    $db->prepare("UPDATE pendaftaran SET id_rme = ? WHERE id_pendaftaran = ?")->execute([$rmeId, $id]);
    $db->prepare("UPDATE pengkajian SET id_rme = ? WHERE id_pendaftaran = ?")->execute([$rmeId, $id]);
    $db->commit();
} catch (Throwable $e) {
    if ($db->inTransaction()) $db->rollBack();
    error_log('mulai pemeriksaan gagal: ' . $e->getMessage());
    flash('danger', 'Pemeriksaan gagal dimulai. Silakan coba lagi.');
    redirect('dokter/antrean/index.php');
}
auditLog('Mulai pemeriksaan dokter', 'antrean ' . $pd['no_antrean'], 'pendaftaran', $id);
redirect('dokter/pemeriksaan/form.php?pendaftaran_id=' . $id);
