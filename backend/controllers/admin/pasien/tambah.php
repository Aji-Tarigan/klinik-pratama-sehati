<?php
$errors = [];
$data = ['nama_pasien' => '', 'nik' => '', 'tanggal_lahir' => '', 'jenis_kelamin' => '', 'alamat' => '', 'no_hp' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();
    foreach ($data as $k => $v) $data[$k] = trim((string)($_POST[$k] ?? ''));
    $errors = validasiPasien($data);

    if (empty($errors)) {
        if (!formTokenPakai($_POST['form_token'] ?? '')) {
            flash('warning', 'Formulir ini sudah dikirim sebelumnya. Data tidak disimpan dua kali.');
            redirect('admin/pasien/index.php');
        }
        $db = getDB();
        try {
            // No RM = nomor tertinggi + 1; UNIQUE no_rm menolak bentrok, simpanDenganRetry() mengulang dengan nomor baru.
            // Bentrok NIK (juga SQLSTATE 23000) tetap dilaporkan sebagai galat NIK setelah percobaan habis.
            $noRm = null;
            $pasienBaruId = simpanDenganRetry(function () use ($db, $data, &$noRm) {
                $noRm = generateNoRM();
                $stmt = $db->prepare("INSERT INTO pasien (no_rm, nik, nama_pasien, tanggal_lahir, jenis_kelamin, alamat, no_hp) VALUES (?,?,?,?,?,?,?)");
                $stmt->execute([$noRm, $data['nik'], $data['nama_pasien'], $data['tanggal_lahir'], $data['jenis_kelamin'], $data['alamat'], $data['no_hp']]);
                return $noRm; // PK = no_rm, tidak perlu lastInsertId
            }, 3);
            auditLog('Membuat pasien baru', "No RM $noRm - {$data['nama_pasien']}", 'pasien', $pasienBaruId);
            flash('success', "Pasien berhasil ditambahkan dengan No RM $noRm.");
            redirect(!empty($_POST['lanjut_daftar']) ? 'admin/pendaftaran/tambah.php?pasien_id=' . rawurlencode($pasienBaruId) : 'admin/pasien/index.php');
        } catch (PDOException $ex) {
            if ($ex->getCode() === '23000') {
                $errors['nik'] = 'NIK sudah terdaftar pada pasien lain. Gunakan data pasien tersebut.';
            } else {
                error_log('tambah pasien gagal: ' . $ex->getMessage());
                $errors[] = 'Data pasien gagal disimpan. Silakan coba lagi.';
            }
        }
    }
}

$pageTitle = 'Tambah Pasien';
$activeMenu = 'pasien';
