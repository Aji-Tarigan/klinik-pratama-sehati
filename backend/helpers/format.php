<?php
/**
 * Pembantu format & tampilan teks (tanpa akses database, tanpa HTML).
 */

/**
 * Helper / fungsi reusable untuk seluruh sistem
 */

function e($string)
{
    return htmlspecialchars($string ?? '', ENT_QUOTES, 'UTF-8');
}

function formatTanggal($tanggal, $withTime = false)
{
    if (empty($tanggal) || $tanggal === '0000-00-00') return '-';
    $ts = strtotime($tanggal);
    $format = $withTime ? 'd-m-Y H:i' : 'd-m-Y';
    return date($format, $ts);
}

function formatRupiah($angka)
{
    return 'Rp ' . number_format((float)$angka, 0, ',', '.');
}

function statusStok($stok, $stokMinimum)
{
    if ($stok <= 0) return ['label' => 'Habis', 'class' => 'danger'];
    if ($stok <= $stokMinimum) return ['label' => 'Hampir Habis', 'class' => 'warning'];
    return ['label' => 'Aman', 'class' => 'success'];
}

/** Status pendaftaran mengikuti alur klinik (urutan = urutan alur). */
const STATUS_PELAYANAN = [
    'Menunggu Pengkajian', 'Sedang Dikaji', 'Menunggu Dokter', 'Sedang Diperiksa',
    'Selesai Pemeriksaan', 'Menunggu Obat', 'Obat Diproses', 'Menunggu Pembayaran',
    'Rawat Inap', 'Selesai', 'Dibatalkan',
];

/** Status yang berarti pasien sudah/sedang diperiksa dokter (untuk statistik pemeriksaan). */
const STATUS_SUDAH_PERIKSA = [
    'Sedang Diperiksa', 'Selesai Pemeriksaan', 'Menunggu Obat', 'Obat Diproses',
    'Menunggu Pembayaran', 'Rawat Inap', 'Selesai',
];

/** Membuat daftar literal aman untuk klausa IN dari konstanta status. */
function inList(array $values)
{
    $db = getDB();
    return '(' . implode(',', array_map(fn($v) => $db->quote($v), $values)) . ')';
}

function umurTahun($tanggalLahir)
{
    if (empty($tanggalLahir) || $tanggalLahir === '0000-00-00') return null;
    try {
        return (int)(new DateTime($tanggalLahir))->diff(new DateTime('today'))->y;
    } catch (Throwable $e) {
        return null;
    }
}

function umurLabel($tanggalLahir)
{
    $u = umurTahun($tanggalLahir);
    return $u === null ? '-' : $u . ' th';
}

/* =====================================================================
 * V2 - FONDASI: role, audit log, form aksi POST
 * ===================================================================== */

function roleLabel($role)
{
    $map = [
        'admin'    => 'Administrator',
        'perawat'  => 'Petugas Pengkajian',
        'dokter'   => 'Dokter',
        'apoteker' => 'Apoteker',
        'pemilik'  => 'Pemilik',
    ];
    return $map[$role] ?? ucfirst((string)$role);
}
