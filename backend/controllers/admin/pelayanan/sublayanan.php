<?php
/** Kelola layanan tambahan (tabel layanan_tambahan): tindakan di luar tarif pelayanan. */

$db = getDB();
$errors = [];
$d = ['nama' => '', 'tarif' => '0', 'keterangan' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();
    $aksi = $_POST['aksi'] ?? '';
    if ($aksi === 'tambah') {
        foreach ($d as $k => $v) $d[$k] = trim((string)($_POST[$k] ?? ''));
        tambahGalat($errors, 'nama', v_teks($d['nama'], 'Nama layanan tambahan', true, 2, 100));
        tambahGalat($errors, 'keterangan', v_teks($d['keterangan'], 'Keterangan', false, 0, 255));
        [$tarif, $gt] = v_nominal($d['tarif'], 'Tarif tindakan', true, 100000000);
        tambahGalat($errors, 'tarif', $gt);
        if (!$errors) {
            try {
                $db->prepare("INSERT INTO layanan_tambahan (nama_layanan, tarif, keterangan) VALUES (?,?,?)")->execute([$d['nama'], $tarif, $d['keterangan'] ?: null]);
                auditLog('Menambah layanan tambahan', $d['nama'], 'layanan_tambahan', $db->lastInsertId());
                flash('success', 'Layanan tambahan berhasil ditambahkan.');
                redirect('admin/pelayanan/sublayanan.php');
            } catch (PDOException $e) {
                if ($e->getCode() === '23000') $errors['nama'] = 'Layanan tambahan dengan nama ini sudah ada.';
                else { error_log('tambah layanan tambahan: ' . $e->getMessage()); $errors[] = 'Gagal menyimpan layanan tambahan.'; }
            }
        }
    } elseif ($aksi === 'ubah') {
        $sid = (int)($_POST['id'] ?? 0);
        [$tarif, $gt] = v_nominal(trim((string)($_POST['tarif'] ?? '')), 'Tarif tindakan', true, 100000000);
        $ket = trim((string)($_POST['keterangan'] ?? ''));
        tambahGalat($errors, 'tarif_' . $sid, $gt);
        tambahGalat($errors, 'tarif_' . $sid, v_teks($ket, 'Keterangan', false, 0, 255));
        if (!$errors) {
            // Tarif baru hanya berlaku untuk tindakan berikutnya; tagihan lama memakai harga yang sudah tersimpan di detil_tagihan.
            $db->prepare("UPDATE layanan_tambahan SET tarif = ?, keterangan = ? WHERE id_layanan_tambahan = ?")->execute([$tarif, $ket ?: null, $sid]);
            auditLog('Mengubah layanan tambahan', "id $sid tarif $tarif", 'layanan_tambahan', $sid);
            flash('success', 'Layanan tambahan diperbarui.');
            redirect('admin/pelayanan/sublayanan.php');
        }
    } elseif ($aksi === 'hapus') {
        $sid = (int)($_POST['id'] ?? 0);
        $pakai = $db->prepare("SELECT COUNT(*) FROM detil_tagihan WHERE id_layanan_tambahan = ?");
        $pakai->execute([$sid]);
        if ((int)$pakai->fetchColumn() > 0) {
            flash('danger', 'Layanan tambahan ini sudah dipakai pada tagihan sehingga tidak dapat dihapus.');
        } else {
            $db->prepare("DELETE FROM layanan_tambahan WHERE id_layanan_tambahan = ?")->execute([$sid]);
            auditLog('Menghapus layanan tambahan', "id $sid", 'layanan_tambahan', $sid);
            flash('success', 'Layanan tambahan dihapus.');
        }
        redirect('admin/pelayanan/sublayanan.php');
    }
}

$subList = $db->query("SELECT id_layanan_tambahan AS id, nama_layanan AS nama, tarif, keterangan FROM layanan_tambahan ORDER BY nama_layanan")->fetchAll();

$pageTitle = 'Kelola Layanan Tambahan';
$activeMenu = 'pelayanan';
