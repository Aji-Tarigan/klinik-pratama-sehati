<?php
/**
 * Layanan alur pendaftaran: selesaikan pendaftaran menuju pembayaran.
 */

function buatPembayaranOtomatis($pendaftaranId)
{
    return buatTagihan($pendaftaranId);
}

function selesaikanPendaftaran($pendaftaranId)
{
    lanjutKePembayaran($pendaftaranId, ['Rawat Inap', 'Sedang Diperiksa', 'Selesai Pemeriksaan', 'Menunggu Obat', 'Obat Diproses']);
}
