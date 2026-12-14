<?php
/** Laporan Penggunaan Obat: obat yang benar-benar dikeluarkan (resep Diproses/Selesai) per periode (admin & pemilik). */

$db = getDB();
[$awal, $akhir] = laporanTanggal();
$kategori = trim($_GET['kategori'] ?? '');
$q = trim($_GET['q'] ?? '');

$where = ["r.status_resep IN ('Diproses','Selesai')", "r.tanggal_resep BETWEEN ? AND ?"]; $params = [$awal, $akhir];
laporanSyaratExtra($where, $params);
if ($kategori !== '') { $where[] = "o.jenis = ?"; $params[] = $kategori; }
if ($q !== '') { $where[] = "(o.nama_obat LIKE ? OR o.kode_obat LIKE ?)"; $params[] = "%$q%"; $params[] = "%$q%"; }

// Nilai = jumlah harga obat tersebut pada tagihan kunjungan di periode yang sama (harga satuan diisi admin di detil_tagihan).
$stmt = $db->prepare("
  SELECT o.kode_obat AS id, o.kode_obat, o.nama_obat, o.jenis, o.satuan AS satuan_stok, o.satuan AS satuan, o.stok,
         COUNT(DISTINCT r.id_resep) AS jumlah_resep, SUM(rd.jumlah) AS jumlah_keluar,
         (SELECT COALESCE(SUM(dt.subtotal), 0) FROM detil_tagihan dt JOIN tagihan tg ON tg.id_tagihan = dt.id_tagihan JOIN pendaftaran p2 ON p2.id_pendaftaran = tg.id_pendaftaran
           WHERE dt.kode_obat = o.kode_obat AND p2.tanggal_daftar BETWEEN ? AND ?) AS nilai
  FROM detail_resep rd
  JOIN resep r ON r.id_resep = rd.id_resep
  JOIN obat o ON o.kode_obat = rd.kode_obat
  JOIN rekam_medis rm ON rm.id_rme = r.id_rme
  JOIN pendaftaran pd ON pd.id_pendaftaran = rm.id_pendaftaran
  WHERE " . implode(' AND ', $where) . "
  GROUP BY o.kode_obat, o.kode_obat, o.nama_obat, o.jenis, o.satuan, o.stok
  ORDER BY jumlah_keluar DESC, o.nama_obat");
$stmt->execute(array_merge([$awal, $akhir], $params));
$data = $stmt->fetchAll();

if (laporanExportDiminta()) {
    kirimCsv('laporan-penggunaan-obat', ['Kode','Nama Obat','Kategori','Jumlah Resep','Jumlah Keluar','Satuan','Nilai (Rp)','Stok Saat Ini'],
        array_map(fn($d) => [$d['kode_obat'],$d['nama_obat'],$d['jenis'],$d['jumlah_resep'],$d['jumlah_keluar'],$d['satuan'],$d['nilai'],labelStok(['stok'=>$d['stok'],'satuan'=>$d['satuan_stok']])], $data));
}
$totKeluar = array_sum(array_column($data, 'jumlah_keluar'));
$totNilai = array_sum(array_column($data, 'nilai'));
$maks = $data ? max(array_column($data, 'jumlah_keluar')) : 1;
$kategoriList = $db->query("SELECT DISTINCT jenis FROM obat WHERE jenis IS NOT NULL AND jenis <> '' ORDER BY jenis")->fetchAll(PDO::FETCH_COLUMN);

$pageTitle = 'Laporan Penggunaan Obat'; $activeMenu = 'lap_obat';
