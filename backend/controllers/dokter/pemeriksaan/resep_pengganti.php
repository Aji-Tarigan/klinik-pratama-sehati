<?php
/**
 * Resep pengganti: dokter pemeriksa membuat resep baru setelah RME final,
 * mis. saat resep sebelumnya dibatalkan apoteker karena stok kosong.
 * Hanya bila tidak ada resep aktif dan tagihan belum lunas.
 */

$db = getDB();
$id = (int)($_GET['pendaftaran_id'] ?? $_POST['pendaftaran_id'] ?? 0);
$dokterId = idDokterLogin();

$stmt = $db->prepare("SELECT pd.id_pendaftaran AS id, pd.no_antrean, pd.status_pendaftaran AS status_pelayanan, p.nama_pasien AS nama_pasien, p.no_rm,
           rm.id_rme AS rm_id, rm.kode_dokter AS rm_dokter
    FROM pendaftaran pd JOIN pasien p ON p.no_rm = pd.no_rm LEFT JOIN rekam_medis rm ON rm.id_pendaftaran = pd.id_pendaftaran WHERE pd.id_pendaftaran = ?");
$stmt->execute([$id]);
$pd = $stmt->fetch();
if (!$pd || $dokterId === '' || (string)$pd['rm_dokter'] !== $dokterId) { flash('danger', 'Pasien ini bukan pasien Anda.'); redirect('dokter/antrean/index.php'); }

$kembali = 'dokter/pemeriksaan/form.php?pendaftaran_id=' . $id;
$aktif = $db->prepare("SELECT COUNT(*) FROM resep WHERE id_rme = ? AND status_resep IN ('Draft','Menunggu','Diproses','Selesai')");
$aktif->execute([(int)$pd['rm_id']]);
$bayar = $db->prepare("SELECT status_tagihan FROM tagihan WHERE id_pendaftaran = ?");
$bayar->execute([$id]);
$statusBayar = $bayar->fetchColumn();
if (!in_array($pd['status_pelayanan'], ['Menunggu Pembayaran', 'Rawat Inap'], true)
    || $statusBayar === 'Lunas' || (int)$aktif->fetchColumn() > 0) {
    flash('warning', 'Resep pengganti hanya dapat dibuat bila resep sebelumnya dibatalkan dan pembayaran belum lunas.');
    redirect($kembali);
}

$obatList = $db->query("SELECT kode_obat AS id, nama_obat, satuan, stok FROM obat ORDER BY nama_obat")->fetchAll();
$obatById = []; foreach ($obatList as $o) $obatById[(string)$o['id']] = $o;
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();
    $items = bacaBarisResep($obatById, (array)($_POST['obat_id'] ?? []), (array)($_POST['jumlah'] ?? []), (array)($_POST['aturan_pakai'] ?? []), $errors, (array)($_POST['dosis'] ?? []), (array)($_POST['durasi'] ?? []));
    if (!$items && !$errors) $errors[] = 'Minimal satu obat harus diisi pada resep pengganti.';
    if (!$errors && !formTokenPakai($_POST['form_token'] ?? '')) {
        flash('info', 'Resep pengganti ini sudah dikirim sebelumnya. Permintaan ganda diabaikan.');
        redirect($kembali);
    }
    if (!$errors) {
        try {
            $db->beginTransaction();
            $kunci = $db->prepare("SELECT status_pendaftaran FROM pendaftaran WHERE id_pendaftaran = ? FOR UPDATE"); $kunci->execute([$id]);
            $stNow = $kunci->fetchColumn();
            $cekLunas = $db->prepare("SELECT COUNT(*) FROM tagihan WHERE id_pendaftaran = ? AND status_tagihan = 'Lunas'"); $cekLunas->execute([$id]);
            if ((int)$cekLunas->fetchColumn() > 0 || !in_array($stNow, ['Menunggu Pembayaran', 'Rawat Inap'], true)) throw new RuntimeException('status berubah');
            $resepId = simpanResepDokter($db, (int)$pd['rm_id'], $dokterId, array_values($items), true);
            if ($stNow === 'Menunggu Pembayaran') {
                $db->prepare("UPDATE pendaftaran SET status_pendaftaran = 'Menunggu Obat' WHERE id_pendaftaran = ?")->execute([$id]);
            }
            $db->commit();
        } catch (Throwable $e) {
            if ($db->inTransaction()) $db->rollBack();
            error_log('resep pengganti gagal: ' . $e->getMessage());
            flash('danger', 'Resep pengganti gagal disimpan. Silakan coba lagi.');
            redirect($kembali);
        }
        auditLog('Membuat resep pengganti', count($items) . ' jenis obat', 'resep', $resepId);
        broadcastNotifikasi('Resep Baru', "Resep pengganti untuk pasien {$pd['nama_pasien']} ({$pd['no_antrean']}).", ['apoteker']);
        flash('success', 'Resep pengganti dikirim ke farmasi.');
        redirect($kembali);
    }
}

$pageTitle = 'Resep Pengganti'; $activeMenu = 'antrean';
