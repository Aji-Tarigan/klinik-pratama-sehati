<?php
/**
 * Pembantu obat: satuan, label jumlah/stok, daftar bentuk obat, validasi atribut.
 */

/** Pembantu tampilan obat: jumlah & stok selalu dalam satuan stok obat (kolom obat.satuan). */

function satuanResep(array $o)
{
    return trim((string)($o['satuan'] ?? ''));
}

function labelJumlah($jumlah, $satuan)
{
    $satuan = trim((string)$satuan);
    return number_format((int)$jumlah, 0, ',', '.') . ($satuan !== '' ? ' ' . $satuan : '');
}

function labelStok(array $o)
{
    return labelJumlah($o['stok'] ?? 0, $o['satuan'] ?? '');
}



const BENTUK_OBAT = ['Tablet', 'Kapsul', 'Sirup', 'Salep', 'Injeksi', 'Tetes', 'Puyer', 'Lainnya'];
