<?php
$db = getDB();
$errors = [];

// ---- Langkah 1: cari pasien (No RM / NIK / Nama / Telepon) ----
$q = trim($_GET['q'] ?? '');
$hasilCari = [];
if ($q !== '') {
    $like = '%' . $q . '%';
    $stmt = $db->prepare("SELECT no_rm AS id, no_rm, nama_pasien AS nama, nik, no_hp AS no_telepon, tanggal_lahir, jenis_kelamin
        FROM pasien
        WHERE no_rm LIKE ? OR nik LIKE ? OR nama_pasien LIKE ? OR no_hp LIKE ?
        ORDER BY (no_rm = ?) DESC, nama_pasien ASC LIMIT 20");
    $stmt->execute([$like, $like, $like, $like, $q]);
    $hasilCari = $stmt->fetchAll();
}

// ---- Langkah 2: pasien terpilih ----
$pasienId = bersihKode($_POST['pasien_id'] ?? $_GET['pasien_id'] ?? '');
$pasien = null;
if ($pasienId !== '') {
    $stmt = $db->prepare("SELECT no_rm AS id, no_rm, nik, nama_pasien AS nama, tanggal_lahir, jenis_kelamin, alamat, no_hp AS no_telepon FROM pasien WHERE no_rm = ?");
    $stmt->execute([$pasienId]);
    $pasien = $stmt->fetch();
    if (!$pasien) {
        flash('danger', 'Pasien tidak ditemukan.');
        redirect('admin/pendaftaran/tambah.php');
    }
}

$pelayananList = $db->query("SELECT id_pelayanan AS id, nama_terapi AS nama_pelayanan FROM pelayanan ORDER BY nama_terapi")->fetchAll();
$petaDokter = petaDokterPerPelayanan(); // id_pelayanan => dokter yang terdaftar untuk pelayanan itu (dokter_pelayanan)
const JENIS_PENJAMIN = ['Umum', 'BPJS', 'Asuransi'];

$form = [
    'pelayanan_id'   => (int)($_POST['pelayanan_id'] ?? 0),
    'kode_dokter'    => bersihKode($_POST['kode_dokter'] ?? ''),   // dokter yang dipilih menangani pelayanan
    'jenis_penjamin' => $_POST['jenis_penjamin'] ?? 'Umum',
    'tanggal'        => $_POST['tanggal'] ?? date('Y-m-d'),
];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $pasien) {
    verifyCsrf();

    $batasAwal = date('Y-m-d', strtotime('-7 days')); $batasAkhir = date('Y-m-d', strtotime('+30 days'));
    $galatTgl = v_tanggal($form['tanggal'], 'Tanggal pendaftaran');
    if ($galatTgl === null && ($form['tanggal'] < $batasAwal || $form['tanggal'] > $batasAkhir)) {
        $galatTgl = 'Tanggal pendaftaran harus antara 7 hari lalu dan 30 hari ke depan.';
    }
    tambahGalat($errors, 'tanggal', $galatTgl);

    $cek = $db->prepare("SELECT COUNT(*) FROM pelayanan WHERE id_pelayanan = ?");
    $cek->execute([$form['pelayanan_id']]);
    if ((int)$cek->fetchColumn() === 0) {
        $errors['pelayanan_id'] = $form['pelayanan_id'] > 0 ? 'Pelayanan tidak valid.' : 'Jenis pelayanan wajib dipilih.';
    } elseif (empty($petaDokter[$form['pelayanan_id']] ?? [])) {
        // Pelayanan harus punya minimal satu dokter aktif (dokter_pelayanan); dokter bertugas dicatat saat pemeriksaan dimulai
        $errors['pelayanan_id'] = PESAN_DOKTER_BELUM_ADA;
    } else {
        // Dokter wajib dipilih dari dokter yang terdaftar untuk pelayanan ini; bila hanya ada satu dokter, otomatis dipilih
        $kodeValid = array_map(fn($d) => (string)$d['id'], $petaDokter[$form['pelayanan_id']]);
        if ($form['kode_dokter'] === '' && count($kodeValid) === 1) $form['kode_dokter'] = $kodeValid[0];
        if ($form['kode_dokter'] === '') $errors['kode_dokter'] = 'Dokter yang menangani wajib dipilih.';
        elseif (!in_array($form['kode_dokter'], $kodeValid, true)) $errors['kode_dokter'] = 'Dokter yang dipilih tidak melayani pelayanan ini.';
        else $form['kode_dokter'] = $kodeValid[array_search($form['kode_dokter'], $kodeValid, true)];   // samakan huruf besar/kecil dengan data
    }
    tambahGalat($errors, 'jenis_penjamin', v_pilihan($form['jenis_penjamin'], 'Jenis penjamin', JENIS_PENJAMIN));

    if (empty($errors)) {
        // Cegah pendaftaran ganda tidak sengaja (pasien + tanggal + pelayanan masih berjalan)
        $cek = $db->prepare("SELECT COUNT(*) FROM pendaftaran WHERE no_rm = ? AND tanggal_daftar = ? AND id_pelayanan = ?
                             AND status_pendaftaran NOT IN ('Selesai','Dibatalkan')");
        $cek->execute([$pasien['id'], $form['tanggal'], $form['pelayanan_id']]);
        if ((int)$cek->fetchColumn() > 0) {
            $errors['pelayanan_id'] = 'Pasien ini sudah terdaftar di pelayanan yang sama pada tanggal tersebut dan belum selesai.';
        }
    }

    if (empty($errors)) {
        if (!formTokenPakai($_POST['form_token'] ?? '')) {
            flash('warning', 'Formulir ini sudah dikirim sebelumnya. Pendaftaran tidak dibuat dua kali.');
            redirect('admin/pendaftaran/index.php');
        }
        try {
            // Nomor antrean = tertinggi hari itu + 1; UNIQUE (tanggal_daftar, no_antrean) menolak bentrok -> ulangi.
            $noAntrean = null;
            $pendaftaranId = simpanDenganRetry(function () use ($db, $pasien, $form, &$noAntrean) {
                $noAntrean = nomorAntreanBaru($form['tanggal']);
                $stmt = $db->prepare("INSERT INTO pendaftaran (no_rm, kode_admin, id_pelayanan, kode_dokter, tanggal_daftar, no_antrean, jenis_penjamin, jenis_pelayanan, status_pendaftaran)
                                      VALUES (?,?,?,?,?,?,?,'Rawat Jalan','Menunggu Pengkajian')");
                $stmt->execute([$pasien['id'], (string)$_SESSION['user_id'], $form['pelayanan_id'], $form['kode_dokter'], $form['tanggal'], $noAntrean, $form['jenis_penjamin']]);
                return (int)$db->lastInsertId();
            });

            auditLog('Membuat pendaftaran', "antrean $noAntrean, tanggal {$form['tanggal']}, penjamin {$form['jenis_penjamin']}", 'pendaftaran', $pendaftaranId);
            broadcastNotifikasi('Pasien Menunggu Pengkajian', "Pasien $noAntrean ({$pasien['nama']}) menunggu pengkajian.", ['perawat']);
            flash('success', "Pendaftaran berhasil. Nomor antrean: $noAntrean");
            redirect('admin/pendaftaran/antrean_cetak.php?id=' . $pendaftaranId);
        } catch (PDOException $e) {
            error_log('pendaftaran gagal: ' . $e->getMessage());
            $errors[] = 'Pendaftaran gagal disimpan. Silakan coba lagi.';
        }
    }
}

$pageTitle = 'Pendaftaran Baru';
$activeMenu = 'pendaftaran';
