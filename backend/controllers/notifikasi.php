<?php
/** Halaman notifikasi bersama untuk semua role. Menandai dibaca = POST + CSRF. */

$db = getDB();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();
    $aksi = $_POST['aksi'] ?? '';
    if ($aksi === 'baca') {
        $stmt = $db->prepare("UPDATE notifikasi SET status_baca='Sudah Dibaca' WHERE id_notifikasi=? AND kode_karyawan=?");
        $stmt->execute([(int)($_POST['id'] ?? 0), $_SESSION['user_id']]);
    } elseif ($aksi === 'baca_semua') {
        $stmt = $db->prepare("UPDATE notifikasi SET status_baca='Sudah Dibaca' WHERE kode_karyawan=? AND status_baca='Belum Dibaca'");
        $stmt->execute([$_SESSION['user_id']]);
    }
    redirect('notifikasi.php');
}

$stmt = $db->prepare("SELECT *, id_notifikasi AS id FROM notifikasi WHERE kode_karyawan = ? ORDER BY created_at DESC, id_notifikasi DESC LIMIT 100");
$stmt->execute([$_SESSION['user_id']]);
$list = $stmt->fetchAll();

$pageTitle = 'Notifikasi';
$activeMenu = 'notifikasi';
