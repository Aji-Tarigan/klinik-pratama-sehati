<?php
$db = getDB();
$id = bersihKode($_GET['id'] ?? '');
$stmt = $db->prepare("SELECT *, kode_obat AS id FROM obat WHERE kode_obat = ?");
$stmt->execute([$id]);
$o = $stmt->fetch();
if (!$o) { flash('danger', 'Data obat tidak ditemukan.'); redirect('admin/obat/index.php'); }

$errors = [];
$modeEdit = true;
$data = $o;
foreach (['keterangan', 'jenis', 'bentuk', 'satuan'] as $k) $data[$k] = (string)($o[$k] ?? '');
$data['harga_satuan'] = (string)(int)$o['harga_satuan'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();
    foreach (['nama_obat', 'jenis', 'bentuk', 'satuan', 'harga_satuan', 'stok_minimum', 'tanggal_kedaluwarsa', 'keterangan', 'penyesuaian', 'alasan_penyesuaian'] as $k) {
        $data[$k] = trim((string)($_POST[$k] ?? ''));
    }

    tambahGalat($errors, 'nama_obat', v_teks($data['nama_obat'], 'Nama obat', true, 2, 100));
    tambahGalat($errors, 'jenis', v_teks($data['jenis'], 'Jenis obat', true, 2, 50));
    tambahGalat($errors, 'bentuk', v_pilihan($data['bentuk'], 'Bentuk obat', BENTUK_OBAT));
    tambahGalat($errors, 'satuan', v_teks($data['satuan'], 'Satuan stok', true, 2, 30));
    [$hargaSatuan, $gHarga] = v_nominal($data['harga_satuan'], 'Harga satuan', true, 100000000);
    tambahGalat($errors, 'harga_satuan', $gHarga);
    tambahGalat($errors, 'stok_minimum', v_angka_bulat($data['stok_minimum'], 'Stok minimum', 0, 9999999));
    // Obat yang sudah kedaluwarsa boleh tetap diedit selama tanggalnya tidak diubah
    $minTgl = ($data['tanggal_kedaluwarsa'] === (string)$o['tanggal_kedaluwarsa']) ? null : date('Y-m-d');
    tambahGalat($errors, 'tanggal_kedaluwarsa', v_tanggal($data['tanggal_kedaluwarsa'], 'Tanggal kedaluwarsa', true, $minTgl, '2100-12-31'));
    tambahGalat($errors, 'keterangan', v_teks($data['keterangan'], 'Keterangan', false, 0, 255));

    $adjRaw = $data['penyesuaian'];
    if ($adjRaw !== '' && !preg_match('/^[+-]?\d{1,7}$/', $adjRaw)) $errors['penyesuaian'] = 'Penyesuaian stok harus bilangan bulat (contoh 50 atau -5), tanpa titik atau koma.';
    $adj = ($adjRaw === '' || isset($errors['penyesuaian'])) ? 0 : (int)$adjRaw;
    if ($adj !== 0 && mb_strlen($data['alasan_penyesuaian']) < 3) $errors['alasan_penyesuaian'] = 'Alasan penyesuaian stok wajib diisi (minimal 3 karakter).';

    if (!isset($errors['nama_obat']) && !isset($errors['satuan'])) {
        $dup = $db->prepare("SELECT kode_obat FROM obat WHERE LOWER(nama_obat) = LOWER(?) AND LOWER(COALESCE(satuan,'')) = LOWER(?) AND kode_obat <> ? LIMIT 1");
        $dup->execute([$data['nama_obat'], $data['satuan'], $id]);
        if ($kd = $dup->fetchColumn()) $errors['nama_obat'] = "Obat dengan nama dan satuan yang sama sudah ada (kode $kd).";
    }

    if (empty($errors)) {
        try {
            $db->beginTransaction();
            // Kunci baris obat: penyesuaian dihitung dari stok TERKINI, tidak menimpa pengurangan apoteker
            $kunci = $db->prepare("SELECT stok FROM obat WHERE kode_obat = ? FOR UPDATE");
            $kunci->execute([$id]);
            $stokNow = (int)$kunci->fetchColumn();
            $stokBaru = $stokNow + $adj;
            if ($stokBaru < 0) {
                $db->rollBack();
                $errors['penyesuaian'] = "Penyesuaian membuat stok negatif (stok saat ini $stokNow {$data['satuan']}).";
            } else {
                $db->prepare("UPDATE obat SET nama_obat=?, jenis=?, bentuk=?, satuan=?, harga_satuan=?, stok=?, stok_minimum=?, tanggal_kedaluwarsa=?, keterangan=? WHERE kode_obat=?")
                   ->execute([$data['nama_obat'], $data['jenis'], $data['bentuk'], $data['satuan'], $hargaSatuan, $stokBaru, (int)$data['stok_minimum'], $data['tanggal_kedaluwarsa'], $data['keterangan'] ?: null, $id]);
                if ($adj !== 0) {
                    catatStok($db, $id, 'Koreksi', $adj, ($adj > 0 ? '+' : '-') . abs($adj) . ' ' . $data['satuan'] . ': ' . mb_substr($data['alasan_penyesuaian'], 0, 150));
                }
                $db->commit();
                if (abs($hargaSatuan - (float)$o['harga_satuan']) > 0.001) segarkanSemuaTagihanBelumLunas();   // tagihan Belum Lunas mengikuti harga terbaru
                auditLog('Mengubah obat' . ($adj !== 0 ? ' & menyesuaikan stok' : ''), $data['nama_obat'] . ($adj !== 0 ? " ($adj)" : ''), 'obat', $id);
                flash('success', 'Data obat berhasil diperbarui.');
                redirect('admin/obat/index.php');
            }
        } catch (Throwable $e) {
            if ($db->inTransaction()) $db->rollBack();
            error_log('edit obat gagal: ' . $e->getMessage());
            $errors[] = 'Gagal menyimpan data obat.';
        }
    }
}

$pageTitle = 'Edit Obat';
$activeMenu = 'obat';
