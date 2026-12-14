<?php
/** Laporan Pelayanan: kunjungan & pendapatan per pelayanan dan per dokter (admin & pemilik). */

$db = getDB();
[$awal, $akhir] = laporanTanggal();
$where = ["pd.tanggal_daftar BETWEEN ? AND ?"]; $params = [$awal, $akhir];
laporanSyaratExtra($where, $params);
$whereSql = implode(' AND ', $where);

// Pasien Baru = kunjungan pertama pasien (belum ada pendaftaran sebelumnya); selainnya Lama.
$agg = "COUNT(pd.id_pendaftaran) AS kunjungan,
        SUM(NOT EXISTS (SELECT 1 FROM pendaftaran x WHERE x.no_rm = pd.no_rm AND (x.tanggal_daftar < pd.tanggal_daftar OR (x.tanggal_daftar = pd.tanggal_daftar AND x.id_pendaftaran < pd.id_pendaftaran)))) AS baru,
        SUM(EXISTS (SELECT 1 FROM pendaftaran x WHERE x.no_rm = pd.no_rm AND (x.tanggal_daftar < pd.tanggal_daftar OR (x.tanggal_daftar = pd.tanggal_daftar AND x.id_pendaftaran < pd.id_pendaftaran)))) AS lama,
        SUM(pd.status_pendaftaran = 'Selesai') AS selesai, SUM(pd.status_pendaftaran = 'Dibatalkan') AS batal,
        COALESCE(SUM(CASE WHEN t.status_tagihan = 'Lunas' THEN t.total_tagihan END), 0) AS pendapatan";
$from = "FROM pendaftaran pd JOIN pelayanan pl ON pl.id_pelayanan = pd.id_pelayanan
         LEFT JOIN rekam_medis rm ON rm.id_pendaftaran = pd.id_pendaftaran
         LEFT JOIN dokter dk ON dk.kode_karyawan = rm.kode_dokter LEFT JOIN karyawan k ON k.kode_karyawan = dk.kode_karyawan
         LEFT JOIN tagihan t ON t.id_pendaftaran = pd.id_pendaftaran WHERE $whereSql";
$stmt = $db->prepare("SELECT pl.nama_terapi AS nama, $agg $from GROUP BY pl.id_pelayanan, pl.nama_terapi ORDER BY kunjungan DESC, pl.nama_terapi");
$stmt->execute($params); $perPelayanan = $stmt->fetchAll();
$stmt = $db->prepare("SELECT COALESCE(k.nama, '(Belum diperiksa dokter)') AS nama, $agg $from GROUP BY k.kode_karyawan, k.nama ORDER BY kunjungan DESC, nama");
$stmt->execute($params); $perDokter = $stmt->fetchAll();

if (laporanExportDiminta()) {
    $baris = [];
    foreach ($perPelayanan as $r) $baris[] = ['Pelayanan', $r['nama'], $r['kunjungan'], $r['baru'], $r['lama'], $r['selesai'], $r['batal'], $r['pendapatan']];
    foreach ($perDokter as $r) $baris[] = ['Dokter', $r['nama'], $r['kunjungan'], $r['baru'], $r['lama'], $r['selesai'], $r['batal'], $r['pendapatan']];
    kirimCsv('laporan-pelayanan', ['Kelompok','Nama','Kunjungan','Pasien Baru','Pasien Lama','Selesai','Dibatalkan','Pendapatan (Lunas)'], $baris);
}
$totKunj = array_sum(array_column($perPelayanan, 'kunjungan'));
$totPend = array_sum(array_column($perPelayanan, 'pendapatan'));

$pageTitle = 'Laporan Pelayanan'; $activeMenu = 'lap_pelayanan';
