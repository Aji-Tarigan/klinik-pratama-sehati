<?php
/**
 * Model tagihan, detil_tagihan, pembayaran (kolom siap pakai, nomor invoice, harga terakhir).
 */

const METODE_BAYAR = ['Tunai', 'Transfer', 'QRIS'];

const KET_RAWAT_INAP = 'Rawat inap';

const KET_BIAYA_LAIN = 'Biaya lainnya';

/** Metode pembayaran khusus pasien BPJS (otomatis, tidak tampil di pilihan kasir). */
const METODE_BPJS = 'BPJS';

/** Kolom SELECT siap pakai untuk tagihan (alias t = tagihan, pb = pembayaran). Gunakan bersama SQL_TAGIHAN_FROM. */
const SQL_TAGIHAN_KOLOM = "
    t.id_tagihan AS id, t.id_pendaftaran AS pendaftaran_id,
    CONCAT('INV-', DATE_FORMAT(t.tanggal_tagihan, '%Y%m%d'), '-', LPAD(t.id_tagihan, 4, '0')) AS no_transaksi,
    t.total_tagihan AS total, t.status_tagihan AS status_pembayaran, t.tanggal_tagihan AS tanggal,
    (SELECT COALESCE(SUM(d.subtotal),0) FROM detil_tagihan d WHERE d.id_tagihan = t.id_tagihan AND d.id_pelayanan IS NOT NULL) AS biaya_pemeriksaan,
    (SELECT COALESCE(SUM(d.subtotal),0) FROM detil_tagihan d WHERE d.id_tagihan = t.id_tagihan AND d.id_layanan_tambahan IS NOT NULL) AS biaya_tindakan,
    (SELECT COALESCE(SUM(d.subtotal),0) FROM detil_tagihan d WHERE d.id_tagihan = t.id_tagihan AND d.kode_obat IS NOT NULL) AS biaya_obat,
    (SELECT COALESCE(SUM(d.subtotal),0) FROM detil_tagihan d WHERE d.id_tagihan = t.id_tagihan AND d.keterangan = 'Rawat inap') AS biaya_rawat_inap,
    (SELECT COALESCE(SUM(d.subtotal),0) FROM detil_tagihan d WHERE d.id_tagihan = t.id_tagihan AND d.keterangan = 'Biaya lainnya') AS biaya_lainnya,
    pb.id_pembayaran, pb.jumlah_bayar AS jumlah_dibayar, GREATEST(0, COALESCE(pb.jumlah_bayar,0) - t.total_tagihan) AS kembalian,
    pb.metode_pembayaran, pb.keterangan AS catatan, pb.tanggal_bayar AS waktu_bayar, pb.kode_admin AS diterima_oleh";

const SQL_TAGIHAN_FROM = "tagihan t LEFT JOIN pembayaran pb ON pb.id_tagihan = t.id_tagihan";

function totalTagihan(array $b)
{
    return (float)$b['biaya_pemeriksaan'] + (float)$b['biaya_tindakan'] + (float)$b['biaya_obat']
         + (float)$b['biaya_rawat_inap'] + (float)$b['biaya_lainnya'];
}

/** Nomor invoice dari data tagihan (id_tagihan & tanggal_tagihan); tidak disimpan di kolom. */
function nomorInvoice($idTagihan, $tanggalTagihan)
{
    return 'INV-' . date('Ymd', strtotime($tanggalTagihan)) . '-' . str_pad((int)$idTagihan, 4, '0', STR_PAD_LEFT);
}

/** Tagihan milik pendaftaran; dibuat (status Draft) bila belum ada. Mengembalikan id_tagihan. */
function pastikanTagihan(PDO $db, $pendaftaranId, $karyawanId)
{
    $s = $db->prepare("SELECT id_tagihan FROM tagihan WHERE id_pendaftaran = ?");
    $s->execute([(int)$pendaftaranId]);
    if ($id = $s->fetchColumn()) return (int)$id;
    try {
        $db->prepare("INSERT INTO tagihan (id_pendaftaran, kode_karyawan, tanggal_tagihan, total_tagihan, status_tagihan) VALUES (?,?,NOW(),0,'Draft')")
           ->execute([(int)$pendaftaranId, (string)$karyawanId]);
        return (int)$db->lastInsertId();
    } catch (PDOException $e) {
        if ($e->getCode() !== '23000') throw $e;
        $s->execute([(int)$pendaftaranId]);
        return (int)$s->fetchColumn();
    }
}

/** Apakah tagihan ini milik pendaftaran dengan penjamin BPJS? (seluruh biaya BPJS = Rp0) */
function tagihanBpjs(PDO $db, $tagihanId)
{
    $s = $db->prepare("SELECT pd.jenis_penjamin FROM tagihan t JOIN pendaftaran pd ON pd.id_pendaftaran = t.id_pendaftaran WHERE t.id_tagihan = ?");
    $s->execute([(int)$tagihanId]);
    return $s->fetchColumn() === 'BPJS';
}

/**
 * Hitung ulang total tagihan = jumlah seluruh baris detil_tagihan.
 * Penjamin BPJS: harga & subtotal semua baris dijadikan Rp0 (jumlah/qty tetap tercatat) sehingga total otomatis Rp0.
 */
function hitungUlangTotalTagihan(PDO $db, $tagihanId)
{
    if (tagihanBpjs($db, $tagihanId)) {
        $db->prepare("UPDATE detil_tagihan SET harga_satuan = 0, subtotal = 0 WHERE id_tagihan = ?")->execute([(int)$tagihanId]);
    }
    $db->prepare("UPDATE tagihan SET total_tagihan = (SELECT COALESCE(SUM(subtotal),0) FROM detil_tagihan WHERE id_tagihan = ?) WHERE id_tagihan = ?")
       ->execute([(int)$tagihanId, (int)$tagihanId]);
}

/** Nama dokter yang menangani satu pendaftaran: dokter pemeriksa (RME) bila sudah ada, kalau belum dokter yang dipilih saat pendaftaran. */
function namaDokterPendaftaran($pendaftaranId)
{
    $s = getDB()->prepare("SELECT k.nama FROM pendaftaran pd
                           LEFT JOIN rekam_medis rm ON rm.id_pendaftaran = pd.id_pendaftaran
                           JOIN karyawan k ON k.kode_karyawan = COALESCE(rm.kode_dokter, pd.kode_dokter)
                           WHERE pd.id_pendaftaran = ?");
    $s->execute([(int)$pendaftaranId]);
    $n = $s->fetchColumn();
    return $n === false ? null : $n;
}

/**
 * Rincian tagihan untuk tampilan (invoice/kelola): satu baris per komponen.
 * Baris layanan (pelayanan & tindakan) diberi nama dokter yang menangani (hanya dokter terpilih, bukan semua dokter tersedia).
 * Kembalian: [[nama, qty (teks), harga, subtotal, jenis], ...]; jenis = pelayanan|tindakan|obat|kamar|lain.
 */
function ambilRincianTagihan($tagihanId, $pendaftaranId)
{
    $s = getDB()->prepare("SELECT dt.deskripsi, dt.jumlah, dt.harga_satuan, dt.subtotal, dt.keterangan, dt.id_pelayanan, dt.id_layanan_tambahan, dt.kode_obat, o.satuan
                           FROM detil_tagihan dt LEFT JOIN obat o ON o.kode_obat = dt.kode_obat
                           WHERE dt.id_tagihan = ? ORDER BY dt.id_detail_tagihan");
    $s->execute([(int)$tagihanId]);
    $dokter = namaDokterPendaftaran($pendaftaranId);
    $out = [];
    foreach ($s->fetchAll() as $dt) {
        if ($dt['id_pelayanan'] !== null) $jenis = 'pelayanan';
        elseif ($dt['id_layanan_tambahan'] !== null) $jenis = 'tindakan';
        elseif ($dt['kode_obat'] !== null) $jenis = 'obat';
        elseif ($dt['keterangan'] === KET_RAWAT_INAP) $jenis = 'kamar';
        else $jenis = 'lain';
        $nama = $dt['deskripsi'];
        if (in_array($jenis, ['pelayanan', 'tindakan'], true) && $dokter) $nama .= ' - ' . $dokter;
        $out[] = ['nama' => $nama, 'qty' => $dt['satuan'] !== null ? labelJumlah($dt['jumlah'], $dt['satuan']) : (string)(int)$dt['jumlah'],
                  'harga' => (float)$dt['harga_satuan'], 'subtotal' => (float)$dt['subtotal'], 'jenis' => $jenis];
    }
    return $out;
}
