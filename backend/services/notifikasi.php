<?php
/**
 * Layanan notifikasi otomatis (stok, antrean, kedaluwarsa, pendapatan, kamar, pembayaran).
 */

function jalankanPengecekanNotifikasi()
{
    $db = getDB();
    $sudahAda = function ($judul, $pesan) use ($db) {
        $cek = $db->prepare("SELECT COUNT(*) FROM notifikasi WHERE judul = ? AND pesan = ? AND DATE(created_at) = CURDATE()");
        $cek->execute([$judul, $pesan]);
        return (int)$cek->fetchColumn() > 0;
    };

    // Stok obat hampir habis / habis - hindari duplikasi notifikasi di hari yang sama
    $stmt = $db->query("SELECT kode_obat, nama_obat, stok, stok_minimum FROM obat WHERE stok <= stok_minimum");
    foreach ($stmt->fetchAll() as $o) {
        $judul = $o['stok'] <= 0 ? 'Stok Obat Habis' : 'Stok Obat Hampir Habis';
        $pesan = $o['stok'] <= 0 ? "Stok obat {$o['nama_obat']} habis." : "Stok obat {$o['nama_obat']} hampir habis.";
        if (!$sudahAda($judul, $pesan)) broadcastNotifikasi($judul, $pesan, ['admin', 'apoteker', 'pemilik']);
    }

    // Pasien menunggu pengkajian (perawat) & menunggu dokter
    $kondisi = [
        ['Menunggu Pengkajian', 'Pasien Menunggu Pengkajian', 'Ada pasien yang menunggu pengkajian hari ini.', ['admin', 'perawat']],
        ['Menunggu Dokter', 'Pasien Menunggu Dokter', 'Ada pasien yang menunggu pemeriksaan dokter hari ini.', ['admin', 'dokter']],
    ];
    foreach ($kondisi as [$statusCek, $judul, $pesan, $roles]) {
        $stmtW = $db->prepare("SELECT COUNT(*) FROM pendaftaran WHERE tanggal_daftar = CURDATE() AND status_pendaftaran = ?");
        $stmtW->execute([$statusCek]);
        if ((int)$stmtW->fetchColumn() > 0 && !$sudahAda($judul, $pesan)) broadcastNotifikasi($judul, $pesan, $roles);
    }

    // Obat mendekati kedaluwarsa (<= 30 hari) atau sudah kedaluwarsa
    $stmt = $db->query("SELECT nama_obat, tanggal_kedaluwarsa FROM obat WHERE tanggal_kedaluwarsa IS NOT NULL AND tanggal_kedaluwarsa <= DATE_ADD(CURDATE(), INTERVAL 30 DAY)");
    foreach ($stmt->fetchAll() as $o) {
        $lewat = $o['tanggal_kedaluwarsa'] < date('Y-m-d');
        $judul = $lewat ? 'Obat Kedaluwarsa' : 'Obat Mendekati Kedaluwarsa';
        $pesan = $lewat ? "Obat {$o['nama_obat']} sudah kedaluwarsa ({$o['tanggal_kedaluwarsa']})." : "Obat {$o['nama_obat']} kedaluwarsa pada {$o['tanggal_kedaluwarsa']}.";
        if (!$sudahAda($judul, $pesan)) broadcastNotifikasi($judul, $pesan, ['admin', 'apoteker']);
    }

    // Pendapatan hari ini untuk pemilik: satu notifikasi per hari yang pesannya diperbarui
    $pendapatan = (float)$db->query("SELECT COALESCE(SUM(t.total_tagihan),0) FROM tagihan t JOIN pembayaran pb ON pb.id_tagihan = t.id_tagihan
                                     WHERE t.status_tagihan = 'Lunas' AND DATE(pb.tanggal_bayar) = CURDATE()")->fetchColumn();
    if ($pendapatan > 0) {
        $judul = 'Pendapatan Hari Ini';
        $pesan = 'Pendapatan hari ini telah mencapai ' . formatRupiah($pendapatan) . '.';
        $upd = $db->prepare("UPDATE notifikasi n JOIN karyawan k ON k.kode_karyawan = n.kode_karyawan
                             SET n.pesan = ?, n.status_baca = IF(n.pesan = ?, n.status_baca, 'Belum Dibaca')
                             WHERE n.judul = ? AND DATE(n.created_at) = CURDATE() AND k.jabatan = 'Pemilik'");
        $upd->execute([$pesan, $pesan, $judul]);
        $ada = $db->prepare("SELECT COUNT(*) FROM notifikasi n JOIN karyawan k ON k.kode_karyawan = n.kode_karyawan
                             WHERE n.judul = ? AND DATE(n.created_at) = CURDATE() AND k.jabatan = 'Pemilik'");
        $ada->execute([$judul]);
        if ((int)$ada->fetchColumn() === 0) broadcastNotifikasi($judul, $pesan, ['pemilik']);
    }

    // Kamar rawat inap penuh (semua kamar sudah mencapai kapasitas)
    $adaKamar = (int)$db->query("SELECT COUNT(*) FROM kamar")->fetchColumn();
    if ($adaKamar > 0) {
        $tersedia = (int)$db->query("SELECT COUNT(*) FROM kamar k WHERE k.kapasitas >
            (SELECT COUNT(*) FROM rawat_inap ri WHERE ri.nomor_kamar = k.nomor_kamar AND ri.status_rawat_inap = 'Dirawat')")->fetchColumn();
        $judul = 'Kamar Penuh';
        $pesan = 'Semua kamar rawat inap sedang penuh.';
        if ($tersedia === 0 && !$sudahAda($judul, $pesan)) broadcastNotifikasi($judul, $pesan, ['admin', 'dokter', 'pemilik']);
    }

    // Pembayaran belum lunas
    $stmtB = $db->query("SELECT COUNT(*) FROM tagihan WHERE status_tagihan = 'Belum Lunas' AND DATE(tanggal_tagihan) = CURDATE()");
    $judul = 'Pembayaran Belum Lunas';
    $pesan = 'Masih terdapat pembayaran yang belum lunas.';
    if ((int)$stmtB->fetchColumn() > 0 && !$sudahAda($judul, $pesan)) broadcastNotifikasi($judul, $pesan, ['admin', 'pemilik']);
}
