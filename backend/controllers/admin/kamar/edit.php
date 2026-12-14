<?php
$db = getDB();
$errors = [];
$id = bersihKode($_GET['id'] ?? $_POST['id'] ?? '');
$stmt = $db->prepare("SELECT *, nomor_kamar AS id FROM kamar WHERE nomor_kamar = ?"); $stmt->execute([$id]);
$kamar = $stmt->fetch();
if (!$kamar) { flash('danger', 'Kamar tidak ditemukan.'); redirect('admin/kamar/index.php'); }
$terisi = $db->prepare("SELECT COUNT(*) FROM rawat_inap WHERE nomor_kamar = ? AND status_rawat_inap = 'Dirawat'"); $terisi->execute([$id]);
$terisi = (int)$terisi->fetchColumn();
$d = ['nomor_kamar' => $kamar['nomor_kamar'], 'nama_ruangan' => $kamar['nama_ruangan'], 'kapasitas' => (string)$kamar['kapasitas'], 'harga_per_hari' => (string)(int)$kamar['harga_per_hari']];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();
    // nomor_kamar = Primary Key: tetap & tidak dapat diubah. Hanya nama ruangan dan kapasitas yang diubah.
    foreach (['nama_ruangan', 'kapasitas', 'harga_per_hari'] as $k) $d[$k] = trim((string)($_POST[$k] ?? ''));
    tambahGalat($errors, 'nama_ruangan', v_teks($d['nama_ruangan'], 'Nama ruangan', true, 1, 100));
    tambahGalat($errors, 'kapasitas', v_angka_bulat($d['kapasitas'], 'Kapasitas', 1, 100));
    [$hargaHari, $gHarga] = v_nominal($d['harga_per_hari'], 'Harga per hari', true, 100000000);
    tambahGalat($errors, 'harga_per_hari', $gHarga);
    if (!isset($errors['kapasitas']) && (int)$d['kapasitas'] < $terisi) $errors['kapasitas'] = "Kapasitas tidak boleh di bawah jumlah pasien yang sedang dirawat ($terisi).";
    if (!$errors) {
        try {
            $db->prepare("UPDATE kamar SET nama_ruangan=?, kapasitas=?, harga_per_hari=? WHERE nomor_kamar=?")->execute([$d['nama_ruangan'], (int)$d['kapasitas'], $hargaHari, $id]);
            if (abs($hargaHari - (float)$kamar['harga_per_hari']) > 0.001) segarkanSemuaTagihanBelumLunas();   // tagihan Belum Lunas mengikuti harga terbaru
            auditLog('Mengubah kamar', $d['nomor_kamar'] . ' - ' . $d['nama_ruangan'], 'kamar', $id);
            flash('success', 'Data kamar diperbarui.'); redirect('admin/kamar/index.php');
        } catch (PDOException $e) { error_log('kamar gagal: ' . $e->getMessage()); $errors[] = 'Gagal menyimpan kamar.'; }
    }
}
$pageTitle = 'Ubah Kamar'; $activeMenu = 'kamar';
