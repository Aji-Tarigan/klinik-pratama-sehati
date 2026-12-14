<?php
/**
 * Model pasien.
 */

/**
 * No RM berikutnya (RM001, RM002, ...) = nomor tertinggi + 1. Kolom no_rm UNIQUE, sehingga bila dua proses
 * mendapat nomor yang sama salah satunya gagal (SQLSTATE 23000) dan pemanggil mengulang (lihat simpanDenganRetry()).
 */
function generateNoRM()
{
    $maks = (int)getDB()->query("SELECT COALESCE(MAX(CAST(SUBSTRING(no_rm, 3) AS UNSIGNED)), 0) FROM pasien")->fetchColumn();
    return 'RM' . str_pad($maks + 1, 3, '0', STR_PAD_LEFT);
}

/* ------------------------------------------------------------------
 * Pemeriksaan keunikan (data duplikat)
 * ------------------------------------------------------------------ */

/** Pasien lain dengan NIK yang sama, atau null. Kolom dikembalikan: id, no_rm, nama (= nama_pasien). */
function pasienDenganNik($nik, $kecualiId = '')
{
    $s = getDB()->prepare("SELECT no_rm AS id, no_rm, nama_pasien AS nama FROM pasien WHERE nik = ? AND no_rm <> ? LIMIT 1");
    $s->execute([$nik, (string)$kecualiId]);
    return $s->fetch() ?: null;
}
