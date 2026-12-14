<?php
/**
 * Pustaka validasi SISI SERVER. Fungsi v_* mengembalikan pesan galat (atau null bila valid).
 */

const NIK_PANJANG = 16;

/* ------------------------------------------------------------------
 * Pemeriksaan nilai
 * ------------------------------------------------------------------ */



/** Teks bebas: wajib/opsional + panjang minimum/maksimum (dalam karakter). */
/**
 * Bersihkan kode alami dari input pengguna (no_rm, kode_karyawan, kode_obat, nomor_kamar).
 * Mengembalikan string kode yang sah (huruf, angka, titik, garis bawah, minus; maks 20 karakter) atau '' bila tidak sah.
 * Kode selalu dipakai sebagai parameter prepared statement; pembersihan ini hanya menolak masukan yang jelas keliru.
 */
function bersihKode($raw, $maks = 20)
{
    if (!is_scalar($raw)) return '';
    $v = trim((string)$raw);
    return ($v !== '' && strlen($v) <= $maks && preg_match('/^[A-Za-z0-9._-]+$/', $v)) ? $v : '';
}

function v_teks($raw, $label, $wajib = true, $min = 0, $max = 255)
{
    $raw = trim((string)$raw);
    if ($raw === '') return $wajib ? "$label wajib diisi." : null;
    $len = mb_strlen($raw);
    if ($min > 0 && $len < $min) return "$label minimal $min karakter.";
    if ($len > $max) return "$label maksimal $max karakter (saat ini $len).";
    return null;
}

/** Nama orang: huruf, spasi, titik, koma, apostrof, tanda hubung; harus diawali huruf. */
function v_nama($raw, $label = 'Nama', $wajib = true, $max = 100)
{
    $raw = trim((string)$raw);
    if ($raw === '') return $wajib ? "$label wajib diisi." : null;
    if (mb_strlen($raw) < 2) return "$label minimal 2 karakter.";
    if (mb_strlen($raw) > $max) return "$label maksimal $max karakter.";
    if (!preg_match("/^\\p{L}[\\p{L}\\p{M}\\s.,'’\\-]*$/u", $raw)) {
        return "$label hanya boleh berisi huruf, spasi, titik, koma, apostrof, dan tanda hubung.";
    }
    return null;
}

/** NIK: tepat 16 digit angka. */
function v_nik($raw, $label = 'NIK', $wajib = true)
{
    $raw = trim((string)$raw);
    if ($raw === '') return $wajib ? "$label wajib diisi." : null;
    if (!preg_match('/^\d+$/', $raw)) return "$label hanya boleh berisi angka (tanpa spasi atau tanda baca).";
    if (strlen($raw) !== NIK_PANJANG) {
        return "$label harus terdiri dari tepat " . NIK_PANJANG . " digit angka (saat ini " . strlen($raw) . " digit).";
    }
    return null;
}

/** Nomor telepon Indonesia: 0.. / 62.. / +62.. dengan 9-15 digit. Spasi dan tanda hubung diabaikan. */
function v_telepon($raw, $label = 'Nomor telepon', $wajib = true)
{
    $raw = trim((string)$raw);
    if ($raw === '') return $wajib ? "$label wajib diisi." : null;
    if (!preg_match('/^\+?[\d\s\-]+$/', $raw)) return "$label hanya boleh berisi angka (boleh diawali tanda + serta spasi atau tanda hubung).";
    $d = preg_replace('/[\s\-]/', '', $raw);
    if (!preg_match('/^(\+62|62|0)\d{8,13}$/', $d)) {
        return "$label tidak valid. Gunakan nomor Indonesia, contoh 081234567890 atau +6281234567890.";
    }
    return null;
}

/** Tanggal format Y-m-d yang benar-benar ada; opsional batas min/max (Y-m-d). */
function v_tanggal($raw, $label, $wajib = true, $min = null, $max = null)
{
    $raw = trim((string)$raw);
    if ($raw === '') return $wajib ? "$label wajib diisi." : null;
    $t = DateTime::createFromFormat('Y-m-d', $raw);
    if (!$t || $t->format('Y-m-d') !== $raw) return "$label tidak valid. Pilih tanggal dari kalender (format tahun-bulan-hari).";
    if ($min !== null && $raw < $min) return "$label tidak boleh sebelum " . formatTanggal($min) . '.';
    if ($max !== null && $raw > $max) return "$label tidak boleh setelah " . formatTanggal($max) . '.';
    return null;
}

/** Tanggal lahir: tidak boleh di masa depan dan tidak lebih dari 130 tahun lalu. */
function v_tanggal_lahir($raw, $label = 'Tanggal lahir', $wajib = true)
{
    return v_tanggal($raw, $label, $wajib, date('Y-m-d', strtotime('-130 years')), date('Y-m-d'));
}

/** Bilangan bulat tidak negatif dalam rentang. */
function v_angka_bulat($raw, $label, $min = 0, $max = 999999, $wajib = true)
{
    $raw = trim((string)$raw);
    if ($raw === '') return $wajib ? "$label wajib diisi." : null;
    if (!preg_match('/^\d+$/', $raw)) return "$label harus berupa bilangan bulat positif tanpa titik, koma, atau tanda minus.";
    if ((int)$raw < $min || (int)$raw > $max) return "$label harus antara $min dan $max.";
    return null;
}

/** Pilihan dari daftar nilai yang diizinkan. */
function v_pilihan($raw, $label, array $boleh, $wajib = true)
{
    $raw = (string)$raw;
    if (trim($raw) === '') return $wajib ? "$label wajib dipilih." : null;
    return in_array($raw, $boleh, true) ? null : "$label tidak valid. Pilih salah satu dari daftar.";
}

/**
 * Nominal rupiah. Menerima 50000, 50.000, 1.250.000, 50000,50 atau 50.000,50.
 * Mengembalikan float, atau null bila format tidak valid (mis. "50.5" yang
 * ambigu antara 50,5 dan 505 ditolak, bukan ditebak).
 */
function parseNominal($raw)
{
    $raw = trim((string)$raw);
    if ($raw === '') return null;
    if (preg_match('/^\d+$/', $raw)) return (float)$raw;
    if (preg_match('/^\d{1,3}(\.\d{3})+(,\d{1,2})?$/', $raw)) return (float)str_replace(['.', ','], ['', '.'], $raw);
    if (preg_match('/^\d+,\d{1,2}$/', $raw)) return (float)str_replace(',', '.', $raw);
    return null;
}

/** Validasi nominal; mengembalikan [nilai|null, galat|null]. */
function v_nominal($raw, $label, $wajib = true, $maks = 1000000000)
{
    if (trim((string)$raw) === '') return [null, $wajib ? "$label wajib diisi." : null];
    if (preg_match('/^\s*-/', (string)$raw)) return [null, "$label tidak boleh negatif."];
    $n = parseNominal($raw);
    if ($n === null) return [null, "$label tidak valid. Gunakan angka tanpa huruf atau tanda minus, contoh 50000 atau 50.000."];
    if ($n > $maks) return [null, "$label terlalu besar (maksimal " . formatRupiah($maks) . ')'];
    return [$n, null];
}

/** Username: huruf, angka, titik, garis bawah; 3-50 karakter. */
function v_username($raw, $label = 'Username')
{
    $raw = trim((string)$raw);
    if ($raw === '') return "$label wajib diisi.";
    if (!preg_match('/^[a-zA-Z0-9_.]{3,50}$/', $raw)) return "$label tidak valid (3-50 karakter: huruf, angka, titik, atau garis bawah).";
    return null;
}

/** Tambahkan galat ke $errors[$kolom] bila ada (hanya galat pertama per kolom yang dipertahankan). */
function tambahGalat(array &$errors, $kolom, $pesan)
{
    if ($pesan !== null && $pesan !== '' && !isset($errors[$kolom])) $errors[$kolom] = $pesan;
}

/* ------------------------------------------------------------------
 * Validasi per entitas (dipakai bersama form tambah & edit)
 * ------------------------------------------------------------------ */

function validasiPasien(array $d, $kecualiId = '')
{
    $e = [];
    tambahGalat($e, 'nama_pasien', v_nama($d['nama_pasien'] ?? '', 'Nama pasien'));
    tambahGalat($e, 'nik', v_nik($d['nik'] ?? '', 'NIK'));
    tambahGalat($e, 'tanggal_lahir', v_tanggal_lahir($d['tanggal_lahir'] ?? ''));
    tambahGalat($e, 'jenis_kelamin', v_pilihan($d['jenis_kelamin'] ?? '', 'Jenis kelamin', ['L', 'P']));
    tambahGalat($e, 'alamat', v_teks($d['alamat'] ?? '', 'Alamat', true, 5, 500));
    tambahGalat($e, 'no_hp', v_telepon($d['no_hp'] ?? '', 'Nomor telepon'));

    if (!isset($e['nik'])) {
        if ($ada = pasienDenganNik(trim($d['nik']), $kecualiId)) {
            $e['nik'] = 'NIK sudah terdaftar atas nama ' . $ada['nama'] . ' (No RM ' . $ada['no_rm'] . '). Gunakan data pasien tersebut, jangan buat pasien baru.';
        }
    }
    return $e;
}

function validasiKaryawan(array $d, $kecualiId = 0)
{
    $e = [];
    tambahGalat($e, 'nama', v_nama($d['nama'] ?? '', 'Nama karyawan'));
    tambahGalat($e, 'jabatan', v_pilihan($d['jabatan'] ?? '', 'Jabatan', ['Dokter', 'Perawat', 'Admin', 'Apoteker', 'Pemilik']));
    tambahGalat($e, 'no_hp', v_telepon($d['no_hp'] ?? '', 'Nomor HP'));
    tambahGalat($e, 'kategori_dokter', v_teks($d['kategori_dokter'] ?? '', 'Kategori dokter', false, 0, 60));
    return $e;
}
