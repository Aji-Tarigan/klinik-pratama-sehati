<?php
/** Jaring pengaman: membuat tagihan untuk pendaftaran yang belum punya tagihan (POST + CSRF). */

requirePost('admin/pembayaran/index.php');
verifyCsrf();

$db = getDB();
$pid = (int)($_POST['pendaftaran_id'] ?? 0);
$stmt = $db->prepare("SELECT status_pendaftaran FROM pendaftaran WHERE id_pendaftaran = ?");
$stmt->execute([$pid]);
$st = $stmt->fetchColumn();
if (!$st || !in_array($st, ['Menunggu Pembayaran', 'Selesai'], true)) {
    flash('danger', 'Tagihan hanya dapat dibuat untuk pasien yang menunggu pembayaran / sudah selesai.');
    redirect('admin/pembayaran/index.php');
}
$id = buatTagihan($pid);
if ($id) { flash('success', 'Tagihan dibuat berstatus Belum Lunas.'); redirect('admin/pembayaran/edit.php?id=' . $id); }
flash('warning', 'Pendaftaran ini sudah memiliki tagihan.');
redirect('admin/pembayaran/index.php');
