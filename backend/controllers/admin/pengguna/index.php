<?php
// Pengguna = karyawan yang memiliki akun login (username + password_hash pada tabel karyawan).
$db = getDB();
$stmt = $db->query("SELECT k.kode_karyawan AS id, k.nama, k.username, k.jabatan, LOWER(k.jabatan) AS role, k.kode_karyawan, k.nama AS nama_karyawan,
        LOWER(k.status_aktif) AS status, k.password_hash,
        (SELECT CONCAT(l.tanggal, ' ', l.waktu) FROM login_logs l WHERE l.kode_karyawan = k.kode_karyawan AND l.status = 'berhasil' ORDER BY l.id_login DESC LIMIT 1) AS terakhir_login
    FROM karyawan k WHERE k.username IS NOT NULL ORDER BY k.kode_karyawan ASC");
$list = $stmt->fetchAll();
foreach ($list as &$u) $u['wajib_ganti_password'] = masihPasswordBawaan($u['password_hash']) ? 1 : 0;
unset($u);

$pageTitle = 'Pengguna';
$activeMenu = 'pengguna';
