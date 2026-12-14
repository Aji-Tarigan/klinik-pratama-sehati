<?php
$db = getDB();
$id = (int)($_GET['id'] ?? 0);
$stmt = $db->prepare("SELECT *, id_pelayanan AS id FROM pelayanan WHERE id_pelayanan = ?");
$stmt->execute([$id]);
$p = $stmt->fetch();
if (!$p) { flash('danger', 'Data pelayanan tidak ditemukan.'); redirect('admin/pelayanan/index.php'); }

$errors = [];
$d = ['nama_terapi' => $p['nama_terapi'], 'kategori' => (string)$p['kategori'], 'tarif' => str_replace('.', ',', rtrim(rtrim((string)$p['tarif'], '0'), '.') ?: '0'), 'keterangan' => (string)$p['keterangan']];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();
    foreach ($d as $k => $v) $d[$k] = trim((string)($_POST[$k] ?? ''));
    tambahGalat($errors, 'nama_terapi', v_teks($d['nama_terapi'], 'Nama pelayanan', true, 2, 100));
    tambahGalat($errors, 'kategori', v_teks($d['kategori'], 'Kategori', false, 0, 50));
    tambahGalat($errors, 'keterangan', v_teks($d['keterangan'], 'Keterangan', false, 0, 255));
    [$tarif, $galatTarif] = v_nominal($d['tarif'], 'Tarif pelayanan', true, 100000000);
    tambahGalat($errors, 'tarif', $galatTarif);
    if (!isset($errors['nama_terapi'])) {
        $cek = $db->prepare("SELECT COUNT(*) FROM pelayanan WHERE LOWER(nama_terapi) = LOWER(?) AND id_pelayanan <> ?");
        $cek->execute([$d['nama_terapi'], $id]);
        if ((int)$cek->fetchColumn() > 0) $errors['nama_terapi'] = 'Pelayanan dengan nama ini sudah ada.';
    }
    if (empty($errors)) {
        $stmt = $db->prepare("UPDATE pelayanan SET nama_terapi=?, kategori=?, tarif=?, keterangan=? WHERE id_pelayanan=?");
        $stmt->execute([$d['nama_terapi'], $d['kategori'] ?: null, $tarif, $d['keterangan'] ?: null, $id]);
        auditLog('Mengubah pelayanan', $d['nama_terapi'] . ' tarif ' . $tarif, 'pelayanan', $id);
        flash('success', 'Data pelayanan berhasil diperbarui.');
        redirect('admin/pelayanan/index.php');
    }
}

$pageTitle = 'Edit Pelayanan';
$activeMenu = 'pelayanan';
