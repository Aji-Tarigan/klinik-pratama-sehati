<?php
$errors = [];
$d = ['nama_terapi' => '', 'kategori' => '', 'tarif' => '0', 'keterangan' => ''];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();
    foreach ($d as $k => $v) $d[$k] = trim((string)($_POST[$k] ?? ''));
    tambahGalat($errors, 'nama_terapi', v_teks($d['nama_terapi'], 'Nama pelayanan', true, 2, 100));
    tambahGalat($errors, 'kategori', v_teks($d['kategori'], 'Kategori', false, 0, 50));
    tambahGalat($errors, 'keterangan', v_teks($d['keterangan'], 'Keterangan', false, 0, 255));
    [$tarif, $galatTarif] = v_nominal($d['tarif'], 'Tarif pelayanan', true, 100000000);
    tambahGalat($errors, 'tarif', $galatTarif);
    if (!isset($errors['nama_terapi'])) {
        $cek = getDB()->prepare("SELECT COUNT(*) FROM pelayanan WHERE LOWER(nama_terapi) = LOWER(?)");
        $cek->execute([$d['nama_terapi']]);
        if ((int)$cek->fetchColumn() > 0) $errors['nama_terapi'] = 'Pelayanan dengan nama ini sudah ada.';
    }
    if (empty($errors)) {
        if (!formTokenPakai($_POST['form_token'] ?? '')) {
            flash('warning', 'Formulir ini sudah dikirim sebelumnya. Data tidak disimpan dua kali.');
            redirect('admin/pelayanan/index.php');
        }
        $db = getDB();
        $stmt = $db->prepare("INSERT INTO pelayanan (nama_terapi, kategori, tarif, keterangan) VALUES (?,?,?,?)");
        $stmt->execute([$d['nama_terapi'], $d['kategori'] ?: null, $tarif, $d['keterangan'] ?: null]);
        auditLog('Menambah pelayanan', $d['nama_terapi'], 'pelayanan', $db->lastInsertId());
        flash('success', 'Pelayanan berhasil ditambahkan.');
        redirect('admin/pelayanan/index.php');
    }
}

$pageTitle = 'Tambah Pelayanan';
$activeMenu = 'pelayanan';
