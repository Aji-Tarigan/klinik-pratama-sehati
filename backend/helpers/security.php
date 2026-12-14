<?php
/**
 * Keamanan & utilitas permintaan: redirect, flash, CSRF, token formulir, IP, konversi role/jabatan.
 */

function redirect($path)
{
    header('Location: ' . BASE_URL . ltrim($path, '/'));
    exit;
}

function flash($type, $message)
{
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

function getFlash()
{
    if (!empty($_SESSION['flash'])) {
        $f = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $f;
    }
    return null;
}

function csrfToken()
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function verifyCsrf()
{
    $token = $_POST['csrf_token'] ?? '';
    if (empty($token) || empty($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $token)) {
        auditLog('Permintaan ditolak: token CSRF tidak valid', null, null, basename($_SERVER['SCRIPT_NAME'] ?? ''));
        flash('danger', 'Sesi form tidak valid. Silakan coba lagi.');
        redirect('index.php');
    }
}



/** Role akun dari jabatan karyawan. */
function roleDariJabatan($jabatan)
{
    return strtolower((string)$jabatan);
}

/** Kategori karyawan (kolom karyawan.kategori) menurut jabatannya. */
function kategoriUntukJabatan($jabatan)
{
    if (in_array($jabatan, ['Dokter', 'Perawat'], true)) return 'Medis';
    if ($jabatan === 'Apoteker') return 'Penunjang Medis';
    return 'Non Medis';
}

/** Password bawaan seed; akun yang masih memakainya wajib menggantinya saat login. */
const PASSWORD_BAWAAN = 'sehati123';

function masihPasswordBawaan($hash)
{
    return !empty($hash) && password_verify(PASSWORD_BAWAAN, $hash);
}

/** kode_dokter (= kode_karyawan) dokter yang sedang login ('' bila bukan dokter). */
function idDokterLogin()
{
    return (string)($_SESSION['dokter_id'] ?? '');
}

function dashboardPath($role)
{
    $valid = ['admin', 'perawat', 'dokter', 'apoteker', 'pemilik'];
    return (in_array($role, $valid, true) ? $role : 'admin') . '/dashboard/index.php';
}

function clientIp()
{
    return substr($_SERVER['REMOTE_ADDR'] ?? '', 0, 45) ?: null;
}

/** Halaman aksi (hapus/ubah status/bayar/dll) hanya boleh diakses via POST. */
function requirePost($redirectTo)
{
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
        http_response_code(405);
        flash('warning', 'Aksi ini hanya dapat dijalankan dari tombol pada halaman.');
        redirect($redirectTo);
    }
}

/* =====================================================================
 * V3 - Token form sekali pakai (mencegah penyimpanan ganda)
 * ===================================================================== */

/** Buat token sekali pakai untuk sebuah form dan simpan di session. */
function formTokenBaru()
{
    $t = bin2hex(random_bytes(16));
    $_SESSION['form_tokens'] = $_SESSION['form_tokens'] ?? [];
    $_SESSION['form_tokens'][$t] = time();
    // Batasi ukuran dan buang token yang sudah kedaluwarsa (> 2 jam)
    foreach ($_SESSION['form_tokens'] as $k => $waktu) {
        if (time() - $waktu > 7200) unset($_SESSION['form_tokens'][$k]);
    }
    if (count($_SESSION['form_tokens']) > 60) {
        asort($_SESSION['form_tokens']);
        $_SESSION['form_tokens'] = array_slice($_SESSION['form_tokens'], -40, null, true);
    }
    return $t;
}

/**
 * Pakai token (hanya berhasil SEKALI). Mengembalikan false bila token yang dikirim sudah
 * terpakai / tidak dikenal, artinya kiriman ganda dan tidak boleh disimpan lagi.
 * Panggil setelah validasi lolos, tepat sebelum menulis ke database.
 */
function formTokenPakai($token)
{
    $token = (string)$token;
    // Token tidak dikirim sama sekali (klien skrip/lama): tidak dianggap kiriman ganda.
    // Klik ganda di browser selalu membawa token, dan aturan unik database tetap berlaku.
    if ($token === '') return true;
    if (isset($_SESSION['form_tokens'][$token])) {
        unset($_SESSION['form_tokens'][$token]);
        return true;
    }
    return false;
}

/** kode_karyawan petugas yang sedang login (perawat/dokter), '' bila tidak ada sesi. */
function petugasLogin()
{
    return (string)($_SESSION['karyawan_id'] ?? '');
}
