<?php
requirePost('admin/pendaftaran/index.php');
verifyCsrf();

$db = getDB();
$id = (int)($_POST['id'] ?? 0);
$statusBaru = $_POST['status'] ?? '';

// Perpindahan status yang masuk akal saja
// Pengkajian dikerjakan petugas pengkajian, pemeriksaan dikerjakan dokter.
// Admin hanya: membatalkan salah daftar (sebelum pengkajian).
// Status berikutnya diatur otomatis: dokter (pemeriksaan), apoteker (obat), pembayaran (lunas).
$transisi = [
    'Menunggu Pengkajian' => ['Dibatalkan'],
];

$stmt = $db->prepare("SELECT id_pendaftaran AS id, status_pendaftaran FROM pendaftaran WHERE id_pendaftaran = ?");
$stmt->execute([$id]);
$pd = $stmt->fetch();
if (!$pd) { flash('danger', 'Data pendaftaran tidak ditemukan.'); redirect('admin/pendaftaran/index.php'); }

$asal = $pd['status_pendaftaran'];

// Begitu pasien berstatus "Rawat Inap", perubahan status selanjutnya wajib lewat
// menu Rawat Inap (tandai keluar), supaya data kamar & tanggal keluar konsisten.
if ($asal === 'Rawat Inap') {
    flash('danger', 'Pasien ini sedang rawat inap. Gunakan menu Rawat Inap (tandai keluar) untuk menyelesaikan statusnya.');
    redirect('admin/pendaftaran/index.php');
}
if (!isset($transisi[$asal]) || !in_array($statusBaru, $transisi[$asal], true)) {
    flash('danger', "Perubahan status dari \"$asal\" ke \"$statusBaru\" tidak diizinkan.");
    redirect('admin/pendaftaran/index.php');
}

// Pasien tidak boleh diselesaikan / dirawat inapkan tanpa rekam medis kunjungan ini
if (in_array($statusBaru, ['Selesai', 'Rawat Inap'], true)) {
    $cek = $db->prepare("SELECT COUNT(*) FROM rekam_medis WHERE id_pendaftaran = ?");
    $cek->execute([$id]);
    if ((int)$cek->fetchColumn() === 0) {
        flash('danger', 'Rekam medis kunjungan ini belum diisi. Isi pemeriksaan (RME) terlebih dahulu.');
        redirect('admin/pendaftaran/index.php');
    }
}

try {
    $db->beginTransaction();
    // WHERE status = asal: klik ganda / dua admin tidak memproses dua kali
    $upd = $db->prepare("UPDATE pendaftaran SET status_pendaftaran = ? WHERE id_pendaftaran = ? AND status_pendaftaran = ?");
    $upd->execute([$statusBaru, $id, $asal]);
    if ($upd->rowCount() === 0) {
        $db->rollBack();
        flash('warning', 'Status pendaftaran sudah berubah. Muat ulang halaman.');
        redirect('admin/pendaftaran/index.php');
    }
    if ($statusBaru === 'Selesai') {
        // otomatis buat tagihan (Belum Lunas) jika belum ada
        buatPembayaranOtomatis($id);
    }
    $db->commit();
} catch (Throwable $e) {
    if ($db->inTransaction()) $db->rollBack();
    error_log('ubah_status gagal: ' . $e->getMessage());
    flash('danger', 'Gagal mengubah status. Silakan coba lagi.');
    redirect('admin/pendaftaran/index.php');
}

auditLog("Ubah status pendaftaran: $asal -> $statusBaru", null, 'pendaftaran', $id);
flash('success', "Status pendaftaran diubah menjadi $statusBaru.");
redirect('admin/pendaftaran/index.php');
