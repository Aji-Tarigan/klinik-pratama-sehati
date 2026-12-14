<?php
/**
 * Pembantu rekam medis: rencana terapi + alasan rekomendasi rawat inap (disimpan dalam satu kolom).
 */

/** Pisahkan rencana_terapi menjadi [rencana, alasan rawat inap]. Alasan rawat inap disimpan sebagai baris berawalan penanda. */
function pecahRencanaTerapi($teks)
{
    $teks = (string)$teks;
    if (preg_match('/^(.*?)(?:\R*)Alasan rawat inap: (.*)$/s', $teks, $m)) return [trim($m[1]), trim($m[2])];
    return [trim($teks), ''];
}

function gabungRencanaTerapi($rencana, $alasanRawatInap)
{
    $rencana = trim((string)$rencana); $alasanRawatInap = trim((string)$alasanRawatInap);
    if ($alasanRawatInap === '') return $rencana;
    return ($rencana !== '' ? $rencana . "\n" : '') . 'Alasan rawat inap: ' . $alasanRawatInap;
}
