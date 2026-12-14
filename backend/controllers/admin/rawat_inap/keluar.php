<?php
requirePost('admin/rawat_inap/index.php');
verifyCsrf();

$db = getDB();
$id = (int)($_POST['id'] ?? 0);

$stmt = $db->prepare("SELECT ri.id_rawat_inap AS id, ri.id_pendaftaran AS pendaftaran_id, ri.nomor_kamar, ri.status_rawat_inap, CONCAT(k.nomor_kamar, ' - ', k.nama_ruangan) AS kamar FROM rawat_inap ri JOIN kamar k ON k.nomor_kamar = ri.nomor_kamar WHERE ri.id_rawat_inap = ?");
$stmt->execute([$id]);
$ri = $stmt->fetch();
if (!$ri) { flash('danger', 'Data rawat inap tidak ditemukan.'); redirect('admin/rawat_inap/index.php'); }
if ($ri['status_rawat_inap'] !== 'Dirawat') { flash('warning', 'Pasien ini sudah tercatat keluar.'); redirect('admin/rawat_inap/index.php'); }

// Keputusan klinis ada pada dokter: admin hanya memproses administrasi SETELAH dokter menyatakan Boleh Pulang
if (!bolehPulang($id)) {
    flash('danger', 'Dokter belum menyatakan pasien boleh pulang. Kepulangan baru dapat diproses setelah keputusan dokter pada evaluasi rawat inap.');
    redirect('admin/rawat_inap/index.php');
}

// Obat pasien harus sudah diserahkan/dibatalkan sebelum pulang (agar tagihan lengkap)
$pend = $db->prepare("SELECT COUNT(*) FROM resep r JOIN rekam_medis rm ON rm.id_rme = r.id_rme WHERE rm.id_pendaftaran = ? AND r.status_resep IN ('Menunggu','Diproses')");
$pend->execute([$ri['pendaftaran_id']]);
if ((int)$pend->fetchColumn() > 0) {
    flash('danger', 'Pasien masih memiliki resep yang belum diserahkan apoteker. Selesaikan atau batalkan resep terlebih dahulu.');
    redirect('admin/rawat_inap/index.php');
}

try {
    $db->beginTransaction();
    // Riwayat rawat inap tetap tersimpan (baris tidak dihapus). Guard IS NULL mencegah proses ganda.
    $upd = $db->prepare("UPDATE rawat_inap SET tanggal_keluar = CURDATE(), status_rawat_inap = 'Selesai', kondisi_keluar = ? WHERE id_rawat_inap = ? AND status_rawat_inap = 'Dirawat'");
    $ev = keputusanTerakhir($id);
    $upd->execute([$ev ? mb_substr((string)$ev['hasil_evaluasi'], 0, 255) : null, $id]);
    if ($upd->rowCount() === 0) {
        $db->rollBack();
        flash('warning', 'Pasien ini sudah tercatat keluar.');
        redirect('admin/rawat_inap/index.php');
    }
    // Jadwal pemberian obat yang belum dilaksanakan ditutup (tidak dihapus) saat episode berakhir
    $db->prepare("UPDATE observasi_rawat_inap SET status_catatan = 'Dibatalkan', keterangan_tindak = 'Episode rawat inap ditutup', waktu_tindak = NOW() WHERE id_rawat_inap = ? AND jenis_observasi = 'Jadwal Obat' AND status_catatan IN ('Menunggu','Ditunda')")->execute([$id]);
    // Kapasitas kamar otomatis berkurang (terisi = rawat_inap berstatus Dirawat)
    // Pasien lanjut ke Menunggu Pembayaran + tagihan otomatis (hari rawat x tarif kamar).
    selesaikanPendaftaran($ri['pendaftaran_id']);
    $db->commit();
} catch (Throwable $e) {
    if ($db->inTransaction()) $db->rollBack();
    error_log('rawat_inap keluar gagal: ' . $e->getMessage());
    flash('danger', 'Gagal memproses pasien keluar. Silakan coba lagi.');
    redirect('admin/rawat_inap/index.php');
}

auditLog('Pasien rawat inap keluar', 'kamar: ' . $ri['kamar'], 'rawat_inap', $id);
flash('success', 'Pasien ditandai keluar. Tagihan dibuat dan pasien menunggu pembayaran. Kamar kini tersedia kembali.');
redirect('admin/rawat_inap/index.php');
