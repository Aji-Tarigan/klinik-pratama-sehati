<?php
$errors = [];
$data = ['nama' => '', 'no_hp' => '', 'jabatan' => '', 'kategori_dokter' => ''];
$pelayananDipilih = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();
    foreach ($data as $k => $v) $data[$k] = trim((string)($_POST[$k] ?? ''));
    $pelayananDipilih = array_map('intval', (array)($_POST['pelayanan'] ?? []));
    $errors = validasiKaryawan($data);
    $idPelayanan = [];
    if ($data['jabatan'] === 'Dokter') {
        [$idPelayanan, $galatPl] = validasiPelayananDokter($pelayananDipilih);
        tambahGalat($errors, 'pelayanan', $galatPl);
    }

    if (empty($errors)) {
        if (!formTokenPakai($_POST['form_token'] ?? '')) {
            flash('warning', 'Formulir ini sudah dikirim sebelumnya. Data tidak disimpan dua kali.');
            redirect('admin/karyawan/index.php');
        }
        $db = getDB();
        try {
            $db->beginTransaction();
            $kode = null;
            $baruId = simpanDenganRetry(function () use ($db, $data, &$kode) {
                $kode = generateKode('K', 'karyawan', 'kode_karyawan');
                $stmt = $db->prepare("INSERT INTO karyawan (kode_karyawan, kategori, nama, jabatan, no_hp, status_aktif) VALUES (?,?,?,?,?,'Aktif')");
                $stmt->execute([$kode, kategoriUntukJabatan($data['jabatan']), $data['nama'], $data['jabatan'], $data['no_hp']]);
                return $kode;
            });
            if ($data['jabatan'] === 'Dokter') simpanPelayananDokter($db, $baruId, $idPelayanan);
            $db->commit();
            auditLog('Menambah karyawan', $data['nama'] . ' (' . $data['jabatan'] . ')', 'karyawan', $baruId);
            flash('success', "Karyawan berhasil ditambahkan dengan kode $kode. Buat akun login di menu Pengguna bila diperlukan.");
            redirect('admin/karyawan/index.php');
        } catch (PDOException $ex) {
            if ($db->inTransaction()) $db->rollBack();
            error_log('tambah karyawan gagal: ' . $ex->getMessage());
            $errors[] = 'Data karyawan gagal disimpan. Silakan coba lagi.';
        }
    }
}

$daftarPelayanan = daftarPelayananAktif();
$kategoriSaran = getDB()->query("SELECT DISTINCT kategori_dokter FROM dokter WHERE kategori_dokter IS NOT NULL AND kategori_dokter <> '' ORDER BY kategori_dokter")->fetchAll(PDO::FETCH_COLUMN);

$pageTitle = 'Tambah Karyawan';
$activeMenu = 'karyawan';
