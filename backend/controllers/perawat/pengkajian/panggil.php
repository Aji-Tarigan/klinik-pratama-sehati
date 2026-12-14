<?php
requirePost('perawat/pengkajian/index.php');
verifyCsrf();

$db = getDB();
$id = (int)($_POST['id'] ?? 0);

$stmt = $db->prepare("SELECT pd.id_pendaftaran AS id, pd.no_antrean, pd.status_pendaftaran FROM pendaftaran pd WHERE pd.id_pendaftaran = ?");
$stmt->execute([$id]);
$pd = $stmt->fetch();
if (!$pd) { flash('danger', 'Data pendaftaran tidak ditemukan.'); redirect('perawat/pengkajian/index.php'); }

// WHERE status = Menunggu Pengkajian: dua petugas tidak bisa memanggil pasien yang sama
$upd = $db->prepare("UPDATE pendaftaran SET status_pendaftaran = 'Sedang Dikaji' WHERE id_pendaftaran = ? AND status_pendaftaran = 'Menunggu Pengkajian'");
$upd->execute([$id]);
if ($upd->rowCount() === 0) {
    flash('warning', 'Pasien ini sudah dipanggil atau statusnya sudah berubah.');
    redirect('perawat/pengkajian/index.php');
}

auditLog('Memanggil pasien untuk pengkajian', 'antrean ' . $pd['no_antrean'], 'pendaftaran', $id);
redirect('perawat/pengkajian/form.php?pendaftaran_id=' . $id);
