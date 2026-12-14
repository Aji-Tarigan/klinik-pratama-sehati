<?php
/**
 * Model dokter & dokter_pelayanan (relasi dokter <-> pelayanan).
 */

const PESAN_DOKTER_BELUM_ADA = 'Dokter untuk pelayanan ini belum tersedia.';



/** Peta [id_pelayanan => [[id, nama, kategori], ...]] untuk semua pelayanan. */
function petaDokterPerPelayanan()
{
    $db = getDB();
    $peta = [];
    foreach ($db->query("SELECT id_pelayanan FROM pelayanan")->fetchAll(PDO::FETCH_COLUMN) as $pid) {
        $peta[(int)$pid] = [];
    }
    $rows = $db->query("
        SELECT dp.id_terapi, d.kode_karyawan AS id, k.nama, d.kategori_dokter
        FROM dokter_pelayanan dp
        JOIN dokter d ON d.kode_karyawan = dp.kode_dokter
        JOIN karyawan k ON k.kode_karyawan = d.kode_karyawan
        WHERE k.status_aktif = 'Aktif'
        ORDER BY k.nama")->fetchAll();
    foreach ($rows as $r) {
        $peta[(int)$r['id_terapi']][] = ['id' => (string)$r['id'], 'nama' => $r['nama'], 'kategori' => $r['kategori_dokter'] ?: ''];
    }
    return $peta;
}

/** Apakah dokter aktif (kode_dokter) terdaftar untuk pelayanan tersebut? */
function dokterMelayani($dokterId, $pelayananId)
{
    $s = getDB()->prepare("
        SELECT COUNT(*) FROM dokter_pelayanan dp
        JOIN dokter d ON d.kode_karyawan = dp.kode_dokter
        JOIN karyawan k ON k.kode_karyawan = d.kode_karyawan
        WHERE dp.kode_dokter = ? AND dp.id_terapi = ? AND k.status_aktif = 'Aktif'");
    $s->execute([(string)$dokterId, (int)$pelayananId]);
    return (int)$s->fetchColumn() > 0;
}



/** Semua pelayanan: [id, kategori, nama_pelayanan]. */
function daftarPelayananAktif()
{
    return getDB()->query("SELECT id_pelayanan AS id, kategori, nama_terapi AS nama_pelayanan FROM pelayanan ORDER BY kategori, nama_terapi")->fetchAll();
}

/** Validasi daftar pelayanan untuk dokter. Mengembalikan [idBersih, galat|null]. */
function validasiPelayananDokter($input)
{
    $ids = array_values(array_unique(array_filter(array_map('intval', (array)$input), fn($v) => $v > 0)));
    if (!$ids) return [[], 'Pilih minimal satu pelayanan yang dapat ditangani dokter ini.'];
    $in = implode(',', array_fill(0, count($ids), '?'));
    $s = getDB()->prepare("SELECT id_pelayanan FROM pelayanan WHERE id_pelayanan IN ($in)");
    $s->execute($ids);
    $valid = array_map('intval', $s->fetchAll(PDO::FETCH_COLUMN));
    if (count($valid) !== count($ids)) return [$valid, 'Ada pelayanan yang tidak valid. Muat ulang halaman lalu pilih kembali.'];
    return [$valid, null];
}

/** Pastikan karyawan berjabatan Dokter punya baris di tabel dokter (PK = kode_karyawan); kembalikan kode_dokter. */
function pastikanDokter(PDO $db, $kodeKaryawan, $kategoriDokter = null, $keterangan = null)
{
    $kodeKaryawan = (string)$kodeKaryawan;
    $s = $db->prepare("SELECT kode_karyawan FROM dokter WHERE kode_karyawan = ?");
    $s->execute([$kodeKaryawan]);
    if ($s->fetchColumn() !== false) {
        $db->prepare("UPDATE dokter SET kategori_dokter = ?, keterangan = COALESCE(?, keterangan) WHERE kode_karyawan = ?")
           ->execute([$kategoriDokter, $keterangan, $kodeKaryawan]);
        return $kodeKaryawan;
    }
    $db->prepare("INSERT INTO dokter (kode_karyawan, kategori_dokter, keterangan) VALUES (?,?,?)")
       ->execute([$kodeKaryawan, $kategoriDokter, $keterangan]);
    return $kodeKaryawan;
}

/** Ganti seluruh relasi pelayanan seorang karyawan-dokter. */
function simpanPelayananDokter(PDO $db, $karyawanId, array $pelayananIds)
{
    $dokterId = pastikanDokter($db, $karyawanId, $_POST['kategori_dokter'] ?? null);
    $db->prepare("DELETE FROM dokter_pelayanan WHERE kode_dokter = ?")->execute([$dokterId]);
    $ins = $db->prepare("INSERT IGNORE INTO dokter_pelayanan (kode_dokter, id_terapi) VALUES (?, ?)");
    foreach (array_unique($pelayananIds) as $pid) $ins->execute([$dokterId, (int)$pid]);
}

/** Teks ringkas pelayanan seorang karyawan-dokter untuk tabel: [kode, nama_pelayanan]. */
function ringkasPelayananDokter($karyawanId)
{
    $s = getDB()->prepare("SELECT p.nama_terapi AS kode_pelayanan, p.nama_terapi AS nama_pelayanan
                           FROM dokter d JOIN dokter_pelayanan dp ON dp.kode_dokter = d.kode_karyawan
                           JOIN pelayanan p ON p.id_pelayanan = dp.id_terapi
                           WHERE d.kode_karyawan = ? ORDER BY p.nama_terapi");
    $s->execute([(string)$karyawanId]);
    return $s->fetchAll();
}

/** Id pelayanan seorang karyawan-dokter (untuk mengisi form karyawan). */
function pelayananIdKaryawan($karyawanId)
{
    $s = getDB()->prepare("SELECT dp.id_terapi FROM dokter d JOIN dokter_pelayanan dp ON dp.kode_dokter = d.kode_karyawan WHERE d.kode_karyawan = ?");
    $s->execute([(string)$karyawanId]);
    return array_map('intval', $s->fetchAll(PDO::FETCH_COLUMN));
}
