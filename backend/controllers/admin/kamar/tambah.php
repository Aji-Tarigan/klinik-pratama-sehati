<?php
$db = getDB();
$errors = [];
$d = ['nomor_kamar' => '', 'nama_ruangan' => '', 'kapasitas' => '1', 'harga_per_hari' => '0'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();
    foreach ($d as $k => $v) $d[$k] = trim((string)($_POST[$k] ?? ''));
    tambahGalat($errors, 'nomor_kamar', v_teks($d['nomor_kamar'], 'Nomor kamar', true, 1, 20));
    tambahGalat($errors, 'nama_ruangan', v_teks($d['nama_ruangan'], 'Nama ruangan', true, 1, 100));
    tambahGalat($errors, 'kapasitas', v_angka_bulat($d['kapasitas'], 'Kapasitas', 1, 100));
    [$hargaHari, $gHarga] = v_nominal($d['harga_per_hari'], 'Harga per hari', true, 100000000);
    tambahGalat($errors, 'harga_per_hari', $gHarga);
    if (!isset($errors['nomor_kamar']) && bersihKode($d['nomor_kamar']) === '') $errors['nomor_kamar'] = 'Nomor kamar hanya boleh berisi huruf, angka, titik, minus, atau garis bawah (tanpa spasi), maksimal 20 karakter. Contoh: K-01.';
    if (!isset($errors['nomor_kamar'])) {
        $cek = $db->prepare("SELECT COUNT(*) FROM kamar WHERE nomor_kamar = ?"); $cek->execute([$d['nomor_kamar']]);
        if ((int)$cek->fetchColumn() > 0) $errors['nomor_kamar'] = 'Nomor kamar sudah dipakai.';
    }
    if (!$errors) {
        try {
            $db->prepare("INSERT INTO kamar (nomor_kamar, nama_ruangan, kapasitas, harga_per_hari) VALUES (?,?,?,?)")->execute([$d['nomor_kamar'], $d['nama_ruangan'], (int)$d['kapasitas'], $hargaHari]);
            auditLog('Menambah kamar', $d['nomor_kamar'] . ' - ' . $d['nama_ruangan'], 'kamar', $d['nomor_kamar']);
            flash('success', 'Kamar ditambahkan.'); redirect('admin/kamar/index.php');
        } catch (PDOException $e) { error_log('kamar gagal: ' . $e->getMessage()); $errors[] = 'Gagal menyimpan kamar.'; }
    }
}
$pageTitle = 'Tambah Kamar'; $activeMenu = 'kamar';
