<?php
$errors = [];
$modeEdit = false;
$data = ['nama_obat' => '', 'jenis' => '', 'bentuk' => '', 'satuan' => '', 'harga_satuan' => '0', 'stok' => '0', 'stok_minimum' => '10', 'tanggal_kedaluwarsa' => '', 'keterangan' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();
    foreach ($data as $k => $v) $data[$k] = trim((string)($_POST[$k] ?? ''));
    $db = getDB();

    tambahGalat($errors, 'nama_obat', v_teks($data['nama_obat'], 'Nama obat', true, 2, 100));
    tambahGalat($errors, 'jenis', v_teks($data['jenis'], 'Jenis obat', true, 2, 50));
    tambahGalat($errors, 'bentuk', v_pilihan($data['bentuk'], 'Bentuk obat', BENTUK_OBAT));
    tambahGalat($errors, 'satuan', v_teks($data['satuan'], 'Satuan stok', true, 2, 30));
    [$hargaSatuan, $gHarga] = v_nominal($data['harga_satuan'], 'Harga satuan', true, 100000000);
    tambahGalat($errors, 'harga_satuan', $gHarga);
    tambahGalat($errors, 'stok', v_angka_bulat($data['stok'], 'Stok awal', 0, 9999999));
    tambahGalat($errors, 'stok_minimum', v_angka_bulat($data['stok_minimum'], 'Stok minimum', 0, 9999999));
    tambahGalat($errors, 'tanggal_kedaluwarsa', v_tanggal($data['tanggal_kedaluwarsa'], 'Tanggal kedaluwarsa', true, date('Y-m-d'), '2100-12-31'));
    tambahGalat($errors, 'keterangan', v_teks($data['keterangan'], 'Keterangan', false, 0, 255));

    if (!isset($errors['nama_obat']) && !isset($errors['satuan'])) {
        $dup = $db->prepare("SELECT kode_obat FROM obat WHERE LOWER(nama_obat) = LOWER(?) AND LOWER(COALESCE(satuan,'')) = LOWER(?) LIMIT 1");
        $dup->execute([$data['nama_obat'], $data['satuan']]);
        if ($kd = $dup->fetchColumn()) $errors['nama_obat'] = "Obat dengan nama dan satuan yang sama sudah ada (kode $kd).";
    }

    if (empty($errors)) {
        if (!formTokenPakai($_POST['form_token'] ?? '')) {
            flash('warning', 'Formulir ini sudah dikirim sebelumnya. Data tidak disimpan dua kali.');
            redirect('admin/obat/index.php');
        }
        $stok = (int)$data['stok'];
        try {
            $db->beginTransaction();
            $kode = null;
            $obatBaruId = simpanDenganRetry(function () use ($db, $data, $stok, $hargaSatuan, &$kode) {
                $kode = generateKode('OB', 'obat', 'kode_obat');
                $stmt = $db->prepare("INSERT INTO obat (kode_obat, nama_obat, jenis, bentuk, satuan, harga_satuan, stok, tanggal_kedaluwarsa, stok_minimum, keterangan) VALUES (?,?,?,?,?,?,?,?,?,?)");
                $stmt->execute([$kode, $data['nama_obat'], $data['jenis'], $data['bentuk'], $data['satuan'], $hargaSatuan, $stok, $data['tanggal_kedaluwarsa'], (int)$data['stok_minimum'], $data['keterangan'] ?: null]);
                return $kode;
            });
            if ($stok > 0) catatStok($db, $obatBaruId, 'Masuk', $stok, 'Stok awal');
            $db->commit();
        } catch (Throwable $e) {
            if ($db->inTransaction()) $db->rollBack();
            error_log('tambah obat gagal: ' . $e->getMessage());
            $errors[] = 'Obat gagal disimpan. Silakan coba lagi.';
        }
        if (empty($errors)) {
            auditLog('Menambah obat', "$kode - {$data['nama_obat']}", 'obat', $obatBaruId);
            flash('success', "Obat berhasil ditambahkan dengan kode $kode.");
            redirect('admin/obat/index.php');
        }
    }
}

$pageTitle = 'Tambah Obat';
$activeMenu = 'obat';
