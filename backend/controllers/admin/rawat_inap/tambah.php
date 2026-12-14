<?php
$db = getDB();
$pendaftaran_id = (int)($_GET['pendaftaran_id'] ?? $_POST['pendaftaran_id'] ?? 0);
$stmt = $db->prepare("
  SELECT pd.id_pendaftaran AS id, pd.tanggal_daftar AS tanggal, pd.status_pendaftaran AS status_pelayanan, p.nama_pasien AS nama_pasien, p.no_rm, k.nama AS nama_dokter,
         rm.rencana_terapi
  FROM pendaftaran pd JOIN pasien p ON p.no_rm = pd.no_rm
  LEFT JOIN rekam_medis rm ON rm.id_pendaftaran = pd.id_pendaftaran
  LEFT JOIN dokter dk ON dk.kode_karyawan = rm.kode_dokter LEFT JOIN karyawan k ON k.kode_karyawan = dk.kode_karyawan
  WHERE pd.id_pendaftaran = ?");
$stmt->execute([$pendaftaran_id]);
$pd = $stmt->fetch();
if (!$pd || $pd['status_pelayanan'] !== 'Rawat Inap') {
    flash('danger', 'Pendaftaran ini belum berstatus Rawat Inap (menunggu rekomendasi dokter).');
    redirect('admin/rawat_inap/index.php');
}
$pd['alasan_rawat_inap'] = pecahRencanaTerapi($pd['rencana_terapi'])[1];
$cek = $db->prepare("SELECT id_rawat_inap FROM rawat_inap WHERE id_pendaftaran = ?");
$cek->execute([$pendaftaran_id]);
if ($cek->fetchColumn()) { flash('danger', 'Pasien ini sudah memiliki data rawat inap.'); redirect('admin/rawat_inap/index.php'); }

function kamarMasihAda()
{
    return array_values(array_filter(daftarKamar(), fn($k) => (int)$k['terisi'] < (int)$k['kapasitas']));
}
$kamarTersedia = kamarMasihAda();
$errors = [];
$kamarDipilih = bersihKode($_POST['kamar_id'] ?? '');
$tglTampil = (string)($_POST['tanggal_masuk'] ?? date('Y-m-d'));
$kondisiTampil = (string)($_POST['kondisi'] ?? ($_SERVER['REQUEST_METHOD'] === 'POST' ? '' : $pd['alasan_rawat_inap']));

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();
    $kamarId = bersihKode($_POST['kamar_id'] ?? '');
    $tglMasuk = $_POST['tanggal_masuk'] ?? date('Y-m-d');
    $kondisi = trim($_POST['kondisi'] ?? '');
    $t = DateTime::createFromFormat('Y-m-d', $tglMasuk);
    if (!$t || $t->format('Y-m-d') !== $tglMasuk) $errors['tanggal_masuk'] = 'Tanggal masuk wajib diisi dan harus tanggal yang valid. Pilih tanggal dari kalender.';
    elseif ($tglMasuk < $pd['tanggal'] || $tglMasuk > date('Y-m-d', strtotime('+1 day'))) $errors['tanggal_masuk'] = 'Tanggal masuk harus antara tanggal kunjungan dan besok.';
    if (mb_strlen($kondisi) > 1000) $errors['kondisi'] = 'Alasan rawat inap maksimal 1000 karakter.';
    if ($kamarId === '') $errors['kamar_id'] = 'Kamar wajib dipilih.';

    if (!$errors) {
        try {
            $db->beginTransaction();
            // Kunci baris kamar: dua admin yang memilih kamar sama tidak bisa melampaui kapasitas bersamaan
            $kunci = $db->prepare("SELECT nomor_kamar, nama_ruangan, kapasitas FROM kamar WHERE nomor_kamar = ? FOR UPDATE");
            $kunci->execute([$kamarId]);
            $km = $kunci->fetch();
            $isi = $db->prepare("SELECT COUNT(*) FROM rawat_inap WHERE nomor_kamar = ? AND status_rawat_inap = 'Dirawat'");
            $isi->execute([$kamarId]);
            if (!$km || (int)$isi->fetchColumn() >= (int)$km['kapasitas']) {
                $db->rollBack();
                $errors['kamar_id'] = 'Kamar sudah penuh (baru saja terisi). Pilih kamar lain.';
            } else {
                $db->prepare("INSERT INTO rawat_inap (id_pendaftaran, nomor_kamar, kode_karyawan, tanggal_masuk, alasan_rawat_inap, status_rawat_inap) VALUES (?,?,?,?,?,'Dirawat')")
                   ->execute([$pendaftaran_id, $km['nomor_kamar'], (string)$_SESSION['user_id'], $tglMasuk, $kondisi ?: null]);
                $riId = (int)$db->lastInsertId();
                $db->prepare("UPDATE pendaftaran SET jenis_pelayanan = 'Rawat Inap' WHERE id_pendaftaran = ?")->execute([$pendaftaran_id]);
                $db->commit();
                $nmKamar = $km['nomor_kamar'] . ' - ' . $km['nama_ruangan'];
                auditLog('Pasien masuk rawat inap', $nmKamar, 'rawat_inap', $riId);
                if (!kamarMasihAda()) broadcastNotifikasi('Kamar Penuh', 'Semua kamar rawat inap sedang penuh.', ['admin', 'dokter', 'pemilik']);
                flash('success', 'Pasien berhasil ditempatkan di ' . $nmKamar . '.');
                redirect('admin/rawat_inap/index.php');
            }
        } catch (Throwable $e) {
            if ($db->inTransaction()) $db->rollBack();
            error_log('rawat inap gagal: ' . $e->getMessage());
            $errors[] = ($e instanceof PDOException && $e->getCode() === '23000') ? 'Pasien ini sudah memiliki data rawat inap.' : 'Gagal menyimpan rawat inap. Silakan coba lagi.';
        }
    }
    $kamarTersedia = kamarMasihAda();
}

$pageTitle = 'Pendaftaran Rawat Inap'; $activeMenu = 'rawat_inap';
