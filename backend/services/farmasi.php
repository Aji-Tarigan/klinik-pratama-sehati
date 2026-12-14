<?php
/**
 * Layanan farmasi: validasi baris resep, simpan resep, proses/serah/batal resep (transaksi + kunci baris).
 */

/**
 * Baca & validasi baris resep dari form (obat_id[], jumlah[], aturan_pakai[], dosis[], durasi[]).
 * $obatById: [kode_obat => baris obat]. Galat ditambahkan ke $errors. Jumlah bilangan bulat 1-999 dalam satuan stok obat.
 * Mengembalikan item per obat (jumlah obat yang sama digabung).
 */
function bacaBarisResep(array $obatById, array $obatIds, array $jumlahs, array $aturans, array &$errors, array $dosises = [], array $durasis = [])
{
    $items = [];
    foreach ($obatIds as $i => $oid) {
        $oid = bersihKode($oid); $jmlRaw = trim((string)($jumlahs[$i] ?? '')); $atr = trim((string)($aturans[$i] ?? ''));
        $dosis = trim((string)($dosises[$i] ?? '')); $durasi = trim((string)($durasis[$i] ?? ''));
        $no = $i + 1;
        if ($oid === '' && $jmlRaw === '' && $atr === '' && $dosis === '' && $durasi === '') continue; // baris kosong
        if ($oid === '' || !isset($obatById[$oid])) { $errors[] = "Resep baris $no: pilih obat yang valid."; continue; }
        $o = $obatById[$oid];
        $sat = satuanResep($o);
        if ($jmlRaw === '') { $errors[] = "Resep baris $no ({$o['nama_obat']}): jumlah obat wajib diisi."; continue; }
        if (!ctype_digit($jmlRaw) || (int)$jmlRaw < 1 || (int)$jmlRaw > 999) {
            $errors[] = "Resep baris $no ({$o['nama_obat']}): jumlah harus bilangan bulat 1-999" . ($sat !== '' ? " dalam $sat" : '') . '.'; continue;
        }
        if ($atr === '') { $errors[] = "Resep baris $no ({$o['nama_obat']}): aturan pakai wajib diisi."; continue; }
        if (mb_strlen($atr) > 100) { $errors[] = "Resep baris $no ({$o['nama_obat']}): aturan pakai maksimal 100 karakter."; continue; }
        if (mb_strlen($dosis) > 60) { $errors[] = "Resep baris $no ({$o['nama_obat']}): dosis maksimal 60 karakter."; continue; }
        if (mb_strlen($durasi) > 40) { $errors[] = "Resep baris $no ({$o['nama_obat']}): durasi maksimal 40 karakter."; continue; }
        if (isset($items[$oid])) $items[$oid]['jumlah'] += (int)$jmlRaw;
        else $items[$oid] = ['obat_id' => $oid, 'jumlah' => (int)$jmlRaw, 'aturan_pakai' => $atr, 'dosis' => $dosis, 'durasi' => $durasi];
    }
    foreach ($items as $it) {
        if ($it['jumlah'] > 999) $errors[] = 'Resep: total jumlah ' . $obatById[$it['obat_id']]['nama_obat'] . ' maksimal 999.';
    }
    return $items;
}

/**
 * Simpan baris resep milik satu rekam medis (dipanggil di dalam transaksi form dokter).
 * $items: [['obat_id','jumlah','aturan_pakai','dosis','durasi'], ...] sudah divalidasi bentuknya.
 * $final=false -> resep berstatus Draft (tak terlihat apoteker); true -> Menunggu.
 * $dokterId = kode_dokter. Mengembalikan id resep atau null bila tidak ada obat.
 */
function simpanResepDokter(PDO $db, $rmeId, $dokterId, array $items, $final)
{
    $stmt = $db->prepare("SELECT id_resep, status_resep FROM resep WHERE id_rme = ? AND status_resep IN ('Draft','Menunggu','Diproses','Selesai') FOR UPDATE");
    $stmt->execute([$rmeId]);
    $ada = $stmt->fetch();
    if ($ada && $ada['status_resep'] !== 'Draft') {
        throw new RuntimeException('Resep untuk pemeriksaan ini sudah dikirim ke farmasi.');
    }
    if (empty($items)) {
        if ($ada) { // draft kosong dibuang (belum pernah terlihat farmasi)
            $db->prepare("DELETE FROM detail_resep WHERE id_resep = ?")->execute([$ada['id_resep']]);
            $db->prepare("DELETE FROM resep WHERE id_resep = ?")->execute([$ada['id_resep']]);
        }
        return null;
    }
    if ($ada) {
        $resepId = (int)$ada['id_resep'];
        $db->prepare("DELETE FROM detail_resep WHERE id_resep = ?")->execute([$resepId]);
    } else {
        $db->prepare("INSERT INTO resep (id_rme, kode_dokter, tanggal_resep, status_resep) VALUES (?,?,CURDATE(),'Draft')")
           ->execute([$rmeId, $dokterId]);
        $resepId = (int)$db->lastInsertId();
    }
    $selObat = $db->prepare("SELECT kode_obat FROM obat WHERE kode_obat = ?");
    $ins = $db->prepare("INSERT INTO detail_resep (id_resep, kode_obat, dosis, aturan_pakai, jumlah, durasi) VALUES (?,?,?,?,?,?)");
    foreach ($items as $it) {
        $selObat->execute([$it['obat_id']]);
        if (!$selObat->fetchColumn()) throw new RuntimeException('Obat tidak ditemukan.');
        $ins->execute([$resepId, $it['obat_id'], $it['dosis'] !== '' ? $it['dosis'] : null, $it['aturan_pakai'], $it['jumlah'], $it['durasi'] !== '' ? $it['durasi'] : null]);
    }
    $db->prepare("UPDATE resep SET status_resep = ?, kode_dokter = ?, tanggal_resep = CURDATE() WHERE id_resep = ?")
       ->execute([$final ? 'Menunggu' : 'Draft', $dokterId, $resepId]);
    return $resepId;
}

/** Menunggu -> Diproses: cek stok, kurangi stok, catat mutasi. Return [ok, pesan]. */
function prosesResep($resepId, $apotekerId)
{
    $db = getDB();
    try {
        $db->beginTransaction();
        $stmt = $db->prepare("SELECT * FROM resep WHERE id_resep = ? FOR UPDATE");
        $stmt->execute([$resepId]);
        $resep = $stmt->fetch();
        if (!$resep) { $db->rollBack(); return [false, 'Resep tidak ditemukan.']; }
        if ($resep['status_resep'] !== 'Menunggu') { $db->rollBack(); return [false, 'Resep sudah diproses atau statusnya berubah (' . $resep['status_resep'] . ').']; }

        $items = ambilItemResep($db, $resepId);
        if (!$items) { $db->rollBack(); return [false, 'Resep tidak memiliki obat.']; }

        // Kunci baris obat berurutan (kode_obat naik) agar dua resep paralel tidak saling deadlock
        $kunci = $db->prepare("SELECT kode_obat, nama_obat, satuan, stok, tanggal_kedaluwarsa FROM obat WHERE kode_obat = ? FOR UPDATE");
        $obatMap = [];
        $galat = [];
        foreach ($items as $it) {
            $kunci->execute([$it['obat_id']]);
            $o = $kunci->fetch();
            $obatMap[$it['obat_id']] = $o;
            $nama = $o['nama_obat'] ?? $it['nama_obat'];
            if (!$o) $galat[] = "$nama: obat tidak ditemukan";
            elseif ($o['tanggal_kedaluwarsa'] && $o['tanggal_kedaluwarsa'] < date('Y-m-d')) $galat[] = "$nama: sudah kedaluwarsa";
            elseif ((int)$o['stok'] < (int)$it['jumlah']) {
                $galat[] = "$nama: stok " . labelJumlah($o['stok'], $o['satuan']) . ", dibutuhkan " . labelJumlah($it['jumlah'], $o['satuan']);
            }
        }
        if ($galat) { $db->rollBack(); return [false, 'Resep tidak dapat diproses - ' . implode('; ', $galat) . '.']; }

        $kurangi = $db->prepare("UPDATE obat SET stok = stok - ? WHERE kode_obat = ? AND stok >= ?");
        foreach ($items as $it) {
            $kurangi->execute([$it['jumlah'], $it['obat_id'], $it['jumlah']]);
            if ($kurangi->rowCount() !== 1) throw new RuntimeException('Stok berubah saat diproses.');
            catatStok($db, $it['obat_id'], 'Keluar', (int)$it['jumlah'], 'Resep #' . $resepId);
        }
        $upd = $db->prepare("UPDATE resep SET status_resep = 'Diproses' WHERE id_resep = ? AND status_resep = 'Menunggu'");
        $upd->execute([$resepId]);
        if ($upd->rowCount() !== 1) throw new RuntimeException('Status resep berubah.');
        $db->prepare("UPDATE pendaftaran pd JOIN rekam_medis rm ON rm.id_pendaftaran = pd.id_pendaftaran SET pd.status_pendaftaran = 'Obat Diproses'
                      WHERE rm.id_rme = ? AND pd.status_pendaftaran = 'Menunggu Obat'")->execute([$resep['id_rme']]);
        $db->commit();
    } catch (Throwable $e) {
        if ($db->inTransaction()) $db->rollBack();
        error_log('prosesResep gagal: ' . $e->getMessage());
        return [false, 'Resep gagal diproses. Silakan coba lagi.'];
    }
    auditLog('Memproses resep & mengurangi stok', count($items) . ' jenis obat', 'resep', $resepId);
    return [true, 'Resep diproses. Stok obat telah dikurangi.'];
}

/** Diproses -> Selesai (obat diserahkan); pendaftaran lanjut ke pembayaran. */
function serahkanResep($resepId, $apotekerId)
{
    $db = getDB();
    try {
        $db->beginTransaction();
        $stmt = $db->prepare("SELECT * FROM resep WHERE id_resep = ? FOR UPDATE");
        $stmt->execute([$resepId]);
        $resep = $stmt->fetch();
        if (!$resep) { $db->rollBack(); return [false, 'Resep tidak ditemukan.']; }
        if ($resep['status_resep'] !== 'Diproses') { $db->rollBack(); return [false, 'Hanya resep berstatus Diproses yang dapat diserahkan.']; }
        $db->prepare("UPDATE resep SET status_resep = 'Selesai' WHERE id_resep = ? AND status_resep = 'Diproses'")->execute([$resepId]);
        $pdId = pendaftaranDariResep($db, $resep['id_rme']);
        lanjutKePembayaran($pdId, ['Menunggu Obat', 'Obat Diproses']);
        segarkanBiayaObat($pdId);
        $db->commit();
    } catch (Throwable $e) {
        if ($db->inTransaction()) $db->rollBack();
        error_log('serahkanResep gagal: ' . $e->getMessage());
        return [false, 'Gagal menyerahkan obat. Silakan coba lagi.'];
    }
    auditLog('Menyerahkan obat', null, 'resep', $resepId);
    return [true, 'Obat diserahkan. Pasien diteruskan ke pembayaran.'];
}

/**
 * Batalkan resep. Menunggu: tidak ada stok yang disentuh. Diproses: stok dikembalikan.
 * $hanyaMenunggu=true untuk dokter (tidak boleh membatalkan resep yang sudah diproses farmasi).
 * Alasan pembatalan ditambahkan ke resep.catatan.
 */
function batalkanResep($resepId, $alasan, $hanyaMenunggu = false)
{
    $alasan = trim($alasan);
    if (mb_strlen($alasan) < 3) return [false, 'Alasan pembatalan wajib diisi.'];
    $db = getDB();
    try {
        $db->beginTransaction();
        $stmt = $db->prepare("SELECT * FROM resep WHERE id_resep = ? FOR UPDATE");
        $stmt->execute([$resepId]);
        $resep = $stmt->fetch();
        if (!$resep) { $db->rollBack(); return [false, 'Resep tidak ditemukan.']; }
        $boleh = $hanyaMenunggu ? ['Menunggu'] : ['Menunggu', 'Diproses'];
        if (!in_array($resep['status_resep'], $boleh, true)) {
            $db->rollBack();
            return [false, 'Resep berstatus ' . $resep['status_resep'] . ' tidak dapat dibatalkan.'];
        }
        $dikembalikan = 0;
        if ($resep['status_resep'] === 'Diproses') {
            $kunci = $db->prepare("SELECT kode_obat FROM obat WHERE kode_obat = ? FOR UPDATE");
            $tambah = $db->prepare("UPDATE obat SET stok = stok + ? WHERE kode_obat = ?");
            foreach (ambilItemResep($db, $resepId) as $it) {
                $kunci->execute([$it['obat_id']]);
                $tambah->execute([$it['jumlah'], $it['obat_id']]);
                catatStok($db, $it['obat_id'], 'Masuk', (int)$it['jumlah'], 'Pembatalan resep #' . $resepId);
                $dikembalikan++;
            }
        }
        $catatan = trim(($resep['catatan'] ?? '') . "\nDibatalkan: " . mb_substr($alasan, 0, 255));
        $db->prepare("UPDATE resep SET status_resep = 'Dibatalkan', catatan = ? WHERE id_resep = ?")->execute([$catatan, $resepId]);
        $pdId = pendaftaranDariResep($db, $resep['id_rme']);
        lanjutKePembayaran($pdId, ['Menunggu Obat', 'Obat Diproses']);
        segarkanBiayaObat($pdId);
        $db->commit();
    } catch (Throwable $e) {
        if ($db->inTransaction()) $db->rollBack();
        error_log('batalkanResep gagal: ' . $e->getMessage());
        return [false, 'Gagal membatalkan resep. Silakan coba lagi.'];
    }
    auditLog('Membatalkan resep' . ($dikembalikan ? ' & mengembalikan stok' : ''), $alasan, 'resep', $resepId);
    return [true, $dikembalikan ? 'Resep dibatalkan dan stok obat dikembalikan.' : 'Resep dibatalkan.'];
}
