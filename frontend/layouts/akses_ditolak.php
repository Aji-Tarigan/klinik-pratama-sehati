<?php
// Dipanggil oleh middleware/role.php (BASE_URL, session, dan helper sudah dimuat oleh bootstrap).
// Memakai BASE_URL supaya link kembali benar dari kedalaman folder mana pun.
$dashboardUrl = BASE_URL . dashboardPath($_SESSION['role'] ?? 'admin');
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Akses Ditolak - Klinik Pratama Sehati</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">
</head>
<body class="bg-light d-flex align-items-center justify-content-center vh-100">
<div class="text-center">
  <i class="bi bi-shield-lock display-1 text-danger"></i>
  <h2 class="mt-3">Akses Ditolak</h2>
  <p class="text-muted">Anda tidak memiliki izin untuk mengakses halaman ini.</p>
  <a href="<?php echo e($dashboardUrl); ?>" class="btn btn-primary">
    <i class="bi bi-house-door"></i> Kembali ke Dashboard
  </a>
</div>
</body>
</html>
