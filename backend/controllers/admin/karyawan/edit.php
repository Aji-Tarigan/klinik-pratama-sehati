<?php
$db = getDB();
$id = bersihKode($_GET['id'] ?? '');
$stmt = $db->prepare("SELECT k.*, k.kode_karyawan AS id, d.kategori_dokter FROM karyawan k LEFT JOIN dokter d ON d.kode_karyawan = k.kode_karyawan WHERE k.kode_karyawan = ?");
$stmt->execute([$id]);
$k = $stmt->fetch();
if (!$k) { flash('danger', 'Data karyawan tidak ditemukan.'); redirect('admin/karyawan/index.php'); }

$errors = [];
$data = $k;
$data['kategori_dokter'] = (string)($k['kategori_dokter'] ?? '');
$pelayananDipilih = pelayananIdKaryawan($id);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();
    foreach (['nama', 'no_hp', 'jabatan', 'kategori_dokter'] as $f) $data[$f] = trim((string)($_POST[$f] ?? ''));
    $pelayananDipilih = array_map('intval', (array)($_POST['pelayanan'] ?? []));
    $errors = validasiKaryawan($data, $id);
    $idPelayanan = [];
    if ($data['jabatan'] === 'Dokter') {
        [$idPelayanan, $galatPl] = validasiPelayananDokter($pelayananDipilih);
        tambahGalat($errors, 'pelayanan', $galatPl);
    }

    // Dokter yang sudah memiliki rekam medis / resep tidak boleh berganti jabatan (riwayat medis tetap terkait ke dokter)
    if (!isset($errors['jabatan']) && $k['jabatan'] === 'Dokter' && $data['jabatan'] !== 'Dokter') {
        $q = $db->prepare("SELECT (SELECT COUNT(*) FROM rekam_medis rm JOIN dokter d ON d.kode_karyawan = rm.kode_dokter WHERE d.kode_karyawan = ?)
                                + (SELECT COUNT(*) FROM resep r JOIN dokter d ON d.kode_karyawan = r.kode_dokter WHERE d.kode_karyawan = ?)");
        $q->execute([$id, $id]);
        if ((int)$q->fetchColumn() > 0) $errors['jabatan'] = 'Dokter ini sudah memiliki rekam medis/resep sehingga jabatannya tidak dapat diubah. Nonaktifkan saja bila sudah tidak bertugas.';
    }

    if (empty($errors)) {
        try {
            $db->beginTransaction();
            $stmt = $db->prepare("UPDATE karyawan SET nama=?, no_hp=?, jabatan=?, kategori=? WHERE kode_karyawan=?");
            $stmt->execute([$data['nama'], $data['no_hp'], $data['jabatan'], kategoriUntukJabatan($data['jabatan']), $id]);
            if ($data['jabatan'] === 'Dokter') simpanPelayananDokter($db, $id, $idPelayanan);
            else $db->prepare("DELETE dp FROM dokter_pelayanan dp JOIN dokter d ON d.kode_karyawan = dp.kode_dokter WHERE d.kode_karyawan = ?")->execute([$id]);
            $db->commit();
            auditLog('Mengubah karyawan', $data['nama'] . ' (' . $data['jabatan'] . ')', 'karyawan', $id);
            flash('success', 'Data karyawan berhasil diperbarui.');
            redirect('admin/karyawan/index.php');
        } catch (PDOException $ex) {
            if ($db->inTransaction()) $db->rollBack();
            error_log('edit karyawan gagal: ' . $ex->getMessage());
            $errors[] = 'Data karyawan gagal disimpan. Silakan coba lagi.';
        }
    }
}

$daftarPelayanan = daftarPelayananAktif();
$kategoriSaran = getDB()->query("SELECT DISTINCT kategori_dokter FROM dokter WHERE kategori_dokter IS NOT NULL AND kategori_dokter <> '' ORDER BY kategori_dokter")->fetchAll(PDO::FETCH_COLUMN);

$pageTitle = 'Edit Karyawan';
$activeMenu = 'karyawan';
