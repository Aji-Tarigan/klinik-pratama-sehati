<?php
$db = getDB();
$id = bersihKode($_GET['id'] ?? '');
$stmt = $db->prepare("SELECT *, no_rm AS id FROM pasien WHERE no_rm = ?");
$stmt->execute([$id]);
$pasien = $stmt->fetch();
if (!$pasien) { flash('danger', 'Data pasien tidak ditemukan.'); redirect('admin/pasien/index.php'); }

$errors = [];
$data = $pasien;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();
    foreach (['nama_pasien', 'nik', 'tanggal_lahir', 'jenis_kelamin', 'alamat', 'no_hp'] as $k) {
        $data[$k] = trim((string)($_POST[$k] ?? ''));
    }
    $errors = validasiPasien($data, $id);

    if (empty($errors)) {
        try {
            $stmt = $db->prepare("UPDATE pasien SET nama_pasien=?, nik=?, tanggal_lahir=?, jenis_kelamin=?, alamat=?, no_hp=? WHERE no_rm=?");
            $stmt->execute([$data['nama_pasien'], $data['nik'], $data['tanggal_lahir'], $data['jenis_kelamin'], $data['alamat'], $data['no_hp'], $id]);
            auditLog('Mengubah data pasien', $pasien['no_rm'] . ' - ' . $data['nama_pasien'], 'pasien', $id);
            flash('success', 'Data pasien berhasil diperbarui.');
            redirect('admin/pasien/index.php');
        } catch (PDOException $ex) {
            if ($ex->getCode() === '23000') $errors['nik'] = 'NIK sudah dipakai pasien lain.';
            else { error_log('edit pasien gagal: ' . $ex->getMessage()); $errors[] = 'Data pasien gagal disimpan. Silakan coba lagi.'; }
        }
    }
}

$pageTitle = 'Edit Pasien';
$activeMenu = 'pasien';
