<?php
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('auth/login.php');
}

verifyCsrf();

const LOGIN_MAKS_GAGAL = 5;      // percobaan gagal berturut-turut
const LOGIN_JENDELA_MENIT = 15;  // sebelum dikunci sementara

$username = trim($_POST['username'] ?? '');
$password = $_POST['password'] ?? '';

if ($username === '' || $password === '') {
    $_SESSION['login_error'] = 'Username dan password wajib diisi.';
    redirect('auth/login.php');
}

$db = getDB();

function catatLoginLog($db, $userId, $usernameInput, $status)
{
    $stmt = $db->prepare("INSERT INTO login_logs (kode_karyawan, username_input, tanggal, waktu, status, ip_address) VALUES (?,?,CURDATE(),CURTIME(),?,?)");
    $stmt->execute([$userId, mb_substr($usernameInput, 0, 50), $status, clientIp()]);
}

/** Jumlah gagal login sejak login berhasil terakhir, dalam jendela waktu. */
function jumlahGagalBerturut($db, $username)
{
    $stmt = $db->prepare("
        SELECT COUNT(*) FROM login_logs
        WHERE username_input = ? AND status = 'gagal'
          AND TIMESTAMP(tanggal, waktu) > (NOW() - INTERVAL " . LOGIN_JENDELA_MENIT . " MINUTE)
          AND TIMESTAMP(tanggal, waktu) > COALESCE(
                (SELECT MAX(TIMESTAMP(tanggal, waktu)) FROM login_logs WHERE username_input = ? AND status = 'berhasil'),
                '1970-01-02')
    ");
    $stmt->execute([$username, $username]);
    return (int)$stmt->fetchColumn();
}

if (jumlahGagalBerturut($db, $username) >= LOGIN_MAKS_GAGAL) {
    auditLog('Login diblokir sementara (terlalu banyak percobaan gagal)', 'username: ' . mb_substr($username, 0, 50));
    $_SESSION['login_error'] = 'Terlalu banyak percobaan login gagal. Coba lagi dalam ' . LOGIN_JENDELA_MENIT . ' menit.';
    redirect('auth/login.php');
}

$stmt = $db->prepare("
    SELECT k.kode_karyawan AS id, k.nama, k.username, k.password_hash, k.jabatan, k.status_aktif, d.kode_karyawan AS kode_dokter
    FROM karyawan k LEFT JOIN dokter d ON d.kode_karyawan = k.kode_karyawan
    WHERE k.username = ? LIMIT 1
");
$stmt->execute([$username]);
$user = $stmt->fetch();

$loginError = '';

if (!$user) {
    $loginError = 'Username atau password salah.';
    catatLoginLog($db, null, $username, 'gagal');
} elseif ($user['status_aktif'] !== 'Aktif') {
    $loginError = 'Akun Anda tidak aktif. Silakan hubungi administrator.';
    catatLoginLog($db, $user['id'], $username, 'gagal');
} elseif (!password_verify($password, $user['password_hash'])) {
    $loginError = 'Username atau password salah.';
    catatLoginLog($db, $user['id'], $username, 'gagal');
} else {
    // Login berhasil
    session_regenerate_id(true);
    $_SESSION['user_id']     = (string)$user['id'];
    $_SESSION['nama']        = $user['nama'];
    $_SESSION['username']    = $user['username'];
    $_SESSION['role']        = roleDariJabatan($user['jabatan']);
    $_SESSION['karyawan_id'] = (string)$user['id'];
    $_SESSION['dokter_id']   = $user['kode_dokter'] ? (string)$user['kode_dokter'] : '';
    $_SESSION['last_activity'] = time();

    catatLoginLog($db, $user['id'], $username, 'berhasil');
    auditLog('Login berhasil', null, 'karyawan', $user['id']);

    if (masihPasswordBawaan($user['password_hash'])) {
        redirect('profile.php?wajib=1');
    }
    redirect(dashboardPath($_SESSION['role']));
}

$_SESSION['login_error'] = $loginError;
redirect('auth/login.php');
