<?php
/**
 * Pembantu laporan: filter tanggal/dokter/pelayanan, deteksi ekspor, keluaran CSV.
 */

/**
 * Util bersama laporan: validasi periode, filter dokter/pelayanan/status, dan ekspor CSV (Excel).
 * Tanpa library tambahan; PDF memakai fitur Print browser (kop cetak: laporan_header.php).
 */

/** [awal, akhir] tervalidasi (Y-m-d); default awal bulan ini s.d. hari ini; ditukar bila terbalik. */
function laporanTanggal()
{
    $awal = $_GET['awal'] ?? date('Y-m-01');
    $akhir = $_GET['akhir'] ?? date('Y-m-d');
    foreach (['awal', 'akhir'] as $v) {
        $d = DateTime::createFromFormat('Y-m-d', $$v);
        if (!$d || $d->format('Y-m-d') !== $$v) $$v = $v === 'awal' ? date('Y-m-01') : date('Y-m-d');
    }
    if ($awal > $akhir) [$awal, $akhir] = [$akhir, $awal];
    return [$awal, $akhir];
}

function laporanDokterId()    { return bersihKode($_GET['dokter_id'] ?? ''); }

function laporanPelayananId() { return (int)($_GET['pelayanan_id'] ?? 0); }

/** Tambahkan syarat dokter/pelayanan pada $where/$params. $pd = alias tabel pendaftaran. */
function laporanSyaratExtra(array &$where, array &$params, $pd = 'pd')
{
    if (laporanDokterId() !== '') { $where[] = "EXISTS (SELECT 1 FROM rekam_medis rx WHERE rx.id_pendaftaran = $pd.id_pendaftaran AND rx.kode_dokter = ?)"; $params[] = laporanDokterId(); }
    if (laporanPelayananId() > 0) { $where[] = "$pd.id_pelayanan = ?"; $params[] = laporanPelayananId(); }
}

function laporanExportDiminta() { return ($_GET['export'] ?? '') === 'csv'; }

/** Kirim CSV (UTF-8 + BOM agar Excel membaca benar) lalu hentikan eksekusi. Sel diamankan dari formula injection. */
function kirimCsv($namaFile, array $header, array $baris)
{
    auditLog('Ekspor laporan CSV', $namaFile, null, null);
    while (ob_get_level() > 0) ob_end_clean();
    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename="' . preg_replace('/[^a-z0-9_-]/i', '', $namaFile) . '-' . date('Ymd') . '.csv"');
    $out = fopen('php://output', 'w');
    fwrite($out, "\xEF\xBB\xBF");
    $aman = function ($v) {
        $v = (string)$v;
        return ($v !== '' && strpbrk($v[0], "=+-@\t\r") !== false && !is_numeric($v)) ? "'" . $v : $v;
    };
    fputcsv($out, $header);
    foreach ($baris as $r) fputcsv($out, array_map($aman, $r));
    fclose($out);
    exit;
}
