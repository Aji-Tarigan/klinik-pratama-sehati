<?php
$db = getDB();
$id = (int)($_GET['id'] ?? 0);
$stmt = $db->prepare("SELECT r.id_resep AS id, r.tanggal_resep AS tanggal, r.status_resep AS status, r.catatan, pd.no_antrean, pd.status_pendaftaran AS status_pelayanan,
        p.no_rm, p.nama_pasien AS nama_pasien, p.tanggal_lahir, p.jenis_kelamin, k.nama AS nama_dokter,
        IF(r.status_resep = 'Dibatalkan', SUBSTRING_INDEX(r.catatan, 'Dibatalkan: ', -1), NULL) AS alasan_batal
    FROM resep r JOIN rekam_medis rm ON rm.id_rme = r.id_rme JOIN pendaftaran pd ON pd.id_pendaftaran = rm.id_pendaftaran
    JOIN pasien p ON p.no_rm = pd.no_rm JOIN dokter dk ON dk.kode_karyawan = r.kode_dokter JOIN karyawan k ON k.kode_karyawan = dk.kode_karyawan
    WHERE r.id_resep = ? AND r.status_resep <> 'Draft'");
$stmt->execute([$id]);
$r = $stmt->fetch();
if (!$r) { flash('danger', 'Resep tidak ditemukan.'); redirect('apoteker/resep/index.php'); }

$stmt = $db->prepare("SELECT rd.id_detail_resep AS id, rd.jumlah, rd.aturan_pakai, rd.dosis, rd.durasi, o.nama_obat, o.satuan AS satuan, o.satuan AS satuan_stok, o.stok, o.tanggal_kedaluwarsa
    FROM detail_resep rd JOIN obat o ON o.kode_obat = rd.kode_obat WHERE rd.id_resep = ? ORDER BY rd.id_detail_resep");
$stmt->execute([$id]);
$items = $stmt->fetchAll();

$bisaProses = true;
foreach ($items as &$it) {
    $it['masalah'] = null;
    if ($it['tanggal_kedaluwarsa'] && $it['tanggal_kedaluwarsa'] < date('Y-m-d')) $it['masalah'] = 'Kedaluwarsa';
    elseif ((int)$it['stok'] < (int)$it['jumlah']) $it['masalah'] = 'Stok kurang';
    $it['satuan_tampil'] = $it['satuan'];
    $it['stok_tampil'] = labelStok(['stok' => $it['stok'], 'satuan' => $it['satuan_stok']]);
    if ($it['masalah']) $bisaProses = false;
}
unset($it);

$pageTitle = 'Detail Resep'; $activeMenu = 'resep';
