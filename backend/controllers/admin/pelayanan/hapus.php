<?php
// ERD tidak memiliki status aktif/nonaktif untuk pelayanan; pelayanan yang belum pernah dipakai dapat dihapus.
requirePost('admin/pelayanan/index.php');
verifyCsrf();

$db = getDB();
$id = (int)($_POST['id'] ?? 0);
$stmt = $db->prepare("SELECT id_pelayanan, nama_terapi FROM pelayanan WHERE id_pelayanan = ?");
$stmt->execute([$id]);
$row = $stmt->fetch();
if (!$row) { flash('danger', 'Data pelayanan tidak ditemukan.'); redirect('admin/pelayanan/index.php'); }

$dipakai = 0;
foreach (["SELECT COUNT(*) FROM pendaftaran WHERE id_pelayanan = ?", "SELECT COUNT(*) FROM detil_tagihan WHERE id_pelayanan = ?"] as $sql) {
    $q = $db->prepare($sql); $q->execute([$id]); $dipakai += (int)$q->fetchColumn();
}
if ($dipakai > 0) {
    flash('danger', "Pelayanan {$row['nama_terapi']} sudah dipakai pada pendaftaran/tagihan sehingga tidak dapat dihapus.");
    redirect('admin/pelayanan/index.php');
}
$db->prepare("DELETE FROM pelayanan WHERE id_pelayanan = ?")->execute([$id]);   // dokter_pelayanan ikut terhapus (ON DELETE CASCADE)
auditLog('Menghapus pelayanan', $row['nama_terapi'], 'pelayanan', $id);
flash('success', "Pelayanan {$row['nama_terapi']} dihapus.");
redirect('admin/pelayanan/index.php');
