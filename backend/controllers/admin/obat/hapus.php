<?php
// ERD tidak memiliki status aktif/nonaktif untuk obat; obat yang belum pernah dipakai dapat dihapus.
requirePost('admin/obat/index.php');
verifyCsrf();

$db = getDB();
$id = bersihKode($_POST['id'] ?? '');
$stmt = $db->prepare("SELECT kode_obat, nama_obat FROM obat WHERE kode_obat = ?");
$stmt->execute([$id]);
$row = $stmt->fetch();
if (!$row) { flash('danger', 'Data obat tidak ditemukan.'); redirect('admin/obat/index.php'); }

$dipakai = 0;
foreach (["SELECT COUNT(*) FROM detail_resep WHERE kode_obat = ?", "SELECT COUNT(*) FROM detil_tagihan WHERE kode_obat = ?", "SELECT COUNT(*) FROM observasi_rawat_inap WHERE kode_obat = ?",
          "SELECT COUNT(*) FROM mutasi_obat WHERE kode_obat = ? AND (keterangan IS NULL OR keterangan <> 'Stok awal')"] as $sql) {
    $q = $db->prepare($sql); $q->execute([$id]); $dipakai += (int)$q->fetchColumn();
}
if ($dipakai > 0) {
    flash('danger', "Obat {$row['nama_obat']} sudah memiliki riwayat pemakaian/mutasi stok sehingga tidak dapat dihapus.");
    redirect('admin/obat/index.php');
}
try {
    $db->beginTransaction();
    $db->prepare("DELETE FROM mutasi_obat WHERE kode_obat = ?")->execute([$id]);   // hanya baris 'Stok awal'
    $db->prepare("DELETE FROM obat WHERE kode_obat = ?")->execute([$id]);
    $db->commit();
} catch (Throwable $e) {
    if ($db->inTransaction()) $db->rollBack();
    error_log('hapus obat gagal: ' . $e->getMessage());
    flash('danger', 'Obat gagal dihapus.');
    redirect('admin/obat/index.php');
}
auditLog('Menghapus obat', $row['nama_obat'], 'obat', $id);
flash('success', "Obat {$row['nama_obat']} dihapus.");
redirect('admin/obat/index.php');
