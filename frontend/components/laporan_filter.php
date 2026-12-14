<?php
/**
 * Pembangun HTML filter & tombol laporan.
 */

/** Kolom filter dokter + pelayanan (+ status opsional) untuk dimasukkan ke form filter laporan. */
function laporanFilterExtraHtml(array $statusOpsi = [], $statusAktif = '')
{
    $db = getDB();
    $html = '<div class="col-6 col-md-2"><select name="dokter_id" class="form-select"><option value="">Semua dokter</option>';
    foreach ($db->query("SELECT dk.kode_karyawan AS id, k.nama FROM dokter dk JOIN karyawan k ON k.kode_karyawan = dk.kode_karyawan ORDER BY k.nama") as $d) {
        $html .= '<option value="' . e($d['id']) . '"' . (laporanDokterId() === (string)$d['id'] ? ' selected' : '') . '>' . e($d['nama']) . '</option>';
    }
    $html .= '</select></div><div class="col-6 col-md-2"><select name="pelayanan_id" class="form-select"><option value="">Semua pelayanan</option>';
    foreach ($db->query("SELECT id_pelayanan AS id, nama_terapi AS nama_pelayanan FROM pelayanan ORDER BY nama_terapi") as $p) {
        $html .= '<option value="' . (int)$p['id'] . '"' . (laporanPelayananId() === (int)$p['id'] ? ' selected' : '') . '>' . e($p['nama_pelayanan']) . '</option>';
    }
    $html .= '</select></div>';
    if ($statusOpsi) {
        $html .= '<div class="col-6 col-md-2"><select name="status" class="form-select"><option value="">Semua status</option>';
        foreach ($statusOpsi as $s) $html .= '<option' . ($statusAktif === $s ? ' selected' : '') . '>' . e($s) . '</option>';
        $html .= '</select></div>';
    }
    return $html;
}

/** Tombol Print + unduh Excel (CSV) dengan filter yang sedang aktif. */
function laporanTombolHtml()
{
    $url = '?' . http_build_query(array_merge($_GET, ['export' => 'csv']));
    return '<div class="d-flex gap-2"><a href="' . e($url) . '" class="btn btn-outline-success"><i class="bi bi-file-earmark-spreadsheet"></i> Excel (CSV)</a>'
         . '<button onclick="window.print()" class="btn btn-outline-primary"><i class="bi bi-printer"></i> Print / PDF</button></div>';
}
