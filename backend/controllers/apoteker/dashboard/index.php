<?php
jalankanPengecekanNotifikasi();

$db = getDB();
$resepMasuk = (int)$db->query("SELECT COUNT(*) FROM resep WHERE status_resep='Menunggu'")->fetchColumn();
$diproses = (int)$db->query("SELECT COUNT(*) FROM resep WHERE status_resep='Diproses'")->fetchColumn();
$selesai = (int)$db->query("SELECT COUNT(*) FROM resep WHERE tanggal_resep=CURDATE() AND status_resep='Selesai'")->fetchColumn();
$hampirHabis = (int)$db->query("SELECT COUNT(*) FROM obat WHERE stok>0 AND stok<=stok_minimum")->fetchColumn();
$habis = (int)$db->query("SELECT COUNT(*) FROM obat WHERE stok<=0")->fetchColumn();
$kedaluwarsa = (int)$db->query("SELECT COUNT(*) FROM obat WHERE tanggal_kedaluwarsa IS NOT NULL AND tanggal_kedaluwarsa<=DATE_ADD(CURDATE(), INTERVAL 30 DAY)")->fetchColumn();

$menipis = $db->query("SELECT kode_obat, nama_obat, stok, stok_minimum, satuan, tanggal_kedaluwarsa AS tanggal_kadaluarsa FROM obat
    WHERE (stok<=stok_minimum OR (tanggal_kedaluwarsa IS NOT NULL AND tanggal_kedaluwarsa<=DATE_ADD(CURDATE(), INTERVAL 30 DAY)))
    ORDER BY stok ASC LIMIT 20")->fetchAll();

$antreanResep = $db->query("SELECT r.id_resep AS id, r.status_resep AS status, pd.no_antrean, p.nama_pasien AS nama FROM resep r JOIN rekam_medis rm ON rm.id_rme=r.id_rme JOIN pendaftaran pd ON pd.id_pendaftaran=rm.id_pendaftaran JOIN pasien p ON p.no_rm=pd.no_rm
    WHERE r.status_resep IN ('Menunggu','Diproses') ORDER BY FIELD(r.status_resep,'Menunggu','Diproses'), r.id_resep LIMIT 10")->fetchAll();

$pageTitle = 'Dashboard Farmasi';
$activeMenu = 'dashboard';
