<?php
/**
 * Layanan tagihan & pembayaran: susun rincian, buat tagihan, rincian harga, terima pembayaran (transaksi).
 */

/**
 * Susun ulang baris otomatis (pelayanan, obat, rawat inap) dari data terkini dan MASTER harga:
 *   - pelayanan : pelayanan.tarif
 *   - obat      : jumlah resep (Diproses/Selesai) x obat.harga_satuan
 *   - rawat inap: kamar.harga_per_hari x lama menginap (tanggal masuk s.d. tanggal keluar, minimal 1 hari)
 * Baris tindakan & biaya lainnya tidak disentuh. Hanya untuk tagihan belum lunas (tagihan Lunas terkunci).
 * Penjamin BPJS: semua harga/subtotal menjadi Rp0 di hitungUlangTotalTagihan().
 */
function sinkronkanDetilTagihan(PDO $db, $tagihanId)
{
    $t = $db->prepare("SELECT id_pendaftaran, status_tagihan FROM tagihan WHERE id_tagihan = ?");
    $t->execute([$tagihanId]);
    $tg = $t->fetch();
    if (!$tg || $tg['status_tagihan'] === 'Lunas') return;
    $pendaftaranId = (int)$tg['id_pendaftaran'];

    $db->prepare("DELETE FROM detil_tagihan WHERE id_tagihan = ? AND (kode_obat IS NOT NULL OR id_pelayanan IS NOT NULL OR keterangan = ?)")
       ->execute([$tagihanId, KET_RAWAT_INAP]);

    $ins = $db->prepare("INSERT INTO detil_tagihan (id_tagihan, kode_obat, id_pelayanan, deskripsi, jumlah, harga_satuan, subtotal, keterangan) VALUES (?,?,?,?,?,?,?,?)");

    // pelayanan
    $p = $db->prepare("SELECT pl.id_pelayanan, pl.nama_terapi, pl.tarif FROM pendaftaran pd JOIN pelayanan pl ON pl.id_pelayanan = pd.id_pelayanan WHERE pd.id_pendaftaran = ?");
    $p->execute([$pendaftaranId]);
    if ($pl = $p->fetch()) {
        $ins->execute([$tagihanId, null, $pl['id_pelayanan'], 'Pelayanan: ' . $pl['nama_terapi'], 1, $pl['tarif'], $pl['tarif'], 'Pelayanan']);
    }

    // obat (resep Diproses / Selesai): harga dari master obat
    $o = $db->prepare("SELECT dr.kode_obat, ob.nama_obat, ob.satuan, ob.harga_satuan, SUM(dr.jumlah) AS jumlah
                       FROM resep r JOIN rekam_medis rm ON rm.id_rme = r.id_rme
                       JOIN detail_resep dr ON dr.id_resep = r.id_resep JOIN obat ob ON ob.kode_obat = dr.kode_obat
                       WHERE rm.id_pendaftaran = ? AND r.status_resep IN ('Diproses','Selesai')
                       GROUP BY dr.kode_obat, ob.nama_obat, ob.satuan, ob.harga_satuan ORDER BY ob.nama_obat");
    $o->execute([$pendaftaranId]);
    foreach ($o->fetchAll() as $ob) {
        $harga = (float)$ob['harga_satuan'];
        $ins->execute([$tagihanId, $ob['kode_obat'], null, 'Obat: ' . $ob['nama_obat'], (int)$ob['jumlah'], $harga, $harga * (int)$ob['jumlah'], 'Obat']);
    }

    // rawat inap: harga kamar per hari dari master kamar x lama menginap
    $r = $db->prepare("SELECT ri.tanggal_masuk, ri.tanggal_keluar, k.nomor_kamar, k.nama_ruangan, k.harga_per_hari
                       FROM rawat_inap ri JOIN kamar k ON k.nomor_kamar = ri.nomor_kamar WHERE ri.id_pendaftaran = ?");
    $r->execute([$pendaftaranId]);
    if ($ri = $r->fetch()) {
        $akhir = $ri['tanggal_keluar'] ?: date('Y-m-d');
        $hari = max(1, (int)(new DateTime($ri['tanggal_masuk']))->diff(new DateTime($akhir))->days);
        $harga = (float)$ri['harga_per_hari'];
        $ins->execute([$tagihanId, null, null, 'Kamar ' . $ri['nomor_kamar'] . ' (' . $ri['nama_ruangan'] . ') per hari', $hari, $harga, $harga * $hari, KET_RAWAT_INAP]);
    }
    hitungUlangTotalTagihan($db, $tagihanId);
}

/** Pindahkan pendaftaran ke Menunggu Pembayaran (hanya dari status $dariStatus) dan buat tagihan. */
function lanjutKePembayaran($pendaftaranId, array $dariStatus)
{
    $db = getDB();
    $in = implode(',', array_fill(0, count($dariStatus), '?'));
    $upd = $db->prepare("UPDATE pendaftaran SET status_pendaftaran = 'Menunggu Pembayaran' WHERE id_pendaftaran = ? AND status_pendaftaran IN ($in)");
    $upd->execute(array_merge([$pendaftaranId], $dariStatus));
    if ($upd->rowCount() > 0) {
        buatTagihan($pendaftaranId);
    }
}

/**
 * Jadikan tagihan pendaftaran siap dibayar: buat (atau ubah dari Draft menjadi Belum Lunas), susun
 * komponen, hitung total. Mengembalikan id_tagihan, atau false bila sudah ada tagihan yang berjalan/lunas.
 */
function buatTagihan($pendaftaranId)
{
    $db = getDB();
    $pasien = $db->prepare("SELECT p.nama_pasien FROM pendaftaran pd JOIN pasien p ON p.no_rm = pd.no_rm WHERE pd.id_pendaftaran = ?");
    $pasien->execute([$pendaftaranId]);
    $namaPasien = $pasien->fetchColumn();
    if ($namaPasien === false) return false;

    $own = !$db->inTransaction();
    try {
        if ($own) $db->beginTransaction();
        $tagihanId = pastikanTagihan($db, $pendaftaranId, ($_SESSION['user_id'] ?? '') ?: idAdminCadangan($db));
        $k = $db->prepare("SELECT status_tagihan FROM tagihan WHERE id_tagihan = ? FOR UPDATE");
        $k->execute([$tagihanId]);
        if ($k->fetchColumn() !== 'Draft') { if ($own) $db->rollBack(); return false; }
        $db->prepare("UPDATE tagihan SET status_tagihan = 'Belum Lunas', tanggal_tagihan = NOW() WHERE id_tagihan = ?")->execute([$tagihanId]);
        sinkronkanDetilTagihan($db, $tagihanId);
        if ($own) $db->commit();
    } catch (Throwable $e) {
        if ($own && $db->inTransaction()) $db->rollBack();
        throw $e;
    }
    $tot = $db->prepare("SELECT total_tagihan, tanggal_tagihan FROM tagihan WHERE id_tagihan = ?");
    $tot->execute([$tagihanId]);
    $row = $tot->fetch();
    $noTrx = nomorInvoice($tagihanId, $row['tanggal_tagihan']);
    auditLog('Tagihan dibuat otomatis', "$noTrx total {$row['total_tagihan']}", 'tagihan', $tagihanId);
    broadcastNotifikasi('Pasien Menunggu Pembayaran', "Pasien $namaPasien menunggu pembayaran ($noTrx).", ['admin']);
    return $tagihanId;
}

/** Sinkronkan komponen obat/pelayanan/kamar pada tagihan yang belum lunas (mis. setelah resep diserahkan/dibatalkan). */
function segarkanBiayaObat($pendaftaranId)
{
    $db = getDB();
    $s = $db->prepare("SELECT id_tagihan FROM tagihan WHERE id_pendaftaran = ? AND status_tagihan = 'Belum Lunas'");
    $s->execute([$pendaftaranId]);
    if ($id = $s->fetchColumn()) {
        $own = !$db->inTransaction();
        if ($own) $db->beginTransaction();
        try { sinkronkanDetilTagihan($db, (int)$id); if ($own) $db->commit(); }
        catch (Throwable $e) { if ($own && $db->inTransaction()) $db->rollBack(); throw $e; }
    }
}

/**
 * Simpan biaya lainnya (satu-satunya biaya yang diinput manual) selama Belum Lunas. Harga obat, kamar, dan
 * tarif pelayanan berasal dari data master; total dihitung ulang di server. Pasien BPJS: seluruh biaya Rp0.
 */
function perbaruiRincianTagihan($tagihanId, $biayaLainnya)
{
    if ($biayaLainnya < 0) return [false, 'Biaya tidak boleh negatif.'];
    if ($biayaLainnya > 1e9) return [false, 'Nominal biaya terlalu besar.'];
    $db = getDB();
    try {
        $db->beginTransaction();
        $stmt = $db->prepare("SELECT status_tagihan FROM tagihan WHERE id_tagihan = ? FOR UPDATE");
        $stmt->execute([$tagihanId]);
        $status = $stmt->fetchColumn();
        if ($status === false) { $db->rollBack(); return [false, 'Tagihan tidak ditemukan.']; }
        if ($status !== 'Belum Lunas') { $db->rollBack(); return [false, 'Tagihan yang sudah lunas tidak dapat diubah.']; }
        if (tagihanBpjs($db, $tagihanId) && $biayaLainnya > 0) { $db->rollBack(); return [false, 'Pasien BPJS: seluruh biaya ditanggung (Rp0), biaya lainnya tidak dapat diisi.']; }

        $db->prepare("DELETE FROM detil_tagihan WHERE id_tagihan = ? AND keterangan = ? AND kode_obat IS NULL AND id_pelayanan IS NULL AND id_layanan_tambahan IS NULL")
           ->execute([$tagihanId, KET_BIAYA_LAIN]);
        if ($biayaLainnya > 0) {
            $db->prepare("INSERT INTO detil_tagihan (id_tagihan, deskripsi, jumlah, harga_satuan, subtotal, keterangan) VALUES (?,?,?,?,?,?)")
               ->execute([$tagihanId, 'Biaya lainnya', 1, $biayaLainnya, $biayaLainnya, KET_BIAYA_LAIN]);
        }
        hitungUlangTotalTagihan($db, $tagihanId);
        $db->commit();
    } catch (Throwable $e) {
        if ($db->inTransaction()) $db->rollBack();
        error_log('rincian tagihan gagal: ' . $e->getMessage());
        return [false, 'Gagal menyimpan rincian.'];
    }
    auditLog('Mengubah rincian tagihan', "biaya lainnya $biayaLainnya", 'tagihan', $tagihanId);
    return [true, 'Rincian tagihan diperbarui.'];
}

/** Segarkan semua tagihan Belum Lunas dari data master terbaru (dipanggil setelah harga obat/kamar diubah). */
function segarkanSemuaTagihanBelumLunas()
{
    $db = getDB();
    foreach ($db->query("SELECT id_pendaftaran FROM tagihan WHERE status_tagihan = 'Belum Lunas'")->fetchAll(PDO::FETCH_COLUMN) as $pid) {
        segarkanBiayaObat((int)$pid);
    }
}

/** Konfirmasi penerimaan: Belum Lunas -> Lunas, catat pembayaran, kunci tagihan. */
function terimaPembayaran($tagihanId, $metode, $jumlahDibayar, $adminId, $catatan = null)
{
    $catatan = trim((string)$catatan);
    if (mb_strlen($catatan) > 255) return [false, 'Catatan pembayaran maksimal 255 karakter.'];
    $catatan = $catatan === '' ? null : $catatan;
    $db = getDB();
    try {
        $db->beginTransaction();
        $stmt = $db->prepare("SELECT * FROM tagihan WHERE id_tagihan = ? FOR UPDATE");
        $stmt->execute([$tagihanId]);
        $b = $stmt->fetch();
        if (!$b) { $db->rollBack(); return [false, 'Tagihan tidak ditemukan.']; }
        if ($b['status_tagihan'] !== 'Belum Lunas') { $db->rollBack(); return [false, 'Tagihan ini sudah lunas atau belum siap dibayar.']; }
        // Penjamin BPJS: seluruh biaya Rp0 -> metode otomatis BPJS, jumlah dibayar 0 (input kasir diabaikan)
        $bpjs = tagihanBpjs($db, $tagihanId);
        if ($bpjs) { $metode = METODE_BPJS; $jumlahDibayar = 0.0; }
        else {
            if (!in_array($metode, METODE_BAYAR, true)) { $db->rollBack(); return [false, 'Metode pembayaran tidak valid.']; }
            if ($jumlahDibayar < 0) { $db->rollBack(); return [false, 'Jumlah dibayar tidak boleh negatif.']; }
        }
        // Obat harus sudah diserahkan/dibatalkan sebelum pembayaran dikonfirmasi
        $pend = $db->prepare("SELECT COUNT(*) FROM resep r JOIN rekam_medis rm ON rm.id_rme = r.id_rme
                              WHERE rm.id_pendaftaran = ? AND r.status_resep IN ('Menunggu','Diproses')");
        $pend->execute([$b['id_pendaftaran']]);
        if ((int)$pend->fetchColumn() > 0) { $db->rollBack(); return [false, 'Resep pasien ini belum diserahkan apoteker. Selesaikan atau batalkan resep terlebih dahulu.']; }
        hitungUlangTotalTagihan($db, $tagihanId);
        $tt = $db->prepare("SELECT total_tagihan FROM tagihan WHERE id_tagihan = ?");
        $tt->execute([$tagihanId]);
        $total = (float)$tt->fetchColumn(); // dihitung ulang di server, bukan dari input form
        if ($jumlahDibayar + 0.00001 < $total) { $db->rollBack(); return [false, 'Jumlah dibayar kurang dari total tagihan.']; }
        if ($metode !== 'Tunai' && abs($jumlahDibayar - $total) > 0.00001) { $db->rollBack(); return [false, 'Untuk Transfer/QRIS, jumlah dibayar harus sama dengan total tagihan.']; }
        $kembalian = max(0, $jumlahDibayar - $total);
        $db->prepare("INSERT INTO pembayaran (id_tagihan, kode_admin, tanggal_bayar, jumlah_bayar, metode_pembayaran, keterangan) VALUES (?,?,NOW(),?,?,?)")
           ->execute([$tagihanId, $adminId, $jumlahDibayar, $metode, $catatan]);
        $upd = $db->prepare("UPDATE tagihan SET status_tagihan = 'Lunas' WHERE id_tagihan = ? AND status_tagihan = 'Belum Lunas'");
        $upd->execute([$tagihanId]);
        if ($upd->rowCount() !== 1) throw new RuntimeException('Status tagihan berubah.');
        $db->prepare("UPDATE pendaftaran SET status_pendaftaran = 'Selesai' WHERE id_pendaftaran = ? AND status_pendaftaran = 'Menunggu Pembayaran'")
           ->execute([$b['id_pendaftaran']]);
        selesaikanResepPendaftaran($b['id_pendaftaran']);
        $db->commit();
    } catch (Throwable $e) {
        if ($db->inTransaction()) $db->rollBack();
        error_log('terimaPembayaran gagal: ' . $e->getMessage());
        return [false, 'Pembayaran gagal dikonfirmasi. Silakan coba lagi.'];
    }
    auditLog('Pembayaran dikonfirmasi lunas', "$metode, total $total, dibayar $jumlahDibayar", 'tagihan', $tagihanId);
    if ($bpjs) return [true, 'Pembayaran dikonfirmasi. Penjamin BPJS: total tagihan Rp 0. Status: Lunas.'];
    return [true, 'Pembayaran dikonfirmasi. Status: Lunas. Kembalian Rp ' . number_format($kembalian, 0, ',', '.')];
}
